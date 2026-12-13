<?php
/**
 * Painel central "Vinicius Codes" no wp-admin.
 *
 * Centraliza a visibilidade e operacao de recursos que rodam em mu-plugins
 * e modulos do tema sem interface propria: Newsletter, Bluesky Autopost,
 * Fediverse Boost, Agent-Ready/MCP, Mu-Plugins, Shortcodes, Cron e Dados.
 *
 * @package ViniciusCodes
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registra o menu principal "Vinicius Codes" e seus submenus no wp-admin.
 */
function vc_central_registrar_menu(): void {
	add_menu_page(
		'Vinicius Codes',
		'Vinicius Codes',
		'manage_options',
		'vc-central',
		'vc_central_render_pagina',
		'dashicons-admin-site-alt3',
		3
	);

	$submenus = array(
		'geral'      => 'Visão Geral',
		'newsletter' => 'Newsletter',
		'social'     => 'Bluesky e Fediverse',
		'sistema'    => 'Saúde e Regras Ativas',
	);

	foreach ( $submenus as $aba => $rotulo ) {
		$slug = ( 'geral' === $aba ) ? 'vc-central' : 'vc-central&tab=' . $aba;
		add_submenu_page(
			'vc-central',
			'Vinicius Codes: ' . $rotulo,
			$rotulo,
			'manage_options',
			$slug,
			'vc_central_render_pagina'
		);
	}
}
add_action( 'admin_menu', 'vc_central_registrar_menu' );

/**
 * Enfileira a folha de estilos exclusiva do painel central.
 *
 * @param string $hook_suffix Identificador da tela atual do wp-admin.
 */
function vc_central_enqueue_assets( string $hook_suffix ): void {
	if ( false === strpos( $hook_suffix, 'vc-central' ) ) {
		return;
	}

	wp_enqueue_style(
		'vc-admin-central',
		get_theme_file_uri( 'assets/admin-central.css' ),
		array(),
		vc_asset_ver( 'assets/admin-central.css' )
	);
}
add_action( 'admin_enqueue_scripts', 'vc_central_enqueue_assets' );

/**
 * Formata um timestamp Unix no fuso America/Sao_Paulo.
 *
 * @param int $timestamp Timestamp Unix.
 * @return string
 */
function vc_central_formatar_timestamp_br( int $timestamp ): string {
	if ( $timestamp <= 0 ) {
		return 'Não agendado';
	}

	try {
		$dt = new DateTimeImmutable( '@' . $timestamp );
		$dt = $dt->setTimezone( new DateTimeZone( 'America/Sao_Paulo' ) );
		return $dt->format( 'd/m/Y \à\s H:i' ) . ' (Brasília)';
	} catch ( Throwable $e ) {
		return gmdate( 'd/m/Y H:i', $timestamp ) . ' UTC';
	}
}

/**
 * Converte URI ATProto (at://did/app.bsky.feed.post/rkey) em URL publica do Bluesky.
 *
 * @param string $at_uri URI ATProto armazenada em _vc_bluesky_uri.
 * @return string
 */
function vc_central_bluesky_uri_para_url( string $at_uri ): string {
	if ( ! preg_match( '#^at://([^/]+)/app\.bsky\.feed\.post/([^/]+)$#', $at_uri, $m ) ) {
		return '';
	}

	$handle = defined( 'VC_BLUESKY_HANDLE' ) && '' !== (string) VC_BLUESKY_HANDLE
		? (string) VC_BLUESKY_HANDLE
		: $m[1];

	return 'https://bsky.app/profile/' . rawurlencode( $handle ) . '/post/' . rawurlencode( $m[2] );
}

/**
 * Retorna estatisticas da tabela de newsletter.
 *
 * @return array<string, mixed>
 */
function vc_central_newsletter_stats(): array {
	global $wpdb;
	$tabela = $wpdb->prefix . 'vc_newsletter';
	$existe = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tabela ) ) === $tabela );

	$stats = array(
		'existe'         => $existe,
		'total'          => 0,
		'ativos'         => 0,
		'pendentes'      => 0,
		'cancelados'     => 0,
		'ultimo_post_id' => (int) get_option( 'vc_newsletter_ultimo_post_id_enviado', 0 ),
		'proximo_cron'   => (int) wp_next_scheduled( 'vc_newsletter_daily_digest' ),
		'na_fila'        => array(),
	);

	if ( $existe ) {
		$rows = $wpdb->get_results( "SELECT status, COUNT(*) AS qtd FROM {$tabela} GROUP BY status" );
		if ( is_array( $rows ) ) {
			foreach ( $rows as $r ) {
				$qtd = (int) $r->qtd;
				$stats['total'] += $qtd;
				if ( 'ativo' === $r->status ) {
					$stats['ativos'] = $qtd;
				} elseif ( 'pendente' === $r->status ) {
					$stats['pendentes'] = $qtd;
				} elseif ( 'cancelado' === $r->status ) {
					$stats['cancelados'] = $qtd;
				}
			}
		}
	}

	$ultimo_id = $stats['ultimo_post_id'];
	$fila_args = array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'posts_per_page' => 5,
		'orderby'        => 'ID',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	);
	if ( $ultimo_id > 0 ) {
		$fila_args['post__not_in'] = range( 1, $ultimo_id );
	}
	$fila_query       = new WP_Query( $fila_args );
	$stats['na_fila'] = $fila_query->posts;

	return $stats;
}

/**
 * Retorna resumo de posts publicados no Bluesky.
 *
 * @return array<string, mixed>
 */
function vc_central_bluesky_stats(): array {
	global $wpdb;

	$total_posts = (int) wp_count_posts( 'post' )->publish;
	$publicados  = (int) $wpdb->get_var(
		"SELECT COUNT(DISTINCT pm.post_id)
		 FROM {$wpdb->postmeta} pm
		 INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = '_vc_bluesky_uri'
		   AND pm.meta_value <> ''
		   AND p.post_type = 'post'
		   AND p.post_status = 'publish'"
	);

	return array(
		'handle_definido' => defined( 'VC_BLUESKY_HANDLE' ) && '' !== (string) VC_BLUESKY_HANDLE,
		'handle'          => defined( 'VC_BLUESKY_HANDLE' ) ? (string) VC_BLUESKY_HANDLE : '',
		'senha_definida'  => defined( 'VC_BLUESKY_APP_PASSWORD' ) && '' !== (string) VC_BLUESKY_APP_PASSWORD,
		'publicados'      => $publicados,
		'total_posts'     => $total_posts,
	);
}

/**
 * Processa acoes administrativas da Newsletter (adicionar, alterar status, excluir, exportar CSV).
 */
function vc_central_handle_newsletter_action(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sem permissão para executar esta ação.' );
	}

	check_admin_referer( 'vc_central_newsletter_action', 'vc_nonce' );

	global $wpdb;
	$tabela = $wpdb->prefix . 'vc_newsletter';
	$acao   = isset( $_REQUEST['nl_acao'] ) ? sanitize_key( wp_unslash( $_REQUEST['nl_acao'] ) ) : '';
	$redir  = admin_url( 'admin.php?page=vc-central&tab=newsletter' );

	if ( 'exportar_csv' === $acao ) {
		$ativos = $wpdb->get_results( "SELECT email, criado_em, confirmado_em FROM {$tabela} WHERE status = 'ativo' ORDER BY id DESC" );
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="newsletter-ativos-' . gmdate( 'Y-m-d' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' );
		if ( false !== $out ) {
			fputcsv( $out, array( 'email', 'criado_em', 'confirmado_em' ) );
			if ( is_array( $ativos ) ) {
				foreach ( $ativos as $row ) {
					fputcsv( $out, array( $row->email, $row->criado_em, $row->confirmado_em ) );
				}
			}
			fclose( $out );
		}
		exit;
	}

	if ( 'adicionar' === $acao ) {
		$email = isset( $_POST['nl_email'] ) ? sanitize_email( wp_unslash( $_POST['nl_email'] ) ) : '';
		if ( ! is_email( $email ) ) {
			wp_safe_redirect( add_query_arg( 'vc_msg', 'nl_email_invalido', $redir ) );
			exit;
		}

		$agora     = current_time( 'mysql' );
		$token     = wp_generate_password( 32, false );
		$existente = $wpdb->get_row( $wpdb->prepare( "SELECT id FROM {$tabela} WHERE email = %s", $email ) );

		if ( $existente ) {
			$wpdb->update(
				$tabela,
				array(
					'status'        => 'ativo',
					'confirmado_em' => $agora,
				),
				array( 'id' => (int) $existente->id ),
				array( '%s', '%s' ),
				array( '%d' )
			);
		} else {
			$wpdb->insert(
				$tabela,
				array(
					'email'         => $email,
					'token'         => $token,
					'status'        => 'ativo',
					'criado_em'     => $agora,
					'confirmado_em' => $agora,
				),
				array( '%s', '%s', '%s', '%s', '%s' )
			);
		}

		wp_safe_redirect( add_query_arg( 'vc_msg', 'nl_adicionado', $redir ) );
		exit;
	}

	$id = isset( $_POST['nl_id'] ) ? absint( $_POST['nl_id'] ) : 0;
	if ( $id > 0 ) {
		if ( 'ativar' === $acao ) {
			$wpdb->update(
				$tabela,
				array(
					'status'        => 'ativo',
					'confirmado_em' => current_time( 'mysql' ),
				),
				array( 'id' => $id ),
				array( '%s', '%s' ),
				array( '%d' )
			);
			wp_safe_redirect( add_query_arg( 'vc_msg', 'nl_ativado', $redir ) );
			exit;
		}

		if ( 'cancelar' === $acao ) {
			$wpdb->update(
				$tabela,
				array( 'status' => 'cancelado' ),
				array( 'id' => $id ),
				array( '%s' ),
				array( '%d' )
			);
			wp_safe_redirect( add_query_arg( 'vc_msg', 'nl_cancelado', $redir ) );
			exit;
		}

		if ( 'excluir' === $acao ) {
			$wpdb->delete( $tabela, array( 'id' => $id ), array( '%d' ) );
			wp_safe_redirect( add_query_arg( 'vc_msg', 'nl_excluido', $redir ) );
			exit;
		}
	}

	wp_safe_redirect( $redir );
	exit;
}
add_action( 'admin_post_vc_central_newsletter', 'vc_central_handle_newsletter_action' );

/**
 * Processa publicacao manual de um post no Bluesky a partir do painel.
 */
function vc_central_handle_bluesky_publish(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sem permissão para executar esta ação.' );
	}

	check_admin_referer( 'vc_central_bluesky_publish', 'vc_nonce' );

	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$redir   = admin_url( 'admin.php?page=vc-central&tab=social' );

	if ( $post_id <= 0 || ! function_exists( 'vc_bluesky_publicar_post' ) ) {
		wp_safe_redirect( add_query_arg( 'vc_msg', 'bsky_erro', $redir ) );
		exit;
	}

	$res = vc_bluesky_publicar_post( $post_id, false );
	if ( is_wp_error( $res ) ) {
		set_transient( 'vc_central_bsky_last_error', $res->get_error_message(), 120 );
		wp_safe_redirect( add_query_arg( 'vc_msg', 'bsky_erro', $redir ) );
		exit;
	}

	wp_safe_redirect( add_query_arg( 'vc_msg', 'bsky_ok', $redir ) );
	exit;
}
add_action( 'admin_post_vc_central_bluesky_publish', 'vc_central_handle_bluesky_publish' );

/**
 * Lista todos os mu-plugins instalados em wp-content/mu-plugins com metadados reais.
 *
 * @return array<int, array<string, mixed>>
 */
function vc_central_listar_mu_plugins(): array {
	$dir   = defined( 'WPMU_PLUGIN_DIR' ) ? WPMU_PLUGIN_DIR : WP_CONTENT_DIR . '/mu-plugins';
	$itens = array();

	if ( ! is_dir( $dir ) ) {
		return $itens;
	}

	if ( ! function_exists( 'get_plugin_data' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}

	$com_tela = array(
		'vc-redirecionamentos.php'    => 'Ferramentas (Redirecionamentos)',
		'vc-auto-webp-upload.php'     => 'Mídia (Conversão AVIF)',
		'vc-comment-reply-notify.php' => 'Comentários (Notificações)',
	);

	$arquivos = glob( $dir . '/*.php' );
	if ( ! is_array( $arquivos ) ) {
		return $itens;
	}
	sort( $arquivos );

	foreach ( $arquivos as $caminho ) {
		$arquivo = basename( $caminho );
		$dados   = get_plugin_data( $caminho, false, false );
		$nome    = ! empty( $dados['Name'] ) ? (string) $dados['Name'] : $arquivo;
		$desc    = ! empty( $dados['Description'] ) ? (string) $dados['Description'] : '';
		$versao  = ! empty( $dados['Version'] ) ? (string) $dados['Version'] : '-';

		$itens[] = array(
			'arquivo'    => $arquivo,
			'nome'       => $nome,
			'versao'     => $versao,
			'descricao'  => $desc,
			'tamanho'    => size_format( (int) filesize( $caminho ) ),
			'modificado' => vc_central_formatar_timestamp_br( (int) filemtime( $caminho ) ),
			'painel'     => $com_tela[ $arquivo ] ?? 'Segundo plano (sem tela própria)',
			'tem_tela'   => isset( $com_tela[ $arquivo ] ),
		);
	}

	return $itens;
}

/**
 * Extrai a primeira linha util de docblock de um arquivo PHP do tema.
 *
 * @param string $caminho Caminho absoluto do arquivo.
 * @return string
 */
function vc_central_resumo_docblock( string $caminho ): string {
	$conteudo = @file_get_contents( $caminho, false, null, 0, 1024 );
	if ( ! is_string( $conteudo ) ) {
		return '';
	}
	if ( preg_match( '#/\*\*(.*?)\*/#s', $conteudo, $m ) ) {
		$linhas = preg_split( '/\R/', trim( $m[1] ) );
		if ( is_array( $linhas ) ) {
			foreach ( $linhas as $linha ) {
				$limpa = trim( ltrim( trim( $linha ), '*' ) );
				if ( '' !== $limpa && 0 !== strpos( $limpa, '@' ) ) {
					return $limpa;
				}
			}
		}
	}
	return '';
}

/**
 * Exibe avisos de feedback apos acoes POST.
 */
function vc_central_render_notices(): void {
	if ( empty( $_GET['vc_msg'] ) ) {
		return;
	}

	$msg = sanitize_key( wp_unslash( $_GET['vc_msg'] ) );

	$mapa = array(
		'nl_adicionado'     => array( 'success', 'Assinante adicionado e ativado com sucesso na newsletter.' ),
		'nl_ativado'        => array( 'success', 'Status do assinante alterado para ativo.' ),
		'nl_cancelado'      => array( 'info', 'Assinatura marcada como cancelada.' ),
		'nl_excluido'       => array( 'warning', 'Registro removido definitivamente da tabela de newsletter.' ),
		'nl_email_invalido' => array( 'error', 'Informe um endereço de e-mail válido.' ),
		'bsky_ok'           => array( 'success', 'Post publicado no Bluesky com sucesso.' ),
	);

	if ( 'bsky_erro' === $msg ) {
		$detalhe = (string) get_transient( 'vc_central_bsky_last_error' );
		delete_transient( 'vc_central_bsky_last_error' );
		$texto = '' !== $detalhe
			? 'Falha ao publicar no Bluesky: ' . $detalhe
			: 'Falha ao publicar no Bluesky. Verifique as credenciais em wp-config.php.';
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $texto ) . '</p></div>';
		return;
	}

	if ( 'yt_ok' === $msg || 'yt_erro' === $msg ) {
		$detalhe = (string) get_transient( 'vc_central_yt_last_msg' );
		delete_transient( 'vc_central_yt_last_msg' );
		$tipo = ( 'yt_ok' === $msg ) ? 'success' : 'error';
		if ( '' !== $detalhe ) {
			echo '<div class="notice notice-' . esc_attr( $tipo ) . ' is-dismissible"><p>' . esc_html( $detalhe ) . '</p></div>';
		}
		return;
	}

	if ( isset( $mapa[ $msg ] ) ) {
		$tipo  = $mapa[ $msg ][0];
		$texto = $mapa[ $msg ][1];
		echo '<div class="notice notice-' . esc_attr( $tipo ) . ' is-dismissible"><p>' . esc_html( $texto ) . '</p></div>';
	}
}

/**
 * Renderiza a pagina principal do painel "Vinicius Codes".
 */
function vc_central_render_pagina(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Sem permissão para acessar esta página.' );
	}

	$abas_validas = array(
		'geral'      => 'Visão Geral',
		'newsletter' => 'Newsletter',
		'social'     => 'Bluesky e Fediverse',
		'sistema'    => 'Saúde e Regras Ativas',
	);

	$aba = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'geral';
	if ( ! isset( $abas_validas[ $aba ] ) ) {
		$aba = 'geral';
	}

	echo '<div class="wrap vc-central-wrap">';
	echo '<header class="vc-central-header">';
	echo '<div>';
	echo '<h1 class="vc-central-title">Painel Vinicius Codes</h1>';
	echo '<p class="vc-central-subtitle">Visibilidade e controle operacional dos recursos nativos do tema e dos mu-plugins.</p>';
	echo '</div>';
	echo '<a class="button button-secondary" href="' . esc_url( home_url( '/' ) ) . '" target="_blank" rel="noopener noreferrer">Abrir site</a>';
	echo '</header>';

	vc_central_render_notices();

	echo '<nav class="nav-tab-wrapper vc-central-tabs" aria-label="Seções do painel Vinicius Codes">';
	foreach ( $abas_validas as $chave => $rotulo ) {
		$url    = admin_url( 'admin.php?page=vc-central&tab=' . $chave );
		$classe = ( $chave === $aba ) ? 'nav-tab nav-tab-active' : 'nav-tab';
		echo '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $classe ) . '">' . esc_html( $rotulo ) . '</a>';
	}
	echo '</nav>';

	echo '<main class="vc-central-body">';
	if ( 'newsletter' === $aba ) {
		vc_central_render_aba_newsletter();
	} elseif ( 'social' === $aba ) {
		vc_central_render_aba_social();
	} elseif ( 'sistema' === $aba ) {
		vc_central_render_aba_sistema();
	} else {
		vc_central_render_aba_geral();
	}
	echo '</main>';
	echo '</div>';
}

/**
 * Aba 1: Visao Geral.
 */
function vc_central_render_aba_geral(): void {
	$nl         = vc_central_newsletter_stats();
	$bsky       = vc_central_bluesky_stats();
	$mu_plugins = vc_central_listar_mu_plugins();
	$modo_natal = defined( 'VC_MODO_NATAL' ) && VC_MODO_NATAL;

	echo '<section class="vc-kpi-grid">';

	echo '<article class="vc-kpi-card">';
	echo '<span class="vc-kpi-label">Newsletter (ativos)</span>';
	echo '<strong class="vc-kpi-value">' . esc_html( (string) $nl['ativos'] ) . '</strong>';
	echo '<span class="vc-kpi-meta">' . esc_html( $nl['pendentes'] . ' pendentes, ' . $nl['cancelados'] . ' cancelados' ) . '</span>';
	echo '<a class="vc-kpi-link" href="' . esc_url( admin_url( 'admin.php?page=vc-central&tab=newsletter' ) ) . '">Gerenciar inscritos</a>';
	echo '</article>';

	echo '<article class="vc-kpi-card">';
	echo '<span class="vc-kpi-label">Bluesky Autopost</span>';
	echo '<strong class="vc-kpi-value">' . esc_html( $bsky['publicados'] . ' / ' . $bsky['total_posts'] ) . '</strong>';
	echo '<span class="vc-kpi-meta">' . ( ( $bsky['handle_definido'] && $bsky['senha_definida'] ) ? 'Credenciais configuradas (@' . esc_html( $bsky['handle'] ) . ')' : 'Credenciais ausentes no wp-config.php' ) . '</span>';
	echo '<a class="vc-kpi-link" href="' . esc_url( admin_url( 'admin.php?page=vc-central&tab=social' ) ) . '">Ver publicações</a>';
	echo '</article>';

	echo '<article class="vc-kpi-card">';
	echo '<span class="vc-kpi-label">Mu-Plugins ativos</span>';
	echo '<strong class="vc-kpi-value">' . esc_html( (string) count( $mu_plugins ) ) . '</strong>';
	echo '<span class="vc-kpi-meta">Carregados antes do tema em wp-content/mu-plugins</span>';
	echo '<a class="vc-kpi-link" href="' . esc_url( admin_url( 'admin.php?page=vc-central&tab=sistema' ) ) . '">Auditar regras</a>';
	echo '</article>';

	echo '<article class="vc-kpi-card">';
	echo '<span class="vc-kpi-label">Próximo disparo matinal</span>';
	echo '<strong class="vc-kpi-value vc-kpi-value-sm">' . esc_html( vc_central_formatar_timestamp_br( (int) $nl['proximo_cron'] ) ) . '</strong>';
	echo '<span class="vc-kpi-meta">' . esc_html( count( $nl['na_fila'] ) . ' post(s) na fila para envio' ) . '</span>';
	echo '<span class="vc-kpi-meta">Modo Natal: ' . ( $modo_natal ? 'Ativo' : 'Desativado' ) . '</span>';
	echo '</article>';

	echo '</section>';

	echo '<div class="vc-two-col">';

	echo '<section class="vc-panel">';
	echo '<h2 class="vc-panel-title">Endpoints públicos e de IA</h2>';
	echo '<p class="vc-panel-desc">Endereços gerados automaticamente pelo tema e pelos mu-plugins.</p>';
	$endpoints = array(
		'Feed RSS principal'    => home_url( '/feed.xml' ),
		'Feed dedicado Substack' => home_url( '/feed-substack/' ),
		'Diretrizes para LLMs'  => home_url( '/llms.txt' ),
		'MCP Server Card'       => home_url( '/.well-known/mcp/server-card.json' ),
		'Política robots.txt'   => home_url( '/robots.txt' ),
		'Página de assinatura'  => home_url( '/assinar/' ),
	);
	echo '<ul class="vc-link-list">';
	foreach ( $endpoints as $nome => $url ) {
		echo '<li>';
		echo '<span>' . esc_html( $nome ) . '</span>';
		echo '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( wp_parse_url( $url, PHP_URL_PATH ) ?: '/' ) . '</a>';
		echo '</li>';
	}
	echo '</ul>';
	echo '</section>';

	echo '<section class="vc-panel">';
	echo '<h2 class="vc-panel-title">Atalhos de administração existentes</h2>';
	echo '<p class="vc-panel-desc">Telas que já existem no wp-admin espalhadas por outros menus.</p>';
	$atalhos = array(
		'Acervo (Livros, Filmes, Séries e Teatro)' => admin_url( 'admin.php?page=vc-acervo' ),
		'Obras (Custom Post Type)'                 => admin_url( 'edit.php?post_type=obra' ),
		'Vídeos (Custom Post Type)'                => admin_url( 'edit.php?post_type=video' ),
		'Comentários em threads'                   => admin_url( 'edit-comments.php' ),
		'Plugins Obrigatórios (mu-plugins)'        => admin_url( 'plugins.php?plugin_status=mustuse' ),
	);
	echo '<ul class="vc-link-list">';
	foreach ( $atalhos as $nome => $url ) {
		echo '<li>';
		echo '<span>' . esc_html( $nome ) . '</span>';
		echo '<a href="' . esc_url( $url ) . '">Abrir</a>';
		echo '</li>';
	}
	echo '</ul>';
	echo '</section>';

	echo '</div>';
}

/**
 * Aba 2: Newsletter.
 */
function vc_central_render_aba_newsletter(): void {
	global $wpdb;
	$tabela = $wpdb->prefix . 'vc_newsletter';
	$stats  = vc_central_newsletter_stats();

	if ( ! $stats['existe'] ) {
		echo '<div class="notice notice-warning"><p>A tabela <code>' . esc_html( $tabela ) . '</code> ainda não foi criada no banco de dados.</p></div>';
		return;
	}

	$filtro_status = isset( $_GET['nl_status'] ) ? sanitize_key( wp_unslash( $_GET['nl_status'] ) ) : 'todos';
	if ( ! in_array( $filtro_status, array( 'todos', 'ativo', 'pendente', 'cancelado' ), true ) ) {
		$filtro_status = 'todos';
	}
	$busca = isset( $_GET['nl_busca'] ) ? sanitize_text_field( wp_unslash( $_GET['nl_busca'] ) ) : '';

	echo '<section class="vc-kpi-grid">';
	echo '<article class="vc-kpi-card"><span class="vc-kpi-label">Ativos</span><strong class="vc-kpi-value">' . esc_html( (string) $stats['ativos'] ) . '</strong><span class="vc-kpi-meta">Recebem o disparo às 07:00</span></article>';
	echo '<article class="vc-kpi-card"><span class="vc-kpi-label">Pendentes</span><strong class="vc-kpi-value">' . esc_html( (string) $stats['pendentes'] ) . '</strong><span class="vc-kpi-meta">Aguardando double opt-in</span></article>';
	echo '<article class="vc-kpi-card"><span class="vc-kpi-label">Cancelados</span><strong class="vc-kpi-value">' . esc_html( (string) $stats['cancelados'] ) . '</strong><span class="vc-kpi-meta">Opt-out concluído</span></article>';
	echo '<article class="vc-kpi-card"><span class="vc-kpi-label">Próximo Cron</span><strong class="vc-kpi-value vc-kpi-value-sm">' . esc_html( vc_central_formatar_timestamp_br( (int) $stats['proximo_cron'] ) ) . '</strong><span class="vc-kpi-meta">Hook: vc_newsletter_daily_digest</span></article>';
	echo '</section>';

	// Fila de disparo e ultimo post enviado.
	echo '<div class="vc-two-col">';
	echo '<section class="vc-panel">';
	echo '<h2 class="vc-panel-title">Fila do próximo disparo (07:00)</h2>';
	$ultimo_id = (int) $stats['ultimo_post_id'];
	if ( $ultimo_id > 0 ) {
		$ultimo_titulo = get_the_title( $ultimo_id );
		echo '<p class="vc-panel-desc">Último post já enviado: <strong>#' . esc_html( (string) $ultimo_id ) . '</strong> ';
		if ( '' !== $ultimo_titulo ) {
			echo '(<a href="' . esc_url( get_permalink( $ultimo_id ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $ultimo_titulo ) . '</a>)';
		}
		echo '</p>';
	} else {
		echo '<p class="vc-panel-desc">Nenhum disparo registrado ainda em <code>vc_newsletter_ultimo_post_id_enviado</code>.</p>';
	}

	if ( empty( $stats['na_fila'] ) ) {
		echo '<p class="vc-empty-state">Nenhum post novo pendente para o disparo de amanhã.</p>';
	} else {
		echo '<ul class="vc-link-list">';
		foreach ( $stats['na_fila'] as $p ) {
			echo '<li>';
			echo '<span>#' . esc_html( (string) $p->ID ) . ' ' . esc_html( get_the_title( $p ) ) . '</span>';
			echo '<a href="' . esc_url( get_permalink( $p ) ) . '" target="_blank" rel="noopener noreferrer">Ver post</a>';
			echo '</li>';
		}
		echo '</ul>';
	}
	echo '</section>';

	// Adicionar manualmente + Exportar CSV.
	echo '<section class="vc-panel">';
	echo '<h2 class="vc-panel-title">Ações rápidas da Newsletter</h2>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="vc-inline-form">';
	wp_nonce_field( 'vc_central_newsletter_action', 'vc_nonce' );
	echo '<input type="hidden" name="action" value="vc_central_newsletter">';
	echo '<input type="hidden" name="nl_acao" value="adicionar">';
	echo '<label for="vc-nl-email" class="screen-reader-text">E-mail do assinante</label>';
	echo '<input id="vc-nl-email" type="email" name="nl_email" placeholder="novo@email.com" required class="regular-text">';
	echo '<button type="submit" class="button button-primary">Adicionar ativo</button>';
	echo '</form>';

	$export_url = wp_nonce_url(
		admin_url( 'admin-post.php?action=vc_central_newsletter&nl_acao=exportar_csv' ),
		'vc_central_newsletter_action',
		'vc_nonce'
	);
	echo '<div class="vc-action-row">';
	echo '<a href="' . esc_url( $export_url ) . '" class="button button-secondary">Exportar ativos (CSV)</a>';
	echo '<span class="vc-muted">Shortcode em uso: <code>[vc_newsletter_form]</code></span>';
	echo '</div>';
	echo '</section>';
	echo '</div>';

	// Filtros e tabela de assinantes.
	$where  = array( '1=1' );
	$params = array();

	if ( 'todos' !== $filtro_status ) {
		$where[]  = 'status = %s';
		$params[] = $filtro_status;
	}
	if ( '' !== $busca ) {
		$where[]  = 'email LIKE %s';
		$params[] = '%' . $wpdb->esc_like( $busca ) . '%';
	}

	$sql = "SELECT id, email, status, criado_em, confirmado_em FROM {$tabela} WHERE " . implode( ' AND ', $where ) . ' ORDER BY id DESC LIMIT 200';
	$registros = ! empty( $params )
		? $wpdb->get_results( $wpdb->prepare( $sql, $params ) )
		: $wpdb->get_results( $sql );

	echo '<section class="vc-panel">';
	echo '<div class="vc-toolbar">';
	echo '<div class="vc-filter-pills">';
	$opcoes_filtro = array(
		'todos'     => 'Todos (' . $stats['total'] . ')',
		'ativo'     => 'Ativos (' . $stats['ativos'] . ')',
		'pendente'  => 'Pendentes (' . $stats['pendentes'] . ')',
		'cancelado' => 'Cancelados (' . $stats['cancelados'] . ')',
	);
	foreach ( $opcoes_filtro as $chave => $rotulo ) {
		$url    = add_query_arg(
			array(
				'page'      => 'vc-central',
				'tab'       => 'newsletter',
				'nl_status' => $chave,
			),
			admin_url( 'admin.php' )
		);
		$classe = ( $chave === $filtro_status ) ? 'vc-pill vc-pill-active' : 'vc-pill';
		echo '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $classe ) . '">' . esc_html( $rotulo ) . '</a>';
	}
	echo '</div>';

	echo '<form method="get" action="' . esc_url( admin_url( 'admin.php' ) ) . '" class="vc-search-form">';
	echo '<input type="hidden" name="page" value="vc-central">';
	echo '<input type="hidden" name="tab" value="newsletter">';
	echo '<input type="hidden" name="nl_status" value="' . esc_attr( $filtro_status ) . '">';
	echo '<input type="search" name="nl_busca" value="' . esc_attr( $busca ) . '" placeholder="Buscar e-mail...">';
	echo '<button type="submit" class="button">Filtrar</button>';
	echo '</form>';
	echo '</div>';

	echo '<table class="widefat striped vc-table">';
	echo '<thead><tr><th>E-mail</th><th>Status</th><th>Inscrito em</th><th>Confirmado em</th><th>Ações</th></tr></thead>';
	echo '<tbody>';

	if ( empty( $registros ) ) {
		echo '<tr><td colspan="5" class="vc-empty-cell">Nenhum assinante encontrado com os filtros atuais.</td></tr>';
	} else {
		foreach ( $registros as $r ) {
			$badge_class = 'vc-badge-muted';
			if ( 'ativo' === $r->status ) {
				$badge_class = 'vc-badge-ok';
			} elseif ( 'pendente' === $r->status ) {
				$badge_class = 'vc-badge-warn';
			}

			echo '<tr>';
			echo '<td><strong>' . esc_html( (string) $r->email ) . '</strong></td>';
			echo '<td><span class="vc-badge ' . esc_attr( $badge_class ) . '">' . esc_html( (string) $r->status ) . '</span></td>';
			echo '<td>' . esc_html( (string) $r->criado_em ) . '</td>';
			echo '<td>' . esc_html( ! empty( $r->confirmado_em ) ? (string) $r->confirmado_em : '-' ) . '</td>';
			echo '<td class="vc-row-actions">';

			if ( 'ativo' !== $r->status ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="vc-inline-action">';
				wp_nonce_field( 'vc_central_newsletter_action', 'vc_nonce' );
				echo '<input type="hidden" name="action" value="vc_central_newsletter">';
				echo '<input type="hidden" name="nl_acao" value="ativar">';
				echo '<input type="hidden" name="nl_id" value="' . esc_attr( (string) $r->id ) . '">';
				echo '<button type="submit" class="button button-small">Ativar</button>';
				echo '</form>';
			}

			if ( 'cancelado' !== $r->status ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="vc-inline-action">';
				wp_nonce_field( 'vc_central_newsletter_action', 'vc_nonce' );
				echo '<input type="hidden" name="action" value="vc_central_newsletter">';
				echo '<input type="hidden" name="nl_acao" value="cancelar">';
				echo '<input type="hidden" name="nl_id" value="' . esc_attr( (string) $r->id ) . '">';
				echo '<button type="submit" class="button button-small">Cancelar</button>';
				echo '</form>';
			}

			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="vc-inline-action">';
			wp_nonce_field( 'vc_central_newsletter_action', 'vc_nonce' );
			echo '<input type="hidden" name="action" value="vc_central_newsletter">';
			echo '<input type="hidden" name="nl_acao" value="excluir">';
			echo '<input type="hidden" name="nl_id" value="' . esc_attr( (string) $r->id ) . '">';
			echo '<button type="submit" class="button button-small button-link-delete">Excluir</button>';
			echo '</form>';

			echo '</td>';
			echo '</tr>';
		}
	}

	echo '</tbody></table>';
	echo '</section>';
}

/**
 * Aba 3: Bluesky e Fediverse.
 */
function vc_central_render_aba_social(): void {
	$bsky = vc_central_bluesky_stats();

	echo '<section class="vc-panel">';
	echo '<h2 class="vc-panel-title">Bluesky Autopost (ATProto nativo)</h2>';
	echo '<div class="vc-status-strip">';
	echo '<span class="vc-badge ' . ( $bsky['handle_definido'] ? 'vc-badge-ok' : 'vc-badge-err' ) . '">Handle: ' . ( $bsky['handle_definido'] ? '@' . esc_html( $bsky['handle'] ) : 'Não definido' ) . '</span>';
	echo '<span class="vc-badge ' . ( $bsky['senha_definida'] ? 'vc-badge-ok' : 'vc-badge-err' ) . '">App Password: ' . ( $bsky['senha_definida'] ? 'Configurada em wp-config.php' : 'Ausente' ) . '</span>';
	echo '<span class="vc-badge vc-badge-muted">Publicados: ' . esc_html( $bsky['publicados'] . ' de ' . $bsky['total_posts'] ) . '</span>';
	echo '</div>';

	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	echo '<table class="widefat striped vc-table">';
	echo '<thead><tr><th>Post</th><th>Data</th><th>Status no Bluesky</th><th>Ação</th></tr></thead>';
	echo '<tbody>';

	foreach ( $posts as $p ) {
		$uri      = (string) get_post_meta( $p->ID, '_vc_bluesky_uri', true );
		$agendado = (int) wp_next_scheduled( 'vc_bluesky_publish_single_event', array( (int) $p->ID ) );

		echo '<tr>';
		echo '<td><a href="' . esc_url( get_edit_post_link( $p->ID ) ?: get_permalink( $p->ID ) ) . '"><strong>' . esc_html( get_the_title( $p ) ) . '</strong></a></td>';
		echo '<td>' . esc_html( get_the_date( 'd/m/Y H:i', $p ) ) . '</td>';

		if ( '' !== $uri ) {
			$bsky_url = vc_central_bluesky_uri_para_url( $uri );
			echo '<td><span class="vc-badge vc-badge-ok">Publicado</span></td>';
			echo '<td>';
			if ( '' !== $bsky_url ) {
				echo '<a class="button button-small" href="' . esc_url( $bsky_url ) . '" target="_blank" rel="noopener noreferrer">Abrir no Bluesky</a>';
			} else {
				echo '<code>' . esc_html( $uri ) . '</code>';
			}
			echo '</td>';
		} elseif ( $agendado > 0 ) {
			echo '<td><span class="vc-badge vc-badge-warn">Agendado (' . esc_html( vc_central_formatar_timestamp_br( $agendado ) ) . ')</span></td>';
			echo '<td><span class="vc-muted">Aguardando cron</span></td>';
		} else {
			echo '<td><span class="vc-badge vc-badge-muted">Não publicado</span></td>';
			echo '<td>';
			if ( $bsky['handle_definido'] && $bsky['senha_definida'] ) {
				echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="vc-inline-action">';
				wp_nonce_field( 'vc_central_bluesky_publish', 'vc_nonce' );
				echo '<input type="hidden" name="action" value="vc_central_bluesky_publish">';
				echo '<input type="hidden" name="post_id" value="' . esc_attr( (string) $p->ID ) . '">';
				echo '<button type="submit" class="button button-small button-primary">Publicar agora</button>';
				echo '</form>';
			} else {
				echo '<span class="vc-muted">Configure as credenciais</span>';
			}
			echo '</td>';
		}

		echo '</tr>';
	}

	echo '</tbody></table>';
	echo '</section>';

	// Fediverse Boost e cache social JPEG.
	if ( ! function_exists( 'is_plugin_active' ) ) {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';
	}
	$uploads    = wp_upload_dir();
	$cache_dir  = ( ! empty( $uploads['basedir'] ) ) ? $uploads['basedir'] . '/vc-og-cache' : '';
	$cache_imgs = ( '' !== $cache_dir && is_dir( $cache_dir ) ) ? glob( $cache_dir . '/*.jpg' ) : array();
	$qtd_cache  = is_array( $cache_imgs ) ? count( $cache_imgs ) : 0;

	echo '<section class="vc-panel">';
	echo '<h2 class="vc-panel-title">Fediverse Boost (ActivityPub e Hashtags por Categoria)</h2>';
	echo '<div class="vc-status-strip">';
	echo '<span class="vc-badge ' . ( is_plugin_active( 'activitypub/activitypub.php' ) ? 'vc-badge-ok' : 'vc-badge-warn' ) . '">ActivityPub: ' . ( is_plugin_active( 'activitypub/activitypub.php' ) ? 'Ativo' : 'Inativo' ) . '</span>';
	echo '<span class="vc-badge ' . ( is_plugin_active( 'webmention/webmention.php' ) ? 'vc-badge-ok' : 'vc-badge-warn' ) . '">Webmention: ' . ( is_plugin_active( 'webmention/webmention.php' ) ? 'Ativo' : 'Inativo' ) . '</span>';
	echo '<span class="vc-badge vc-badge-muted">Cache social JPEG (vc-og-cache): ' . esc_html( (string) $qtd_cache ) . ' arquivo(s)</span>';
	echo '</div>';

	$categorias = get_categories( array( 'hide_empty' => false ) );
	echo '<table class="widefat striped vc-table">';
	echo '<thead><tr><th>Categoria</th><th>Slug</th><th>Posts</th><th>Hashtags aplicadas (Fediverse e Bluesky)</th></tr></thead>';
	echo '<tbody>';

	foreach ( $categorias as $cat ) {
		$sample_posts = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'category__in'   => array( (int) $cat->term_id ),
				'fields'         => 'ids',
			)
		);
		$tags_str = '-';
		if ( ! empty( $sample_posts ) && function_exists( 'vc_fediverse_hashtags_do_post' ) ) {
			$tags     = vc_fediverse_hashtags_do_post( (int) $sample_posts[0] );
			$tags_str = implode( ' ', array_map( static fn( string $t ): string => '#' . $t, $tags ) );
		}

		echo '<tr>';
		echo '<td><strong>' . esc_html( $cat->name ) . '</strong></td>';
		echo '<td><code>' . esc_html( $cat->slug ) . '</code></td>';
		echo '<td>' . esc_html( (string) $cat->count ) . '</td>';
		echo '<td>' . esc_html( $tags_str ) . '</td>';
		echo '</tr>';
	}

	echo '</tbody></table>';
	echo '</section>';

	// YouTube (@viniciuscodes) -> Posts nativos.
	$yt_posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => array( 'publish', 'draft', 'pending' ),
			'posts_per_page' => 20,
			'meta_key'       => '_vc_youtube_id',
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);
	$yt_cron = (int) wp_next_scheduled( 'vc_youtube_sync_cron' );
	$yt_last = (int) get_option( 'vc_youtube_last_sync', 0 );

	echo '<section class="vc-panel">';
	echo '<h2 class="vc-panel-title">YouTube (@viniciuscodes) como posts nativos</h2>';
	echo '<div class="vc-status-strip">';
	echo '<span class="vc-badge vc-badge-ok">Canal: ' . esc_html( defined( 'VC_YT_CHANNEL_ID' ) ? VC_YT_CHANNEL_ID : '-' ) . '</span>';
	echo '<span class="vc-badge vc-badge-muted">Vídeos sincronizados: ' . esc_html( (string) count( $yt_posts ) ) . '</span>';
	echo '<span class="vc-badge vc-badge-muted">Próximo cron: ' . esc_html( vc_central_formatar_timestamp_br( $yt_cron ) ) . '</span>';
	if ( $yt_last > 0 ) {
		echo '<span class="vc-badge vc-badge-muted">Última sincronização: ' . esc_html( vc_central_formatar_timestamp_br( $yt_last ) ) . '</span>';
	}
	echo '</div>';

	echo '<div class="vc-action-row">';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="vc-inline-action">';
	wp_nonce_field( 'vc_central_youtube_sync', 'vc_nonce' );
	echo '<input type="hidden" name="action" value="vc_central_youtube_sync">';
	echo '<input type="hidden" name="yt_status" value="publish">';
	echo '<button type="submit" class="button button-primary">Sincronizar e publicar novos</button>';
	echo '</form>';

	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="vc-inline-action">';
	wp_nonce_field( 'vc_central_youtube_sync', 'vc_nonce' );
	echo '<input type="hidden" name="action" value="vc_central_youtube_sync">';
	echo '<input type="hidden" name="yt_status" value="draft">';
	echo '<button type="submit" class="button button-secondary">Sincronizar como rascunho</button>';
	echo '</form>';
	echo '</div>';

	if ( ! empty( $yt_posts ) ) {
		echo '<table class="widefat striped vc-table">';
		echo '<thead><tr><th>Vídeo (Post)</th><th>Status</th><th>Transcrição pt-BR</th><th>Ação</th></tr></thead>';
		echo '<tbody>';
		foreach ( $yt_posts as $vp ) {
			$tr    = trim( (string) get_post_meta( $vp->ID, '_vc_youtube_transcript', true ) );
			$tem_t = '' !== $tr;
			echo '<tr>';
			echo '<td><strong>' . esc_html( get_the_title( $vp ) ) . '</strong></td>';
			echo '<td><span class="vc-badge ' . ( 'publish' === $vp->post_status ? 'vc-badge-ok' : 'vc-badge-warn' ) . '">' . esc_html( $vp->post_status ) . '</span></td>';
			echo '<td><span class="vc-badge ' . ( $tem_t ? 'vc-badge-ok' : 'vc-badge-muted' ) . '">' . ( $tem_t ? 'Preenchida (' . strlen( $tr ) . ' chars)' : 'Pendente' ) . '</span></td>';
			echo '<td><a class="button button-small" href="' . esc_url( get_edit_post_link( $vp->ID ) ?: get_permalink( $vp->ID ) ) . '">Editar</a></td>';
			echo '</tr>';
		}
		echo '</tbody></table>';
	}
	echo '</section>';
}

/**
 * Aba 4: Saude, IA e Regras Ativas.
 */
function vc_central_render_aba_sistema(): void {
	$mu_plugins = vc_central_listar_mu_plugins();

	echo '<section class="vc-panel">';
	echo '<h2 class="vc-panel-title">Mu-Plugins obrigatórios (' . esc_html( (string) count( $mu_plugins ) ) . ')</h2>';
	echo '<p class="vc-panel-desc">Arquivos em <code>wp-content/mu-plugins/</code> que carregam automaticamente em todas as requisições.</p>';
	echo '<table class="widefat striped vc-table">';
	echo '<thead><tr><th>Arquivo</th><th>Nome e função</th><th>Versão</th><th>Visibilidade no painel</th><th>Atualizado em</th></tr></thead>';
	echo '<tbody>';
	foreach ( $mu_plugins as $mu ) {
		$badge = $mu['tem_tela'] ? 'vc-badge-ok' : 'vc-badge-muted';
		echo '<tr>';
		echo '<td><code>' . esc_html( $mu['arquivo'] ) . '</code><br><span class="vc-muted">' . esc_html( $mu['tamanho'] ) . '</span></td>';
		echo '<td><strong>' . esc_html( $mu['nome'] ) . '</strong><br><span class="vc-muted">' . esc_html( $mu['descricao'] ) . '</span></td>';
		echo '<td>' . esc_html( $mu['versao'] ) . '</td>';
		echo '<td><span class="vc-badge ' . esc_attr( $badge ) . '">' . esc_html( $mu['painel'] ) . '</span></td>';
		echo '<td>' . esc_html( $mu['modificado'] ) . '</td>';
		echo '</tr>';
	}
	echo '</tbody></table>';
	echo '</section>';

	// Modulos do tema em inc/.
	$inc_dir   = get_theme_file_path( 'inc' );
	$inc_files = is_dir( $inc_dir ) ? glob( $inc_dir . '/*.php' ) : array();
	if ( is_array( $inc_files ) ) {
		sort( $inc_files );
	} else {
		$inc_files = array();
	}

	echo '<section class="vc-panel">';
	echo '<h2 class="vc-panel-title">Módulos PHP do tema (' . esc_html( (string) count( $inc_files ) ) . ')</h2>';
	echo '<p class="vc-panel-desc">Arquivos carregados em <code>wp-content/themes/viniciuscodes/inc/</code>.</p>';
	echo '<table class="widefat striped vc-table">';
	echo '<thead><tr><th>Arquivo</th><th>Resumo</th><th>Tamanho</th><th>Atualizado em</th></tr></thead>';
	echo '<tbody>';
	foreach ( $inc_files as $caminho ) {
		echo '<tr>';
		echo '<td><code>inc/' . esc_html( basename( $caminho ) ) . '</code></td>';
		echo '<td>' . esc_html( vc_central_resumo_docblock( $caminho ) ?: '-' ) . '</td>';
		echo '<td>' . esc_html( size_format( (int) filesize( $caminho ) ) ) . '</td>';
		echo '<td>' . esc_html( vc_central_formatar_timestamp_br( (int) filemtime( $caminho ) ) ) . '</td>';
		echo '</tr>';
	}
	echo '</tbody></table>';
	echo '</section>';

	// Shortcodes, Cron jobs proprios e arquivos estaticos data/.
	echo '<div class="vc-two-col">';

	echo '<section class="vc-panel">';
	echo '<h2 class="vc-panel-title">Shortcodes e Cron Jobs próprios (vc_*)</h2>';
	global $shortcode_tags;
	$vc_shortcodes = array();
	if ( is_array( $shortcode_tags ) ) {
		foreach ( array_keys( $shortcode_tags ) as $tag ) {
			if ( 0 === strpos( (string) $tag, 'vc_' ) ) {
				$vc_shortcodes[] = (string) $tag;
			}
		}
	}
	sort( $vc_shortcodes );

	echo '<h3 class="vc-subheading">Shortcodes registrados</h3>';
	if ( empty( $vc_shortcodes ) ) {
		echo '<p class="vc-empty-state">Nenhum shortcode vc_* registrado.</p>';
	} else {
		echo '<ul class="vc-link-list">';
		foreach ( $vc_shortcodes as $sc ) {
			echo '<li><code>[' . esc_html( $sc ) . ']</code><span class="vc-badge vc-badge-ok">Ativo</span></li>';
		}
		echo '</ul>';
	}

	echo '<h3 class="vc-subheading">Eventos WP-Cron próprios</h3>';
	$crons     = _get_cron_array();
	$vc_events = array();
	if ( is_array( $crons ) ) {
		foreach ( $crons as $timestamp => $hooks ) {
			if ( ! is_array( $hooks ) ) {
				continue;
			}
			foreach ( $hooks as $hook => $dados ) {
				if ( 0 === strpos( (string) $hook, 'vc_' ) ) {
					$vc_events[] = array(
						'hook'      => (string) $hook,
						'timestamp' => (int) $timestamp,
					);
				}
			}
		}
	}

	if ( empty( $vc_events ) ) {
		echo '<p class="vc-empty-state">Nenhum evento vc_* agendado no WP-Cron.</p>';
	} else {
		echo '<ul class="vc-link-list">';
		foreach ( $vc_events as $ev ) {
			echo '<li><code>' . esc_html( $ev['hook'] ) . '</code><span>' . esc_html( vc_central_formatar_timestamp_br( $ev['timestamp'] ) ) . '</span></li>';
		}
		echo '</ul>';
	}
	echo '</section>';

	// Arquivos em data/.
	$data_dir   = get_theme_file_path( 'data' );
	$data_files = is_dir( $data_dir ) ? glob( $data_dir . '/*' ) : array();
	if ( is_array( $data_files ) ) {
		sort( $data_files );
	} else {
		$data_files = array();
	}

	echo '<section class="vc-panel">';
	echo '<h2 class="vc-panel-title">Dados estáticos do tema (data/)</h2>';
	echo '<p class="vc-panel-desc">Arquivos JSON/HTML armazenados em disco no tema.</p>';
	if ( empty( $data_files ) ) {
		echo '<p class="vc-empty-state">Nenhum arquivo encontrado em data/.</p>';
	} else {
		echo '<ul class="vc-link-list">';
		foreach ( $data_files as $f ) {
			if ( is_file( $f ) ) {
				echo '<li>';
				echo '<span><code>data/' . esc_html( basename( $f ) ) . '</code> (' . esc_html( size_format( (int) filesize( $f ) ) ) . ')</span>';
				echo '<span class="vc-muted">' . esc_html( vc_central_formatar_timestamp_br( (int) filemtime( $f ) ) ) . '</span>';
				echo '</li>';
			}
		}
		echo '</ul>';
	}
	echo '</section>';

	echo '</div>';
}
