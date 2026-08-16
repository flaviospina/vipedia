<?php
/**
 * VIPEDIA — Página pública da proposta.
 *
 * Os comentários <!-- GATILHO: ... --> marcam onde cada gatilho mental está
 * aplicado. Estão no HTML de propósito, para que o texto possa ser revisado
 * sem perder a intenção de cada bloco. Ver docs/GATILHOS-MENTAIS.md.
 *
 * IMPORTANTE: os números exibidos na "barra de prova" vêm da tabela `config`
 * e começam vazios. Só preencha com dados reais e verificáveis.
 */

declare(strict_types=1);

$config = require dirname(__DIR__) . '/app/bootstrap.php';

$csrf = Security::tokenCsrf();
$site = $config['site'];

// Textos e números editáveis pelo painel (Configurações)
$txt = static fn(string $chave, string $padrao = ''): string => Db::config($chave, $padrao);

$provaA      = $txt('prova_a_numero');       // ex.: "12"
$provaALabel = $txt('prova_a_label', 'escolas participantes');
$provaB      = $txt('prova_b_numero');
$provaBLabel = $txt('prova_b_label', 'professores formados');
$provaC      = $txt('prova_c_numero');
$provaCLabel = $txt('prova_c_label', 'anos de programa');
$temProva    = ($provaA !== '' || $provaB !== '' || $provaC !== '');

$e = static fn(?string $s): string => Security::e($s);

$sugestoes = [
    'O que é a proposta, em resumo?',
    'Para quais escolas ela serve?',
    'Como é a implantação, passo a passo?',
    'Qual é o investimento necessário?',
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $e($site['projeto']) ?> — <?= $e($site['nome']) ?></title>
<meta name="description" content="Proposta educacional apresentada pelo Prof. Milreu. Tire suas dúvidas diretamente com o assistente da proposta.">
<meta name="robots" content="index, follow">
<meta property="og:title" content="<?= $e($site['projeto']) ?>">
<meta property="og:description" content="Conheça a proposta e tire suas dúvidas em segundos.">
<meta property="og:type" content="website">
<link rel="stylesheet" href="assets/css/app.css?v=2">
</head>
<body>

<a class="pular" href="#assistente">Ir direto para o assistente</a>

<!-- ================================================================
     TOPO
================================================================= -->
<header class="topo">
  <div class="container topo__linha">
    <a class="marca" href="#inicio">
      <span class="marca__sigla">V</span>
      <span class="marca__nome"><?= $e($site['nome']) ?></span>
    </a>
    <nav class="topo__nav">
      <a href="#proposta">A proposta</a>
      <a href="#etapas">Como funciona</a>
      <a href="#assistente">Tire dúvidas</a>
      <a class="btn btn--pequeno" href="#contato">Falar com a equipe</a>
    </nav>
  </div>
</header>

<main id="inicio">

<!-- ================================================================
     HERO
     GATILHO: ESPECIFICIDADE (promessa concreta, não adjetivo)
     GATILHO: ANTECIPAÇÃO (o que a pessoa vai conseguir aqui)
================================================================= -->
<section class="hero">
  <div class="container hero__grade">
    <div class="hero__texto">
      <p class="olho">Apresentação institucional</p>
      <h1>
        A proposta do <strong>Prof. Milreu</strong>,
        explicada por quem a conhece por inteiro.
      </h1>
      <p class="chamada">
        Toda a documentação do projeto está aqui — e um assistente responde
        suas dúvidas sobre ela em segundos, com base nos documentos oficiais.
        Sem precisar agendar reunião para saber se faz sentido para você.
      </p>
      <div class="hero__acoes">
        <a class="btn btn--principal" href="#assistente">Fazer uma pergunta agora</a>
        <a class="btn btn--vazado" href="#proposta">Ver a proposta</a>
      </div>
      <p class="nota">
        Resposta imediata · Sem cadastro para perguntar
      </p>
    </div>

    <!-- GATILHO: PROVA SOCIAL / AUTORIDADE
         Só aparece quando houver números reais preenchidos no painel.
         Prova falsa destrói credibilidade — por isso o bloco some sozinho. -->
    <?php if ($temProva): ?>
    <aside class="prova" aria-label="Números do projeto">
      <?php if ($provaA !== ''): ?>
      <div class="prova__item"><span class="prova__n"><?= $e($provaA) ?></span><span class="prova__l"><?= $e($provaALabel) ?></span></div>
      <?php endif; ?>
      <?php if ($provaB !== ''): ?>
      <div class="prova__item"><span class="prova__n"><?= $e($provaB) ?></span><span class="prova__l"><?= $e($provaBLabel) ?></span></div>
      <?php endif; ?>
      <?php if ($provaC !== ''): ?>
      <div class="prova__item"><span class="prova__n"><?= $e($provaC) ?></span><span class="prova__l"><?= $e($provaCLabel) ?></span></div>
      <?php endif; ?>
    </aside>
    <?php endif; ?>
  </div>
</section>

<!-- ================================================================
     PROBLEMA
     GATILHO: AVERSÃO À PERDA (o custo de continuar como está)
     GATILHO: IDENTIFICAÇÃO (a dor descrita nas palavras do leitor)
================================================================= -->
<section class="secao secao--clara" id="proposta">
  <div class="container">
    <p class="olho">O ponto de partida</p>
    <h2>O problema não é falta de proposta. É falta de tempo para avaliar cada uma.</h2>

    <div class="colunas">
      <div class="cartao">
        <h3>Documentos que ninguém lê inteiros</h3>
        <p>
          Um bom projeto chega em PDF de dezenas de páginas. Quem decide não
          tem a tarde livre para lê-lo, e a decisão acaba sendo tomada pela
          primeira página — ou adiada indefinidamente.
        </p>
      </div>
      <div class="cartao">
        <h3>As mesmas cinco perguntas, sempre</h3>
        <p>
          Custo, prazo, quem executa, o que a escola precisa ter, o que muda
          na rotina do professor. Toda conversa recomeça do zero, e a equipe
          gasta em repetição o tempo que deveria usar para implantar.
        </p>
      </div>
      <div class="cartao">
        <h3>Interesse que esfria no silêncio</h3>
        <p>
          Entre a dúvida e a resposta há dias de espera. Nesse intervalo a
          urgência passa, outro assunto entra na frente e a oportunidade se
          perde sem que ninguém tenha dito não.
        </p>
      </div>
    </div>
  </div>
</section>

<!-- ================================================================
     COMO FUNCIONA
     GATILHO: CLAREZA / SIMPLICIDADE (três passos, sem letra miúda)
     GATILHO: COMPROMISSO E COERÊNCIA (o primeiro passo é gratuito e leve)
================================================================= -->
<section class="secao" id="etapas">
  <div class="container">
    <p class="olho">Como funciona</p>
    <h2>Três passos. O primeiro leva menos de um minuto.</h2>

    <ol class="etapas">
      <li>
        <span class="etapas__n">1</span>
        <h3>Pergunte o que quiser</h3>
        <p>
          Escreva a dúvida com suas palavras. O assistente procura a resposta
          na documentação oficial da proposta e devolve o que está escrito lá —
          citando de onde tirou.
        </p>
      </li>
      <li>
        <span class="etapas__n">2</span>
        <h3>Veja se faz sentido para o seu contexto</h3>
        <p>
          Pergunte sobre a sua realidade: número de turmas, etapa de ensino,
          estrutura disponível. Se a documentação não cobrir o caso, o
          assistente diz isso claramente em vez de inventar.
        </p>
      </li>
      <li>
        <span class="etapas__n">3</span>
        <h3>Fale com a equipe já sabendo do que se trata</h3>
        <p>
          Quando decidir conversar, a reunião começa no ponto certo — sem
          gastar quarenta minutos explicando o básico que você já leu aqui.
        </p>
      </li>
    </ol>
  </div>
</section>

<!-- ================================================================
     ASSISTENTE — NÚCLEO DA PÁGINA
     GATILHO: RECIPROCIDADE (entrega valor real antes de pedir o contato)
================================================================= -->
<section class="secao secao--destaque" id="assistente">
  <div class="container container--estreito">
    <p class="olho">Assistente da proposta</p>
    <h2>Pergunte. A resposta vem da documentação, não de achismo.</h2>
    <p class="subtitulo">
      Cada resposta é gerada na hora a partir dos documentos do projeto.
      Perguntas diferentes produzem respostas diferentes — e quando a
      informação não existe na documentação, isso é dito com todas as letras.
    </p>

    <div class="assistente" id="app-assistente">

      <form class="assistente__form" id="form-pergunta" autocomplete="off">
        <label class="sr" for="pergunta">Sua pergunta</label>
        <textarea id="pergunta" name="pergunta" rows="3"
                  maxlength="<?= (int) Security::cfg('pergunta_max', 500) ?>"
                  placeholder="Ex.: Quanto tempo leva a implantação em uma escola de porte médio?"
                  required></textarea>

        <!-- armadilha para robôs: invisível para pessoas -->
        <div class="oculto" aria-hidden="true">
          <label for="website">Não preencha este campo</label>
          <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="assistente__barra">
          <span class="contador"><span id="contador">0</span>/<?= (int) Security::cfg('pergunta_max', 500) ?></span>
          <button class="btn btn--principal" type="submit" id="btn-perguntar">
            <span class="btn__texto">Perguntar</span>
            <span class="btn__spinner" aria-hidden="true"></span>
          </button>
        </div>
      </form>

      <div class="sugestoes" id="sugestoes">
        <span class="sugestoes__rotulo">Perguntas frequentes:</span>
        <?php foreach ($sugestoes as $s): ?>
          <button type="button" class="chip" data-pergunta="<?= $e($s) ?>"><?= $e($s) ?></button>
        <?php endforeach; ?>
      </div>

      <div class="resposta" id="resposta" hidden aria-live="polite">
        <div class="resposta__cabecalho">
          <span class="resposta__selo">Resposta</span>
          <span class="resposta__origem" id="resposta-origem"></span>
        </div>
        <div class="resposta__corpo" id="resposta-corpo"></div>

        <div class="resposta__fontes" id="resposta-fontes" hidden>
          <span class="resposta__fontes-rotulo">Baseada em:</span>
          <span id="resposta-fontes-lista"></span>
        </div>

        <div class="resposta__rodape" id="resposta-rodape">
          <span>Esta resposta foi útil?</span>
          <button type="button" class="voto" data-util="1">Sim</button>
          <button type="button" class="voto" data-util="0">Não</button>
          <span class="voto__obrigado" id="voto-obrigado" hidden>Obrigado pelo retorno.</span>
        </div>
      </div>

      <div class="erro" id="erro" hidden role="alert"></div>

      <p class="assistente__aviso">
        O assistente responde apenas com base nos documentos desta proposta.
        Para decisões contratuais, confirme com a equipe.
      </p>
    </div>
  </div>
</section>

<!-- ================================================================
     DIFERENCIAIS
     GATILHO: AUTORIDADE (o que sustenta a proposta)
     GATILHO: NOVIDADE (o que ela faz que o modelo tradicional não faz)
================================================================= -->
<section class="secao secao--clara">
  <div class="container">
    <p class="olho">Por que esta proposta</p>
    <h2>O que a sustenta</h2>
    <div class="colunas">
      <div class="cartao cartao--simples">
        <h3>Concepção acadêmica</h3>
        <p>
          O projeto foi desenhado por quem atua em formação de professores, e
          não adaptado de um produto pronto de outro setor.
          <em class="editar">[Substituir por trajetória e credenciais verificáveis.]</em>
        </p>
      </div>
      <div class="cartao cartao--simples">
        <h3>Desenho para a escola real</h3>
        <p>
          As etapas partem da estrutura que a escola já tem, não da que ela
          deveria ter.
          <em class="editar">[Substituir pelo diferencial concreto da proposta.]</em>
        </p>
      </div>
      <div class="cartao cartao--simples">
        <h3>Transparência de ponta a ponta</h3>
        <p>
          A documentação está aberta nesta página. O que não estiver escrito,
          o assistente não afirma.
        </p>
      </div>
    </div>
  </div>
</section>

<!-- ================================================================
     CONTATO
     GATILHO: ESCASSEZ LEGÍTIMA (agenda finita, dita com honestidade)
     GATILHO: REDUÇÃO DE ATRITO (poucos campos, próximo passo explícito)
================================================================= -->
<section class="secao secao--cta" id="contato">
  <div class="container container--estreito">
    <p class="olho olho--claro">Próximo passo</p>
    <h2>Converse com quem construiu a proposta</h2>
    <p class="subtitulo subtitulo--claro">
      A agenda de apresentações é limitada porque cada uma é preparada para o
      contexto da instituição. Deixe seu contato e a equipe retorna com uma
      proposta de horário.
    </p>

    <form class="formulario" id="form-lead" autocomplete="on">
      <div class="campo">
        <label for="nome">Nome</label>
        <input type="text" id="nome" name="nome" required maxlength="120">
      </div>
      <div class="campo">
        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" required maxlength="160">
      </div>
      <div class="campo">
        <label for="organizacao">Instituição <span class="opcional">(opcional)</span></label>
        <input type="text" id="organizacao" name="organizacao" maxlength="120">
      </div>
      <div class="campo">
        <label for="telefone">Telefone / WhatsApp <span class="opcional">(opcional)</span></label>
        <input type="tel" id="telefone" name="telefone" maxlength="40">
      </div>
      <div class="campo campo--largo">
        <label for="perfil">Você fala como</label>
        <select id="perfil" name="perfil">
          <option value="gestor">Gestor(a) escolar / coordenação</option>
          <option value="escola">Mantenedora / rede de ensino</option>
          <option value="professor">Professor(a)</option>
          <option value="investidor">Investidor / parceiro</option>
          <option value="outro">Outro</option>
        </select>
      </div>
      <div class="campo campo--largo">
        <label for="mensagem">O que você gostaria de saber <span class="opcional">(opcional)</span></label>
        <textarea id="mensagem" name="mensagem" rows="3" maxlength="2000"></textarea>
      </div>

      <div class="oculto" aria-hidden="true">
        <label for="website2">Não preencha</label>
        <input type="text" id="website2" name="website" tabindex="-1" autocomplete="off">
      </div>

      <div class="campo campo--largo formulario__acao">
        <button type="submit" class="btn btn--principal btn--grande" id="btn-lead">
          <span class="btn__texto">Quero conversar</span>
          <span class="btn__spinner" aria-hidden="true"></span>
        </button>
        <p class="nota nota--claro">
          Usamos seus dados apenas para responder a este contato.
        </p>
      </div>

      <div class="formulario__retorno" id="lead-retorno" hidden role="status"></div>
    </form>
  </div>
</section>

</main>

<footer class="rodape">
  <div class="container rodape__linha">
    <p>&copy; <?= date('Y') ?> <?= $e($site['nome']) ?> — <?= $e($site['projeto']) ?></p>
    <p>
      <?php if ($site['email'] !== ''): ?>
        <a href="mailto:<?= $e($site['email']) ?>"><?= $e($site['email']) ?></a>
      <?php endif; ?>
      <?php if (!empty($site['whatsapp'])): ?>
        · <a href="https://wa.me/<?= $e($site['whatsapp']) ?>" rel="noopener">WhatsApp</a>
      <?php endif; ?>
    </p>
  </div>
</footer>

<script>
  window.VIPEDIA = {
    csrf: <?= json_encode($csrf, JSON_UNESCAPED_SLASHES) ?>,
    base: 'api/'
  };
</script>
<script src="assets/js/app.js?v=2" defer></script>
</body>
</html>
