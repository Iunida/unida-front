# API do site da Igreja Unida

API em PHP 8.2 + MySQL que roda na mesma hospedagem do site (Hostnet). Ela cuida de três coisas:

- **Cadastro pelo QR Code** (`/bemvindo`): cadastro, visita de quem volta, descadastro e exclusão dos dados.
- **Área da equipe** (`/admin`): login, cadastros, admins e programação.
- **Programação do site**: a página de programação e o carrossel da home leem daqui.

## Organização

```
api/
  public/          → vai para www/iunida/api (só o index.php e o .htaccess)
  app/             → vai para /home/iunida/unida-api (FORA do www)
    bootstrap.php
    config.example.php   modelo do config.php
    database/            scripts do banco (rodar em ordem)
    src/
      Controllers/   recebem a requisição e devolvem a resposta
      Services/      regras (o que pode e o que não pode)
      Repositories/  SQL (sempre parametrizado)
      Domain/        telefone, textos, horário dos eventos, vCard
      Security/      sessão, XSRF, limite de tentativas, Turnstile
      Http/ Infra/   roteador, request/response, banco
  tests/api.php    testes de ponta a ponta
  docker-compose.yml
```

Só o `index.php` fica na pasta pública. O código e o `config.php` (com as senhas) ficam fora do `www`, então não tem como baixá-los pelo navegador.

## Rodar no computador

Precisa do Docker Desktop aberto.

```bash
npm run build                                          # gera o site em dist/
docker compose -f api/docker-compose.yml up -d --build # sobe API + MySQL
```

- Site + API iguais à Hostnet: http://localhost:8095
- Para mexer no front com recarga automática: `npm start` e abrir http://localhost:4200 (o `/api` é repassado para o Docker).
- Primeiro acesso local: http://localhost:4200/admin/primeiro-acesso com a chave `chave-dev-123`.

Testes (apagam os cadastros do banco **local**):

```bash
MSYS_NO_PATHCONV=1 docker compose -f api/docker-compose.yml exec -T api php /var/unida-tests/api.php
```

(O `MSYS_NO_PATHCONV=1` é só no Git Bash do Windows.)

## Publicar na Hostnet (primeira vez)

1. **Banco**: Painel > Banco de dados > Novo banco. Anote servidor, nome, usuário e senha.
   Depois abra o phpMyAdmin desse banco, aba **SQL**, e rode `app/database/001_estrutura.sql` e em seguida `002_programacao_dezembro_2026.sql`.
2. **Código da API**: pelo FTP (ou Gerenciador de arquivos), crie a pasta `/home/iunida/unida-api` e envie para ela o conteúdo de `api/app`, **menos** o `config.dev.php`.
   Plano B, se o FTP não deixar criar pastas fora do `www` (ou se o passo 6 responder "API não configurada no servidor."): envie para `www/iunida/api/app`. O `.htaccess` que vai junto bloqueia essa pasta para o navegador, e o `index.php` procura a API nos dois lugares. Quando não acha, o log de erros mostra onde procurou.
3. **config.php**: dentro de `/home/iunida/unida-api`, copie `config.example.php` para `config.php` e preencha:
   - `banco`: os dados do passo 1.
   - `segredo`: um texto aleatório longo. No PowerShell:
     `$b = New-Object byte[] 48; [Security.Cryptography.RandomNumberGenerator]::Create().GetBytes($b); [Convert]::ToBase64String($b)`
   - `chave_instalacao`: uma senha provisória (gere do mesmo jeito).
   - `cookie_segura`: `true`.
   - `turnstile`: recomendado antes de imprimir os QR Codes (ver abaixo). Pode ficar vazio no começo.
4. **API pública**: envie `api/public/index.php` e `api/public/.htaccess` para `www/iunida/api`.
5. **Site**: `npm run build` e envie o conteúdo de `dist/unida-front/browser` para `www/iunida`, como já é feito hoje. O `.htaccess` novo vai junto e é ele que separa o `/api` das telas do Angular.
6. **Conferir**: abra https://www.iunida.com.br/api/saude. Tem que aparecer `{"ok":true}`.
   Se der erro, o motivo fica no log de erros do site (Servidor Cloud > Configurações dos sites > Log de erro).
7. **Primeiro admin**: abra https://www.iunida.com.br/admin/primeiro-acesso e use a `chave_instalacao`.
   Depois disso a tela para de funcionar sozinha; mesmo assim, apague a chave do `config.php` (deixe `''`).
8. **Teste pelo celular**: abra https://www.iunida.com.br/bemvindo, faça um cadastro e confira em `/admin/cadastros`.

### Turnstile (anti-robô da Cloudflare, gratuito)

1. Crie uma conta em https://dash.cloudflare.com (não precisa mudar o DNS do site).
2. Turnstile > Add widget > domínio `www.iunida.com.br`, modo **Managed**.
3. Copie a *Site Key* e a *Secret Key* para `turnstile` no `config.php`.

Com isso o formulário passa a pedir a verificação (na maioria das vezes ela é automática, sem clicar em nada).
**Antes de ligar o envio pelo WhatsApp (Fase 2) o Turnstile precisa estar ativo**: cada cadastro vai gerar uma mensagem paga.

## Atualizações seguintes

- Mudou só o site: `npm run build` e enviar `dist/unida-front/browser` de novo.
- Mudou a API: enviar de novo a pasta `api/app/src` (o `config.php` do servidor não é tocado).
- Script novo em `app/database`: rodar no phpMyAdmin, na ordem do número.

## Segurança, resumido

- Senhas com hash (bcrypt). Login travado depois de 5 erros seguidos no mesmo número por 15 minutos.
- Sessão em cookie HttpOnly + proteção XSRF em toda ação da área logada. Quem perde o acesso de admin sai na hora.
- Toda consulta ao banco é parametrizada. Erros não aparecem para o visitante (vão para o log).
- O formulário público não revela se um número já está cadastrado (as respostas são iguais).
- Apagar os dados pelo site só funciona no celular onde a pessoa se cadastrou (token guardado no aparelho).
- Registro de auditoria: login, admins, exportação de contatos, alterações e exclusões.
- Limite por IP alto de propósito (300/hora no cadastro): no Wi-Fi da igreja todo mundo sai pelo mesmo IP.
