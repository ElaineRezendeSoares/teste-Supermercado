CREATE DATABASE IF NOT EXISTS mercado_pdv;
USE mercado_pdv;

CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,
    perfil VARCHAR(20) NOT NULL DEFAULT 'operador',
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
);

SET @coluna_email = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = 'mercado_pdv'
      AND TABLE_NAME = 'usuarios'
      AND COLUMN_NAME = 'email'
);
SET @sql_email = IF(
    @coluna_email = 0,
    'ALTER TABLE usuarios ADD COLUMN email VARCHAR(100) NULL UNIQUE AFTER usuario',
    'SELECT 1'
);
PREPARE stmt_email FROM @sql_email;
EXECUTE stmt_email;
DEALLOCATE PREPARE stmt_email;

UPDATE usuarios
SET email = 'admin@mercadosubtil.com'
WHERE usuario = 'admin' AND (email IS NULL OR email = '');

CREATE TABLE IF NOT EXISTS produtos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_barras VARCHAR(50) UNIQUE NOT NULL,
    nome VARCHAR(100) NOT NULL,
    preco DECIMAL(10, 2) NOT NULL,
    estoque INT NOT NULL
);

CREATE TABLE IF NOT EXISTS vendas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data_venda DATETIME DEFAULT CURRENT_TIMESTAMP,
    valor_total DECIMAL(10, 2) NOT NULL
);

CREATE TABLE IF NOT EXISTS itens_venda (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venda_id INT NOT NULL,
    produto_id INT NOT NULL,
    quantidade INT NOT NULL,
    preco_unitario DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (venda_id) REFERENCES vendas(id),
    FOREIGN KEY (produto_id) REFERENCES produtos(id)
);

-- Produtos de exemplo para testar o código de barras
INSERT IGNORE INTO produtos (codigo_barras, nome, preco, estoque) VALUES
('7891000100103', 'Arroz Branco 5kg', 24.90, 50),
('7891000200202', 'Feijão Carioca 1kg', 8.50, 40),
('7891000300301', 'Óleo de Soja 900ml', 6.20, 30),
('7891000400400', 'Leite Integral 1L', 4.75, 60),
('101', 'Café Torrado 500g', 15.90, 25);