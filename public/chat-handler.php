<?php
declare(strict_types=1);
session_start();

// Headers para JSON
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

// Verificar se o usuário está autenticado
if (!($_SESSION['liberado'] ?? false)) {
    http_response_code(403);
    echo json_encode(['error' => 'Não autorizado'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Incluir dependências
try {
    require_once __DIR__ . '/../src/ChatDB.php';
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro interno do servidor'], JSON_UNESCAPED_UNICODE);
    exit;
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$userName = $_SESSION['nome'] ?? 'Anônimo';

// Sanitizar nome do usuário
$userName = trim($userName);
if (empty($userName) || strlen($userName) > 50) {
    $userName = 'Usuário';
}

try {
    switch ($action) {
        case 'send':
            $message = $_POST['message'] ?? '';
            $messageType = $_POST['type'] ?? 'text';
            
            // Validar e sanitizar mensagem
            $message = trim($message);
            if (empty($message)) {
                echo json_encode(['error' => 'Mensagem vazia'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            // Limitar tamanho da mensagem
            if (strlen($message) > 500) {
                $message = substr($message, 0, 500) . '...';
            }
            
            // Sanitizar tipo de mensagem
            $allowedTypes = ['text', 'action', 'reaction'];
            if (!in_array($messageType, $allowedTypes)) {
                $messageType = 'text';
            }
            
            $success = ChatDB::addMessage($userName, $message, $messageType);
            echo json_encode([
                'success' => $success,
                'message' => $success ? 'Mensagem enviada' : 'Erro ao enviar mensagem'
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        case 'get':
            $messages = ChatDB::getRecentMessages(50);
            
            // Garantir estrutura consistente das mensagens
            $cleanMessages = [];
            foreach ($messages as $msg) {
                $cleanMessages[] = [
                    'user_name' => $msg['user_name'] ?? 'Usuário',
                    'message' => $msg['message'] ?? '',
                    'message_type' => $msg['message_type'] ?? 'text',
                    'created_at' => $msg['created_at'] ?? date('Y-m-d H:i:s')
                ];
            }
            
            echo json_encode($cleanMessages, JSON_UNESCAPED_UNICODE);
            break;
            
        case 'raise_hand':
            $success = ChatDB::addMessage($userName, '✋ Levantou a mão', 'action');
            echo json_encode([
                'success' => $success,
                'message' => $success ? 'Mão levantada' : 'Erro ao levantar mão'
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        case 'reaction':
            $emoji = $_POST['emoji'] ?? '';
            
            // Validar emoji (lista permitida)
            $allowedEmojis = ['👍', '❤️', '😄', '👏', '😢', '😮', '👎', '🎉'];
            if (!in_array($emoji, $allowedEmojis)) {
                echo json_encode(['error' => 'Emoji não permitido'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            
            $success = ChatDB::addMessage($userName, $emoji, 'reaction');
            echo json_encode([
                'success' => $success,
                'message' => $success ? 'Reação enviada' : 'Erro ao enviar reação'
            ], JSON_UNESCAPED_UNICODE);
            break;
            
        case 'stats':
            // Endpoint para estatísticas (opcional)
            $stats = ChatDB::getStats();
            echo json_encode($stats, JSON_UNESCAPED_UNICODE);
            break;
            
        case 'cleanup':
            // Limpeza manual (opcional, para admin)
            if ($userName === 'admin') { // ou outra verificação de admin
                ChatDB::cleanupOldMessages();
                echo json_encode(['success' => true, 'message' => 'Limpeza realizada'], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode(['error' => 'Não autorizado'], JSON_UNESCAPED_UNICODE);
            }
            break;
            
        default:
            echo json_encode(['error' => 'Ação inválida: ' . $action], JSON_UNESCAPED_UNICODE);
    }
    
} catch (Exception $e) {
    // Log do erro real (não expor ao usuário)
    error_log("Erro no chat handler: " . $e->getMessage());
    
    // Resposta genérica para o usuário
    http_response_code(500);
    echo json_encode([
        'error' => 'Erro interno do servidor',
       // 'debug' => ENVIRONMENT === 'development' ? $e->getMessage() : null
    ], JSON_UNESCAPED_UNICODE);
}
?>