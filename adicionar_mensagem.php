<?php
// adicionar_mensagem.php — insere mensagem diretamente (usado pelo mestre para narração manual)
header('Content-Type: application/json');
require 'conexao.php';
$in = json_decode(file_get_contents("php://input"), true);
if (!isset($in['texto'], $in['remetente'])) { echo json_encode(['sucesso'=>false]); exit; }
$rodada = (int)($in['rodada'] ?? $pdo->query("SELECT rodada FROM sessao WHERE id=1")->fetchColumn() ?: 1);
$pdo->prepare("INSERT INTO mensagens (rodada,remetente,tipo,texto) VALUES (?,?,?,?)")
    ->execute([$rodada, trim($in['remetente']), $in['tipo']??'mestre', trim($in['texto'])]);
echo json_encode(['sucesso'=>true]);
