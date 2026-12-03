<?php
declare(strict_types=1);

ini_set('display_errors', '0');

// Única parte da API que fica dentro da pasta pública (www/iunida/api).
// O resto do código e o config.php ficam fora do www, em /home/iunida/unida-api,
// e por isso nunca podem ser baixados pelo navegador.
// Plano B, se a hospedagem não deixar o PHP ler fora do www: a pasta "app" aqui dentro,
// bloqueada para o navegador pelo .htaccess dela.
$candidatas = [getenv('UNIDA_API_ROOT') ?: dirname(__DIR__, 3) . '/unida-api', __DIR__ . '/app'];

foreach ($candidatas as $raiz) {
    if (is_file($raiz . '/bootstrap.php')) {
        require $raiz . '/bootstrap.php';
        exit;
    }
}

error_log('API Unida: bootstrap.php não encontrado em ' . implode(' nem em ', $candidatas)
    . ' (open_basedir: ' . (ini_get('open_basedir') ?: 'sem restrição') . ')');
http_response_code(500);
header('Content-Type: application/json; charset=utf-8');
echo '{"erro":"API não configurada no servidor."}';
