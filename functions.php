<?php
/**
 * O que o tema precisa saber fazer.
 *
 * O QUE ESTE ARQUIVO NÃO FAZ, E POR QUÊ
 * -------------------------------------
 * Não escreve <style> nem <link> dentro dos templates. Todo estilo entra por
 * `wp_enqueue_style()`, e todo script por `wp_enqueue_script()`. Isso não é
 * preciosismo de padrão: é o que deixa o WordPress cuidar de versão (cache),
 * de ordem entre as folhas e de dependência — e é o que impede a mesma folha
 * ser pedida duas vezes quando um plugin também precisa dela.
 *
 * A ÚNICA EXCEÇÃO É O TEMA CLARO/ESCURO, e ela não está aqui: está no
 * `header.php`, porque a escolha guardada pelo leitor tem de ser aplicada antes
 * da primeira pintura da página. Script enfileirado chega depois do <head> e a
 * página pisca branca antes de escurecer. Ver o comentário lá.
 *
 * @package ViniciusCodes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$vc_style_path = __DIR__ . '/style.css';
define( 'VC_VERSAO', file_exists( $vc_style_path ) ? (string) filemtime( $vc_style_path ) : '1791744180000' );

/**
 * Retorna o carimbo dinâmico de modificação do arquivo (cache-busting dinâmico granular).
 * Se o arquivo específico foi editado, o navegador baixa a versão nova na hora sem afetar os outros.
 */
function vc_asset_ver( string $caminho_relativo ): string {
	$caminho_completo = get_theme_file_path( $caminho_relativo );
	return file_exists( $caminho_completo ) ? (string) filemtime( $caminho_completo ) : VC_VERSAO;
}

/* -------------------------------------------------------------------------
   RECURSOS DO TEMA
   ------------------------------------------------------------------------- */
add_action(
	'after_setup_theme',
	static function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );

		/*
		 * `automatic-feed-links` NÃO entra, de propósito. Ele faz o núcleo anunciar
		 * o feed em `/feed/`, e o site publica o mesmo feed em `/feed.xml` — e quem
		 * assina um feed guarda o endereço. O anúncio agora é escrito à mão no
		 * `header.php`, apontando para `/feed.xml`.
		 */

		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'align-wide' );
		add_theme_support(
			'html5',
			array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' )
		);

		/*
		 * O editor de blocos passa a mostrar o texto com o mesmo CSS do site.
		 * Sem isso, o autor escreve olhando uma tipografia e publica outra — que
		 * foi exatamente o problema que a versão Astro levou tempo para resolver.
		 */
		add_theme_support( 'editor-styles' );
		add_editor_style( array( 'assets/fonts.css', 'assets/editor-style.css' ) );
	}
);

/* -------------------------------------------------------------------------
   CSS E JAVASCRIPT
   ------------------------------------------------------------------------- */
add_action(
	'wp_enqueue_scripts',
	static function () {
		/*
		 * A ORDEM ENTRE AS DUAS FOLHAS IMPORTA. `fonts.css` declara os
		 * @font-face e `global.css` usa a família. Na ordem inversa o navegador
		 * só descobre a fonte depois de já precisar dela, e o texto troca de
		 * forma na frente do leitor.
		 *
		 * As duas são o CSS do site original, copiado inteiro, sem reescrita:
		 * os templates repetem a mesma estrutura e os mesmos nomes de classe dos
		 * componentes Astro, então o CSS que já existia desenha a página.
		 */
		$vc_theme_rel    = file_exists( get_theme_file_path( 'assets/theme.min.css' ) ) ? 'assets/theme.min.css' : 'assets/theme.css';
		$vc_site_rel     = file_exists( get_theme_file_path( 'assets/site.min.js' ) ) ? 'assets/site.min.js' : 'assets/site.js';
		$vc_blogmas_rel  = file_exists( get_theme_file_path( 'assets/blogmas.min.css' ) ) ? 'assets/blogmas.min.css' : 'assets/blogmas.css';
		$vc_leituras_rel = file_exists( get_theme_file_path( 'assets/leituras.min.css' ) ) ? 'assets/leituras.min.css' : 'assets/leituras.css';
		$vc_viagens_rel  = file_exists( get_theme_file_path( 'assets/viagens.min.css' ) ) ? 'assets/viagens.min.css' : 'assets/viagens.css';

		wp_enqueue_style( 'vc-fontes', get_theme_file_uri( 'assets/fonts.css' ), array(), vc_asset_ver( 'assets/fonts.css' ) );
		wp_enqueue_style( 'vc-theme', get_theme_file_uri( $vc_theme_rel ), array( 'vc-fontes' ), vc_asset_ver( $vc_theme_rel ) );

		wp_enqueue_script( 'vc-site', get_theme_file_uri( $vc_site_rel ), array(), vc_asset_ver( $vc_site_rel ), true );

		if ( is_page( 'blogmas' ) ) {
			wp_enqueue_style( 'vc-blogmas', get_theme_file_uri( $vc_blogmas_rel ), array( 'vc-theme' ), vc_asset_ver( $vc_blogmas_rel ) );
		}

		if ( is_page( 'leituras' ) || is_page_template( 'page-leituras.php' ) ) {
			wp_enqueue_style( 'vc-leituras', get_theme_file_uri( $vc_leituras_rel ), array( 'vc-theme' ), vc_asset_ver( $vc_leituras_rel ) );
		}

		if ( is_page( 'viagens' ) || is_page_template( 'page-viagens.php' ) ) {
			wp_enqueue_style( 'vc-viagens', get_theme_file_uri( $vc_viagens_rel ), array( 'vc-theme' ), vc_asset_ver( $vc_viagens_rel ) );
		}

		if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
			wp_enqueue_script( 'comment-reply' );
		}
	}
);

add_filter(
	'body_class',
	static function ( array $classes ): array {
		return $classes;
	}
);

// Preload da fonte principal self-hosted (evita flash de troca de fonte no primeiro acesso).
add_action(
	'wp_head',
	static function () {
		printf(
			"<link rel=\"preload\" href=\"%s\" as=\"font\" type=\"font/woff2\" crossorigin>\n",
			esc_url( get_theme_file_uri( 'assets/fonts/atkinson-hyperlegible-next-normal-latin.woff2' ) )
		);
	},
	1
);

// Cache-busting dinâmico para folhas do editor (mce_css) baseado em filemtime.
add_filter(
	'mce_css',
	static function ( string $mce_css ): string {
		if ( '' === $mce_css ) {
			return $mce_css;
		}
		$urls = array_map( 'trim', explode( ',', $mce_css ) );
		foreach ( $urls as &$url ) {
			if ( str_contains( $url, 'assets/editor-style.css' ) ) {
				$url = add_query_arg( 'ver', vc_asset_ver( 'assets/editor-style.css' ), $url );
			} elseif ( str_contains( $url, 'assets/fonts.css' ) ) {
				$url = add_query_arg( 'ver', vc_asset_ver( 'assets/fonts.css' ), $url );
			}
		}
		return implode( ',', $urls );
	}
);

/*
 * Blindagem contra fonte de terceiro externa (Google Fonts, Adobe, Typekit).
 * Todas as fontes são autohospedadas em assets/fonts/ para máxima privacidade,
 * zero requisições adicionais de terceiros e sem bloqueio de renderização.
 */
add_filter(
	'style_loader_tag',
	static function ( $tag, $handle ) {
		return preg_match( '#fonts\.(googleapis|gstatic)\.com|use\.typekit\.net|use\.adobe\.com#i', (string) $tag ) ? '' : $tag;
	},
	10,
	2
);

add_filter(
	'wp_resource_hints',
	static function ( $hints, $relation ) {
		foreach ( (array) $hints as $chave => $dica ) {
			$url = is_array( $dica ) ? ( $dica['href'] ?? '' ) : $dica;
			if ( preg_match( '#fonts\.(googleapis|gstatic)\.com|use\.typekit\.net|use\.adobe\.com#i', (string) $url ) ) {
				unset( $hints[ $chave ] );
			}
		}

		return $hints;
	},
	10,
	2
);




/* -------------------------------------------------------------------------
   UM ENDEREÇO QUE PRECISA CONTINUAR VALENDO
   ------------------------------------------------------------------------- */
/*
 * O feed em `/feed.xml`, e não em `/feed/`.
 *
 * O site publicava o feed em `/feed.xml`. O WordPress publica em `/feed/`. Quem
 * assina o feed guarda o endereço, e um 404 ali só aparece quando a pessoa
 * percebe que parou de receber texto — tarde e em silêncio.
 *
 * AQUI HAVIA UM SEGUNDO ENDEREÇO, `/links-citados/`, que levava à página de
 * links citados. Ele saiu junto com a página, e não por esquecimento: sem a
 * página não existe destino, e uma regra apontando para uma página que não
 * existe é pior do que regra nenhuma — troca um 404 claro por uma consulta que
 * não acha nada e cai no mesmo 404.
 */
add_action(
	'init',
	static function () {
		add_rewrite_rule( '^feed\.xml$', 'index.php?feed=rss2', 'top' );
	}
);

/* -------------------------------------------------------------------------
   ÍCONES
   ------------------------------------------------------------------------- */
/**
 * Devolve um ícone do Lucide embutido no HTML, pronto para imprimir.
 *
 * O SVG é embutido em vez de referenciado por <img> pelo mesmo motivo do site
 * original: assim o traço herda `currentColor` do texto em volta, e o mesmo
 * arquivo serve para o tema claro e o escuro sem uma segunda versão.
 *
 * O ícone sai `aria-hidden` por padrão, porque quase sempre é acompanhamento de
 * um texto que já diz o que ele significa. Quando o ícone É o conteúdo, passa-se
 * o rótulo no quarto argumento e ele vira `role="img"` com nome acessível.
 *
 * @param string $nome     Nome do arquivo em assets/icons/lucide, sem .svg.
 * @param int    $tamanho  Lado do ícone em pixels.
 * @param string $classe   Classe extra para o CSS.
 * @param string $rotulo   Nome acessível; vazio significa decoração.
 */
function vc_icone( string $nome, int $tamanho = 20, string $classe = '', string $rotulo = '' ): string {
	$arquivo = get_theme_file_path( "assets/icons/lucide/{$nome}.svg" );

	if ( ! file_exists( $arquivo ) ) {
		/*
		 * Não é fatal de propósito. Um nome errado é erro de digitação, e o log
		 * avisa; derrubar a página inteira por causa de um ícone que faltou
		 * seria trocar um buraco por um site fora do ar.
		 */
		error_log( "[tema] ícone \"{$nome}\" não encontrado em assets/icons/lucide/" );
		return '';
	}

	$svg = (string) file_get_contents( $arquivo );

	// O arquivo original traz comentário, classe e tamanho próprios; os três
	// saem para o ícone obedecer ao CSS do site.
	$svg = preg_replace( '/<!--[\s\S]*?-->/', '', $svg );
	$svg = preg_replace( '/\sclass="[^"]*"/', '', $svg, 1 );
	$svg = preg_replace( '/\swidth="[^"]*"/', '', $svg, 1 );
	$svg = preg_replace( '/\sheight="[^"]*"/', '', $svg, 1 );

	$classes = trim( 'icon ' . $classe );
	$atributos = 'class="' . esc_attr( $classes ) . '" width="' . $tamanho . '" height="' . $tamanho . '"';

	if ( '' === $rotulo ) {
		$atributos .= ' aria-hidden="true" focusable="false"';
	} else {
		$atributos .= ' role="img" aria-label="' . esc_attr( $rotulo ) . '"';
	}

	return (string) preg_replace( '/<svg/', '<svg ' . $atributos, $svg, 1 );
}

/**
 * O ícone de um tema. O mapa é o mesmo do site: slug da categoria => nome do ícone.
 */
function vc_icone_do_tema( string $slug ): string {
	static $mapa = null;

	if ( null === $mapa ) {
		$json = (string) file_get_contents( get_theme_file_path( 'assets/tema-icons.json' ) );
		$mapa = json_decode( $json, true );
		if ( ! is_array( $mapa ) ) {
			$mapa = array();
		}
	}

	return $mapa[ $slug ] ?? 'sprout';
}

/* -------------------------------------------------------------------------
   DADOS QUE OS TEMPLATES PRECISAM
   ------------------------------------------------------------------------- */
/**
 * Os temas de um texto, com nome, endereço e ícone, já na ordem de exibição.
 *
 * @return array<int, array{slug: string, nome: string, icone: string}>
 */
function vc_temas_do_post( int $post_id ): array {
	$termos = get_the_terms( $post_id, 'category' );

	if ( ! is_array( $termos ) ) {
		return array();
	}

	$saida = array();
	foreach ( $termos as $termo ) {
		$saida[] = array(
			'slug'  => $termo->slug,
			'nome'  => $termo->name,
			'icone' => vc_icone_do_tema( $termo->slug ),
		);
	}

	return $saida;
}

/**
 * A ficha do lugar avaliado, ou null quando o texto não avalia lugar nenhum.
 *
 * Gemea da `vc_livro()`, e guardada do mesmo jeito (JSON numa string só). A
 * chave que confirma que a ficha existe é `nome`: o mesmo lugar pode ser
 * avaliado sem nota, e sem endereço, mas não sem nome.
 *
 * @param int $post_id ID do texto.
 * @return array|null A ficha, ou null.
 */
function vc_local( int $post_id ): ?array {
	$bruto = get_post_meta( $post_id, '_vinicius_local', true );

	if ( ! is_string( $bruto ) || '' === $bruto ) {
		return null;
	}

	$ficha = json_decode( $bruto, true );

	return is_array( $ficha ) && ! empty( $ficha['nome'] ) ? $ficha : null;
}

/**
 * O endereço de um arquivo da biblioteca pelo NOME ORIGINAL dele.
 *
 * A importação guardou em cada anexo o nome que o arquivo tinha no site antigo
 * (`_vinicius_arquivo_original`). Procurar por esse campo é o que permite o tema
 * pedir "a foto do retrato" ou "a imagem de prévia" sem ter o ID chumbado — e o
 * ID muda a cada máquina onde a importação roda.
 *
 * A busca fica em memória: a mesma imagem é pedida mais de uma vez por página.
 */
function vc_midia( string $nome ): string {
	static $memoria = array();

	if ( array_key_exists( $nome, $memoria ) ) {
		return $memoria[ $nome ];
	}

	$achados = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_vinicius_arquivo_original',
			'meta_value'     => $nome,
		)
	);

	$memoria[ $nome ] = $achados ? (string) wp_get_attachment_url( $achados[0] ) : '';

	return $memoria[ $nome ];
}

/**
 * A imagem que representa a página numa prévia de link.
 *
/**
 * URL da imagem Open Graph padrão do tema com cache-busting via filemtime,
 * forçando redes sociais e crawlers a buscarem sempre a versão mais recente.
 */
function vc_og_default_url(): string {
	$path = get_theme_file_path( 'assets/images/og-default.jpg' );
	$ver  = file_exists( $path ) ? (string) filemtime( $path ) : '1';
	return get_theme_file_uri( 'assets/images/og-default.jpg' ) . '?v=' . $ver;
}

/**
 * Prioriza a imagem destacada do post; se não houver, usa a primeira imagem do
 * próprio texto; por fim, cai para a imagem padrão do site.
 */
function vc_imagem_social( int $post_id = 0 ): string {
	$url = '';

	if ( $post_id ) {
		if ( has_post_thumbnail( $post_id ) ) {
			$url = (string) get_the_post_thumbnail_url( $post_id, 'full' );
		} else {
			$conteudo = (string) get_post_field( 'post_content', $post_id );

			if ( preg_match( '/<img[^>]+src="([^"]+)"/', $conteudo, $achado ) ) {
				$url = $achado[1];
			}
		}
	}

	if ( '' === $url ) {
		$url = vc_og_default_url();
	}

	return vc_garantir_imagem_social_jpg( $url );
}

/**
 * Garante compatibilidade universal de og:image/twitter:image convertendo .avif
 * para uma cópia JPEG leve em cache (uploads/og-cache/), pois WhatsApp, LinkedIn
 * e diversos crawlers sociais não renderizam AVIF em cartões Open Graph.
 */
function vc_garantir_imagem_social_jpg( string $url ): string {
	if ( '' === $url || ! preg_match( '/\.avif(\?.*)?$/i', $url ) ) {
		return $url;
	}

	$uploads = wp_upload_dir();
	if ( empty( $uploads['baseurl'] ) || empty( $uploads['basedir'] ) || ! str_starts_with( $url, (string) $uploads['baseurl'] ) ) {
		return vc_og_default_url();
	}

	$rel     = strtok( substr( $url, strlen( (string) $uploads['baseurl'] ) ), '?' );
	$src_abs = (string) $uploads['basedir'] . $rel;
	if ( ! file_exists( $src_abs ) || ! function_exists( 'imagecreatefromavif' ) || ! function_exists( 'imagejpeg' ) ) {
		return vc_og_default_url();
	}

	$cache_dir = (string) $uploads['basedir'] . '/og-cache';
	if ( ! is_dir( $cache_dir ) ) {
		wp_mkdir_p( $cache_dir );
	}

	$hash    = md5( $rel . '|' . (string) filemtime( $src_abs ) );
	$dst_abs = $cache_dir . '/' . $hash . '.jpg';
	$dst_url = (string) $uploads['baseurl'] . '/og-cache/' . $hash . '.jpg';

	if ( ! file_exists( $dst_abs ) ) {
		$im = @imagecreatefromavif( $src_abs );
		if ( ! $im ) {
			return vc_og_default_url();
		}
		@imagejpeg( $im, $dst_abs, 82 );
		imagedestroy( $im );
	}

	return ( file_exists( $dst_abs ) && filesize( $dst_abs ) > 0 )
		? $dst_url
		: vc_og_default_url();
}

/** Data longa, no formato do site: "25 de setembro de 2026". */

/**
 * Obtém dimensões e tipo MIME da imagem social para WhatsApp, Twitter e Telegram.
 * Sem og:image:width, og:image:height e og:image:type, WhatsApp não reserva o espaço
 * e frequentemente renderiza apenas o quadrado pequeno ao invés do card grande (large summary).
 */
function vc_detalhes_imagem_social( string $url ): array {
	$info = array(
		'url'        => $url,
		'secure_url' => str_starts_with( $url, 'https://' ) ? $url : str_replace( 'http://', 'https://', $url ),
		'width'      => 1200,
		'height'     => 630,
		'type'       => 'image/jpeg',
	);

	if ( empty( $url ) ) {
		return $info;
	}

	$uploads = wp_upload_dir();
	$theme_url = get_theme_file_uri();
	$theme_dir = get_theme_file_path();

	$caminho_local = '';

	if ( str_starts_with( $url, $uploads['baseurl'] ) ) {
		$rel = substr( $url, strlen( $uploads['baseurl'] ) );
		$caminho_local = $uploads['basedir'] . $rel;
	} elseif ( str_starts_with( $url, $theme_url ) ) {
		$rel = substr( $url, strlen( $theme_url ) );
		$caminho_local = $theme_dir . $rel;
	}

	if ( $caminho_local && file_exists( $caminho_local ) ) {
		$sz = @getimagesize( $caminho_local );
		if ( $sz && ! empty( $sz[0] ) && ! empty( $sz[1] ) ) {
			$info['width']  = (int) $sz[0];
			$info['height'] = (int) $sz[1];
			$info['type']   = (string) $sz['mime'];
		}
	}

	return $info;
}

function vc_data_longa( ?int $post_id = null ): string {
	/*
	 * O mês é escrito aqui, e não pedido ao WordPress, porque este site está
	 * configurado em inglês (`get_locale()` devolve `en_US`) e `date_i18n()` só
	 * traduz quando existe idioma instalado. O efeito era "29 de September de
	 * 2026" no cabeçalho de todo texto.
	 *
	 * Doze nomes resolvem sem depender de idioma instalado — e sem trocar o
	 * idioma do painel, que o autor usa em inglês. A data vem do próprio
	 * WordPress (`get_the_date`), que já aplica o fuso do site: converter o
	 * carimbo na mão aplicaria o deslocamento duas vezes.
	 */
	$meses = array(
		1  => 'janeiro',
		2  => 'fevereiro',
		3  => 'março',
		4  => 'abril',
		5  => 'maio',
		6  => 'junho',
		7  => 'julho',
		8  => 'agosto',
		9  => 'setembro',
		10 => 'outubro',
		11 => 'novembro',
		12 => 'dezembro',
	);

	list( $vc_ano, $vc_mes, $vc_dia ) = array_map( 'intval', explode( '-', (string) get_the_date( 'Y-m-d', $post_id ) ) );

	return sprintf( '%d de %s de %d', $vc_dia, $meses[ $vc_mes ], $vc_ano );
}

/** Data de modificação longa, no formato do site: "25 de setembro de 2026". */
function vc_data_modificada_longa( ?int $post_id = null ): string {
	$meses = array(
		1  => 'janeiro',
		2  => 'fevereiro',
		3  => 'março',
		4  => 'abril',
		5  => 'maio',
		6  => 'junho',
		7  => 'julho',
		8  => 'agosto',
		9  => 'setembro',
		10 => 'outubro',
		11 => 'novembro',
		12 => 'dezembro',
	);

	list( $vc_ano, $vc_mes, $vc_dia ) = array_map( 'intval', explode( '-', (string) get_the_modified_date( 'Y-m-d', $post_id ) ) );

	return sprintf( '%d de %s de %d', $vc_dia, $meses[ $vc_mes ], $vc_ano );
}

/**
 * Data curta, a da lista de textos: "25/09/2026".
 *
 * A DATA SAI DE `get_the_date()`, como a longa — e não de `date_i18n()` sobre o
 * carimbo, que é o que estava aqui.
 *
 * A conta na mão aplicava o fuso DUAS vezes: `get_post_timestamp()` já devolve um
 * instante absoluto (ele monta a data com o fuso do site), e `date_i18n()` soma o
 * deslocamento do site outra vez. Medido: um texto gravado às 21:29 de 26/09
 * aparecia na home como **27/09/2026**, um dia à frente, enquanto o próprio
 * `<time datetime>` ao lado dele dizia `2026-09-26T21:29:00-03:00` — a contradição
 * estava na mesma linha da lista.
 *
 * Só aparecia depois das 21h, porque é aí que três horas empurram a data para o
 * dia seguinte. Foi por isso que passou despercebido: os textos publicados tinham
 * horários de manhã e de tarde, e o defeito só se mostrou quando um foi gravado à
 * noite. Vale como lembrete de que este erro não depende do fuso do leitor — ele
 * está na conversão, e é o mesmo para todo mundo.
 */
function vc_data_curta( ?int $post_id = null ): string {
	return (string) get_the_date( 'd/m/Y', $post_id );
}

/**
 * Todos os temas, do mais cheio para o mais vazio; empate vai por ordem
 * alfabética, em português.
 *
 * @param bool $hide_empty Se deve esconder categorias sem posts (padrão: true).
 * @return array<int, WP_Term>
 */
function vc_temas_ordenados( bool $hide_empty = true ): array {
	$termos = get_terms(
		array(
			'taxonomy'   => 'category',
			'hide_empty' => $hide_empty,
		)
	);

	if ( is_wp_error( $termos ) || ! is_array( $termos ) ) {
		return array();
	}

	usort(
		$termos,
		static function ( $a, $b ) {
			if ( $a->count !== $b->count ) {
				return $b->count <=> $a->count;
			}
			return strcoll( $a->name, $b->name );
		}
	);

	return $termos;
}

/**
 * Retorna a lista de blogs do blogroll.
 *
 * @return array<int, array{nome: string, url: string, dominio: string, favicon: string}>
 */
function vc_blogroll_lista(): array {
	return array(
		array(
			'nome'    => 'aline Valek',
			'url'     => 'https://alinevalek.com.br/',
			'dominio' => 'alinevalek.com.br',
			'favicon' => 'alinevalek.com.br.png',
		),
		array(
			'nome'    => 'arantchans',
			'url'     => 'https://www.arantchans.com/',
			'dominio' => 'arantchans.com',
			'favicon' => 'arantchans.com.ico',
		),
		array(
			'nome'    => 'blog do TH',
			'url'     => 'https://blogdoth.bearblog.dev/blog/',
			'dominio' => 'blogdoth.bearblog.dev',
			'favicon' => 'blogdoth.bearblog.dev.png',
		),
		array(
			'nome'    => 'BMRTT',
			'url'     => 'https://bamoretti.com/',
			'dominio' => 'bamoretti.com',
			'favicon' => 'bamoretti.com.ico',
		),
		array(
			'nome'    => 'Bruno Pulis',
			'url'     => 'https://brunopulis.com',
			'dominio' => 'brunopulis.com',
			'favicon' => 'brunopulis.com.svg',
		),
		array(
			'nome'    => 'Cosmoliko',
			'url'     => 'https://cosmoliko.com/',
			'dominio' => 'cosmoliko.com',
			'favicon' => 'cosmoliko.com.ico',
		),
		array(
			'nome'    => 'daniel Santos',
			'url'     => 'https://danielsantos.org/',
			'dominio' => 'danielsantos.org',
			'favicon' => 'danielsantos.org.ico',
		),
		array(
			'nome'    => 'Deniac',
			'url'     => 'https://deniac.com/',
			'dominio' => 'deniac.com',
			'favicon' => 'deniac.com.png',
		),
		array(
			'nome'    => 'Gustavo Ribeiro',
			'url'     => 'https://gustavoribeiro.net/blog',
			'dominio' => 'gustavoribeiro.net',
			'favicon' => 'gustavoribeiro.net.png',
		),
		array(
			'nome'    => 'Igor Medeiroz',
			'url'     => 'https://igormedeiroz.com/',
			'dominio' => 'igormedeiroz.com',
			'favicon' => 'igormedeiroz.com.ico',
		),
		array(
			'nome'    => 'Inventando Assunto',
			'url'     => 'https://www.inventandoassunto.com/',
			'dominio' => 'inventandoassunto.com',
			'favicon' => 'inventandoassunto.com.ico',
		),
		array(
			'nome'    => 'Irrelefante',
			'url'     => 'https://irrelefante.com.br/',
			'dominio' => 'irrelefante.com.br',
			'favicon' => 'irrelefante.com.br.png',
		),
		array(
			'nome'    => 'Limonada',
			'url'     => 'https://limaoquenada.blogspot.com/',
			'dominio' => 'limaoquenada.blogspot.com',
			'favicon' => 'limaoquenada.blogspot.com.ico',
		),
		array(
			'nome'    => 'Maira Namba',
			'url'     => 'https://www.mairanamba.com/',
			'dominio' => 'mairanamba.com',
			'favicon' => 'mairanamba.com.png',
		),
		array(
			'nome'    => 'Manual do Usuário',
			'url'     => 'https://manualdousuario.net',
			'dominio' => 'manualdousuario.net',
			'favicon' => 'manualdousuario.net.png',
		),
		array(
			'nome'    => 'Marcos Ramon',
			'url'     => 'https://marcosramon.net/',
			'dominio' => 'marcosramon.net',
			'favicon' => 'marcosramon.net.png',
		),
		array(
			'nome'    => 'meu Tédio',
			'url'     => 'https://www.meutedio.com/',
			'dominio' => 'meutedio.com',
			'favicon' => 'meutedio.com.ico',
		),
		array(
			'nome'    => 'o sol na cabeça',
			'url'     => 'https://osolnacabeca.com.br/',
			'dominio' => 'osolnacabeca.com.br',
			'favicon' => 'osolnacabeca.com.br.png',
		),
		array(
			'nome'    => 'prazer, Willian',
			'url'     => 'https://prazerwillian.blogspot.com/',
			'dominio' => 'prazerwillian.blogspot.com',
			'favicon' => 'prazerwillian.blogspot.com.ico',
		),
		array(
			'nome'    => 'Rua da Feira 🥬',
			'url'     => 'https://ruadafeira.varzea.recife.br/',
			'dominio' => 'ruadafeira.varzea.recife.br',
			'favicon' => 'ruadafeira.varzea.recife.br.svg',
		),
		array(
			'nome'    => 'Taddone',
			'url'     => 'https://www.taddone.it/',
			'dominio' => 'taddone.it',
			'favicon' => 'taddone.it.png',
		),
		array(
			'nome'    => 'tech Demo',
			'url'     => 'https://techdemo.bearblog.dev/',
			'dominio' => 'techdemo.bearblog.dev',
			'favicon' => 'techdemo.bearblog.dev.png',
		),
		array(
			'nome'    => '🛌 Eu não quero sair da cama.',
			'url'     => 'https://heyimbriel.bearblog.dev/',
			'dominio' => 'heyimbriel.bearblog.dev',
			'favicon' => 'heyimbriel.bearblog.dev.png',
		),
	);
}

/* -------------------------------------------------------------------------
   A PAGINAÇÃO
   ------------------------------------------------------------------------- */
/**
 * A paginação da lista, no desenho do site.
 *
 * A CONTA É DO NÚCLEO: `paginate_links()` calcula as páginas e monta os
 * endereços. O que este código faz é vestir o resultado com as classes do site
 * (`.paginacao__lista`, `.paginacao__botao`), porque o CSS que desenha o pager
 * já existia e não valia a pena reescrevê-lo no desenho do núcleo.
 *
 * As setas aparecem SEMPRE e ficam apagadas na ponta — é o que o site faz. O
 * `paginate_links()` sozinho omitiria a seta quando não há para onde ir, e o
 * pager mudaria de largura a cada troca de página.
 *
 * @param int    $total Total de páginas.
 * @param int    $atual Página atual.
 * @param string $base  Molde do endereço com `%#%`; vazio usa o do arquivo.
 */
function vc_paginacao( int $total, int $atual, string $base = '' ): void {
	if ( $total <= 1 ) {
		return;
	}

	$atual = min( max( 1, $atual ), $total );

	$args = array(
		'type'      => 'array',
		'prev_next' => false,
		'total'     => $total,
		'current'   => $atual,
		'mid_size'  => 1,
	);

	if ( '' !== $base ) {
		$args['base']   = $base;
		$args['format'] = '';
	}

	$numeros = paginate_links( $args );

	if ( ! is_array( $numeros ) ) {
		return;
	}

	$href = static function ( int $pagina ) use ( $base ): string {
		return '' !== $base
			? str_replace( '%#%', (string) $pagina, $base )
			: (string) get_pagenum_link( $pagina );
	};

	echo '<nav class="paginacao" aria-label="paginação"><ul class="paginacao__lista">';

	if ( $atual > 1 ) {
		printf(
			'<li><a class="paginacao__botao" href="%s" rel="prev" aria-label="página anterior">←</a></li>',
			esc_url( $href( $atual - 1 ) )
		);
	} else {
		echo '<li><span class="paginacao__botao paginacao__botao--off" aria-hidden="true">←</span></li>';
	}

	foreach ( $numeros as $numero ) {
		/*
		 * O núcleo escreve `class="page-numbers"` (e `current` na página atual).
		 * A classe do site entra NA FRENTE, sem tirar a do núcleo: uma folha
		 * futura que procure `.page-numbers` continua achando.
		 */
		$numero = (string) preg_replace(
			'/class="([^"]*page-numbers[^"]*)"/',
			'class="paginacao__botao $1"',
			(string) $numero
		);

		echo '<li>' . $numero . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- marcação do núcleo.
	}

	if ( $atual < $total ) {
		printf(
			'<li><a class="paginacao__botao" href="%s" rel="next" aria-label="próxima página">→</a></li>',
			esc_url( $href( $atual + 1 ) )
		);
	} else {
		echo '<li><span class="paginacao__botao paginacao__botao--off" aria-hidden="true">→</span></li>';
	}

	echo '</ul></nav>';
}

/* -------------------------------------------------------------------------
   COMENTÁRIOS: DESLIGADOS
   ------------------------------------------------------------------------- */
/* -------------------------------------------------------------------------
   COMENTÁRIOS E CONVERSA: FORMATO ZEN, MINIMALISTA E COM MODERAÇÃO
   ------------------------------------------------------------------------- */
/*
 * O site tem comentários nativos e suporte a Webmentions/pingbacks da IndieWeb.
 *
 * Princípios do desenho:
 *  1. Sem ruído, sem avatares pesados de terceiros, sem captchas invasivos.
 *  2. Honeypot invisível (campo armadilha para robôs de spam).
 *  3. Moderação humana prévia para quem comenta pela primeira vez.
 *  4. Compatível com Webmentions do fediverso e outros blogs.
 */
add_action(
	'after_setup_theme',
	static function (): void {
		add_post_type_support( 'post', 'comments' );
		add_post_type_support( 'post', 'trackbacks' );
	}
);

// Honeypot anti-spam invisível
add_filter(
	'comment_form_default_fields',
	static function ( array $fields ): array {
		// Adiciona campo invisível que humanos não preenchem
		$fields['vc_hp_check'] = '<p class="vc-hp-field" aria-hidden="true">'
			. '<label for="vc_hp_website">se você é humano, deixe este campo em branco</label>'
			. '<input type="text" name="vc_hp_website" id="vc_hp_website" tabindex="-1" autocomplete="off" value="" />'
			. '</p>';
		return $fields;
	}
);

// Não exigir e-mail obrigatoriamente
add_filter( 'pre_option_require_name_email', '__return_zero' );

// Normalizar URL do autor e exigir e-mail ou site válido para visitantes não logados
add_filter(
	'preprocess_comment',
	static function ( array $commentdata ): array {
		// Se o campo honeypot foi preenchido, é um bot de spam
		if ( ! empty( $_POST['vc_hp_website'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			wp_die( 'comentário identificado como mensagem indesejada (spam) pelo filtro automatizado.', 'mensagem indesejada detectada', array( 'response' => 403 ) );
		}

		// Se o autor digitou site/blog sem protocolo (ex.: viniciuscodes.com.br), adiciona https://
		if ( ! empty( $commentdata['comment_author_url'] ) ) {
			$url = trim( $commentdata['comment_author_url'] );
			if ( ! preg_match( '#^https?://#i', $url ) ) {
				$commentdata['comment_author_url'] = 'https://' . $url;
			} else {
				$commentdata['comment_author_url'] = $url;
			}
		}

		// Para comentários comuns de visitantes não logados, exige ao menos e-mail válido ou site válido
		$comment_type = isset( $commentdata['comment_type'] ) ? (string) $commentdata['comment_type'] : '';
		$is_standard  = ( '' === $comment_type || 'comment' === $comment_type );
		$is_guest     = empty( $commentdata['user_id'] ) && ! is_user_logged_in();

		if ( $is_standard && $is_guest ) {
			$email     = isset( $commentdata['comment_author_email'] ) ? trim( (string) $commentdata['comment_author_email'] ) : '';
			$url       = isset( $commentdata['comment_author_url'] ) ? trim( (string) $commentdata['comment_author_url'] ) : '';
			$has_email = ( '' !== $email && false !== is_email( $email ) );

			$has_url = false;
			if ( '' !== $url ) {
				$validated_url = filter_var( $url, FILTER_VALIDATE_URL );
				$host          = $validated_url ? wp_parse_url( $validated_url, PHP_URL_HOST ) : '';
				$has_url       = ( ! empty( $host ) && str_contains( $host, '.' ) );
			}

			if ( ! $has_email && ! $has_url ) {
				wp_die(
					'para publicar um comentário, informe pelo menos um e-mail válido ou o endereço do seu site/blog.',
					'identificação necessária',
					array(
						'response'  => 400,
						'back_link' => true,
					)
				);
			}
		}

		return $commentdata;
	}
);

/*
 * AS REGRAS DE URL PRECISAM SER REGRAVADAS quando CPTs ou taxonomias mudam.
 */
add_action(
	'init',
	static function (): void {
		$vc_versao = '2026-10-01-novideos';

		if ( get_option( 'vc_rewrite_versao' ) === $vc_versao ) {
			return;
		}

		flush_rewrite_rules( false );
		update_option( 'vc_rewrite_versao', $vc_versao, false );
	},
	20
);


/* -------------------------------------------------------------------------
   OS ÍCONES DO CONTEÚDO IMPORTADO
   ------------------------------------------------------------------------- */
/**
 * Troca os marcadores de ícone do conteúdo importado pelo SVG de verdade.
 *
 * O HTML que veio do WordPress antigo marca cada ícone com um espaço vazio e o
 * nome do arquivo: `<span class="ico" data-ico="leaf"></span>`. No site Astro
 * essa troca acontece no build; aqui ela acontece ao imprimir, com o mesmo
 * resultado — e pelo mesmo motivo: sem isso, o conteúdo importado sai com
 * buracos onde antes havia ícone.
 *
 * Roda depois de tudo que o WordPress faz com o texto (prioridade 20), porque
 * o último a mexer no conteúdo deve ser quem desenha o ícone.
 */
function vc_render_icones( string $html ): string {
	return (string) preg_replace_callback(
		'/<span class="ico" data-ico="([a-z0-9-]+)"><\/span>/',
		static fn( array $achado ): string => vc_icone( $achado[1], 20 ),
		$html
	);
}
add_filter( 'the_content', 'vc_render_icones', 20 );

/* -------------------------------------------------------------------------
   O MARCADOR DE LINK EXTERNO
   ------------------------------------------------------------------------- */
/**
 * Marca, no INÍCIO, os links que levam para fora do site.
 *
 * POR QUE NO INÍCIO. A leitura de um link vai da esquerda para a direita, e a
 * decisão de clicar vem junto: saber ANTES que o destino é outro site é o que
 * evita a surpresa de sair sem querer. No fim do link, o aviso chega depois de
 * a decisão já ter sido tomada.
 *
 * O ícone sai `aria-hidden` (o `vc_icone()` já o marca assim quando não recebe
 * rótulo), porque a informação útil para quem não vê a tela está no texto
 * escondido "(link externo)". Anunciar os dois faria o leitor de tela dizer a
 * mesma coisa duas vezes.
 *
 * O que NÃO recebe a marca: link relativo, âncora, `mailto:`, `tel:`, o próprio
 * domínio (com ou sem `www`) e link cujo conteúdo é só uma imagem — nesse caso o
 * marcador apareceria antes da figura, como um enfeite solto.
 *
 * Roda na prioridade 30, DEPOIS de `vc_render_icones()` (20): os ícones do
 * conteúdo importado precisam já estar no lugar, senão a marca entraria no meio
 * de uma troca que ainda ia acontecer.
 *
 * @param string $html O conteúdo já filtrado pelo WordPress.
 */
function vc_marcar_links_externos( string $html ): string {
	if ( '' === $html || false === stripos( $html, '<a ' ) ) {
		return $html;
	}

	$host_do_site = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$host_do_site = (string) preg_replace( '/^www\./', '', $host_do_site );

	return (string) preg_replace_callback(
		'/<a\b([^>]*)>(.*?)<\/a>/is',
		static function ( array $achado ) use ( $host_do_site ): string {
			$atributos = $achado[1];
			$dentro    = $achado[2];

			if ( ! preg_match( '/\bhref\s*=\s*["\']([^"\']+)["\']/i', $atributos, $alvo ) ) {
				return $achado[0];
			}

			$endereco = html_entity_decode( $alvo[1], ENT_QUOTES, 'UTF-8' );

			/* Só http(s) absoluto interessa; o resto é interno por definição. */
			if ( 0 !== stripos( $endereco, 'http://' ) && 0 !== stripos( $endereco, 'https://' ) ) {
				return $achado[0];
			}

			$host = strtolower( (string) wp_parse_url( $endereco, PHP_URL_HOST ) );
			$host = (string) preg_replace( '/^www\./', '', $host );

			if ( '' === $host || $host === $host_do_site ) {
				return $achado[0];
			}

			/* Já marcado: o mesmo conteúdo pode passar por este filtro mais de uma vez. */
			if ( false !== strpos( $dentro, 'link-externo__icone' ) ) {
				return $achado[0];
			}

			/* Link que é só imagem ou ícone social: o marcador ficaria solto ao lado dele. */
			if ( preg_match( '/^\s*<(?:img|svg)\b/i', $dentro ) || false !== strpos( $atributos, 'wp-block-social-link-anchor' ) ) {
				return $achado[0];
			}

			// Adiciona a classe link-externo à tag âncora
			if ( preg_match( '/\bclass=["\']([^"\']*)["\']/i', $atributos, $m_class ) ) {
				$nova_classe = trim( $m_class[1] . ' link-externo' );
				$atributos   = preg_replace( '/\bclass=["\'][^"\']*["\']/i', 'class="' . esc_attr( $nova_classe ) . '"', $atributos );
			} else {
				$atributos .= ' class="link-externo"';
			}

			return '<a' . $atributos . '>'
				. '<span class="link-externo__texto">' . $dentro . '</span>'
				. vc_icone( 'external-link', 14, 'link-externo__icone' )
				. '<span class="visually-hidden">(link externo)</span>'
				. '</a>';
		},
		$html
	);
}
add_filter( 'the_content', 'vc_marcar_links_externos', 30 );

/**
 * Tira o texto do marcador dos RESUMOS.
 *
 * Medido depois de publicar: a marca aparecia em `<meta name="description">`,
 * `og:description` e `twitter:description` como "Joe Reis e Matt Housley (link
 * externo)Fundamentos de Engenharia de Dados". A causa e o caminho do resumo:
 * `vc_descricao()` chama `get_the_excerpt()`, que aplica os filtros de
 * `the_content` (e portanto injeta o marcador) e so DEPOIS remove as tags — o
 * icone sai, o texto escondido fica, e ainda cola na palavra seguinte.
 *
 * A correcao e aqui e nao dentro de `vc_descricao()` de proposito: qualquer
 * outro consumidor de resumo (o feed, uma listagem) sofreria do mesmo vazamento,
 * e o resumo e um texto de leitura, nao o link. O aviso de link externo vale no
 * lugar onde se clica, e nao num paragrafo que so descreve a pagina.
 */
add_filter(
	'get_the_excerpt',
	static function ( string $trecho ): string {
		return str_replace( '(link externo)', '', $trecho );
	},
	20
);

/*
 * O site é escrito em português, e o `lang` do documento dizia "en-US" porque a
 * instalação está configurada em inglês. Isso engana leitor de tela — que passa
 * a aplicar regras de pronúncia de outro idioma — e enfraquece a página para
 * buscadores, que usam o atributo para decidir a que público ela serve.
 */
add_filter(
	'language_attributes',
	static function ( string $saida ): string {
		return (string) preg_replace( '/lang="[^"]*"/', 'lang="pt-BR"', $saida, 1 );
	}
);

/* -------------------------------------------------------------------------
   NOTAS RELACIONADAS
   ------------------------------------------------------------------------- */
/**
 * Os textos mais próximos deste, por tema em comum.
 *
 * O critério é o mesmo do site, mas a conta é mais simples: lá cada nota é
 * pontuada por vários sinais (temas, palavras em comum, links entre notas)
 * e as três melhores entram. Aqui a única pergunta é quantos temas os dois
 * textos dividem — quem divide dois vem antes de quem divide um, e empate
 * desempata pela data mais recente.
 *
 * A diferença é de propósito: uma consulta com `tax_query` é previsível e
 * barata, e a lista continua fazendo sentido. Inventar uma pontuação parecida
 * com a do site daria um resultado quase igual com muito mais código para
 * manter — e "quase igual" não vale o preço.
 *
 * @return array<int, array{post: WP_Post, comuns: int, tema: string}>
 */
function vc_relacionadas( int $post_id, int $limite = 3 ): array {
	$ids = wp_get_post_terms( $post_id, 'category', array( 'fields' => 'ids' ) );

	if ( is_wp_error( $ids ) || empty( $ids ) ) {
		return array();
	}

	$candidatos = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 30,
			'post__not_in'   => array( $post_id ),
			'no_found_rows'  => true,
			'tax_query'      => array(
				array(
					'taxonomy' => 'category',
					'field'    => 'term_id',
					'terms'    => $ids,
				),
			),
		)
	);

	$pontuados = array();

	foreach ( $candidatos as $candidato ) {
		$termos = wp_get_post_terms( $candidato->ID, 'category' );

		if ( is_wp_error( $termos ) ) {
			continue;
		}

		$comuns = array();
		foreach ( $termos as $termo ) {
			if ( in_array( $termo->term_id, $ids, true ) ) {
				$comuns[] = $termo->name;
			}
		}

		if ( empty( $comuns ) ) {
			continue;
		}

		$pontuados[] = array(
			'post'   => $candidato,
			'comuns' => count( $comuns ),
			// O motivo que aparece na lista é o primeiro tema dividido — o mesmo
			// texto que o site usa na linha "no mesmo tema: ...".
			'tema'   => $comuns[0],
		);
	}

	usort(
		$pontuados,
		static function ( array $a, array $b ): int {
			if ( $a['comuns'] !== $b['comuns'] ) {
				return $b['comuns'] <=> $a['comuns'];
			}
			return strtotime( $b['post']->post_date ) <=> strtotime( $a['post']->post_date );
		}
	);

	return array_slice( $pontuados, 0, $limite );
}

/* -------------------------------------------------------------------------
   MODELOS DE PÁGINA EM SUBPASTA
   ------------------------------------------------------------------------- */
/*
 * O WordPress procura modelos de página na raiz do tema, e não dentro de
 * pastas. Como as páginas que dependem de consulta moram em `page-templates/`,
 * elas precisam ser declaradas — sem isto o painel não oferece a opção, e a
 * página cairia no `page.php` sem ninguém entender por quê.
 */
add_filter(
	'theme_page_templates',
	static function ( array $modelos ): array {
		$modelos['page-templates/lista-de-posts.php'] = 'Lista de todos os textos';
		return $modelos;
	}
);

/* -------------------------------------------------------------------------
   QUANTAS NOTAS A HOME MOSTRA
   ------------------------------------------------------------------------- */
/*
 * Oito, como no site.
 *
 * O número não é escolha nova: está no código do site (`posts.slice(0, 8)`). A
 * home é a porta de entrada, e o caminho para o resto é o link "ver todos os
 * posts" — que só faz sentido porque a lista termina em algum lugar.
 *
 * Sem isto, a home listava as vinte e quatro notas e virava uma segunda página
 * `/posts/`, com um link no fim convidando a ver... a mesma lista. Medido: 61 KB
 * de HTML contra 41 KB do site, quase toda a diferença em linhas repetidas.
 *
 * Isto mexe SÓ na consulta principal da home: o arquivo de um tema e a página
 * `/posts/` têm consulta própria e não passam por aqui, e o painel fica de fora
 * pelo `is_admin()` — no painel, "oito por página" seria uma lista pela metade
 * que ninguém pediu.
 */
add_action(
	'pre_get_posts',
	static function ( $consulta ) {
		if ( is_admin() || ! $consulta->is_main_query() || ! $consulta->is_home() ) {
			return;
		}

		$consulta->set( 'post_type', 'post' );
		$consulta->set( 'posts_per_page', 10 );
	}
);

/* -------------------------------------------------------------------------
   O QUE O WORDPRESS CARREGA E AQUI NÃO É USADO
   ------------------------------------------------------------------------- */
/*
 * O WordPress é um sistema de blocos, e carrega o CSS dos blocos, os presets de
 * cor e tipografia dele e o CSS do editor clássico em TODA página — mesmo num
 * tema que não usa bloco nenhum. Medido nesta instalação: cinco folhas, com 107
 * ocorrências de variáveis de preset no HTML da home.
 *
 * Não é questão de gosto. Esse CSS traz `--wp--preset--*` e regras `.wp-block-*`
 * que competem em especificidade com o CSS do site: o tamanho de um `h1` passaria
 * a depender de qual folha o navegador aplica por último, e o desenho oscilaria
 * entre páginas conforme o conteúdo de cada uma. Era o mesmo problema que o
 * painel do Sveltia tinha.
 *
 * `wp_dequeue_style()` remove a folha e também o CSS embutido pendurado nela (a
 * parte que aparece no HTML como `-inline-css`), porque o WordPress só imprime o
 * que está na fila. Só que desenfileirar, aqui, NÃO BASTOU: medido no HTML da
 * home, `global-styles` continuava saindo depois de o desenfileiramento rodar na
 * prioridade 20, e o diagnóstico dos ganchos mostrou por quê — o núcleo registra
 * esse estilo por mais de um caminho, e tirar da fila não impede o segundo.
 *
 * O CAMINHO ATÉ AQUI FOI MEDIDO, porque o óbvio não funcionou. Desenfileirar na
 * prioridade 20 removeu quatro das cinco folhas — e o bloco com os presets de cor
 * continuou saindo no HTML. O diagnóstico dos ganchos mostrou por quê, e a
 * resposta estava no lugar menos provável:
 *
 *     == wp_footer
 *        prioridade 1  wp_enqueue_global_styles
 *        prioridade 1  wp_enqueue_stored_styles
 *
 * O núcleo registra esses dois TAMBÉM no rodapé. Limpar o `<head>` deixava o
 * rodapé enfileirar de novo, e o CSS voltava. Então a remoção precisa acontecer
 * nos dois ganchos, e antes que o rodapé chegue — por isso ela fica aqui, no
 * carregamento do arquivo, e não dentro de um retorno de chamada.
 *
 * Nada disso toca o EDITOR: o painel usa os ganchos `enqueue_block_*`, que não
 * estão sendo alterados. O que sai é só o que o visitante recebia sem uso.
 */
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles_custom_css' );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_stored_styles' );
remove_action( 'wp_enqueue_scripts', 'wp_common_block_scripts_and_styles' );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_classic_theme_styles' );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
remove_action( 'wp_enqueue_scripts', 'wp_enqueue_block_template_skip_link' );
remove_action( 'wp_enqueue_scripts', array( 'WP_Duotone', 'output_block_styles' ), 9 );
remove_action( 'wp_enqueue_scripts', array( 'WP_Duotone', 'output_global_styles' ), 11 );

/*
 * A folha do bloco de galeria, que o núcleo enfileira SOZINHA quando há uma
 * galeria na página — e que, por isso, escapou da limpeza acima.
 *
 * Ela não é inofensiva aqui: traz `max-width: 100% !important` na imagem e
 * largura em `calc(50% - ...)` na figura, tudo dimensionado para o layout do
 * `.is-layout-flex` do núcleo, que este tema não carrega. Medido: as imagens
 * saíam com 46px dentro de uma grade de três colunas de 211px.
 *
 * As regras da galeria do site estão no `global.css`, junto das outras regras
 * de bloco. São duas prioridades porque o núcleo enfileira a folha em dois
 * momentos: junto das demais, antes da impressão do `<head>`, e durante a
 * renderização do bloco, quando o que entra tarde é impresso no rodapé.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_dequeue_style( 'wp-block-gallery' );
	},
	20
);

add_action(
	'wp_footer',
	static function () {
		wp_dequeue_style( 'wp-block-gallery' );
	},
	1
);

remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
remove_action( 'wp_footer', 'wp_enqueue_stored_styles', 1 );

remove_action( 'wp_head', 'wp_enqueue_img_auto_sizes_contain_css_fix', 0 );
remove_action( 'wp_head', 'wp_print_auto_sizes_contain_css_fix', 1 );
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );

// Desativa sizes="auto" do WP 6.7+/7.x em imagens lazy (evita colapso contain:size e rajada simultanea no 1o acesso).
add_filter( 'wp_img_tag_add_auto_sizes', '__return_false' );

// Informa ao navegador a largura real da coluna editorial (.layout max-width: 680px com 1.25rem de padding = 640px).
add_filter(
	'wp_calculate_image_sizes',
	static function ( string $sizes, $size ): string {
		$width = is_array( $size ) && ! empty( $size[0] ) ? (int) $size[0] : 0;
		if ( $width > 0 && $width < 640 ) {
			return sprintf( '(max-width: %1$dpx) 100vw, %1$dpx', $width );
		}
		return '(max-width: 680px) calc(100vw - 2.5rem), 640px';
	},
	10,
	2
);

add_action(
	'wp_enqueue_scripts',
	static function () {
		foreach (
			array(
				'global-styles',             // presets de cor, tipografia e espaçamento
				'core-block-supports',       // regras geradas pelas opções de cada bloco
				'wp-block-library',          // CSS dos blocos de conteúdo
				'wp-block-library-theme',    // ajustes dos blocos dentro do tema
				'classic-theme-styles',      // CSS do editor clássico
				'wp-img-auto-sizes-contain', // correção de tamanho de imagem
				'wp-emoji-styles',           // folha dos emojis
			) as $folha ) {
			wp_dequeue_style( $folha );
		}

		/*
		 * Os emojis não são só uma folha: vêm com um script que busca um sprite em
		 * `s.w.org` e com um `dns-prefetch` apontando para lá. O site não usa emoji
		 * do motor do WordPress, e o visitante não deve abrir conexão com terceiros
		 * por causa de um recurso que ninguém pediu.
		 *
		 * Os filtros de feed e de e-mail saem junto: eles trocam emoji por imagem
		 * do mesmo sprite, e o site original publicava emoji como texto.
		 */
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_filter( 'the_content_feed', 'wp_staticize_emoji' );
		remove_filter( 'comment_text_rss', 'wp_staticize_emoji' );
		remove_filter( 'wp_mail', 'wp_staticize_emoji_for_email' );
		add_filter( 'emoji_svg_url', '__return_false' );
		add_filter(
			'wp_resource_hints',
			static function ( $enderecos, $relacao ) {
				if ( 'dns-prefetch' !== $relacao ) {
					return $enderecos;
				}

				return array_filter(
					$enderecos,
					static function ( $endereco ) {
						return false === strpos( (string) $endereco, 's.w.org' );
					}
				);
			},
			10,
			2
		);
	},
	20
);

/* -------------------------------------------------------------------------
   CABEÇA DAS PÁGINAS: CANÔNICO, TÍTULO E DESCRIÇÃO
   ------------------------------------------------------------------------- */
/*
 * O núcleo só imprime `rel=canonical` em páginas singulares — a home e os
 * arquivos de tema ficavam sem nenhum, medido. A etiqueta do núcleo sai e o
 * `header.php` escreve a sua para toda página, com a mesma URL que o sitemap
 * anuncia.
 */
remove_action( 'wp_head', 'rel_canonical' );

/*
 * `feed_links_extra` anuncia um feed por arquivo (`/tema/marketing/feed/`) e
 * um por texto (`/nome-do-texto/feed/`). O site tem UM feed, em `/feed.xml`, e
 * quem assina não precisa escolher entre três endereços que entregam a mesma
 * coisa. O anúncio do feed único é escrito à mão no `header.php`.
 */
remove_action( 'wp_head', 'feed_links_extra', 3 );

/**
 * O endereço canônico da página que está sendo servida.
 */
function vc_canonical(): string {
	$url = '';

	if ( is_singular() ) {
		$url = (string) get_permalink( (int) get_queried_object_id() );
	} elseif ( is_front_page() || is_home() ) {
		$url = home_url( '/' );
	} elseif ( is_post_type_archive() ) {
		/*
		 * O ARQUIVO DE UM TIPO DE CONTEÚDO — o caso de `/videos/`.
		 *
		 * Este ramo nasceu de uma medição no ar, e não de uma suspeita: sem ele o
		 * endereço não casava com nenhum dos casos acima, a variável saía vazia e
		 * o `if` do fim a mandava para a home. O resultado é que a página criada
		 * para ser indexada avisava ao buscador que ela era DUPLICATA DA HOME —
		 * exatamente o contrário do que o hub existe para fazer.
		 *
		 * `get_queried_object()` devolve o objeto do tipo (`WP_Post_Type`), e não
		 * o nome solto: assim funciona igual para este tipo e para qualquer outro
		 * que venha depois, sem depender de `get_query_var()`.
		 */
		$tipo = get_queried_object();
		$url  = ( $tipo instanceof WP_Post_Type ) ? (string) get_post_type_archive_link( $tipo->name ) : '';
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$termo = get_queried_object();
		$url   = ( $termo instanceof WP_Term ) ? (string) get_term_link( $termo ) : '';
	} elseif ( is_author() ) {
		$autor = get_queried_object();
		$url   = ( $autor instanceof WP_User ) ? (string) get_author_posts_url( $autor->ID ) : '';
	}

	if ( '' === $url || is_wp_error( $url ) ) {
		$url = home_url( '/' );
	}

	/* A página 2 de um arquivo aponta para si mesma, e não para a primeira. */
	if ( is_paged() ) {
		$paginada = get_pagenum_link( (int) get_query_var( 'paged' ) );

		if ( is_string( $paginada ) && '' !== $paginada ) {
			$url = $paginada;
		}
	}

	return $url;
}

/**
 * A descrição da página, para a meta tag e para as prévias de link.
 *
 * UM LUGAR SÓ, e é o ponto. Antes a conta morava no `header.php` e perguntava
 * `is_singular()` — e o `/posts/` é uma PÁGINA, então caía no ramo do singular,
 * não achava resumo nem conteúdo (o corpo dele é gerado por template) e saía sem
 * descrição nenhuma. Uma página que descreve o blog inteiro ficava sem a frase
 * que o Google mostra.
 */
function vc_descricao(): string {
	$padrao = get_bloginfo( 'description' ) ?: 'Tecnologia, dados e vida — um blog pessoal de Vinicius Codes.';
	$texto  = '';

	if ( is_front_page() ) {
		/*
		 * A home usa a descrição longa, e não a tagline: é a página que o Google
		 * mostra para quem procura pelo nome do blog, e ali cabe o que o blog
		 * cobre, não só o que ele é. É a mesma frase do site Astro.
		 */
		$texto = 'Tecnologia, dados e vida — blog pessoal de Vinicius Codes. Textos sobre tecnologia, autismo e TDAH (AuDHD), leituras e vida em Curitiba.';
	} elseif ( is_singular() ) {
		$id = (int) get_queried_object_id();

		if ( is_page_template( 'page-templates/lista-de-posts.php' ) ) {
			$total = (int) wp_count_posts( 'post' )->publish;
			/* translators: %d: número de textos publicados. */
			$texto = sprintf( 'Os %d textos do blog pessoal de Vinicius Codes, do mais recente para o mais antigo.', $total );
		} elseif ( is_page( 'leituras' ) || is_page_template( 'page-leituras.php' ) ) {
			$texto = 'O que estou lendo agora, os livros que já concluí, os que abandonei pelo caminho e a minha estante completa sincronizada com o Notion.';
		} else {
			$texto = (string) get_the_excerpt( $id );

			if ( '' === trim( $texto ) ) {
				$texto = wp_trim_words( wp_strip_all_tags( (string) get_post_field( 'post_content', $id ) ), 30 );
			}
		}
	} elseif ( is_category() ) {
		$termo = get_queried_object();

		if ( $termo instanceof WP_Term ) {
			/* translators: %s: nome do tema. */
			$texto = sprintf( 'Tema %s do blog pessoal de Vinicius Codes.', $termo->name );
		}
	}

	$texto = trim( (string) preg_replace( '/\s+/', ' ', wp_strip_all_tags( $texto ) ) );

	if ( '' === $texto ) {
		$texto = $padrao;
	}

	return (string) wp_html_excerpt( $texto, 158, '…' );
}

/*
 * O título, igual ao do site: "Título · @viniciuscodes".
 *
 * O WordPress usava "Título – Vinicius Codes" no `<title>` enquanto o `og:title`
 * dizia "Título · @viniciuscodes" — duas versões do mesmo título em prévia de
 * link e em resultado de busca. Agora as duas saem daqui, com o mesmo separador
 * do site.
 *
 * A home é a exceção: lá o título é o do site, sem o handle repetido.
 */
add_filter( 'document_title_separator', static fn(): string => '·' );

add_filter(
	'document_title_parts',
	static function ( array $partes ): array {
		if ( is_front_page() || is_home() ) {
			return array( 'title' => '@viniciuscodes' );
		}


		$partes['title'] = mb_strtolower( (string) ( $partes['title'] ?? '' ), 'UTF-8' );
		$partes['site']  = '@viniciuscodes';

		return $partes;
	}
);

/* -------------------------------------------------------------------------
   A MANIFESTAÇÃO DO APP
   ------------------------------------------------------------------------- */
/*
 * Servida em `/manifest.webmanifest` por um gancho, e não publicada como
 * arquivo: os dois ícones vivem na biblioteca de mídia, cujo endereço muda de
 * servidor para servidor. Um arquivo estático apontaria para o lugar errado
 * depois da publicação.
 *
 * Sem `add_rewrite_rule` de propósito: o caminho é comparado direto no
 * `template_redirect`, então não depende de as regras de reescrita terem sido
 * regravadas no servidor novo.
 */
add_action(
	'template_redirect',
	static function (): void {
		$caminho = (string) wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );

		if ( '/manifest.webmanifest' !== $caminho ) {
			return;
		}

		$icones = array();

		foreach ( array( 'icon-192.png' => '192x192', 'icon-512.png' => '512x512' ) as $arquivo => $tamanho ) {
			$url = vc_midia( $arquivo );

			if ( '' !== $url ) {
				$icones[] = array(
					'src'     => $url,
					'sizes'   => $tamanho,
					'type'    => 'image/png',
					'purpose' => 'any',
				);
			}
		}

		$manifesto = array(
			'name'             => 'viniciuscodes',
			'short_name'       => 'viniciuscodes',
			'description'      => get_bloginfo( 'description' ) ?: 'Tecnologia, dados e vida — um blog pessoal de Vinicius Codes.',
			'start_url'        => '/',
			'scope'            => '/',
			'display'          => 'standalone',
			'lang'             => 'pt-BR',
			'dir'              => 'ltr',
			'background_color' => '#faf9f5',
			'theme_color'      => '#faf9f5',
			'icons'            => $icones,
		);

		status_header( 200 );
		header( 'Content-Type: application/manifest+json; charset=utf-8' );

		echo wp_json_encode( $manifesto );

		exit;
	},
	1
);



/* -------------------------------------------------------------------------
   CONEXÕES HIPERTEXTUAIS AUTOMÁTICAS (LINKS CITADOS E BACKLINKS)
   ------------------------------------------------------------------------- */
require_once get_theme_file_path( 'inc/post-connections.php' );

/* -------------------------------------------------------------------------
   PRESERVAR ANIMAÇÃO DE ARQUIVOS GIF
   ------------------------------------------------------------------------- */
/**
 * Garante que imagens .gif no conteúdo usem o arquivo original (full),
 * pois os redimensionamentos intermediários do GD/ImageMagick do WordPress
 * descartam os frames da animação transformando o GIF numa imagem estática.
 */
add_filter(
	'the_content',
	static function ( string $content ): string {
		if ( false === stripos( $content, '.gif' ) ) {
			return $content;
		}

		// Substitui qualquer versão redimensionada (-[largura]x[altura].gif) pela URL do GIF original
		return preg_replace_callback(
			'/(<img\s+[^>]*?src=["\'])([^"\']+?)(?:-\d+x\d+)?(\.gif)(["\'][^>]*?>)/i',
			static function ( array $m ): string {
				$abertura  = $m[1];
				$base_url  = $m[2];
				$ext       = $m[3];
				$resto_tag = $m[4];

				$url_original = $base_url . $ext;

				// Remove o srcset para evitar que o navegador escolha uma miniatura estática
				$resto_tag = preg_replace( '/\s+srcset=["\'][^"\']*["\']/i', '', $resto_tag );
				$resto_tag = preg_replace( '/\s+sizes=["\'][^"\']*["\']/i', '', $resto_tag );

				return $abertura . $url_original . $resto_tag;
			},
			$content
		);
	},
	20
);

/**
 * Desativa a geração de srcset para imagens GIF na API de renderização do WordPress.
 */
add_filter(
	'wp_calculate_image_srcset',
	static function ( $sources, $size_array, $image_src ) {
		if ( is_string( $image_src ) && preg_match( '/\.gif(\?.*)?$/i', $image_src ) ) {
			return false;
		}
		return $sources;
	},
	10,
	3
);

/* -------------------------------------------------------------------------
   REDIRECIONAMENTOS DE ROTAS PODADAS (301 PERMANENTE)
   ------------------------------------------------------------------------- */
add_action(
	'template_redirect',
	static function () {
		$uri = (string) ( $_SERVER['REQUEST_URI'] ?? '' );

		// Redireciona slugs antigos de categorias (/tema/...) para os novos slugs em português (301)
		$mapa_temas_301 = array(
			'54'                        => 'notas-da-semana',
			'weeknotes'                 => 'notas-da-semana',
			'engenharia-de-dados'       => 'ciencia-de-dados',
			'data-science'              => 'ciencia-de-dados',
			'criacao-conteudo-indieweb' => 'web-independente',
			'indieweb'                  => 'web-independente',
			'vibe-coding-ia'            => 'programacao-com-ia',
			'vibe-coding-e-ia'          => 'programacao-com-ia',
			'pets'                      => 'cachorros',
			'produtividade-saudavel'    => 'produtividade',
		);
		if ( preg_match( '#^/tema/([^/?\#]+)(/.*)?$#i', $uri, $m_tema ) ) {
			$slug_antigo = strtolower( $m_tema[1] );
			if ( isset( $mapa_temas_301[ $slug_antigo ] ) ) {
				$sufixo = $m_tema[2] ?? '/';
				if ( '' === $sufixo ) {
					$sufixo = '/';
				}
				wp_safe_redirect( home_url( '/tema/' . $mapa_temas_301[ $slug_antigo ] . $sufixo ), 301 );
				exit;
			}
		}

		// Redireciona /posts/ (inclusive paginação /posts/page/N/) e /home-revista/ para a home
		if ( preg_match( '#^/(posts|home-revista)/page/(\d+)(/.*)?$#i', $uri, $m ) ) {
			wp_safe_redirect( home_url( '/page/' . (int) $m[2] . '/' ), 301 );
			exit;
		}
		if ( preg_match( '#^/(posts|home-revista)(/.*)?(\?.*)?$#i', $uri ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}

		// Redireciona notas, microblog ou vídeos extintos para a home
		if ( preg_match( '#^/(notas|microblog|videos?)(/.*)?$#i', $uri ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}

		// Redireciona /livros/ para /leituras/
		if ( preg_match( '#^/livros(/.*)?$#i', $uri ) ) {
			wp_safe_redirect( home_url( '/leituras/' ), 301 );
			exit;
		}

		// Redireciona páginas de catálogo/acervo/changelog/manifesto extintas para a home
		if ( preg_match( '#^/(filmes|acervo|changelog|manifesto)(/.*)?$#i', $uri ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}

		// Redireciona /canais/ ou /youtube/ para /blogroll/
		if ( preg_match( '#^/(canais|youtube)(/.*)?$#i', $uri ) ) {
			wp_safe_redirect( home_url( '/blogroll/' ), 301 );
			exit;
		}

		// Redireciona /musica/ para /
		if ( preg_match( '#^/musica(/.*)?$#i', $uri ) ) {
			wp_safe_redirect( home_url( '/' ), 301 );
			exit;
		}

		// Redireciona /feed-rss/ para /assinar/
		if ( preg_match( '#^/feed-rss(/.*)?$#i', $uri ) ) {
			wp_safe_redirect( home_url( '/assinar/' ), 301 );
			exit;
		}
	}
);

/**
 * HTML da imagem de um texto: a de destaque, se houver; senão a primeira <img> do conteúdo.
 *
 * @param int    $post_id ID do texto.
 * @param string $tamanho Tamanho registrado do WordPress.
 * @param string $carga   `eager` ou `lazy`.
 * @return string HTML da <img> ou string vazia.
 */
function vc_imagem_do_texto( int $post_id, string $tamanho = 'medium', string $carga = 'lazy' ): string {
	$atributos = array( 'loading' => $carga, 'alt' => '' );

	if ( has_post_thumbnail( $post_id ) ) {
		return (string) get_the_post_thumbnail( $post_id, $tamanho, $atributos );
	}

	$conteudo = (string) get_post_field( 'post_content', $post_id );
	if ( ! preg_match( '/<img\b[^>]*>/i', $conteudo, $tag ) ) {
		return '';
	}

	if ( preg_match( '/wp-image-(\d+)/', $tag[0], $id ) ) {
		$html = wp_get_attachment_image( (int) $id[1], $tamanho, false, $atributos );
		if ( '' !== $html ) {
			return $html;
		}
	}

	if ( preg_match( '/\bsrc=["\']([^"\']+)["\']/i', $tag[0], $src ) ) {
		return sprintf( '<img src="%s" alt="" loading="%s" decoding="async">', esc_url( $src[1] ), esc_attr( $carga ) );
	}

	return '';
}







/* -------------------------------------------------------------------------
   SITEMAP E ROBOTS: REMOVER POST_FORMAT
   ------------------------------------------------------------------------- */
add_filter(
	'wp_sitemaps_taxonomies',
	static function ( array $taxonomies ): array {
		unset( $taxonomies['post_format'] );
		return $taxonomies;
	}
);

add_filter(
	'wp_robots',
	static function ( array $robots ): array {
		if ( is_tax( 'post_format' ) ) {
			$robots['noindex'] = true;
			$robots['follow']  = true;
		}
		return $robots;
	}
);

/**
 * Google Analytics 4 (GA4) — G-YNWV5PYP90
 * Carrega apenas para visitantes (não administradores logados).
 */
add_action(
	'wp_head',
	function () {
		if ( is_user_logged_in() && current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<!-- Google tag (gtag.js) via First-Party Proxy -->
		<script async src="https://viniciuscodes.com.br/m/gtag.js?id=G-YNWV5PYP90"></script>
		<script>
			window.dataLayer = window.dataLayer || [];
			function gtag(){dataLayer.push(arguments);}
			gtag('js', new Date());
			gtag('config', 'G-YNWV5PYP90', {
				transport_url: 'https://viniciuscodes.com.br/m'
			});
		</script>
		<?php
	},
	1
);

/**
 * Impede que o plugin Webmention sobrescreva o callback editorial de `comments.php`
 * injetando seu próprio Walker padrão do WordPress em `wp_list_comments_args`.
 */
add_filter(
	'wp_list_comments_args',
	static function ( array $args ): array {
		if ( ! empty( $args['callback'] ) && isset( $args['walker'] ) ) {
			unset( $args['walker'] );
		}
		return $args;
	},
	20
);

/**
 * Usa o avatar local do tema para o autor do blog (sem depender do Gravatar).
 */
add_filter(
	'pre_get_avatar_data',
	static function ( array $args, $id_or_email ): array {
		$eh_autor = false;
		$emails   = array( 'contato@viniciuscodes.com.br', 'vinicius0102m@gmail.com' );

		if ( is_numeric( $id_or_email ) && 1 === (int) $id_or_email ) {
			$eh_autor = true;
		} elseif ( $id_or_email instanceof WP_User && 1 === (int) $id_or_email->ID ) {
			$eh_autor = true;
		} elseif ( $id_or_email instanceof WP_Comment ) {
			$email = strtolower( trim( (string) $id_or_email->comment_author_email ) );
			if ( 1 === (int) $id_or_email->user_id || in_array( $email, $emails, true ) ) {
				$eh_autor = true;
			}
		} elseif ( is_string( $id_or_email ) && in_array( strtolower( trim( $id_or_email ) ), $emails, true ) ) {
			$eh_autor = true;
		}

		if ( $eh_autor ) {
			$arquivo              = 'assets/icons/favicon.svg';
			$args['url']          = get_theme_file_uri( $arquivo ) . '?v=' . vc_asset_ver( $arquivo );
			$args['found_avatar'] = true;
		}

		return $args;
	},
	10,
	2
);

/**
 * Imprime o favicon SVG do tema também no painel administrativo e na tela de login.
 */
function vc_admin_login_favicon(): void {
	$arquivo = 'assets/icons/favicon.svg';
	$url     = get_theme_file_uri( $arquivo ) . '?v=' . vc_asset_ver( $arquivo );
	echo '<link rel="icon" href="' . esc_url( $url ) . '" type="image/svg+xml" />' . "\n";
}
add_action( 'admin_head', 'vc_admin_login_favicon' );
add_action( 'login_head', 'vc_admin_login_favicon' );

/**
 * Retorna a lista ativa de feeds RSS (sincronizada com rss.viniciuscodes.com.br)
 * para exportação em OPML 2.0.
 *
 * @return array<int, array{name: string, url: string}>
 */
function vc_blogroll_feeds_opml(): array {
	$feeds_file   = '/home/u903983301/rss-digest/feeds.json';
	$blocked_file = '/home/u903983301/rss-digest/blocked_feeds.json';

	if ( ! is_readable( $feeds_file ) ) {
		return array();
	}

	$raw = json_decode( (string) file_get_contents( $feeds_file ), true );
	if ( ! is_array( $raw ) ) {
		return array();
	}

	$blocked_urls  = array();
	$blocked_names = array();
	if ( is_readable( $blocked_file ) ) {
		$blocked = json_decode( (string) file_get_contents( $blocked_file ), true );
		if ( is_array( $blocked ) ) {
			foreach ( $blocked as $b ) {
				if ( is_array( $b ) ) {
					if ( ! empty( $b['url'] ) ) {
						$blocked_urls[ strtolower( trim( (string) $b['url'] ) ) ] = true;
					}
					if ( ! empty( $b['name'] ) ) {
						$blocked_names[ strtolower( trim( (string) $b['name'] ) ) ] = true;
					}
				} elseif ( is_string( $b ) ) {
					$blocked_names[ strtolower( trim( $b ) ) ] = true;
				}
			}
		}
	}

	$lista = array();
	$vistos = array();
	foreach ( $raw as $item ) {
		if ( ! is_array( $item ) || empty( $item['url'] ) ) {
			continue;
		}
		$url  = trim( (string) $item['url'] );
		$name = trim( (string) ( $item['name'] ?? $url ) );
		$ukey = strtolower( $url );
		$nkey = strtolower( $name );

		if ( isset( $blocked_urls[ $ukey ] ) || isset( $blocked_names[ $nkey ] ) || isset( $vistos[ $ukey ] ) ) {
			continue;
		}
		$vistos[ $ukey ] = true;
		$lista[]         = array(
			'name' => $name,
			'url'  => $url,
		);
	}

	return $lista;
}

/**
 * Serve o arquivo dinâmico /blogroll.opml em formato OPML 2.0 válido.
 */
function vc_servir_blogroll_opml(): void {
	$req_path = wp_parse_url( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), PHP_URL_PATH );
	if ( '/ai' === $req_path || '/ai/' === $req_path ) {
		wp_safe_redirect( home_url( '/ia/' ), 301 );
		exit;
	}
	if ( '/colophon' === $req_path || '/colophon/' === $req_path ) {
		wp_safe_redirect( home_url( '/colofao/' ), 301 );
		exit;
	}
	if ( '/videos' === $req_path || '/videos/' === $req_path || '/tema/videos' === $req_path || '/tema/videos/' === $req_path ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
	if ( '/blogroll.opml' !== $req_path ) {
		return;
	}

	$feeds = vc_blogroll_feeds_opml();
	$xml_esc = static function ( string $v ): string {
		return htmlspecialchars( $v, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
	};

	status_header( 200 );
	header( 'Content-Type: text/x-opml; charset=UTF-8' );
	$disp = isset( $_GET['download'] ) ? 'attachment' : 'inline';
	header( 'Content-Disposition: ' . $disp . '; filename="viniciuscodes-blogroll.opml"' );
	header( 'X-Content-Type-Options: nosniff' );

	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	echo '<opml version="2.0">' . "\n";
	echo "  <head>\n";
	echo '    <title>Blogroll de @viniciuscodes</title>' . "\n";
	echo '    <dateModified>' . esc_html( gmdate( DATE_RFC2822 ) ) . '</dateModified>' . "\n";
	echo "    <ownerName>Vinicius Oliveira</ownerName>\n";
	echo "    <docs>http://opml.org/spec2.opml</docs>\n";
	echo "  </head>\n";
	echo "  <body>\n";
	echo '    <outline text="Blogroll (@viniciuscodes)" title="Blogroll (@viniciuscodes)">' . "\n";

	foreach ( $feeds as $f ) {
		$parsed   = wp_parse_url( $f['url'] );
		$html_url = ( ! empty( $parsed['scheme'] ) && ! empty( $parsed['host'] ) )
			? $parsed['scheme'] . '://' . $parsed['host'] . '/'
			: $f['url'];
		$nome = $xml_esc( $f['name'] );

		echo '      <outline type="rss" text="' . $nome . '" title="' . $nome . '" xmlUrl="' . $xml_esc( $f['url'] ) . '" htmlUrl="' . $xml_esc( $html_url ) . '" />' . "\n";
	}

	echo "    </outline>\n";
	echo "  </body>\n";
	echo "</opml>\n";
	exit;
}
add_action( 'template_redirect', 'vc_servir_blogroll_opml', 1 );

/**
 * Shortcode [antes_depois] para comparacao interativa de duas imagens com slider.
 *
 * Uso:
 * [antes_depois antes="URL" depois="URL" alt_antes="..." alt_depois="..." legenda="..."]
 */
function vc_shortcode_antes_depois( $atts ): string {
	$atts = shortcode_atts(
		array(
			'antes'         => '',
			'depois'        => '',
			'alt_antes'     => 'Versão anterior',
			'alt_depois'    => 'Versão atual',
			'rotulo_antes'  => 'antes',
			'rotulo_depois' => 'depois',
			'legenda'       => '',
			'inicio'        => '50',
		),
		$atts,
		'antes_depois'
	);

	$antes  = esc_url( (string) $atts['antes'] );
	$depois = esc_url( (string) $atts['depois'] );

	if ( '' === $antes || '' === $depois ) {
		return '';
	}

	$alt_antes     = esc_attr( (string) $atts['alt_antes'] );
	$alt_depois    = esc_attr( (string) $atts['alt_depois'] );
	$rotulo_antes  = esc_html( (string) $atts['rotulo_antes'] );
	$rotulo_depois = esc_html( (string) $atts['rotulo_depois'] );
	$legenda       = trim( (string) $atts['legenda'] );
	$inicio        = max( 0, min( 100, (int) $atts['inicio'] ) );

	// Fallback limpo para leitores de RSS (sem JS/CSS interativo).
	if ( is_feed() ) {
		$out  = '<figure><img src="' . $antes . '" alt="' . $alt_antes . '" /><figcaption>' . $rotulo_antes . '</figcaption></figure>';
		$out .= '<figure><img src="' . $depois . '" alt="' . $alt_depois . '" /><figcaption>' . $rotulo_depois . '</figcaption></figure>';
		if ( '' !== $legenda ) {
			$out .= '<p><em>' . esc_html( $legenda ) . '</em></p>';
		}
		return $out;
	}

	$html  = '<figure class="vc-compare" data-vc-compare data-start="' . $inicio . '">';
	$html .= '<div class="vc-compare__stage">';
	$html .= '<img class="vc-compare__img vc-compare__img--after" src="' . $depois . '" alt="' . $alt_depois . '" loading="lazy" decoding="async" draggable="false" />';
	$html .= '<div class="vc-compare__before">';
	$html .= '<img class="vc-compare__img vc-compare__img--before" src="' . $antes . '" alt="' . $alt_antes . '" loading="lazy" decoding="async" draggable="false" />';
	$html .= '</div>';
	$html .= '<span class="vc-compare__label vc-compare__label--before" aria-hidden="true">' . $rotulo_antes . '</span>';
	$html .= '<span class="vc-compare__label vc-compare__label--after" aria-hidden="true">' . $rotulo_depois . '</span>';
	$html .= '<div class="vc-compare__divider" aria-hidden="true">';
	$html .= '<span class="vc-compare__handle">';
	$html .= '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><polyline points="9 18 3 12 9 6"></polyline><polyline points="15 6 21 12 15 18"></polyline></svg>';
	$html .= '</span>';
	$html .= '</div>';
	$html .= '<input class="vc-compare__range" type="range" min="0" max="100" value="' . $inicio . '" aria-label="Comparar antes e depois: arraste para a esquerda ou para a direita" />';
	$html .= '</div>';

	if ( '' !== $legenda ) {
		$html .= '<figcaption class="vc-compare__caption">' . esc_html( $legenda ) . '</figcaption>';
	}

	$html .= '</figure>';

	return $html;
}
add_shortcode( 'antes_depois', 'vc_shortcode_antes_depois' );

require_once get_theme_file_path( 'inc/contact-form.php' );
require_once get_theme_file_path( 'inc/bluesky-autopost.php' );
require_once get_theme_file_path( 'inc/admin-comments.php' );

/**
 * Estima o tempo de leitura de um texto em minutos (base 200 palavras/min).
 */
function vc_tempo_de_leitura( int $post_id ): int {
	$conteudo = wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) );
	$palavras = count( preg_split( '/\s+/u', trim( $conteudo ), -1, PREG_SPLIT_NO_EMPTY ) );
	return max( 1, (int) ceil( $palavras / 200 ) );
}

/**
 * Gera sumário (<details class="article-toc">) no início de artigos com 3+ <h2>.
 */
function vc_gerar_sumario_conteudo( string $content ): string {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || '' === $content ) {
		return $content;
	}

	$itens  = array();
	$usados = array();

	$novo_conteudo = preg_replace_callback(
		'/<h2([^>]*)>(.*?)<\/h2>/is',
		static function ( array $m ) use ( &$itens, &$usados ): string {
			$attrs = $m[1];
			$inner = $m[2];
			$texto = trim( wp_strip_all_tags( html_entity_decode( $inner, ENT_QUOTES, 'UTF-8' ) ) );

			if ( '' === $texto ) {
				return $m[0];
			}

			if ( preg_match( '/\bid\s*=\s*(["\'])([^"\']+)\1/i', $attrs, $id_match ) ) {
				$id = $id_match[2];
			} else {
				$base = sanitize_title( $texto );
				if ( '' === $base ) {
					$base = 'secao';
				}
				$id = $base;
				$n  = 2;
				while ( isset( $usados[ $id ] ) ) {
					$id = $base . '-' . $n;
					++$n;
				}
				$attrs .= ' id="' . esc_attr( $id ) . '"';
			}

			$usados[ $id ] = true;
			$itens[]       = array(
				'id'    => $id,
				'texto' => $texto,
			);

			return '<h2' . $attrs . '>' . $inner . '</h2>';
		},
		$content
	);

	if ( null === $novo_conteudo || count( $itens ) < 3 ) {
		return $content;
	}

	$toc  = '<details class="article-toc">';
	$toc .= '<summary class="article-toc__summary">neste texto</summary>';
	$toc .= '<ol class="article-toc__list">';
	foreach ( $itens as $item ) {
		$toc .= '<li><a href="#' . esc_attr( $item['id'] ) . '">' . esc_html( $item['texto'] ) . '</a></li>';
	}
	$toc .= '</ol>';
	$toc .= '</details>';

	return $toc . "\n" . $novo_conteudo;
}
add_filter( 'the_content', 'vc_gerar_sumario_conteudo', 15 );
