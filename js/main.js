document.addEventListener('DOMContentLoaded', function () {
  var navbar = document.querySelector('.navbar');
  var toggle = document.querySelector('.navbar-toggle');
  var menu = document.querySelector('.navbar-menu');

  // ----- Menu mobile -----
  function setMenu(open) {
    if (!toggle || !menu) return;
    toggle.classList.toggle('active', open);
    menu.classList.toggle('active', open);
    toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    onScroll();
  }

  if (toggle && menu) {
    toggle.addEventListener('click', function () {
      setMenu(!menu.classList.contains('active'));
    });

    menu.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () { setMenu(false); });
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') setMenu(false);
    });
  }

  // ----- Navbar: fundo sólido depois de rolar -----
  function onScroll() {
    var menuOpen = menu && menu.classList.contains('active');
    if (navbar) navbar.classList.toggle('scrolled', window.scrollY > 40 || menuOpen);
  }
  onScroll();
  window.addEventListener('scroll', onScroll, { passive: true });

  // ----- Link ativo no menu (blog / estágios) -----
  var path = window.location.pathname.replace(/\/index\.html$/, '/');
  document.querySelectorAll('.navbar-menu a[data-section]').forEach(function (link) {
    var section = link.getAttribute('data-section');
    if (section && path.indexOf('/' + section + '/') === 0) {
      link.classList.add('is-active');
      link.setAttribute('aria-current', 'page');
    }
  });

  // ----- Animações de entrada -----
  var faders = document.querySelectorAll('.fade-in');
  if (faders.length > 0) {
    if ('IntersectionObserver' in window) {
      var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
          if (entry.isIntersecting) {
            entry.target.classList.add('visible');
            observer.unobserve(entry.target);
          }
        });
      }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

      faders.forEach(function (el) { observer.observe(el); });
    } else {
      faders.forEach(function (el) { el.classList.add('visible'); });
    }
  }

  // ----- Filtros do blog -----
  var filterBtns = document.querySelectorAll('.blog-filter-btn');
  var blogCards = document.querySelectorAll('.blog-card[data-category]');

  filterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      filterBtns.forEach(function (b) { b.classList.remove('active'); });
      btn.classList.add('active');

      var category = btn.getAttribute('data-filter');
      blogCards.forEach(function (card) {
        var show = category === 'todos' || card.getAttribute('data-category') === category;
        card.style.display = show ? '' : 'none';
      });
    });
  });

  // ----- Destaques do blog na página inicial -----
  // Os cartões fixos no HTML ficam como reserva; se /blog/destaques.json
  // (gerado pelo _gerador) carregar, eles são trocados pelos textos mais novos.
  var destaques = document.querySelector('.blog-grid[data-destaques]');
  if (destaques && window.fetch) {
    fetch('/blog/destaques.json', { cache: 'no-cache' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (itens) {
        if (!Array.isArray(itens) || itens.length === 0) return;
        var modelo = destaques.querySelector('.blog-card');
        if (!modelo) return;
        var novos = [];
        itens.forEach(function (item) {
          if (!item || typeof item.url !== 'string' || !/^\/blog\/[a-z0-9-]+\/$/.test(item.url)) return;
          if (typeof item.imagem !== 'string' || !/^\/assets\/images\//.test(item.imagem)) return;
          var card = modelo.cloneNode(true);
          var img = card.querySelector('img');
          img.src = item.imagem;
          img.alt = String(item.imagem_alt || '');
          card.querySelector('.blog-card-category').textContent = String(item.categoria || '');
          card.querySelector('h3').textContent = String(item.titulo || '');
          card.querySelector('.blog-card-body p').textContent = String(item.resumo || '');
          card.querySelector('.blog-card-link').href = item.url;
          card.classList.add('visible');
          novos.push(card);
        });
        if (novos.length === 0) return;
        destaques.replaceChildren.apply(destaques, novos);
      })
      .catch(function () { /* mantém os cartões fixos */ });
  }

  // ----- Loja: quantidade, total estimado e link do WhatsApp -----
  document.querySelectorAll('.loja-compra[data-modelo]').forEach(function (box) {
    var input = box.querySelector('input[name="qtd"]');
    var link = box.querySelector('[data-loja-wa]');
    var total = box.querySelector('[data-loja-total]');
    var preco = parseInt(box.getAttribute('data-preco'), 10);
    if (!input || !link) return;

    function quantidade() {
      var min = parseInt(input.min, 10) || 1;
      var q = parseInt(input.value, 10);
      if (!q || q < min) q = min;
      if (q > 9999) q = 9999;
      return q;
    }

    function atualizar() {
      var q = quantidade();
      var msg = (box.getAttribute('data-modelo') || '').replace('{qtd}', q);
      link.href = 'https://wa.me/' + box.getAttribute('data-whatsapp') + '?text=' + encodeURIComponent(msg);
      if (total && preco) {
        total.textContent = (q * preco / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
      }
    }

    input.addEventListener('input', atualizar);
    input.addEventListener('change', function () { input.value = quantidade(); atualizar(); });
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
    atualizar();
  });

  // ----- Formulário de contato (abre o e-mail pré-preenchido) -----
  var contatoForm = document.querySelector('.contato-form[data-email]');

  if (contatoForm) {
    contatoForm.addEventListener('submit', function (event) {
      event.preventDefault();

      var emailTo = contatoForm.getAttribute('data-email');
      var nome = contatoForm.querySelector('[name="nome"]').value.trim();
      var email = contatoForm.querySelector('[name="email"]').value.trim();
      var mensagem = contatoForm.querySelector('[name="mensagem"]').value.trim();

      var subject = 'Contato pelo site';
      var body = [
        'Olá, vim pelo site da Ecotec.',
        '',
        'Nome: ' + nome,
        'E-mail: ' + email,
        'Mensagem: ' + mensagem
      ].join('\n');

      window.location.href = 'mailto:' + emailTo +
        '?subject=' + encodeURIComponent(subject) +
        '&body=' + encodeURIComponent(body);
    });
  }
});

// ----- Visitas do site (só com consentimento) -----
// Só funciona quando o servidor responde em /_visitas e a coleta está ligada no Sistema Ecotec.
// Não envia nada que a pessoa digita. Aceite e recusa ficam em cookie por 6 meses.
(function () {
  var URL_COLETA = '/_visitas';
  if (!window.fetch || !window.crypto || !window.URLSearchParams) return;

  function ler(nome) {
    var m = document.cookie.match('(?:^|; )' + nome + '=([^;]*)');
    return m ? m[1] : '';
  }
  function gravar(nome, valor, dias) {
    document.cookie = nome + '=' + valor + '; path=/; max-age=' + (dias * 86400) + '; SameSite=Lax' +
      (location.protocol === 'https:' ? '; Secure' : '');
  }
  function guardar(chave, valor) { try { sessionStorage.setItem(chave, valor); } catch (e) {} }
  function lembrar(chave) { try { return sessionStorage.getItem(chave); } catch (e) { return null; } }
  function codigo(bytes) {
    return Array.prototype.map.call(crypto.getRandomValues(new Uint8Array(bytes)), function (b) {
      return ('0' + b.toString(16)).slice(-2);
    }).join('');
  }
  function enviar(dados) {
    return fetch(URL_COLETA, { method: 'POST', body: JSON.stringify(dados), keepalive: true, credentials: 'omit' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .catch(function () { return null; });
  }

  // De onde a pessoa veio (guardado só nesta aba, até ela responder o aviso).
  function descobrirOrigem() {
    var q = new URLSearchParams(location.search);
    var marcado = q.get('origem') || q.get('utm_source');
    if (marcado) return marcado.slice(0, 40);
    var host = '';
    try { host = document.referrer ? new URL(document.referrer).hostname : ''; } catch (e) {}
    if (!host || host === location.hostname) return '';
    if (/(^|\.)google\./.test(host)) return 'Google';
    if (/instagram\./.test(host)) return 'Instagram';
    if (/facebook\.|(^|\.)fb\./.test(host)) return 'Facebook';
    if (/whatsapp\.|wa\.me/.test(host)) return 'WhatsApp';
    if (/bing\./.test(host)) return 'Bing';
    return host.replace(/^www\./, '');
  }
  var origem = descobrirOrigem();
  if (origem) guardar('eco_origem', origem); else origem = lembrar('eco_origem') || '';

  var pv = codigo(6);
  var coletando = false;
  var visivelDesde = document.visibilityState === 'visible' ? Date.now() : 0;
  var tempoAcumulado = 0;
  var rolagemMaxima = 0;

  function evento(tipo, extra) {
    if (!coletando) return;
    var dados = { a: 'ev', t: tipo, v: ler('eco_vid'), p: pv, u: location.pathname,
      n: document.title, w: window.innerWidth };
    for (var k in extra) dados[k] = extra[k];
    enviar(dados).then(function (r) {
      if (r && r.ativo === false) { coletando = false; guardar('eco_st', '0'); }
    });
  }
  function comecar() {
    if (!ler('eco_vid')) gravar('eco_vid', codigo(16), 180);
    coletando = true;
    evento('pagina', { o: origem });
  }
  function medirRolagem() {
    var total = document.documentElement.scrollHeight;
    if (total) rolagemMaxima = Math.max(rolagemMaxima, Math.min(100, Math.round((window.scrollY + window.innerHeight) / total * 100)));
  }
  window.addEventListener('scroll', medirRolagem, { passive: true });

  function sair() {
    if (visivelDesde) { tempoAcumulado += Date.now() - visivelDesde; visivelDesde = 0; }
    medirRolagem();
    evento('saiu', { s: Math.round(tempoAcumulado / 1000), r: rolagemMaxima });
  }
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') sair(); else visivelDesde = Date.now();
  });
  window.addEventListener('pagehide', function () { if (visivelDesde) sair(); });

  // Cliques: contato, candidatura, botões e "cliques de raiva".
  function rotulo(el) {
    var alvo = el.closest('a, button, summary, h1, h2, h3, img') || el;
    var texto = alvo.getAttribute('aria-label') || alvo.getAttribute('alt') || (alvo.textContent || '');
    texto = texto.replace(/\s+/g, ' ').trim();
    return (alvo.matches('a, button, summary, h1, h2, h3, img') && texto ? texto : alvo.tagName.toLowerCase()).slice(0, 60);
  }
  var recentes = [];
  var raivaEnviada = false;
  document.addEventListener('click', function (e) {
    var el = e.target;
    if (!el || !el.closest || el.closest('.cookies-aviso, input, textarea, select, label')) return;

    var agora = Date.now();
    recentes = recentes.filter(function (c) { return agora - c.t < 1500 && Math.abs(c.x - e.clientX) < 30 && Math.abs(c.y - e.clientY) < 30; });
    recentes.push({ t: agora, x: e.clientX, y: e.clientY });
    if (recentes.length >= 4 && !raivaEnviada) { raivaEnviada = true; evento('raiva', { d: rotulo(el) }); }

    var link = el.closest('a[href]');
    var href = link ? link.getAttribute('href') : '';
    if (/wa\.me\/|api\.whatsapp\.com/.test(href)) evento('whatsapp', { d: link.classList.contains('whatsapp-float') ? 'botão flutuante' : rotulo(link) });
    else if (/^tel:/.test(href)) evento('telefone', {});
    else if (/^mailto:/.test(href)) evento('email', {});
    else if (/\/\/trabalhe\.ecotecsolucoes\.com\.br/.test(href)) evento('candidatura', { d: rotulo(link) });
    else {
      var botao = el.closest('a.btn, a.navbar-cta, a.blog-card-link, button:not(.navbar-toggle):not([type="submit"])');
      if (botao) evento('clique', { d: rotulo(botao) });
    }
  }, true);
  document.addEventListener('submit', function (e) {
    if (e.target.classList && e.target.classList.contains('contato-form')) evento('formulario', {});
  }, true);
  document.addEventListener('copy', function () {
    var s = String(window.getSelection());
    if (/@ecotecsolucoes/i.test(s)) evento('copiou', { d: 'e-mail' });
    else if (/99721[-\s]?8738/.test(s)) evento('copiou', { d: 'telefone' });
  });

  // ----- Aviso de cookies -----
  function recusar() {
    var vid = ler('eco_vid');
    coletando = false;
    gravar('eco_ok', 'nao', 180);
    if (vid) { enviar({ a: 'apagar', v: vid }); gravar('eco_vid', '', 0); }
  }
  function mostrarAviso() {
    if (document.querySelector('.cookies-aviso')) return;
    var aviso = document.createElement('div');
    aviso.className = 'cookies-aviso';
    aviso.setAttribute('role', 'dialog');
    aviso.setAttribute('aria-label', 'Aviso de cookies');
    aviso.innerHTML =
      '<div class="cookies-texto"><p>Usamos cookies para entender como o site é usado e melhorá-lo. Se você aceitar, registramos as páginas que visita ' +
      'e os botões em que clica, sem guardar o seu nome nem o que você digita.</p>' +
      '<details><summary>Saiba mais</summary><p>Os registros ficam ligados a um código aleatório guardado no seu navegador: páginas abertas, cliques, ' +
      'tempo de permanência, tipo de aparelho e o site de onde você veio. Não guardamos o seu IP junto desses dados, e eles são apagados após 6 meses. ' +
      'Você pode mudar a sua escolha a qualquer momento em “Preferências de cookies”, no rodapé, e os registros ligados ao seu código são excluídos. ' +
      'Responsável: Ecotec Soluções Ambientais LTDA (CNPJ 26.181.912/0001-09), ecotec@ecotecsolucoes.com.br.</p></details></div>' +
      '<div class="cookies-botoes"><button type="button" data-r="nao">Recusar</button><button type="button" data-r="sim">Aceitar</button></div>';
    aviso.addEventListener('click', function (e) {
      var resposta = e.target.getAttribute('data-r');
      if (!resposta) return;
      if (resposta === 'sim') {
        gravar('eco_ok', 'sim', 180);
        if (!coletando) comecar();
      } else {
        recusar();
      }
      aviso.remove();
    });
    document.body.appendChild(aviso);
  }
  function linkPreferencias() {
    var rodape = document.querySelector('.footer-bottom');
    if (!rodape || rodape.querySelector('.cookies-link')) return;
    var botao = document.createElement('button');
    botao.type = 'button';
    botao.className = 'cookies-link';
    botao.textContent = 'Preferências de cookies';
    botao.addEventListener('click', mostrarAviso);
    rodape.appendChild(botao);
  }

  // Abrir o site com ?naocontar=1 tira este navegador da contagem (para a equipe).
  if (new URLSearchParams(location.search).get('naocontar')) {
    recusar();
    var ok = document.createElement('div');
    ok.className = 'cookies-aviso cookies-nota';
    ok.innerHTML = '<p>Pronto: as visitas deste navegador não serão contadas.</p>';
    document.body.appendChild(ok);
    setTimeout(function () { ok.remove(); }, 6000);
    return;
  }

  var escolha = ler('eco_ok');
  if (escolha === 'sim') { comecar(); linkPreferencias(); return; }
  if (escolha === 'nao') { linkPreferencias(); return; }
  if (navigator.globalPrivacyControl) return;

  function seAtivo(estado) {
    if (estado !== '1') return;
    linkPreferencias();
    mostrarAviso();
  }
  var estado = lembrar('eco_st');
  if (estado !== null) { seAtivo(estado); return; }
  enviar({ a: 'status' }).then(function (r) {
    var novo = r && r.ativo ? '1' : '0';
    guardar('eco_st', novo);
    seAtivo(novo);
  });
})();
