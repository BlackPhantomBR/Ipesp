<?php
// C:\xampp\htdocs\Sistema GCMSP\api_send.php
// Endpoint para chamadas PHP internas

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['erro' => 'Método não permitido']);
    exit;
}

$dados = json_decode(file_get_contents('php://input'), true);

if (!$dados || !isset($dados['numero']) || !isset($dados['mensagem'])) {
    echo json_encode(['erro' => 'Número e mensagem são obrigatórios']);
    exit;
}

$ch = curl_init('http://localhost:3000/api/enviar');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($dados));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$resposta = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode !== 200) {
    echo json_encode(['erro' => 'Bot WhatsApp não está rodando']);
    exit;
}

echo $resposta;
?>