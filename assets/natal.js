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

  function initFlakes() {
    flakes = [];
    var count = window.innerWidth < 680 ? 22 : 34;
    for (var i = 0; i < count; i++) {
      flakes.push({
        x: Math.random() * width,
        y: Math.random() * height,
        r: 1.4 + Math.random() * 2.4,
        speedY: 0.35 + Math.random() * 0.65,
        drift: 0.3 + Math.random() * 0.6,
        phase: Math.random() * Math.PI * 2,
        alpha: 0.35 + Math.random() * 0.45
      });
    }
  }

  resizeCanvas();
  initFlakes();
  window.addEventListener('resize', resizeCanvas);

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

    /* 2. Neve suave no Canvas */
    if (ctx) {
      ctx.clearRect(0, 0, width, height);
      if (!isSnowPaused()) {
        var isDark = html.dataset.theme === 'dark';
        var rgb = isDark ? '235, 246, 242' : '110, 148, 172';

        for (var i = 0; i < flakes.length; i++) {
          var f = flakes[i];
          f.y += f.speedY;
          f.x += Math.sin(t * 0.8 + f.phase) * f.drift;

          if (f.y > height + 6) {
            f.y = -6;
            f.x = Math.random() * width;
          }
          if (f.x > width + 6) {
            f.x = -6;
          }
          if (f.x < -6) {
            f.x = width + 6;
          }

          ctx.beginPath();
          ctx.arc(f.x, f.y, f.r, 0, Math.PI * 2);
          ctx.fillStyle = 'rgba(' + rgb + ', ' + f.alpha.toFixed(2) + ')';
          ctx.fill();
        }
      }
    }

    window.requestAnimationFrame(tick);
  }

  window.requestAnimationFrame(tick);
})();
