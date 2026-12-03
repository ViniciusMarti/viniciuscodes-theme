/**
 * Modo sazonal de Natal — animações leves (luzinhas no header + neve em Canvas).
 * Carregado exclusivamente quando VC_MODO_NATAL está ativo em functions.php.
 */
(function () {
  var body = document.body;
  if (!body || !body.classList.contains('vc-natal')) {
    return;
  }

  var html = document.documentElement;
  var storageKey = 'vc-natal-snow-paused';
  var snowToggle = document.querySelector('[data-natal-snow-toggle]');
  var canvas = document.getElementById('natal-snow-canvas');
  var ctx = canvas ? canvas.getContext('2d') : null;
  var bulbs = Array.prototype.slice.call(document.querySelectorAll('.natal-garland .natal-bulb'));

  function isSnowPaused() {
    return body.classList.contains('vc-natal-snow-paused');
  }

  function syncSnowToggle() {
    if (!snowToggle) {
      return;
    }
    var paused = isSnowPaused();
    snowToggle.setAttribute('aria-pressed', String(!paused));
    snowToggle.setAttribute('title', paused ? 'Ativar neve' : 'Pausar neve');
    snowToggle.setAttribute('aria-label', paused ? 'Ativar neve' : 'Pausar neve');
  }

  try {
    if (localStorage.getItem(storageKey) === '1') {
      body.classList.add('vc-natal-snow-paused');
    }
  } catch (e) {
    /* armazenamento indisponível: segue com neve ativa */
  }

  if (snowToggle) {
    snowToggle.addEventListener('click', function () {
      body.classList.toggle('vc-natal-snow-paused');
      try {
        localStorage.setItem(storageKey, isSnowPaused() ? '1' : '0');
      } catch (e) {
        /* ignora erro de armazenamento */
      }
      syncSnowToggle();
    });
  }

  syncSnowToggle();

  var width = 0;
  var height = 0;
  var flakes = [];

  function resizeCanvas() {
    if (!canvas) {
      return;
    }
    width = canvas.width = window.innerWidth;
    height = canvas.height = window.innerHeight;
  }

  function pickFlakeX() {
    /* No desktop, prioriza as margens laterais fora da coluna central de leitura (680px). */
    var contentHalf = 360;
    var sideSpace = (width - contentHalf * 2) / 2;

    if (sideSpace > 48 && Math.random() < 0.88) {
      return Math.random() < 0.5
        ? Math.random() * sideSpace
        : width - Math.random() * sideSpace;
    }

    /* Em telas estreitas (mobile), prioriza as bordas esquerda/direita (22% cada lado). */
    if (sideSpace <= 48 && Math.random() < 0.75) {
      var edge = width * 0.22;
      return Math.random() < 0.5
        ? Math.random() * edge
        : width - Math.random() * edge;
    }

    return Math.random() * width;
  }

  function initFlakes() {
    flakes = [];
    var isMobile = width < 768;
    var count = isMobile ? 14 : 26;
    for (var i = 0; i < count; i++) {
      flakes.push({
        x: pickFlakeX(),
        y: Math.random() * height,
        r: isMobile ? (1.0 + Math.random() * 1.4) : (1.2 + Math.random() * 1.8),
        speedY: 0.25 + Math.random() * 0.48,
        drift: 0.18 + Math.random() * 0.38,
        phase: Math.random() * Math.PI * 2,
        alpha: isMobile ? (0.18 + Math.random() * 0.22) : (0.28 + Math.random() * 0.34)
      });
    }
  }

  resizeCanvas();
  initFlakes();
  window.addEventListener('resize', function () {
    resizeCanvas();
    initFlakes();
  });

  function tick(now) {
    var t = now * 0.001;

    /* 1. Piscar leve e quente das luzinhas no header */
    for (var b = 0; b < bulbs.length; b++) {
      var wave = 0.5 + 0.5 * Math.sin(t * 1.9 + b * 1.15);
      var opacity = 0.35 + wave * 0.65;
      var glow = 1 + wave * 5;
      bulbs[b].setAttribute('opacity', opacity.toFixed(2));
      bulbs[b].style.filter = 'drop-shadow(0 0 ' + glow.toFixed(1) + 'px var(--natal-bulb-glow))';
    }

    /* 2. Neve suave no Canvas (atenuada sobre a coluna central de leitura) */
    if (ctx) {
      ctx.clearRect(0, 0, width, height);
      if (!isSnowPaused()) {
        var isDark = html.dataset.theme === 'dark';
        var rgb = isDark ? '235, 246, 242' : '110, 148, 172';
        var leftSafe = Math.max(0, (width - 720) / 2);
        var rightSafe = width - leftSafe;

        for (var i = 0; i < flakes.length; i++) {
          var f = flakes[i];
          f.y += f.speedY;
          f.x += Math.sin(t * 0.7 + f.phase) * f.drift;

          if (f.y > height + 6) {
            f.y = -6;
            f.x = pickFlakeX();
          }
          if (f.x > width + 6) {
            f.x = -6;
          }
          if (f.x < -6) {
            f.x = width + 6;
          }

          /* Reduz drasticamente a opacidade se o floco passar sobre a área de leitura */
          var overText = (leftSafe > 30)
            ? (f.x > leftSafe && f.x < rightSafe)
            : (f.x > width * 0.22 && f.x < width * 0.78);
          var finalAlpha = overText ? f.alpha * 0.22 : f.alpha;

          ctx.beginPath();
          ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
          ctx.fillStyle = 'rgba(' + rgb + ', ' + finalAlpha.toFixed(2) + ')';
          ctx.fill();
        }
      }
    }

    window.requestAnimationFrame(tick);
  }

  window.requestAnimationFrame(tick);
})();
