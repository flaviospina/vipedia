<?php
/**
 * VIPEDIA - Configuração
 *
 * COPIE ESTE ARQUIVO PARA "config.php" E PREENCHA OS VALORES.
 * O arquivo config.php NÃO deve ser versionado nem ficar dentro de public_html.
 */

declare(strict_types=1);

return [

    // -----------------------------------------------------------------
    // BANCO DE DADOS (HostGator)
    // No cPanel o nome do banco e do usuário vêm com o prefixo da conta,
    // por exemplo: "meuuser_vipedia" e "meuuser_app".
    // -----------------------------------------------------------------
    'db' => [
        'host'  => 'localhost',
        'name'  => 'PREFIXO_vipedia',
        'user'  => 'PREFIXO_app',
        'pass'  => 'SENHA_DO_BANCO',
        'charset' => 'utf8mb4',
    ],

    // -----------------------------------------------------------------
    // API DA ANTHROPIC (Claude)
    // Gere a chave em https://platform.claude.com  > API Keys
    // NUNCA coloque esta chave em JavaScript ou em arquivo dentro de public_html.
    // -----------------------------------------------------------------
    'ia' => [
        'api_key' => 'sk-ant-SUACHAVEAQUI',
        'modelo'  => 'claude-opus-5',

        // ATENÇÃO: este limite cobre o raciocínio interno do modelo MAIS o
        // texto da resposta. Abaixo de ~1500 a resposta pode sair cortada
        // no meio. Se vir respostas truncadas, aumente aqui (e confira
        // logs/php-error.log, onde o corte é registrado).
        'max_tokens' => 2000,

        // low | medium | high | xhigh | max
        // 'low' é suficiente, mais rápido e mais barato para perguntas
        // sobre documentação. Suba para 'medium' se as respostas ficarem
        // rasas em perguntas que exigem cruzar vários documentos.
        'effort' => 'low',

        // Segundos de espera pela API. Deve caber dentro do
        // max_execution_time do PHP na hospedagem (na HostGator costuma
        // ser 30s a 120s).
        'timeout' => 60,
    ],

    // -----------------------------------------------------------------
    // SEGURANÇA
    // -----------------------------------------------------------------
    'seguranca' => [
        // String longa e aleatória. Usada para gerar o hash do IP (LGPD:
        // não guardamos o IP em texto puro) e para assinar o token CSRF.
        'salt' => 'TROQUE_POR_UMA_STRING_ALEATORIA_LONGA_64_CARACTERES',

        // Limite de perguntas por IP
        'limite_por_hora' => 15,
        'limite_por_dia'  => 60,

        // Tamanho da pergunta
        'pergunta_min' => 8,
        'pergunta_max' => 500,

        // Bloqueio de login do painel
        'login_max_tentativas' => 6,
        'login_janela_min'     => 15,
    ],

    // -----------------------------------------------------------------
    // RECUPERAÇÃO DE CONTEXTO (RAG)
    // -----------------------------------------------------------------
    'kb' => [
        'max_documentos'    => 6,     // trechos enviados ao modelo
        'max_chars_contexto'=> 12000, // corte de segurança
    ],

    // -----------------------------------------------------------------
    // IDENTIDADE DA PÁGINA
    // -----------------------------------------------------------------
    'site' => [
        'nome'      => 'Vipedia',
        'projeto'   => 'Proposta Prof. Milreu',
        'url'       => 'https://SEUDOMINIO.com.br',
        'email'     => 'contato@SEUDOMINIO.com.br',
        'whatsapp'  => '',            // ex: 5511999999999 (só dígitos) ou vazio
        'timezone'  => 'America/Sao_Paulo',
    ],
];
