<?php
// buscar_log.php — usado pelo JOGADOR (não marca como lida, não interfere na TV)
header('Content-Type: application/json');
require 'conexao.php';
ini_set('display_errors', 0);

try {
    $limite   = isset($_GET['limite'])    ? min((int)$_GET['limite'], 100) : 50;
    $apos_id  = isset($_GET['apos_id'])   ? (int)$_GET['apos_id']          : 0;

    $stmt = $pdo->prepare(
        "SELECT id, nome_personagem, tipo_remetente, texto
         FROM mensagens
         WHERE id > :apos_id
         ORDER BY id ASC
         LIMIT :limite"
    );
    $stmt->bindValue(':apos_id', $apos_id, PDO::PARAM_INT);
    $stmt->bindValue(':limite',  $limite,  PDO::PARAM_INT);
    $stmt->execute();

    echo json_encode($stmt->fetchAll());
} catch (Exception $e) {
    echo json_encode([]);
}
?>
