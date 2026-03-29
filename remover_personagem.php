<?php
session_start();
header('Content-Type: application/json');
if (empty($_SESSION['is_mestre'])) { echo json_encode(['sucesso'=>false,'erro'=>'Acesso negado']); exit; }
require 'conexao.php';
$in = json_decode(file_get_contents("php://input"), true);
if (!isset($in['id'])) { echo json_encode(['sucesso'=>false]); exit; }
$pdo->prepare("DELETE FROM personagens WHERE id=?")->execute([(int)$in['id']]);
echo json_encode(['sucesso'=>true]);
