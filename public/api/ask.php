<?php
/**
 * POST /api/ask.php
 * Recebe a pergunta, recupera o contexto, chama o modelo, grava e devolve.
 *
 * Este é o arquivo que corrige o defeito da página antiga: a resposta é
 * gerada a cada chamada a partir dos documentos que casam com a pergunta,
 * em vez de ser um texto fixo no HTML.
 */

declare(strict_types=1);

$config = require dirname(__DIR__, 2) . '/app/bootstrap.php';

// ---------------------------------------------------------------------
// 1. Método e formato
// ---------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    Security::erroJson('Método não permitido.', 405);
}

$corpo = file_get_contents('php://input') ?: '';
$dados = json_decode($corpo, true);
if (!is_array($dados)) {
    $dados = $_POST;
}

// ---------------------------------------------------------------------
// 2. CSRF + armadilha para robôs
// ---------------------------------------------------------------------
if (!Security::validarCsrf($dados['csrf'] ?? null)) {
    Security::erroJson('Sessão expirada. Atualize a página e tente de novo.', 419);
}

// Campo invisível: se veio preenchido, é robô. Respondemos 200 para não
// dar pistas, mas não processamos nada.
if (trim((string) ($dados['website'] ?? '')) !== '') {
    Security::json(['ok' => true, 'resposta' => 'Recebido.', 'id' => 0, 'fontes' => []]);
}

// ---------------------------------------------------------------------
// 3. Validação da pergunta
// ---------------------------------------------------------------------
$min = (int) Security::cfg('pergunta_min', 8);
$max = (int) Security::cfg('pergunta_max', 500);

$pergunta = Security::limparTexto((string) ($dados['pergunta'] ?? ''), $max);

if (mb_strlen($pergunta) < $min) {
    Security::erroJson("Escreva uma pergunta com pelo menos {$min} caracteres.", 422);
}

// ---------------------------------------------------------------------
// 4. Limite de uso
// ---------------------------------------------------------------------
$limite = Security::verificarLimite();
if (!$limite['ok']) {
    $msg = $limite['motivo'] === 'hora'
        ? 'Você atingiu o limite de perguntas desta hora. Tente novamente mais tarde ou fale com a equipe.'
        : 'Você atingiu o limite de perguntas de hoje. Fale com a equipe para uma conversa direta.';
    Security::erroJson($msg, 429, ['limite' => true]);
}

$inicio = microtime(true);
$hash   = Security::hashPergunta($pergunta);

// ---------------------------------------------------------------------
// 5. Cache — mesma pergunta, mesma base: não gasta API
// ---------------------------------------------------------------------
$cache = Repo::buscarCache($hash);
if ($cache !== null) {
    $id = Repo::registrarPergunta([
        'pergunta'    => $pergunta,
        'hash'        => $hash,
        'resposta'    => $cache['resposta'],
        'fontes'      => $cache['fontes'],
        'origem'      => 'cache',
        'status'      => 'ok',
        'latencia_ms' => (int) ((microtime(true) - $inicio) * 1000),
    ]);

    Security::json([
        'ok'       => true,
        'id'       => $id,
        'resposta' => $cache['resposta'],
        'fontes'   => $cache['fontes'],
        'origem'   => 'cache',
    ]);
}

// ---------------------------------------------------------------------
// 6. Recuperação de contexto
// ---------------------------------------------------------------------
$docs = Kb::buscar($pergunta, (int) ($config['kb']['max_documentos'] ?? 6));

if ($docs === []) {
    Repo::registrarPergunta([
        'pergunta'    => $pergunta,
        'hash'        => $hash,
        'status'      => 'sem_contexto',
        'origem'      => 'fallback',
        'latencia_ms' => (int) ((microtime(true) - $inicio) * 1000),
    ]);

    Security::json([
        'ok'            => true,
        'id'            => 0,
        'sem_contexto'  => true,
        'resposta'      => 'Essa informação não está na documentação que tenho aqui. '
                         . 'Deixe seu contato no formulário abaixo e a equipe responde diretamente.',
        'fontes'        => [],
        'origem'        => 'fallback',
    ]);
}

$contexto = Kb::montarContexto($docs, (int) ($config['kb']['max_chars_contexto'] ?? 12000));

// ---------------------------------------------------------------------
// 7. Chamada ao modelo
// ---------------------------------------------------------------------
@set_time_limit((int) ($config['ia']['timeout'] ?? 90) + 15);

$ia = new AiClient($config['ia']);
$r  = $ia->responder($pergunta, $contexto, $docs);

$latencia = (int) ((microtime(true) - $inicio) * 1000);

$fontes = array_map(
    static fn(array $d): array => ['id' => $d['id'], 'titulo' => $d['titulo']],
    $docs
);

// ---------------------------------------------------------------------
// 8. Falha ou recusa
// ---------------------------------------------------------------------
if (!$r['ok']) {
    Repo::registrarPergunta([
        'pergunta'    => $pergunta,
        'hash'        => $hash,
        'fontes'      => $fontes,
        'modelo'      => $r['modelo'],
        'status'      => $r['status'] === 'ok' ? 'erro' : $r['status'],
        'erro'        => $r['erro'],
        'origem'      => 'ia',
        'latencia_ms' => $latencia,
    ]);

    $mensagem = $r['status'] === 'recusa'
        ? 'Não consigo responder essa pergunta por aqui. Se ela for sobre a proposta, reformule; se for outro assunto, fale com a equipe.'
        : 'Tive um problema para gerar a resposta agora. Tente novamente em alguns instantes.';

    Security::erroJson($mensagem, 503);
}

// ---------------------------------------------------------------------
// 9. Sucesso
// ---------------------------------------------------------------------
Repo::gravarCache($hash, $r['resposta'], $fontes);

$id = Repo::registrarPergunta([
    'pergunta'       => $pergunta,
    'hash'           => $hash,
    'resposta'       => $r['resposta'],
    'fontes'         => $fontes,
    'modelo'         => $r['modelo'],
    'tokens_entrada' => $r['tokens_entrada'],
    'tokens_saida'   => $r['tokens_saida'],
    'tokens_cache'   => $r['tokens_cache'],
    'origem'         => 'ia',
    'status'         => 'ok',
    'latencia_ms'    => $latencia,
]);

Security::json([
    'ok'       => true,
    'id'       => $id,
    'resposta' => $r['resposta'],
    'fontes'   => $fontes,
    'origem'   => 'ia',
]);
