# Instalação na HostGator — passo a passo

**Sem Composer, sem linha de comando.** Envie os arquivos por FTP, importe o
banco pelo phpMyAdmin, preencha um arquivo de configuração. Pronto.

Tempo estimado: 30 a 45 minutos na primeira vez.

---

## Antes de começar, tenha em mãos

- Acesso ao **cPanel** da HostGator
- FileZilla, ou o **Gerenciador de Arquivos** do próprio cPanel
- Uma chave de API da Anthropic — <https://platform.claude.com> → *API Keys*
- O conteúdo da proposta, para alimentar a base de conhecimento

---

## Passo 1 — PHP 8.1 ou superior

cPanel → **MultiPHP Manager** → selecione o domínio → escolha **PHP 8.1** ou
**8.2** → *Apply*.

Depois, em **Select PHP Version** → aba *Extensions*, confira se estão
marcadas: `pdo_mysql`, `mbstring`, `curl`, `json`, `openssl`.

> Se `curl` não estiver disponível, o sistema usa automaticamente uma
> alternativa por streams. O diagnóstico do Passo 7 avisa qual dos dois está
> ativo.

---

## Passo 2 — Banco de dados

cPanel → **Bancos de Dados MySQL**:

1. **Criar novo banco:** digite `vipedia` → o cPanel salva como `SEUUSER_vipedia`
2. **Criar novo usuário:** digite `app` → salva como `SEUUSER_app`.
   Use a senha gerada e **anote-a**.
3. **Adicionar usuário ao banco** → marque **TODOS OS PRIVILÉGIOS**

Depois: cPanel → **phpMyAdmin** → clique no banco na lateral esquerda → aba
**SQL** → cole todo o conteúdo de `sql/schema.sql` → **Executar**.

Devem aparecer **8 tabelas**.

---

## Passo 3 — Enviar os arquivos

Não há dependências para instalar. É só copiar as pastas.

A estrutura recomendada mantém o código sensível **fora** da pasta pública:

```
/home/SEUUSER/
├── public_html/              <- conteúdo da pasta public/
│   ├── index.php
│   ├── .htaccess
│   ├── api/
│   ├── admin/
│   └── assets/
│
└── vipedia_app/              <- fora do public_html
    ├── app/
    ├── ferramentas/
    ├── logs/                 <- crie vazia, permissão 755
    └── sql/
```

Com essa estrutura, **ajuste um caminho**. Os arquivos de `public_html`
procuram o `bootstrap.php` dois níveis acima; aqui ele está em outro lugar.
Abra cada arquivo abaixo e troque a linha do `require`:

| Arquivo | Trocar a linha do require por |
|---|---|
| `public_html/index.php` | `require '/home/SEUUSER/vipedia_app/app/bootstrap.php';` |
| `public_html/api/*.php` (3 arquivos) | idem |
| `public_html/admin/*.php` (7 arquivos) | idem |

### Alternativa sem editar nada

Se preferir não mexer em caminho nenhum: envie o projeto **inteiro** para
dentro de `public_html/` — ficando `public_html/app/`, `public_html/public/`,
`public_html/sql/` — e depois aponte o domínio para a subpasta:

cPanel → **Domains** → seu domínio → *Document Root* → `public_html/public`

Os arquivos `.htaccess` já incluídos bloqueiam o acesso direto a `app/` e
`logs/` de qualquer forma, nas duas estruturas.

---

## Passo 4 — Configuração

1. Renomeie `app/config.example.php` para `app/config.php`
2. Abra no editor do Gerenciador de Arquivos e preencha:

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

Para o `salt`, use qualquer gerador de senha com 64 caracteres. Não precisa
memorizar — mas **não troque depois**, senão os limites por visitante são
reiniciados.

3. Permissão do arquivo: **600** (clique direito → *Alterar permissões*).

---

## Passo 5 — Definir um teto de gasto na API

Faça isto **antes** de divulgar o endereço.

<https://platform.claude.com> → **Billing** → *Limits* → defina um limite
mensal com o qual você se sinta confortável. É a única proteção contra um
pico inesperado de uso.

---

## Passo 6 — Usuário do painel

A senha nunca é gravada em texto puro — é preciso gerar o hash.

Envie `ferramentas/gerar_hash.php` **temporariamente** para dentro de
`public_html`, acesse:

```
https://seudominio.com.br/gerar_hash.php?senha=sua%20senha%20forte
```

Copie o resultado (começa com `$2y$`) e **apague o arquivo do servidor**.

No phpMyAdmin → aba SQL:

```sql
INSERT INTO usuarios_admin (usuario, senha_hash, nome)
VALUES ('milreu', 'COLE_O_HASH_AQUI', 'Prof. Milreu');
```

> Se sua senha tiver espaços ou acentos, o navegador pode alterá-los na URL.
> Prefira uma senha longa só com letras, números e `-` `_` na hora de gerar.

---

## Passo 7 — Conferir a instalação

Envie `ferramentas/verificar.php` para dentro de `public_html` e acesse:

```
https://seudominio.com.br/verificar.php
```

Ele confere de uma vez: versão do PHP, extensões, permissões, conexão com o
banco, as 8 tabelas, o índice de busca, a chave da API e o salt. O que
estiver vermelho impede o funcionamento.

Há também um botão **"Testar a chamada real à API"**, que faz uma pergunta de
teste ao Claude e custa alguns centavos.

**Apague o arquivo do servidor** depois de usar.

---

## Passo 8 — Alimentar a base de conhecimento

Acesse `https://seudominio.com.br/admin/` → **Base de conhecimento**.

Apague os 4 documentos de exemplo e crie os seus. **Esta é a etapa que
determina a qualidade de tudo o mais.** Três regras:

1. **Um assunto por documento.** Um texto sobre "custos e cronograma" responde
   mal às duas perguntas; separados, respondem bem.
2. **De 150 a 400 palavras cada.** Textos longos diluem a busca e encarecem
   cada resposta.
3. **Use as palavras do leitor.** Se ele pergunta "quanto custa", o documento
   precisa conter "custo", "valor", "investimento" — coloque os sinônimos no
   campo de palavras-chave.

---

## Passo 9 — Testar de verdade

1. Faça **três perguntas diferentes**. As respostas precisam ser diferentes
   entre si. Se vierem iguais, sua base tem um documento só, ou documentos
   genéricos demais.
2. Pergunte algo que **não** está na base. Deve responder que não tem a
   informação — e não inventar.
3. Envie o formulário de contato e confira em **Contatos** no painel.
4. Volte em **Visão geral** e veja se os números subiram.

---

## Problemas comuns

| Sintoma | Causa provável |
|---|---|
| "Configuração ausente" | Falta renomear `config.example.php` para `config.php` |
| Página em branco | Veja `logs/php-error.log`; quase sempre é caminho errado no `require` do Passo 3 |
| "Tive um problema para gerar a resposta" | Chave de API errada ou sem crédito. Rode o `verificar.php` |
| Todas as respostas dizem que não há informação | Base vazia, ou todos os documentos inativos |
| Respostas parecidas demais | Documentos longos e genéricos — quebre por assunto |
| Respostas cortadas no meio | Aumente `max_tokens` no `config.php` |
| Erro de conexão com o banco | Nome do banco/usuário sem o prefixo `SEUUSER_` |
| Login do painel não entra | Hash gerado errado; refaça o Passo 6 |
| Bloqueado no login | 6 erros em 15 minutos; espere ou limpe a tabela `login_tentativas` |
| Demora e depois erro | `max_execution_time` do servidor baixo; reduza `effort` para `low` no config |

---

## Custo mensal estimado

O gasto é proporcional às perguntas **novas**. Repetidas saem do cache e não
custam nada. Com `effort: low` e o cache de prompt ativo, o custo por
resposta é da ordem de centavos de dólar.

Acompanhe o valor real em <https://platform.claude.com> → *Usage*.

Os limites por visitante (15 perguntas/hora, 60/dia) já protegem contra abuso
e podem ser ajustados em `app/config.php`.

---

## Manutenção

| Quando | O quê |
|---|---|
| Semanal | Painel → **Visão geral** → **"Lacunas da base"**. Cada linha é um documento faltando. |
| Semanal | Painel → **Contatos** → responder os leads. |
| Mensal | Conferir o gasto no console da Anthropic. |
| Mensal | Backup: phpMyAdmin → *Exportar* → banco inteiro. |
| Ao alterar a proposta | Atualizar os documentos da base. O cache se invalida sozinho. |
