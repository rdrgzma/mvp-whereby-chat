$(document).ready(function() {
    const chatBox = $("#chat-messages");
    const input = $("#chat-input");
    const sendBtn = $("#send-message");
    const raiseBtn = $("#raise-hand");
    const reactionBtn = $(".reaction");

    function loadMessages() {
        $.post("chat-handler.php", { action: "get" }, function(res) {
            const msgs = JSON.parse(res);
            chatBox.html("");
            msgs.forEach(msg => {
                chatBox.append(`<div><strong>${msg.user}:</strong> ${msg.message}</div>`);
            });
            chatBox.scrollTop(chatBox[0].scrollHeight);
        });
    }

    sendBtn.on("click", function() {
        const message = input.val();
        if (message.trim() !== "") {
            $.post("chat-handler.php", { action: "send", message }, function() {
                input.val("");
                loadMessages();
            });
        }
    });

    raiseBtn.on("click", function() {
        const audio = new Audio("assets/beep.mp3");
        audio.play();
        $.post("chat-handler.php", { action: "send", message: "✋ Levantou a mão" }, function() {
            loadMessages();
        });
        raiseBtn.prop("disabled", true);
        setTimeout(() => raiseBtn.prop("disabled", false), 10000);
    });

    reactionBtn.on("click", function() {
        const emoji = $(this).data("emoji");
        $.post("chat-handler.php", { action: "send", message: emoji }, function() {
            loadMessages();
        });
    });

    $("#toggleFullscreen").on("click", function() {
        const frame = document.getElementById("meetingFrame");
        if (frame.requestFullscreen) frame.requestFullscreen();
        else if (frame.webkitRequestFullscreen) frame.webkitRequestFullscreen();
    });

    setInterval(loadMessages, 2000);
    loadMessages();
});

