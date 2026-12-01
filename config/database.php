<?php

declare(strict_types=1);

function obterConexao(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $arquivoConfiguracao = __DIR__ . '/database.local.php';

    if (!file_exists($arquivoConfiguracao)) {
        throw new RuntimeException(
            'Arquivo config/database.local.php não encontrado.'
        );
    }

    $config = require $arquivoConfiguracao;

    $camposObrigatorios = [
        'host',
        'port',
        'dbname',
        'username',
        'password'
    ];

    foreach ($camposObrigatorios as $campo) {
        if (!array_key_exists($campo, $config)) {
            throw new RuntimeException(
                "Configuração obrigatória ausente: {$campo}"
            );
        }
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $config['host'],
        $config['port'],
        $config['dbname']
    );

    $pdo = new PDO(
        $dsn,
        $config['username'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

    return $pdo;
}
