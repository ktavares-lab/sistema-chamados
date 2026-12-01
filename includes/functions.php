<?php

declare(strict_types=1);

/**
 * Escapa conteúdo antes da exibição no HTML.
 */
function escapar(?string $conteudo): string
{
    return htmlspecialchars(
        $conteudo ?? '',
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

/**
 * Redireciona e encerra imediatamente a execução.
 */
function redirecionar(string $pagina): never
{
    header("Location: {$pagina}");
    exit;
}

/**
 * Confirma que a requisição utiliza o método POST.
 */
function exigirPost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Método não permitido.');
    }
}

/**
 * Recupera e limpa uma mensagem temporária.
 */
function obterMensagem(): ?array
{
    if (!isset($_SESSION['mensagem'])) {
        return null;
    }

    $mensagem = $_SESSION['mensagem'];
    unset($_SESSION['mensagem']);

    return $mensagem;
}

/**
 * Armazena uma mensagem para a próxima página.
 */
function definirMensagem(
    string $tipo,
    string $texto
): void {
    $_SESSION['mensagem'] = [
        'tipo' => $tipo,
        'texto' => $texto
    ];
}