/**
 * Modo sazonal de dezembro em Curitiba:
 * Chuva fina de verão de fim de tarde nas laterais da tela (traços muito leves,
 * quase transparentes, respeitando prefers-reduced-motion e sem atrapalhar a leitura).
 */
(function () {
  var body = document.body;
  if (!body || !body.classList.contains('vc-natal')) {
    return;
  }

  var html = document.documentElement;
  var storageKey = 'vc-natal-rain-paused';
  var rainToggle = document.querySelector('[data-natal-snow-toggle]');
  var canvas = document.getElementById('natal-snow-canvas');
  var ctx = canvas ? canvas.getContext('2d') : null;
  var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Alterna os padrões do varal de pisca-pisca a cada 5,6s (como um controlador real) */
  var varal = document.querySelector('.varal.varal--topo');
  if (varal && !prefersReduced) {
    var padroes = ['pares', 'onda', 'trios', 'blocos'];
    var idxPadrao = 0;
    varal.setAttribute('data-padrao', padroes[0]);
    window.setInterval(function () {
      idxPadrao = (idxPadrao + 1) % padroes.length;
      varal.setAttribute('data-padrao', padroes[idxPadrao]);
    }, 5600);
  }

  function isRainPaused() {
    return body.classList.contains('vc-natal-snow-paused');
  }

  function syncRainToggle() {
    if (!rainToggle) {
      return;
    }
    var paused = isRainPaused();
    rainToggle.setAttribute('aria-pressed', String(!paused));
    rainToggle.setAttribute('title', paused ? 'Ativar chuva' : 'Pausar chuva');
    rainToggle.setAttribute('aria-label', paused ? 'Ativar chuva' : 'Pausar chuva');
  }

  if (prefersReduced) {
    body.classList.add('vc-natal-snow-paused');
  } else {
    try {
      if (localStorage.getItem(storageKey) === '1') {
        body.classList.add('vc-natal-snow-paused');
      }
    } catch (e) {}
  }

  if (rainToggle) {
    rainToggle.addEventListener('click', function () {
      body.classList.toggle('vc-natal-snow-paused');
      try {
        localStorage.setItem(storageKey, isRainPaused() ? '1' : '0');
      } catch (e) {}
      syncRainToggle();
    });
  }

  syncRainToggle();

  if (!canvas || !ctx) {
    return;
  }

  var width = 0;
  var height = 0;
  var drops = [];

  function resizeCanvas() {
    width = canvas.width = window.innerWidth;
    height = canvas.height = window.innerHeight;
  }

  function pickDropX() {
    /* No desktop, concentra a garoa fina nas margens laterais fora da coluna de leitura (700px). */
    var contentHalf = 370;
    var sideSpace = (width - contentHalf * 2) / 2;

    if (sideSpace > 40) {
      return Math.random() < 0.5
        ? Math.random() * sideSpace
        : width - Math.random() * sideSpace;
    }

    /* No mobile, fica apenas nas bordas extremas (14% de cada lado) para manter o texto 100% limpo. */
    var edge = width * 0.14;
    return Math.random() < 0.5
      ? Math.random() * edge
      : width - Math.random() * edge;
  }

  function createDrop(randomY) {
    var isMobile = width < 768;
    return {
      x: pickDropX(),
      y: randomY ? Math.random() * height : -(12 + Math.random() * 40),
      len: isMobile ? (9 + Math.random() * 7) : (11 + Math.random() * 10),
      speedY: isMobile ? (3.2 + Math.random() * 1.8) : (3.8 + Math.random() * 2.2),
      driftX: -(0.6 + Math.random() * 0.45),
      alpha: isMobile ? (0.09 + Math.random() * 0.08) : (0.11 + Math.random() * 0.12)
    };
  }

  function initDrops() {
    drops = [];
    var isMobile = width < 768;
    var count = isMobile ? 14 : 34;
    for (var i = 0; i < count; i++) {
      drops.push(createDrop(true));
    }
  }

  resizeCanvas();
  initDrops();
  window.addEventListener('resize', function () {
    resizeCanvas();
    initDrops();
  });

  function tick() {
    ctx.clearRect(0, 0, width, height);

    if (!isRainPaused()) {
      var isDark = html.dataset.theme === 'dark';
      var rgb = isDark ? '148, 178, 224' : '90, 118, 156';
      var leftSafe = Math.max(0, (width - 740) / 2);
      var rightSafe = width - leftSafe;

      ctx.lineWidth = 1;
      ctx.lineCap = 'round';

      for (var i = 0; i < drops.length; i++) {
        var d = drops[i];
        d.y += d.speedY;
        d.x += d.driftX;

        if (d.y > height + d.len || d.x < -10) {
          drops[i] = createDrop(false);
          d = drops[i];
        }

        var overText = (leftSafe > 36)
          ? (d.x > leftSafe && d.x < rightSafe)
          : (d.x > width * 0.16 && d.x < width * 0.84);

        if (overText) {
          continue;
        }

        ctx.beginPath();
        ctx.moveTo(d.x, d.y);
        ctx.lineTo(d.x + d.driftX * 3.2, d.y + d.len);
        ctx.strokeStyle = 'rgba(' + rgb + ', ' + d.alpha.toFixed(3) + ')';
        ctx.stroke();
      }
    }

    window.requestAnimationFrame(tick);
  }

  window.requestAnimationFrame(tick);
})();
