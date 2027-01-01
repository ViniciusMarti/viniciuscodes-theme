/**
 * Comportamentos essenciais do blog (viniciuscodes)
 * 1. Alternador de tema claro / escuro
 * 2. Player leve do YouTube (click-to-load)
 * 3. Menu mobile
 * 4. Filtros e busca da estante (/leituras/)
 * 5. Eventos GA4 essenciais (links externos e afiliados)
 */
(function () {
	'use strict';

	var raiz = document.documentElement;

	/* ---------------------------------------------------------------- tema */
	var botaoDoTema = document.querySelector('[data-theme-toggle]');

	var temaEfetivo = function () {
		if (raiz.dataset.theme === 'dark' || raiz.dataset.theme === 'light') {
			return raiz.dataset.theme;
		}
		return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
	};

	var anunciarTema = function () {
		var temaAtual = temaEfetivo();
		if (botaoDoTema) {
			botaoDoTema.setAttribute('aria-checked', temaAtual === 'dark' ? 'true' : 'false');
		}
	};

	if (botaoDoTema) {
		anunciarTema();

		if (window.matchMedia) {
			var mediaQueryEscuro = window.matchMedia('(prefers-color-scheme: dark)');
			var atualizarTemaDoSistema = function (e) {
				var escolhaSalva = null;
				try {
					escolhaSalva = localStorage.getItem('vco-theme-override');
				} catch (err) {}

				if (!escolhaSalva) {
					raiz.dataset.theme = e.matches ? 'dark' : 'light';
					anunciarTema();
				}
			};

			if (typeof mediaQueryEscuro.addEventListener === 'function') {
				mediaQueryEscuro.addEventListener('change', atualizarTemaDoSistema);
			} else if (typeof mediaQueryEscuro.addListener === 'function') {
				mediaQueryEscuro.addListener(atualizarTemaDoSistema);
			}
		}

		botaoDoTema.addEventListener('click', function () {
			var proximo = temaEfetivo() === 'dark' ? 'light' : 'dark';
			raiz.dataset.theme = proximo;
			anunciarTema();
			try {
				var temaSistema = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
				if (proximo === temaSistema) {
					localStorage.removeItem('vco-theme-override');
				} else {
					localStorage.setItem('vco-theme-override', proximo);
				}
			} catch (e) {}
		});
	}

	/* --------------------------------------------------------- menu mobile */
	var masthead = document.querySelector('[data-masthead]');
	var menuToggle = document.querySelector('[data-menu-toggle]');
	var mobileNav = document.querySelector('[data-mobile-nav]');
	var menuBackdrop = document.querySelector('[data-menu-backdrop]');

	if (masthead && menuToggle && mobileNav) {
		var fecharMenu = function (devolverFoco) {
			masthead.classList.remove('is-menu-open');
			if (menuBackdrop) {
				menuBackdrop.classList.remove('is-open');
			}
			menuToggle.setAttribute('aria-expanded', 'false');
			menuToggle.setAttribute('aria-label', 'abrir menu');
			if (devolverFoco) {
				menuToggle.focus();
			}
		};

		var abrirMenu = function () {
			masthead.classList.add('is-menu-open');
			if (menuBackdrop) {
				menuBackdrop.classList.add('is-open');
			}
			menuToggle.setAttribute('aria-expanded', 'true');
			menuToggle.setAttribute('aria-label', 'fechar menu');
			var primeiroLink = mobileNav.querySelector('a');
			if (primeiroLink) {
				primeiroLink.focus();
			}
		};

		menuToggle.addEventListener('click', function () {
			if (masthead.classList.contains('is-menu-open')) {
				fecharMenu(false);
			} else {
				abrirMenu();
			}
		});

		if (menuBackdrop) {
			menuBackdrop.addEventListener('click', function () {
				fecharMenu(false);
			});
		}

		mobileNav.querySelectorAll('a').forEach(function (link) {
			link.addEventListener('click', function () {
				fecharMenu(false);
			});
		});

		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && masthead.classList.contains('is-menu-open')) {
				fecharMenu(true);
			}
		});

		window.addEventListener('resize', function () {
			if (window.innerWidth > 768 && masthead.classList.contains('is-menu-open')) {
				fecharMenu(false);
			}
		});
	}

	/* ------------------------------------------- fechar dropdown "mais" fora e via Escape */
	document.addEventListener('click', function (ev) {
		document.querySelectorAll('details.topics-dropdown-details[open]').forEach(function (det) {
			if (!det.contains(ev.target)) {
				det.removeAttribute('open');
			}
		});
	});

	document.addEventListener('keydown', function (ev) {
		if (ev.key === 'Escape') {
			document.querySelectorAll('details.topics-dropdown-details[open]').forEach(function (det) {
				det.removeAttribute('open');
				var summary = det.querySelector('summary');
				if (summary) {
					summary.focus();
				}
			});
		}
	});

	/* ---------------------------- barra de temas Priority+ (mais so sem espaco) */
	var topicsBar = document.querySelector('[data-topics-bar]');
	if (topicsBar) {
		var topicItems = Array.prototype.slice.call(topicsBar.querySelectorAll('[data-topic-item]'));
		var moreDetails = topicsBar.querySelector('[data-topics-more]');
		var moreMenu = topicsBar.querySelector('[data-topics-more-menu]');

		var ajustarBarraDeTemas = function () {
			if (!moreDetails || !moreMenu || !topicItems.length) {
				return;
			}

			// No mobile (<= 680px), a barra usa scroll horizontal com todos os temas visiveis.
			if (window.innerWidth <= 680) {
				topicItems.forEach(function (el) {
					el.hidden = false;
				});
				moreDetails.hidden = true;
				moreDetails.removeAttribute('open');
				return;
			}

			// 1. Revela todos os itens para medir larguras reais.
			moreDetails.removeAttribute('open');
			moreDetails.hidden = true;
			topicItems.forEach(function (el) {
				el.hidden = false;
			});

			var cs = window.getComputedStyle(topicsBar);
			var padX = (parseFloat(cs.paddingLeft) || 0) + (parseFloat(cs.paddingRight) || 0);
			var gap = parseFloat(cs.columnGap || cs.gap) || 16;
			var disponivel = topicsBar.clientWidth - padX;

			var blogmasEl = topicsBar.querySelector('.topics-bar__item--blogmas');
			if (blogmasEl && blogmasEl.offsetWidth > 0) {
				disponivel -= (blogmasEl.offsetWidth + gap);
			}

			var larguras = topicItems.map(function (el) {
				return el.offsetWidth;
			});

			var totalSemMais = larguras.reduce(function (acc, w, idx) {
				return acc + w + (idx > 0 ? gap : 0);
			}, 0);

			// Se todos cabem na linha, nao exibe o botao "mais".
			if (totalSemMais <= disponivel) {
				moreMenu.innerHTML = '';
				moreDetails.hidden = true;
				return;
			}

			// Mede a largura do botao "mais" para reservar espaco exato.
			moreDetails.hidden = false;
			var larguraMais = moreDetails.offsetWidth || 72;
			var limite = disponivel - larguraMais - gap;

			var usado = 0;
			var ocultos = [];

			topicItems.forEach(function (el, idx) {
				var w = larguras[idx];
				var custo = (usado > 0 ? gap : 0) + w;
				if (usado + custo <= limite) {
					usado += custo;
					el.hidden = false;
				} else {
					el.hidden = true;
					ocultos.push(el);
				}
			});

			if (!ocultos.length) {
				moreDetails.hidden = true;
				moreMenu.innerHTML = '';
				return;
			}

			moreMenu.innerHTML = '';
			ocultos.forEach(function (el) {
				var a = document.createElement('a');
				a.className = 'topics-dropdown-item';
				a.href = el.getAttribute('href') || '#';

				var left = document.createElement('span');
				left.className = 'topics-dropdown-item__left';
				left.textContent = el.textContent.trim();

				var count = document.createElement('span');
				count.className = 'topics-dropdown-item__count';
				count.textContent = el.getAttribute('data-topic-count') || '';

				a.appendChild(left);
				a.appendChild(count);
				moreMenu.appendChild(a);
			});

			moreDetails.hidden = false;
		};

		ajustarBarraDeTemas();
		if (document.fonts && document.fonts.ready) {
			document.fonts.ready.then(ajustarBarraDeTemas);
		}

		var resizeTimer = 0;
		window.addEventListener('resize', function () {
			window.clearTimeout(resizeTimer);
			resizeTimer = window.setTimeout(ajustarBarraDeTemas, 80);
		});
	}

	/* ------------------------------------------- filtros da estante (/leituras/) */
	var raizLeituras = document.querySelector('[data-readings-root]');

	if (raizLeituras) {
		raizLeituras.addEventListener('click', function (ev) {
			var btn = ev.target && ev.target.closest ? ev.target.closest('[data-synopsis-toggle]') : null;
			if (!btn) {
				return;
			}
			var box = btn.closest('[data-reading-synopsis]');
			if (!box) {
				return;
			}
			var curto = box.querySelector('.reading-synopsis__short');
			var completo = box.querySelector('.reading-synopsis__full');
			if (!curto || !completo) {
				return;
			}
			var expandir = completo.hidden;
			curto.hidden = expandir;
			completo.hidden = !expandir;
			btn.textContent = expandir ? 'ler menos' : 'ler mais';
			btn.setAttribute('aria-expanded', expandir ? 'true' : 'false');
		});

		var abasLeituras = raizLeituras.querySelectorAll('[data-reading-filter]');
		var secoesLeituras = raizLeituras.querySelectorAll('[data-reading-section]');
		var campoBuscaLeituras = raizLeituras.querySelector('[data-reading-search]');
		var avisoVazioLeituras = raizLeituras.querySelector('[data-reading-empty]');
		var statusLeituras = raizLeituras.querySelector('[data-reading-status]');
		var filtroAtivo = 'todos';

		var normalizarTexto = function (str) {
			if (!str) {
				return '';
			}
			var s = str.toLowerCase();
			if (typeof s.normalize === 'function') {
				s = s.normalize('NFD').replace(/[\u0300-\u036f]/g, '');
			}
			return s.trim();
		};

		var aplicarFiltrosLeituras = function () {
			var termo = campoBuscaLeituras ? normalizarTexto(campoBuscaLeituras.value) : '';
			var totalVisiveis = 0;

			secoesLeituras.forEach(function (secao) {
				var tipoSecao = secao.getAttribute('data-reading-section');
				var secaoPermitida = filtroAtivo === 'todos' || filtroAtivo === tipoSecao;

				if (!secaoPermitida) {
					secao.hidden = true;
					return;
				}

				var itens = secao.querySelectorAll('[data-reading-item]');
				var visiveisNaSecao = 0;

				itens.forEach(function (item) {
					var alvo = normalizarTexto(item.getAttribute('data-reading-query') || '');
					var bateu = termo === '' || alvo.indexOf(termo) !== -1;
					item.hidden = !bateu;
					if (bateu) {
						visiveisNaSecao++;
						totalVisiveis++;
					}
				});

				secao.hidden = visiveisNaSecao === 0;
			});

			if (avisoVazioLeituras) {
				avisoVazioLeituras.hidden = totalVisiveis > 0;
			}

			if (statusLeituras) {
				statusLeituras.textContent = totalVisiveis > 0
					? totalVisiveis + (totalVisiveis === 1 ? ' livro exibido.' : ' livros exibidos.')
					: 'Nenhum livro encontrado com esse filtro ou termo de busca.';
			}
		};

		abasLeituras.forEach(function (aba) {
			aba.addEventListener('click', function () {
				filtroAtivo = aba.getAttribute('data-reading-filter') || 'todos';
				abasLeituras.forEach(function (outra) {
					var ativa = outra === aba;
					outra.classList.toggle('is-active', ativa);
					outra.setAttribute('aria-pressed', ativa ? 'true' : 'false');
				});
				aplicarFiltrosLeituras();
			});
		});

		if (campoBuscaLeituras) {
			campoBuscaLeituras.addEventListener('input', aplicarFiltrosLeituras);
		}
	}

	/* ------------------------------------------------- barra de compartilhar */
	document.querySelectorAll('.compartilhe').forEach(function (sec) {
		var btnCopiar = sec.querySelector('.compartilhe__copiar');
		if (btnCopiar) {
			var rotulo = btnCopiar.querySelector('.compartilhe__rotulo');
			var timerCopia = 0;

			btnCopiar.addEventListener('click', function () {
				var url = btnCopiar.getAttribute('data-url') || window.location.href;
				var confirmar = function () {
					btnCopiar.classList.add('is-copied');
					if (rotulo) {
						rotulo.textContent = 'copiado!';
					}
					window.clearTimeout(timerCopia);
					timerCopia = window.setTimeout(function () {
						btnCopiar.classList.remove('is-copied');
						if (rotulo) {
							rotulo.textContent = 'copiar link';
						}
					}, 2500);
				};

				if (navigator.clipboard && navigator.clipboard.writeText) {
					navigator.clipboard.writeText(url).then(confirmar).catch(function () {});
				}
			});
		}

		var itemNativo = sec.querySelector('.compartilhe__nativo-item');
		var btnNativo = sec.querySelector('.compartilhe__nativo');
		if (itemNativo && btnNativo && typeof navigator.share === 'function') {
			itemNativo.hidden = false;
			btnNativo.addEventListener('click', function () {
				navigator.share({
					title: btnNativo.getAttribute('data-titulo') || document.title,
					url: btnNativo.getAttribute('data-url') || window.location.href
				}).catch(function () {});
			});
		}
	});

	/* --------------------------------------------------------- eventos GA4 */
	document.addEventListener('click', function (ev) {
		if (typeof window.gtag !== 'function') {
			return;
		}
		var alvo = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
		if (!alvo) {
			return;
		}

		var host = '';
		try {
			host = new URL(alvo.href, window.location.origin).hostname.toLowerCase();
		} catch (e) {}

		if (!host || host === window.location.hostname.toLowerCase()) {
			return;
		}

		var pagina = window.location.pathname;
		var texto = (alvo.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 80);

		if (host.indexOf('amazon.') !== -1 || host === 'amzn.to') {
			window.gtag('event', 'clique_afiliado_amazon', { texto: texto, destino: alvo.href, pagina: pagina });
		} else {
			window.gtag('event', 'clique_link_externo', { dominio: host, texto: texto, destino: alvo.href, pagina: pagina });
		}
	}, { passive: true });

	/* ------------------------------------------- comparador antes / depois */
	var comparadores = document.querySelectorAll('[data-vc-compare]');
	comparadores.forEach(function (bloco) {
		var range = bloco.querySelector('.vc-compare__range');
		if (!range) {
			return;
		}

		var atualizar = function (valor) {
			var pct = Math.max(0, Math.min(100, Number(valor)));
			bloco.style.setProperty('--vc-pos', pct + '%');
			bloco.classList.toggle('is-hide-before', pct < 14);
			bloco.classList.toggle('is-hide-after', pct > 86);
		};

		atualizar(bloco.getAttribute('data-start') || range.value || 50);

		range.addEventListener('input', function () {
			atualizar(range.value);
		});
		range.addEventListener('change', function () {
			atualizar(range.value);
		});
	});
})();
