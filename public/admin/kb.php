<?php
/**
 * Base de conhecimento — criar, editar, ativar/desativar e excluir documentos.
 * Toda alteração incrementa kb_versao, o que invalida o cache de respostas.
 */

declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/bootstrap.php';
require __DIR__ . '/_layout.php';

$usuario = Auth::exigirLogin();
$csrf    = Security::tokenCsrf();
$msg     = '';
$msgTipo = 'ok';

// ---------------------------------------------------------------------
// Ações
// ---------------------------------------------------------------------
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!Security::validarCsrf($_POST['csrf'] ?? null)) {
        $msg = 'Sessão expirada. Refaça a operação.';
        $msgTipo = 'erro';
    } else {
        $acao = (string) ($_POST['acao'] ?? '');
        $id   = (int) ($_POST['id'] ?? 0);

        if ($acao === 'salvar') {
            $titulo   = Security::limparTexto((string) ($_POST['titulo'] ?? ''), 200);
            $conteudo = Security::limparTexto((string) ($_POST['conteudo'] ?? ''), 60000);
            $tags     = Security::limparTexto((string) ($_POST['tags'] ?? ''), 255);
            $prio     = max(0, min(100, (int) ($_POST['prioridade'] ?? 0)));
            $ativo    = isset($_POST['ativo']) ? 1 : 0;

            if (mb_strlen($titulo) < 3 || mb_strlen($conteudo) < 20) {
                $msg = 'Título precisa de ao menos 3 caracteres e o conteúdo de 20.';
                $msgTipo = 'erro';
            } else {
                if ($id > 0) {
                    Db::exec(
                        'UPDATE kb_documentos
                         SET titulo = :t, conteudo = :c, tags = :g, prioridade = :p, ativo = :a
                         WHERE id = :id',
                        ['t' => $titulo, 'c' => $conteudo, 'g' => $tags,
                         'p' => $prio, 'a' => $ativo, 'id' => $id]
                    );
                    $msg = 'Documento atualizado.';
                } else {
                    Db::exec(
                        'INSERT INTO kb_documentos (titulo, conteudo, tags, prioridade, ativo)
                         VALUES (:t, :c, :g, :p, :a)',
                        ['t' => $titulo, 'c' => $conteudo, 'g' => $tags, 'p' => $prio, 'a' => $ativo]
                    );
                    $msg = 'Documento criado.';
                }
                Db::bumpKbVersao();
                Repo::limparCacheObsoleto();
            }
        } elseif ($acao === 'alternar' && $id > 0) {
            Db::exec('UPDATE kb_documentos SET ativo = 1 - ativo WHERE id = :id', ['id' => $id]);
            Db::bumpKbVersao();
            Repo::limparCacheObsoleto();
            $msg = 'Situação alterada.';
        } elseif ($acao === 'excluir' && $id > 0) {
            Db::exec('DELETE FROM kb_documentos WHERE id = :id', ['id' => $id]);
            Db::bumpKbVersao();
            Repo::limparCacheObsoleto();
            $msg = 'Documento excluído.';
        }
    }
}

// ---------------------------------------------------------------------
// Dados
// ---------------------------------------------------------------------
$editando = null;
$idEdit = (int) ($_GET['editar'] ?? 0);
if ($idEdit > 0) {
    $editando = Db::um('SELECT * FROM kb_documentos WHERE id = :id', ['id' => $idEdit]);
}
$novo = isset($_GET['novo']);
$tituloSugerido = Security::limparTexto((string) ($_GET['titulo'] ?? ''), 200);

$documentos = Db::todos('SELECT * FROM kb_documentos ORDER BY prioridade DESC, id ASC');

$e = static fn(?string $s): string => Security::e($s);

layoutInicio('Base de conhecimento', $usuario);
if ($msg !== '') { aviso($msg, $msgTipo); }
?>

<p class="pnl-ajuda">
  Cada documento é um trecho consultável. A qualidade das respostas depende
  quase inteiramente daqui. Três regras que fazem diferença:
</p>
<ul class="pnl-ajuda pnl-lista">
  <li><strong>Um assunto por documento.</strong> Um texto sobre "custos e cronograma" responde mal às duas perguntas; separados, respondem bem.</li>
  <li><strong>De 150 a 400 palavras.</strong> Textos muito longos diluem a busca e encarecem cada resposta.</li>
  <li><strong>Escreva as palavras que o leitor usaria.</strong> Se ele pergunta "quanto custa", o documento precisa conter "custo", "valor", "investimento" — use o campo de palavras-chave para isso.</li>
</ul>

<section class="pnl-bloco">
  <h2><?= $editando ? 'Editar documento' : 'Novo documento' ?></h2>
  <form method="post" class="pnl-form">
    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="acao" value="salvar">
    <input type="hidden" name="id" value="<?= (int) ($editando['id'] ?? 0) ?>">

    <label for="titulo">Título</label>
    <input type="text" id="titulo" name="titulo" maxlength="200" required
           value="<?= $e($editando['titulo'] ?? $tituloSugerido) ?>">

    <label for="conteudo">Conteúdo</label>
    <textarea id="conteudo" name="conteudo" rows="10" required><?= $e($editando['conteudo'] ?? '') ?></textarea>

    <label for="tags">Palavras-chave <span class="pnl-op">(separadas por vírgula — ajudam a encontrar o documento)</span></label>
    <input type="text" id="tags" name="tags" maxlength="255" value="<?= $e($editando['tags'] ?? '') ?>">

    <div class="pnl-form__linha">
      <span>
        <label for="prioridade">Prioridade <span class="pnl-op">(0 a 100, desempata a busca)</span></label>
        <input type="number" id="prioridade" name="prioridade" min="0" max="100"
               value="<?= (int) ($editando['prioridade'] ?? 0) ?>">
      </span>
      <span class="pnl-check">
        <label><input type="checkbox" name="ativo" <?= (!$editando || (int) $editando['ativo'] === 1) ? 'checked' : '' ?>> Documento ativo</label>
      </span>
    </div>

    <div class="pnl-form__acoes">
      <button type="submit" class="pnl-btn pnl-btn--principal"><?= $editando ? 'Salvar alterações' : 'Criar documento' ?></button>
      <?php if ($editando): ?><a class="pnl-btn" href="kb.php">Cancelar</a><?php endif; ?>
    </div>
  </form>
</section>

<section class="pnl-bloco">
  <h2>Documentos (<?= count($documentos) ?>)</h2>
  <?php if ($documentos === []): ?>
    <p class="pnl-vazio">Nenhum documento ainda.</p>
  <?php else: ?>
    <table class="pnl-tabela">
      <thead><tr><th>Título</th><th>Palavras-chave</th><th>Prio.</th><th>Situação</th><th>Ações</th></tr></thead>
      <tbody>
      <?php foreach ($documentos as $d): ?>
        <tr class="<?= (int) $d['ativo'] === 0 ? 'pnl-inativo' : '' ?>">
          <td>
            <strong><?= $e($d['titulo']) ?></strong><br>
            <span class="pnl-mini"><?= $e(mb_substr((string) $d['conteudo'], 0, 120)) ?>…</span>
          </td>
          <td class="pnl-mini"><?= $e($d['tags']) ?></td>
          <td><?= (int) $d['prioridade'] ?></td>
          <td><?= (int) $d['ativo'] === 1 ? '<span class="pnl-tag pnl-tag--ok">ativo</span>' : '<span class="pnl-tag">inativo</span>' ?></td>
          <td class="pnl-nowrap">
            <a class="pnl-btn pnl-btn--min" href="kb.php?editar=<?= (int) $d['id'] ?>">Editar</a>
            <form method="post" class="pnl-inline">
              <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
              <input type="hidden" name="acao" value="alternar">
              <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
              <button class="pnl-btn pnl-btn--min" type="submit"><?= (int) $d['ativo'] === 1 ? 'Desativar' : 'Ativar' ?></button>
            </form>
            <form method="post" class="pnl-inline" onsubmit="return confirm('Excluir este documento definitivamente?');">
              <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
              <input type="hidden" name="acao" value="excluir">
              <input type="hidden" name="id" value="<?= (int) $d['id'] ?>">
              <button class="pnl-btn pnl-btn--min pnl-btn--perigo" type="submit">Excluir</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</section>

<?php layoutFim(); ?>
