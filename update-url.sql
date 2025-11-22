-- Script para atualizar a URL base do WHMCS
-- Atualiza a configuração 'Domain' na tabela tblconfiguration

-- Atualizar ou inserir a configuração Domain
UPDATE `tblconfiguration` 
SET `value` = 'http://localhost:8080/' 
WHERE `setting` = 'Domain';

-- Se não existir, inserir
INSERT INTO `tblconfiguration` (`setting`, `value`, `created_at`, `updated_at`)
SELECT 'Domain', 'http://localhost:8080/', NOW(), NOW()
WHERE NOT EXISTS (
    SELECT 1 FROM `tblconfiguration` WHERE `setting` = 'Domain'
);

-- Também atualizar SystemURL se existir (algumas versões do WHMCS usam isso)
UPDATE `tblconfiguration` 
SET `value` = 'http://localhost:8080/' 
WHERE `setting` = 'SystemURL';

-- Verificar o resultado
SELECT `setting`, `value` FROM `tblconfiguration` 
WHERE `setting` IN ('Domain', 'SystemURL');

