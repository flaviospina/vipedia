<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';
require __DIR__ . '/_layout.php';

$usuario = Auth::exigirLogin();
$ind = Repo::indicadores();
$lacunas = Repo::lacunas(15);

$recentes = Db::todos(
    'SELECT id, pergunta, status, origem, criado_em
     FROM perguntas ORDER BY id DESC LIMIT 10'
);

$votos = $ind['util_sim'] + $ind['util_nao'];
$aprov = $votos > 0 ? round($ind['util_sim'] / $votos * 100) : null;

$e = static fn(?string $s): string => Security::e($s);

layoutInicio('Visão geral', $usuario);
?>

<?php if ($ind['kb_ativos'] === 0): ?>
  <?php aviso('A base de conhecimento está vazia. Enquanto não houver documentos, o assistente responderá que não tem a informação. Comece em "Base de conhecimento".', 'erro'); ?>
<?php endif; ?>

<section class="pnl-cartoes">
  <div class="pnl-cartao"><span class="pnl-cartao__n"><?= number_format($ind['perguntas_total'], 0, ',', '.') ?></span><span class="pnl-cartao__l">perguntas no total</span></div>
  <div class="pnl-cartao"><span class="pnl-cartao__n"><?= number_format($ind['perguntas_7d'], 0, ',', '.') ?></span><span class="pnl-cartao__l">últimos 7 dias</span></div>
  <div class="pnl-cartao"><span class="pnl-cartao__n"><?= number_format($ind['leads_total'], 0, ',', '.') ?></span><span class="pnl-cartao__l">contatos captados</span></div>
  <div class="pnl-cartao"><span class="pnl-cartao__n"><?= number_format($ind['kb_ativos'], 0, ',', '.') ?></span><span class="pnl-cartao__l">documentos ativos</span></div>
  <div class="pnl-cartao"><span class="pnl-cartao__n"><?= $aprov === null ? '—' : $aprov . '%' ?></span><span class="pnl-cartao__l">respostas úteis (<?= (int) $votos ?> votos)</span></div>
  <div class="pnl-cartao"><span class="pnl-cartao__n"><?= number_format($ind['sem_resposta'], 0, ',', '.') ?></span><span class="pnl-cartao__l">sem resposta na base</span></div>
  <div class="pnl-cartao"><span class="pnl-cartao__n"><?= number_format($ind['cache_hits'], 0, ',', '.') ?></span><span class="pnl-cartao__l">servidas pelo cache</span></div>
  <div class="pnl-cartao"><span class="pnl-cartao__n"><?= number_format($ind['tokens_saida'], 0, ',', '.') ?></span><span class="pnl-cartao__l">tokens gerados</span></div>
</section>

<section class="pnl-bloco">
  <h2>Lacunas da base</h2>
  <p class="pnl-ajuda">
    Perguntas que a documentação atual não respondeu. Cada linha aqui é um
    documento que está faltando — é a lista de trabalho mais valiosa do painel.
  </p>
  <?php if ($lacunas === []): ?>
    <p class="pnl-vazio">Nenhuma lacuna registrada até agora.</p>
  <?php else: ?>
    <table class="pnl-tabela">
      <thead><tr><th>Pergunta</th><th>Vezes</th><th>Última</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($lacunas as $l): ?>
        <tr>
          <td><?= $e($l['pergunta']) ?></td>
          <td><?= (int) $l['vezes'] ?></td>
          <td><?= $e(date('d/m/Y H:i', strtotime((string) $l['ultima']))) ?></td>
          <td><a class="pnl-btn pnl-btn--min" href="kb.php?novo=1&amp;titulo=<?= urlencode(mb_substr((string) $l['pergunta'], 0, 120)) ?>">Criar documento</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>

<section class="pnl-bloco">
  <h2>Últimas perguntas</h2>
  <?php if ($recentes === []): ?>
    <p class="pnl-vazio">Ainda não há perguntas.</p>
  <?php else: ?>
    <table class="pnl-tabela">
      <thead><tr><th>Quando</th><th>Pergunta</th><th>Situação</th><th>Origem</th></tr></thead>
      <tbody>
      <?php foreach ($recentes as $r): ?>
        <tr>
          <td class="pnl-nowrap"><?= $e(date('d/m H:i', strtotime((string) $r['criado_em']))) ?></td>
          <td><a href="perguntas.php?id=<?= (int) $r['id'] ?>"><?= $e(mb_substr((string) $r['pergunta'], 0, 90)) ?></a></td>
          <td><span class="pnl-tag pnl-tag--<?= $e($r['status']) ?>"><?= $e($r['status']) ?></span></td>
          <td><?= $e($r['origem']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <p><a class="pnl-btn" href="perguntas.php">Ver todas</a></p>
  <?php endif; ?>
</section>

<?php layoutFim(); ?>
