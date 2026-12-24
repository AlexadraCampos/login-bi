<?php
declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Servidor de assets estaticos via PHP
|--------------------------------------------------------------------------
*/

$mapa = [
    'style.css' => [
        'caminho' => __DIR__ . '/css/style.css',
        'tipo'    => 'text/css; charset=utf-8',
    ],
    'favicon.png' => [
        'caminho' => __DIR__ . '/img/favicon.png',
        'tipo'    => 'image/png',
    ],
];

$pedido = $_GET['f'] ?? '';

if (!isset($mapa[$pedido])) {
    http_response_code(404);
    exit;
}

$item = $mapa[$pedido];

if (!is_file($item['caminho'])) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $item['tipo']);
header('Cache-Control: public, max-age=3600');
header('Content-Length: ' . filesize($item['caminho']));
readfile($item['caminho']);
exit;
