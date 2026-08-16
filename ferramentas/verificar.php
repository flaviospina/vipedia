<?php
/**
 * VIPEDIA — diagnóstico de instalação.
 *
 * Confere, em um só lugar, tudo que costuma dar errado em hospedagem
 * compartilhada: versão do PHP, extensões, permissões, banco, tabelas e
 * a chave da API.
 *
 * COMO USAR
 *   1. Envie este arquivo para dentro de public_html
 *   2. Acesse https://seudominio.com.br/verificar.php
 *   3. Corrija o que estiver em vermelho
 *   4. APAGUE O ARQUIVO DO SERVIDOR
 *
 * Ele não expõe senhas nem a chave de API — mostra apenas se existem e se
 * funcionam. Ainda assim, não deixe no ar depois de usar.
 */

declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');

$itens = [];

function checar(string $nome, bool $ok, string $detalhe = '', bool $critico = true): void
{
    global $itens;
    $itens[] = ['nome' => $nome, 'ok' => $ok, 'detalhe' => $detalhe, 'critico' => $critico];
}

// ---------------------------------------------------------------------
// 1. PHP
// ---------------------------------------------------------------------
checar(
    'PHP 8.1 ou superior',
    PHP_VERSION_ID >= 80100,
    'Versão atual: ' . PHP_VERSION . (PHP_VERSION_ID < 80100 ? ' — troque em cPanel > MultiPHP Manager' : '')
);

foreach (['pdo_mysql' => true, 'mbstring' => true, 'json' => true, 'curl' => false, 'openssl' => true] as $ext => $critico) {
    $tem = extension_loaded($ext);
    $obs = $tem ? '' : 'Ative em cPanel > Select PHP Version > Extensions';
    if ($ext === 'curl' && !$tem) {
        $obs = filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOL)
            ? 'Ausente, mas allow_url_fopen está ligado — o sistema usa a alternativa por streams'
            : 'Ausente E allow_url_fopen desligado — a IA NÃO vai funcionar';
        $critico = !filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOL);
    }
    checar("Extensão {$ext}", $tem, $obs, $critico);
}

$tempo = (int) ini_get('max_execution_time');
checar(
    'Tempo máximo de execução',
    $tempo === 0 || $tempo >= 30,
    $tempo === 0 ? 'Sem limite' : "{$tempo}s" . ($tempo < 30 ? ' — pouco para respostas da IA' : ''),
    false
);

// ---------------------------------------------------------------------
// 2. Arquivos
// ---------------------------------------------------------------------
$candidatos = [
    __DIR__ . '/../app/bootstrap.php',
    __DIR__ . '/app/bootstrap.php',
    dirname(__DIR__) . '/vipedia_app/app/bootstrap.php',
];
$bootstrap = null;
foreach ($candidatos as $c) {
    if (is_file($c)) { $bootstrap = $c; break; }
}

checar(
    'Arquivo app/bootstrap.php encontrado',
    $bootstrap !== null,
    $bootstrap !== null
        ? $bootstrap
        : 'Não achei a pasta app/. Ajuste o caminho do require nos arquivos de public_html.'
);

$config = null;
if ($bootstrap !== null) {
    $arqConfig = dirname($bootstrap) . '/config.php';
    $existe = is_file($arqConfig);
    checar(
        'Arquivo app/config.php existe',
        $existe,
        $existe ? '' : 'Copie app/config.example.php para app/config.php e preencha'
    );

    if ($existe) {
        $perm = substr(sprintf('%o', fileperms($arqConfig)), -3);
        checar('Permissão do config.php', in_array($perm, ['600', '640', '644'], true), "Atual: {$perm} (recomendado: 600)", false);

        try {
            $config = require $arqConfig;
        } catch (Throwable $e) {
            checar('Leitura do config.php', false, $e->getMessage());
        }
    }
}

$pastaLogs = $bootstrap !== null ? dirname($bootstrap, 2) . '/logs' : null;
if ($pastaLogs !== null) {
    checar(
        'Pasta logs/ gravável',
        is_dir($pastaLogs) && is_writable($pastaLogs),
        is_dir($pastaLogs) ? '' : 'Crie a pasta logs/ com permissão 755',
        false
    );
}

// ---------------------------------------------------------------------
// 3. Banco
// ---------------------------------------------------------------------
$pdo = null;
if (is_array($config)) {
    $db = $config['db'] ?? [];
    try {
        $pdo = new PDO(
            sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $db['host'] ?? 'localhost', $db['name'] ?? ''),
            (string) ($db['user'] ?? ''),
            (string) ($db['pass'] ?? ''),
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        checar('Conexão com o banco', true, 'Banco: ' . ($db['name'] ?? '?'));
    } catch (Throwable $e) {
        checar('Conexão com o banco', false, $e->getMessage() . ' — confira o prefixo SEUUSER_ no nome do banco e do usuário');
    }
}

if ($pdo instanceof PDO) {
    $esperadas = ['kb_documentos', 'perguntas', 'cache_respostas', 'feedback',
                  'leads', 'usuarios_admin', 'config', 'login_tentativas'];
    $existentes = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) ?: [];
    $faltando = array_diff($esperadas, $existentes);

    checar(
        'Tabelas criadas (8)',
        $faltando === [],
        $faltando === [] ? '' : 'Faltando: ' . implode(', ', $faltando) . ' — importe sql/schema.sql no phpMyAdmin'
    );

    if ($faltando === []) {
        $kb = (int) $pdo->query('SELECT COUNT(*) FROM kb_documentos WHERE ativo = 1')->fetchColumn();
        checar('Base de conhecimento alimentada', $kb > 0, "{$kb} documento(s) ativo(s)" . ($kb === 0 ? ' — o assistente vai dizer que não sabe nada' : ''), false);

        $adm = (int) $pdo->query('SELECT COUNT(*) FROM usuarios_admin WHERE ativo = 1')->fetchColumn();
        checar('Usuário do painel criado', $adm > 0, "{$adm} usuário(s)" . ($adm === 0 ? ' — veja o Passo 6 do DEPLOY' : ''));

        // FULLTEXT: sem ele a busca cai no modo LIKE, que é bem pior.
        $idx = $pdo->query("SHOW INDEX FROM kb_documentos WHERE Index_type = 'FULLTEXT'")->fetchAll();
        checar('Índice FULLTEXT presente', $idx !== [], $idx === [] ? 'A busca vai funcionar em modo reduzido' : '', false);
    }
}

// ---------------------------------------------------------------------
// 4. Chave e configuração de segurança
// ---------------------------------------------------------------------
if (is_array($config)) {
    $chave = (string) ($config['ia']['api_key'] ?? '');
    checar(
        'Chave da API preenchida',
        $chave !== '' && !str_contains($chave, 'SUACHAVE'),
        $chave === '' || str_contains($chave, 'SUACHAVE') ? 'Ainda está com o valor de exemplo' : 'Começa com ' . substr($chave, 0, 7) . '…'
    );

    $sal = (string) ($config['seguranca']['salt'] ?? '');
    checar(
        'Salt de segurança trocado',
        $sal !== '' && !str_contains($sal, 'TROQUE') && strlen($sal) >= 32,
        strlen($sal) < 32 ? 'Use uma string aleatória com 64 caracteres' : ''
    );
}

// ---------------------------------------------------------------------
// 5. Teste real da API (opcional)
// ---------------------------------------------------------------------
$testarApi = isset($_GET['api']);
if ($testarApi && is_array($config) && $bootstrap !== null) {
    require_once dirname($bootstrap) . '/AiClient.php';

    $ia = new AiClient($config['ia']);
    $r  = $ia->responder(
        'Responda apenas: funcionando.',
        '<documento id="1" titulo="Teste">Este é um teste de conexão.</documento>',
        []
    );

    checar(
        'Chamada real à API da Anthropic',
        $r['ok'],
        $r['ok']
            ? 'Resposta recebida (' . $r['tokens_saida'] . ' tokens de saída) — cobrado alguns centavos'
            : 'Erro: ' . ($r['erro'] ?? '?') . ' — veja logs/php-error.log'
    );
}

$falhasCriticas = count(array_filter($itens, static fn(array $i): bool => !$i['ok'] && $i['critico']));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Diagnóstico — Vipedia</title>
<style>
  body { font: 15px/1.6 -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif;
         max-width: 800px; margin: 40px auto; padding: 0 20px; color: #1a1f27; }
  h1 { font-size: 1.5rem; }
  .resumo { padding: 16px 18px; border-radius: 10px; margin: 20px 0; }
  .resumo.ok  { background: #e6f4ec; border: 1px solid #b9dfcb; }
  .resumo.nao { background: #fbeaea; border: 1px solid #eec4c4; }
  table { width: 100%; border-collapse: collapse; margin-top: 16px; }
  td { padding: 10px 12px; border-bottom: 1px solid #e3e7ee; vertical-align: top; }
  .st { width: 34px; font-size: 1.1rem; }
  .ok  { color: #1f7a4d; }
  .nao { color: #a72a2a; }
  .avi { color: #9a6b12; }
  .det { color: #5b6472; font-size: .88rem; }
  .aviso { margin-top: 30px; padding: 15px 18px; background: #fdf3e0;
           border: 1px solid #ecd9ae; border-radius: 10px; }
  a.botao { display: inline-block; margin-top: 14px; padding: 9px 16px;
            background: #1f4e79; color: #fff; border-radius: 8px; text-decoration: none; }
</style>
</head>
<body>
<h1>Diagnóstico da instalação</h1>

<div class="resumo <?= $falhasCriticas === 0 ? 'ok' : 'nao' ?>">
  <?php if ($falhasCriticas === 0): ?>
    <strong>Tudo pronto.</strong> Nenhum problema impeditivo encontrado.
  <?php else: ?>
    <strong><?= $falhasCriticas ?> problema(s) impeditivo(s).</strong>
    O sistema não vai funcionar até que sejam resolvidos.
  <?php endif; ?>
</div>

<table>
<?php foreach ($itens as $i): ?>
  <tr>
    <td class="st <?= $i['ok'] ? 'ok' : ($i['critico'] ? 'nao' : 'avi') ?>">
      <?= $i['ok'] ? '&#10003;' : ($i['critico'] ? '&#10007;' : '!') ?>
    </td>
    <td>
      <?= htmlspecialchars($i['nome'], ENT_QUOTES, 'UTF-8') ?>
      <?php if ($i['detalhe'] !== ''): ?>
        <br><span class="det"><?= htmlspecialchars($i['detalhe'], ENT_QUOTES, 'UTF-8') ?></span>
      <?php endif; ?>
    </td>
  </tr>
<?php endforeach; ?>
</table>

<?php if (!$testarApi): ?>
  <a class="botao" href="?api=1">Testar a chamada real à API</a>
  <p class="det">Faz uma pergunta de teste ao Claude. Custa alguns centavos.</p>
<?php endif; ?>

<div class="aviso">
  <strong>Apague este arquivo do servidor</strong> assim que terminar de usar.
  Ele revela detalhes da instalação que não precisam ficar públicos.
</div>
</body>
</html>
