<?php
declare(strict_types=1);
session_start();
require __DIR__ . '/../src/ChatDB.php';

ChatDB::init();

$user = $_SESSION['nome'] ?? 'Visitante';
ChatDB::add($user, 'Levantou a mão', 'hand');

echo json_encode(['status' => 'ok']);