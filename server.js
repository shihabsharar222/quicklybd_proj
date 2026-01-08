// server.js
// Node WebSocket server for chat — matches get_open_chats.php shape
// Requires: npm install ws mysql2

const WebSocket = require('ws');
const crypto = require('crypto');
const mysql = require('mysql2/promise');

// CONFIG — set via environment variables in production
const SECRET_KEY = process.env.CHAT_HMAC_SECRET || 'D8e8fca2dc0f896fd7cb4cb0031ba249cc9b9e5b59e473eb9fe3a16fc6944569';
const WS_PORT = process.env.WS_PORT ? parseInt(process.env.WS_PORT, 10) : 8080;
const DB_CONFIG = {
  host: process.env.DB_HOST || '127.0.0.1',
  user: process.env.DB_USER || 'root',
  password: process.env.DB_PASS || '',
  database: process.env.DB_NAME || 'quicklybd_db',
  waitForConnections: true,
  connectionLimit: 10
};

const pool = mysql.createPool(DB_CONFIG);

function debug(...args) { console.log('[ws]', ...args); }

// Verify token format: "<base64(payload_json)>.<hex_sig>"
function verifyToken(token) {
  try {
    const parts = token.split('.');
    if (parts.length !== 2) return null;
    const payloadJson = Buffer.from(parts[0], 'base64').toString('utf8');
    const sig = parts[1];
    const expected = crypto.createHmac('sha256', SECRET_KEY).update(payloadJson).digest('hex');
    if (expected !== sig) return null;
    const payload = JSON.parse(payloadJson);
    if (!payload.exp || payload.exp < Math.floor(Date.now() / 1000)) return null;
    return payload; // { type: 'user'|'agent', id, exp }
  } catch (e) {
    return null;
  }
}

const wss = new WebSocket.Server({ port: WS_PORT });
debug('WebSocket server listening on', WS_PORT);

// In-memory maps
const wsMeta = new Map();         // ws -> { type, id, chat_id? }
const agents = new Map();         // agentId -> ws
const users = new Map();          // userId -> ws
const chatAssignment = new Map(); // chatId -> agentId

// Load existing assignments from DB on startup
(async () => {
  try {
    const [rows] = await pool.query("SELECT id, agent_id FROM chats WHERE agent_id IS NOT NULL AND status = 'open'");
    rows.forEach(r => chatAssignment.set(r.id, r.agent_id));
    debug('Loaded', rows.length, 'chat assignments from DB');
  } catch (e) {
    debug('Failed loading assignments:', e.message);
  }
})();

async function fetchMessages(chat_id) {
  const [rows] = await pool.query(
    'SELECT id, chat_id, sender, sender_user_id, sender_agent_id, content, meta, created_at FROM messages WHERE chat_id = ? ORDER BY created_at ASC',
    [chat_id]
  );
  return rows;
}

async function getChatById(chatId) {
  const [rows] = await pool.query(
    'SELECT id, user_id, agent_id, status, created_at, updated_at FROM chats WHERE id = ? LIMIT 1',
    [chatId]
  );
  return (rows && rows[0]) ? rows[0] : null;
}

async function getOpenChats(limit = 200) {
  const [rows] = await pool.query(
    "SELECT id, user_id, agent_id, status, created_at, updated_at FROM chats WHERE status='open' ORDER BY created_at DESC LIMIT ?",
    [limit]
  );
  return rows;
}

async function createChatForUser(userId) {
  const [rows] = await pool.query('SELECT id FROM chats WHERE user_id = ? AND status = "open" LIMIT 1', [userId]);
  if (rows.length) return rows[0].id;
  const [res] = await pool.query('INSERT INTO chats (user_id, status, created_at, updated_at) VALUES (?, "open", NOW(), NOW())', [userId]);
  return res.insertId;
}

async function insertMessage(chat_id, sender, sender_user_id, sender_agent_id, content, meta = null) {
  const sql = `INSERT INTO messages (chat_id, sender, sender_user_id, sender_agent_id, content, meta, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())`;
  await pool.query(sql, [chat_id, sender, sender_user_id, sender_agent_id, content, meta ? JSON.stringify(meta) : null]);
}

function sendSafe(socket, obj) {
  try { socket.send(JSON.stringify(obj)); } catch (e) { /* ignore */ }
}

function broadcastToAgents(obj) {
  for (const [, aws] of agents) sendSafe(aws, obj);
}

async function notifyAgentsOfNewChat(chatId) {
  const chat = await getChatById(chatId);
  if (chat) broadcastToAgents({ type: 'new_chat', chat });
}

wss.on('connection', (ws) => {
  ws.isAlive = true;
  ws.on('pong', () => ws.isAlive = true);

  ws.on('message', async (raw) => {
    let data;
    try { data = JSON.parse(raw.toString()); } catch (e) { return; }

    // AUTH
    if (data.type === 'auth') {
      const payload = verifyToken(data.token);
      if (!payload) {
        sendSafe(ws, { type: 'error', message: 'auth_failed' });
        try { ws.close(); } catch (e) {}
        return;
      }

      wsMeta.set(ws, { type: payload.type, id: payload.id });

      if (payload.type === 'agent') {
        agents.set(payload.id, ws);
        const chats = await getOpenChats();
        sendSafe(ws, { type: 'chat_list', chats });
      }

      if (payload.type === 'user') {
        users.set(payload.id, ws);
        const chatId = await createChatForUser(payload.id);
        const meta = wsMeta.get(ws) || {};
        meta.chat_id = chatId;
        wsMeta.set(ws, meta);
        const history = await fetchMessages(chatId);
        sendSafe(ws, { type: 'history', chat_id: chatId, messages: history });

        const chat = await getChatById(chatId);
        if (chat && !chat.agent_id) await notifyAgentsOfNewChat(chatId);
      }

      return;
    }

    // require auth
    const meta = wsMeta.get(ws);
    if (!meta) { sendSafe(ws, { type: 'error', message: 'not_authenticated' }); return; }

    // USER MESSAGE
    if (data.type === 'message' && meta.type === 'user') {
      const userId = meta.id;
      const chatId = meta.chat_id || await createChatForUser(userId);
      await insertMessage(chatId, 'user', userId, null, data.content || '');

      const assignedAgentId = chatAssignment.get(chatId) || null;
      const payload = { type: 'message', chat_id: chatId, sender: 'user', sender_user_id: userId, content: data.content };

      if (assignedAgentId && agents.has(assignedAgentId)) {
        sendSafe(agents.get(assignedAgentId), payload);
      } else {
        broadcastToAgents(payload);
      }
      return;
    }

    // AGENT MESSAGE
    // AGENT MESSAGE (Updated)
    if (data.type === 'message' && meta.type === 'agent') {
      const agentId = meta.id;
      const chatId = parseInt(data.chat_id || 0, 10);
      if (!chatId) return;

      const currentOwner = chatAssignment.get(chatId);

      // CHECK: Is this chat owned by someone else?
      if (currentOwner && currentOwner !== agentId) {
        // Send a specific error to the frontend so it can show an alert
        sendSafe(ws, { 
          type: 'error', 
          code: 'chat_locked', 
          message: 'This chat is currently being handled by another agent.' 
        });
        return;
      }
      
      // OPTIONAL: Require claim before typing
      // If you want to force them to claim before typing even if it's empty:
      if (!currentOwner) {
         sendSafe(ws, { type: 'error', code: 'claim_required', message: 'Please claim this chat before typing.' });
         return;
      }

      // If we get here, it's safe to insert
      await insertMessage(chatId, 'agent', null, agentId, data.content || '');
      
      const chat = await getChatById(chatId);
      if (chat && chat.user_id && users.has(chat.user_id)) {
        sendSafe(users.get(chat.user_id), { type: 'message', chat_id: chatId, sender: 'agent', sender_agent_id: agentId, content: data.content });
      }
      return;
    }

    // AGENT CLAIM
// AGENT CLAIM
    if (data.type === 'claim' && meta.type === 'agent') {
      const agentId = meta.id;
      const chatId = parseInt(data.chat_id || 0, 10);
      if (!chatId) return;

      // --- NEW CHECK: PREVENT STEALING ---
      const currentOwner = chatAssignment.get(chatId);
      if (currentOwner && currentOwner !== agentId) {
        sendSafe(ws, { type: 'error', message: 'chat_already_claimed', chat_id: chatId });
        return; 
      }
      // -----------------------------------

      // update DB
      await pool.query('UPDATE chats SET agent_id = ?, updated_at = NOW() WHERE id = ?', [agentId, chatId]);

      // in-memory assignment
      chatAssignment.set(chatId, agentId);

      // send chat history to claiming agent
      const history = await fetchMessages(chatId);
      if (agents.has(agentId)) sendSafe(agents.get(agentId), { type: 'claimed', chat_id: chatId, history });

      // notify all agents
      broadcastToAgents({ type: 'chat_assigned', chat_id: chatId, agent_id: agentId });

      // notify the user
      const chat = await getChatById(chatId);
      if (chat && chat.user_id && users.has(chat.user_id)) {
        sendSafe(users.get(chat.user_id), { type: 'agent_joined', chat_id: chatId, agent_id: agentId });
      }
      return;
    }

// AGENT RELEASE
if (data.type === 'release' && meta.type === 'agent') {
  const agentId = meta.id;
  const chatId = parseInt(data.chat_id || 0, 10);
  if (!chatId) return;

  if (chatAssignment.get(chatId) === agentId) {
    // update DB
    await pool.query('UPDATE chats SET agent_id = NULL, updated_at = NOW() WHERE id = ?', [chatId]);
    // remove from memory
    chatAssignment.delete(chatId);

    // notify all agents that the chat is now open
    await notifyAgentsOfNewChat(chatId);
  }
  return;
}


    // TYPING
    if (data.type === 'typing') {
      const chatId = data.chat_id;
      if (!chatId) return;
      if (meta.type === 'user') {
        const assigned = chatAssignment.get(chatId);
        const payload = { type: 'typing', chat_id: chatId, from: 'user', user_id: meta.id, typing: !!data.typing };
        if (assigned && agents.has(assigned)) sendSafe(agents.get(assigned), payload);
        else broadcastToAgents(payload);
      } else if (meta.type === 'agent') {
        const payload = { type: 'typing', chat_id: chatId, from: 'agent', agent_id: meta.id, typing: !!data.typing };
        const chat = await getChatById(chatId);
        if (chat && chat.user_id && users.has(chat.user_id)) sendSafe(users.get(chat.user_id), payload);
      }
      return;
    }

    // AGENT CLOSE
    if (data.type === 'close_chat' && meta.type === 'agent') {
      const chatId = parseInt(data.chat_id || 0, 10);
      if (!chatId) return;
      await pool.query('UPDATE chats SET status = "closed", updated_at = NOW() WHERE id = ?', [chatId]);
      chatAssignment.delete(chatId);
      const chat = await getChatById(chatId);
      if (chat && chat.user_id && users.has(chat.user_id)) sendSafe(users.get(chat.user_id), { type: 'chat_closed', chat_id: chatId });
      broadcastToAgents({ type: 'chat_closed', chat_id: chatId });
      return;
    }

  }); // end message handler

  ws.on('close', () => {
    const meta = wsMeta.get(ws);
    if (meta) {
      if (meta.type === 'user') users.delete(meta.id);
      if (meta.type === 'agent') agents.delete(meta.id);
      wsMeta.delete(ws);
    }
  });

}); // end connection

// heartbeat ping
setInterval(() => {
  wss.clients.forEach((ws) => {
    if (!ws.isAlive) return ws.terminate();
    ws.isAlive = false;
    ws.ping(() => {});
  });
}, 30000);
