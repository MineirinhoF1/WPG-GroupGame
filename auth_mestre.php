<?php
session_start();
header('Content-Type: application/json');
$in = json_decode(file_get_contents("php://input"), true);
if (($in['senha'] ?? '') === 'mestre123') {
    $_SESSION['is_mestre'] = true;
    echo json_encode(['sucesso' => true]);
} else {
    echo json_encode(['sucesso' => false, 'erro' => 'Senha incorreta']);
}
