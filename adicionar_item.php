<?php
session_start();
header('Content-Type: application/json');
if (empty($_SESSION['is_mestre'])) { echo json_encode(['sucesso'=>false,'erro'=>'Acesso negado']); exit; }
require 'conexao.php';
$in = json_decode(file_get_contents("php://input"), true);
if (!isset($in['personagem_id'],$in['nome'])) { echo json_encode(['sucesso'=>false]); exit; }
$pdo->prepare("INSERT INTO itens (personagem_id,nome,tipo,efeito,bonus_dano,equipado) VALUES (?,?,?,?,?,1)")
    ->execute([(int)$in['personagem_id'],trim($in['nome']),$in['tipo']??'item',$in['efeito']??'',(int)($in['bonus_dano']??0)]);
echo json_encode(['sucesso'=>true,'id'=>(int)$pdo->lastInsertId()]);
