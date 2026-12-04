<?php
/**
 * Recursos de prontidão para agentes de IA (Agent-Ready).
 *
 * Centraliza:
 * - robots.txt com diretiva Content-Signal
 * - Sitemap XML com datas <lastmod> no índice, posts e taxonomias
 * - Dados estruturados JSON-LD (Organization, Person, WebSite, Blog/BlogPosting/WebPage, sameAs, contactPoint)
 * - Endpoint /llms.txt
 * - Negociação de conteúdo Markdown (Accept: text/markdown)
 * - MCP Server Card (/.well-known/mcp/server-card.json) e endpoint REST MCP mínimo
 *
 * @package ViniciusCodes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 1. robots.txt com Content-Signal e acesso liberado para agentes.
 */
add_filter(
	'robots_txt',
	static function ( string $saida, $publico ): string {
		if ( '0' === (string) $publico ) {
			return $saida;
		}

		$linhas = array(
			'# robots.txt para viniciuscodes.com.br',
			'User-agent: *',
			'Content-Signal: search=yes, ai-input=yes, ai-train=no',
			'Allow: /',
			'',
			'# O painel do WordPress nao precisa ser indexado.',
			'Disallow: /wp-admin/',
			'Allow: /wp-admin/admin-ajax.php',
			'',
			'Sitemap: ' . home_url( '/wp-sitemap.xml' ),
		);

		return implode( "\n", $linhas ) . "\n";
	},
	20,
	2
);

/**
 * 2. Sitemap: garante <lastmod> no índice, posts, páginas e taxonomias.
 */
add_filter(
	'wp_sitemaps_index_entry',
	static function ( array $sitemap_entry ): array {
		if ( empty( $sitemap_entry['lastmod'] ) ) {
			$latest = get_lastpostmodified( 'GMT' );
			if ( $latest ) {
				$sitemap_entry['lastmod'] = gmdate( 'c', strtotime( $latest ) );
			}
		}
		return $sitemap_entry;
	},
	10,
	1
);

add_filter(
	'wp_sitemaps_posts_entry',
	static function ( array $entry, WP_Post $post ): array {
		if ( empty( $entry['lastmod'] ) ) {
			$entry['lastmod'] = get_post_modified_time( DATE_W3C, false, $post );
		}
		return $entry;
	},
	10,
	2
);

add_filter(
	'wp_sitemaps_taxonomies_entry',
	static function ( array $entry, WP_Term $term ): array {
		if ( empty( $entry['lastmod'] ) ) {
			$latest = get_lastpostmodified( 'GMT' );
			if ( $latest ) {
				$entry['lastmod'] = gmdate( 'c', strtotime( $latest ) );
			}
		}
		return $entry;
	},
	10,
	2
);

/**
 * 3. Dados estruturados JSON-LD (@graph) no <head>.
 */
add_action(
	'wp_head',
	static function (): void {
		$site_url   = trailingslashit( home_url( '/' ) );
		$email      = 'contato@viniciuscodes.com.br';
		$same_as    = array(
			'https://www.linkedin.com/in/viniciuscodes/',
			'https://www.youtube.com/@viniciuscodes',
			'https://www.instagram.com/viniciuscodes',
			'https://github.com/ViniciusMarti',
		);
		$logo_url   = function_exists( 'vc_imagem_social' ) ? vc_imagem_social( 0 ) : get_site_icon_url( 512 );
		$desc_site  = 'Blog pessoal independente de Vinicius Oliveira em Curitiba, PR. Textos sobre tecnologia, dados, neurodivergência (AuDHD), finanças pragmáticas, viagens e leituras.';

		$organization = array(
			'@type'         => 'Organization',
			'@id'           => $site_url . '#organization',
			'name'          => 'Vinicius Codes',
			'alternateName' => '@viniciuscodes',
			'url'           => $site_url,
			'description'   => $desc_site,
			'email'         => 'mailto:' . $email,
			'sameAs'        => $same_as,
			'founder'       => array( '@id' => $site_url . '#person' ),
			'address'       => array(
				'@type'           => 'PostalAddress',
				'addressLocality' => 'Curitiba',
				'addressRegion'   => 'PR',
				'addressCountry'  => 'BR',
			),
			'contactPoint'  => array(
				'@type'             => 'ContactPoint',
				'contactType'       => 'customer support',
				'email'             => $email,
				'url'               => home_url( '/contato/' ),
				'availableLanguage' => array( 'Portuguese', 'English' ),
			),
		);
		if ( ! empty( $logo_url ) ) {
			$organization['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => $logo_url,
			);
		}

		$person = array(
			'@type'         => 'Person',
			'@id'           => $site_url . '#person',
			'name'          => 'Vinicius Oliveira',
			'alternateName' => '@viniciuscodes',
			'url'           => home_url( '/sobre/' ),
			'email'         => 'mailto:' . $email,
			'jobTitle'      => 'Product Owner de Dados',
			'sameAs'        => $same_as,
			'worksFor'      => array( '@id' => $site_url . '#organization' ),
		);

		$website = array(
			'@type'           => 'WebSite',
			'@id'             => $site_url . '#website',
			'url'             => $site_url,
			'name'            => 'Vinicius Codes',
			'alternateName'   => '@viniciuscodes',
			'description'     => $desc_site,
			'inLanguage'      => 'pt-BR',
			'publisher'       => array( '@id' => $site_url . '#organization' ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => $site_url . '?s={search_term_string}',
				),
				'query-input' => 'required name=search_term_string',
			),
		);

		$graph = array( $organization, $person, $website );

		if ( is_front_page() || is_home() ) {
			$graph[] = array(
				'@type'       => array( 'CollectionPage', 'Blog' ),
				'@id'         => $site_url . '#webpage',
				'url'         => $site_url,
				'name'        => 'Vinicius Codes (@viniciuscodes)',
				'description' => $desc_site,
				'inLanguage'  => 'pt-BR',
				'isPartOf'    => array( '@id' => $site_url . '#website' ),
				'about'       => array( '@id' => $site_url . '#organization' ),
				'publisher'   => array( '@id' => $site_url . '#organization' ),
			);
		} elseif ( is_singular( 'post' ) ) {
			$post_id = (int) get_queried_object_id();
			$url     = get_permalink( $post_id );
			$article = array(
				'@type'            => 'BlogPosting',
				'@id'              => $url . '#article',
				'mainEntityOfPage' => array( '@id' => $url ),
				'url'              => $url,
				'headline'         => get_the_title( $post_id ),
				'description'      => function_exists( 'vc_descricao' ) ? vc_descricao() : wp_strip_all_tags( get_the_excerpt( $post_id ) ),
				'datePublished'    => get_the_date( DATE_W3C, $post_id ),
				'dateModified'     => get_the_modified_date( DATE_W3C, $post_id ),
				'inLanguage'       => 'pt-BR',
				'author'           => array( '@id' => $site_url . '#person' ),
				'publisher'        => array( '@id' => $site_url . '#organization' ),
				'isPartOf'         => array( '@id' => $site_url . '#website' ),
			);
			if ( function_exists( 'vc_imagem_social' ) ) {
				$img = vc_imagem_social( $post_id );
				if ( $img ) {
					$article['image'] = $img;
				}
			}
			$graph[] = $article;
		} elseif ( is_page() ) {
			$post_id   = (int) get_queried_object_id();
			$slug      = get_post_field( 'post_name', $post_id );
			$page_type = 'WebPage';
			if ( 'sobre' === $slug ) {
				$page_type = 'AboutPage';
			} elseif ( 'contato' === $slug ) {
				$page_type = 'ContactPage';
			}
			$url     = get_permalink( $post_id );
			$graph[] = array(
				'@type'       => $page_type,
				'@id'         => $url . '#webpage',
				'url'         => $url,
				'name'        => get_the_title( $post_id ),
				'description' => function_exists( 'vc_descricao' ) ? vc_descricao() : '',
				'inLanguage'  => 'pt-BR',
				'isPartOf'    => array( '@id' => $site_url . '#website' ),
				'about'       => array( '@id' => $site_url . '#organization' ),
			);
		}

		$schema = array(
			'@context' => 'https://schema.org',
			'@graph'   => $graph,
		);

		echo "\n" . '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	},
	5
);

/**
 * 4. Endpoints virtuais: /llms.txt, /.well-known/mcp/server-card.json e Accept: text/markdown.
 */
add_action(
	'template_redirect',
	static function (): void {
		$req_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
		$path    = (string) wp_parse_url( $req_uri, PHP_URL_PATH );

		// 4a. MCP Server Card (SEP-1649)
		if ( '/.well-known/mcp/server-card.json' === $path ) {
			status_header( 200 );
			header( 'Content-Type: application/json; charset=utf-8' );
			header( 'Access-Control-Allow-Origin: *' );
			header( 'Cache-Control: public, max-age=3600' );

			$card = array(
				'serverInfo'       => array(
					'name'        => 'viniciuscodes',
					'title'       => 'Vinicius Codes',
					'version'     => '1.0.0',
					'description' => 'Blog pessoal independente de Vinicius Oliveira (@viniciuscodes) sobre tecnologia, dados, neurodivergência (AuDHD), finanças pragmáticas, viagens e leituras.',
				),
				'protocolVersion'  => '2025-06-18',
				'transport'        => array(
					'type'     => 'streamable-http',
					'endpoint' => home_url( '/wp-json/vc-mcp/v1/mcp' ),
				),
				'capabilities'     => array(
					'tools'     => array( 'listChanged' => false ),
					'resources' => array(
						'subscribe'   => false,
						'listChanged' => false,
					),
				),
				'documentationUrl' => home_url( '/llms.txt' ),
			);

			echo wp_json_encode( $card, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
			exit;
		}

		// 4b. /llms.txt
		if ( '/llms.txt' === $path ) {
			status_header( 200 );
			header( 'Content-Type: text/plain; charset=utf-8' );
			header( 'Cache-Control: public, max-age=3600' );

			$lines = array(
				'# Vinicius Codes (@viniciuscodes)',
				'',
				'> Blog pessoal independente de Vinicius Oliveira em Curitiba, PR. Textos sobre tecnologia, dados, neurodivergência (AuDHD), finanças pragmáticas, viagens e leituras.',
				'',
				'## Páginas principais',
				'',
				'- [Sobre](' . home_url( '/sobre/' ) . '): Quem é Vinicius Oliveira, trajetória em marketing e dados, e diagnóstico de AuDHD.',
				'- [Contato](' . home_url( '/contato/' ) . '): Formulário de contato, e-mail (contato@viniciuscodes.com.br) e redes sociais.',
				'- [Privacidade](' . home_url( '/privacidade/' ) . '): Política de privacidade e uso de dados do site.',
				'- [Leituras](' . home_url( '/leituras/' ) . '): Acervo pesquisável de livros lidos e avaliados.',
				'- [Viagens](' . home_url( '/viagens/' ) . '): Registros e roteiros de viagens pelo Brasil e exterior.',
				'- [Blogs que leio](' . home_url( '/blogroll/' ) . '): Blogroll de sites e blogs independentes recomendados.',
				'- [Assinar](' . home_url( '/assinar/' ) . '): Como acompanhar o blog via RSS (/feed.xml) ou e-mail.',
				'',
				'## Artigos recentes',
				'',
			);

			$recent = get_posts(
				array(
					'post_type'      => 'post',
					'post_status'    => 'publish',
					'posts_per_page' => 15,
					'orderby'        => 'date',
					'order'          => 'DESC',
				)
			);

			foreach ( $recent as $p ) {
				$title   = wp_strip_all_tags( get_the_title( $p ) );
				$url     = get_permalink( $p );
				$date    = get_the_date( 'Y-m-d', $p );
				$lines[] = sprintf( '- [%s](%s) (%s)', $title, $url, $date );
			}

			$lines[] = '';
			$lines[] = '## Recursos para agentes e feeds';
			$lines[] = '';
			$lines[] = '- RSS Feed: ' . home_url( '/feed.xml' );
			$lines[] = '- Sitemap XML: ' . home_url( '/wp-sitemap.xml' );
			$lines[] = '- MCP Server Card: ' . home_url( '/.well-known/mcp/server-card.json' );
			$lines[] = '- Contato direto: mailto:contato@viniciuscodes.com.br';
			$lines[] = '- Negociação Markdown: envie o cabeçalho `Accept: text/markdown` em qualquer página ou artigo.';

			echo implode( "\n", $lines ) . "\n";
			exit;
		}

		// 4c. Negociação de conteúdo Markdown (Accept: text/markdown)
		$accept = isset( $_SERVER['HTTP_ACCEPT'] ) ? strtolower( (string) wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ) : '';
		if ( ! is_admin() && false !== strpos( $accept, 'text/markdown' ) ) {
			vc_render_markdown_response();
			exit;
		}
	},
	1
);

/**
 * Converte HTML simples de conteúdo WordPress para Markdown legível por agentes.
 *
 * @param string $html HTML renderizado.
 * @return string
 */
function vc_html_to_markdown( string $html ): string {
	$md = $html;
	$md = preg_replace( '/<h1[^>]*>(.*?)<\/h1>/is', "\n# $1\n\n", $md );
	$md = preg_replace( '/<h2[^>]*>(.*?)<\/h2>/is', "\n## $1\n\n", $md );
	$md = preg_replace( '/<h3[^>]*>(.*?)<\/h3>/is', "\n### $1\n\n", $md );
	$md = preg_replace( '/<h4[^>]*>(.*?)<\/h4>/is', "\n#### $1\n\n", $md );
	$md = preg_replace( '/<a[^>]+href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is', '[$2]($1)', $md );
	$md = preg_replace( '/<(strong|b)[^>]*>(.*?)<\/\1>/is', '**$2**', $md );
	$md = preg_replace( '/<(em|i)[^>]*>(.*?)<\/\1>/is', '*$2*', $md );
	$md = preg_replace( '/<li[^>]*>(.*?)<\/li>/is', "- $1\n", $md );
	$md = preg_replace( '/<blockquote[^>]*>(.*?)<\/blockquote>/is', "\n> $1\n\n", $md );
	$md = preg_replace( '/<p[^>]*>(.*?)<\/p>/is', "$1\n\n", $md );
	$md = preg_replace( '/<br\s*\/?>/i', "\n", $md );
	$md = wp_strip_all_tags( $md );
	$md = html_entity_decode( $md, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$md = preg_replace( "/\n{3,}/", "\n\n", $md );
	return trim( $md );
}

/**
 * Emite a representação em Markdown da página atual.
 */
function vc_render_markdown_response(): void {
	status_header( 200 );
	header( 'Content-Type: text/markdown; charset=utf-8' );
	header( 'Vary: Accept' );

	if ( is_front_page() || is_home() ) {
		$out = array(
			'# Vinicius Codes (@viniciuscodes)',
			'',
			'Blog pessoal independente de Vinicius Oliveira em Curitiba, PR. Textos sobre tecnologia, dados, neurodivergência (AuDHD), finanças pragmáticas, viagens e leituras.',
			'',
			'## Navegação',
			'',
			'- [Sobre](' . home_url( '/sobre/' ) . ')',
			'- [Leituras](' . home_url( '/leituras/' ) . ')',
			'- [Blogs que leio](' . home_url( '/blogroll/' ) . ')',
			'- [Contato](' . home_url( '/contato/' ) . ') (`contato@viniciuscodes.com.br`)',
			'- [Privacidade](' . home_url( '/privacidade/' ) . ')',
			'- [Assinar por RSS](' . home_url( '/assinar/' ) . ')',
			'',
			'## Publicações recentes',
			'',
		);

		$posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 15,
			)
		);
		foreach ( $posts as $p ) {
			$out[] = sprintf( '- [%s](%s) — %s', wp_strip_all_tags( get_the_title( $p ) ), get_permalink( $p ), get_the_date( 'Y-m-d', $p ) );
		}

		echo implode( "\n", $out ) . "\n";
		return;
	}

	if ( is_singular() ) {
		$post_id = (int) get_queried_object_id();
		$title   = wp_strip_all_tags( get_the_title( $post_id ) );
		$url     = get_permalink( $post_id );
		$date    = get_the_date( 'Y-m-d', $post_id );
		$content = apply_filters( 'the_content', get_post_field( 'post_content', $post_id ) );

		echo '# ' . $title . "\n\n";
		echo 'URL: ' . $url . "\n";
		echo 'Publicado em: ' . $date . "\n\n";
		echo vc_html_to_markdown( $content ) . "\n";
		return;
	}

	echo '# ' . wp_strip_all_tags( wp_get_document_title() ) . "\n\n";
	echo 'URL: ' . home_url( add_query_arg( array() ) ) . "\n";
}

/**
 * 5. Endpoint REST MCP mínimo (/wp-json/vc-mcp/v1/mcp) para suportar o Server Card.
 */
add_action(
	'rest_api_init',
	static function (): void {
		register_rest_route(
			'vc-mcp/v1',
			'/mcp',
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => static function ( WP_REST_Request $request ) {
					$body   = $request->get_json_params();
					$id     = $body['id'] ?? null;
					$method = $body['method'] ?? '';
					$params = is_array( $body['params'] ?? null ) ? $body['params'] : array();

					if ( 'initialize' === $method ) {
						return new WP_REST_Response(
							array(
								'jsonrpc' => '2.0',
								'id'      => $id,
								'result'  => array(
									'protocolVersion' => '2025-06-18',
									'serverInfo'      => array(
										'name'    => 'viniciuscodes',
										'version' => '1.0.0',
									),
									'capabilities'    => array(
										'tools' => array( 'listChanged' => false ),
									),
								),
							),
							200
						);
					}

					if ( 'tools/list' === $method ) {
						return new WP_REST_Response(
							array(
								'jsonrpc' => '2.0',
								'id'      => $id,
								'result'  => array(
									'tools' => array(
										array(
											'name'        => 'search_posts',
											'description' => 'Busca artigos publicados no blog viniciuscodes.com.br por palavra-chave.',
											'inputSchema' => array(
												'type'       => 'object',
												'properties' => array(
													'query' => array(
														'type'        => 'string',
														'description' => 'Termo de busca.',
													),
												),
												'required'   => array( 'query' ),
											),
										),
										array(
											'name'        => 'get_recent_posts',
											'description' => 'Lista os artigos mais recentes do blog viniciuscodes.com.br.',
											'inputSchema' => array(
												'type'       => 'object',
												'properties' => array(
													'limit' => array(
														'type'        => 'integer',
														'description' => 'Quantidade máxima de posts (1 a 20).',
													),
												),
											),
										),
									),
								),
							),
							200
						);
					}

					if ( 'tools/call' === $method ) {
						$tool_name = $params['name'] ?? '';
						$tool_args = is_array( $params['arguments'] ?? null ) ? $params['arguments'] : array();

						if ( 'search_posts' === $tool_name ) {
							$q     = sanitize_text_field( (string) ( $tool_args['query'] ?? '' ) );
							$posts = get_posts(
								array(
									'post_type'      => 'post',
									'post_status'    => 'publish',
									's'              => $q,
									'posts_per_page' => 10,
								)
							);
							$items = array_map(
								static fn( WP_Post $p ) => array(
									'title' => wp_strip_all_tags( get_the_title( $p ) ),
									'url'   => get_permalink( $p ),
									'date'  => get_the_date( 'Y-m-d', $p ),
								),
								$posts
							);
							return new WP_REST_Response(
								array(
									'jsonrpc' => '2.0',
									'id'      => $id,
									'result'  => array(
										'content' => array(
											array(
												'type' => 'text',
												'text' => wp_json_encode( $items, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
											),
										),
									),
								),
								200
							);
						}

						if ( 'get_recent_posts' === $tool_name ) {
							$limit = max( 1, min( 20, (int) ( $tool_args['limit'] ?? 10 ) ) );
							$posts = get_posts(
								array(
									'post_type'      => 'post',
									'post_status'    => 'publish',
									'posts_per_page' => $limit,
								)
							);
							$items = array_map(
								static fn( WP_Post $p ) => array(
									'title' => wp_strip_all_tags( get_the_title( $p ) ),
									'url'   => get_permalink( $p ),
									'date'  => get_the_date( 'Y-m-d', $p ),
								),
								$posts
							);
							return new WP_REST_Response(
								array(
									'jsonrpc' => '2.0',
									'id'      => $id,
									'result'  => array(
										'content' => array(
											array(
												'type' => 'text',
												'text' => wp_json_encode( $items, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ),
											),
										),
									),
								),
								200
							);
						}
					}

					return new WP_REST_Response(
						array(
							'jsonrpc' => '2.0',
							'id'      => $id,
							'error'   => array(
								'code'    => -32601,
								'message' => 'Method not found',
							),
						),
						200
					);
				},
			)
		);
	}
);
