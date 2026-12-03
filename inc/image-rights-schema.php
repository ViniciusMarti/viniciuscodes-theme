<?php
/**
 * Metadados estruturados de direitos autorais para imagens (Schema.org ImageObject).
 *
 * Emite automaticamente JSON-LD no <head> de posts e páginas para todas as imagens
 * próprias hospedadas em /wp-content/uploads/, permitindo que o Google Imagens exiba
 * autoria, crédito, aviso de direitos autorais e links de licença/contato.
 *
 * Inclui também uma caixa de seleção na Biblioteca de Mídia para marcar exceções
 * (ex.: capas de livros ou imagens de terceiros) que não devem receber crédito autoral.
 *
 * @package ViniciusCodes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adiciona o campo "Imagem de terceiros" na Biblioteca de Mídia.
 *
 * @param array   $form_fields Campos atuais do anexo.
 * @param WP_Post $post        Objeto do anexo.
 * @return array
 */
add_filter(
	'attachment_fields_to_edit',
	static function ( array $form_fields, WP_Post $post ): array {
		if ( 0 !== strpos( (string) $post->post_mime_type, 'image/' ) ) {
			return $form_fields;
		}

		$marcado = '1' === (string) get_post_meta( $post->ID, '_vc_imagem_terceiros', true );

		$form_fields['vc_imagem_terceiros'] = array(
			'label' => 'Imagem de terceiros',
			'input' => 'html',
			'html'  => sprintf(
				'<label for="attachments-%1$d-vc_imagem_terceiros"><input type="checkbox" id="attachments-%1$d-vc_imagem_terceiros" name="attachments[%1$d][vc_imagem_terceiros]" value="1" %2$s /> Não emitir metadados de direitos autorais (JSON-LD) para esta imagem</label>',
				(int) $post->ID,
				checked( $marcado, true, false )
			),
			'helps' => 'Marque para capas de livros, prints de terceiros ou imagens que não são de sua autoria.',
		);

		return $form_fields;
	},
	10,
	2
);

/**
 * Salva o campo "Imagem de terceiros" na Biblioteca de Mídia.
 *
 * @param array $post       Dados do anexo.
 * @param array $attachment Valores enviados no formulário.
 * @return array
 */
add_filter(
	'attachment_fields_to_save',
	static function ( array $post, array $attachment ): array {
		if ( ! empty( $attachment['vc_imagem_terceiros'] ) ) {
			update_post_meta( (int) $post['ID'], '_vc_imagem_terceiros', '1' );
		} else {
			delete_post_meta( (int) $post['ID'], '_vc_imagem_terceiros' );
		}
		return $post;
	},
	10,
	2
);

/**
 * Verifica se uma URL pertence à biblioteca de uploads própria do site
 * e não é um SVG/ícone.
 *
 * @param string $url URL da imagem.
 * @return bool
 */
function vc_url_eh_upload_proprio( string $url ): bool {
	if ( '' === $url ) {
		return false;
	}

	$uploads = wp_get_upload_dir();
	$baseurl = isset( $uploads['baseurl'] ) ? (string) $uploads['baseurl'] : '';

	if ( '' === $baseurl || 0 !== strpos( $url, $baseurl ) ) {
		return false;
	}

	$path = (string) wp_parse_url( $url, PHP_URL_PATH );
	if ( preg_match( '/\.svg$/i', $path ) ) {
		return false;
	}

	return true;
}

/**
 * Coleta as URLs de imagens próprias associadas a um post ou página.
 *
 * @param int $post_id ID do post/página.
 * @return array<int, string> Lista deduplicada de URLs de imagem.
 */
function vc_coletar_imagens_proprias( int $post_id ): array {
	$urls      = array();
	$adicionar = static function ( string $url, int $attachment_id = 0 ) use ( &$urls ): void {
		if ( $attachment_id > 0 ) {
			if ( '1' === (string) get_post_meta( $attachment_id, '_vc_imagem_terceiros', true ) ) {
				return;
			}
			$full = wp_get_attachment_image_url( $attachment_id, 'full' );
			if ( is_string( $full ) && '' !== $full ) {
				$url = $full;
			}
		}

		$url = strtok( $url, '?' );
		if ( ! is_string( $url ) || ! vc_url_eh_upload_proprio( $url ) ) {
			return;
		}

		$urls[ $url ] = true;
	};

	// 1. Imagem destacada do post/página.
	$thumb_id = (int) get_post_thumbnail_id( $post_id );
	if ( $thumb_id > 0 ) {
		$thumb_url = wp_get_attachment_image_url( $thumb_id, 'full' );
		if ( is_string( $thumb_url ) ) {
			$adicionar( $thumb_url, $thumb_id );
		}
	}

	// 2. Imagens inseridas no conteúdo do post/página.
	$conteudo = (string) get_post_field( 'post_content', $post_id );
	if ( '' !== $conteudo && preg_match_all( '/<img\b[^>]*>/i', $conteudo, $tags ) ) {
		foreach ( $tags[0] as $tag ) {
			$src           = '';
			$attachment_id = 0;

			if ( preg_match( '/\bsrc=["\']([^"\']+)["\']/i', $tag, $m_src ) ) {
				$src = html_entity_decode( $m_src[1], ENT_QUOTES, 'UTF-8' );
			}

			if ( preg_match( '/\bwp-image-(\d+)\b/i', $tag, $m_id ) ) {
				$attachment_id = (int) $m_id[1];
			} elseif ( '' !== $src && vc_url_eh_upload_proprio( $src ) ) {
				$found_id = attachment_url_to_postid( $src );
				if ( $found_id > 0 ) {
					$attachment_id = (int) $found_id;
				}
			}

			if ( '' !== $src || $attachment_id > 0 ) {
				$adicionar( $src, $attachment_id );
			}
		}
	}

	return array_keys( $urls );
}

/**
 * Imprime o bloco JSON-LD com Schema.org ImageObject no <head>.
 */
add_action(
	'wp_head',
	static function (): void {
		if ( ! is_singular( array( 'post', 'page' ) ) ) {
			return;
		}

		$post_id = (int) get_queried_object_id();
		if ( $post_id <= 0 ) {
			return;
		}

		$imagens = vc_coletar_imagens_proprias( $post_id );
		if ( empty( $imagens ) ) {
			return;
		}

		$ano       = get_the_date( 'Y', $post_id );
		$ano       = '' !== $ano ? $ano : date_i18n( 'Y' );
		$autor_url = home_url( '/sobre/' );
		$licenca   = home_url( '/privacidade/#direitos-autorais' );
		$contato   = home_url( '/contato/' );

		$graph = array();
		foreach ( $imagens as $img_url ) {
			$graph[] = array(
				'@type'              => 'ImageObject',
				'contentUrl'         => esc_url_raw( $img_url ),
				'license'            => esc_url_raw( $licenca ),
				'acquireLicensePage' => esc_url_raw( $contato ),
				'creditText'         => 'Vinicius Codes',
				'creator'            => array(
					'@type' => 'Person',
					'name'  => 'Vinicius Codes',
					'url'   => esc_url_raw( $autor_url ),
				),
				'copyrightNotice'    => sprintf( '© %s Vinicius Codes', $ano ),
			);
		}

		$payload = array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);

		$json = wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
		if ( ! is_string( $json ) || '' === $json ) {
			return;
		}

		echo "\n<script type=\"application/ld+json\">" . $json . "</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	},
	20
);
