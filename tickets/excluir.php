<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

exigirLogin();
exigirPost();
exigirTokenCsrf();

$id = filter_input(
    INPUT_POST,
    'id',
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    http_response_code(400);
    exit('Identificador inválido.');
}

$pdo = obterConexao();

if (usuarioEhAdministrador()) {
    $sql = '
        DELETE FROM tickets
        WHERE id = :id
    ';

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':id' => $id
    ]);
} else {
    $sql = '
        DELETE FROM tickets
        WHERE id = :id
          AND user_id = :user_id
          AND status = "pendente"
    ';

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ':id' => $id,
        ':user_id' => usuarioId()
    ]);
}

if ($stmt->rowCount() < 1) {
    http_response_code(403);

    exit(
        'O chamado não existe ou você não possui '
        . 'permissão para excluí-lo.'
    );
}

definirMensagem(
    'sucesso',
    'Chamado excluído com sucesso.'
);

redirecionar('/projeto/painel.php');