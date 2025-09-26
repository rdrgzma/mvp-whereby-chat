$(document).ready(function() {
    const chatBox = $("#chat-messages");
    const input = $("#chat-input");
    const sendBtn = $("#send-message");
    const raiseBtn = $("#raise-hand");
    const reactionBtns = $(".reaction");
    const loadingOverlay = $("#loading-overlay");
    const meetingFrame = $("#meeting-frame");
    
    let isHandRaised = false;
    let lastMessageId = 0;
    
    // Configurações
    const CHAT_REFRESH_INTERVAL = 3000; // 3 segundos
    const HAND_COOLDOWN = 15000; // 15 segundos
    
    // Inicialização
    function init() {
        loadMessages();
        setupEventListeners();
        startChatRefresh();
        handleFrameLoad();
        
        // Foco no input
        input.focus();
    }
    
    // Event Listeners
    function setupEventListeners() {
        // Enviar mensagem
        sendBtn.on("click", sendMessage);
        input.on("keypress", function(e) {
            if (e.which === 13) { // Enter
                sendMessage();
            }
        });
        
        // Levantar mão
        raiseBtn.on("click", raiseHand);
        
        // Reações
        reactionBtns.on("click", function() {
            const emoji = $(this).data("emoji");
            sendReaction(emoji);
        });
        
        // Tela cheia
        $("#toggle-fullscreen").on("click", toggleFullscreen);
        
        // Verificar se o input não está vazio
        input.on("input", function() {
            const isEmpty = $(this).val().trim() === "";
            sendBtn.prop("disabled", isEmpty).toggleClass("opacity-50", isEmpty);
        });
    }
    
    // Carregar mensagens
    function loadMessages() {
        $.ajax({
            url: "chat-handler.php",
            method: "POST",
            data: { action: "get" },
            dataType: "json",
            timeout: 5000,
            success: function(response) {
                if (Array.isArray(response)) {
                    displayMessages(response);
                    updateOnlineStatus(true);
                } else {
                    console.error("Resposta inválida:", response);
                }
            },
            error: function(xhr, status, error) {
                console.error("Erro ao carregar mensagens:", error);
                updateOnlineStatus(false);
                showError("Erro ao carregar mensagens. Tentando reconectar...");
            }
        });
    }
    
    // Exibir mensagens
    function displayMessages(messages) {
        chatBox.empty();
        
        if (messages.length === 0) {
            chatBox.append(`
                <div class="text-center text-gray-500 text-sm py-4">
                    Nenhuma mensagem ainda. Seja o primeiro a falar!
                </div>
            `);
            return;
        }
        
        messages.forEach(function(msg, index) {
            const messageHtml = formatMessage(msg, index > lastMessageId);
            chatBox.append(messageHtml);
        });
        
        lastMessageId = messages.length - 1;
        scrollToBottom();
    }
    
    // Formatar mensagem
    function formatMessage(msg, isNew = false) {
        const time = new Date(msg.created_at).toLocaleTimeString('pt-BR', {
            hour: '2-digit',
            minute: '2-digit'
        });
        
        const isCurrentUser = msg.user_name === currentUser;
        const animationClass = isNew ? 'animate-bounce-subtle' : '';
        
        let messageClass = 'mb-2 p-2 rounded-lg text-sm ';
        let contentClass = '';
        
        switch (msg.message_type) {
            case 'action':
                messageClass += 'bg-yellow-100 text-yellow-800 text-center';
                contentClass = 'font-medium';
                break;
            case 'reaction':
                messageClass += 'bg-blue-50 text-center';
                contentClass = 'text-2xl';
                break;
            default:
                if (isCurrentUser) {
                    messageClass += 'bg-blue-100 text-blue-900 ml-4';
                } else {
                    messageClass += 'bg-white border mr-4';
                }
        }
        
        return `
            <div class="${messageClass} ${animationClass}">
                ${msg.message_type !== 'reaction' ? `<div class="font-semibold text-xs text-gray-600 mb-1">${escapeHtml(msg.user_name)} <span class="font-normal">${time}</span></div>` : ''}
                <div class="${contentClass}">${escapeHtml(msg.message)}</div>
            </div>
        `;
    }
    
    // Enviar mensagem
    function sendMessage() {
        const message = input.val().trim();
        if (message === "") return;
        
        sendBtn.prop("disabled", true).html(`
            <div class="flex items-center">
                <div class="animate-spin rounded-full h-4 w-4 border-b-2 border-white mr-2"></div>
                Enviando...
            </div>
        `);
        
        $.ajax({
            url: "chat-handler.php",
            method: "POST",
            data: { 
                action: "send", 
                message: message 
            },
            dataType: "json",
            timeout: 5000,
            success: function(response) {
                if (response.success) {
                    input.val("");
                    loadMessages();
                } else {
                    showError("Erro ao enviar mensagem: " + (response.error || "Erro desconhecido"));
                }
            },
            error: function(xhr, status, error) {
                showError("Erro ao enviar mensagem. Tente novamente.");
            },
            complete: function() {
                sendBtn.prop("disabled", false).html(`
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                    </svg>
                `);
            }
        });
    }
    
    // Levantar mão
    function raiseHand() {
        if (isHandRaised) return;
        
        isHandRaised = true;
        raiseBtn.prop("disabled", true)
                .removeClass("bg-yellow-500 hover:bg-yellow-600")
                .addClass("bg-gray-400")
                .html("🕐 Aguarde...");
        
        // Tocar som (se disponível)
        try {
            const audio = new Audio("assets/notification.mp3");
            audio.play().catch(() => {
                // Som não disponível, continuar normalmente
            });
        } catch (e) {
            // Ignorar erro de som
        }
        
        $.ajax({
            url: "chat-handler.php",
            method: "POST",
            data: { action: "raise_hand" },
            dataType: "json",
            success: function(response) {
                if (response.success) {
                    loadMessages();
                } else {
                    showError("Erro ao levantar a mão");
                }
            },
            error: function() {
                showError("Erro ao levantar a mão");
            },
            complete: function() {
                setTimeout(function() {
                    isHandRaised = false;
                    raiseBtn.prop("disabled", false)
                            .removeClass("bg-gray-400")
                            .addClass("bg-yellow-500 hover:bg-yellow-600")
                            .html("✋ Levantar a Mão");
                }, HAND_COOLDOWN);
            }
        });
    }
    
    // Enviar reação
    function sendReaction(emoji) {
        $.ajax({
            url: "chat-handler.php",
            method: "POST",
            data: { 
                action: "reaction", 
                emoji: emoji 
            },
            dataType: "json",
            success: function(response) {
                if (response.success) {
                    loadMessages();
                }
            },
            error: function() {
                showError("Erro ao enviar reação");
            }
        });
    }
    
    // Tela cheia
    function toggleFullscreen() {
        const frame = meetingFrame[0];
        if (!document.fullscreenElement) {
            if (frame.requestFullscreen) {
                frame.requestFullscreen();
            } else if (frame.webkitRequestFullscreen) {
                frame.webkitRequestFullscreen();
            }
        } else {
            if (document.exitFullscreen) {
                document.exitFullscreen();
            } else if (document.webkitExitFullscreen) {
                document.webkitExitFullscreen();
            }
        }
    }
    
    // Atualizar status online
    function updateOnlineStatus(isOnline) {
        const statusEl = $("#online-status");
        if (isOnline) {
            statusEl.html(`
                <div class="w-2 h-2 bg-green-500 rounded-full mr-2 animate-pulse"></div>
                Online
            `).removeClass("text-red-600").addClass("text-gray-600");
        } else {
            statusEl.html(`
                <div class="w-2 h-2 bg-red-500 rounded-full mr-2"></div>
                Reconectando...
            `).removeClass("text-gray-600").addClass("text-red-600");
        }
    }
    
    // Mostrar erro
    function showError(message) {
        const errorHtml = `
            <div class="bg-red-100 text-red-700 text-sm p-2 rounded mb-2 animate-bounce-subtle">
                ⚠️ ${message}
            </div>
        `;
        chatBox.prepend(errorHtml);
        
        // Remover após 5 segundos
        setTimeout(function() {
            chatBox.find(".bg-red-100").first().fadeOut();
        }, 5000);
    }
    
    // Scroll para baixo
    function scrollToBottom() {
        chatBox.scrollTop(chatBox[0].scrollHeight);
    }
    
    // Escape HTML
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    // Refresh automático do chat
    function startChatRefresh() {
        setInterval(loadMessages, CHAT_REFRESH_INTERVAL);
    }
    
    // Lidar com carregamento do frame
    function handleFrameLoad() {
        meetingFrame.on("load", function() {
            setTimeout(function() {
                loadingOverlay.fadeOut();
            }, 2000);
        });
        
        // Fallback se o iframe não carregar
        setTimeout(function() {
            if (loadingOverlay.is(":visible")) {
                loadingOverlay.fadeOut();
            }
        }, 10000);
    }
    
    // Inicializar aplicação
    init();
    
    // Limpar recursos ao sair
    $(window).on("beforeunload", function() {
        // Cleanup se necessário
    });
});