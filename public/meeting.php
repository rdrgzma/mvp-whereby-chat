<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../src/Config.php';

// Verificar autenticação
if (!($_SESSION['liberado'] ?? false)) {
    header("Location: index.php");
    exit;
}

// Verificar expiração da sessão
if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > Config::SESSAO_DURACAO) {
    session_destroy();
    header("Location: index.php?expired=1");
    exit;
}

$nome = $_SESSION['nome'] ?? 'Anônimo';
$meetingUrl = Config::WHEREBY_ROOM_URL;
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reunião - <?= htmlspecialchars($nome) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- CSS Inline para garantir carregamento -->
    <style>
    /* Animações personalizadas */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes shake {

        0%,
        100% {
            transform: translateX(0);
        }

        25% {
            transform: translateX(-5px);
        }

        75% {
            transform: translateX(5px);
        }
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes bounceSubtle {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-5px);
        }
    }

    .animate-fade-in {
        animation: fadeIn 0.5s ease-in-out;
    }

    .animate-shake {
        animation: shake 0.5s ease-in-out;
    }

    .animate-fade-in-up {
        animation: fadeInUp 0.5s ease-out;
    }

    .animate-bounce-subtle {
        animation: bounceSubtle 0.6s ease-in-out;
    }

    /* Chat scrollbar personalizada */
    #chat-messages::-webkit-scrollbar {
        width: 6px;
    }

    #chat-messages::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 3px;
    }

    #chat-messages::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 3px;
    }

    #chat-messages::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }

    /* Frame responsivo */
    #meeting-frame {
        min-height: 400px;
    }

    @media (max-width: 1024px) {
        #meeting-frame {
            min-height: 300px;
        }
    }

    /* Estados de hover personalizados */
    .reaction:hover {
        transform: scale(1.1);
        transition: transform 0.2s ease-in-out;
    }

    /* Loading overlay */
    #loading-overlay {
        backdrop-filter: blur(2px);
    }

    /* Input focus styles */
    input:focus,
    textarea:focus {
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
        .grid {
            grid-template-columns: 1fr;
        }

        #chat-messages {
            max-height: 200px;
        }
    }

    /* Status indicator pulse */
    .pulse-green {
        animation: pulse-green 2s infinite;
    }

    @keyframes pulse-green {

        0%,
        100% {
            opacity: 1;
        }

        50% {
            opacity: 0.5;
        }
    }
    </style>

    <script>
    const currentUser = <?= json_encode($nome, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
</head>

<body class="bg-gray-50 min-h-screen">

    <!-- Header -->
    <header class="bg-white shadow-sm border-b">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <div class="w-8 h-8 bg-blue-600 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z">
                            </path>
                        </svg>
                    </div>
                    <h1 class="text-xl font-semibold text-gray-800">Sala de Reunião</h1>
                    <span class="ml-4 px-3 py-1 bg-green-100 text-green-800 text-sm rounded-full">
                        👤 <?= htmlspecialchars($nome) ?>
                    </span>
                </div>
                <div class="flex items-center space-x-4">
                    <span id="online-status" class="flex items-center text-sm text-gray-600">
                        <div class="w-2 h-2 bg-green-500 rounded-full mr-2 pulse-green"></div>
                        Online
                    </span>
                    <a href="logout.php"
                        class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition-all duration-200 flex items-center"
                        onclick="return confirm('Tem certeza que deseja sair da reunião?')">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1">
                            </path>
                        </svg>
                        Sair
                    </a>
                </div>
            </div>
        </div>
    </header>

    <div class="max-w-7xl mx-auto p-4">
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6 h-[calc(100vh-120px)]">

            <!-- Área do Vídeo -->
            <div class="lg:col-span-3 bg-white rounded-xl shadow-lg overflow-hidden relative">
                <div class="bg-gray-800 text-white px-4 py-2 flex items-center justify-between">
                    <span class="text-sm font-medium">Videochamada</span>
                    <button id="toggle-fullscreen"
                        class="bg-gray-700 hover:bg-gray-600 px-3 py-1 rounded text-sm transition-colors">
                        🔍 Tela Cheia
                    </button>
                </div>

                <iframe id="meeting-frame" src="<?= htmlspecialchars($meetingUrl) ?>"
                    class="w-full h-full min-h-[500px]"
                    allow="camera; microphone; fullscreen; display-capture; autoplay" allowfullscreen>
                </iframe>

                <!-- Overlay de carregamento -->
                <div id="loading-overlay" class="absolute inset-0 bg-gray-100 flex items-center justify-center">
                    <div class="text-center">
                        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
                        <p class="text-gray-600">Carregando sala de reunião...</p>
                        <p class="text-sm text-gray-500 mt-2">Aguarde enquanto conectamos você...</p>
                    </div>
                </div>
            </div>

            <!-- Chat Lateral -->
            <div class="lg:col-span-1 bg-white rounded-xl shadow-lg flex flex-col">
                <!-- Header do Chat -->
                <div class="bg-blue-600 text-white px-4 py-3 rounded-t-xl">
                    <h2 class="font-semibold flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z">
                            </path>
                        </svg>
                        Chat da Reunião
                    </h2>
                </div>

                <!-- Mensagens -->
                <div id="chat-messages" class="flex-1 p-4 overflow-y-auto max-h-96 bg-gray-50">
                    <div class="text-center text-gray-500 text-sm animate-pulse">
                        <div class="inline-block animate-spin rounded-full h-4 w-4 border-b-2 border-blue-600 mr-2">
                        </div>
                        Carregando mensagens...
                    </div>
                </div>

                <!-- Input de Mensagem -->
                <div class="border-t p-4">
                    <div class="flex gap-2 mb-3">
                        <input type="text" id="chat-input" placeholder="Digite sua mensagem..."
                            class="flex-1 border border-gray-300 rounded-lg px-3 py-2 text-sm focus:border-blue-500 focus:ring-1 focus:ring-blue-200 outline-none"
                            maxlength="500">
                        <button id="send-message"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-colors disabled:opacity-50"
                            disabled>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Reações -->
                    <div class="flex gap-2 mb-3 flex-wrap">
                        <button
                            class="reaction bg-gray-100 hover:bg-gray-200 px-3 py-1 rounded-full text-sm transition-colors"
                            data-emoji="👍" title="Gostei">👍</button>
                        <button
                            class="reaction bg-gray-100 hover:bg-gray-200 px-3 py-1 rounded-full text-sm transition-colors"
                            data-emoji="❤️" title="Amei">❤️</button>
                        <button
                            class="reaction bg-gray-100 hover:bg-gray-200 px-3 py-1 rounded-full text-sm transition-colors"
                            data-emoji="😄" title="Engraçado">😄</button>
                        <button
                            class="reaction bg-gray-100 hover:bg-gray-200 px-3 py-1 rounded-full text-sm transition-colors"
                            data-emoji="👏" title="Parabéns">👏</button>
                    </div>

                    <!-- Levantar Mão -->
                    <button id="raise-hand"
                        class="w-full bg-yellow-500 hover:bg-yellow-600 text-white font-medium py-2 rounded-lg transition-all duration-200 transform hover:scale-105">
                        ✋ Levantar a Mão
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script>
    // JavaScript corrigido e robusto
    $(document).ready(function() {
        const chatBox = $("#chat-messages");
        const input = $("#chat-input");
        const sendBtn = $("#send-message");
        const raiseBtn = $("#raise-hand");
        const reactionBtns = $(".reaction");
        const loadingOverlay = $("#loading-overlay");
        const meetingFrame = $("#meeting-frame");

        let isHandRaised = false;
        const CHAT_REFRESH_INTERVAL = 3000;
        const HAND_COOLDOWN = 15000;

        // Função para carregar mensagens
        function loadMessages() {
            $.ajax({
                url: "chat-handler.php",
                method: "POST",
                data: {
                    action: "get"
                },
                dataType: "json",
                timeout: 10000,
                success: function(response) {
                    if (Array.isArray(response)) {
                        displayMessages(response);
                        updateOnlineStatus(true);
                    } else {
                        console.warn("Resposta inválida do servidor:", response);
                    }
                },
                error: function(xhr, status, error) {
                    console.error("Erro ao carregar mensagens:", error);
                    updateOnlineStatus(false);
                    showError("Erro ao carregar mensagens");
                }
            });
        }

        // Função para exibir mensagens (CORRIGIDA)
        function displayMessages(messages) {
            chatBox.empty();

            if (!messages || messages.length === 0) {
                chatBox.append(
                    '<div class="text-center text-gray-500 text-sm py-4">Nenhuma mensagem ainda. Seja o primeiro a falar!</div>'
                    );
                return;
            }

            messages.forEach(function(msg) {
                // VALIDAÇÃO CRUCIAL: verificar se msg existe e tem as propriedades necessárias
                if (!msg || typeof msg !== 'object') {
                    console.warn("Mensagem inválida:", msg);
                    return;
                }

                // Garantir que as propriedades existem com valores padrão
                const userName = safeString(msg.user_name || msg.user || 'Usuário');
                const message = safeString(msg.message || '');
                const messageType = safeString(msg.message_type || 'text');
                const createdAt = msg.created_at || new Date().toISOString();

                if (!message.trim()) {
                    return; // Pular mensagens vazias
                }

                const time = formatTime(createdAt);
                const isCurrentUser = userName === currentUser;
                let messageClass = 'mb-2 p-2 rounded-lg text-sm ';

                switch (messageType) {
                    case 'action':
                        messageClass += 'bg-yellow-100 text-yellow-800 text-center';
                        break;
                    case 'reaction':
                        messageClass += 'bg-blue-50 text-center text-2xl';
                        break;
                    default:
                        messageClass += isCurrentUser ? 'bg-blue-100 text-blue-900 ml-4' :
                            'bg-white border mr-4';
                }

                const messageHtml = `
                        <div class="${messageClass}">
                            ${messageType !== 'reaction' ? `<div class="font-semibold text-xs text-gray-600 mb-1">${escapeHtml(userName)} <span class="font-normal">${time}</span></div>` : ''}
                            <div>${escapeHtml(message)}</div>
                        </div>
                    `;
                chatBox.append(messageHtml);
            });

            scrollToBottom();
        }

        // Função para formatar tempo
        function formatTime(dateString) {
            try {
                const date = new Date(dateString);
                if (isNaN(date.getTime())) {
                    return new Date().toLocaleTimeString('pt-BR', {
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                }
                return date.toLocaleTimeString('pt-BR', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
            } catch (e) {
                return new Date().toLocaleTimeString('pt-BR', {
                    hour: '2-digit',
                    minute: '2-digit'
                });
            }
        }

        // Função para garantir string segura (CORRIGIDA)
        function safeString(value) {
            if (value === null || value === undefined) {
                return '';
            }
            return String(value);
        }

        // Função escapeHtml CORRIGIDA - principal causa do erro
        function escapeHtml(text) {
            // Verificar se text é null, undefined ou não é string
            if (text === null || text === undefined) {
                return '';
            }

            // Converter para string se não for
            const str = String(text);

            const map = {
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            };

            return str.replace(/[&<>"']/g, function(m) {
                return map[m];
            });
        }

        // Função para enviar mensagem
        function sendMessage() {
            const message = input.val().trim();
            if (message === "") return;

            sendBtn.prop("disabled", true);

            $.ajax({
                url: "chat-handler.php",
                method: "POST",
                data: {
                    action: "send",
                    message: message
                },
                dataType: "json",
                timeout: 10000,
                success: function(response) {
                    if (response && response.success) {
                        input.val("");
                        loadMessages();
                    } else {
                        showError("Erro ao enviar mensagem");
                    }
                },
                error: function() {
                    showError("Erro de conexão ao enviar mensagem");
                },
                complete: function() {
                    sendBtn.prop("disabled", input.val().trim() === "");
                }
            });
        }

        // Função para levantar mão
        function raiseHand() {
            if (isHandRaised) return;

            isHandRaised = true;
            raiseBtn.prop("disabled", true).removeClass("bg-yellow-500 hover:bg-yellow-600").addClass(
                "bg-gray-400").html("🕐 Aguarde...");

            $.ajax({
                url: "chat-handler.php",
                method: "POST",
                data: {
                    action: "raise_hand"
                },
                dataType: "json",
                success: function(response) {
                    if (response && response.success) {
                        loadMessages();
                    }
                },
                complete: function() {
                    setTimeout(function() {
                        isHandRaised = false;
                        raiseBtn.prop("disabled", false).removeClass("bg-gray-400")
                            .addClass("bg-yellow-500 hover:bg-yellow-600").html(
                                "✋ Levantar a Mão");
                    }, HAND_COOLDOWN);
                }
            });
        }

        // Função para enviar reação
        function sendReaction(emoji) {
            $.ajax({
                url: "chat-handler.php",
                method: "POST",
                data: {
                    action: "reaction",
                    emoji: emoji
                },
                success: function() {
                    loadMessages();
                }
            });
        }

        // Função para atualizar status online
        function updateOnlineStatus(isOnline) {
            const statusEl = $("#online-status");
            if (isOnline) {
                statusEl.html('<div class="w-2 h-2 bg-green-500 rounded-full mr-2 pulse-green"></div>Online')
                    .removeClass("text-red-600").addClass("text-gray-600");
            } else {
                statusEl.html('<div class="w-2 h-2 bg-red-500 rounded-full mr-2"></div>Reconectando...')
                    .removeClass("text-gray-600").addClass("text-red-600");
            }
        }

        // Função para mostrar erro
        function showError(message) {
            const errorHtml =
                `<div class="bg-red-100 text-red-700 text-sm p-2 rounded mb-2">⚠️ ${escapeHtml(message)}</div>`;
            chatBox.prepend(errorHtml);
            setTimeout(() => chatBox.find(".bg-red-100").first().fadeOut(), 5000);
        }

        // Função para scroll
        function scrollToBottom() {
            chatBox.scrollTop(chatBox[0].scrollHeight);
        }

        // Event listeners
        sendBtn.on("click", sendMessage);
        input.on("keypress", function(e) {
            if (e.which === 13) sendMessage();
        });

        input.on("input", function() {
            const isEmpty = $(this).val().trim() === "";
            sendBtn.prop("disabled", isEmpty).toggleClass("opacity-50", isEmpty);
        });

        raiseBtn.on("click", raiseHand);

        reactionBtns.on("click", function() {
            const emoji = $(this).data("emoji");
            if (emoji) sendReaction(emoji);
        });

        $("#toggle-fullscreen").on("click", function() {
            const frame = meetingFrame[0];
            if (!document.fullscreenElement && frame.requestFullscreen) {
                frame.requestFullscreen();
            } else if (document.exitFullscreen) {
                document.exitFullscreen();
            }
        });

        // Remover loading após carregamento
        meetingFrame.on("load", function() {
            setTimeout(() => loadingOverlay.fadeOut(), 2000);
        });

        setTimeout(() => {
            if (loadingOverlay.is(":visible")) loadingOverlay.fadeOut();
        }, 10000);

        // Inicializar
        loadMessages();
        setInterval(loadMessages, CHAT_REFRESH_INTERVAL);
        input.focus();
    });
    </script>
</body>

</html>