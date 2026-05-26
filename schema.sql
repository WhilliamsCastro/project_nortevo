-- ====================================================================
-- BANCO DE DADOS RELACIONAL NORTEVO
-- ESTE ARQUIVO DEVE SER IMPORTADO NO PHPMYADMIN (XAMPP) OU VIA CLI
-- ====================================================================

CREATE DATABASE IF NOT EXISTS nortevo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nortevo;

-- 1. Tabela de Usuários (com password_hash BCrypt)
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) DEFAULT '',
    email VARCHAR(255) UNIQUE NOT NULL,
    senha_hash VARCHAR(255) NOT NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'usuario',
    ativo VARCHAR(3) DEFAULT 'SIM',
    expira_em DATE DEFAULT NULL,
    foto_url VARCHAR(500) DEFAULT '',
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabela de Clientes
CREATE TABLE IF NOT EXISTS clientes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    cpf_cnpj VARCHAR(20) UNIQUE NOT NULL,
    telefone VARCHAR(20),
    email VARCHAR(255),
    endereco TEXT,
    cidade VARCHAR(100),
    status ENUM('Ativo', 'Inativo') NOT NULL DEFAULT 'Ativo',
    documento_url VARCHAR(500) DEFAULT NULL,
    usuario_criacao_id INT DEFAULT NULL,
    data_cadastro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_criacao_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_clientes_cpf (cpf_cnpj),
    INDEX idx_clientes_nome (nome)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabela de Atendimentos (Relacionada a Clientes por ID)
CREATE TABLE IF NOT EXISTS atendimentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data_atendimento DATE NOT NULL,
    cliente_id INT NOT NULL,
    tipo_atendimento VARCHAR(100),
    plano VARCHAR(100),
    forma_pagamento_1 VARCHAR(50),
    valor_pagamento_1 DECIMAL(10,2) DEFAULT 0.00,
    forma_pagamento_2 VARCHAR(50),
    valor_pagamento_2 DECIMAL(10,2) DEFAULT 0.00,
    valor_consulta DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    origem_paciente VARCHAR(100),
    indicacao VARCHAR(100),
    indicado_por VARCHAR(100),
    observacoes TEXT,
    documento_url VARCHAR(500) DEFAULT NULL,
    usuario_criacao_id INT DEFAULT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_criacao_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_atendimentos_data (data_atendimento),
    INDEX idx_atendimentos_cliente (cliente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabela de Leads
CREATE TABLE IF NOT EXISTS leads (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data_lead DATE NOT NULL,
    origem_lead VARCHAR(100),
    interesse TEXT,
    qtd_recebidos INT DEFAULT 0,
    qtd_agendados INT DEFAULT 0,
    qtd_remarcados INT DEFAULT 0,
    documento_url VARCHAR(500) DEFAULT NULL,
    usuario_criacao_id INT DEFAULT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_criacao_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_leads_data (data_lead)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabela de Consultorias (Relacionada a Clientes por ID)
CREATE TABLE IF NOT EXISTS consultorias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    tipo_consultoria VARCHAR(100),
    data_inicio DATE NOT NULL,
    data_termino DATE DEFAULT NULL,
    status VARCHAR(50) DEFAULT 'Em Andamento',
    documento_url VARCHAR(500) DEFAULT NULL,
    usuario_criacao_id INT DEFAULT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_criacao_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_consultorias_cliente (cliente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabela de Notas Fiscais (Relacionada a Clientes por ID)
CREATE TABLE IF NOT EXISTS notas_fiscais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data_registro DATE NOT NULL,
    cliente_id INT NOT NULL,
    num_nf VARCHAR(50),
    valor_nf DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    data_emissao_nf DATE DEFAULT NULL,
    status_nf VARCHAR(50) DEFAULT 'Pendente',
    documento_url VARCHAR(500) DEFAULT NULL,
    usuario_criacao_id INT DEFAULT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_criacao_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_nf_cliente (cliente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Tabela de Despesas
CREATE TABLE IF NOT EXISTS despesas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data_despesa DATE NOT NULL,
    categoria VARCHAR(100) NOT NULL,
    valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    descricao TEXT,
    documento_url VARCHAR(500) DEFAULT NULL,
    usuario_criacao_id INT DEFAULT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_criacao_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_despesas_data (data_despesa),
    INDEX idx_despesas_categoria (categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Tabela de Boletos (Relacionada a Clientes por ID)
CREATE TABLE IF NOT EXISTS boletos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    numero_boleto VARCHAR(100),
    valor DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    data_vencimento DATE NOT NULL,
    data_pagamento DATE DEFAULT NULL,
    status VARCHAR(50) DEFAULT 'Pendente',
    arquivo_url VARCHAR(500) DEFAULT NULL,
    observacoes TEXT,
    usuario_criacao_id INT DEFAULT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_criacao_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_boletos_cliente (cliente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Tabela de Visitas (Relacionada a Clientes por ID)
CREATE TABLE IF NOT EXISTS visitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    data_visita DATETIME NOT NULL,
    tipo_visita VARCHAR(100),
    local VARCHAR(255),
    observacoes TEXT,
    latitude DECIMAL(10,8) DEFAULT NULL,
    longitude DECIMAL(11,8) DEFAULT NULL,
    usuario_criacao_id INT DEFAULT NULL,
    criado_em TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_criacao_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_visitas_cliente (cliente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Tabela de Documentos Gerais
CREATE TABLE IF NOT EXISTS documentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    registro_id INT NOT NULL,
    entidade VARCHAR(100) NOT NULL, -- Ex: 'clientes', 'atendimentos', 'despesas'
    nome_arquivo VARCHAR(255) NOT NULL,
    url VARCHAR(500) NOT NULL,
    data_upload TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    observacoes TEXT,
    usuario_criacao_id INT DEFAULT NULL,
    FOREIGN KEY (usuario_criacao_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Tabela de Configurações
CREATE TABLE IF NOT EXISTS config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chave VARCHAR(100) UNIQUE NOT NULL,
    valor VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Tabela de Logs
CREATE TABLE IF NOT EXISTS logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    usuario_id INT DEFAULT NULL,
    acao VARCHAR(100) NOT NULL,
    detalhes TEXT,
    ip VARCHAR(45) DEFAULT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ====================================================================
-- POPULANDO COM DADOS INICIAIS E DE COMPATIBILIDADE
-- ====================================================================

-- Chaves de Configuração iniciais
INSERT INTO config (chave, valor) VALUES 
('seq_nota', '1'),
('whatsapp_suporte', '5594992950857'),
('favicon_url', 'https://i.ibb.co/4ZLKScrW/modelo-verde.png')
ON DUPLICATE KEY UPDATE valor = VALUES(valor);

-- Inserção dos usuários originais (Senha padrão para primeiro acesso: 'admin123')
-- O Hash '$2y$10$oaDmrckL6YjXE4CsrfngXOiHMuG0l0g4tT5FvyhUXFohN6nLDaTj.' corresponde a 'admin123'
INSERT INTO usuarios (nome, email, senha_hash, role) VALUES
('James Zampa', 'jameszdpa@gmail.com', '$2y$10$oaDmrckL6YjXE4CsrfngXOiHMuG0l0g4tT5FvyhUXFohN6nLDaTj.', 'admin'),
('Whilliams Castro', 'whilliamscastroess@gmail.com', '$2y$10$oaDmrckL6YjXE4CsrfngXOiHMuG0l0g4tT5FvyhUXFohN6nLDaTj.', 'usuario'),
('Desenvolvedor Master', 'desenvolvedor@nortevo.com', '', 'desenvolvedor'),
('Desenvolvedor Master', 'dev@nortevo.com', '', 'desenvolvedor')
ON DUPLICATE KEY UPDATE role = VALUES(role);

-- Inserção de um cliente de teste baseado no reset da planilha original
-- O ID 1 será associado ao usuário jameszdpa@gmail.com (id = 1)
INSERT INTO clientes (id, nome, cpf_cnpj, telefone, email, endereco, cidade, status, usuario_criacao_id) VALUES
(1, 'WHILLIAMS CASTRO', '01202683291', '94981459500', 'whilliams.castro@ess.adm.br', 'Rua: G11 qd:32g lt:34 cidade jardim', 'Canaã dos Carajás', 'Ativo', 1)
ON DUPLICATE KEY UPDATE nome = VALUES(nome);
