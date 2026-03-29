<?php
// ia_narrar.php — acionamento manual da IA pelo mestre (fora do ciclo de turnos)
header('Content-Type: application/json');
require 'conexao.php';
require '_ai.php';
ini_set('display_errors', 0);

$in   = json_decode(file_get_contents("php://input"), true);
$tema = trim($in['tema'] ?? 'Fantasia Medieval');
$cena = trim($in['cena'] ?? '');

try {
    $pdo->exec("INSERT IGNORE INTO sessao (id,fase,rodada,tema) VALUES (1,'lobby',1,'Fantasia Medieval')");

    // Atualiza tema e cena se fornecidos
    if ($cena) $pdo->prepare("UPDATE sessao SET cena=? WHERE id=1")->execute([$cena]);
    if ($tema) $pdo->prepare("UPDATE sessao SET tema=? WHERE id=1")->execute([$tema]);

    // Define fase de pensamento para feedback visual imediato nos jogadores
    $pdo->prepare("UPDATE sessao SET fase='ia_pensando' WHERE id=1")->execute();

    $rodada = (int)$pdo->query("SELECT rodada FROM sessao WHERE id=1")->fetchColumn();

    $narrou = chamarIA($pdo, $rodada, $tema, $erroIA);
    
    // Após a narração, garante que o turno pertença a alguém vivo caso esteja nulo
    $turnoAtual = $pdo->query("SELECT turno_jogador_id FROM sessao WHERE id=1")->fetchColumn();
    if (!$turnoAtual) {
        $primeiro = $pdo->query("SELECT id FROM personagens WHERE tipo='jogador' AND hp_atual > 0 ORDER BY id ASC LIMIT 1")->fetchColumn();
        if ($primeiro) {
            $pdo->prepare("UPDATE sessao SET turno_jogador_id=? WHERE id=1")->execute([$primeiro]);
        }
    }

    $pdo->exec("UPDATE sessao SET fase='aguardando' WHERE id=1");
    
    if (!$narrou) {
        echo json_encode(['sucesso' => false, 'erro' => $erroIA ?? 'Falha na IA']);
    } else {
        echo json_encode(['sucesso' => true]);
    }
} catch (Exception $e) {
    $pdo->exec("UPDATE sessao SET fase='aguardando' WHERE id=1");
    echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
}
