<?php
require_once 'config.php';

$data = json_decode(file_get_contents('php://input'), true);
$token = $data['token'];

$secretKey = RECAPTCHA_SECRET_KEY;

$url = "https://www.google.com/recaptcha/api/siteverify?secret={$secretKey}&response={$token}";

$resposta = file_get_contents($url);
$resultado = json_decode($resposta, true);

if ($resultado['success']) {
    echo json_encode(['sucesso' => true]);
} else {
    echo json_encode(['sucesso' => false]);
}
