<?php
/**
 * Feed RSS dedicado e otimizado para importação no Substack (/feed-substack/).
 *
 * Mantém os feeds públicos (/feed/ e /feed.xml) intactos para leitores
 * tradicionais e aplica limpezas específicas apenas neste endpoint:
 * - Retorna todos os posts publicados (sem limite de paginação do RSS);
 * - Garante conteúdo integral (<content:encoded>);
 * - Converte URLs relativas (href="/...", src="/...") em absolutas;
 * - Remove botões/SVGs do lightbox do Gutenberg e atributos data-wp-*;
 * - Adiciona um destaque ao final de cada texto com link e data originais.
 *
 * @package ViniciusCodes
 */

defined( 'ABSPATH' ) || exit;

/**
 * Indica se a requisição atual é o feed dedicado do Substack.
 */
function vc_is_substack_feed(): bool {
	return is_feed( 'feed-substack' );
}

/**
 * Registra o feed `feed-substack` e a rota amigável `/feed-substack/`.
 */
add_action(
	'init',
	static function (): void {
		add_feed( 'feed-substack', 'vc_render_substack_feed' );
		add_rewrite_rule( '^feed-substack/?$', 'index.php?feed=feed-substack', 'top' );
	}
);

/**
 * Renderiza o feed usando o template RSS 2.0 padrão do WordPress.
 */
function vc_render_substack_feed(): void {
	load_template( ABSPATH . WPINC . '/feed-rss2.php' );
}

/**
 * Garante texto completo e todos os posts no feed do Substack,
 * independentemente das configurações globais de Leitura.
 */
add_filter(
	'pre_option_rss_use_excerpt',
	static function ( $value ) {
		return vc_is_substack_feed() ? '0' : $value;
	}
);

add_filter(
	'pre_option_posts_per_rss',
	static function ( $value ) {
		return vc_is_substack_feed() ? 9999 : $value;
	}
);

add_action(
	'pre_get_posts',
	static function ( WP_Query $query ): void {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_feed( 'feed-substack' ) ) {
			return;
		}

		$query->set( 'post_type', 'post' );
		$query->set( 'post_status', 'publish' );
		$query->set( 'posts_per_rss', 9999 );
	}
);

/**
 * Limpa o HTML do conteúdo e adiciona a nota de publicação original ao final.
 */
add_filter(
	'the_content_feed',
	static function ( string $content, string $feed_type ): string {
		if ( ! vc_is_substack_feed() ) {
			return $content;
		}

		$home_base = untrailingslashit( home_url( '/' ) );

		// 1. Remove botões do lightbox do Gutenberg e quaisquer SVGs inline (o Substack não renderiza SVGs).
		$content = preg_replace(
			'/<button\b[^>]*\bclass=["\'][^"\']*lightbox-trigger[^"\']*["\'][^>]*>.*?<\/button>/is',
			'',
			$content
		) ?? $content;

		$content = preg_replace(
			'/<svg\b[^>]*>.*?<\/svg>/is',
			'',
			$content
		) ?? $content;

		// Remove textos exclusivos de leitor de tela (ex.: "(link externo)") que ficariam visíveis sem o CSS do tema.
		$content = preg_replace(
			'/<span\b[^>]*\bclass=["\'][^"\']*visually-hidden[^"\']*["\'][^>]*>.*?<\/span>/is',
			'',
			$content
		) ?? $content;

		// 2. Remove atributos interativos da API do Gutenberg (data-wp-*).
		$content = preg_replace(
			'/\s+data-wp-[a-z0-9_-]+(?:=(["\']).*?\1)?/is',
			'',
			$content
		) ?? $content;

		// 3. Converte links e imagens relativos (ex.: /post-slug/) em URLs absolutas.
		$content = preg_replace_callback(
			'/\b(href|src)=(["\'])\/(?!\/)([^"\']*)\2/i',
			static function ( array $matches ) use ( $home_base ): string {
				return $matches[1] . '=' . $matches[2] . $home_base . '/' . $matches[3] . $matches[2];
			},
			$content
		) ?? $content;

		// 4. Adiciona destaque ao final informando origem e data de publicação.
		$permalink = get_permalink();
		$data_pub  = wp_date( 'j \d\e F \d\e Y', get_post_timestamp() );
		$site_nome = wp_parse_url( $home_base, PHP_URL_HOST ) ?: 'viniciuscodes.com.br';

		$rodape = sprintf(
			"\n<hr />\n<blockquote><p>Texto publicado originalmente em <a href=\"%s\">%s</a> no dia %s.</p></blockquote>",
			esc_url( (string) $permalink ),
			esc_html( (string) $site_nome ),
			esc_html( (string) $data_pub )
		);

		return $content . $rodape;
	},
	99,
	2
);
