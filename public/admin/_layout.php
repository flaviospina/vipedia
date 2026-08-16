<?php
/**
 * Cabeçalho e rodapé compartilhados do painel.
 * Uso:  $tituloPagina = '...'; require __DIR__ . '/_layout.php';  ... layoutFim();
 */

declare(strict_types=1);

function layoutInicio(string $titulo, array $usuario): void
{
    $abas = [
        'index.php'     => 'Visão geral',
        'kb.php'        => 'Base de conhecimento',
        'perguntas.php' => 'Perguntas',
        'leads.php'     => 'Contatos',
        'ajustes.php'   => 'Ajustes',
    ];
    $atual = basename($_SERVER['PHP_SELF'] ?? 'index.php');
    $e = static fn(?string $s): string => Security::e($s);
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= $e($titulo) ?> — Painel Vipedia</title>
<link rel="stylesheet" href="admin.css?v=2">
</head>
<body>
<header class="pnl-topo">
  <div class="pnl-container pnl-topo__linha">
    <strong class="pnl-marca">Vipedia · Painel</strong>
    <nav class="pnl-nav">
      <?php foreach ($abas as $arq => $rot): ?>
        <a href="<?= $e($arq) ?>" class="<?= $arq === $atual ? 'ativo' : '' ?>"><?= $e($rot) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="pnl-usuario">
      <span><?= $e($usuario['nome']) ?></span>
      <a href="logout.php">Sair</a>
    </div>
  </div>
</header>
<main class="pnl-container pnl-conteudo">
<h1><?= $e($titulo) ?></h1>
<?php
}

function layoutFim(): void
{
    ?>
</main>
<footer class="pnl-rodape">
  <div class="pnl-container">Vipedia — painel administrativo</div>
</footer>
</body>
</html>
<?php
}

function aviso(string $texto, string $tipo = 'ok'): void
{
    echo '<div class="pnl-aviso pnl-aviso--' . Security::e($tipo) . '">'
       . Security::e($texto) . '</div>';
}
