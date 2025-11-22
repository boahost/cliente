-- Script SQL para adicionar coluna email_enviado na tabela mod_inter_cobrancas
-- Esta coluna é opcional, mas evita envios duplicados de e-mail
-- Execute este script no phpMyAdmin ou terminal MySQL

ALTER TABLE mod_inter_cobrancas 
ADD COLUMN IF NOT EXISTS email_enviado TINYINT(1) DEFAULT 0 
COMMENT 'Controla se o e-mail com dados do boleto já foi enviado (0=não, 1=sim)';

-- Verificar se foi criada
SELECT 
    COLUMN_NAME, 
    DATA_TYPE, 
    COLUMN_DEFAULT, 
    COLUMN_COMMENT
FROM INFORMATION_SCHEMA.COLUMNS 
WHERE TABLE_NAME = 'mod_inter_cobrancas' 
AND COLUMN_NAME = 'email_enviado';

