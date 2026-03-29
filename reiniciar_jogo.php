<?php
session_start();
header('Content-Type: application/json');
if (empty($_SESSION['is_mestre'])) { echo json_encode(['sucesso'=>false,'erro'=>'Acesso negado']); exit; }
require 'conexao.php';
$in = json_decode(file_get_contents("php://input"), true);
$completo = (bool)($in['completo'] ?? false);
try {
    $pdo->exec("DELETE FROM mensagens");
    if ($completo) { $pdo->exec("DELETE FROM personagens"); }
    else           { $pdo->exec("DELETE FROM personagens WHERE tipo='npc'"); }

    // Busca o primeiro jogador para não deixar o turno vazio
    $primeiro = $pdo->query("SELECT id FROM personagens WHERE tipo='jogador' ORDER BY id ASC LIMIT 1")->fetchColumn();

    $pdo->prepare("UPDATE sessao SET fase='lobby', rodada=1, turno_jogador_id=?, historia=NULL WHERE id=1")
        ->execute([$primeiro ?: null]);

    echo json_encode(['sucesso'=>true]);
} catch (Exception $e) { echo json_encode(['sucesso'=>false,'erro'=>$e->getMessage()]); }
