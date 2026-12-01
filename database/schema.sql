CREATE DATABASE IF NOT EXISTS sistema_chamados
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE sistema_chamados;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    perfil ENUM('funcionario', 'administrador')
        NOT NULL DEFAULT 'funcionario',
    created_at TIMESTAMP
        NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tickets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    descricao TEXT NOT NULL,
    categoria ENUM(
        'hardware',
        'software',
        'rede',
        'outros'
    ) NOT NULL,
    prioridade ENUM(
        'baixa',
        'media',
        'alta'
    ) NOT NULL,
    status ENUM(
        'pendente',
        'em_atendimento',
        'resolvido'
    ) NOT NULL DEFAULT 'pendente',
    resposta TEXT NULL,
    created_at TIMESTAMP
        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP
        NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_tickets_users
        FOREIGN KEY (user_id)
        REFERENCES users(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    INDEX idx_tickets_user_id (user_id),
    INDEX idx_tickets_status (status)
) ENGINE=InnoDB;