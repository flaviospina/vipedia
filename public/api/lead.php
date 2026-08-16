<?php
/**
 * POST /api/lead.php
 * Captura de contato. É o ponto de conversão da página.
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
    Security::erroJson('Sessão expirada. Atualize a página.', 419);
}

// Armadilha para robôs
if (trim((string) ($dados['website'] ?? '')) !== '') {
    Security::json(['ok' => true]);
}

$nome  = Security::limparTexto((string) ($dados['nome'] ?? ''), 120);
$email = mb_strtolower(trim((string) ($dados['email'] ?? '')));

if (mb_strlen($nome) < 2) {
    Security::erroJson('Informe seu nome.', 422, ['campo' => 'nome']);
}
if (!Security::emailValido($email)) {
    Security::erroJson('Informe um e-mail válido.', 422, ['campo' => 'email']);
}

$perfisValidos = ['investidor', 'escola', 'gestor', 'professor', 'outro'];
$perfil = (string) ($dados['perfil'] ?? 'outro');
if (!in_array($perfil, $perfisValidos, true)) {
    $perfil = 'outro';
}

// Um envio por e-mail a cada 10 minutos, para evitar duplicidade acidental.
$recente = (int) Db::valor(
    'SELECT COUNT(*) FROM leads
     WHERE email = :e AND criado_em > (NOW() - INTERVAL 10 MINUTE)',
    ['e' => $email],
    0
);
if ($recente > 0) {
    Security::json(['ok' => true, 'duplicado' => true]);
}

$id = Repo::registrarLead([
    'nome'        => $nome,
    'email'       => mb_substr($email, 0, 160),
    'telefone'    => Security::limparTexto((string) ($dados['telefone'] ?? ''), 40),
    'organizacao' => Security::limparTexto((string) ($dados['organizacao'] ?? ''), 120),
    'perfil'      => $perfil,
    'mensagem'    => Security::limparTexto((string) ($dados['mensagem'] ?? ''), 2000),
    'pergunta_id' => (int) ($dados['pergunta_id'] ?? 0) ?: null,
]);

Security::json(['ok' => true, 'id' => $id]);
