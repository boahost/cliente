-- ============================================================================
-- SCRIPT SQL - Banco Inter para WHMCS
-- Sistema completo de geração e envio de boletos/PIX
-- ============================================================================
-- Autor: BoaHost
-- Data: 21/11/2024
-- Versão: 2.0
-- ============================================================================

-- ============================================================================
-- TABELA 1: mod_inter_tokens
-- Descrição: Armazena tokens OAuth do Banco Inter para cache
-- ============================================================================

CREATE TABLE IF NOT EXISTS `mod_inter_tokens` (
  `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT 'ID único do token',
  `token` TEXT NOT NULL COMMENT 'Token OAuth completo em formato JSON',
  `expires_at` DATETIME NOT NULL COMMENT 'Data/hora de expiração do token',
  `created_at` DATETIME NOT NULL COMMENT 'Data/hora de criação do token',
  PRIMARY KEY (`id`),
  KEY `idx_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='Cache de tokens OAuth do Banco Inter';

-- ============================================================================
-- TABELA 2: mod_inter_cobrancas
-- Descrição: Armazena todas as cobranças geradas no Banco Inter
-- ============================================================================

CREATE TABLE IF NOT EXISTS `mod_inter_cobrancas` (
  `id` INT(11) NOT NULL AUTO_INCREMENT COMMENT 'ID único da cobrança',
  `invoiceid` INT(11) NOT NULL COMMENT 'ID da fatura no WHMCS',
  `codigo_solicitacao` VARCHAR(255) NOT NULL COMMENT 'UUID da cobrança no Banco Inter',
  `nosso_numero` VARCHAR(255) DEFAULT NULL COMMENT 'Nosso número do boleto',
  `linha_digitavel` TEXT DEFAULT NULL COMMENT 'Linha digitável do boleto para pagamento',
  `qr_code` TEXT DEFAULT NULL COMMENT 'Chave PIX Copia e Cola',
  `qr_code_base64` TEXT DEFAULT NULL COMMENT 'QR Code em base64 (imagem)',
  `pdf_base64` LONGTEXT DEFAULT NULL COMMENT 'PDF do boleto em base64',
  `status` VARCHAR(50) DEFAULT 'PENDENTE' COMMENT 'Status da cobrança (PENDENTE, PAGO, CANCELADO, VENCIDO)',
  `valor` DECIMAL(10,2) NOT NULL COMMENT 'Valor da cobrança',
  `data_vencimento` DATE NOT NULL COMMENT 'Data de vencimento do boleto',
  `email_enviado` TINYINT(1) DEFAULT 0 COMMENT 'Flag se o e-mail com dados do boleto já foi enviado (0=não, 1=sim)',
  `created_at` DATETIME NOT NULL COMMENT 'Data/hora de criação da cobrança',
  `updated_at` DATETIME NOT NULL COMMENT 'Data/hora da última atualização',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_invoiceid` (`invoiceid`),
  KEY `idx_codigo_solicitacao` (`codigo_solicitacao`),
  KEY `idx_status` (`status`),
  KEY `idx_data_vencimento` (`data_vencimento`),
  KEY `idx_email_enviado` (`email_enviado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COMMENT='Cobranças geradas no Banco Inter';

-- ============================================================================
-- ADICIONAR COLUNA email_enviado (caso não exista)
-- ============================================================================

-- Verificar e adicionar coluna email_enviado se não existir
SET @column_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'mod_inter_cobrancas' 
    AND COLUMN_NAME = 'email_enviado'
);

SET @sql = IF(@column_exists = 0, 
    'ALTER TABLE mod_inter_cobrancas ADD COLUMN email_enviado TINYINT(1) DEFAULT 0 COMMENT "Flag se o e-mail foi enviado" AFTER data_vencimento',
    'SELECT "Coluna email_enviado já existe" AS Info'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================================================
-- ÍNDICES ADICIONAIS (otimização)
-- ============================================================================

-- Criar índices se não existirem
CREATE INDEX IF NOT EXISTS idx_nosso_numero ON mod_inter_cobrancas(nosso_numero);
CREATE INDEX IF NOT EXISTS idx_created_at ON mod_inter_cobrancas(created_at);

-- ============================================================================
-- VIEWS ÚTEIS (opcional)
-- ============================================================================

-- View: Cobranças pendentes de envio de e-mail
CREATE OR REPLACE VIEW vw_inter_pendentes_email AS
SELECT 
    c.id,
    c.invoiceid,
    c.codigo_solicitacao,
    c.valor,
    c.data_vencimento,
    c.status,
    i.invoicenum,
    i.userid,
    cl.firstname,
    cl.lastname,
    cl.email,
    c.created_at
FROM mod_inter_cobrancas c
INNER JOIN tblinvoices i ON c.invoiceid = i.id
INNER JOIN tblclients cl ON i.userid = cl.id
WHERE c.email_enviado = 0 
  AND c.linha_digitavel IS NOT NULL
  AND c.status = 'PENDENTE'
ORDER BY c.created_at DESC;

-- View: Estatísticas de cobranças
CREATE OR REPLACE VIEW vw_inter_estatisticas AS
SELECT 
    COUNT(*) as total_cobrancas,
    SUM(CASE WHEN status = 'PENDENTE' THEN 1 ELSE 0 END) as pendentes,
    SUM(CASE WHEN status = 'PAGO' THEN 1 ELSE 0 END) as pagas,
    SUM(CASE WHEN status = 'VENCIDO' THEN 1 ELSE 0 END) as vencidas,
    SUM(CASE WHEN status = 'CANCELADO' THEN 1 ELSE 0 END) as canceladas,
    SUM(CASE WHEN email_enviado = 1 THEN 1 ELSE 0 END) as emails_enviados,
    SUM(valor) as valor_total,
    SUM(CASE WHEN status = 'PENDENTE' THEN valor ELSE 0 END) as valor_pendente,
    SUM(CASE WHEN status = 'PAGO' THEN valor ELSE 0 END) as valor_pago
FROM mod_inter_cobrancas;

-- View: Cobranças recentes (últimas 100)
CREATE OR REPLACE VIEW vw_inter_recentes AS
SELECT 
    c.id,
    c.invoiceid,
    i.invoicenum,
    cl.firstname,
    cl.lastname,
    cl.email,
    c.codigo_solicitacao,
    c.nosso_numero,
    c.valor,
    c.data_vencimento,
    c.status,
    c.email_enviado,
    CASE 
        WHEN c.linha_digitavel IS NOT NULL THEN 'Sim'
        ELSE 'Não'
    END as tem_linha_digitavel,
    CASE 
        WHEN c.qr_code IS NOT NULL THEN 'Sim'
        ELSE 'Não'
    END as tem_pix,
    c.created_at,
    c.updated_at
FROM mod_inter_cobrancas c
INNER JOIN tblinvoices i ON c.invoiceid = i.id
INNER JOIN tblclients cl ON i.userid = cl.id
ORDER BY c.created_at DESC
LIMIT 100;

-- ============================================================================
-- CONSULTAS ÚTEIS (comentadas)
-- ============================================================================

/*
-- Ver todas as cobranças
SELECT * FROM mod_inter_cobrancas ORDER BY created_at DESC LIMIT 10;

-- Ver cobranças de uma fatura específica
SELECT * FROM mod_inter_cobrancas WHERE invoiceid = 6949;

-- Ver cobranças pendentes de e-mail
SELECT * FROM vw_inter_pendentes_email;

-- Ver estatísticas gerais
SELECT * FROM vw_inter_estatisticas;

-- Ver cobranças vencendo hoje
SELECT 
    c.*,
    i.invoicenum,
    cl.email
FROM mod_inter_cobrancas c
INNER JOIN tblinvoices i ON c.invoiceid = i.id
INNER JOIN tblclients cl ON i.userid = cl.id
WHERE c.data_vencimento = CURDATE()
  AND c.status = 'PENDENTE';

-- Marcar e-mail como enviado
UPDATE mod_inter_cobrancas 
SET email_enviado = 1, updated_at = NOW() 
WHERE invoiceid = 6949;

-- Ver cobranças sem linha digitável (incompletas)
SELECT 
    invoiceid,
    codigo_solicitacao,
    valor,
    created_at
FROM mod_inter_cobrancas 
WHERE linha_digitavel IS NULL 
ORDER BY created_at DESC;

-- Limpar cobranças antigas (mais de 1 ano)
DELETE FROM mod_inter_cobrancas 
WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 YEAR)
  AND status IN ('CANCELADO', 'PAGO');

-- Ver tokens OAuth ativos
SELECT 
    id,
    expires_at,
    created_at,
    CASE 
        WHEN expires_at > NOW() THEN 'Válido'
        ELSE 'Expirado'
    END as status
FROM mod_inter_tokens 
ORDER BY created_at DESC;
*/

-- ============================================================================
-- VERIFICAÇÃO FINAL
-- ============================================================================

-- Mostrar estrutura das tabelas criadas
SELECT 
    'mod_inter_tokens' as tabela,
    COUNT(*) as total_registros
FROM mod_inter_tokens
UNION ALL
SELECT 
    'mod_inter_cobrancas' as tabela,
    COUNT(*) as total_registros
FROM mod_inter_cobrancas;

-- Mostrar colunas da tabela principal
SELECT 
    COLUMN_NAME as coluna,
    COLUMN_TYPE as tipo,
    IS_NULLABLE as nulo,
    COLUMN_KEY as chave,
    COLUMN_DEFAULT as padrao,
    COLUMN_COMMENT as comentario
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'mod_inter_cobrancas'
ORDER BY ORDINAL_POSITION;

-- ============================================================================
-- FIM DO SCRIPT
-- ============================================================================

SELECT '✅ Script executado com sucesso!' as Status;
SELECT 'Tabelas criadas: mod_inter_tokens, mod_inter_cobrancas' as Info;
SELECT 'Views criadas: vw_inter_pendentes_email, vw_inter_estatisticas, vw_inter_recentes' as Info;

