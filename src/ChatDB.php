<?php
declare(strict_types=1);

// Incluir Config se ainda não foi incluído
if (!class_exists('Config')) {
    require_once __DIR__ . '/Config.php';
}

class ChatDB {
    private static ?PDO $connection = null;
    
    /**
     * Criar conexão com o banco SQLite
     */
    private static function connect(): PDO {
        if (self::$connection === null) {
            try {
                $dbPath = Config::getDatabasePath();
                
                // Verificar se o diretório existe e tem permissões
                $dbDir = dirname($dbPath);
                if (!is_dir($dbDir)) {
                    if (!mkdir($dbDir, 0755, true) && !is_dir($dbDir)) {
                        throw new RuntimeException('Não foi possível criar diretório: ' . $dbDir);
                    }
                }
                
                // Criar conexão PDO
                self::$connection = new PDO("sqlite:" . $dbPath);
                self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                
                // Inicializar tabelas
                self::initTables();
                
            } catch (Exception $e) {
                error_log("Erro ao conectar com banco: " . $e->getMessage());
                throw new RuntimeException("Erro na conexão com banco de dados");
            }
        }
        
        return self::$connection;
    }
    
    /**
     * Inicializar tabelas do banco
     */
    private static function initTables(): void {
        $db = self::$connection;
        
        // Criar tabela de mensagens do chat
        $db->exec("CREATE TABLE IF NOT EXISTS chat_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_name TEXT NOT NULL,
            message TEXT NOT NULL,
            message_type TEXT DEFAULT 'text',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            ip_address TEXT,
            user_agent TEXT
        )");
        
        // Criar índices para melhor performance
        $db->exec("CREATE INDEX IF NOT EXISTS idx_chat_created_at ON chat_messages(created_at)");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_chat_type ON chat_messages(message_type)");
        
        // Limpeza automática de mensagens antigas na inicialização
        self::cleanupOldMessages();
    }
    
    /**
     * Método público para inicialização (compatibilidade)
     */
    public static function init(): void {
        // A inicialização acontece automaticamente no connect()
        self::connect();
    }
    
    /**
     * Adicionar nova mensagem ao chat
     */
    public static function addMessage(string $userName, string $message, string $type = 'text'): bool {
        try {
            // Validações
            $userName = trim($userName);
            $message = trim($message);
            
            if (empty($userName) || empty($message)) {
                return false;
            }
            
            // Limitar tamanho das mensagens
            if (strlen($message) > 1000) {
                $message = substr($message, 0, 1000) . '...';
            }
            
            if (strlen($userName) > 50) {
                $userName = substr($userName, 0, 50);
            }
            
            $db = self::connect();
            $stmt = $db->prepare("
                INSERT INTO chat_messages (user_name, message, message_type, ip_address, user_agent) 
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
            $userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
            
            return $stmt->execute([$userName, $message, $type, $ipAddress, $userAgent]);
            
        } catch (Exception $e) {
            error_log("Erro ao adicionar mensagem: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Buscar mensagens recentes do chat
     */
    public static function getRecentMessages(int $limit = 50): array {
        try {
            $limit = max(1, min($limit, 100)); // Entre 1 e 100
            
            $db = self::connect();
            $stmt = $db->prepare("
                SELECT user_name, message, message_type, created_at 
                FROM chat_messages 
                ORDER BY created_at DESC 
                LIMIT ?
            ");
            
            $stmt->execute([$limit]);
            $messages = $stmt->fetchAll();
            
            // Retornar em ordem cronológica (mais antiga primeiro)
            return array_reverse($messages);
            
        } catch (Exception $e) {
            error_log("Erro ao buscar mensagens: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Contar total de mensagens
     */
    public static function countMessages(): int {
        try {
            $db = self::connect();
            $stmt = $db->query("SELECT COUNT(*) as total FROM chat_messages");
            $result = $stmt->fetch();
            return (int) ($result['total'] ?? 0);
        } catch (Exception $e) {
            error_log("Erro ao contar mensagens: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Limpar mensagens antigas (manter apenas as últimas 500)
     */
    public static function cleanupOldMessages(): void {
        try {
            $db = self::connect();
            
            // Manter apenas as últimas 500 mensagens
            $db->exec("
                DELETE FROM chat_messages 
                WHERE id NOT IN (
                    SELECT id FROM chat_messages 
                    ORDER BY created_at DESC 
                    LIMIT 500
                )
            ");
            
        } catch (Exception $e) {
            error_log("Erro ao limpar mensagens antigas: " . $e->getMessage());
        }
    }
    
    /**
     * Obter estatísticas do chat
     */
    public static function getStats(): array {
        try {
            $db = self::connect();
            
            $stmt = $db->query("
                SELECT 
                    COUNT(*) as total_messages,
                    COUNT(DISTINCT user_name) as unique_users,
                    MIN(created_at) as first_message,
                    MAX(created_at) as last_message
                FROM chat_messages
            ");
            
            return $stmt->fetch() ?: [];
            
        } catch (Exception $e) {
            error_log("Erro ao obter estatísticas: " . $e->getMessage());
            return [];
        }
    }
}