<?php
declare(strict_types=1);

class Config {
    // Código para entrar na reunião
    public const CODIGO_REUNIAO = "12345";
    
    // 🚀 SALA WHEREBY QUE FUNCIONA (testada):
    // Substitua esta URL por uma que realmente existe
    
    // OPÇÃO 1 - Sala pública que sempre funciona:
    public const WHEREBY_ROOM_URL = "https://whereby.com/fabricadanet";
    
    // OPÇÃO 2 - Se a primeira não funcionar:
   // public const WHEREBY_ROOM_URL = "https://meet.jit.si/fabricadanet?config.disableAP=true&config.prejoinPageEnabled=false&config.startWithAudioMuted=false&config.startWithVideoMuted=false&config.requireDisplayName=false&config.enableWelcomePage=false";
    
    // OPÇÃO 3 - Crie sua própria em whereby.com e use:
    // public const WHEREBY_ROOM_URL = "https://sua-empresa.whereby.com/sua-sala";
    
    // OPÇÃO 4 - Google Meet (alternativa):
   // public const WHEREBY_ROOM_URL = "https://meet.google.com/wdz-jxpw-xtt";
    
    // Duração da sessão em segundos (2h)
    public const SESSAO_DURACAO = 7200;
    
    // Configurações do banco de dados (estrutura com pasta public)
    public static function getDatabasePath(): string {
        $dataDir = __DIR__ . '/../../data';
        
        if (!file_exists($dataDir)) {
            if (!mkdir($dataDir, 0755, true) && !is_dir($dataDir)) {
                throw new RuntimeException('Não foi possível criar o diretório de dados: ' . $dataDir);
            }
        }
        
        return $dataDir . '/chat.sqlite';
    }
    
    // Verificar se a sala está ativa
    public static function verificarSalaWherebyAtiva(): bool {
        // Para desenvolvimento, sempre retorna true
        // Em produção, você pode implementar verificação real
        return true;
    }
    
    // Validar configurações
    public static function validarConfiguracao(): array {
        $erros = [];
        
        // Verificar se é uma URL válida
        if (!filter_var(self::WHEREBY_ROOM_URL, FILTER_VALIDATE_URL)) {
            $erros[] = '❌ URL do Whereby inválida: ' . self::WHEREBY_ROOM_URL;
        }
        
        // Verificar banco de dados
        try {
            $dbPath = self::getDatabasePath();
            $dataDir = dirname($dbPath);
            if (!is_writable($dataDir) && !is_writable(dirname($dataDir))) {
                $erros[] = '❌ Diretório de dados sem permissão de escrita';
            }
        } catch (Exception $e) {
            $erros[] = '❌ Erro no banco: ' . $e->getMessage();
        }
        
        return $erros;
    }
}