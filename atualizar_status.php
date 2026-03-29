<?php
session_start();
// atualizar_status.php — Processa alterações manuais do mestre
header('Content-Type: application/json');
if (empty($_SESSION['is_mestre'])) { echo json_encode(['sucesso'=>false,'erro'=>'Acesso negado']); exit; }
require 'conexao.php';

$dados = json_decode(file_get_contents("php://input"), true);
$id    = (int)($dados['id'] ?? 0);
$campo = $dados['campo'] ?? '';
$val   = (int)($dados['valor'] ?? 0);

$permitidos = ['hp_atual', 'mana_atual'];
if (!$id || !in_array($campo, $permitidos)) {
    echo json_encode(['sucesso' => false, 'erro' => 'Dados inválidos']);
    exit;
}

try {
    // Define qual coluna de limite usar (hp_max ou mana_max)
    $maxCampo = ($campo === 'hp_atual') ? 'hp_max' : 'mana_max';
    $stmt = $pdo->prepare("UPDATE personagens SET $campo = LEAST($maxCampo, GREATEST(0, $campo + ?)) WHERE id = ?");
    $res = $stmt->execute([$val, $id]);
    echo json_encode(['sucesso' => $res]);
} catch (Exception $e) {
    echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
}