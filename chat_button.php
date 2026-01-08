<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

<style>
    :root {
        --chat-primary: #4f46e5;
        --chat-gradient: linear-gradient(135deg, #4f46e5, #3730a3);
        --chat-bg: #ffffff;
        --chat-msg-bg: #f3f4f6;
        --chat-text: #1f2937;
    }

    #live-chat-root {
        font-family: 'Inter', sans-serif;
        z-index: 99999;
        position: fixed;
        bottom: 20px;
        right: 20px;
    }

    #chat-open-btn {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: var(--chat-gradient);
        color: white;
        border: none;
        cursor: pointer;
        box-shadow: 0 4px 14px rgba(79, 70, 229, 0.4);
        font-size: 24px;
        transition: transform 0.2s, box-shadow 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
        position: absolute;
        bottom: 70px;
        right: 0;
        z-index: 10;
    }

    #chat-open-btn:hover {
        transform: scale(1.05);
        box-shadow: 0 6px 20px rgba(79, 70, 229, 0.6);
    }

    #chat-open-btn::after {
        content: '';
        position: absolute;
        width: 100%;
        height: 100%;
        border-radius: 50%;
        border: 2px solid var(--chat-primary);
        opacity: 0;
        animation: chat-pulse 2s infinite;
    }

    @keyframes chat-pulse {
        0% {
            transform: scale(1);
            opacity: 0.7;
        }

        100% {
            transform: scale(1.5);
            opacity: 0;
        }
    }

    #chat-container {
        position: fixed;
        bottom: 90px;
        right: 20px;
        width: 350px;
        height: 500px;
        background: white;
        border-radius: 16px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        transform-origin: bottom right;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        opacity: 0;
        transform: scale(0.9) translateY(20px);
        pointer-events: none;
    }

    #chat-container.active {
        opacity: 1;
        transform: scale(1) translateY(0);
        pointer-events: all;
    }

    #chat-header {
        background: var(--chat-gradient);
        color: white;
        padding: 16px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-weight: 600;
        font-size: 15px;
    }

    #chat-close-btn {
        background: transparent;
        border: none;
        color: rgba(255, 255, 255, 0.8);
        cursor: pointer;
        font-size: 18px;
        transition: color 0.2s;
    }

    #chat-close-btn:hover {
        color: white;
    }

    #chat-messages {
        flex: 1;
        padding: 15px;
        overflow-y: auto;
        background: #f9fafb;
        display: flex;
        flex-direction: column;
        gap: 10px;
    }

    #chat-messages::-webkit-scrollbar {
        width: 6px;
    }

    #chat-messages::-webkit-scrollbar-thumb {
        background-color: rgba(0, 0, 0, 0.1);
        border-radius: 3px;
    }

    .msg {
        max-width: 80%;
        padding: 10px 14px;
        border-radius: 12px;
        font-size: 14px;
        line-height: 1.4;
        position: relative;
        word-wrap: break-word;
        animation: msg-pop 0.3s ease-out;
    }

    @keyframes msg-pop {
        from {
            opacity: 0;
            transform: translateY(10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .msg.user {
        background: var(--chat-primary);
        color: white;
        align-self: flex-end;
        border-bottom-right-radius: 2px;
    }

    .msg.agent {
        background: white;
        color: var(--chat-text);
        align-self: flex-start;
        border-bottom-left-radius: 2px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        border: 1px solid #e5e7eb;
    }

    .msg.system {
        align-self: center;
        font-size: 11px;
        color: #9ca3af;
        background: transparent;
        padding: 4px;
        border: none;
        box-shadow: none;
    }

    #chat-form {
        padding: 12px;
        background: white;
        border-top: 1px solid #f3f4f6;
        display: flex;
        gap: 8px;
        align-items: center;
    }

    #chat-input {
        flex: 1;
        padding: 10px 14px;
        border-radius: 20px;
        border: 1px solid #e5e7eb;
        background: #f9fafb;
        font-size: 14px;
        outline: none;
        transition: all 0.2s;
        font-family: inherit;
    }

    #chat-input:focus {
        background: white;
        border-color: var(--chat-primary);
        box-shadow: 0 0 0 2px rgba(79, 70, 229, 0.1);
    }

    #chat-send {
        background: var(--chat-primary);
        color: white;
        border: none;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.2s;
    }

    #chat-send:hover {
        background: #4338ca;
    }

    .typing-dots {
        display: inline-flex;
        gap: 4px;
        padding: 4px 8px;
    }

    .typing-dots span {
        width: 6px;
        height: 6px;
        background: #9ca3af;
        border-radius: 50%;
        animation: typing 1.4s infinite ease-in-out both;
    }

    .typing-dots span:nth-child(1) {
        animation-delay: -0.32s;
    }

    .typing-dots span:nth-child(2) {
        animation-delay: -0.16s;
    }

    @keyframes typing {

        0%,
        80%,
        100% {
            transform: scale(0);
        }

        40% {
            transform: scale(1);
        }
    }

    @media (max-width: 760px) {
        #chat-container {
            width: calc(100% - 40px);
            height: 80vh;
            bottom: 80px;
        }
    }
</style>

<div id="live-chat-root">
    <div id="chat-container">
        <div id="chat-header">
            <div style="display:flex; align-items:center; gap:8px;">
                <i class="fas fa-headset"></i> Customer Support
            </div>
            <button id="chat-close-btn"><i class="fas fa-chevron-down"></i></button>
        </div>

        <div id="chat-messages">
            <div class="msg system">Welcome! How can we help you?</div>
        </div>

        <form id="chat-form" autocomplete="off">
            <input id="chat-input" type="text" placeholder="Type a message..." />
            <button id="chat-send" type="submit"><i class="fas fa-paper-plane"></i></button>
        </form>
    </div>

    <button id="chat-open-btn" title="Chat with us">
        <i class="fas fa-comment-dots"></i>
    </button>
</div>

<script>
    (function() {
        // dom elements
        const openBtn = document.getElementById('chat-open-btn');
        const container = document.getElementById('chat-container');
        const closeBtn = document.getElementById('chat-close-btn');
        const messagesEl = document.getElementById('chat-messages');
        const form = document.getElementById('chat-form');
        const input = document.getElementById('chat-input');

        // config from php
        const wsHost = '<?php $cfg = include __DIR__ . '/chat_config.php';
                        echo htmlspecialchars($cfg['ws']['host'], ENT_QUOTES); ?>';
        const wsPort = <?php $cfg = include __DIR__ . '/chat_config.php';
                        echo (int)$cfg['ws']['port']; ?>;
        const useTls = <?php $cfg = include __DIR__ . '/chat_config.php';
                        echo $cfg['ws']['use_tls'] ? 'true' : 'false'; ?>;
        const wsProtocol = (useTls || location.protocol === 'https:') ? 'wss' : 'ws';
        const wsUrl = wsProtocol + '://' + wsHost + ':' + wsPort;

        let ws = null;
        let authed = false;
        let chatId = null;
        let typingTimer = null;
        let isChatOpen = false;

        // ui functions
        function toggleChat() {
            isChatOpen = !isChatOpen;
            if (isChatOpen) {
                container.classList.add('active');
                input.focus();
                if (!ws || ws.readyState === WebSocket.CLOSED) initWebSocket();
            } else {
                container.classList.remove('active');
            }
        }

        function appendMessage(text, cls) {
            const el = document.createElement('div');
            el.className = 'msg ' + cls;
            el.textContent = text;
            messagesEl.appendChild(el);
            scrollToBottom();
        }

        function showTyping() {
            if (document.getElementById('agent-typing-indicator')) return;

            const el = document.createElement('div');
            el.id = 'agent-typing-indicator';
            el.className = 'msg agent';
            el.style.width = 'fit-content';
            el.innerHTML = '<div class="typing-dots"><span></span><span></span><span></span></div>';

            messagesEl.appendChild(el);
            scrollToBottom();

            // auto remove after 2.5s if no stop signal received
            clearTimeout(typingTimer);
            typingTimer = setTimeout(removeTyping, 2500);
        }

        function removeTyping() {
            const el = document.getElementById('agent-typing-indicator');
            if (el) el.remove();
        }

        function scrollToBottom() {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }

        // websocket logic
        function connectWebSocket(token) {
            ws = new WebSocket(wsUrl);

            ws.addEventListener('open', () => {
                ws.send(JSON.stringify({
                    type: 'auth',
                    token
                }));
                authed = true;
            });

            ws.addEventListener('message', (ev) => {
                try {
                    const data = JSON.parse(ev.data);

                    if (data.type === 'error') {
                        appendMessage('Error: ' + (data.message || 'unknown'), 'system');
                    } else if (data.type === 'history') {
                        // clear initial welcome message if history exists
                        if (data.messages.length > 0) messagesEl.innerHTML = '';

                        data.messages.forEach(m => {
                            appendMessage(m.content, m.sender === 'agent' ? 'agent' : (m.sender === 'user' ? 'user' : 'system'));
                        });
                    } else if (data.type === 'message') {
                        removeTyping(); 
                        appendMessage(data.content, data.sender === 'agent' ? 'agent' : 'system');
                    } else if (data.type === 'typing') {
                        if (data.from === 'agent') {
                            data.typing ? showTyping() : removeTyping();
                        }
                    } else if (data.type === 'agent_joined') {
                        appendMessage('Agent joined the chat.', 'system');
                    } else if (data.type === 'chat_closed') {
                        appendMessage('Chat has been closed.', 'system');
                        input.disabled = true;
                        input.placeholder = "Chat closed";
                    } else if (data.type === 'new_chat') {
                        appendMessage('Looking for an agent...', 'system');
                    }

                } catch (e) {
                    console.error('ws parse error', e);
                }
            });

            ws.addEventListener('close', () => {
                authed = false;
                // only show error if chat is actually open
                if (isChatOpen) appendMessage('Reconnecting...', 'system');
                ws = null;
                setTimeout(initWebSocket, 3000);
            });
        }

        async function initWebSocket() {
            try {
                const res = await fetch('ws_token.php', {
                    credentials: 'include'
                });
                if (!res.ok) {
                    appendMessage('Please sign in to chat.', 'system');
                    return;
                }
                const j = await res.json();
                if (!j.token) {
                    appendMessage('Connection failed (No Token).', 'system');
                    return;
                }
                connectWebSocket(j.token);
            } catch (err) {
                console.error(err);
                appendMessage('Unable to connect.', 'system');
            }
        }

        // event listeners
        openBtn.addEventListener('click', toggleChat);
        closeBtn.addEventListener('click', toggleChat);

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const txt = input.value.trim();
            if (!txt) return;

            if (!ws || ws.readyState !== WebSocket.OPEN) {
                appendMessage('Connecting...', 'system');
                initWebSocket();
                return;
            }

            ws.send(JSON.stringify({
                type: 'message',
                content: txt
            }));
            appendMessage(txt, 'user');
            input.value = '';

            ws.send(JSON.stringify({
                type: 'typing',
                chat_id: chatId,
                typing: false
            }));
        });

        // typing events
        let userTypingTimer;
        input.addEventListener('input', () => {
            if (!ws || ws.readyState !== WebSocket.OPEN) return;

            ws.send(JSON.stringify({
                type: 'typing',
                chat_id: chatId,
                typing: true
            }));
            clearTimeout(userTypingTimer);
            userTypingTimer = setTimeout(() => {
                ws.send(JSON.stringify({
                    type: 'typing',
                    chat_id: chatId,
                    typing: false
                }));
            }, 1000);
        });

    })();
</script>