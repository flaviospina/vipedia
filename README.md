# VIPEDia

Página da proposta com assistente de dúvidas por IA, painel administrativo e
banco de dados. PHP 8.1+ e MySQL, feito para rodar em hospedagem compartilhada
(HostGator).

Substitui a página HTML anterior, que devolvia sempre a mesma resposta porque
o texto era fixo no próprio arquivo.

**Sem Composer, sem `vendor/`, sem linha de comando.** A comunicação com a API
da Anthropic é feita direto por cURL (com queda para streams em servidores sem
a extensão). Instalar é copiar arquivos por FTP e importar um `.sql`.

---

## O que mudou em relação à página anterior

| Antes | Agora |
|---|---|
| Resposta fixa no HTML | Resposta gerada por consulta à documentação a cada pergunta |
| Sem registro | Toda pergunta, resposta, fonte, custo e tempo gravados |
| Conteúdo só no código | Base de conhecimento editável pelo painel, sem tocar em código |
| Sem contato | Formulário de captação com segmentação por perfil |
| Sem proteção | CSRF, limite por visitante, armadilha para robôs, cabeçalhos de segurança |
| Sem visibilidade | Painel com indicadores e lista das perguntas sem resposta |

---

## Como a resposta é gerada

```
pergunta
   ↓  normaliza e gera hash
   ↓  cache?  ── sim ──▶ devolve (custo zero)
   ↓  não
   ↓  busca na base de conhecimento (FULLTEXT → natural → LIKE)
   ↓  nenhum documento?  ── sim ──▶ "não tenho essa informação" + convite ao contato
   ↓  não
   ↓  monta o contexto e chama o Claude (claude-opus-5)
   ↓  grava resposta, fontes, tokens e tempo
   ↓  guarda no cache
devolve
```

O passo de **busca** é o que faz respostas diferentes para perguntas
diferentes. A instrução ao modelo é explícita: responder apenas com o que está
nos documentos entregues e dizer claramente quando a informação não existe.

---

## Estrutura

```
app/                    fora da pasta pública
  bootstrap.php         inicialização e autoload próprio
  config.example.php    modelo de configuração (renomeie para config.php)
  Db.php                PDO + configurações chave/valor
  Security.php          CSRF, limites, hash de IP, saneamento
  Kb.php                recuperação de contexto (RAG)
  AiClient.php          chamada à API da Anthropic via cURL, sem dependências
  Repo.php              perguntas, cache, feedback, leads
  Auth.php              login do painel

public/                 raiz do site
  index.php             página da proposta
  api/ask.php           pergunta → resposta
  api/feedback.php      "esta resposta foi útil?"
  api/lead.php          captação de contato
  admin/                painel (login, base, perguntas, contatos, ajustes)
  assets/               CSS e JS

sql/schema.sql          criação das tabelas
ferramentas/
  gerar_hash.php        gera o hash de senha do painel
  verificar.php         diagnóstico da instalação
docs/                   playbook de gatilhos mentais + modelo para investidores
DEPLOY-HOSTGATOR.md     instalação passo a passo
```

---

## Instalação

Ver **[DEPLOY-HOSTGATOR.md](DEPLOY-HOSTGATOR.md)** — passo a passo completo.

Resumo:

1. PHP 8.1+ no MultiPHP Manager
2. Criar banco e importar `sql/schema.sql` pelo phpMyAdmin
3. Enviar arquivos por FTP; `app/` fora de `public_html`
4. Renomear `app/config.example.php` → `app/config.php` e preencher
5. Definir teto de gasto no console da Anthropic
6. Criar o usuário do painel com `ferramentas/gerar_hash.php`
7. Rodar `ferramentas/verificar.php` e apagá-lo em seguida
8. Alimentar a base de conhecimento pelo painel

**Requisitos do servidor:** PHP 8.1+, `pdo_mysql`, `mbstring`, `json` e
`openssl`. A extensão `curl` é usada quando existe; sem ela, o sistema recorre
a `allow_url_fopen`.

---

## Segurança

- Chave de API só no servidor; o navegador nunca a vê
- Token CSRF em toda requisição que grava algo
- Limite por visitante: 15 perguntas/hora e 60/dia (configurável)
- Campo-armadilha invisível contra robôs
- IP guardado apenas como hash com sal (LGPD)
- Senhas com `password_hash`; bloqueio após 6 erros em 15 minutos
- Consultas com prepared statements, sem exceção
- Todo texto vindo do modelo é escapado antes de virar HTML
- O prompt separa dados (`<contexto>`) de entrada do usuário (`<pergunta>`) e
  instrui a ignorar tentativas de injeção
- `.htaccess` com CSP, HTTPS forçado e bloqueio de `app/`

---

## Custo

Cada resposta nova consome tokens da API da Anthropic. O que segura o gasto:

- **Cache** — pergunta repetida não chama a API
- **`effort: low`** — suficiente para perguntas sobre documentação
- **Cache de prompt** — o prefixo estável é cobrado a ~10% após a primeira chamada
- **Limites por visitante**

Defina um teto em <https://platform.claude.com> → *Billing → Limits* antes de
divulgar a página.

---

## Manutenção semanal

Painel → **Visão geral** → seção **"Lacunas da base"**. São as perguntas que a
documentação não respondeu. Cada linha vira um documento novo. Em poucas
semanas o assistente cobre praticamente tudo que perguntam.

---

## Documentos de apoio

- **[docs/GATILHOS-MENTAIS.md](docs/GATILHOS-MENTAIS.md)** — como aplicar
  gatilhos em material externo, onde cada um já está aplicado na página, e o
  checklist antes de enviar
- **[docs/ONE-PAGER-INVESTIDORES.md](docs/ONE-PAGER-INVESTIDORES.md)** —
  modelo preenchível para captação, com os gatilhos posicionados

Regra que atravessa os dois: **gatilho amplifica uma verdade, não cria uma.**
Em material de captação, número inflado é risco jurídico, não licença poética.
