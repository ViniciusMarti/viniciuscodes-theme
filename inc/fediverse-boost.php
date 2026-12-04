<?php
/**
 * Otimizações de descoberta e alcance no Fediverse (ActivityPub / Mastodon / Threads).
 *
 * 1. Mapeia categorias do blog para hashtags estratégicas e ativas no Fediverse
 *    (em CamelCase para acessibilidade em leitores de tela, máx. 5 por post).
 * 2. Injeta essas hashtags tanto no array `tag` (type: Hashtag, exigido pelo Mastodon
 *    para indexação de descoberta) quanto no `content` HTML do objeto federado.
 * 3. Define um formato enxuto de post federado (título + resumo + link + hashtags)
 *    para incentivar leitura e boosts na timeline.
 *
 * @package ViniciusCodes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Converte sob demanda (com cache em disco) uma URL local .avif para .jpg (máx. 1200px),
 * garantindo 100% de compatibilidade com Bluesky, Mastodon, WhatsApp, Telegram e LinkedIn,
 * que frequentemente falham (HTTP 502) ao tentar processar og:image ou anexos em AVIF.
 *
 * @param string $url URL original da imagem.
 * @return string URL em JPEG (se convertida) ou URL original.
 */
function vc_garantir_imagem_social_jpg( string $url ): string {
	if ( '' === $url || ! class_exists( 'Imagick' ) ) {
		return $url;
	}

	$limpa = (string) strtok( $url, '?' );
	if ( ! preg_match( '/\.avif$/i', $limpa ) ) {
		return $url;
	}

	$uploads = wp_upload_dir();
	$baseurl = isset( $uploads['baseurl'] ) ? (string) $uploads['baseurl'] : '';
	$basedir = isset( $uploads['basedir'] ) ? (string) $uploads['basedir'] : '';

	if ( '' === $baseurl || '' === $basedir || 0 !== strpos( $limpa, $baseurl ) ) {
		return $url;
	}

	$rel  = substr( $limpa, strlen( $baseurl ) );
	$orig = $basedir . $rel;
	if ( ! file_exists( $orig ) ) {
		return $url;
	}

	$cache_dir = $basedir . '/vc-og-cache';
	if ( ! is_dir( $cache_dir ) ) {
		wp_mkdir_p( $cache_dir );
	}

	$slug     = sanitize_file_name( pathinfo( $orig, PATHINFO_FILENAME ) );
	$hash     = substr( md5( $rel ), 0, 10 );
	$jpg_name = $slug . '-' . $hash . '.jpg';
	$jpg_path = $cache_dir . '/' . $jpg_name;
	$jpg_url  = $baseurl . '/vc-og-cache/' . $jpg_name;

	if ( ! file_exists( $jpg_path ) || filemtime( $jpg_path ) < filemtime( $orig ) ) {
		try {
			$im = new Imagick( $orig );
			if ( $im->getImageWidth() > 1200 ) {
				$im->thumbnailImage( 1200, 0 );
			}
			$im->setImageBackgroundColor( new ImagickPixel( '#ffffff' ) );
			$im = $im->mergeImageLayers( Imagick::LAYERMETHOD_FLATTEN );
			$im->setImageFormat( 'jpeg' );
			$im->setImageCompressionQuality( 84 );
			$im->stripImage();
			$im->writeImage( $jpg_path );
			$im->clear();
			$im->destroy();
			@chmod( $jpg_path, 0644 );
		} catch ( Throwable $e ) {
			return $url;
		}
	}

	return file_exists( $jpg_path ) ? $jpg_url : $url;
}

/**
 * Retorna até 5 hashtags estratégicas (sem #) para um post com base em suas categorias.
 *
 * @param int $post_id ID do post.
 * @return array<int, string>
 */
function vc_fediverse_hashtags_do_post( int $post_id ): array {
	$mapa = array(
		'web-independente'  => array( 'IndieWeb', 'WebIndependente', 'SmallWeb', 'BlogsBR', 'RSS' ),
		'programacao-com-ia' => array( 'BolhaDev', 'IA', 'Programacao', 'Tecnologia', 'BlogsBR' ),
		'ciencia-de-dados'  => array( 'BolhaDev', 'CienciaDeDados', 'Dados', 'Tecnologia', 'BlogsBR' ),
		'autismo-e-tdah'    => array( 'Autismo', 'TDAH', 'AuDHD', 'Neurodivergente', 'BlogsBR' ),
		'leituras'          => array( 'Livros', 'Leitura', 'Resenha', 'Literatura', 'BlogsBR' ),
		'cinema-e-teatro'   => array( 'Cinema', 'Filmes', 'Cultura', 'Curitiba', 'BlogsBR' ),
		'cotidiano'         => array( 'Cotidiano', 'Curitiba', 'BlogPessoal', 'BlogsBR', 'WebIndependente' ),
		'notas'             => array( 'Notas', 'BlogPessoal', 'WebIndependente', 'BlogsBR' ),
		'viagens'           => array( 'Viagens', 'NomadeDigital', 'Turismo', 'BlogsBR' ),
		'financas'          => array( 'FinancasPessoais', 'Dinheiro', 'BlogsBR', 'Cotidiano' ),
		'comidas-e-cafes'   => array( 'Cafe', 'Gastronomia', 'Curitiba', 'BlogsBR' ),
		'produtividade'     => array( 'Produtividade', 'Organizacao', 'BlogsBR', 'WebIndependente' ),
		'minimalismo'       => array( 'Minimalismo', 'VidaSimples', 'BlogsBR' ),
		'marketing'         => array( 'MarketingDigital', 'Conteudo', 'BlogsBR' ),
	);

	$escolhidas = array();
	$categorias = get_the_category( $post_id );

	if ( is_array( $categorias ) ) {
		foreach ( $categorias as $cat ) {
			$slug = (string) $cat->slug;
			if ( isset( $mapa[ $slug ] ) ) {
				foreach ( $mapa[ $slug ] as $tag ) {
					$escolhidas[ strtolower( $tag ) ] = $tag;
				}
			}
		}
	}

	// Detecta posts de dezembro (Blogmas) para adicionar #Blogmas e #Natal.
	if ( '12' === get_the_date( 'm', $post_id ) && (int) get_the_date( 'j', $post_id ) <= 25 ) {
		$escolhidas['blogmas'] = 'Blogmas';
	}

	if ( empty( $escolhidas ) ) {
		$escolhidas = array(
			'blogsbr'         => 'BlogsBR',
			'webindependente' => 'WebIndependente',
			'blogpessoal'     => 'BlogPessoal',
		);
	}

	return array_slice( array_values( $escolhidas ), 0, 5 );
}

/**
 * Define o formato enxuto do post enviado ao Fediverse (título + resumo + link).
 */
add_filter(
	'activitypub_object_content_template',
	static function ( string $template ): string {
		return "[ap_title]\n\n[ap_excerpt length=\"280\"]\n\n[ap_permalink]";
	},
	15
);

/**
 * Injeta as hashtags estratégicas no objeto ActivityPub do post (array `tag` + `content`).
 *
 * @param array $array Representação ActivityStreams do objeto.
 * @return array
 */
add_filter(
	'activitypub_activity_object_array',
	static function ( array $array ): array {
		$type = (string) ( $array['type'] ?? '' );
		if ( ! in_array( $type, array( 'Note', 'Article' ), true ) ) {
			return $array;
		}

		$url     = (string) ( $array['url'] ?? ( $array['id'] ?? '' ) );
		$post_id = '' !== $url ? (int) url_to_postid( $url ) : 0;
		if ( $post_id <= 0 || 'post' !== get_post_type( $post_id ) ) {
			return $array;
		}

		$hashtags = vc_fediverse_hashtags_do_post( $post_id );
		if ( empty( $hashtags ) ) {
			return $array;
		}

		if ( ! isset( $array['tag'] ) || ! is_array( $array['tag'] ) ) {
			$array['tag'] = array();
		}

		$existentes = array();
		foreach ( $array['tag'] as $t ) {
			if ( is_array( $t ) && isset( $t['name'] ) ) {
				$existentes[ strtolower( ltrim( (string) $t['name'], '#' ) ) ] = true;
			}
		}

		$links_html = array();
		foreach ( $hashtags as $tag ) {
			$slug = sanitize_title( $tag );
			$href = home_url( '/tag/' . $slug . '/' );
			$name = '#' . $tag;

			if ( ! isset( $existentes[ strtolower( $tag ) ] ) ) {
				$array['tag'][] = array(
					'type' => 'Hashtag',
					'href' => esc_url_raw( $href ),
					'name' => $name,
				);
			}

			$links_html[] = sprintf(
				'<a href="%s" class="mention hashtag" rel="tag">#<span>%s</span></a>',
				esc_url( $href ),
				esc_html( $tag )
			);
		}

		if ( ! empty( $array['content'] ) && is_string( $array['content'] ) ) {
			$ja_tem = false;
			foreach ( $hashtags as $tag ) {
				if ( false !== stripos( $array['content'], '#' . $tag ) ) {
					$ja_tem = true;
					break;
				}
			}
			if ( ! $ja_tem ) {
				$array['content'] .= "\n<p>" . implode( ' ', $links_html ) . '</p>';
			}
		}

		// Garante anexos de imagem em JPEG (compatível com Bluesky/Mastodon/Threads).
		if ( ! empty( $array['attachment'] ) && is_array( $array['attachment'] ) ) {
			foreach ( $array['attachment'] as &$att ) {
				if ( is_array( $att ) && ! empty( $att['url'] ) && is_string( $att['url'] ) ) {
					$jpg = vc_garantir_imagem_social_jpg( $att['url'] );
					if ( $jpg !== $att['url'] ) {
						$att['url']       = $jpg;
						$att['mediaType'] = 'image/jpeg';
					}
				}
			}
			unset( $att );
		}

		return $array;
	},
	20
);
