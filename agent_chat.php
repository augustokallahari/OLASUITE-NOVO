<?php session_start(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Terminal do Agente</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: Arial, sans-serif; margin: 0; display: flex; height: 100vh; background: #efeae2; }
        #nav-bar { width: 60px; background: #075e54; display: flex; flex-direction: column; align-items: center; padding-top: 20px; }
        .nav-icon { color: white; font-size: 24px; padding: 15px; cursor: pointer; width: 100%; text-align: center; }
        .nav-icon:hover { background: #128c7e; }
        .nav-icon.active { background: #25d366; }
        #main-content { flex: 1; display: flex; }
        #sidebar { width: 30%; background: #f0f0f0; border-right: 1px solid #ccc; overflow-y: auto; }
        #chat-area { flex: 1; display: flex; flex-direction: column; background: #efeae2; }
        #chat { 
            flex: 1; 
            overflow-y: scroll; 
            padding: 10px; 
            display: flex; 
            flex-direction: column; 
        }
        .message-wrapper { 
            display: flex; 
            margin: 5px 0; 
            max-width: 70%; 
        }
        .agent .message-wrapper { justify-content: flex-end; }
        .client .message-wrapper { justify-content: flex-start; }
        .message { 
            padding: 8px 12px; 
            border-radius: 18px; 
            max-width: 100%; 
            word-wrap: break-word; 
            position: relative; 
        }
        .agent .message { 
            background: #dcf8c6; 
            border-bottom-right-radius: 4px; 
        }
        .client .message { 
            background: #fff; 
            border-bottom-left-radius: 4px; 
            box-shadow: 0 1px 2px rgba(0,0,0,0.1); 
        }
        .timestamp { 
            font-size: 11px; 
            color: #667781; 
            margin-top: 2px; 
            text-align: right; 
            padding-right: 4px; 
        }
        #input-form { display: flex; background: #f0f0f0; padding: 10px; border-radius: 20px; margin: 10px; }
        input[type="text"] { flex: 1; padding: 10px; border: none; background: white; border-radius: 20px; outline: none; }
        button { padding: 10px 16px; background: #075e54; color: white; border: none; border-radius: 20px; margin-left: 10px; cursor: pointer; }
        button:hover { background: #128c7e; }
        #chat::-webkit-scrollbar { width: 6px; }
        #chat::-webkit-scrollbar-track { background: #efeae2; }
        #chat::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 3px; }
        .chat-item { padding: 15px; border-bottom: 1px solid #ddd; cursor: pointer; display: flex; flex-direction: column; }
        .chat-item:hover { background: #e0e0e0; }
        .chat-item.active { background: #d1e7dd; }
        .chat-name { font-weight: bold; margin-bottom: 5px; }
        .chat-preview { font-size: 14px; color: #666; margin-bottom: 5px; }
        .chat-time { font-size: 12px; color: #999; align-self: flex-end; }
        h1 { margin: 0; padding: 10px; background: #075e54; color: white; }
        h2 { margin: 10px; color: #075e54; }
        .typing-indicator { 
            font-style: italic; 
            color: #666; 
            padding: 8px 12px; 
            background: transparent !important; 
            border-radius: 0; 
        }
        #config-page { padding: 20px; flex: 1; }
    </style>
</head>
<body>
    <div id="nav-bar">
        <div class="nav-icon active" onclick="showPage('chat')"><i class="fas fa-home"></i></div>
        <div class="nav-icon" onclick="showPage('config')"><i class="fas fa-cog"></i></div>
    </div>
    <div id="main-content">
        <!-- Chat Area -->
        <div id="chat-page">
            <div id="sidebar">
                <h2>Chats</h2>
                <div id="chats-list"></div>
            </div>
            <div id="chat-area">
                <h1>Chat Ativo</h1>
                <div id="chat"></div>
                <form id="input-form" onsubmit="sendMessage(event)">
                    <input type="text" id="message" placeholder="Digite sua resposta..." required disabled>
                    <button type="submit" disabled>Enviar</button>
                </form>
            </div>
        </div>

        <!-- Config Area -->
        <div id="config-page" style="display: none;">
            <iframe src="config.php" style="width: 100%; height: 100vh; border: none;"></iframe>
        </div>
    </div>

    <script>
        const user = 'agente';
        let currentReceiver = '';
        let typingTimer;

        function showPage(page) {
            // Remove active de nav
            document.querySelectorAll('.nav-icon').forEach(el => el.classList.remove('active'));
            event.currentTarget.classList.add('active');
            
            // Mostra/esconde páginas
            if (page === 'chat') {
                document.getElementById('chat-page').style.display = 'flex';
                document.getElementById('config-page').style.display = 'none';
                loadClients(); // Recarrega chats
            } else {
                document.getElementById('chat-page').style.display = 'none';
                document.getElementById('config-page').style.display = 'block';
            }
        }

        // Resto do JS igual ao anterior (loadClients, etc.)
        function loadClients() {
            fetch('get_clients.php')
                .then(response => response.json())
                .then(data => {
                    const list = document.getElementById('chats-list');
                    list.innerHTML = '';
                    data.forEach(client => {
                        const item = document.createElement('div');
                        item.className = 'chat-item';
                        item.innerHTML = `
                            <div class="chat-name">${client.name}</div>
                            <div class="chat-preview">${client.preview || 'Sem mensagens ainda'}</div>
                            <div class="chat-time">${client.last_time || ''}</div>
                        `;
                        item.onclick = () => selectClient(client.name);
                        list.appendChild(item);
                    });
                });
        }

        function selectClient(name) {
            currentReceiver = name;
            document.querySelectorAll('.chat-item').forEach(el => el.classList.remove('active'));
            event.currentTarget.classList.add('active');
            document.getElementById('message').disabled = false;
            document.querySelector('#input-form button').disabled = false;
            loadMessages();
        }

        function loadMessages() {
            if (!currentReceiver) return;
            fetch(`get_messages.php?client=${currentReceiver}`)
                .then(response => response.json())
                .then(data => {
                    const chat = document.getElementById('chat');
                    chat.innerHTML = '';
                    data.forEach(msg => {
                        const wrapper = document.createElement('div');
                        wrapper.className = msg.sender === user ? 'message-wrapper agent' : 'message-wrapper client';
                        
                        const messageDiv = document.createElement('div');
                        messageDiv.className = 'message';
                        messageDiv.innerHTML = `${msg.message}`;
                        
                        const timeDiv = document.createElement('div');
                        timeDiv.className = 'timestamp';
                        timeDiv.innerHTML = new Date(msg.timestamp).toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
                        
                        wrapper.appendChild(messageDiv);
                        wrapper.appendChild(timeDiv);
                        chat.appendChild(wrapper);
                    });
                    chat.scrollTop = chat.scrollHeight;
                });
        }

        function loadTyping() {
            if (!currentReceiver) return;
            fetch(`get_typing.php?sender=${currentReceiver}&receiver=${user}`)
                .then(response => response.json())
                .then(data => {
                    console.log('Typing check (agente):', data, 'para', currentReceiver);
                    const chat = document.getElementById('chat');
                    const existingTyping = chat.querySelector('.typing-indicator');
                    if (existingTyping) existingTyping.remove();
                    
                    if (data.is_typing) {
                        const typingDiv = document.createElement('div');
                        typingDiv.className = 'message-wrapper client';
                        typingDiv.innerHTML = `
                            <div class="message typing-indicator">
                                <strong>${currentReceiver}</strong> está digitando...
                            </div>
                        `;
                        chat.appendChild(typingDiv);
                        chat.scrollTop = chat.scrollHeight;
                    }
                });
        }

        function sendMessage(event) {
            if (!currentReceiver) return;
            event.preventDefault();
            const message = document.getElementById('message').value;
            if (!message) return;

            fetch('typing.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `sender=${user}&receiver=${currentReceiver}&is_typing=0`
            });

            fetch('send_message.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `sender=${user}&receiver=${currentReceiver}&message=${encodeURIComponent(message)}`
            }).then(() => {
                document.getElementById('message').value = '';
                loadMessages();
                loadClients();
            });
        }

        const messageInput = document.getElementById('message');
        messageInput.addEventListener('input', function() {
            if (!currentReceiver) return;
            clearTimeout(typingTimer);
            console.log('Enviando typing=1 (agente) para', currentReceiver);
            fetch('typing.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `sender=${user}&receiver=${currentReceiver}&is_typing=1`
            });
            typingTimer = setTimeout(() => {
                console.log('Enviando typing=0 (agente) para', currentReceiver);
                fetch('typing.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `sender=${user}&receiver=${currentReceiver}&is_typing=0`
                });
            }, 1500);
        });

        loadClients();
        setInterval(() => {
            loadClients();
            if (currentReceiver) loadMessages();
        }, 5000);
        setInterval(() => { if (currentReceiver) loadTyping(); }, 1000);
    </script>
</body>
</html>