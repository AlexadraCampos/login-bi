<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/power_bi.php';

exigir_login();
$usuario = usuario_atual();

$relatorio = strtolower(trim((string) ($_GET['relatorio'] ?? '')));

$reportIds = [
    'vgv' => POWER_BI_REPORT_VGV_ID,
    'leads' => POWER_BI_REPORT_LEADS_ID,
];

if (!isset($reportIds[$relatorio])) {
    resposta_json(['erro' => 'Relatório inválido.'], 400);
}

try {
    $config = criar_configuracao_embed($usuario['email'], $reportIds[$relatorio]);

    registrar_log(
        'EMBED_TOKEN_GERADO',
        $usuario['id'],
        $usuario['email'],
        $relatorio
    );

    resposta_json($config);
} catch (Throwable $e) {
    registrar_log(
        'EMBED_TOKEN_FALHA',
        $usuario['id'],
        $usuario['email'],
        $relatorio . ' - ' . $e->getMessage()
    );

    resposta_json(['erro' => 'Não foi possível carregar o relatório.'], 500);
}