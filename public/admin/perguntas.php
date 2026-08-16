<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';
require __DIR__ . '/_layout.php';

$usuario = Auth::exigirLogin();
$e = static fn(?string $s): string => Security::e($s);

// Detalhe -------------------------------------------------------------
$id = (int) ($_GET['id'] ?? 0);
if ($id > 0) {
    $p = Db::um('SELECT * FROM perguntas WHERE id = :id', ['id' => $id]);
    $fb = Db::todos('SELECT * FROM feedback WHERE pergunta_id = :id', ['id' => $id]);

    layoutInicio('Pergunta #' . $id, $usuario);

    if ($p === null) {
        aviso('Registro não encontrado.', 'erro');
    } else {
        $fontes = json_decode((string) ($p['fontes_json'] ?? '[]'), true) ?: [];
        ?>
        <p><a class="pnl-btn" href="perguntas.php">&larr; Voltar</a></p>

        <section class="pnl-bloco">
          <h2>Pergunta</h2>
          <blockquote class="pnl-cit"><?= nl2br($e($p['pergunta'])) ?></blockquote>

          <h2>Resposta</h2>
          <?php if (($p['resposta'] ?? '') === '' || $p['resposta'] === null): ?>
            <p class="pnl-vazio">Sem resposta gravada (situação: <?= $e($p['status']) ?><?= $p['erro'] ? ' — ' . $e($p['erro']) : '' ?>).</p>
          <?php else: ?>
            <div class="pnl-resposta"><?= nl2br($e($p['resposta'])) ?></div>
          <?php endif; ?>

          <?php if ($fontes !== []): ?>
            <h3>Documentos usados</h3>
            <ul class="pnl-lista">
              <?php foreach ($fontes as $f): ?>
                <li><a href="kb.php?editar=<?= (int) ($f['id'] ?? 0) ?>"><?= $e((string) ($f['titulo'] ?? '')) ?></a></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>

          <h3>Dados técnicos</h3>
          <table class="pnl-tabela pnl-tabela--pares">
            <tr><th>Quando</th><td><?= $e(date('d/m/Y H:i:s', strtotime((string) $p['criado_em']))) ?></td></tr>
            <tr><th>Situação</th><td><?= $e($p['status']) ?></td></tr>
            <tr><th>Origem</th><td><?= $e($p['origem']) ?></td></tr>
            <tr><th>Modelo</th><td><?= $e($p['modelo'] ?: '—') ?></td></tr>
            <tr><th>Tokens (entrada / saída / cache)</th><td><?= (int) $p['tokens_entrada'] ?> / <?= (int) $p['tokens_saida'] ?> / <?= (int) $p['tokens_cache'] ?></td></tr>
            <tr><th>Tempo de resposta</th><td><?= number_format((int) $p['latencia_ms'] / 1000, 1, ',', '.') ?> s</td></tr>
            <tr><th>Avaliação</th><td>
              <?php if ($fb === []): ?>—<?php else: ?>
                <?php foreach ($fb as $f): ?>
                  <?= (int) $f['util'] === 1 ? 'Útil' : 'Não útil' ?>
                  <?= $f['comentario'] ? ' — ' . $e($f['comentario']) : '' ?><br>
                <?php endforeach; ?>
              <?php endif; ?>
            </td></tr>
          </table>
        </section>
        <?php
    }

    layoutFim();
    exit;
}

// Listagem ------------------------------------------------------------
$filtro  = (string) ($_GET['status'] ?? '');
$busca   = Security::limparTexto((string) ($_GET['q'] ?? ''), 100);
$pagina  = max(1, (int) ($_GET['p'] ?? 1));
$porPag  = 40;
$offset  = ($pagina - 1) * $porPag;

$onde = [];
$par  = [];
if (in_array($filtro, ['ok', 'sem_contexto', 'erro', 'recusa'], true)) {
    $onde[] = 'status = :st';
    $par['st'] = $filtro;
}
if ($busca !== '') {
    $onde[] = 'pergunta LIKE :q';
    $par['q'] = '%' . $busca . '%';
}
$sqlOnde = $onde === [] ? '' : ' WHERE ' . implode(' AND ', $onde);

$total = (int) Db::valor("SELECT COUNT(*) FROM perguntas{$sqlOnde}", $par, 0);
$linhas = Db::todos(
    "SELECT id, pergunta, status, origem, latencia_ms, criado_em
     FROM perguntas{$sqlOnde}
     ORDER BY id DESC LIMIT {$porPag} OFFSET {$offset}",
    $par
);
$paginas = max(1, (int) ceil($total / $porPag));

layoutInicio('Perguntas', $usuario);
?>

<form method="get" class="pnl-filtro">
  <input type="search" name="q" placeholder="Buscar no texto da pergunta" value="<?= $e($busca) ?>">
  <select name="status">
    <option value="">Todas as situações</option>
    <?php foreach (['ok' => 'Respondidas', 'sem_contexto' => 'Sem resposta na base', 'erro' => 'Com erro', 'recusa' => 'Recusadas'] as $v => $r): ?>
      <option value="<?= $e($v) ?>" <?= $filtro === $v ? 'selected' : '' ?>><?= $e($r) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="pnl-btn">Filtrar</button>
  <a class="pnl-btn" href="export.php?tipo=perguntas">Exportar CSV</a>
</form>

<p class="pnl-ajuda"><?= number_format($total, 0, ',', '.') ?> registro(s).</p>

<?php if ($linhas === []): ?>
  <p class="pnl-vazio">Nada encontrado.</p>
<?php else: ?>
<table class="pnl-tabela">
  <thead><tr><th>#</th><th>Quando</th><th>Pergunta</th><th>Situação</th><th>Origem</th><th>Tempo</th></tr></thead>
  <tbody>
  <?php foreach ($linhas as $l): ?>
    <tr>
      <td><?= (int) $l['id'] ?></td>
      <td class="pnl-nowrap"><?= $e(date('d/m/y H:i', strtotime((string) $l['criado_em']))) ?></td>
      <td><a href="perguntas.php?id=<?= (int) $l['id'] ?>"><?= $e(mb_substr((string) $l['pergunta'], 0, 110)) ?></a></td>
      <td><span class="pnl-tag pnl-tag--<?= $e($l['status']) ?>"><?= $e($l['status']) ?></span></td>
      <td><?= $e($l['origem']) ?></td>
      <td class="pnl-nowrap"><?= number_format((int) $l['latencia_ms'] / 1000, 1, ',', '.') ?>s</td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>

<?php if ($paginas > 1): ?>
  <nav class="pnl-paginacao">
    <?php for ($i = 1; $i <= $paginas; $i++): ?>
      <a class="<?= $i === $pagina ? 'ativo' : '' ?>"
         href="?p=<?= $i ?>&amp;status=<?= urlencode($filtro) ?>&amp;q=<?= urlencode($busca) ?>"><?= $i ?></a>
    <?php endfor; ?>
  </nav>
<?php endif; ?>
<?php endif; ?>

<?php layoutFim(); ?>
