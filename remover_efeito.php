<?php
session_start();
header('Content-Type: application/json');
if (empty($_SESSION['is_mestre'])) { echo json_encode(['sucesso'=>false,'erro'=>'Acesso negado']); exit; }
require 'conexao.php';

$dados = json_decode(file_get_contents("php://input"), true);
$id = (int)($dados['id'] ?? 0);

if (!$id) {
    echo json_encode(['sucesso' => false]);
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM efeitos WHERE id = ?");
    echo json_encode(['sucesso' => $stmt->execute([$id])]);
} catch (Exception $e) { echo json_encode(['sucesso' => false]); }