<?php

declare(strict_types=1);

/**
 * Verifica se existe um usuário autenticado.
 */
function estaAutenticado(): bool
{
    return isset(
        $_SESSION['usuario_id'],
        $_SESSION['usuario_nome'],
        $_SESSION['usuario_email'],
        $_SESSION['usuario_perfil']
    );
}

/**
 * Exige autenticação para acessar a página.
 */
function exigirLogin(): void
{
    if (!estaAutenticado()) {
        definirMensagem(
            'erro',
            'Faça login para acessar esta página.'
        );

        redirecionar('/sistema-chamados/auth/login.php');
    }
}

/**
 * Exige que o usuário autenticado seja administrador.
 */
function exigirAdministrador(): void
{
    exigirLogin();

    if ($_SESSION['usuario_perfil'] !== 'administrador') {
        http_response_code(403);
        exit('Acesso negado.');
    }
}

/**
 * Retorna o ID do usuário autenticado.
 */
function usuarioId(): int
{
    exigirLogin();

    return (int) $_SESSION['usuario_id'];
}

/**
 * Retorna o perfil do usuário autenticado.
 */
function usuarioPerfil(): string
{
    exigirLogin();

    return (string) $_SESSION['usuario_perfil'];
}

/**
 * Indica se o usuário atual é administrador.
 */
function usuarioEhAdministrador(): bool
{
    return estaAutenticado()
        && $_SESSION['usuario_perfil'] === 'administrador';
}