<?php
header('Content-Type: application/json');
require 'conexao.php';

$in = json_decode(file_get_contents("php://input"), true);
$nome   = trim($in['nome']   ?? '');
$raca   = trim($in['raca']   ?? 'Humano');
$classe = trim($in['classe'] ?? 'Guerreiro');
$bg     = trim($in['background'] ?? '');

if (!$nome) { echo json_encode(['sucesso' => false, 'erro' => 'Nome inválido']); exit; }

// Verifica se já existe (reconexão)
$check = $pdo->prepare("SELECT id FROM personagens WHERE nome=?");
$check->execute([$nome]);
$existe = $check->fetch();

if ($existe) {
    echo json_encode(['sucesso' => true, 'id' => (int)$existe['id'], 'nome' => $nome, 'reconexao' => true]);
    exit;
}

// Stats base por raça
$stats = [
    'Humano'    => ['hp' => 100, 'mp' => 50],
    'Elfo'      => ['hp' =>  80, 'mp' => 80],
    'Anão'      => ['hp' => 120, 'mp' => 30],
    'Orc'       => ['hp' => 140, 'mp' => 20],
    'Halfling'  => ['hp' =>  85, 'mp' => 60],
    'Draconato' => ['hp' => 110, 'mp' => 50],
][$raca] ?? ['hp' => 100, 'mp' => 50];

$pdo->prepare("INSERT INTO personagens (nome,tipo,raca,classe,background,hp_atual,hp_max,mana_atual,mana_max,forca,destreza,inteligencia,iniciativa) VALUES (?,  'jogador',?,?,?,?,?,?,?,?,?,?,?)")
    ->execute([$nome, $raca, $classe, $bg, $stats['hp'], $stats['hp'], $stats['mp'], $stats['mp'], rand(8,18), rand(8,18), rand(8,18), rand(1,20)]);
$id = (int)$pdo->lastInsertId();

// Itens iniciais por classe
$kits = [
    'Guerreiro' => [['Espada Longa','arma','Corte profundo',8],['Escudo de Ferro','armadura','-5 dano recebido',0],['Poção de Cura','consumivel','+30 HP',0]],
    'Mago'      => [['Cajado Arcano','arma','Canaliza magia',6],['Tomo de Feitiços','especial','+10 mana máx',0],['Poção de Mana','consumivel','+25 MP',0]],
    'Ladino'    => [['Adaga de Sombra','arma','Ataque furtivo +5',6],['Capa Escura','armadura','Furtividade +20%',0],['Veneno de Cobra','consumivel','+8 dano/turno',0]],
    'Paladino'  => [['Maça Sagrada','arma','+5 dano sagrado',7],['Armadura de Placa','armadura','-8 dano recebido',0],['Símbolo Sagrado','especial','Cura 15 HP/turno',0]],
    'Ranger'    => [['Arco Longo','arma','Ataque à distância',7],['Faca de Caça','arma','Ataque secundário',4],['Armadilha','especial','Imobiliza inimigo',0]],
    'Bárbaro'   => [['Machado de Guerra','arma','Dano brutal',12],['Pele de Urso','armadura','-4 dano recebido',0],['Poção de Fúria','consumivel','+20 HP temp.',0]],
];

$ins = $pdo->prepare("INSERT INTO itens (personagem_id,nome,tipo,efeito,bonus_dano,equipado) VALUES (?,?,?,?,?,1)");
foreach ($kits[$classe] ?? $kits['Guerreiro'] as [$n, $t, $e, $b]) {
    $ins->execute([$id, $n, $t, $e, $b]);
}

echo json_encode(['sucesso' => true, 'id' => $id, 'nome' => $nome, 'reconexao' => false]);
