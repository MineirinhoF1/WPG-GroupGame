<?php
session_start();
header('Content-Type: application/json');
if (empty($_SESSION['is_mestre'])) { echo json_encode(['sucesso'=>false,'erro'=>'Acesso negado']); exit; }
require 'conexao.php';
$in = json_decode(file_get_contents("php://input"), true);
$tema = trim($in['tema'] ?? 'Fantasia Medieval');
$cena = trim($in['cena'] ?? '');

try {
    $pdo->exec("INSERT IGNORE INTO sessao (id,fase,rodada,tema) VALUES (1,'lobby',1,'Fantasia Medieval')");

    // Atualiza tema e cena se fornecidos
    if ($cena) $pdo->prepare("UPDATE sessao SET cena=? WHERE id=1")->execute([$cena]);
    if ($tema) $pdo->prepare("UPDATE sessao SET tema=? WHERE id=1")->execute([$tema]);

    // Garante que o turno pertença a alguém vivo caso esteja nulo
    $turnoAtual = $pdo->query("SELECT turno_jogador_id FROM sessao WHERE id=1")->fetchColumn();
    if (!$turnoAtual) {
        $primeiro = $pdo->query("SELECT id FROM personagens WHERE tipo='jogador' AND hp_atual > 0 ORDER BY id ASC LIMIT 1")->fetchColumn();
        if ($primeiro) {
            $pdo->prepare("UPDATE sessao SET turno_jogador_id=? WHERE id=1")->execute([$primeiro]);
        }
    }

    $pdo->exec("UPDATE sessao SET fase='aguardando' WHERE id=1");
    
    // Opcional: envia uma mensagem do mestre no chat para notificar o início manual
    $rodada = (int)$pdo->query("SELECT rodada FROM sessao WHERE id=1")->fetchColumn();
    $pdo->prepare("INSERT INTO mensagens (tipo, remetente, texto, rodada) VALUES ('mestre', 'Mestre', 'A sessão começou. Que os dados rolem e a aventura inicie!', ?)")->execute([$rodada]);

    echo json_encode(['sucesso' => true]);
} catch (Exception $e) {
    echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
}
