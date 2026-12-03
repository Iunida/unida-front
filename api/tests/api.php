<?php
declare(strict_types=1);

// Testes de ponta a ponta da API, contra o ambiente Docker local. Apaga os cadastros do banco de dev!
// Rodar: docker compose -f api/docker-compose.yml exec -T api php /var/unida-tests/api.php

final class Cliente
{
    private string $jar;

    public function __construct(private readonly string $ip)
    {
        $this->jar = (string) tempnam(sys_get_temp_dir(), 'jar');
    }

    /**
     * @param array<string, mixed>|null $corpo
     * @return array{status: int, json: mixed, corpo: string}
     */
    public function chamar(string $metodo, string $caminho, ?array $corpo = null, bool $comXsrf = true, array $cabecalhos = []): array
    {
        $cabecalhos[] = 'X-Real-IP: ' . $this->ip;
        $cabecalhos[] = 'Content-Type: application/json';
        $xsrf = $this->cookie('XSRF-TOKEN');
        if ($comXsrf && $xsrf !== null) {
            $cabecalhos[] = 'X-XSRF-TOKEN: ' . $xsrf;
        }

        $curl = curl_init('http://localhost/api' . $caminho);
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_HTTPHEADER => $cabecalhos,
        ]);
        if ($corpo !== null) {
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($corpo));
        }
        $resposta = (string) curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        return ['status' => $status, 'json' => json_decode($resposta, true), 'corpo' => $resposta];
    }

    private function cookie(string $nome): ?string
    {
        foreach (file($this->jar) ?: [] as $linha) {
            $campos = explode("\t", trim($linha));
            if (count($campos) === 7 && $campos[5] === $nome && $campos[6] !== '') {
                return $campos[6];
            }
        }
        return null;
    }
}

$total = 0;
$falhas = 0;

function verificar(string $nome, bool $condicao, mixed $detalhe = null): void
{
    global $total, $falhas;
    $total++;
    if ($condicao) {
        echo "  ok      {$nome}\n";
        return;
    }
    $falhas++;
    echo "  FALHOU  {$nome}\n";
    if ($detalhe !== null) {
        echo '          ' . json_encode($detalhe, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    }
}

/** @param list<array<string, mixed>> $pessoas */
function porTelefone(array $pessoas, string $telefone): ?array
{
    foreach ($pessoas as $pessoa) {
        if ($pessoa['telefone'] === $telefone) {
            return $pessoa;
        }
    }
    return null;
}

// Banco limpo (só os cadastros; a programação de dezembro fica).
$config = require '/var/unida-api/config.dev.php';
$banco = $config['banco'];
$pdo = new PDO("mysql:host={$banco['host']};dbname={$banco['nome']};charset=utf8mb4", $banco['usuario'], $banco['senha']);
$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
foreach (['visitas', 'tokens_senha', 'limites', 'auditoria', 'pessoas'] as $tabela) {
    $pdo->exec("TRUNCATE TABLE {$tabela}");
}
$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
$pdo->exec("DELETE FROM eventos WHERE titulo_pt LIKE 'Teste%'");

$visitante = new Cliente('203.0.113.10');

echo "\nPúblico\n";
verificar('saúde responde', $visitante->chamar('GET', '/saude')['status'] === 200);

$r = $visitante->chamar('GET', '/programacao?mes=2026-12');
verificar('programação de dezembro tem 4 eventos', count($r['json']['itens'] ?? []) === 4, $r['json']);
verificar('texto do horário igual ao do site', ($r['json']['itens'][1]['horarioPt'] ?? '') === 'Domingo, dia 13, às 10h30', $r['json']['itens'][1] ?? null);
verificar('mês inválido é recusado', $visitante->chamar('GET', '/programacao?mes=2026-13')['status'] === 400);

$cadastroMaria = [
    'nome' => '  Maria   Souza ', 'telefone' => '(11) 98888-7777', 'primeiraVez' => 'primeira_vez',
    'aniversarioDia' => 13, 'aniversarioMes' => 12, 'comoConheceu' => 'amigo', 'comoConheceuTexto' => 'Minha vizinha',
    'querDevocional' => true, 'querProgramacao' => true, 'aceite' => true, 'site' => '',
];
$r = $visitante->chamar('POST', '/cadastro', $cadastroMaria);
$tokenMaria = $r['json']['token'] ?? '';
verificar('cadastro novo devolve token', $r['status'] === 200 && strlen($tokenMaria) >= 40, $r);

$r = $visitante->chamar('POST', '/cadastro', ['nome' => 'Outro Nome'] + $cadastroMaria);
$tokenFalso = $r['json']['token'] ?? '';
verificar('mesmo telefone responde igual, com outro token', $r['status'] === 200 && strlen($tokenFalso) >= 40 && $tokenFalso !== $tokenMaria, $r);

verificar('telefone inválido é recusado', $visitante->chamar('POST', '/cadastro', ['telefone' => '1234'] + $cadastroMaria)['status'] === 400);
verificar('fixo (sem o 9) é recusado', $visitante->chamar('POST', '/cadastro', ['telefone' => '(11) 3333-4444'] + $cadastroMaria)['status'] === 400);
verificar('sem aceite é recusado', $visitante->chamar('POST', '/cadastro', ['aceite' => false] + $cadastroMaria)['status'] === 400);
verificar('31/02 é recusado', $visitante->chamar('POST', '/cadastro', ['aniversarioDia' => 31, 'aniversarioMes' => 2] + $cadastroMaria)['status'] === 400);
verificar('texto de como conheceu acima de 150 letras é recusado', $visitante->chamar('POST', '/cadastro', ['comoConheceuTexto' => str_repeat('a', 151)] + $cadastroMaria)['status'] === 400);

$r = $visitante->chamar('POST', '/cadastro', ['site' => 'http://spam', 'telefone' => '(11) 96666-5555'] + $cadastroMaria);
verificar('robô (campo escondido) recebe 200 mas não cadastra', $r['status'] === 200);

$r = $visitante->chamar('POST', '/cadastro', [
    'nome' => 'João', 'telefone' => '11977776666', 'primeiraVez' => 'membro', 'aniversarioDia' => null, 'aniversarioMes' => null,
    'comoConheceu' => null, 'comoConheceuTexto' => null, 'querDevocional' => false, 'querProgramacao' => true, 'aceite' => true,
]);
$tokenJoao = $r['json']['token'] ?? '';
verificar('membro se cadastra', $r['status'] === 200);

verificar('visita de quem volta', $visitante->chamar('POST', '/visita', ['telefone' => '(11) 98888-7777'])['status'] === 200);
verificar('visita de número desconhecido responde igual', $visitante->chamar('POST', '/visita', ['telefone' => '(11) 91111-2222'])['status'] === 200);
verificar('descadastro de número desconhecido responde igual', $visitante->chamar('POST', '/descadastrar', ['telefone' => '(11) 91111-2222'])['status'] === 200);
verificar('descadastro com telefone inválido é recusado', $visitante->chamar('POST', '/descadastrar', ['telefone' => 'abc'])['status'] === 400);

echo "\nPrimeiro acesso e login\n";
$admin = new Cliente('203.0.113.20');
verificar('área logada sem login dá 401', $admin->chamar('GET', '/admin/eu')['status'] === 401);
verificar('primeiro acesso disponível', ($admin->chamar('GET', '/admin/primeiro-acesso')['json']['disponivel'] ?? null) === true);

$primeiroAcesso = ['chave' => 'errada', 'nome' => 'Vini Admin', 'telefone' => '(11) 95555-4444', 'senha' => 'senha-forte-123'];
verificar('chave de instalação errada dá 403', $admin->chamar('POST', '/admin/primeiro-acesso', $primeiroAcesso)['status'] === 403);
verificar('primeiro admin criado', $admin->chamar('POST', '/admin/primeiro-acesso', ['chave' => 'chave-dev-123'] + $primeiroAcesso)['status'] === 200);
verificar('primeiro acesso não roda duas vezes', $admin->chamar('POST', '/admin/primeiro-acesso', ['chave' => 'chave-dev-123'] + $primeiroAcesso)['status'] === 409);

verificar('senha errada dá 401', $admin->chamar('POST', '/admin/entrar', ['telefone' => '(11) 95555-4444', 'senha' => 'errada-123'])['status'] === 401);
verificar('visitante sem senha não entra', $admin->chamar('POST', '/admin/entrar', ['telefone' => '(11) 98888-7777', 'senha' => 'qualquer-1'])['status'] === 401);
$r = $admin->chamar('POST', '/admin/entrar', ['telefone' => '11955554444', 'senha' => 'senha-forte-123']);
verificar('login certo', $r['status'] === 200 && ($r['json']['nome'] ?? '') === 'Vini Admin', $r);
verificar('/admin/eu com sessão', ($admin->chamar('GET', '/admin/eu')['json']['nome'] ?? '') === 'Vini Admin');

echo "\nCadastros\n";
$pessoas = $admin->chamar('GET', '/admin/pessoas')['json'];
$maria = porTelefone($pessoas, '(11) 98888-7777');
$joao = porTelefone($pessoas, '(11) 97777-6666');
$vini = porTelefone($pessoas, '(11) 95555-4444');
verificar('lista tem 3 pessoas (o robô não entrou)', count($pessoas) === 3, $pessoas);
verificar('nome limpo e não sobrescrito pelo 2º envio', ($maria['nome'] ?? '') === 'Maria Souza', $maria);
verificar('visitante com 1 visita (mesmo dia não conta em dobro)', ($maria['visitas'] ?? null) === 1, $maria);
verificar('aniversário guardado', ($maria['aniversario'] ?? '') === '13/12', $maria);
verificar('membro sem visita registrada', ($joao['visitas'] ?? null) === 0 && ($joao['tipo'] ?? '') === 'membro', $joao);

verificar('ação sem XSRF dá 403', $admin->chamar('PATCH', "/admin/pessoas/{$maria['id']}", ['tipo' => 'membro'], false)['status'] === 403);
verificar('muda tipo para membro', $admin->chamar('PATCH', "/admin/pessoas/{$maria['id']}", ['tipo' => 'membro'])['status'] === 200);
verificar('tipo inválido é recusado', $admin->chamar('PATCH', "/admin/pessoas/{$maria['id']}", ['tipo' => 'pastor'])['status'] === 400);
$admin->chamar('PATCH', "/admin/pessoas/{$maria['id']}", ['tipo' => 'visitante']);
verificar('acolhimento registra visita', $admin->chamar('POST', "/admin/pessoas/{$maria['id']}/visitas")['status'] === 200);
verificar('id inexistente dá 404', $admin->chamar('POST', '/admin/pessoas/999999/visitas')['status'] === 404);

echo "\nAdmins\n";
$r = $admin->chamar('PUT', "/admin/pessoas/{$joao['id']}/admin", ['admin' => true]);
$link = (string) ($r['json']['link'] ?? '');
verificar('tornar admin devolve link com token depois do #', str_contains($link, '/admin/criar-senha#'), $r);
$tokenSenha = substr($link, (int) strpos($link, '#') + 1);

$outro = new Cliente('203.0.113.30');
verificar('senha curta é recusada', $outro->chamar('POST', '/admin/criar-senha', ['token' => $tokenSenha, 'senha' => '123'])['status'] === 400);
verificar('admin novo cria a senha', $outro->chamar('POST', '/admin/criar-senha', ['token' => $tokenSenha, 'senha' => 'outra-senha-456'])['status'] === 200);
verificar('link não funciona duas vezes', $outro->chamar('POST', '/admin/criar-senha', ['token' => $tokenSenha, 'senha' => 'outra-senha-789'])['status'] === 400);
verificar('admin novo entra', $outro->chamar('POST', '/admin/entrar', ['telefone' => '(11) 97777-6666', 'senha' => 'outra-senha-456'])['status'] === 200);

verificar('tira o admin do João', $admin->chamar('PUT', "/admin/pessoas/{$joao['id']}/admin", ['admin' => false])['status'] === 200);
verificar('sessão do João cai na hora', $outro->chamar('GET', '/admin/pessoas')['status'] === 401);
verificar('não tira o último admin', $admin->chamar('PUT', "/admin/pessoas/{$vini['id']}/admin", ['admin' => false])['status'] === 409);
verificar('não remove o próprio cadastro', $admin->chamar('DELETE', "/admin/pessoas/{$vini['id']}")['status'] === 409);

$r = $admin->chamar('POST', '/admin/pessoas/contatos', ['ids' => [$maria['id'], $joao['id']]]);
verificar('exporta .vcf', $r['status'] === 200 && substr_count($r['corpo'], 'BEGIN:VCARD') === 2 && str_contains($r['corpo'], 'TEL;TYPE=CELL:+5511988887777'), $r['corpo']);

echo "\nProgramação\n";
$r = $admin->chamar('GET', '/admin/eventos');
verificar('lista de eventos com estimativa de destinatários', count($r['json']['eventos'] ?? []) >= 4 && ($r['json']['destinatarios'] ?? null) === 2, $r['json']['destinatarios'] ?? null);

$evento = ['data' => '2026-12-31', 'diaInteiro' => true, 'hora' => null, 'tituloPt' => 'Teste Culto da Virada', 'tituloEn' => '', 'icone' => 'bi-star-fill', 'link' => '', 'lembrarVespera' => true];
verificar('ícone fora da lista é recusado', $admin->chamar('POST', '/admin/eventos', ['icone' => 'bi-x" onclick="alert(1)'] + $evento)['status'] === 400);
verificar('link externo é recusado', $admin->chamar('POST', '/admin/eventos', ['link' => 'https://exemplo.com'] + $evento)['status'] === 400);
verificar('sem horário e sem dia inteiro é recusado', $admin->chamar('POST', '/admin/eventos', ['diaInteiro' => false] + $evento)['status'] === 400);

$r = $admin->chamar('POST', '/admin/eventos', $evento);
$idEvento = (int) ($r['json']['id'] ?? 0);
verificar('cria evento de dia inteiro', $r['status'] === 201 && ($r['json']['horarioPt'] ?? '') === 'Quinta-feira, dia 31', $r['json']);

$r = $admin->chamar('PUT', "/admin/eventos/{$idEvento}", ['diaInteiro' => false, 'hora' => '22:00'] + $evento);
verificar('edita para 22h', ($r['json']['horarioPt'] ?? '') === 'Quinta-feira, dia 31, às 22h', $r['json']);

$r = $visitante->chamar('GET', '/programacao?mes=2026-12');
$ultimo = end($r['json']['itens']);
verificar('site já mostra o evento novo', count($r['json']['itens']) === 5 && $ultimo['horarioEn'] === 'Thursday, the 31st, at 10 PM', $ultimo);
verificar('sem título em inglês, o site usa o português', $ultimo['tituloEn'] === 'Teste Culto da Virada', $ultimo);
verificar('remove evento', $admin->chamar('DELETE', "/admin/eventos/{$idEvento}")['status'] === 200);

echo "\nDescadastro e exclusão\n";
$visitante->chamar('POST', '/descadastrar', ['telefone' => '(11) 98888-7777']);
$maria = porTelefone($admin->chamar('GET', '/admin/pessoas')['json'], '(11) 98888-7777');
verificar('descadastro marca a pessoa', ($maria['descadastrado'] ?? null) === true, $maria);
$r = $admin->chamar('POST', '/admin/pessoas/contatos', ['ids' => [$maria['id'], $joao['id']]]);
verificar('descadastrado fica fora do .vcf', substr_count($r['corpo'], 'BEGIN:VCARD') === 1);

$visitante->chamar('POST', '/eu/apagar', null, true, ['X-Dispositivo: ' . $tokenFalso]);
verificar('token falso não apaga ninguém', porTelefone($admin->chamar('GET', '/admin/pessoas')['json'], '(11) 98888-7777') !== null);
$visitante->chamar('POST', '/eu/apagar', null, true, ['X-Dispositivo: ' . $tokenMaria]);
verificar('token do próprio celular apaga os dados', porTelefone($admin->chamar('GET', '/admin/pessoas')['json'], '(11) 98888-7777') === null);

verificar('admin remove cadastro', $admin->chamar('DELETE', "/admin/pessoas/{$joao['id']}")['status'] === 200);
verificar('sair', $admin->chamar('POST', '/admin/sair')['status'] === 200);
verificar('depois de sair dá 401', $admin->chamar('GET', '/admin/eu')['status'] === 401);

echo "\nLimites de tentativas\n";
// O Wi-Fi da igreja junta todo mundo num IP só: 40 pessoas se cadastrando de uma vez tem que passar.
$wifiDaIgreja = new Cliente('203.0.113.77');
$statusWifi = [];
for ($i = 0; $i < 40; $i++) {
    $statusWifi[] = $wifiDaIgreja->chamar('POST', '/cadastro', ['telefone' => sprintf('(11) 9%04d-%04d', 1000 + $i, $i)] + $cadastroMaria)['status'];
}
verificar('40 cadastros seguidos no mesmo Wi-Fi passam', array_unique($statusWifi) === [200], array_count_values($statusWifi));

$robo = new Cliente('203.0.113.99');
$statusCadastro = [];
for ($i = 0; $i < 301; $i++) {
    $statusCadastro[] = $robo->chamar('POST', '/cadastro', ['telefone' => 'x'] + $cadastroMaria)['status'];
}
verificar('robô no mesmo IP é barrado depois de 300 tentativas na hora', end($statusCadastro) === 429 && $statusCadastro[299] === 400, array_count_values($statusCadastro));

$statusLogin = [];
foreach (range(1, 6) as $i) {
    $statusLogin[] = (new Cliente("198.51.100.{$i}"))->chamar('POST', '/admin/entrar', ['telefone' => '(11) 95555-4444', 'senha' => "errada-{$i}"])['status'];
}
verificar('6º chute de senha no mesmo número é barrado, mesmo trocando de IP', end($statusLogin) === 429, $statusLogin);
$r = (new Cliente('198.51.100.50'))->chamar('POST', '/admin/entrar', ['telefone' => '(11) 95555-4444', 'senha' => 'senha-forte-123']);
verificar('nem a senha certa passa durante o bloqueio', $r['status'] === 429);

echo "\n{$total} verificações, {$falhas} falha(s)\n";
exit($falhas > 0 ? 1 : 0);
