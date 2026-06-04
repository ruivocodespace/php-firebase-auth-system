<?php
// salvar_sessao.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (isset($data['uid']) && isset($data['email'])) {
    $_SESSION['logado'] = true;
    $_SESSION['uid'] = $data['uid'];
    $_SESSION['email'] = $data['email'];

    // FORÇA O PHP A GRAVAR NO DISCO AGORA ANTES QUE O JS REDIRECIONE
    session_write_close();

    echo json_encode(["sucesso" => true]);
} else {
    echo json_encode(["sucesso" => false, "erro" => "Dados ausentes."]);
}
exit;
