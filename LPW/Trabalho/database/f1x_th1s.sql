CREATE DATABASE IF NOT EXISTS f1x_th1s
DEFAULT CHARACTER SET utf8mb4
DEFAULT COLLATE utf8mb4_unicode_ci;

USE f1x_th1s;

CREATE TABLE planos (
    id_plano INT AUTO_INCREMENT PRIMARY KEY,
    nome_plano VARCHAR(50) NOT NULL,
    valor_mensal DECIMAL(10, 2) NOT NULL,
    limite_diario INT NULL COMMENT 'NULL representa chamados ilimitados',
    tempo_resposta VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE clientes (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    id_plano INT NOT NULL DEFAULT 1,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    telefone VARCHAR(20) NOT NULL,
    data_cadastro DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cliente_plano FOREIGN KEY (id_plano)
        REFERENCES planos(id_plano)
        ON UPDATE CASCADE
        ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE chamados (
    id_chamado INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NOT NULL,
    tipo_problema ENUM('hardware', 'software', 'rede') NOT NULL,
    detalhe_tecnico VARCHAR(120) NOT NULL COMMENT 'Número de série, SO/Programa ou Tipo de conexão',
    prioridade ENUM('leve', 'importante', 'critica') NOT NULL,
    descricao VARCHAR(300) NOT NULL,
    status ENUM('Aberto', 'Em Atendimento', 'Resolvido') DEFAULT 'Aberto',
    data_abertura DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_chamado_cliente FOREIGN KEY (id_cliente)
        REFERENCES clientes(id_cliente)
        ON UPDATE CASCADE
        ON DELETE CASCADE
) ENGINE=InnoDB;