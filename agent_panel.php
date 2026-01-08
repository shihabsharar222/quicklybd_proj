<?php
session_start();
require 'db.php';

$config = include __DIR__ . '/chat_config.php';

if (!isset($_SESSION['agent_id'])) {
    header('Location: agent_login.php');
    exit;
}
$agent_id = (int)$_SESSION['agent_id'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0">
    <title>Agent Dashboard</title>
    <link rel="icon" type="image/png" href="img/only-logo.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="agent_panel.css?v=<?php echo time(); ?>">
</head>

<body>

    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h3><i class="fas fa-comments"></i> &nbsp; Open Chats</h3>
            <button class="btn btn-ghost" onclick="refreshChats()" style="color:white"><i class="fas fa-sync-alt"></i></button>
        </div>
        <div class="chat-list" id="chatsList">
        </div>
        <div style="padding:15px; border-top:1px solid rgba(255,255,255,0.1)">
            <small style="color:#6b7280; display:block; margin-bottom:10px;">Logged as Agent #<?= $agent_id ?></small>
            <button class="btn btn-ghost" onclick="window.location='agent_logout.php'" style="width:100%; border:1px solid #374151; color:#9ca3af;">
                <i class="fas fa-sign-out-alt"></i> Logout
            </button>
        </div>
    </div>

    <div class="main" id="mainArea">

        <div class="header">
            <div class="header-info">
                <i class="fas fa-arrow-left mobile-back" onclick="showSidebar()"></i>
                <div>
                    <h4 id="chatTitle">Select a chat</h4>
                    <small id="chatStatus">Waiting for selection...</small>
                </div>
            </div>
            <div class="header-actions">
                <button class="btn btn-claim" id="btnClaim" onclick="claimChat()" disabled><i class="fas fa-check"></i> Claim</button>
                <button class="btn btn-release" id="btnRelease" onclick="releaseChat()" disabled><i class="fas fa-undo"></i> Release</button>
                <button class="btn btn-close" id="btnClose" onclick="closeChat()" disabled><i class="fas fa-times"></i> Close</button>
            </div>
        </div>

        <div class="messages" id="messagesBox">
            <div style="text-align:center; margin-top:20%; color:#9ca3af;">
                <i class="fas fa-inbox" style="font-size:40px; margin-bottom:15px; opacity:0.5;"></i>
                <p>Select a conversation from the left to start.</p>
            </div>
        </div>

        <div class="footer">
            <div class="typing-indicator" id="typingStatus">User is typing...</div>
            <div class="input-group">
                <input id="msgInput" placeholder="Select a chat to start typing..." autocomplete="off" disabled>
                <button class="btn btn-send" id="btnSend" onclick="sendMessage()" disabled><i class="fas fa-paper-plane"></i></button>
            </div>
        </div>
    </div>

    <script>
        let ws = null;
        let currentChat = null;
        let allChats = [];
        const agentId = <?= $agent_id ?>;
        const wsHost = "<?= addslashes($config['ws']['host']) ?>";
        const wsPort = <?= (int)$config['ws']['port'] ?>;
        const wsProto = (location.protocol === "https:") ? "wss" : "ws";
        const wsUrl = `${wsProto}://${wsHost}:${wsPort}`;

        // ui helpers for responsiveness
        function showMainChat() {
            if (window.innerWidth <= 768) {
                document.getElementById('sidebar').classList.add('hidden');
                document.getElementById('mainArea').classList.add('active');
            }
        }

        function showSidebar() {
            if (window.innerWidth <= 768) {
                document.getElementById('sidebar').classList.remove('hidden');
                document.getElementById('mainArea').classList.remove('active');
                currentChat = null;
            }
        }

        // websocket logic
        function connectWS() {
            fetch("agent_ws_token.php", {
                    credentials: "same-origin"
                })
                .then(r => r.json())
                .then(j => {
                    ws = new WebSocket(wsUrl);
                    ws.onopen = () => {
                        ws.send(JSON.stringify({
                            type: "auth",
                            token: j.token
                        }));
                    };
                    ws.onerror = () => console.log("WebSocket error");
                    ws.onclose = () => {
                        setTimeout(connectWS, 2000);
                    };
                    ws.onmessage = (e) => handleWS(JSON.parse(e.data));
                });
        }

        function handleWS(msg) {
            switch (msg.type) {
                case "chat_list":
                    renderChatList(msg.chats);
                    break;

                case "new_chat":
                    // this event fires when a new user joins or when an agent releases a chat
                    refreshChats();
                    // update to new to ui immediately
                    if (currentChat && (msg.chat_id == currentChat || msg.id == currentChat)) {
                        updateControls(false, true); // Unlocked=False, Unclaimed=True
                        document.getElementById("chatStatus").innerHTML = "<span style='color:var(--orange)'>Unclaimed</span>";
                    }
                    break;

                case "message":
                    if (msg.chat_id === currentChat) {
                        addMessage(msg.content, msg.sender);
                        scrollToBottom();
                    }
                    break;

                case "claimed":
                    // this event is sent specifically to the agent who successfully claimed the chat
                    if (msg.chat_id === currentChat) {
                        loadHistory(msg.history);
                        // instant unlock
                        updateControls(false, false);
                        document.getElementById("chatStatus").innerHTML = "<span style='color:var(--green)'>Active &bull; You are connected</span>";
                    }
                    refreshChats();
                    break;

                case "chat_assigned":
                    // this is a broadcast to everyone else
                    refreshChats();
                    if (msg.chat_id === currentChat) {
                        if (msg.agent_id == agentId) {
                            // double check if assigned to me, unlock
                            updateControls(false, false);
                            document.getElementById("chatStatus").innerHTML = "<span style='color:var(--green)'>Active &bull; You are connected</span>";
                        } else {
                            // assigned to someone else, lock my screen
                            alert("Alert: Another agent has claimed this chat.");
                            updateControls(true, false);
                            document.getElementById("chatStatus").innerHTML = "<span style='color:var(--red)'>Locked by Agent " + msg.agent_id + "</span>";
                        }
                    }
                    break;

                case "chat_closed":
                    if (msg.chat_id === currentChat) {
                        addSystem("Chat was closed");
                        updateControls(false, false); 
                        // disable everything
                        document.getElementById("btnSend").disabled = true;
                        document.getElementById("msgInput").disabled = true;
                        document.getElementById("msgInput").placeholder = "Chat Closed";
                    }
                    refreshChats();
                    break;

                case "typing":
                    if (msg.chat_id === currentChat && msg.from === "user") {
                        const el = document.getElementById("typingStatus");
                        el.textContent = msg.typing ? "User is typing..." : "";
                        el.classList.toggle('active', msg.typing);
                    }
                    break;

                case "error":
                    if (msg.code === "chat_locked" || msg.code === "chat_owned_by_another") {
                        alert("⛔ " + msg.message);
                    }
                    break;
            }
        }

        function refreshChats() {
            fetch("get_open_chats.php").then(r => r.json()).then(renderChatList);
        }

        function renderChatList(chats) {
            allChats = chats;
            const box = document.getElementById("chatsList");
            box.innerHTML = "";

            chats.forEach(c => {
                const d = document.createElement("div");
                d.className = "chat-item";
                if (currentChat === c.id) d.classList.add('active');

                let badgeHtml = '<span class="badge new">New</span>';

                if (c.agent_id) {
                    if (c.agent_id == agentId) {
                        badgeHtml = '<span class="badge mine">Yours</span>';
                    } else {
                        badgeHtml = `<span class="badge other">Locked</span>`;
                    }
                }

                d.innerHTML = `
            <div class="chat-info">
                <strong>User #${c.user_id}</strong>
                <span class="meta">Chat ID: ${c.id}</span>
            </div>
            ${badgeHtml}
        `;

                d.onclick = () => openChat(c.id);
                box.appendChild(d);
            });
        }

        function openChat(chatId) {
            currentChat = chatId;
            showMainChat();

            // update active visual in list
            document.querySelectorAll('.chat-item').forEach(el => el.classList.remove('active'));
            refreshChats();

            document.getElementById("messagesBox").innerHTML = "<div class='system-msg'>Loading history...</div>";

            const chatObj = allChats.find(c => c.id == chatId);
            if (chatObj) document.getElementById("chatTitle").innerText = `Chat with User #${chatObj.user_id}`;

            let isMine = (chatObj && chatObj.agent_id == agentId);
            let isOthers = (chatObj && chatObj.agent_id && chatObj.agent_id != agentId);
            let isUnassigned = (chatObj && !chatObj.agent_id);

            const statusEl = document.getElementById("chatStatus");

            if (isOthers) {
                statusEl.innerHTML = "<span style='color:var(--red)'>Locked by Agent " + chatObj.agent_id + "</span>";
                updateControls(true, false);
            } else if (isUnassigned) {
                statusEl.innerHTML = "<span style='color:var(--orange)'>Unclaimed</span>";
                updateControls(false, true);
            } else {
                // even if it's mine, re-verify visually
                statusEl.innerHTML = "<span style='color:var(--green)'>Active &bull; You are connected</span>";
                updateControls(false, false);
            }

            fetch(`load_chat.php?chat_id=${chatId}`)
                .then(r => r.json())
                .then(loadHistory);
        }

        function updateControls(isLocked, isUnclaimed) {
            const input = document.getElementById("msgInput");
            const sendBtn = document.getElementById("btnSend");
            const claimBtn = document.getElementById("btnClaim");
            const releaseBtn = document.getElementById("btnRelease");
            const closeBtn = document.getElementById("btnClose");

            // default disable all
            [input, sendBtn, claimBtn, releaseBtn, closeBtn].forEach(el => el.disabled = true);

            if (isLocked) {
                // chat belongs to another agent
                input.placeholder = "⛔ Locked by another agent";
            } else {
                if (isUnclaimed) {
                    // chat is free to claim
                    claimBtn.disabled = false;
                    input.placeholder = "Claim chat to reply...";
                } else {
                    // chat is mine
                    releaseBtn.disabled = false;
                    closeBtn.disabled = false;
                    input.disabled = false;
                    sendBtn.disabled = false;
                    input.placeholder = "Type your message here...";
                    input.focus();
                }
            }
        }

        function loadHistory(list) {
            const box = document.getElementById("messagesBox");
            box.innerHTML = "";
            if (!list || list.length === 0) {
                box.innerHTML = "<div class='system-msg'>No messages yet. Start the conversation!</div>";
                return;
            }
            list.forEach(m => addMessage(m.content, m.sender));
            scrollToBottom();
        }

        function sendMessage() {
            const input = document.getElementById("msgInput");
            const txt = input.value.trim();
            if (!txt || !currentChat) return;

            ws.send(JSON.stringify({
                type: "message",
                chat_id: currentChat,
                content: txt
            }));
            addMessage(txt, "agent");
            input.value = "";
            scrollToBottom();
        }

        function scrollToBottom() {
            const box = document.getElementById("messagesBox");
            box.scrollTop = box.scrollHeight;
        }

        document.getElementById("msgInput").addEventListener("keydown", (e) => {
            if (e.key === "Enter") sendMessage();
        });

        document.getElementById("msgInput").addEventListener("input", () => {
            if (!currentChat) return;
            const input = document.getElementById("msgInput");
            ws.send(JSON.stringify({
                type: "typing",
                chat_id: currentChat,
                typing: (input.value.length > 0)
            }));
        });

        // wait for ws ewsponse
        function claimChat() {
            if (!currentChat) return;
            ws.send(JSON.stringify({
                type: "claim",
                chat_id: currentChat
            }));
        }

        function releaseChat() {
            if (!currentChat) return;
            ws.send(JSON.stringify({
                type: "release",
                chat_id: currentChat
            }));
        }

        function closeChat() {
            if (!currentChat || !confirm("Close this chat?")) return;
            ws.send(JSON.stringify({
                type: "close_chat",
                chat_id: currentChat
            }));
        }

        function addMessage(text, sender) {
            const box = document.getElementById("messagesBox");
            const div = document.createElement("div");
            div.className = "msg " + (sender === "user" ? "user" : "agent");
            div.textContent = text;
            box.appendChild(div);
        }

        function addSystem(text) {
            const box = document.getElementById("messagesBox");
            const div = document.createElement("div");
            div.className = "system-msg";
            div.textContent = text;
            box.appendChild(div);
            scrollToBottom();
        }

        connectWS();
        refreshChats();
    </script>

</body>

</html>