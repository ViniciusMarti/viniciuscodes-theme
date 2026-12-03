/**
 * Interações leves da página /blogmas/ (legenda no calendário + ordenação da lista).
 */
(function () {
  var root = document.querySelector('[data-page="blogmas"]');
  if (!root) {
    return;
  }

  var hintOutput = root.querySelector('[data-blogmas-hint-output]');
  var dayLinks = root.querySelectorAll('[data-blogmas-hint]');

  if (hintOutput && dayLinks.length) {
    for (var i = 0; i < dayLinks.length; i++) {
      (function (el) {
        var text = el.getAttribute('data-blogmas-hint');
        el.addEventListener('mouseenter', function () {
          hintOutput.textContent = text;
        });
        el.addEventListener('focus', function () {
          hintOutput.textContent = text;
        });
      })(dayLinks[i]);
    }
  }

  var feed = root.querySelector('[data-blogmas-feed]');
  var sortBtns = root.querySelectorAll('[data-blogmas-sort]');

  if (feed && sortBtns.length) {
    for (var s = 0; s < sortBtns.length; s++) {
      sortBtns[s].addEventListener('click', function () {
        var dir = this.getAttribute('data-blogmas-sort');
        var items = Array.prototype.slice.call(feed.querySelectorAll('.substack-feed__item'));

        items.sort(function (a, b) {
          var ta = parseInt(a.getAttribute('data-blogmas-ts') || '0', 10);
          var tb = parseInt(b.getAttribute('data-blogmas-ts') || '0', 10);
          return dir === 'asc' ? ta - tb : tb - ta;
        });

        for (var k = 0; k < items.length; k++) {
          feed.appendChild(items[k]);
        }

        for (var j = 0; j < sortBtns.length; j++) {
          sortBtns[j].classList.toggle('is-active', sortBtns[j] === this);
        }
      });
    }
  }
})();
