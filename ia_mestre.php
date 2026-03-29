<?php
// ia_mestre.php
header('Content-Type: application/json');
require 'conexao.php';

ini_set('display_errors', 0);
error_reporting(0);

$input  = json_decode(file_get_contents("php://input"), true);
$tema   = trim($input['tema'] ?? 'Fantasia Medieval');

try {
    $fichas = $pdo->query(
        "SELECT id, nome, tipo, hp_atual, hp_max, mana_atual, mana_max, raca, classe, background, forca, destreza, inteligencia, iniciativa
         FROM personagens"
    )->fetchAll();

    foreach ($fichas as &$f) {
        $s = $pdo->prepare("SELECT nome, tipo, efeito, bonus_dano FROM itens WHERE personagem_id = ? AND equipado = 1");
        $s->execute([$f['id']]);
        $f['equipados'] = $s->fetchAll();
    }
    unset($f);

    $rodada = (int)$pdo->query("SELECT rodada FROM sessao WHERE id = 1")->fetchColumn();
    $acoes = $pdo->query(
        "SELECT remetente, texto FROM mensagens
         WHERE tipo = 'jogador' AND rodada = $rodada ORDER BY id DESC LIMIT 10"
    )->fetchAll();
    $acoesTexto = empty($acoes) ? 'Nenhuma ação nesta rodada.' : implode("\n", array_map(fn($a) => "- {$a['remetente']}: {$a['texto']}", $acoes));

    $prompt = "Você é um Mestre de RPG Experiente. Tema: {$tema}.\n"
        . "REGRAS DE JOGO:\n"
        . "- Interprete 'rolou DX -> Y' como o resultado oficial da ação do jogador.\n"
        . "- Sucesso Base: DC 10 para tarefas comuns, DC 18 para tarefas heróicas.\n"
        . "- Nat 20 = Triunfo Épico / Nat 1 = Falha Cômica ou Perigosa.\n\n"
        . "PERSONAGENS: " . json_encode($fichas, JSON_UNESCAPED_UNICODE) . "\n"
        . "AÇÕES: {$acoesTexto}\n\n"
        . "INSTRUÇÕES:\n"
        . "1. Narre a cena de forma dramática e concisa (máximo 4 frases).\n"
        . "2. Aplique danos baseados nas rolagens enviadas e na lógica de RPG.\n"
        . "3. Aplique efeitos (buffs/debuffs) narrativos (ex: Envenenado, Atordoado) se fizer sentido.\n"
        . "4. Inimigos agem com intenção clara.\n"
        . "5. Monstros mortos podem dropar itens.\n"
        . "6. Dê opções claras do que os jogadores podem fazer em seguida.\n"
        . "7. Use os equipamentos e habilidades dos personagens na narrativa.\n\n"
        . "FORMATO JSON OBRIGATÓRIO:\n"
        . "{\n"
        . "  \"narracao\": \"texto aqui\",\n"
        . "  \"alteracoes\": [{\"id\": 1, \"campo\": \"hp_atual\", \"valor\": -10}],\n"
        . "  \"novo_npc\": null,\n"
        . "  \"novo_item\": null,\n"
        . "  \"novos_efeitos\": [{\"personagem_id\": 1, \"nome\": \"Envenenado\", \"descricao\": \"Sofre dano\", \"duracao\": 3}]\n"
        . "}\n"
        . "- alteracoes: array (pode ser [])\n"
        . "- campo: apenas 'hp_atual' ou 'mana_atual'\n"
        . "- novo_npc: null ou {\"nome\":\"...\",\"hp\":50,\"nivel\":\"Forte\",\"subtipo\":\"monstro\"}\n"
        . "- novo_item: null ou {\"personagem_id\":1,\"nome\":\"...\",\"tipo\":\"item\",\"efeito\":\"...\",\"bonus_dano\":0}\n"
        . "- novos_efeitos: array (pode ser [])";

    $payload = [
        "systemInstruction" => [
            "parts" => [["text" => "Você é um Mestre de RPG criativo. Responda SEMPRE em JSON puro, sem markdown."]]
        ],
        "contents" => [
            [
                "role" => "user",
                "parts" => [["text" => $prompt]]
            ]
        ],
        "generationConfig" => [
            "temperature" => 0.8,
            "responseMimeType" => "application/json"
        ]
    ];

    $url = "https://generativelanguage.googleapis.com/v1beta/models/" . GEMINI_MODEL . ":generateContent?key=" . GEMINI_KEY;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 30,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode !== 200) {
        $erro = json_decode($response, true)['error']['message'] ?? "HTTP $httpCode";
        echo json_encode(['sucesso' => false, 'erro' => "Gemini API: $erro"]);
        exit;
    }

    $res        = json_decode($response, true);
    $textoBruto = $res['candidates'][0]['content']['parts'][0]['text'] ?? null;
    if (!$textoBruto) { echo json_encode(['sucesso' => false, 'erro' => 'Resposta vazia']); exit; }

    $textoLimpo = preg_replace('/```json|```/i', '', $textoBruto);
    preg_match('/\{.*\}/s', $textoLimpo, $m);
    $dadosIA = isset($m[0]) ? json_decode($m[0], true) : null;

    if (!$dadosIA || !isset($dadosIA['narracao'])) {
        $pdo->prepare("INSERT INTO mensagens (rodada, remetente, tipo, texto) VALUES (?,'Mestre IA','mestre',?)")
            ->execute([$rodada, trim(strip_tags($textoBruto))]);
        echo json_encode(['sucesso' => true, 'aviso' => 'texto livre']);
        exit;
    }

    salvarResultadoIA($pdo, $dadosIA, $rodada);
    echo json_encode(['sucesso' => true]);

} catch (Exception $e) {
    echo json_encode(['sucesso' => false, 'erro' => $e->getMessage()]);
}

// ── Função reutilizada por finalizar_turno.php ─────────────────────
function salvarResultadoIA(PDO $pdo, array $dadosIA, int $rodada): void {
    // Narração
    $pdo->prepare("INSERT INTO mensagens (rodada, remetente, tipo, texto) VALUES (?, 'Mestre IA', 'mestre', ?)")
        ->execute([$rodada, $dadosIA['narracao']]);

    // Atualiza memória da história na sessão
    if (!empty($dadosIA['resumo'])) {
        $sessao = $pdo->query("SELECT historia FROM sessao WHERE id=1")->fetch();
        $hist = trim(($sessao['historia'] ?? '') . " [{$rodada}] {$dadosIA['resumo']}");
        if (strlen($hist) > 1200) $hist = substr($hist, -1200);
        $pdo->prepare("UPDATE sessao SET historia=? WHERE id=1")->execute([$hist]);
    }

    // Alterações de HP/MP
    $permitidos = ['hp_atual', 'mana_atual'];
    foreach (($dadosIA['alteracoes'] ?? []) as $alt) {
        if (!isset($alt['id'], $alt['campo'], $alt['valor'])) continue;
        if (!in_array($alt['campo'], $permitidos)) continue;
        $campo = $alt['campo'];
        $pdo->prepare("UPDATE personagens SET $campo = LEAST(hp_max, GREATEST(0, $campo + ?)) WHERE id = ?")
            ->execute([(int)$alt['valor'], (int)$alt['id']]);
    }

    // Novo NPC
    if (!empty($dadosIA['novo_npc']['nome']) && isset($dadosIA['novo_npc']['hp'])) {
        $npc = $dadosIA['novo_npc'];
        $pdo->prepare("INSERT INTO personagens (nome, tipo, subtipo, nivel, hp_atual, hp_max, mana_atual, mana_max) VALUES (?, 'npc', ?, ?, ?, ?, 0, 0)")
            ->execute([trim($npc['nome']), $npc['subtipo']??'monstro', $npc['nivel']??'Normal', (int)$npc['hp'], (int)$npc['hp']]);
    }

    // Novo item (drop de monstro, recompensa, etc.)
    if (!empty($dadosIA['novo_item']['nome']) && isset($dadosIA['novo_item']['personagem_id'])) {
        $item = $dadosIA['novo_item'];
        $pdo->prepare("INSERT INTO itens (personagem_id, nome, tipo, efeito, bonus_dano) VALUES (?, ?, ?, ?, ?)")
            ->execute([
                (int)$item['personagem_id'],
                trim($item['nome']),
                $item['tipo']       ?? 'item',
                $item['efeito']     ?? '',
                (int)($item['bonus_dano'] ?? 0),
            ]);
    }

    // Novos Efeitos (buffs/debuffs)
    if (!empty($dadosIA['novos_efeitos'])) {
        foreach ($dadosIA['novos_efeitos'] as $ef) {
            if (!empty($ef['nome']) && isset($ef['personagem_id'])) {
                $pdo->prepare("INSERT INTO efeitos (personagem_id, nome, descricao, duracao) VALUES (?, ?, ?, ?)")
                    ->execute([
                        (int)$ef['personagem_id'],
                        trim($ef['nome']),
                        $ef['descricao'] ?? '',
                        (int)($ef['duracao'] ?? 1)
                    ]);
            }
        }
    }
}
?>
