<?php
// buscar_turno.php
header('Content-Type: application/json');
require 'conexao.php';

try {
    $pdo->exec("INSERT IGNORE INTO sessao (id, turno_jogador_id, rodada) VALUES (1, NULL, 1)");
    $sessao = $pdo->query("SELECT turno_jogador_id, rodada FROM sessao WHERE id = 1")->fetch();

    $jogadores = $pdo->query(
        "SELECT id, nome, raca, estilo_luta FROM personagens WHERE tipo = 'jogador' ORDER BY id ASC"
    )->fetchAll();

    // Inicializa turno com o primeiro jogador se não definido
    if (!empty($jogadores) && $sessao['turno_jogador_id'] === null) {
        $pdo->prepare("UPDATE sessao SET turno_jogador_id = ? WHERE id = 1")
            ->execute([$jogadores[0]['id']]);
        $sessao['turno_jogador_id'] = $jogadores[0]['id'];
    }

    echo json_encode([
        'turno_jogador_id' => $sessao['turno_jogador_id'],
        'rodada'           => (int)$sessao['rodada'],
        'jogadores'        => $jogadores
    ]);
} catch (Exception $e) {
    echo json_encode(['erro' => $e->getMessage()]);
}
?>
