<?php
/**
 * Script de Verificação - Banco de Dados do Sistema Inter
 * Acesse: https://painel.boahost.net/verificar_banco_inter.php
 */

require_once 'init.php';

use WHMCS\Database\Capsule;

echo "<html><head><meta charset='UTF-8'><style>
body { font-family: Arial, sans-serif; padding: 20px; background: #f5f5f5; }
.success { color: green; background: #d4edda; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid green; }
.error { color: #721c24; background: #f8d7da; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #dc3545; }
.info { color: #004085; background: #cce5ff; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #007bff; }
.warning { color: #856404; background: #fff3cd; padding: 15px; border-radius: 5px; margin: 10px 0; border-left: 4px solid #ffc107; }
table { width: 100%; border-collapse: collapse; background: white; margin: 20px 0; }
th { background: #007bff; color: white; padding: 12px; text-align: left; }
td { padding: 10px; border-bottom: 1px solid #ddd; }
tr:hover { background: #f8f9fa; }
h1, h2, h3 { color: #333; }
.badge { padding: 5px 10px; border-radius: 3px; font-size: 12px; font-weight: bold; }
.badge-success { background: #28a745; color: white; }
.badge-danger { background: #dc3545; color: white; }
.badge-warning { background: #ffc107; color: #000; }
.badge-info { background: #17a2b8; color: white; }
pre { background: #f8f9fa; padding: 15px; border: 1px solid #ddd; border-radius: 5px; overflow-x: auto; }
</style></head><body>";

echo "<h1>🔍 Verificação do Banco de Dados - Sistema Inter</h1>";
echo "<hr>";

$erros = [];
$avisos = [];
$sucessos = [];

// ============================================================================
// 1. VERIFICAR SE AS TABELAS EXISTEM
// ============================================================================

echo "<h2>📊 1. Verificação de Tabelas</h2>";

$tabelasNecessarias = ['mod_inter_tokens', 'mod_inter_cobrancas'];

foreach ($tabelasNecessarias as $tabela) {
    try {
        $exists = Capsule::schema()->hasTable($tabela);
        if ($exists) {
            echo "<div class='success'>✅ Tabela <strong>$tabela</strong> existe</div>";
            $sucessos[] = "Tabela $tabela OK";
        } else {
            echo "<div class='error'>❌ Tabela <strong>$tabela</strong> NÃO EXISTE!</div>";
            $erros[] = "Tabela $tabela não encontrada";
        }
    } catch (Exception $e) {
        echo "<div class='error'>❌ Erro ao verificar tabela $tabela: " . $e->getMessage() . "</div>";
        $erros[] = "Erro em $tabela";
    }
}

// ============================================================================
// 2. VERIFICAR COLUNAS DA TABELA PRINCIPAL
// ============================================================================

echo "<h2>📋 2. Estrutura da Tabela mod_inter_cobrancas</h2>";

try {
    $colunasEsperadas = [
        'id', 'invoiceid', 'codigo_solicitacao', 'nosso_numero',
        'linha_digitavel', 'qr_code', 'qr_code_base64', 'pdf_base64',
        'status', 'valor', 'data_vencimento', 'email_enviado',
        'created_at', 'updated_at'
    ];
    
    $colunasExistentes = Capsule::schema()->getColumnListing('mod_inter_cobrancas');
    
    echo "<table>";
    echo "<tr><th>Coluna</th><th>Status</th></tr>";
    
    foreach ($colunasEsperadas as $coluna) {
        if (in_array($coluna, $colunasExistentes)) {
            echo "<tr><td>$coluna</td><td><span class='badge badge-success'>✅ Existe</span></td></tr>";
        } else {
            echo "<tr><td>$coluna</td><td><span class='badge badge-danger'>❌ Faltando</span></td></tr>";
            $erros[] = "Coluna $coluna não encontrada";
        }
    }
    
    echo "</table>";
    
    // Mostrar colunas extras (que não estão na lista esperada)
    $colunasExtras = array_diff($colunasExistentes, $colunasEsperadas);
    if (!empty($colunasExtras)) {
        echo "<div class='info'><strong>ℹ️ Colunas extras encontradas:</strong> " . implode(', ', $colunasExtras) . "</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Erro ao verificar colunas: " . $e->getMessage() . "</div>";
}

// ============================================================================
// 3. ESTATÍSTICAS
// ============================================================================

echo "<h2>📈 3. Estatísticas de Uso</h2>";

try {
    $stats = Capsule::table('mod_inter_cobrancas')
        ->selectRaw('
            COUNT(*) as total,
            SUM(CASE WHEN status = "PENDENTE" THEN 1 ELSE 0 END) as pendentes,
            SUM(CASE WHEN status = "PAGO" THEN 1 ELSE 0 END) as pagas,
            SUM(CASE WHEN status = "CANCELADO" THEN 1 ELSE 0 END) as canceladas,
            SUM(CASE WHEN email_enviado = 1 THEN 1 ELSE 0 END) as emails_enviados,
            SUM(CASE WHEN linha_digitavel IS NOT NULL THEN 1 ELSE 0 END) as com_linha,
            SUM(CASE WHEN qr_code IS NOT NULL THEN 1 ELSE 0 END) as com_pix,
            SUM(valor) as valor_total
        ')
        ->first();
    
    echo "<table>";
    echo "<tr><th>Métrica</th><th>Valor</th></tr>";
    echo "<tr><td>Total de Cobranças</td><td><strong>" . $stats->total . "</strong></td></tr>";
    echo "<tr><td>Pendentes</td><td><span class='badge badge-warning'>" . $stats->pendentes . "</span></td></tr>";
    echo "<tr><td>Pagas</td><td><span class='badge badge-success'>" . $stats->pagas . "</span></td></tr>";
    echo "<tr><td>Canceladas</td><td><span class='badge badge-danger'>" . $stats->canceladas . "</span></td></tr>";
    echo "<tr><td>E-mails Enviados</td><td><strong>" . $stats->emails_enviados . "</strong></td></tr>";
    echo "<tr><td>Com Linha Digitável</td><td><strong>" . $stats->com_linha . "</strong></td></tr>";
    echo "<tr><td>Com PIX</td><td><strong>" . $stats->com_pix . "</strong></td></tr>";
    echo "<tr><td>Valor Total</td><td><strong>R$ " . number_format($stats->valor_total, 2, ',', '.') . "</strong></td></tr>";
    echo "</table>";
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Erro ao obter estatísticas: " . $e->getMessage() . "</div>";
}

// ============================================================================
// 4. ÚLTIMAS COBRANÇAS
// ============================================================================

echo "<h2>📝 4. Últimas 10 Cobranças</h2>";

try {
    $cobrancas = Capsule::table('mod_inter_cobrancas')
        ->join('tblinvoices', 'mod_inter_cobrancas.invoiceid', '=', 'tblinvoices.id')
        ->join('tblclients', 'tblinvoices.userid', '=', 'tblclients.id')
        ->select(
            'mod_inter_cobrancas.*',
            'tblinvoices.invoicenum',
            'tblclients.firstname',
            'tblclients.lastname',
            'tblclients.email'
        )
        ->orderBy('mod_inter_cobrancas.created_at', 'desc')
        ->limit(10)
        ->get();
    
    if ($cobrancas->count() > 0) {
        echo "<table>";
        echo "<tr>
                <th>Fatura</th>
                <th>Cliente</th>
                <th>Valor</th>
                <th>Vencimento</th>
                <th>Status</th>
                <th>Linha</th>
                <th>PIX</th>
                <th>E-mail</th>
              </tr>";
        
        foreach ($cobrancas as $cob) {
            $statusBadge = match($cob->status) {
                'PENDENTE' => 'warning',
                'PAGO' => 'success',
                'CANCELADO' => 'danger',
                default => 'info'
            };
            
            echo "<tr>";
            echo "<td>#{$cob->invoicenum}</td>";
            echo "<td>{$cob->firstname} {$cob->lastname}</td>";
            echo "<td>R$ " . number_format($cob->valor, 2, ',', '.') . "</td>";
            echo "<td>" . date('d/m/Y', strtotime($cob->data_vencimento)) . "</td>";
            echo "<td><span class='badge badge-{$statusBadge}'>{$cob->status}</span></td>";
            echo "<td>" . (!empty($cob->linha_digitavel) ? '✅' : '❌') . "</td>";
            echo "<td>" . (!empty($cob->qr_code) ? '✅' : '❌') . "</td>";
            echo "<td>" . ($cob->email_enviado ? '✅' : '❌') . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    } else {
        echo "<div class='info'>ℹ️ Nenhuma cobrança encontrada ainda.</div>";
    }
    
} catch (Exception $e) {
    echo "<div class='error'>❌ Erro ao listar cobranças: " . $e->getMessage() . "</div>";
}

// ============================================================================
// 5. VERIFICAR HOOK
// ============================================================================

echo "<h2>🔌 5. Verificação do Hook</h2>";

$hookFile = __DIR__ . '/includes/hooks/inter_email_boleto.php';
if (file_exists($hookFile)) {
    echo "<div class='success'>✅ Hook <strong>inter_email_boleto.php</strong> existe<br>";
    echo "Tamanho: " . number_format(filesize($hookFile)) . " bytes<br>";
    echo "Última modificação: " . date('d/m/Y H:i:s', filemtime($hookFile)) . "</div>";
} else {
    echo "<div class='error'>❌ Hook <strong>inter_email_boleto.php</strong> NÃO ENCONTRADO!</div>";
    $erros[] = "Hook não encontrado";
}

// ============================================================================
// 6. RESUMO FINAL
// ============================================================================

echo "<hr>";
echo "<h2>📋 Resumo Final</h2>";

if (empty($erros)) {
    echo "<div class='success'>";
    echo "<h3>✅ TUDO OK!</h3>";
    echo "<p>O sistema está configurado corretamente.</p>";
    echo "<ul>";
    foreach ($sucessos as $sucesso) {
        echo "<li>$sucesso</li>";
    }
    echo "</ul>";
    echo "</div>";
} else {
    echo "<div class='error'>";
    echo "<h3>❌ Problemas Encontrados:</h3>";
    echo "<ul>";
    foreach ($erros as $erro) {
        echo "<li>$erro</li>";
    }
    echo "</ul>";
    echo "<p><strong>Solução:</strong> Execute o arquivo <code>sql_banco_inter.sql</code> no phpMyAdmin ou MySQL.</p>";
    echo "</div>";
}

if (!empty($avisos)) {
    echo "<div class='warning'>";
    echo "<h3>⚠️ Avisos:</h3>";
    echo "<ul>";
    foreach ($avisos as $aviso) {
        echo "<li>$aviso</li>";
    }
    echo "</ul>";
    echo "</div>";
}

echo "<hr>";
echo "<p style='text-align: center; color: #999; font-size: 12px;'>";
echo "Sistema Banco Inter v2.0 | BoaHost<br>";
echo "<strong>⚠️ Delete este arquivo após a verificação!</strong>";
echo "</p>";

echo "</body></html>";

