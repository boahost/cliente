<?php
/**
 * Script para atualizar a URL base do WHMCS
 * Acesse: http://localhost:8080/update-url.php
 * 
 * IMPORTANTE: Remova este arquivo após usar por questões de segurança!
 */

require_once 'configuration.php';

try {
    // Conectar ao banco de dados
    $conn = new mysqli($db_host, $db_username, $db_password, $db_name);
    
    if ($conn->connect_error) {
        die("Erro de conexão: " . $conn->connect_error);
    }
    
    $newUrl = 'https://app.boahost.net/cliente/';
    
    // Atualizar Domain
    $sql = "UPDATE `tblconfiguration` SET `value` = ?, `updated_at` = NOW() WHERE `setting` = 'Domain'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $newUrl);
    $stmt->execute();
    $affectedDomain = $stmt->affected_rows;
    $stmt->close();
    
    // Atualizar SystemURL se existir
    $sql = "UPDATE `tblconfiguration` SET `value` = ?, `updated_at` = NOW() WHERE `setting` = 'SystemURL'";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $newUrl);
    $stmt->execute();
    $affectedSystemURL = $stmt->affected_rows;
    $stmt->close();
    
    // Verificar valores atuais
    $result = $conn->query("SELECT `setting`, `value` FROM `tblconfiguration` WHERE `setting` IN ('Domain', 'SystemURL')");
    
    echo "<h2>URL atualizada com sucesso!</h2>";
    echo "<p>Nova URL: <strong>$newUrl</strong></p>";
    echo "<p>Linhas afetadas (Domain): $affectedDomain</p>";
    echo "<p>Linhas afetadas (SystemURL): $affectedSystemURL</p>";
    echo "<hr>";
    echo "<h3>Valores atuais:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><th>Setting</th><th>Value</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>{$row['setting']}</td><td>{$row['value']}</td></tr>";
    }
    echo "</table>";
    
    $conn->close();
    
    echo "<hr>";
    echo "<p style='color: red;'><strong>IMPORTANTE: Remova este arquivo (update-url.php) após usar!</strong></p>";
    
} catch (Exception $e) {
    die("Erro: " . $e->getMessage());
}
?>

