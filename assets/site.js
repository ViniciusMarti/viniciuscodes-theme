/**
 * Comportamentos essenciais do site (viniciuscodes)
 * 1. Alternador de tema claro / escuro
 * 2. Voltar ao topo
 * 3. Compartilhamento nativo e cópia de link
 */
(function () {
	'use strict';

	var raiz = document.documentElement;

	/* ---------------------------------------------------------------- tema */
	var botaoDoTema = document.querySelector('[data-theme-toggle]');

	var anunciarTema = function () {
		var temaAtual = raiz.dataset.theme;
		if (botaoDoTema) {
			botaoDoTema.setAttribute('aria-checked', temaAtual === 'dark' ? 'true' : 'false');
			botaoDoTema.setAttribute('aria-label', temaAtual === 'dark' ? 'tema claro' : 'tema escuro');
		}

		var notByAiImg = document.querySelector('.not-by-ai-img');
		if (notByAiImg) {
			var novoSrc = temaAtual === 'dark'
				? notByAiImg.getAttribute('data-dark-src')
				: notByAiImg.getAttribute('data-light-src');
			if (novoSrc && notByAiImg.getAttribute('src') !== novoSrc) {
				notByAiImg.setAttribute('src', novoSrc);
			}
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
			var proximo = raiz.dataset.theme === 'dark' ? 'light' : 'dark';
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



	/* --------------------------------------------------------- compartilhar */
	var ytLiteBoxes = document.querySelectorAll('.vc-yt-lite[data-yt-id]');
	ytLiteBoxes.forEach(function (box) {
		box.addEventListener('click', function () {
			var vid = box.getAttribute('data-yt-id');
			if (!vid || box.querySelector('iframe')) {
				return;
			}
			var iframe = document.createElement('iframe');
			iframe.className = 'vc-yt-lite__iframe';
			iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(vid) + '?autoplay=1&rel=0';
			iframe.title = box.getAttribute('data-yt-title') || 'Vídeo do YouTube';
			iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
			iframe.allowFullscreen = true;
			box.innerHTML = '';
			box.appendChild(iframe);
		});
	});

	var blocosDeCompartilhar = document.querySelectorAll('[data-post-share]');

	blocosDeCompartilhar.forEach(function (blocoDeCompartilhar) {
		var urlDoTexto = blocoDeCompartilhar.getAttribute('data-url') || window.location.href;
		var tituloDoTexto = blocoDeCompartilhar.getAttribute('data-title') || document.title;
		var areaDeStatus = blocoDeCompartilhar.querySelector('[data-share-status]');
		var botaoNativo = blocoDeCompartilhar.querySelector('[data-share-native]');
		var botaoCopiar = blocoDeCompartilhar.querySelector('[data-share-copy]');
		var relogioDoAviso = 0;

		var avisar = function (mensagem) {
			if (!areaDeStatus) {
				return;
			}
			areaDeStatus.textContent = mensagem;
			window.clearTimeout(relogioDoAviso);
			relogioDoAviso = window.setTimeout(function () {
				areaDeStatus.textContent = '';
			}, 4000);
		};

		if (botaoNativo && typeof navigator.share === 'function') {
			botaoNativo.hidden = false;
			botaoNativo.addEventListener('click', function () {
				navigator.share({ title: tituloDoTexto, url: urlDoTexto }).catch(function (erro) {
					if (erro && erro.name !== 'AbortError') {
						avisar('não foi possível compartilhar');
					}
				});
			});
		}

		if (botaoCopiar) {
			botaoCopiar.hidden = false;
			botaoCopiar.addEventListener('click', function () {
				if (!navigator.clipboard) {
					avisar('não deu para copiar o endereço');
					return;
				}
				navigator.clipboard.writeText(urlDoTexto).then(
					function () {
						avisar('endereço copiado!');
					},
					function () {
						avisar('não deu para copiar o endereço');
					}
				);
			});
		}
	});

		/* ----------------------------------------------------------- curtidas / upvote */
	var upvoteButtons = document.querySelectorAll('[data-upvote-id]');

	upvoteButtons.forEach(function (btn) {
		var postId = btn.getAttribute('data-upvote-id');
		if (!postId) {
			return;
		}

		var labelEl = btn.querySelector('.upvote-label');
		var jaCurtiu = false;
		try {
			jaCurtiu = '1' === localStorage.getItem('vco-upvote-' + postId);
		} catch (e) {}

		if (jaCurtiu) {
			btn.classList.add('upvoted');
			if (labelEl) {
				labelEl.textContent = 'curtido';
			}
		}

		btn.addEventListener('click', function (e) {
			e.preventDefault();
			if (btn.classList.contains('upvoted')) {
				return;
			}

			var mesmosBotoes = document.querySelectorAll('[data-upvote-id="' + postId + '"]');
			mesmosBotoes.forEach(function (b) {
				b.classList.add('upvoted');
				var lbl = b.querySelector('.upvote-label');
				if (lbl) {
					lbl.textContent = 'curtido';
				}
			});

			try {
				localStorage.setItem('vco-upvote-' + postId, '1');
			} catch (e) {}

			fetch('/wp-json/vinicius/v1/curtir/' + postId, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json'
				}
			})
				.then(function (res) {
					return res.json();
				})
				.then(function (dados) {
					if (dados && typeof dados.curtidas !== 'undefined') {
						mesmosBotoes.forEach(function (b) {
							var countEl = b.querySelector('.upvote-count');
							if (countEl) {
								countEl.textContent = dados.curtidas;
							}
						});
					}
				})
				.catch(function () {});
		});
	});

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

	/* ------------------------------------------------- barra de progresso */
	var barraProgresso = document.querySelector('[data-reading-progress]');

	if (barraProgresso) {
		var pendente = false;
		var atualizarProgresso = function () {
			pendente = false;
			var total = document.documentElement.scrollHeight - window.innerHeight;
			var ratio = total > 0 ? Math.min(1, Math.max(0, window.scrollY / total)) : 0;
			barraProgresso.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
		};

		window.addEventListener(
			'scroll',
			function () {
				if (!pendente) {
					pendente = true;
					window.requestAnimationFrame(atualizarProgresso);
				}
			},
			{ passive: true }
		);
		atualizarProgresso();
	}

	/* ------------------------------------------- filtros da estante (/leituras/) */
	/* =========================================================================
	   CURTIR COMENTÁRIOS
	   ========================================================================= */
	var botoesCurtirComentario = document.querySelectorAll('[data-comment-like-id]');

	if (botoesCurtirComentario.length) {
		botoesCurtirComentario.forEach(function (btn) {
			var commentId = btn.getAttribute('data-comment-like-id');
			if (!commentId) {
				return;
			}

			var chave = 'vc_comment_liked_' + commentId;
			var jaCurtiu = false;
			try {
				jaCurtiu = localStorage.getItem(chave) === '1';
			} catch (e) {
				jaCurtiu = false;
			}

			if (jaCurtiu) {
				btn.classList.add('is-liked');
				btn.setAttribute('aria-pressed', 'true');
			}

			btn.addEventListener('click', function () {
				if (btn.classList.contains('is-liked') || btn.disabled) {
					return;
				}
				btn.disabled = true;

				var headers = {
					'Content-Type': 'application/json'
				};
				if (window.vcSiteAuth && window.vcSiteAuth.nonce) {
					headers['X-WP-Nonce'] = window.vcSiteAuth.nonce;
				}

				fetch('/wp-json/vinicius/v1/curtir-comentario/' + commentId, {
					method: 'POST',
					credentials: 'same-origin',
					headers: headers
				})
					.then(function (res) {
						return res.json();
					})
					.then(function (dados) {
						if (dados && typeof dados.curtidas !== 'undefined') {
							var countEl = btn.querySelector('.post-comment__like-count');
							if (countEl) {
								countEl.textContent = String(dados.curtidas);
								countEl.hidden = dados.curtidas <= 0;
							}
							btn.classList.add('is-liked');
							btn.setAttribute('aria-pressed', 'true');
							btn.setAttribute('aria-label', 'Comentário curtido (' + dados.curtidas + ')');
							try {
								localStorage.setItem(chave, '1');
							} catch (e) {
								/* ignora erro de armazenamento */
							}
						}
					})
					.finally(function () {
						btn.disabled = false;
					});
			});
		});
	}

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
		};

		abasLeituras.forEach(function (aba) {
			aba.addEventListener('click', function () {
				filtroAtivo = aba.getAttribute('data-reading-filter') || 'todos';
				abasLeituras.forEach(function (outra) {
					var ativa = outra === aba;
					outra.classList.toggle('is-active', ativa);
					outra.setAttribute('aria-selected', ativa ? 'true' : 'false');
				});
				aplicarFiltrosLeituras();
			});
		});

		if (campoBuscaLeituras) {
			campoBuscaLeituras.addEventListener('input', aplicarFiltrosLeituras);
		}
	}

	/* =========================================================================
	   WEBMCP: FERRAMENTAS PARA AGENTES NO NAVEGADOR (navigator.modelContext)
	   ========================================================================= */
	if (typeof navigator !== 'undefined' && navigator.modelContext && typeof navigator.modelContext.registerTool === 'function') {
		try {
			navigator.modelContext.registerTool({
				name: 'search_posts',
				description: 'Busca artigos publicados no blog viniciuscodes.com.br por palavra-chave.',
				inputSchema: {
					type: 'object',
					properties: {
						query: {
							type: 'string',
							description: 'Termo de busca para encontrar artigos do blog.'
						}
					},
					required: ['query']
				},
				execute: async function (args) {
					var q = encodeURIComponent((args && args.query) || '');
					var res = await fetch('/wp-json/wp/v2/posts?per_page=10&search=' + q);
					var posts = await res.json();
					return (Array.isArray(posts) ? posts : []).map(function (p) {
						return {
							title: p.title && p.title.rendered ? p.title.rendered : '',
							url: p.link || '',
							date: p.date || ''
						};
					});
				}
			});

			navigator.modelContext.registerTool({
				name: 'get_recent_posts',
				description: 'Retorna os artigos mais recentes publicados em viniciuscodes.com.br.',
				inputSchema: {
					type: 'object',
					properties: {
						limit: {
							type: 'integer',
							description: 'Quantidade de artigos a retornar (1 a 20).'
						}
					}
				},
				execute: async function (args) {
					var limit = Math.max(1, Math.min(20, Number(args && args.limit) || 10));
					var res = await fetch('/wp-json/wp/v2/posts?per_page=' + limit);
					var posts = await res.json();
					return (Array.isArray(posts) ? posts : []).map(function (p) {
						return {
							title: p.title && p.title.rendered ? p.title.rendered : '',
							url: p.link || '',
							date: p.date || ''
						};
					});
				}
			});

			navigator.modelContext.registerTool({
				name: 'navigate_to_page',
				description: 'Navega para uma das paginas principais do site viniciuscodes.com.br.',
				inputSchema: {
					type: 'object',
					properties: {
						page: {
							type: 'string',
							enum: ['home', 'sobre', 'contato', 'privacidade', 'leituras', 'viagens', 'blogroll', 'assinar'],
							description: 'Pagina de destino no site.'
						}
					},
					required: ['page']
				},
				execute: async function (args) {
					var map = {
						home: '/',
						sobre: '/sobre/',
						contato: '/contato/',
						privacidade: '/privacidade/',
						leituras: '/leituras/',
						viagens: '/viagens/',
						blogroll: '/blogroll/',
						assinar: '/assinar/'
					};
					var dest = map[args && args.page] || '/';
					window.location.href = dest;
					return { navigatedTo: dest };
				}
			});
		} catch (e) {
			// Ignora caso o navegador rejeite registro duplicado ou parcial.
		}
	}

	/* --------------------------------------------------------- eventos GA4 */
	var enviarEventoGA4 = function (nome, params) {
		if (typeof window.gtag === 'function') {
			window.gtag('event', nome, params || {});
		}
	};

	document.addEventListener('click', function (ev) {
		var alvo = ev.target && ev.target.closest ? ev.target.closest('a, button, [role="button"], [data-ga-event]') : null;
		if (!alvo) {
			return;
		}

		var pagina = window.location.pathname;
		var texto = (alvo.getAttribute('data-ga-label') || alvo.getAttribute('aria-label') || alvo.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 80);

		// 1. Evento explícito via data-ga-event
		var eventoCustom = alvo.getAttribute('data-ga-event');
		if (eventoCustom) {
			enviarEventoGA4(eventoCustom, { botao: texto, pagina: pagina, destino: alvo.getAttribute('href') || '' });
			return;
		}

		// 2. Alternador de tema
		if (alvo.hasAttribute('data-theme-toggle')) {
			enviarEventoGA4('clique_tema', { tema: raiz.dataset.theme || '', pagina: pagina });
			return;
		}

		// 3. Compartilhamento
		if (alvo.hasAttribute('data-share-native') || alvo.hasAttribute('data-share-copy')) {
			enviarEventoGA4('clique_compartilhar', {
				metodo: alvo.hasAttribute('data-share-native') ? 'nativo' : 'copiar_link',
				pagina: pagina
			});
			return;
		}

		// 4. Links (afiliados, WhatsApp, redes sociais e externos)
		if (alvo.tagName === 'A' && alvo.href) {
			var href = alvo.href;
			var host = '';
			try {
				host = new URL(href, window.location.origin).hostname.toLowerCase();
			} catch (e) {}

			if (host && host !== window.location.hostname.toLowerCase()) {
				if (host.indexOf('amazon.') !== -1 || host === 'amzn.to') {
					enviarEventoGA4('clique_afiliado_amazon', { texto: texto, destino: href, pagina: pagina });
				} else if (host.indexOf('wa.me') !== -1 || host.indexOf('whatsapp.com') !== -1) {
					enviarEventoGA4('clique_whatsapp', { texto: texto, destino: href, pagina: pagina });
				} else if (/(github\.com|linkedin\.com|instagram\.com|bsky\.app|twitter\.com|x\.com|youtube\.com|youtu\.be|substack\.com)/.test(host)) {
					enviarEventoGA4('clique_rede_social', { rede: host, texto: texto, destino: href, pagina: pagina });
				} else {
					enviarEventoGA4('clique_link_externo', { dominio: host, texto: texto, destino: href, pagina: pagina });
				}
				return;
			}
		}

		// 5. Qualquer outro botão interativo do site
		if (alvo.tagName === 'BUTTON' || alvo.getAttribute('role') === 'button') {
			enviarEventoGA4('clique_botao', { botao: texto || alvo.id || 'sem_rotulo', pagina: pagina });
		}
	}, { passive: true });

})();
