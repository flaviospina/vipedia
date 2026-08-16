<?php
/**
 * Ajustes: números da "barra de prova" da página pública e manutenção do cache.
 *
 * Regra de ouro dos números: só entram dados reais e verificáveis.
 * Deixe em branco o que não puder comprovar — o bloco simplesmente não aparece.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';
require __DIR__ . '/_layout.php';

$usuario = Auth::exigirLogin();
$csrf    = Security::tokenCsrf();
$msg     = '';
$msgTipo = 'ok';

$chaves = [
    'prova_a_numero' => 'Número 1',
    'prova_a_label'  => 'Legenda 1',
    'prova_b_numero' => 'Número 2',
    'prova_b_label'  => 'Legenda 2',
    'prova_c_numero' => 'Número 3',
    'prova_c_label'  => 'Legenda 3',
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!Security::validarCsrf($_POST['csrf'] ?? null)) {
        $msg = 'Sessão expirada.';
        $msgTipo = 'erro';
    } elseif (($_POST['acao'] ?? '') === 'limpar_cache') {
        Db::bumpKbVersao();
        $n = Repo::limparCacheObsoleto();
        $msg = "Cache limpo ({$n} entradas removidas). As próximas perguntas serão respondidas do zero.";
    } else {
        foreach (array_keys($chaves) as $c) {
            Db::setConfig($c, Security::limparTexto((string) ($_POST[$c] ?? ''), 60));
        }
        $msg = 'Ajustes salvos.';
    }
}

$e = static fn(?string $s): string => Security::e($s);
$cacheTotal = (int) Db::valor('SELECT COUNT(*) FROM cache_respostas', [], 0);

layoutInicio('Ajustes', $usuario);
if ($msg !== '') { aviso($msg, $msgTipo); }
?>

<section class="pnl-bloco">
  <h2>Números exibidos na página</h2>
  <p class="pnl-ajuda">
    Aparecem no topo da página pública. <strong>Preencha apenas o que for
    verdadeiro e verificável.</strong> Número inflado é o jeito mais rápido de
    perder a confiança de quem decide — e, diante de investidor, cria risco
    real. Se você não tem o dado, deixe em branco: o bloco inteiro fica
    oculto quando os três campos estão vazios.
  </p>

  <form method="post" class="pnl-form">
    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
    <?php foreach ($chaves as $chave => $rotulo): ?>
      <label for="<?= $e($chave) ?>"><?= $e($rotulo) ?></label>
      <input type="text" id="<?= $e($chave) ?>" name="<?= $e($chave) ?>" maxlength="60"
             value="<?= $e(Db::config($chave, '')) ?>">
    <?php endforeach; ?>
    <div class="pnl-form__acoes">
      <button type="submit" class="pnl-btn pnl-btn--principal">Salvar</button>
    </div>
  </form>
</section>

<section class="pnl-bloco">
  <h2>Cache de respostas</h2>
  <p class="pnl-ajuda">
    Há <strong><?= number_format($cacheTotal, 0, ',', '.') ?></strong> resposta(s) em cache.
    O cache é invalidado automaticamente sempre que você altera a base de
    conhecimento. Use o botão abaixo apenas se quiser forçar a regeneração de
    todas as respostas.
  </p>
  <form method="post" onsubmit="return confirm('Descartar todo o cache?');">
    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="acao" value="limpar_cache">
    <button type="submit" class="pnl-btn pnl-btn--perigo">Limpar cache</button>
  </form>
</section>

<?php layoutFim(); ?>
