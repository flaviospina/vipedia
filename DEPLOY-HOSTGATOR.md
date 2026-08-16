# Instalação na HostGator — passo a passo

Tempo estimado: 40 a 60 minutos na primeira vez.

---

## Antes de começar, tenha em mãos

- Acesso ao **cPanel** da HostGator
- Um cliente de FTP (FileZilla) **ou** o Gerenciador de Arquivos do cPanel
- Uma chave de API da Anthropic — <https://platform.claude.com> → *API Keys*
- O conteúdo da proposta, para alimentar a base de conhecimento

---

## Passo 1 — PHP 8.1 ou superior

cPanel → **MultiPHP Manager** → selecione o domínio → escolha **PHP 8.1** ou
**8.2** → *Apply*.

Confira em **Select PHP Version** → *Extensions* se estão marcadas:
`pdo_mysql`, `mbstring`, `curl`, `json`, `openssl`.

---

## Passo 2 — Banco de dados

cPanel → **Bancos de Dados MySQL**:

1. **Criar novo banco:** `vipedia` → o cPanel salva como `SEUUSER_vipedia`
2. **Criar novo usuário:** `app` → salva como `SEUUSER_app`. Use uma senha
   gerada, e **anote-a**.
3. **Adicionar usuário ao banco** → marque **TODOS OS PRIVILÉGIOS**

Depois: cPanel → **phpMyAdmin** → selecione o banco → aba **SQL** → cole todo
o conteúdo de `sql/schema.sql` → **Executar**.

Devem aparecer 8 tabelas.

---

## Passo 3 — Dependências (a pasta `vendor/`)

O projeto usa o SDK oficial da Anthropic para PHP. Escolha **um** dos caminhos.

### Caminho A — cPanel tem Terminal (mais simples)

```bash
cd ~/vipedia_app
composer install --no-dev --optimize-autoloader
```

### Caminho B — Sem terminal: monte a pasta no seu computador

No seu computador, com PHP e [Composer](https://getcomposer.org) instalados:

```bash
cd pasta-do-projeto
composer install --no-dev --optimize-autoloader
```

Isso cria a pasta `vendor/`. Envie-a por FTP junto com o resto (é a parte mais
demorada do upload — são muitos arquivos pequenos; no FileZilla, aumente as
conexões simultâneas para 4 em *Editar → Configurações → Transferências*).

> Sem a pasta `vendor/`, o assistente não funciona. O restante do site sobe
> normalmente, mas toda pergunta retorna erro.

---

## Passo 4 — Enviar os arquivos

A estrutura recomendada mantém o código sensível **fora** da pasta pública:

```
/home/SEUUSER/
├── public_html/              <- conteúdo de public/
│   ├── index.php
│   ├── .htaccess
│   ├── api/
│   ├── admin/
│   └── assets/
│
└── vipedia_app/              <- fora do public_html
    ├── app/
    ├── vendor/
    ├── ferramentas/
    ├── logs/                 <- crie vazia, permissão 755
    └── sql/
```

Depois de enviar, **ajuste um caminho**. Os arquivos em `public_html`
procuram o `bootstrap.php` dois níveis acima; com esta estrutura ele está em
outro lugar. Edite as linhas abaixo:

| Arquivo | Trocar por |
|---|---|
| `public_html/index.php` | `require '/home/SEUUSER/vipedia_app/app/bootstrap.php';` |
| `public_html/api/*.php` | `require '/home/SEUUSER/vipedia_app/app/bootstrap.php';` |
| `public_html/admin/*.php` | `require '/home/SEUUSER/vipedia_app/app/bootstrap.php';` |

> **Alternativa mais simples**, se preferir não editar nada: envie o projeto
> inteiro para dentro de `public_html/` (ficando `public_html/app/`,
> `public_html/public/`, `public_html/vendor/`) e aponte o domínio para a
> subpasta `public` em cPanel → *Domains* → *Document Root*. Os arquivos
> `.htaccess` já incluídos bloqueiam o acesso direto a `app/` de qualquer forma.

---

## Passo 5 — Configuração

1. Copie `app/config.example.php` para `app/config.php`
2. Preencha:

```php
'db' => [
    'name' => 'SEUUSER_vipedia',
    'user' => 'SEUUSER_app',
    'pass' => 'a senha que você anotou no Passo 2',
],
'ia' => [
    'api_key' => 'sk-ant-...',
],
'seguranca' => [
    'salt' => 'cole aqui uma string aleatória longa',
],
'site' => [
    'url'   => 'https://seudominio.com.br',
    'email' => 'contato@seudominio.com.br',
],
```

Para gerar o `salt`, use qualquer gerador de senha com 64 caracteres. Ele não
precisa ser memorizado — mas **não troque depois**, senão os limites por
visitante são reiniciados.

3. Permissão do arquivo: **600** (Gerenciador de Arquivos → clique direito →
   *Alterar permissões*).

---

## Passo 6 — Usuário do painel

Gere o hash da senha:

```bash
php ferramentas/gerar_hash.php "sua senha forte aqui"
```

Sem terminal: envie `gerar_hash.php` temporariamente para `public_html`,
acesse `https://seudominio.com.br/gerar_hash.php?senha=sua%20senha`, copie o
resultado e **apague o arquivo do servidor**.

No phpMyAdmin:

```sql
INSERT INTO usuarios_admin (usuario, senha_hash, nome)
VALUES ('milreu', 'COLE_O_HASH_AQUI', 'Prof. Milreu');
```

---

## Passo 7 — Alimentar a base de conhecimento

Acesse `https://seudominio.com.br/admin/` → **Base de conhecimento**.

Apague os 4 documentos de exemplo e crie os seus. **Esta é a etapa que
determina a qualidade de tudo.** Três regras:

1. **Um assunto por documento.** Um texto sobre "custos e cronograma" responde
   mal às duas perguntas; separados, respondem bem.
2. **De 150 a 400 palavras cada.**
3. **Use as palavras do leitor.** Se ele pergunta "quanto custa", o documento
   precisa conter "custo", "valor", "investimento" — coloque os sinônimos no
   campo de palavras-chave.

Comece por estes seis: o que é o projeto · para quem serve · como funciona ·
prazos · investimento · o que a escola precisa ter.

---

## Passo 8 — Testar

1. Abra a página e faça **três perguntas diferentes**. As respostas precisam
   ser diferentes entre si. Se vierem iguais, sua base tem um documento só, ou
   documentos genéricos demais.
2. Pergunte algo que não está na base. Deve responder que não tem a
   informação — e não inventar.
3. Envie o formulário de contato e confira em **Contatos** no painel.
4. Volte em **Visão geral** e veja se os números subiram.

---

## Problemas comuns

| Sintoma | Causa provável |
|---|---|
| "Configuração ausente" | Falta o `app/config.php` |
| Página em branco | Veja `logs/php-error.log`; quase sempre é caminho errado no `require` |
| "Tive um problema para gerar a resposta" | Chave de API errada, sem crédito, ou `vendor/` ausente |
| Todas as respostas dizem que não há informação | Base de conhecimento vazia ou com todos os documentos inativos |
| Respostas parecidas demais | Documentos longos e genéricos — quebre em trechos por assunto |
| Erro de conexão com o banco | Nome do banco/usuário sem o prefixo `SEUUSER_` |
| Login do painel não entra | Hash gerado com aspas erradas; refaça o Passo 6 |
| Bloqueado no login | 6 erros em 15 minutos; espere ou limpe `login_tentativas` |

---

## Custo mensal estimado

O gasto com a API é proporcional às perguntas. Com o cache ligado e o
`effort: low` configurado, respostas repetidas não custam nada.

Estimativa: para **300 perguntas/mês** com respostas de tamanho médio, o
custo tende a ficar na casa de poucos dólares. Acompanhe o valor real em
<https://platform.claude.com> → *Usage*, e defina um limite de gasto em
*Billing → Limits* antes de divulgar a página.

Os limites por visitante (15 perguntas/hora, 60/dia) já protegem contra abuso.
Ajuste-os em `app/config.php`.

---

## Manutenção

| Quando | O quê |
|---|---|
| Semanal | Painel → **Visão geral** → seção "Lacunas da base". Cada linha é um documento faltando. |
| Semanal | Painel → **Contatos** → responder os leads. |
| Mensal | Conferir o gasto de API no console da Anthropic. |
| Mensal | Backup: phpMyAdmin → *Exportar* → banco inteiro. |
| Sempre que alterar a proposta | Atualizar os documentos da base. O cache se invalida sozinho. |
