<?php
// finalizar_turno.php
header('Content-Type: application/json');
require 'conexao.php';
require '_ai.php';

$input     = json_decode(file_get_contents("php://input"), true);
$jogadorId = (int)($input['jogador_id'] ?? 0);

if (!$jogadorId) {
    echo json_encode(['sucesso' => false, 'erro' => 'ID do jogador não informado']);
    exit;
}

try {
    $pdo->exec("INSERT IGNORE INTO sessao (id, turno_jogador_id, rodada) VALUES (1, NULL, 1)");
    $sessao = $pdo->query("SELECT turno_jogador_id, rodada FROM sessao WHERE id = 1")->fetch();

    // Busca jogadores e seus status de vida
    $listaGeral = $pdo->query("SELECT id, hp_atual FROM personagens WHERE tipo = 'jogador' ORDER BY id ASC")->fetchAll();
    $jogadoresIds = array_map('intval', array_column($listaGeral, 'id'));
    
    // Filtra apenas os que estão vivos para a fila de turnos
    $vivos = array_filter($listaGeral, fn($p) => $p['hp_atual'] > 0);
    $vivosIds = array_values(array_map('intval', array_column($vivos, 'id')));

    // Se o turno estiver nulo (início de sessão), define como o primeiro jogador
    if ($sessao['turno_jogador_id'] === null && !empty($vivosIds)) {
        $sessao['turno_jogador_id'] = $vivosIds[0];
        $pdo->prepare("UPDATE sessao SET turno_jogador_id = ? WHERE id = 1")->execute([$vivosIds[0]]);
    }

    // Recuperação de erro: se o turno no banco for nulo, permitimos que o jogador atual tente finalizar
    // para forçar a fila a andar.
    $turnoNoBanco = $sessao['turno_jogador_id'] !== null ? (int)$sessao['turno_jogador_id'] : null;

    if ($turnoNoBanco !== null && $turnoNoBanco !== $jogadorId) {
        echo json_encode(['sucesso' => false, 'erro' => 'Não é o turno deste jogador']);
        exit;
    }

    if (empty($jogadoresIds)) {
        echo json_encode(['sucesso' => false, 'erro' => 'Nenhum jogador na mesa']);
        exit;
    }

    $indiceNaListaGeral = array_search($jogadorId, $jogadoresIds);
    $ehUltimo           = ($indiceNaListaGeral === false || $indiceNaListaGeral + 1 >= count($jogadoresIds));
    $tema            = $input['tema'] ?? 'Fantasia Medieval';
    $rodadaAtual     = (int)$sessao['rodada'];

    if ($ehUltimo) {
        // Inicia fase da IA
        $pdo->prepare("UPDATE sessao SET fase = 'ia_pensando' WHERE id = 1")->execute();
        
        $narrou = false;
        try {
            $narrou = chamarIA($pdo, $rodadaAtual, $tema);
        } catch (Exception $e) {
            // Se a IA falhar, registramos o erro no log para o mestre ver mas não travamos o jogo
            $pdo->prepare("INSERT INTO mensagens (rodada, remetente, tipo, texto) VALUES (?, 'Sistema', 'mestre', ?)")
                ->execute([$rodadaAtual, "⚠️ O Mestre se distraiu (Erro na IA). A rodada segue..."]);
        }
        
        // Reduz duração dos efeitos e remove os que expiraram
        $pdo->exec("UPDATE efeitos SET duracao = duracao - 1");
        $pdo->exec("DELETE FROM efeitos WHERE duracao <= 0");

        $novaRodada = $rodadaAtual + 1;
        // Próximo turno é o primeiro jogador vivo (ou o primeiro da lista se todos morrerem)
        $primeiroId = !empty($vivosIds) ? $vivosIds[0] : $jogadoresIds[0];
        
        $pdo->prepare("UPDATE sessao SET turno_jogador_id = ?, rodada = ?, fase = 'aguardando' WHERE id = 1")
            ->execute([$primeiroId, $novaRodada]);

        echo json_encode([
            'sucesso'         => true,
            'proximo_jogador' => $primeiroId,
            'rodada'          => $novaRodada,
            'ia_narrou'       => $narrou,
            'fim_de_rodada'   => true
        ]);
    } else {
        // Passa para o próximo jogador da lista (mesmo que esteja morto, o frontend pulará ele)
        $proximoId = $jogadoresIds[$indiceNaListaGeral + 1];
        $pdo->prepare("UPDATE sessao SET turno_jogador_id = ?, fase = 'aguardando' WHERE id = 1")
            ->execute([$proximoId]);

        echo json_encode([
            'sucesso'         => true,
            'proximo_jogador' => $proximoId,
            'rodada'          => (int)$sessao['rodada'],
            'ia_narrou'       => false,
            'fim_de_rodada'   => false
        ]);
    }
} catch (Exception $e) {
    echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
}
?>
