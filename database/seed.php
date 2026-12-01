<?php

declare(strict_types=1);

/*
 * Configuração do banco local.
 *
 * No XAMPP, normalmente:
 * usuário: root
 * senha: vazia
 */

$host = 'localhost';
$banco = 'sistema_chamados';
$usuario = 'root';
$senha = '';

$dsn = "mysql:host={$host};dbname={$banco};charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $usuario, $senha, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);

    $pdo->beginTransaction();

    /*
     * Usuários fictícios utilizados nos testes da atividade.
     *
     * As senhas em texto aparecem somente neste script para gerar os hashes.
     * O banco de dados receberá apenas o resultado de password_hash().
     */

    $usuarios = [
        [
            'nome' => 'Roberto',
            'email' => 'roberto@exemplo.com',
            'senha' => 'Admin@123',
            'perfil' => 'administrador'
        ],
        [
            'nome' => 'Carlos',
            'email' => 'carlos@exemplo.com',
            'senha' => 'Carlos@123',
            'perfil' => 'funcionario'
        ],
        [
            'nome' => 'Mariana',
            'email' => 'mariana@exemplo.com',
            'senha' => 'Mariana@123',
            'perfil' => 'funcionario'
        ]
    ];

    $sqlUsuario = '
        INSERT INTO users (
            nome,
            email,
            password_hash,
            perfil
        ) VALUES (
            :nome,
            :email,
            :password_hash,
            :perfil
        )
        ON DUPLICATE KEY UPDATE
            nome = VALUES(nome),
            password_hash = VALUES(password_hash),
            perfil = VALUES(perfil)
    ';

    $stmtUsuario = $pdo->prepare($sqlUsuario);

    foreach ($usuarios as $dadosUsuario) {
        $hash = password_hash(
            $dadosUsuario['senha'],
            PASSWORD_DEFAULT
        );

        $stmtUsuario->execute([
            ':nome' => $dadosUsuario['nome'],
            ':email' => $dadosUsuario['email'],
            ':password_hash' => $hash,
            ':perfil' => $dadosUsuario['perfil']
        ]);
    }

    /*
     * Localiza os IDs de Carlos e Mariana.
     * Não utilizamos números fixos porque os IDs podem mudar.
     */

    $sqlIds = '
        SELECT id, email
        FROM users
        WHERE email IN (
            :email_carlos,
            :email_mariana
        )
    ';

    $stmtIds = $pdo->prepare($sqlIds);

    $stmtIds->execute([
        ':email_carlos' => 'carlos@exemplo.com',
        ':email_mariana' => 'mariana@exemplo.com'
    ]);

    $ids = [];

    foreach ($stmtIds->fetchAll() as $usuarioEncontrado) {
        $ids[$usuarioEncontrado['email']] =
            (int) $usuarioEncontrado['id'];
    }

    if (
        !isset($ids['carlos@exemplo.com']) ||
        !isset($ids['mariana@exemplo.com'])
    ) {
        throw new RuntimeException(
            'Não foi possível localizar Carlos e Mariana.'
        );
    }

    /*
     * Remove somente os chamados criados anteriormente pelo seed.
     * Isso permite executar o seed novamente sem duplicar exemplos.
     */

    $sqlRemocao = "
        DELETE FROM tickets
        WHERE titulo LIKE '[SEED]%'
    ";

    $pdo->exec($sqlRemocao);

    /*
     * Inserção dos chamados fictícios.
     */

    $sqlChamado = '
        INSERT INTO tickets (
            user_id,
            titulo,
            descricao,
            categoria,
            prioridade,
            status,
            resposta
        ) VALUES (
            :user_id,
            :titulo,
            :descricao,
            :categoria,
            :prioridade,
            :status,
            :resposta
        )
    ';

    $stmtChamado = $pdo->prepare($sqlChamado);

    $chamados = [
        [
            'user_id' => $ids['carlos@exemplo.com'],
            'titulo' => '[SEED] Impressora indisponível',
            'descricao' => 'A impressora do setor não está imprimindo.',
            'categoria' => 'hardware',
            'prioridade' => 'alta',
            'status' => 'pendente',
            'resposta' => null
        ],
        [
            'user_id' => $ids['carlos@exemplo.com'],
            'titulo' => '[SEED] Instalação de software',
            'descricao' => 'É necessária a instalação de um editor de código.',
            'categoria' => 'software',
            'prioridade' => 'baixa',
            'status' => 'resolvido',
            'resposta' => 'Software instalado e validado.'
        ],
        [
            'user_id' => $ids['mariana@exemplo.com'],
            'titulo' => '[SEED] Falha de conexão',
            'descricao' => 'O computador perde a conexão com a rede interna.',
            'categoria' => 'rede',
            'prioridade' => 'media',
            'status' => 'em_atendimento',
            'resposta' => 'A equipe está verificando o ponto de rede.'
        ],
        [
            'user_id' => $ids['mariana@exemplo.com'],
            'titulo' => '[SEED] Computador lento',
            'descricao' => 'O computador apresenta lentidão ao iniciar.',
            'categoria' => 'outros',
            'prioridade' => 'media',
            'status' => 'pendente',
            'resposta' => null
        ]
    ];

    foreach ($chamados as $chamado) {
        $stmtChamado->execute([
            ':user_id' => $chamado['user_id'],
            ':titulo' => $chamado['titulo'],
            ':descricao' => $chamado['descricao'],
            ':categoria' => $chamado['categoria'],
            ':prioridade' => $chamado['prioridade'],
            ':status' => $chamado['status'],
            ':resposta' => $chamado['resposta']
        ]);
    }

    $pdo->commit();

    echo "Dados iniciais inseridos com sucesso." . PHP_EOL;
} catch (Throwable $erro) {
    if (
        isset($pdo) &&
        $pdo instanceof PDO &&
        $pdo->inTransaction()
    ) {
        $pdo->rollBack();
    }

    echo "Erro ao executar o seed: ";
    echo $erro->getMessage();
    echo PHP_EOL;

    exit(1);
}