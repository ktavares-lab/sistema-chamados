<?php

declare(strict_types=1);

/**
 * Cria ou recupera o token CSRF da sessão.
 */
function gerarTokenCsrf(): string
{
    if (
        !isset($_SESSION['csrf_token'])
        || !is_string($_SESSION['csrf_token'])
    ) {
        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf_token'];
}

/**
 * Retorna o campo oculto usado nos formulários.
 */
function campoCsrf(): string
{
    $token = gerarTokenCsrf();

    return sprintf(
        '<input type="hidden" name="csrf_token" value="%s">',
        htmlspecialchars(
            $token,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        )
    );
}

/**
 * Valida o token recebido.
 */
function validarTokenCsrf(?string $tokenRecebido): bool
{
    if (
        !isset($_SESSION['csrf_token'])
        || !is_string($_SESSION['csrf_token'])
        || !is_string($tokenRecebido)
    ) {
        return false;
    }

    return hash_equals(
        $_SESSION['csrf_token'],
        $tokenRecebido
    );
}

/**
 * Interrompe a operação quando o token é inválido.
 */
function exigirTokenCsrf(): void
{
    $tokenRecebido = $_POST['csrf_token'] ?? null;

    if (!validarTokenCsrf($tokenRecebido)) {
        http_response_code(403);
        exit('Token CSRF inválido ou ausente.');
    }
}