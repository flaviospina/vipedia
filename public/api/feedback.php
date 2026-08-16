<?php
/**
 * POST /api/feedback.php
 * Registra se a resposta foi útil. Alimenta o relatório de qualidade.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    Security::erroJson('Método não permitido.', 405);
}

$dados = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($dados)) {
    $dados = $_POST;
}

if (!Security::validarCsrf($dados['csrf'] ?? null)) {
    Security::erroJson('Sessão expirada.', 419);
}

$perguntaId = (int) ($dados['pergunta_id'] ?? 0);
if ($perguntaId <= 0) {
    Security::erroJson('Referência inválida.', 422);
}

$util       = !empty($dados['util']);
$comentario = Security::limparTexto((string) ($dados['comentario'] ?? ''), 500);

if (!Repo::registrarFeedback($perguntaId, $util, $comentario)) {
    Security::erroJson('Não foi possível registrar.', 404);
}

Security::json(['ok' => true]);
