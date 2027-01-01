<?php
/**
 * Publicação automática de posts do blog na conta oficial do Bluesky (@viniciuscodes.com.br)
 * via API nativa ATProto (com card de link externo, thumbnail JPEG, hashtags clicáveis
 * e suporte a publicação retroativa com data original).
 *
 * Credenciais ficam exclusivamente em wp-config.php:
 *   define( 'VC_BLUESKY_HANDLE', 'viniciuscodes.com.br' );
 *   define( 'VC_BLUESKY_APP_PASSWORD', '...' );
 *
 * @package ViniciusCodes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Autentica na API do Bluesky e retorna ['did' => ..., 'accessJwt' => ...].
 *
 * @return array<string, string>|WP_Error
 */
function vc_bluesky_create_session() {
	if ( ! defined( 'VC_BLUESKY_HANDLE' ) || ! defined( 'VC_BLUESKY_APP_PASSWORD' ) ) {
		return new WP_Error( 'bluesky_config', 'Credenciais VC_BLUESKY_HANDLE / VC_BLUESKY_APP_PASSWORD não configuradas.' );
	}

	$res = wp_remote_post(
		'https://bsky.social/xrpc/com.atproto.server.createSession',
		array(
			'timeout' => 15,
			'headers' => array( 'Content-Type' => 'application/json' ),
			'body'    => wp_json_encode(
				array(
					'identifier' => (string) VC_BLUESKY_HANDLE,
					'password'   => (string) VC_BLUESKY_APP_PASSWORD,
				)
			),
		)
	);

	if ( is_wp_error( $res ) ) {
		return $res;
	}

	$code = (int) wp_remote_retrieve_response_code( $res );
	$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );

	if ( $code < 200 || $code >= 300 || empty( $body['did'] ) || empty( $body['accessJwt'] ) ) {
		$msg = is_array( $body ) && ! empty( $body['message'] ) ? (string) $body['message'] : 'Falha ao autenticar no Bluesky.';
		return new WP_Error( 'bluesky_auth', $msg );
	}

	return array(
		'did'       => (string) $body['did'],
		'accessJwt' => (string) $body['accessJwt'],
	);
}

/**
 * Faz upload da imagem social (JPEG/PNG) como blob no Bluesky para o card externo.
 *
 * @param string $image_url  URL da imagem social (preferencialmente JPEG).
 * @param string $access_jwt Token JWT da sessão ATProto.
 * @return array<string, mixed>|null Objeto blob pronto para embed.external.thumb.
 */
function vc_bluesky_upload_thumb( string $image_url, string $access_jwt ): ?array {
	if ( '' === $image_url ) {
		return null;
	}

	if ( function_exists( 'vc_garantir_imagem_social_jpg' ) ) {
		$image_url = vc_garantir_imagem_social_jpg( $image_url );
	}

	$uploads = wp_upload_dir();
	$bytes   = '';
	$mime    = 'image/jpeg';

	if ( ! empty( $uploads['baseurl'] ) && 0 === strpos( $image_url, (string) $uploads['baseurl'] ) ) {
		$rel  = substr( $image_url, strlen( (string) $uploads['baseurl'] ) );
		$path = (string) $uploads['basedir'] . $rel;
		if ( file_exists( $path ) ) {
			$bytes = (string) file_get_contents( $path );
			$info  = @getimagesize( $path );
			if ( is_array( $info ) && ! empty( $info['mime'] ) ) {
				$mime = (string) $info['mime'];
			}
		}
	}

	if ( '' === $bytes ) {
		$dl = wp_remote_get( $image_url, array( 'timeout' => 15 ) );
		if ( ! is_wp_error( $dl ) && 200 === (int) wp_remote_retrieve_response_code( $dl ) ) {
			$bytes = (string) wp_remote_retrieve_body( $dl );
			$ct    = (string) wp_remote_retrieve_header( $dl, 'content-type' );
			if ( '' !== $ct ) {
				$mime = trim( explode( ';', $ct )[0] );
			}
		}
	}

	// Bluesky aceita blobs até 1MB (976 KB por segurança) e formatos JPEG/PNG/WebP.
	if ( '' === $bytes || strlen( $bytes ) > 970000 || ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
		return null;
	}

	$res = wp_remote_post(
		'https://bsky.social/xrpc/com.atproto.repo.uploadBlob',
		array(
			'timeout' => 20,
			'headers' => array(
				'Authorization' => 'Bearer ' . $access_jwt,
				'Content-Type'  => $mime,
			),
			'body'    => $bytes,
		)
	);

	if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		return null;
	}

	$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );
	return ( is_array( $body ) && ! empty( $body['blob'] ) && is_array( $body['blob'] ) ) ? $body['blob'] : null;
}

/**
 * Monta o texto (máx. 295 caracteres) e os facets UTF-8 das hashtags clicáveis.
 *
 * @param string            $titulo   Título do post.
 * @param string            $resumo   Resumo curto do post.
 * @param array<int,string> $hashtags Lista de hashtags sem #.
 * @return array{text: string, facets: array<int, array<string, mixed>>}
 */
function vc_bluesky_montar_texto_e_facets( string $titulo, string $resumo, array $hashtags ): array {
	$titulo = html_entity_decode( wp_strip_all_tags( $titulo ), ENT_QUOTES, 'UTF-8' );
	$resumo = html_entity_decode( wp_strip_all_tags( $resumo ), ENT_QUOTES, 'UTF-8' );
	$resumo = trim( (string) preg_replace( '/\s+/', ' ', $resumo ) );

	$tags_str = '';
	if ( ! empty( $hashtags ) ) {
		$prefixed = array();
		foreach ( $hashtags as $t ) {
			$prefixed[] = '#' . ltrim( $t, '#' );
		}
		$tags_str = implode( ' ', $prefixed );
	}

	$max_chars = 295;
	$sep_tags  = '' !== $tags_str ? "\n\n" . $tags_str : '';
	$espaco    = $max_chars - mb_strlen( $titulo, 'UTF-8' ) - mb_strlen( $sep_tags, 'UTF-8' );

	$texto = $titulo;
	if ( '' !== $resumo && $espaco > 45 ) {
		$limite_resumo = $espaco - 3; // espaço para "\n\n" + margem
		if ( mb_strlen( $resumo, 'UTF-8' ) > $limite_resumo ) {
			$corte  = mb_substr( $resumo, 0, $limite_resumo - 1, 'UTF-8' );
			$corte  = preg_replace( '/\s+\S*$/u', '', $corte );
			$resumo = rtrim( (string) $corte, '.,;: ' ) . '…';
		}
		if ( '' !== $resumo ) {
			$texto .= "\n\n" . $resumo;
		}
	}

	if ( '' !== $sep_tags ) {
		$texto .= $sep_tags;
	}

	// Se ainda exceder 300 chars, remove hashtags do final antes de truncar para não cortar uma #tag pela metade.
	if ( mb_strlen( $texto, 'UTF-8' ) > 300 ) {
		while ( mb_strlen( $texto, 'UTF-8' ) > 300 && preg_match( '/\s+#[\p{L}\p{N}_]+$/u', $texto ) ) {
			$texto = (string) preg_replace( '/\s+#[\p{L}\p{N}_]+$/u', '', $texto );
		}
		if ( mb_strlen( $texto, 'UTF-8' ) > 300 ) {
			$corte = mb_substr( $texto, 0, 299, 'UTF-8' );
			$corte = (string) preg_replace( '/\s+\S*$/u', '', $corte );
			$texto = rtrim( $corte, '.,;: ' ) . '…';
		}
	}

	// Gera facets em byte offsets UTF-8 para cada #Hashtag.
	$facets = array();
	if ( preg_match_all( '/#([\p{L}\p{N}_]+)/u', $texto, $matches, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $matches[0] as $idx => $full_match ) {
			$byte_start = (int) $full_match[1];
			$byte_end   = $byte_start + strlen( (string) $full_match[0] );
			$tag_val    = (string) $matches[1][ $idx ][0];

			$facets[] = array(
				'index'    => array(
					'byteStart' => $byte_start,
					'byteEnd'   => $byte_end,
				),
				'features' => array(
					array(
						'$type' => 'app.bsky.richtext.facet#tag',
						'tag'   => $tag_val,
					),
				),
			);
		}
	}

	return array(
		'text'   => $texto,
		'facets' => $facets,
	);
}

/**
 * Retorna os pools de hashtags ativas no Bluesky por tema (validadas via API ATProto).
 *
 * @return array<string, array<int, string>>
 */
function vc_bluesky_pools_hashtags(): array {
	return array(
		'web'           => array( 'IndieWeb', 'SmallWeb', 'RSS', 'blog', 'blogs', 'blogging', 'wordpress', 'web', 'internet', 'openweb', 'fediverse', 'bluesky', 'atproto', 'substack', 'writing', 'escrita', 'site', 'webdesign', 'html' ),
		'tech'          => array( 'Tecnologia', 'BolhaDev', 'tech', 'IA', 'ai', 'datascience', 'python', 'webdev', 'opensource', 'selfhosted', 'linux', 'privacidade', 'privacy', 'software', 'coding', 'programming', 'dev', 'Dados' ),
		'livros'        => array( 'Livros', 'Leitura', 'Literatura', 'booksky', 'books', 'reading', 'bookstagram', 'autor', 'autores', 'biblioteca', 'resenha', 'livro', 'ebooks', 'kindle' ),
		'cinema'        => array( 'Filmes', 'Cinema', 'filmsky', 'movies', 'Cultura', 'teatro', 'musica', 'series', 'arte', 'movie', 'film', 'streaming', 'show', 'tv', 'popculture', 'review', 'trilhasonora' ),
		'autismo'       => array( 'Autismo', 'TDAH', 'AuDHD', 'autista', 'adhd', 'autism', 'neurodivergent', 'saudemental', 'mentalhealth', 'psicologia', 'terapia', 'neurodiversity', 'actuallyautistic', 'saude', 'bemestar', 'autocuidado' ),
		'viagens'       => array( 'viagem', 'Turismo', 'travel', 'Curitiba', 'brasil', 'canada', 'chile', 'ferias', 'trip', 'viajar', 'natureza', 'aeroporto', 'inverno' ),
		'comida'        => array( 'Cafe', 'coffee', 'Gastronomia', 'comida', 'receitas', 'food', 'foodsky', 'restaurante', 'sobremesa', 'cozinha', 'pizza', 'coffeetime' ),
		'treino'        => array( 'treino', 'corrida', 'ciclismo', 'fitness', 'strava', 'bike', 'academia', 'esporte', 'running', 'cycling', 'saude', 'exercicio', 'correr', 'bemestar', 'dieta' ),
		'financas'      => array( 'Dinheiro', 'financas', 'economia', 'dicas', 'trabalho', 'minimalismo', 'organizacao', 'empreendedorismo' ),
		'produtividade' => array( 'homeoffice', 'setup', 'notion', 'Produtividade', 'trabalho', 'organizacao', 'minimalismo', 'dicas', 'Tecnologia' ),
		'marketing'     => array( 'MarketingDigital', 'seo', 'Tecnologia', 'trabalho', 'empreendedorismo', 'dicas', 'internet', 'blog' ),
		'cotidiano'     => array( 'Cotidiano', 'Curitiba', 'bemestar', 'saude', 'dicas', 'minimalismo', 'escrita', 'IndieWeb', 'Cultura', 'Cafe' ),
	);
}

/**
 * Seleciona 3 hashtags ativas no Bluesky combinando sinais do título e sorteio
 * randômico no pool temático correspondente (evita repetição mecânica).
 *
 * @param int $post_id ID do post.
 * @return array<int, string> Lista de hashtags sem o prefixo #.
 */
function vc_bluesky_hashtags_do_post( int $post_id ): array {
	$titulo = mb_strtolower(
		html_entity_decode( wp_strip_all_tags( (string) get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' ),
		'UTF-8'
	);

	$pools        = vc_bluesky_pools_hashtags();
	$selecionadas = array();
	$temas        = array();

	$add = static function ( array $tags, int $limite = 3 ) use ( &$selecionadas ): void {
		foreach ( $tags as $t ) {
			if ( count( $selecionadas ) >= $limite ) {
				return;
			}
			$t = ltrim( trim( $t ), '#' );
			if ( '' === $t ) {
				continue;
			}
			$lower = mb_strtolower( $t, 'UTF-8' );
			foreach ( $selecionadas as $ja ) {
				if ( mb_strtolower( $ja, 'UTF-8' ) === $lower ) {
					continue 2;
				}
			}
			$selecionadas[] = $t;
		}
	};

	// 1. Sinais específicos no título definem 1 hashtag âncora e o tema principal.
	$regras_titulo = array(
		'/\b(autis\w*|tdah|audhd|neurodiverg\w*|lidexor|venvanse|lisdexanfetamina)\b/u' => array( 'tema' => 'autismo', 'ancora' => 'Autismo' ),
		'/\b(nextdns|adguard|dns|privacidade|matomo|self-?hosted|rastreadores)\b/u'     => array( 'tema' => 'tech', 'ancora' => 'privacidade' ),
		'/\b(strava|corrida|correr)\b/u'                                                => array( 'tema' => 'treino', 'ancora' => 'corrida' ),
		'/\b(bike|bicicleta|ciclismo|pedal)\b/u'                                        => array( 'tema' => 'treino', 'ancora' => 'ciclismo' ),
		'/\b(fitness|exerc[ií]cio\w*|academia|treino\w*)\b/u'                           => array( 'tema' => 'treino', 'ancora' => 'treino' ),
		'/\b(mesa de trabalho|setup|home office|homeoffice)\b/u'                        => array( 'tema' => 'produtividade', 'ancora' => 'homeoffice' ),
		'/\b(canad[aá]|neve)\b/u'                                                       => array( 'tema' => 'viagens', 'ancora' => 'canada' ),
		'/\b(chile|santiago|recife|n[oô]made|viajar|viagem)\b/u'                        => array( 'tema' => 'viagens', 'ancora' => 'viagem' ),
		'/\b(wordpress|classicpress)\b/u'                                               => array( 'tema' => 'web', 'ancora' => 'wordpress' ),
		'/\b(substack|medium)\b/u'                                                      => array( 'tema' => 'web', 'ancora' => 'substack' ),
		'/\b(rss|feed)\b/u'                                                             => array( 'tema' => 'web', 'ancora' => 'RSS' ),
		'/\b(notion)\b/u'                                                               => array( 'tema' => 'produtividade', 'ancora' => 'notion' ),
		'/\b(receita|torta|bolo|cozinha)\b/u'                                           => array( 'tema' => 'comida', 'ancora' => 'receitas' ),
		'/\b(caf[eé]|cafeteria)\b/u'                                                    => array( 'tema' => 'comida', 'ancora' => 'Cafe' ),
		'/\b(teatro|cirque|espet[aá]culo|pe[cç]a)\b/u'                                  => array( 'tema' => 'cinema', 'ancora' => 'teatro' ),
		'/\b(filme|cinema|cine)\b/u'                                                    => array( 'tema' => 'cinema', 'ancora' => 'Filmes' ),
		'/\b(m[uú]sica|[aá]lbum|show)\b/u'                                              => array( 'tema' => 'cinema', 'ancora' => 'musica' ),
		'/\b(livro\w*|leitura\w*|sebo)\b/u'                                             => array( 'tema' => 'livros', 'ancora' => 'Livros' ),
		'/\b(seo|bing|google|tr[aá]fego org[aâ]nico)\b/u'                               => array( 'tema' => 'marketing', 'ancora' => 'seo' ),
		'/\b(curitiba)\b/u'                                                             => array( 'tema' => 'cotidiano', 'ancora' => 'Curitiba' ),
	);

	foreach ( $regras_titulo as $regex => $regra ) {
		if ( preg_match( $regex, $titulo ) ) {
			$add( array( $regra['ancora'] ), 2 );
			$temas[] = $regra['tema'];
		}
	}

	// 2. Mapeia categorias do WordPress para os temas correspondentes.
	$mapa_cat_tema = array(
		'autismo-e-tdah'     => 'autismo',
		'leituras'           => 'livros',
		'cinema-e-teatro'    => 'cinema',
		'comidas-e-cafes'    => 'comida',
		'viagens'            => 'viagens',
		'web-independente'   => 'web',
		'programacao-com-ia' => 'tech',
		'ciencia-de-dados'   => 'tech',
		'financas'           => 'financas',
		'marketing'          => 'marketing',
		'produtividade'      => 'produtividade',
		'notas'              => 'cotidiano',
		'notas-da-semana'    => 'cotidiano',
		'minimalismo'        => 'cotidiano',
		'cotidiano'          => 'cotidiano',
	);

	$cats = get_the_category( $post_id );
	if ( is_array( $cats ) ) {
		foreach ( $cats as $cat ) {
			$slug = (string) $cat->slug;
			if ( isset( $mapa_cat_tema[ $slug ] ) ) {
				$temas[] = $mapa_cat_tema[ $slug ];
			}
		}
	}

	if ( empty( $temas ) ) {
		$temas[] = 'web';
	}

	// 3. Sorteia randomicamente do pool do tema principal até completar 3 hashtags.
	$temas = array_values( array_unique( $temas ) );
	foreach ( $temas as $tema ) {
		if ( count( $selecionadas ) >= 3 ) {
			break;
		}
		if ( ! isset( $pools[ $tema ] ) ) {
			continue;
		}
		$candidatas = $pools[ $tema ];
		shuffle( $candidatas );
		$add( $candidatas, 3 );
	}

	return $selecionadas;
}

/**
 * Publica um post do WordPress na conta oficial do Bluesky (@viniciuscodes.com.br).
 *
 * @param int                        $post_id    ID do post.
 * @param bool                       $retroativo Se true, usa a data original de publicação do post.
 * @param array<string, string>|null $session    Sessão reutilizável (para envios em lote).
 * @return string|WP_Error URI ATProto do post criado ou erro.
 */
function vc_bluesky_publicar_post( int $post_id, bool $retroativo = false, ?array $session = null ) {
	if ( 'post' !== get_post_type( $post_id ) || 'publish' !== get_post_status( $post_id ) ) {
		return new WP_Error( 'bluesky_invalid_post', 'Post inválido ou não publicado.' );
	}

	$ja_publicado = (string) get_post_meta( $post_id, '_vc_bluesky_uri', true );
	if ( '' !== $ja_publicado ) {
		return $ja_publicado;
	}

	if ( null === $session ) {
		$session = vc_bluesky_create_session();
		if ( is_wp_error( $session ) ) {
			return $session;
		}
	}

	$titulo   = get_the_title( $post_id );
	$url      = get_permalink( $post_id );
	$excerpt  = has_excerpt( $post_id )
		? get_the_excerpt( $post_id )
		: wp_trim_words( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ), 28, '…' );
	$excerpt  = html_entity_decode( wp_strip_all_tags( $excerpt ), ENT_QUOTES, 'UTF-8' );
	$hashtags = vc_bluesky_hashtags_do_post( $post_id );

	$montado = vc_bluesky_montar_texto_e_facets( $titulo, $excerpt, $hashtags );

	$img_url = function_exists( 'vc_imagem_social' ) ? vc_imagem_social( $post_id ) : '';
	$thumb   = '' !== $img_url ? vc_bluesky_upload_thumb( $img_url, $session['accessJwt'] ) : null;

	$external = array(
		'uri'         => (string) $url,
		'title'       => html_entity_decode( wp_strip_all_tags( $titulo ), ENT_QUOTES, 'UTF-8' ),
		'description' => mb_substr( trim( (string) preg_replace( '/\s+/', ' ', $excerpt ) ), 0, 240, 'UTF-8' ),
	);
	if ( null !== $thumb ) {
		$external['thumb'] = $thumb;
	}

	$created_at = $retroativo
		? (string) get_post_time( 'Y-m-d\TH:i:s\Z', true, $post_id )
		: gmdate( 'Y-m-d\TH:i:s\Z' );

	$record = array(
		'$type'     => 'app.bsky.feed.post',
		'text'      => $montado['text'],
		'langs'     => array( 'pt' ),
		'createdAt' => $created_at,
		'embed'     => array(
			'$type'    => 'app.bsky.embed.external',
			'external' => $external,
		),
	);

	if ( ! empty( $montado['facets'] ) ) {
		$record['facets'] = $montado['facets'];
	}

	$res = wp_remote_post(
		'https://bsky.social/xrpc/com.atproto.repo.createRecord',
		array(
			'timeout' => 20,
			'headers' => array(
				'Authorization' => 'Bearer ' . $session['accessJwt'],
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode(
				array(
					'repo'       => $session['did'],
					'collection' => 'app.bsky.feed.post',
					'record'     => $record,
				)
			),
		)
	);

	if ( is_wp_error( $res ) ) {
		return $res;
	}

	$code = (int) wp_remote_retrieve_response_code( $res );
	$body = json_decode( (string) wp_remote_retrieve_body( $res ), true );

	if ( $code < 200 || $code >= 300 || empty( $body['uri'] ) ) {
		$msg = is_array( $body ) && ! empty( $body['message'] ) ? (string) $body['message'] : 'Erro HTTP ' . $code;
		return new WP_Error( 'bluesky_post_error', $msg );
	}

	$uri = (string) $body['uri'];
	update_post_meta( $post_id, '_vc_bluesky_uri', $uri );
	return $uri;
}

/**
 * Publica automaticamente no Bluesky sempre que um novo post for publicado no WordPress.
 */
add_action(
	'transition_post_status',
	static function ( string $new_status, string $old_status, WP_Post $post ): void {
		if ( 'post' !== $post->post_type || 'publish' !== $new_status || 'publish' === $old_status ) {
			return;
		}
		if ( '' !== (string) get_post_meta( $post->ID, '_vc_bluesky_uri', true ) ) {
			return;
		}
		if ( '1' === (string) get_post_meta( $post->ID, '_vc_youtube_retroativo', true ) ) {
			return;
		}

		// Agenda para 30s depois para não travar o editor ao clicar em Publicar.
		if ( ! wp_next_scheduled( 'vc_bluesky_publish_single_event', array( (int) $post->ID ) ) ) {
			wp_schedule_single_event( time() + 30, 'vc_bluesky_publish_single_event', array( (int) $post->ID ) );
		}
	},
	20,
	3
);

add_action(
	'vc_bluesky_publish_single_event',
	static function ( int $post_id ): void {
		$res = vc_bluesky_publicar_post( $post_id, false );
		if ( is_wp_error( $res ) ) {
			error_log( '[vc-bluesky] erro ao publicar post #' . $post_id . ': ' . $res->get_error_message() );
		}
	},
	10,
	1
);
