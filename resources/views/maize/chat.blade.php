<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KilimoAI - Tanzania Maize Assistant</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .msg-bubble { max-width: 85%; }
        .typing { font-style: italic; opacity: 0.7; }
    </style>
</head>
<body class="bg-gray-50 text-gray-900 h-screen flex flex-col">

    <!-- Header -->
    <header class="bg-green-700 text-white px-6 py-4 shadow-md">
        <div class="max-w-6xl mx-auto flex justify-between items-center">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center text-green-700 font-bold">
                    🌽
                </div>
                <div>
                    <h1 class="text-lg font-bold tracking-tight">KilimoAI</h1>
                    <p class="text-xs text-green-100">Tanzania Maize Farming Assistant</p>
                </div>
            </div>
            <div class="text-sm text-green-100">
                Groq API · llama-3.3-70b-versatile · Laravel 11
            </div>
        </div>
    </header>

    <main class="flex-1 max-w-6xl mx-auto w-full p-4 overflow-y-auto flex flex-col">
        <div class="mb-4 text-sm text-gray-500">
            Ask about maize farming in Tanzania &mdash; planting seasons, diseases, fertilizer, irrigation, harvesting, and more.
        </div>

        <!-- Chat messages -->
        <div id="chatContainer" class="flex-1 overflow-y-auto space-y-4 pb-4">
            <!-- Messages will be injected here -->
        </div>

        <!-- Typing indicator -->
        <div id="typingIndicator" class="hidden mb-4">
            <div class="bg-white p-3 rounded-xl shadow-sm inline-block">
                <span class="text-gray-500 text-sm typing">KilimoAI is typing...</span>
            </div>
        </div>

        <!-- Error message -->
        <div id="errorBanner" class="hidden mb-4 p-3 bg-red-50 border border-red-200 rounded-lg text-red-700 text-sm flex items-center gap-2">
            <span>⚠️</span>
            <span id="errorText"></span>
        </div>

        <!-- New conversation hint -->
        <div id="newConvoHint" class="hidden mb-2 text-xs text-gray-400 text-center">
            Start a new conversation below
        </div>
    </main>

    <!-- Composer -->
    <footer class="bg-white border-t border-gray-200 p-4">
        <div class="max-w-6xl mx-auto flex gap-2">
            <input type="text" id="messageInput"
                   placeholder="Ask about maize farming in Tanzania..."
                   class="flex-1 px-4 py-3 rounded-xl border border-gray-300 focus:ring-2 focus:ring-green-500 focus:border-green-500 outline-none text-gray-900 placeholder-gray-400"
                   autocomplete="off">
            <button id="sendBtn"
                    class="bg-green-700 hover:bg-green-800 text-white px-6 py-3 rounded-xl font-medium transition-colors disabled:opacity-50 disabled:cursor-not-allowed"
                    :disabled>
                Send
            </button>
        </div>
        <div class="max-w-6xl mx-auto mt-2 flex gap-3">
            <button id="newConvoBtn" class="text-xs text-gray-500 hover:text-gray-700 underline">
                New Conversation
            </button>
            <button id="loadHistoryBtn" class="text-xs text-gray-500 hover:text-gray-700 underline">
                Load History
            </button>
        </div>
    </footer>

    <script>
        const chatContainer = document.getElementById('chatContainer');
        const messageInput = document.getElementById('messageInput');
        const sendBtn = document.getElementById('sendBtn');
        const typingIndicator = document.getElementById('typingIndicator');
        const errorBanner = document.getElementById('errorBanner');
        const errorText = document.getElementById('errorText');
        const newConvoBtn = document.getElementById('newConvoBtn');
        const loadHistoryBtn = document.getElementById('loadHistoryBtn');
        const newConvoHint = document.getElementById('newConvoHint');

        let currentConversationUuid = null;
        let conversationMessages = [];

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatTime(timestamp) {
            return new Date(timestamp).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        }

        function addMessage(role, text, time = null) {
            const isUser = role === 'user';
            const div = document.createElement('div');
            div.className = 'flex ' + (isUser ? 'justify-end' : 'justify-start');

            const bubble = document.createElement('div');
            bubble.className = 'msg-bubble p-3 rounded-xl shadow-sm break-words ' +
                (isUser
                    ? 'bg-green-700 text-white rounded-tr-none'
                    : 'bg-white border border-gray-200 text-gray-900 rounded-tl-none');
            bubble.innerHTML = escapeHtml(text).replace(/\n/g, '<br>');

            const timeSpan = document.createElement('div');
            timeSpan.className = 'text-xs ' + (isUser ? 'text-green-200' : 'text-gray-400') + ' mt-1 ' + (isUser ? 'text-right' : 'text-left');
            timeSpan.textContent = time || formatTime(new Date());

            div.appendChild(bubble);
            div.appendChild(timeSpan);
            chatContainer.appendChild(div);
            chatContainer.scrollTop = chatContainer.scrollHeight;
        }

        function showError(msg) {
            errorText.textContent = msg;
            errorBanner.classList.remove('hidden');
        }

        function hideError() {
            errorBanner.classList.add('hidden');
        }

        function setLoading(loading) {
            sendBtn.disabled = loading;
            messageInput.disabled = loading;
            typingIndicator.classList.toggle('hidden', !loading);
            if (!loading) chatContainer.scrollTop = chatContainer.scrollHeight;
        }

        async function sendMessage() {
            const text = messageInput.value.trim();
            if (!text) return;
            hideError();

            addMessage('user', text);
            conversationMessages.push({ role: 'user', message: text });
            messageInput.value = '';
            setLoading(true);

            try {
                const response = await fetch('/api/maize/ask', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        message: text,
                        conversation_uuid: currentConversationUuid,
                    }),
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    showError(data.error || 'An error occurred. Please try again.');
                    setLoading(false);
                    return;
                }

                currentConversationUuid = data.conversation_uuid;
                conversationMessages.push({ role: 'assistant', message: data.message });
                addMessage('assistant', data.message);

                newConvoHint.classList.remove('hidden');
            } catch (err) {
                showError('Network error. Please check your connection and try again.');
            } finally {
                setLoading(false);
            }
        }

        async function loadHistory(uuid) {
            setLoading(true);
            try {
                const response = await fetch(`/api/maize/history/${uuid}`);
                const data = await response.json();

                if (!data.success) {
                    showError('Failed to load conversation history.');
                    setLoading(false);
                    return;
                }

                currentConversationUuid = data.conversation_uuid;
                conversationMessages = data.messages.map(m => ({ role: m.role, message: m.message }));
                chatContainer.innerHTML = '';
                data.messages.forEach(m => addMessage(m.role, m.message, m.created_at));
                newConvoHint.classList.remove('hidden');
            } catch (err) {
                showError('Failed to load history.');
            } finally {
                setLoading(false);
            }
        }

        async function startNewConversation() {
            currentConversationUuid = null;
            conversationMessages = [];
            chatContainer.innerHTML = '';
            newConvoHint.classList.add('hidden');
            hideError();
            messageInput.focus();
        }

        sendBtn.addEventListener('click', sendMessage);

        messageInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        newConvoBtn.addEventListener('click', startNewConversation);

        loadHistoryBtn.addEventListener('click', () => {
            const uuid = prompt('Enter conversation UUID:');
            if (uuid) loadHistory(uuid);
        });

        // Initialize
        document.addEventListener('DOMContentLoaded', () => {
            messageInput.focus();
        });
    </script>
</body>
</html>
