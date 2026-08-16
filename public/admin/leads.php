<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';
require __DIR__ . '/_layout.php';

$usuario = Auth::exigirLogin();
$e = static fn(?string $s): string => Security::e($s);

$perfil = (string) ($_GET['perfil'] ?? '');
$par = [];
$onde = '';
if (in_array($perfil, ['investidor', 'escola', 'gestor', 'professor', 'outro'], true)) {
    $onde = ' WHERE perfil = :pf';
    $par['pf'] = $perfil;
}

$linhas = Db::todos(
    "SELECT * FROM leads{$onde} ORDER BY id DESC LIMIT 300",
    $par
);

layoutInicio('Contatos', $usuario);
?>

<form method="get" class="pnl-filtro">
  <select name="perfil">
    <option value="">Todos os perfis</option>
    <?php foreach ([
        'investidor' => 'Investidor / parceiro',
        'escola'     => 'Mantenedora / rede',
        'gestor'     => 'Gestor / coordenação',
        'professor'  => 'Professor',
        'outro'      => 'Outro',
    ] as $v => $r): ?>
      <option value="<?= $e($v) ?>" <?= $perfil === $v ? 'selected' : '' ?>><?= $e($r) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="pnl-btn">Filtrar</button>
  <a class="pnl-btn" href="export.php?tipo=leads">Exportar CSV</a>
</form>

<?php if ($linhas === []): ?>
  <p class="pnl-vazio">Nenhum contato registrado.</p>
<?php else: ?>
<table class="pnl-tabela">
  <thead><tr><th>Quando</th><th>Nome</th><th>Contato</th><th>Instituição</th><th>Perfil</th><th>Mensagem</th></tr></thead>
  <tbody>
  <?php foreach ($linhas as $l): ?>
    <tr>
      <td class="pnl-nowrap"><?= $e(date('d/m/y H:i', strtotime((string) $l['criado_em']))) ?></td>
      <td><?= $e($l['nome']) ?></td>
      <td>
        <a href="mailto:<?= $e($l['email']) ?>"><?= $e($l['email']) ?></a>
        <?php if ($l['telefone']): ?><br><span class="pnl-mini"><?= $e($l['telefone']) ?></span><?php endif; ?>
      </td>
      <td><?= $e($l['organizacao'] ?: '—') ?></td>
      <td><span class="pnl-tag"><?= $e($l['perfil']) ?></span></td>
      <td class="pnl-mini"><?= $e(mb_substr((string) ($l['mensagem'] ?? ''), 0, 160)) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<?php layoutFim(); ?>
