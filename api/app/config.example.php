<?php
// Copie este arquivo para config.php (na mesma pasta) e preencha os valores.
// O config.php fica fora da pasta pública e NUNCA deve ir para o GitHub.
return [
    // Dados do banco criado em Banco de dados > Banco de dados MySQL, no painel da Hostnet.
    'banco' => [
        'host' => 'localhost',
        'porta' => 3306,
        'nome' => '',
        'usuario' => '',
        'senha' => '',
    ],

    // Usado para montar o link de criação de senha dos admins.
    'url_site' => 'https://www.iunida.com.br',

    // true em produção (cookie só trafega por HTTPS). false só no Docker local.
    'cookie_segura' => true,

    // Texto aleatório com pelo menos 32 caracteres. Protege o controle de tentativas.
    'segredo' => '',

    // Senha de uso único para criar o primeiro admin em /admin/primeiro-acesso.
    // Depois que o primeiro admin existe, essa tela para de funcionar.
    'chave_instalacao' => '',

    // Cloudflare Turnstile (anti-robô, gratuito). Deixe vazio para desligar.
    'turnstile' => [
        'site_key' => '',
        'secret_key' => '',
    ],

    // Link do Canal do WhatsApp da igreja, quando existir. Aparece no fim do cadastro.
    'canal_whatsapp' => '',

    // Preço de uma mensagem de marketing no Brasil (R$), só para mostrar estimativas.
    'preco_mensagem_marketing' => 0.3217,
];
