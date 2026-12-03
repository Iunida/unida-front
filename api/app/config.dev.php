<?php
// Configuração do ambiente local (Docker). Não tem nenhum dado real.
return [
    'banco' => [
        'host' => 'db',
        'porta' => 3306,
        'nome' => 'unida',
        'usuario' => 'unida',
        'senha' => 'unida-dev',
    ],
    'url_site' => 'http://localhost:4200',
    'cookie_segura' => false,
    'segredo' => 'segredo-apenas-para-desenvolvimento-local-0123456789',
    'chave_instalacao' => 'chave-dev-123',
    'turnstile' => [
        'site_key' => '',
        'secret_key' => '',
    ],
    'canal_whatsapp' => '',
    'preco_mensagem_marketing' => 0.3217,
];
