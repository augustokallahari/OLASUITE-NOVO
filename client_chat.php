<?php session_start(); ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Chat do Cliente</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #efeae2; }
        #chat { 
            background: #efeae2; 
            height: 400px; 
            overflow-y: scroll; 
            padding: 10px; 
            margin-bottom: 10px; 
            display: flex; 
            flex-direction: column; 
        }
        .message-wrapper { 
            display: flex; 
            margin: 5px 0; 
            max-width: 70%; 
        }
        .client .message-wrapper { justify-content: flex-end; }
        .agent .message-wrapper { justify-content: flex-start; }
        .message { 
            padding: 8px 12px; 
            border-radius: 18px; 
            max-width: 100%; 
            word-wrap: break-word; 
            position: relative; 
        }
        .client .message { 
            background: #dcf8c6; 
            border-bottom-right-radius: 4px; 
        }
        .agent .message { 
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
        form { display: flex; background: #f0f0f0; padding: 10px; border-radius: 20px; margin-top: 10px; }
        input[type="text"] { flex: 1; padding: 10px; border: none; background: white; border-radius: 20px; outline: none; }
        button { padding: 10px 16px; background: #075e54; color: white; border: none; border-radius: 20px; margin-left: 10px; cursor: pointer; }
        button:hover { background: #128c7e; }
        #chat::-webkit-scrollbar { width: 6px; }
        #chat::-webkit-scrollbar-track { background: #efeae2; }
        #chat::-webkit-scrollbar-thumb { background: #c1c1c1; border-radius: 3px; }
        .typing-indicator { 
            font-style: italic; 
            color: #666; 
            padding: 8px 12px; 
            background: transparent !important; 
            border-radius: 0; 
        }
        /* Modal */
        #modal { display: none; position: fixed; z-index: 1; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        #modal-content { background: white; margin: 15% auto; padding: 20px; border: none; width: 80%; max-width: 400px; border-radius: 10px; }
        #modal form { display: block; }
        #modal input { width: 100%; margin: 10px 0; padding: 10px; box-sizing: border-box; }
        #close { float: right; cursor: pointer; font-size: 28px; }
    </style>
</head>
<body>
    <h1>Chat com a Empresa (Cliente)</h1>
    <div id="chat"></div>
    <form onsubmit="sendMessage(event)">
        <input type="text" id="message" placeholder="Digite sua mensagem..." required disabled>
        <button type="submit" disabled>Enviar</button>
    </form>

    <div id="modal">
        <div id="modal-content">
            <span id="close">&times;</span>
            <h2>Olá! Para começar o chat</h2>
            <form id="userForm">
                <input type="text" id="name" placeholder="Seu nome" required>
                <input type="tel" id="phone" placeholder="Telefone WhatsApp (ex: +5511999999999)" required>
                <button type="submit">Entrar no Chat</button>
            </form>
        </div>
    </div>

    <script>
        <?php if (!isset($_SESSION['user'])): ?>
            document.getElementById('modal').style.display = 'block';
            const userForm = document.getElementById('userForm');
            userForm.onsubmit = function(e) {
                e.preventDefault();
                const name = document.getElementById('name').value;
                const phone = document.getElementById('phone').value;
                if (!name || !phone) return;

                fetch('set_user.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `name=${encodeURIComponent(name)}&phone=${encodeURIComponent(phone)}`
                }).then(() => {
                    document.getElementById('modal').style.display = 'none';
                    location.reload();
                });
            };
            document.getElementById('close').onclick = () => { document.getElementById('modal').style.display = 'none'; };
        <?php else: ?>
            const user = '<?php echo $_SESSION['user']; ?>';
            const receiver = 'agente';
            document.getElementById('message').disabled = false;
            document.querySelector('button').disabled = false;
        <?php endif; ?>

        let typingTimer;

        function loadMessages() {
            if (typeof user === 'undefined') return;
            fetch(`get_messages.php?user=${user}`)
                .then(response => response.json())
                .then(data => {
                    const chat = document.getElementById('chat');
                    chat.innerHTML = '';
                    data.forEach(msg => {
                        const wrapper = document.createElement('div');
                        wrapper.className = msg.sender === user ? 'message-wrapper client' : 'message-wrapper agent';
                        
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
            if (typeof user === 'undefined') return;
            fetch(`get_typing.php?sender=${receiver}&receiver=${user}`)
                .then(response => response.json())
                .then(data => {
                    console.log('Typing check (client):', data); // Debug: abra F12 > Console
                    const chat = document.getElementById('chat');
                    const existingTyping = chat.querySelector('.typing-indicator');
                    if (existingTyping) existingTyping.remove();
                    
                    if (data.is_typing) {
                        const typingDiv = document.createElement('div');
                        typingDiv.className = 'message-wrapper agent';
                        typingDiv.innerHTML = `
                            <div class="message typing-indicator">
                                <strong>Agente</strong> está digitando...
                            </div>
                        `;
                        chat.appendChild(typingDiv);
                        chat.scrollTop = chat.scrollHeight;
                    }
                });
        }

        function sendMessage(event) {
            if (typeof user === 'undefined') return;
            event.preventDefault();
            const message = document.getElementById('message').value;
            if (!message) return;

            fetch('typing.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `sender=${user}&receiver=${receiver}&is_typing=0`
            });

            fetch('send_message.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `sender=${user}&receiver=${receiver}&message=${encodeURIComponent(message)}`
            }).then(() => {
                document.getElementById('message').value = '';
                loadMessages();
            });
        }

        const messageInput = document.getElementById('message');
        messageInput.addEventListener('input', function() {
            if (typeof user === 'undefined') return;
            clearTimeout(typingTimer);
            console.log('Enviando typing=1 (client)'); // Debug
            fetch('typing.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `sender=${user}&receiver=${receiver}&is_typing=1`
            });
            typingTimer = setTimeout(() => {
                console.log('Enviando typing=0 (client)'); // Debug
                fetch('typing.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: `sender=${user}&receiver=${receiver}&is_typing=0`
                });
            }, 1500);
        });

        if (typeof user !== 'undefined') {
            loadMessages();
            setInterval(loadMessages, 3000);
            setInterval(loadTyping, 1000); // Verifica typing a cada 1s
        }
    </script>
</body>
</html>