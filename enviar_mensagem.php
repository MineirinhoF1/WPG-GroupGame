<?php
// enviar_mensagem.php
header('Content-Type: application/json');
require 'conexao.php';

$dados = json_decode(file_get_contents("php://input"), true);

if (!isset($dados['texto'], $dados['remetente'])) {
    echo json_encode(['sucesso' => false, 'erro' => 'Dados incompletos']);
    exit;
}

$texto = trim($dados['texto']);
$tipo  = $dados['remetente']; // 'jogador' ou 'mestre'
$nome  = isset($dados['nome']) ? trim($dados['nome']) : 'Anônimo';

if (empty($texto)) {
    echo json_encode(['sucesso' => false, 'erro' => 'Mensagem vazia']);
    exit;
}

// Busca a rodada atual para a IA poder processar depois
$rodada = (int)$pdo->query("SELECT rodada FROM sessao WHERE id = 1")->fetchColumn();

$stmt = $pdo->prepare(
    "INSERT INTO mensagens (rodada, remetente, tipo, texto, criado_em) VALUES (:rodada, :remetente, :tipo, :texto, NOW())"
);

if ($stmt->execute([':rodada' => $rodada, ':remetente' => $nome, ':tipo' => $tipo, ':texto' => $texto])) {
    echo json_encode(['sucesso' => true, 'id' => $pdo->lastInsertId()]);
} else {
    echo json_encode(['sucesso' => false, 'erro' => 'Falha ao salvar']);
}
?>
