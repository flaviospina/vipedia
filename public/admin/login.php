<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';

if (Auth::usuario() !== null) {
    header('Location: index.php');
    exit;
}

$erro = '';
$csrf = Security::tokenCsrf();

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!Security::validarCsrf($_POST['csrf'] ?? null)) {
        $erro = 'Sessão expirada. Tente novamente.';
    } elseif (Auth::bloqueado()) {
        $erro = 'Muitas tentativas. Aguarde alguns minutos antes de tentar de novo.';
    } elseif (Auth::entrar(trim((string) ($_POST['usuario'] ?? '')), (string) ($_POST['senha'] ?? ''))) {
        header('Location: index.php');
        exit;
    } else {
        $erro = 'Usuário ou senha incorretos.';
    }
}

$e = static fn(?string $s): string => Security::e($s);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Entrar — Painel Vipedia</title>
<link rel="stylesheet" href="admin.css?v=2">
</head>
<body class="pnl-login-body">
<main class="pnl-login">
  <h1>Painel Vipedia</h1>
  <p class="pnl-login__sub">Acesso restrito à equipe do projeto.</p>

  <?php if ($erro !== ''): ?>
    <div class="pnl-aviso pnl-aviso--erro"><?= $e($erro) ?></div>
  <?php endif; ?>

  <form method="post" autocomplete="on">
    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
    <label for="usuario">Usuário</label>
    <input type="text" id="usuario" name="usuario" required autofocus maxlength="60">

    <label for="senha">Senha</label>
    <input type="password" id="senha" name="senha" required>

    <button type="submit" class="pnl-btn pnl-btn--principal">Entrar</button>
  </form>
</main>
</body>
</html>
