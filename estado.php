<?php
// estado.php — endpoint unificado de polling (substitui buscar_status + buscar_turno + buscar_log)
// Chamado a cada 2s pelos clientes; retorna tudo em uma única requisição
header('Content-Type: application/json');
require 'conexao.php';

// Detecta se a requisição pede SSE (EventSource)
$isSSE = (isset($_SERVER['HTTP_ACCEPT']) && $_SERVER['HTTP_ACCEPT'] === 'text/event-stream');

if ($isSSE) {
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache');
    header('Connection: keep-alive');
    // Desativa buffering para envio imediato
    if (function_exists('apache_setenv')) @apache_setenv('no-gzip', 1);
    @ini_set('zlib.output_compression', 0);
    @ini_set('implicit_flush', 1);
}

try {
    $aposId = (int)($_GET['apos_id'] ?? 0);
    $pdo->exec("INSERT IGNORE INTO sessao (id,fase,rodada,tema) VALUES (1,'lobby',1,'Fantasia Medieval')");
    
    // Função interna para buscar os dados atuais
    $getDados = function($pdo, $aposId) {
        $sessao = $pdo->query("SELECT fase, rodada, tema, cena, turno_jogador_id FROM sessao WHERE id=1")->fetch();

        $personagens = $pdo->query(
            "SELECT id, nome, tipo, subtipo, nivel, raca, classe, background, hp_atual, hp_max, mana_atual, mana_max, forca, destreza, inteligencia, iniciativa
             FROM personagens ORDER BY iniciativa DESC, id ASC"
        )->fetchAll();

        foreach ($personagens as &$p) {
            $s = $pdo->prepare("SELECT id, nome, tipo, efeito, bonus_dano, equipado FROM itens WHERE personagem_id=? ORDER BY equipado DESC, id ASC");
            $s->execute([$p['id']]);
            $p['itens'] = $s->fetchAll();
            
            $se = $pdo->prepare("SELECT id, nome, descricao, duracao FROM efeitos WHERE personagem_id=?");
            $se->execute([$p['id']]);
            $p['efeitos'] = $se->fetchAll();
        }

        $stmt = $pdo->prepare("SELECT id, rodada, remetente, tipo, texto FROM mensagens WHERE id>? ORDER BY id ASC LIMIT 25");
        $stmt->execute([$aposId]);
        $msgs = $stmt->fetchAll();

        return ['sessao' => $sessao, 'personagens' => $personagens, 'msgs' => $msgs];
    };

    if ($isSSE) {
        // Loop infinito para manter a conexão aberta (SSE)
        while (true) {
            $dados = $getDados($pdo, $aposId);
            echo "data: " . json_encode($dados) . "\n\n";
            
            // Se houver novas mensagens, atualiza o ID para a próxima iteração
            if (!empty($dados['msgs'])) {
                $aposId = end($dados['msgs'])['id'];
            }
            
            ob_flush();
            flush();
            sleep(2); // Heartbeat/Check a cada 2 segundos
        }
    } else {
        // Resposta JSON normal para compatibilidade (Polling antigo)
        echo json_encode($getDados($pdo, $aposId));
    }

} catch (Exception $e) {
    if ($isSSE) echo "event: error\ndata: " . $e->getMessage() . "\n\n";
    else echo json_encode(['erro' => $e->getMessage()]);
}
