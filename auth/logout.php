<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/csrf.php';

exigirPost();
exigirTokenCsrf();

/*
 * Limpa todas as informações armazenadas na sessão.
 */
$_SESSION = [];

/*
 * Remove também o cookie que contém o ID da sessão.
 */
if (ini_get('session.use_cookies')) {
    $parametros = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => $parametros['path'],
            'domain' => $parametros['domain'],
            'secure' => (bool) $parametros['secure'],
            'httponly' => (bool) $parametros['httponly'],
            'samesite' => $parametros['samesite'] ?? 'Lax'
        ]
    );
}

/*
 * Invalida a sessão no servidor.
 */
session_destroy();

redirecionar('/sistema-chamados/auth/login.php');