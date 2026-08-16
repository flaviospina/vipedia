/* =====================================================================
   VIPEDIA — comportamento da página pública.
   Sem dependências externas. A chave da API nunca passa por aqui:
   o navegador só conversa com api/ask.php, api/feedback.php e api/lead.php.
   ===================================================================== */
(function () {
  'use strict';

  var CFG = window.VIPEDIA || {};
  var $ = function (id) { return document.getElementById(id); };

  var form        = $('form-pergunta');
  var campo       = $('pergunta');
  var contador    = $('contador');
  var botao       = $('btn-perguntar');
  var caixa       = $('resposta');
  var corpo       = $('resposta-corpo');
  var origemEl    = $('resposta-origem');
  var fontesBox   = $('resposta-fontes');
  var fontesLista = $('resposta-fontes-lista');
  var rodape      = $('resposta-rodape');
  var obrigado    = $('voto-obrigado');
  var erroEl      = $('erro');

  var perguntaAtual = 0;

  // -------------------------------------------------------------------
  // utilidades
  // -------------------------------------------------------------------
  function post(rota, dados) {
    dados.csrf = CFG.csrf;
    return fetch(CFG.base + rota, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(dados)
    }).then(function (r) {
      return r.json().catch(function () { return { ok: false, erro: 'Resposta inválida do servidor.' }; })
        .then(function (j) { return { status: r.status, dados: j }; });
    });
  }

  function escapar(s) {
    return String(s)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  /* Converte o texto do modelo em HTML seguro: parágrafos e listas simples.
     Tudo é escapado antes — nada vindo do modelo é interpretado como HTML. */
  function formatar(texto) {
    var blocos = escapar(texto).split(/\n{2,}/);
    return blocos.map(function (bloco) {
      var linhas = bloco.split('\n');
      var ehLista = linhas.every(function (l) { return /^\s*([-*•]|\d+[.)])\s+/.test(l); });
      if (ehLista && linhas.length > 1) {
        var itens = linhas.map(function (l) {
          return '<li>' + l.replace(/^\s*([-*•]|\d+[.)])\s+/, '') + '</li>';
        }).join('');
        return '<ul>' + itens + '</ul>';
      }
      return '<p>' + linhas.join('<br>') + '</p>';
    }).join('');
  }

  function carregando(btn, ligado) {
    if (!btn) return;
    btn.disabled = ligado;
    btn.classList.toggle('carregando', ligado);
    var t = btn.querySelector('.btn__texto');
    if (t) {
      if (ligado) {
        t.dataset.original = t.textContent;
        t.textContent = 'Consultando a documentação…';
      } else if (t.dataset.original) {
        t.textContent = t.dataset.original;
      }
    }
  }

  function mostrarErro(msg) {
    if (!erroEl) return;
    erroEl.textContent = msg;
    erroEl.hidden = false;
  }

  function limparErro() {
    if (erroEl) { erroEl.hidden = true; erroEl.textContent = ''; }
  }

  // -------------------------------------------------------------------
  // contador de caracteres
  // -------------------------------------------------------------------
  if (campo && contador) {
    var atualiza = function () { contador.textContent = String(campo.value.length); };
    campo.addEventListener('input', atualiza);
    atualiza();

    // Ctrl/Cmd + Enter envia
    campo.addEventListener('keydown', function (ev) {
      if ((ev.ctrlKey || ev.metaKey) && ev.key === 'Enter') {
        ev.preventDefault();
        if (form) form.requestSubmit();
      }
    });
  }

  // -------------------------------------------------------------------
  // sugestões
  // -------------------------------------------------------------------
  var sugestoes = $('sugestoes');
  if (sugestoes && campo && form) {
    sugestoes.addEventListener('click', function (ev) {
      var chip = ev.target.closest('.chip');
      if (!chip) return;
      campo.value = chip.dataset.pergunta || '';
      campo.dispatchEvent(new Event('input'));
      form.requestSubmit();
    });
  }

  // -------------------------------------------------------------------
  // envio da pergunta
  // -------------------------------------------------------------------
  if (form) {
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      limparErro();

      var pergunta = (campo.value || '').trim();
      if (pergunta.length < 8) {
        mostrarErro('Escreva uma pergunta um pouco mais completa.');
        return;
      }

      carregando(botao, true);
      caixa.hidden = true;

      post('ask.php', {
        pergunta: pergunta,
        website: (document.getElementById('website') || {}).value || ''
      }).then(function (res) {
        carregando(botao, false);

        var d = res.dados || {};
        if (!d.ok) {
          mostrarErro(d.erro || 'Não foi possível responder agora.');
          return;
        }

        perguntaAtual = d.id || 0;

        corpo.innerHTML = formatar(d.resposta || '');
        origemEl.textContent = d.origem === 'cache' ? 'já respondida antes' : '';

        var fontes = d.fontes || [];
        if (fontes.length && !d.sem_contexto) {
          fontesLista.textContent = fontes.map(function (f) { return f.titulo; }).join(' · ');
          fontesBox.hidden = false;
        } else {
          fontesBox.hidden = true;
        }

        // Sem contexto: não faz sentido pedir voto — o caminho é o contato.
        rodape.hidden = !!d.sem_contexto || perguntaAtual === 0;
        obrigado.hidden = true;
        rodape.querySelectorAll('.voto').forEach(function (b) { b.hidden = false; });

        caixa.hidden = false;
        caixa.scrollIntoView({ behavior: 'smooth', block: 'nearest' });

        if (d.sem_contexto) {
          var pid = document.getElementById('mensagem');
          if (pid && !pid.value) { pid.value = pergunta; }
        }
      }).catch(function () {
        carregando(botao, false);
        mostrarErro('Falha de conexão. Verifique sua internet e tente de novo.');
      });
    });
  }

  // -------------------------------------------------------------------
  // feedback
  // -------------------------------------------------------------------
  if (rodape) {
    rodape.addEventListener('click', function (ev) {
      var b = ev.target.closest('.voto');
      if (!b || !perguntaAtual) return;

      rodape.querySelectorAll('.voto').forEach(function (x) { x.hidden = true; });
      obrigado.hidden = false;

      post('feedback.php', {
        pergunta_id: perguntaAtual,
        util: b.dataset.util === '1'
      });
    });
  }

  // -------------------------------------------------------------------
  // formulário de contato
  // -------------------------------------------------------------------
  var formLead = $('form-lead');
  if (formLead) {
    formLead.addEventListener('submit', function (ev) {
      ev.preventDefault();

      var btn = $('btn-lead');
      var ret = $('lead-retorno');
      ret.hidden = true;
      ret.classList.remove('falhou');
      carregando(btn, true);

      var d = {};
      new FormData(formLead).forEach(function (v, k) { d[k] = v; });
      d.pergunta_id = perguntaAtual;

      post('lead.php', d).then(function (res) {
        carregando(btn, false);
        var r = res.dados || {};

        if (r.ok) {
          ret.textContent = 'Contato registrado. A equipe retorna no e-mail informado.';
          ret.hidden = false;
          formLead.reset();
        } else {
          ret.textContent = r.erro || 'Não foi possível enviar. Tente novamente.';
          ret.classList.add('falhou');
          ret.hidden = false;
        }
      }).catch(function () {
        carregando(btn, false);
        ret.textContent = 'Falha de conexão. Tente novamente.';
        ret.classList.add('falhou');
        ret.hidden = false;
      });
    });
  }
})();
