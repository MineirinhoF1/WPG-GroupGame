<?php
// _ai.php — lógica de IA compartilhada. Não é um endpoint, só um include.
require_once __DIR__ . '/config.php';

function chamarIA(PDO $pdo, int $rodada, string $tema, &$erroMsg = null): bool {
    try {
        $sessao = $pdo->query("SELECT cena, historia FROM sessao WHERE id=1")->fetch();

        // Personagens com itens equipados
        $fichas = $pdo->query(
            "SELECT id, nome, tipo, subtipo, nivel, raca, classe, hp_atual, hp_max, mana_atual, mana_max, forca, destreza, inteligencia, iniciativa FROM personagens"
        )->fetchAll();
        foreach ($fichas as &$f) {
            $s = $pdo->prepare("SELECT nome, tipo, efeito, bonus_dano FROM itens WHERE personagem_id=? AND equipado=1");
            $s->execute([$f['id']]);
            $f['equipados'] = $s->fetchAll();
        }
        unset($f);

        // Ações desta rodada específica
        $stmt = $pdo->prepare("SELECT remetente, texto FROM mensagens WHERE rodada=? AND tipo='jogador' ORDER BY id DESC LIMIT 10");
        $stmt->execute([$rodada]);
        $acoes = $stmt->fetchAll();
        $acoesStr = empty($acoes) 
            ? 'Nenhuma ação registrada.'
            : implode("\n", array_map(fn($a) => "- {$a['remetente']}: {$a['texto']}", $acoes));

        // Monta contexto completo para a IA
        $historiaCtx = $sessao['historia'] ? "HISTÓRIA ATÉ AGORA:\n{$sessao['historia']}\n\n" : "";
        $cenaCtx     = $sessao['cena']     ? "CENA ATUAL: {$sessao['cena']}\n\n" : "";

        $prompt =
            "VOCÊ É O MESTRE DE RPG. TEMA: {$tema}\n" .
            $cenaCtx .
            $historiaCtx .
            "RODADA: {$rodada}\n\n" .
            "PERSONAGENS:\n" . json_encode($fichas, JSON_UNESCAPED_UNICODE) . "\n\n" .
            "AÇÕES DESTA RODADA:\n{$acoesStr}\n\n" .
            "SISTEMA DE REGRAS:\n" .
            "- Analise as mensagens: se o jogador enviou 'rolou DX -> Y', use o valor Y para validar o sucesso.\n" .
            "- Dificuldade (DC): Tarefa Fácil (10), Normal (15), Difícil (20), Épica (25+).\n" .
            "- Combate: Compare rolagens de ataque contra a raça/classe/nível do alvo para decidir o dano.\n" .
            "- Críticos: Rolagem 20 é sucesso automático e dramático. Rolagem 1 é falha crítica desastrosa.\n\n" .
            "INSTRUÇÕES DE NARRATIVA:\n" .
            "- Narre as consequências em 3-4 frases dramáticas e envolventes.\n" .
            "- Use raça, classe e itens equipados dos personagens na narrativa.\n" .
            "- Inimigos agem com intenção clara e atacam de volta.\n" .
            "- Mencione danos/curas com valores exatos (ex: -15 HP, +10 MP). IMPORTANTE: O 'valor' no JSON deve ser a variação (ex: -20 para dano, +10 para cura), nunca o valor total final.\n" .
            "- Se o HP de um personagem chegar a 0, narre sua queda/morte.\n" .
            "- Personagens com HP 0 não podem agir até serem revividos (curados).\n" .
            "- Monstros mortos (HP 0) podem dropar itens.\n" .
            "- SOLICITE ROLAGENS: Ao final da narração, peça para jogadores específicos rolarem dados se houver algo incerto.\n" .
            "- Termine abrindo opções de escolha.\n\n" .
            "RESPONDA APENAS com este JSON:\n" .
            '{"narracao":"...","resumo":"Uma frase do que aconteceu nesta rodada",' .
            '"alteracoes":[{"id":1,"campo":"hp_atual","valor":-10}],' .
            '"novos_efeitos":[{"id":1,"nome":"Enfraquecido","desc":"Dano reduzido","duracao":2}],' .
            '"novo_npc":null,' .
            '"novo_item":null}' . "\n\n" .
            "NÍVEIS DE NPC: 'Fraco', 'Normal', 'Forte', 'Extremamente Forte'.\n" .
            "SUBTIPOS: 'monstro' (para combate) ou 'npc' (personagem de história/diálogo).\n\n" .
            "IMPORTANTE: Use 'hp_atual' ou 'mana_atual' no campo 'campo'.\n" .
            "novo_npc = null ou {\"nome\":\"...\",\"hp\":50,\"nivel\":\"Forte\",\"subtipo\":\"monstro\"}.\n" .
            "novo_item = null ou {\"personagem_id\":1,\"nome\":\"...\",\"tipo\":\"arma\",\"efeito\":\"...\",\"bonus_dano\":5}.";

        $payload = [
            "systemInstruction" => [
                "parts" => [["text" => "Você é um Mestre de RPG dramático. Responda SEMPRE em JSON puro, sem nenhum texto fora do objeto JSON."]]
            ],
            "contents" => [
                [
                    "role" => "user",
                    "parts" => [["text" => $prompt]]
                ]
            ],
            "generationConfig" => [
                "temperature" => 0.85,
                "responseMimeType" => "application/json"
            ]
        ];

        $url = "https://generativelanguage.googleapis.com/v1beta/models/" . GEMINI_MODEL . ":generateContent?key=" . GEMINI_KEY;
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT => 35,
        ]);
        $res  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200) {
            $data = json_decode($res, true);
            $erroMsg = "Erro API Gemini ({$code}): " . ($data['error']['message'] ?? $res);
            return false;
        }

        $data  = json_decode($res, true);
        $bruto = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if (!$bruto) {
            $erroMsg = "Resposta vazia da IA";
            return false;
        }

        // Limpeza robusta de markdown e espaços
        $textoLimpo = trim(preg_replace('/^```json|```$/m', '', $bruto));
        
        // Tenta encontrar o objeto JSON mais externo
        $inicio = strpos($textoLimpo, '{');
        $fim = strrpos($textoLimpo, '}');
        
        $ia = null;
        if ($inicio !== false && $fim !== false) {
            $jsonPuro = substr($textoLimpo, $inicio, ($fim - $inicio) + 1);
            $ia = json_decode($jsonPuro, true);
        }

        // Log de erro caso o JSON seja inválido para debug
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("Erro ao decodificar JSON da IA: " . json_last_error_msg());
            error_log("Resposta bruta: " . $bruto);
        }

        if (!$ia || !isset($ia['narracao'])) {
            $pdo->prepare("INSERT INTO mensagens (rodada,remetente,tipo,texto) VALUES (?,'Mestre IA','mestre',?)")
                ->execute([$rodada, trim(strip_tags($bruto))]);
            return true;
        }

        // Salva narração
        $pdo->prepare("INSERT INTO mensagens (rodada,remetente,tipo,texto) VALUES (?,'Mestre IA','mestre',?)")
            ->execute([$rodada, $ia['narracao']]);

        // Atualiza memória da história
        if (!empty($ia['resumo'])) {
            $hist = trim(($sessao['historia'] ?? '') . " [{$rodada}] {$ia['resumo']}");
            if (strlen($hist) > 1200) $hist = substr($hist, -1200);
            $pdo->prepare("UPDATE sessao SET historia=? WHERE id=1")->execute([$hist]);
        }

        // Aplica danos/curas
        $campos = ['hp_atual', 'mana_atual'];
        foreach (($ia['alteracoes'] ?? []) as $alt) {
            if (!isset($alt['id'], $alt['campo'], $alt['valor'])) continue;
            if (!in_array($alt['campo'], $campos)) continue;
            $c = $alt['campo'];
            $maxC = ($c === 'hp_atual') ? 'hp_max' : 'mana_max';
            // Trava de Atributo: Não desce abaixo de 0 e não sobe acima do máximo respectivo
            $pdo->prepare("UPDATE personagens SET $c = LEAST($maxC, GREATEST(0, $c + ?)) WHERE id = ?")
                ->execute([(int)$alt['valor'], (int)$alt['id']]);
        }

        // Aplica Novos Efeitos
        foreach (($ia['novos_efeitos'] ?? []) as $ef) {
            if (!isset($ef['id'], $ef['nome'], $ef['duracao'])) continue;
            $pdo->prepare("INSERT INTO efeitos (personagem_id, nome, descricao, duracao) VALUES (?,?,?,?)")
                ->execute([(int)$ef['id'], $ef['nome'], $ef['desc']??'', (int)$ef['duracao']]);
        }

        // Cria NPC
        if (!empty($ia['novo_npc']['nome']) && isset($ia['novo_npc']['hp'])) {
            $n = $ia['novo_npc'];
            $pdo->prepare("INSERT INTO personagens (nome,tipo,subtipo,nivel,hp_atual,hp_max,mana_atual,mana_max) VALUES (?,'npc',?,?,?,?,0,0)")
                ->execute([trim($n['nome']), $n['subtipo']??'monstro', $n['nivel']??'Normal', (int)$n['hp'], (int)$n['hp']]);
        }

        // Dropa item
        if (!empty($ia['novo_item']['nome']) && isset($ia['novo_item']['personagem_id'])) {
            $it = $ia['novo_item'];
            $pdo->prepare("INSERT INTO itens (personagem_id,nome,tipo,efeito,bonus_dano,equipado) VALUES (?,?,?,?,?,0)")
                ->execute([(int)$it['personagem_id'], trim($it['nome']), $it['tipo']??'item', $it['efeito']??'', (int)($it['bonus_dano']??0)]);
        }

        return true;
    } catch (Exception $e) {
        $erroMsg = "Exceção: " . $e->getMessage();
        return false;
    }
}
