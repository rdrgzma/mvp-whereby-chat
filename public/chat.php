<?php
session_start();

$dbFile = __DIR__ . '/../data/chat.sqlite';
if (!file_exists(dirname($dbFile))) {
    mkdir(dirname($dbFile), 0777, true);
}

$db = new PDO("sqlite:" . $dbFile);
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Cria tabela se não existir
$db->exec("CREATE TABLE IF NOT EXISTS chat (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user TEXT,
    message TEXT,
    type TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $msg = trim($_POST['message'] ?? '');
    $type = $_POST['type'] ?? 'msg';
    $user = $_SESSION['user'] ?? 'Anon';

    if ($msg !== '') {
        $stmt = $db->prepare("INSERT INTO chat (user, message, type) VALUES (?, ?, ?)");
        $stmt->execute([$user, $msg, $type]);
    }
    exit;
}

// Retorna últimas 50 mensagens
$stmt = $db->query("SELECT user, message, type, created_at FROM chat ORDER BY id DESC LIMIT 50");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

header("Content-Type: application/json");
echo json_encode(array_reverse($rows));