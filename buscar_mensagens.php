<?php
// buscar_mensagens.php — exclusivo para a TV; marca mensagens como lidas
header('Content-Type: application/json');
require 'conexao.php';
ini_set('display_errors',0);
try {
    $msgs = $pdo->query("SELECT id,rodada,remetente,tipo,texto FROM mensagens WHERE lida_tv=0 ORDER BY id ASC")->fetchAll();
    if ($msgs) {
        $ids = implode(',', array_map('intval', array_column($msgs,'id')));
        $pdo->exec("UPDATE mensagens SET lida_tv=1 WHERE id IN ($ids)");
    }
    echo json_encode($msgs ?: []);
} catch (Exception $e) { echo json_encode([]); }
