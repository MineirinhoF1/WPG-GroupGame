<?php
session_start();
header('Content-Type: application/json');
if (empty($_SESSION['is_mestre'])) { echo json_encode(['sucesso'=>false,'erro'=>'Acesso negado']); exit; }
require 'conexao.php';

$in = json_decode(file_get_contents("php://input"), true);
$tema = trim($in['tema'] ?? '');

if ($tema) {
    try {
        $stmt = $pdo->prepare("UPDATE sessao SET tema = ? WHERE id = 1");
        echo json_encode(['sucesso' => $stmt->execute([$tema])]);
    } catch (Exception $e) {
        echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
    }
}