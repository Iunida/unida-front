<?php
declare(strict_types=1);

use Unida\App;

// Erro de PHP nunca aparece para o visitante: vai só para o log do servidor.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set('America/Sao_Paulo');

spl_autoload_register(function (string $classe): void {
    $prefixo = 'Unida\\';
    if (!str_starts_with($classe, $prefixo)) {
        return;
    }
    $arquivo = __DIR__ . '/src/' . str_replace('\\', '/', substr($classe, strlen($prefixo))) . '.php';
    if (is_file($arquivo)) {
        require $arquivo;
    }
});

$config = require (getenv('UNIDA_CONFIG') ?: __DIR__ . '/config.php');

(new App($config))->executar();
