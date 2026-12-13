<?php
/**
 * O topo de toda página: o <head>, o cabeçalho do site e a abertura do layout.
 *
 * POR QUE ESTE ARQUIVO ABRE UM <div> QUE SÓ FECHA NO footer.php
 * -------------------------------------------------------------
 * No site original, o `BaseLayout.astro` monta a página assim:
 *
 *     <Header />
 *     <div class="layout">
 *       <Sidebar />
 *       <main class="content" id="conteudo"><div class="content__inner">
 *         ...conteúdo...
 *       </div></main>
 *     </div>
 *     <Footer />
 *
 * O `div.layout` envolve a barra lateral E o conteúdo — ele é o que faz a
 * coluna lateral existir. Em WordPress, o conteúdo de cada template entra
 * exatamente onde aquele `<slot />` entrava. Como o envoltório é um só, ele
 * tem de começar no header e terminar no footer: repetir o `<div>` dentro de
 * cada template seria duplicar a mesma estrutura em quatro arquivos, que é
 * justamente o que este trabalho veio eliminar.
 *
 * @package ViniciusCodes
 */

$vc_singular = is_singular();
$vc_id       = $vc_singular ? (int) get_queried_object_id() : 0;

/*
 * A descrição que vai para a meta tag e para as prévias de link.
 *
 * A conta mora em `vc_descricao()`, em `functions.php`, e não aqui: a mesma
 * frase alimenta a meta tag e o Open Graph, e ter a regra num lugar só é o que
 * impede as duas de divergirem. Foi o que aconteceu antes, quando `/posts/` —
 * que é uma página, e não um texto — saía sem descrição nenhuma.
 */
$vc_descricao = vc_descricao();

$vc_titulo = $vc_singular ? get_the_title( $vc_id ) : wp_get_document_title();
if ( false === strpos( $vc_titulo, '@viniciuscodes' ) ) {
	$vc_titulo = $vc_titulo . ' · @viniciuscodes';
}

$vc_imagem = vc_imagem_social( $vc_id );
$vc_img_info = vc_detalhes_imagem_social( $vc_imagem );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>" />
	<meta name="viewport" content="width=device-width, initial-scale=1" />

	<?php
	/*
	 * `wp_head()` traz o <title> e — o que importa para este trabalho — as folhas
	 * e os scripts enfileirados em `functions.php`. Nenhum <link> de CSS é escrito
	 * à mão aqui.
	 *
	 * O canônico NÃO vem do núcleo: ele só o imprime em páginas singulares, e a
	 * home e os arquivos de tema saíam sem nenhum. A remoção está em
	 * `functions.php` e a etiqueta é escrita logo abaixo, para toda página.
	 */
	wp_head();
	?>

	<meta name="description" content="<?php echo esc_attr( $vc_descricao ); ?>" />
	<link rel="canonical" href="<?php echo esc_url( vc_canonical() ); ?>" />

	<?php
	/*
	 * O feed em `/feed.xml`, que é o endereço do site — e não `/feed/`, que é onde
	 * o WordPress o publica. O `automatic-feed-links` foi desligado em
	 * `functions.php` justamente para o anúncio apontar para o endereço certo.
	 */
	?>
	<link rel="alternate" type="application/rss+xml" title="@viniciuscodes" href="<?php echo esc_url( home_url( '/feed.xml' ) ); ?>" />
	<link rel="pingback" href="<?php echo esc_url( home_url( '/xmlrpc.php' ) ); ?>" />

	<?php /* Identidade IndieWeb (rel="me") para verificação de perfis e IndieAuth */ ?>
	<link rel="me" href="https://github.com/ViniciusMarti" />
	<link rel="me" href="https://bsky.app/profile/viniciuscodes.com.br" />
	<link rel="me" href="https://www.linkedin.com/in/viniciuscodes/" />
	<link rel="me" href="https://www.youtube.com/@viniciuscodes" />
	<link rel="me" href="https://www.instagram.com/viniciuscodes" />
	<link rel="me" href="mailto:contato@viniciuscodes.com.br" />
	<link type="text/plain" rel="author" href="<?php echo esc_url( home_url( '/humans.txt' ) ); ?>" />

	<?php
	/*
	 * Aqui havia um `rel="preload"` do `normal-latin.woff2`. Ele saiu junto com a
	 * folha que declarava a fonte: com a tipografia vindo do sistema, pré-carregar
	 * 33 KB passou a ser baixar um arquivo que ninguém pede.
	 */
	?>

	<?php
	/*
	 * A manifestação do app. É servida por `functions.php` em
	 * `/manifest.webmanifest`, e não como arquivo: os ícones estão na biblioteca
	 * de mídia, cujo endereço muda de servidor para servidor.
	 */
	?>
	<link rel="manifest" href="<?php echo esc_url( home_url( '/manifest.webmanifest' ) ); ?>" />

	<meta property="og:type" content="<?php echo $vc_singular ? 'article' : 'website'; ?>" />
	<meta property="og:site_name" content="@viniciuscodes" />
	<meta property="og:title" content="<?php echo esc_attr( $vc_titulo ); ?>" />
	<meta property="og:description" content="<?php echo esc_attr( $vc_descricao ); ?>" />
	<meta property="og:url" content="<?php echo esc_url( $vc_singular ? get_permalink( $vc_id ) : home_url( add_query_arg( array() ) ) ); ?>" />
	<meta property="og:image" content="<?php echo esc_url( $vc_imagem ); ?>" />
	<meta property="og:image:secure_url" content="<?php echo esc_url( $vc_img_info['secure_url'] ); ?>" />
	<meta property="og:image:width" content="<?php echo (int) $vc_img_info['width']; ?>" />
	<meta property="og:image:height" content="<?php echo (int) $vc_img_info['height']; ?>" />
	<meta property="og:image:type" content="<?php echo esc_attr( $vc_img_info['type'] ); ?>" />
	<meta property="og:image:alt" content="<?php echo esc_attr( $vc_titulo ); ?>" />
	<meta property="og:locale" content="pt_BR" />

	<meta name="twitter:card" content="summary_large_image" />
	<meta name="twitter:title" content="<?php echo esc_attr( $vc_titulo ); ?>" />
	<meta name="twitter:description" content="<?php echo esc_attr( $vc_descricao ); ?>" />
	<meta name="twitter:image" content="<?php echo esc_url( $vc_imagem ); ?>" />
	<meta name="twitter:image:alt" content="<?php echo esc_attr( $vc_titulo ); ?>" />
	<meta name="fediverse:creator" content="@viniciuscodes@viniciuscodes.com.br" />

	<?php
	/*
	 * Ícones do site: PNGs em múltiplos de 48px (exigência do Google Search),
	 * ICO na raiz, SVG complementar e apple-touch-icon em PNG 180x180.
	 */
	?>
	<link rel="icon" href="<?php echo esc_url( home_url( '/favicon.ico' ) ); ?>" sizes="48x48" />
	<link rel="icon" href="<?php echo esc_url( get_theme_file_uri( 'assets/icons/favicon-48.png' ) . '?v=' . vc_asset_ver( 'assets/icons/favicon-48.png' ) ); ?>" type="image/png" sizes="48x48" />
	<link rel="icon" href="<?php echo esc_url( get_theme_file_uri( 'assets/icons/favicon-192.png' ) . '?v=' . vc_asset_ver( 'assets/icons/favicon-192.png' ) ); ?>" type="image/png" sizes="192x192" />
	<link rel="icon" href="<?php echo esc_url( get_theme_file_uri( 'assets/icons/favicon.svg' ) . '?v=' . vc_asset_ver( 'assets/icons/favicon.svg' ) ); ?>" type="image/svg+xml" />
	<link rel="apple-touch-icon" href="<?php echo esc_url( get_theme_file_uri( 'assets/icons/apple-touch-icon.png' ) . '?v=' . vc_asset_ver( 'assets/icons/apple-touch-icon.png' ) ); ?>" sizes="180x180" />
	<meta name="theme-color" content="#f8f6f0" media="(prefers-color-scheme: light)" />
	<meta name="theme-color" content="#141715" media="(prefers-color-scheme: dark)" />

	<?php
	/*
	 * A ÚNICA EXCEÇÃO À REGRA DE NÃO ESCREVER SCRIPT À MÃO.
	 *
	 * A escolha de tema claro/escuro fica guardada no navegador, e precisa ser
	 * aplicada ANTES da primeira pintura. Um script enfileirado é carregado
	 * depois do <head> e executado depois de a página já ter sido desenhada: o
	 * resultado é a página branca piscando antes de ficar escura, em toda visita.
	 *
	 * Ele é curto, não depende de nada e falha em silêncio quando o navegador
	 * bloqueia o armazenamento — que é o caso de janela anônima em alguns
	 * navegadores.
	 *
	 * Quando não há escolha guardada, quem manda é a preferência do sistema
	 * (`prefers-color-scheme`). Sem essa consulta, um leitor com o sistema em
	 * escuro abriria o site em claro na primeira visita — e teria de caçar o
	 * botão para corrigir o que o sistema já havia respondido.
	 *
	 * Note que o atributo é escrito SEMPRE, e não só quando existe escolha
	 * guardada: o valor resolvido precisa estar no documento antes da pintura,
	 * para o CSS poder decidir a paleta de uma vez.
	 */
	?>
	<script>
		try {
			localStorage.removeItem('vco-theme');
			var vcTema = localStorage.getItem('vco-theme-override');

			if (vcTema !== 'dark' && vcTema !== 'light') {
				vcTema = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
			}

			document.documentElement.dataset.theme = vcTema;
		} catch (e) {
			/* armazenamento indisponível: fica a paleta padrão */
		}
	</script>
	
</head>

<body <?php body_class(); ?>>
<a class="skip-link" href="#conteudo">pular para o conteúdo</a>
<?php if ( defined( 'VC_MODO_NATAL' ) && VC_MODO_NATAL ) : ?>
<canvas class="natal-snow-canvas" id="natal-snow-canvas" aria-hidden="true"></canvas>
<?php endif; ?>

<?php
/*
 * O cabeçalho do site. Estrutura e classes do `Header.astro`, sem tirar nem pôr.
 *
 * Ele fica AQUI, e não numa parte de template, porque é usado uma única vez: uma
 * parte só para si mesma seria uma camada a mais sem nenhum reuso. As partes
 * existem para o que se repete — a lista de textos, o cartão do livro.
 *
 * A foto da marca tem `alt` vazio de propósito: o link ao lado já se chama
 * @viniciuscodes, e anunciar a descrição da foto antes do nome faria quem usa
 * leitor de tela ouvir a mesma informação duas vezes. `width` e `height` estão
 * no HTML para o cabeçalho não pular enquanto a imagem chega, e `loading="eager"`
 * porque ela está acima da dobra em todas as páginas.
 */
?>
<?php
$vc_nav_itens = array(
	array(
		'slug'  => 'sobre',
		'url'   => home_url( '/sobre/' ),
		'label' => 'sobre',
	),
	array(
		'slug'  => 'leituras',
		'url'   => home_url( '/leituras/' ),
		'label' => 'leituras',
	),
	array(
		'slug'  => 'viagens',
		'url'   => home_url( '/viagens/' ),
		'label' => 'viagens',
	),
	array(
		'slug'  => 'blogroll',
		'url'   => home_url( '/blogroll/' ),
		'label' => 'blogs que leio',
	),
	array(
		'slug'  => 'contato',
		'url'   => home_url( '/contato/' ),
		'label' => 'contato',
	),
);
$vc_eh_assinar = is_page( 'assinar' );
?>
<header class="masthead masthead--substack" data-masthead>
	<div class="masthead__top">
		<a class="masthead__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<?php if ( defined( 'VC_MODO_NATAL' ) && VC_MODO_NATAL ) : ?>
				<svg class="natal-hat" viewBox="0 0 32 26" fill="none" aria-hidden="true">
					<path d="M5 19 C7 7, 17 3, 27 8 C23 11, 21 15, 22 19 Z" fill="#b83232" />
					<rect x="3" y="18" width="21" height="5" rx="2.5" fill="#f7f5f0" />
					<circle cx="27.5" cy="9" r="3" fill="#f7f5f0" />
				</svg>
			<?php endif; ?>
			<img src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/favicon.svg' ) ); ?>" alt="" width="36" height="36" />
			<span>Vinicius Codes</span>
		</a>

		<nav id="mobile-nav-drawer" class="masthead__nav" aria-label="navegação principal" data-mobile-nav>
			<?php if ( defined( 'VC_MODO_NATAL' ) && VC_MODO_NATAL ) :
				$vc_eh_blogmas = is_page( 'blogmas' );
			?>
				<a href="<?php echo esc_url( home_url( '/blogmas/' ) ); ?>" class="masthead__nav-blogmas<?php echo $vc_eh_blogmas ? ' is-active' : ''; ?>"<?php echo $vc_eh_blogmas ? ' aria-current="page"' : ''; ?>>&#10022; blogmas</a>
			<?php endif; ?>
			<?php foreach ( $vc_nav_itens as $vc_item ) :
				$vc_ativo = is_page( $vc_item['slug'] );
			?>
				<a href="<?php echo esc_url( $vc_item['url'] ); ?>"<?php echo $vc_ativo ? ' aria-current="page" class="is-active"' : ''; ?>><?php echo esc_html( $vc_item['label'] ); ?></a>
			<?php endforeach; ?>
			<a href="<?php echo esc_url( home_url( '/assinar/' ) ); ?>" class="btn-rss-pill<?php echo $vc_eh_assinar ? ' is-active' : ''; ?>"<?php echo $vc_eh_assinar ? ' aria-current="page"' : ''; ?> title="Assinar por RSS (alimentador de textos para acompanhar novas publicações sem depender de algoritmos)">assinar (rss)</a>
		</nav>

		<div class="masthead__actions">
			<a href="<?php echo esc_url( home_url( '/assinar/' ) ); ?>" class="btn-rss-pill masthead__cta-mobile<?php echo $vc_eh_assinar ? ' is-active' : ''; ?>"<?php echo $vc_eh_assinar ? ' aria-current="page"' : ''; ?> title="Assinar por RSS">assinar</a>

			<?php if ( defined( 'VC_MODO_NATAL' ) && VC_MODO_NATAL ) : ?>
				<button class="natal-snow-toggle" type="button" data-natal-snow-toggle aria-pressed="true" title="Pausar neve" aria-label="Pausar neve"><?php echo vc_icone( 'snowflake', 17 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
			<?php endif; ?>

			<button class="theme-toggle" type="button" data-theme-toggle role="switch" aria-checked="false" aria-label="tema escuro">
				<span class="theme-toggle__icon theme-toggle__icon--light"><?php echo vc_icone( 'sun', 17 ); ?></span>
				<span class="theme-toggle__icon theme-toggle__icon--dark"><?php echo vc_icone( 'moon', 17 ); ?></span>
			</button>

			<button class="menu-toggle" type="button" data-menu-toggle aria-expanded="false" aria-controls="mobile-nav-drawer" aria-label="abrir menu">
				<span class="menu-toggle__icon menu-toggle__icon--open"><?php echo vc_icone( 'menu', 20 ); ?></span>
				<span class="menu-toggle__icon menu-toggle__icon--close"><?php echo vc_icone( 'x', 20 ); ?></span>
			</button>
		</div>
	</div>

	<?php if ( is_singular( 'post' ) ) : ?>
		<div class="reading-progress" aria-hidden="true">
			<div class="reading-progress__bar" data-reading-progress></div>
		</div>
	<?php endif; ?>
</header>
<?php if ( defined( 'VC_MODO_NATAL' ) && VC_MODO_NATAL ) : ?>
<div class="natal-garland" aria-hidden="true">
	<svg class="natal-garland__svg" viewBox="0 0 960 22" preserveAspectRatio="none" fill="none">
		<path d="M0 2 Q 80 14, 160 3 T 320 3 T 480 3 T 640 3 T 800 3 T 960 2" stroke="var(--color-border-strong)" stroke-width="1" fill="none" />
		<circle class="natal-bulb" cx="45" cy="9" r="2.6" fill="#f0c46c" />
		<circle class="natal-bulb" cx="115" cy="9" r="2.5" fill="#d45d5d" />
		<circle class="natal-bulb" cx="200" cy="9" r="2.6" fill="#6bb38a" />
		<circle class="natal-bulb" cx="280" cy="9" r="2.5" fill="#fff0c2" />
		<circle class="natal-bulb" cx="360" cy="9" r="2.6" fill="#f0c46c" />
		<circle class="natal-bulb" cx="440" cy="9" r="2.5" fill="#d45d5d" />
		<circle class="natal-bulb" cx="520" cy="9" r="2.6" fill="#6bb38a" />
		<circle class="natal-bulb" cx="600" cy="9" r="2.5" fill="#fff0c2" />
		<circle class="natal-bulb" cx="680" cy="9" r="2.6" fill="#f0c46c" />
		<circle class="natal-bulb" cx="760" cy="9" r="2.5" fill="#d45d5d" />
		<circle class="natal-bulb" cx="840" cy="9" r="2.6" fill="#6bb38a" />
		<circle class="natal-bulb" cx="915" cy="9" r="2.5" fill="#fff0c2" />
	</svg>
</div>
<?php endif; ?>
<div class="mobile-nav-backdrop" data-menu-backdrop aria-hidden="true"></div>

<div class="topics-bar">
	<div class="topics-bar__inner">
		<?php if ( defined( 'VC_MODO_NATAL' ) && VC_MODO_NATAL ) : ?>
			<a class="topics-bar__item topics-bar__item--blogmas<?php echo is_page( 'blogmas' ) ? ' is-active' : ''; ?>" href="<?php echo esc_url( home_url( '/blogmas/' ) ); ?>"<?php echo is_page( 'blogmas' ) ? ' aria-current="page"' : ''; ?>>
				<span aria-hidden="true">&#10022;</span>
				<span>blogmas</span>
			</a>
		<?php endif; ?>
		<?php
		// 1. Busca todas as categorias com posts calculados em tempo real
		$vc_todos_temas = get_categories( array(
			'taxonomy'   => 'category',
			'orderby'    => 'count',
			'order'      => 'DESC',
			'hide_empty' => true,
		) );

		// 2. Separa os Top 5 e o Restante
		$vc_top_5 = array_slice( $vc_todos_temas, 0, 5 );
		$vc_resto = array_slice( $vc_todos_temas, 5 );

		// Renderiza os Top 5 (sempre visíveis no desktop e mobile)
		foreach ( $vc_top_5 as $vc_t ) :
			$vc_href = '/tema/' . $vc_t->slug . '/';
			$vc_icone_svg = vc_icone( vc_icone_do_tema( $vc_t->slug ), 15 );
		?>
			<a class="topics-bar__item" href="<?php echo esc_url( $vc_href ); ?>">
				<span class="topics-bar__icon"><?php echo $vc_icone_svg; ?></span>
				<span><?php echo esc_html( mb_strtolower( (string) $vc_t->name, 'UTF-8' ) ); ?></span>
			</a>
		<?php endforeach; ?>

		<?php
		// Renderiza os demais temas direto na barra (visíveis no mobile; ocultos no desktop)
		foreach ( $vc_resto as $vc_r_item ) :
			$vc_r_item_href = '/tema/' . $vc_r_item->slug . '/';
			$vc_r_item_icone = vc_icone( vc_icone_do_tema( $vc_r_item->slug ), 15 );
		?>
			<a class="topics-bar__item topics-bar__item--resto" href="<?php echo esc_url( $vc_r_item_href ); ?>">
				<span class="topics-bar__icon"><?php echo $vc_r_item_icone; ?></span>
				<span><?php echo esc_html( mb_strtolower( (string) $vc_r_item->name, 'UTF-8' ) ); ?></span>
			</a>
		<?php endforeach; ?>

		<?php if ( ! empty( $vc_resto ) ) : ?>
			<!-- Dropdown exclusivo para Desktop -->
			<details class="topics-dropdown-details">
				<summary class="topics-dropdown-summary">
					<span>mais</span>
					<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="topics-arrow"><path d="m6 9 6 6 6-6"/></svg>
				</summary>

				<div class="topics-dropdown-menu">
					<?php foreach ( $vc_resto as $vc_r ) :
						$vc_r_href = '/tema/' . $vc_r->slug . '/';
						$vc_r_icone = vc_icone( vc_icone_do_tema( $vc_r->slug ), 14 );
					?>
						<a class="topics-dropdown-item" href="<?php echo esc_url( $vc_r_href ); ?>">
							<span class="topics-dropdown-item__left">
								<span class="topics-dropdown-item__icon"><?php echo $vc_r_icone; ?></span>
								<span><?php echo esc_html( mb_strtolower( (string) $vc_r->name, 'UTF-8' ) ); ?></span>
							</span>
							<span class="topics-dropdown-item__count"><?php echo (int) $vc_r->count; ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</details>
		<?php endif; ?>
	</div>
</div>



<div class="sidebar-backdrop" data-sidebar-close aria-hidden="true"></div>

<div class="layout">
	

	<main class="content" id="conteudo">
		<div class="content__inner">
