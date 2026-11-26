<?php
require_once __DIR__ . '\\..\\config\\database.php';
$pdo = getConexao();


$json = file_get_contents('php://input');
$dados = json_decode($json, true);
$ids = $dados['personagens'] ?? [];

if (!empty($ids)) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $sql = "SELECT id, nome, imagem FROM personagem WHERE id IN ($placeholders)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($ids);
    $personagens = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sql2 = "
        SELECT ph.personagem_id, h.id AS habilidade_id, h.nome, h.dano, h.cura, h.tipo
        FROM personagem_habilidade ph
        JOIN habilidades h ON ph.habilidade_id = h.id
        WHERE ph.personagem_id IN ($placeholders)
    ";
    $stmt = $pdo->prepare($sql2);
    $stmt->execute($ids);
    $habilidades = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($personagens as &$p) {
        $p['habilidades'] = array_filter($habilidades, function($h) use ($p) {
            return $h['personagem_id'] == $p['id'];
        });
        $p['habilidades'] = array_values($p['habilidades']);
    }

} else {
    $personagens = [];
}

header('Content-Type: application/json');
echo json_encode($personagens);
?>