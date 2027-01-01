<?php
/**
 * Melhorias na tela de Comentários do WordPress (wp-admin/edit-comments.php).
 *
 * Adiciona:
 * 1. Abas de filtro "Sem resposta" e "Respondidos" no topo da lista.
 * 2. Coluna "Status" com etiquetas visuais no padrão nativo do WordPress.
 * 3. Prévia das respostas do autor logo abaixo do comentário do visitante.
 *
 * @package ViniciusCodes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Retorna os IDs de usuários administradores (mais o usuário atual, se autenticado)
 * para distinguir comentários de visitantes das respostas do autor do blog.
 *
 * @return int[]
 */
function vc_admin_comment_author_ids(): array {
	static $ids = null;

	if ( null !== $ids ) {
		return $ids;
	}

	$admins = get_users(
		array(
			'role'   => 'administrator',
			'fields' => 'ID',
		)
	);

	$ids = array_map( 'intval', is_array( $admins ) ? $admins : array() );

	$current_id = get_current_user_id();
	if ( $current_id > 0 && ! in_array( $current_id, $ids, true ) ) {
		$ids[] = $current_id;
	}

	$ids = array_values( array_unique( array_filter( $ids ) ) );

	return $ids;
}

/**
 * Retorna o filtro de resposta ativo na URL (`unanswered`, `answered` ou vazio).
 */
function vc_admin_comments_current_filter(): string {
	if ( ! isset( $_GET['vc_reply_status'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return '';
	}

	$status = sanitize_key( wp_unslash( $_GET['vc_reply_status'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	return in_array( $status, array( 'unanswered', 'answered' ), true ) ? $status : '';
}

/**
 * Retorna um mapa (comment_parent => lista de respostas aprovadas do admin),
 * em uma única consulta por requisição.
 *
 * @return array<int, array<int, object>>
 */
function vc_admin_replies_by_parent(): array {
	static $map = null;

	if ( null !== $map ) {
		return $map;
	}

	global $wpdb;

	$admin_ids = vc_admin_comment_author_ids();
	if ( empty( $admin_ids ) ) {
		$map = array();
		return $map;
	}

	$ids_sql = implode( ',', $admin_ids );
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$rows = $wpdb->get_results(
		"SELECT comment_ID, comment_parent, comment_author, comment_date, comment_content
		 FROM {$wpdb->comments}
		 WHERE comment_parent > 0
		   AND comment_approved = '1'
		   AND user_id IN ({$ids_sql})
		 ORDER BY comment_date ASC, comment_ID ASC"
	);

	$map = array();
	foreach ( (array) $rows as $row ) {
		$pid = (int) $row->comment_parent;
		if ( ! isset( $map[ $pid ] ) ) {
			$map[ $pid ] = array();
		}
		$map[ $pid ][] = $row;
	}

	return $map;
}

/**
 * Conta comentários de visitantes (aprovados ou pendentes) por status de resposta.
 *
 * @return array{unanswered: int, answered: int}
 */
function vc_admin_comments_reply_counts(): array {
	static $counts = null;

	if ( null !== $counts ) {
		return $counts;
	}

	global $wpdb;

	$admin_ids = vc_admin_comment_author_ids();
	if ( empty( $admin_ids ) ) {
		$counts = array(
			'unanswered' => 0,
			'answered'   => 0,
		);
		return $counts;
	}

	$ids_sql = implode( ',', $admin_ids );

	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$unanswered = (int) $wpdb->get_var(
		"SELECT COUNT(1)
		 FROM {$wpdb->comments} AS c
		 WHERE c.comment_approved IN ('0', '1')
		   AND c.comment_type IN ('', 'comment')
		   AND c.user_id NOT IN ({$ids_sql})
		   AND NOT EXISTS (
		       SELECT 1
		       FROM {$wpdb->comments} AS r
		       WHERE r.comment_parent = c.comment_ID
		         AND r.comment_approved = '1'
		         AND r.user_id IN ({$ids_sql})
		   )"
	);

	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$answered = (int) $wpdb->get_var(
		"SELECT COUNT(1)
		 FROM {$wpdb->comments} AS c
		 WHERE c.comment_approved IN ('0', '1')
		   AND c.comment_type IN ('', 'comment')
		   AND c.user_id NOT IN ({$ids_sql})
		   AND EXISTS (
		       SELECT 1
		       FROM {$wpdb->comments} AS r
		       WHERE r.comment_parent = c.comment_ID
		         AND r.comment_approved = '1'
		         AND r.user_id IN ({$ids_sql})
		   )"
	);

	$counts = array(
		'unanswered' => $unanswered,
		'answered'   => $answered,
	);

	return $counts;
}

/**
 * Simplifica as abas no topo da tela de Comentários e adiciona "Sem resposta" e "Respondidos".
 *
 * @param array<string, string> $views Abas originais do WordPress.
 * @return array<string, string>
 */
function vc_admin_comments_views( array $views ): array {
	$current = vc_admin_comments_current_filter();
	$counts  = vc_admin_comments_reply_counts();

	// Remove abas redundantes para manter a barra limpa.
	unset( $views['mine'], $views['approved'] );

	// Quando uma das nossas abas está ativa, remove o destaque "current" de "Todos"
	// e mantém o contador real de todos os comentários.
	if ( isset( $views['all'] ) ) {
		if ( '' !== $current ) {
			$views['all'] = preg_replace( '/\s*class=(["\'])current\1/i', '', $views['all'] ) ?? $views['all'];
			$views['all'] = str_replace( ' aria-current="page"', '', $views['all'] );
			$views['all'] = str_replace( 'aria-current="page"', '', $views['all'] );
		}
		$wp_counts    = wp_count_comments();
		$real_all     = (int) ( $wp_counts->all ?? 0 );
		$views['all'] = preg_replace(
			'/(<span class="all-count">)[^<]*(<\/span>)/',
			'${1}' . number_format_i18n( $real_all ) . '${2}',
			$views['all']
		) ?? $views['all'];
	}

	$base_url = admin_url( 'edit-comments.php' );

	$unanswered_url  = add_query_arg( 'vc_reply_status', 'unanswered', $base_url );
	$unanswered_attr = ( 'unanswered' === $current ) ? ' class="current" aria-current="page"' : '';
	$unanswered_link = sprintf(
		'<a href="%s"%s>%s <span class="count">(<span class="vc-unanswered-count">%s</span>)</span></a>',
		esc_url( $unanswered_url ),
		$unanswered_attr,
		esc_html__( 'Sem resposta', 'viniciuscodes' ),
		number_format_i18n( $counts['unanswered'] )
	);

	$answered_url  = add_query_arg( 'vc_reply_status', 'answered', $base_url );
	$answered_attr = ( 'answered' === $current ) ? ' class="current" aria-current="page"' : '';
	$answered_link = sprintf(
		'<a href="%s"%s>%s <span class="count">(<span class="vc-answered-count">%s</span>)</span></a>',
		esc_url( $answered_url ),
		$answered_attr,
		esc_html__( 'Respondidos', 'viniciuscodes' ),
		number_format_i18n( $counts['answered'] )
	);

	// Ordem enxuta: Sem resposta | Respondidos | Pendente | Todos | Spam | Lixo (se houver)
	$new_views = array(
		'vc_unanswered' => $unanswered_link,
		'vc_answered'   => $answered_link,
	);

	if ( isset( $views['moderated'] ) ) {
		$new_views['moderated'] = $views['moderated'];
	}
	if ( isset( $views['all'] ) ) {
		$new_views['all'] = $views['all'];
	}
	if ( isset( $views['spam'] ) ) {
		$new_views['spam'] = $views['spam'];
	}
	if ( isset( $views['trash'] ) ) {
		$comment_status = isset( $_GET['comment_status'] ) ? sanitize_key( wp_unslash( $_GET['comment_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$trash_count    = isset( $wp_counts ) ? (int) ( $wp_counts->trash ?? 0 ) : 0;
		if ( $trash_count > 0 || 'trash' === $comment_status ) {
			$new_views['trash'] = $views['trash'];
		}
	}

	return $new_views;
}
add_filter( 'views_edit-comments', 'vc_admin_comments_views' );

/**
 * Aplica o filtro SQL na consulta principal da lista de comentários quando
 * "Sem resposta" ou "Respondidos" estiver selecionado.
 *
 * @param array<string, string> $clauses Cláusulas SQL da consulta.
 * @param WP_Comment_Query      $query   Objeto da consulta.
 * @return array<string, string>
 */
function vc_admin_comments_filter_clauses( array $clauses, WP_Comment_Query $query ): array {
	if ( ! is_admin() ) {
		return $clauses;
	}

	global $pagenow, $wpdb;
	if ( 'edit-comments.php' !== $pagenow ) {
		return $clauses;
	}

	$filter = vc_admin_comments_current_filter();
	if ( '' === $filter ) {
		return $clauses;
	}

	// Evita interferir nas contagens das outras abas (Meu, Pendente, Aprovados, Spam, Lixo)
	// e em consultas internas auxiliares (como contagem por post).
	$status = $query->query_vars['status'] ?? 'all';
	if ( '' !== $status && 'all' !== $status ) {
		return $clauses;
	}
	if ( ! empty( $query->query_vars['user_id'] ) || ! empty( $query->query_vars['post_id'] ) || ! empty( $query->query_vars['parent'] ) ) {
		return $clauses;
	}

	$admin_ids = vc_admin_comment_author_ids();
	if ( empty( $admin_ids ) ) {
		return $clauses;
	}

	$ids_sql    = implode( ',', $admin_ids );
	$exists_op  = ( 'answered' === $filter ) ? 'EXISTS' : 'NOT EXISTS';
	$extra_cond = "
		AND {$wpdb->comments}.comment_approved IN ('0', '1')
		AND {$wpdb->comments}.comment_type IN ('', 'comment')
		AND {$wpdb->comments}.user_id NOT IN ({$ids_sql})
		AND {$exists_op} (
			SELECT 1
			FROM {$wpdb->comments} AS vc_r
			WHERE vc_r.comment_parent = {$wpdb->comments}.comment_ID
			  AND vc_r.comment_approved = '1'
			  AND vc_r.user_id IN ({$ids_sql})
		)";

	$clauses['where'] .= $extra_cond;

	return $clauses;
}
add_filter( 'comments_clauses', 'vc_admin_comments_filter_clauses', 10, 2 );

/**
 * Exibe as respostas do autor logo abaixo do texto do comentário do visitante
 * na tela de Comentários do painel.
 *
 * @param string          $comment_text HTML do comentário.
 * @param WP_Comment|null $comment      Objeto do comentário.
 * @return string
 */
function vc_admin_comments_append_inline_replies( string $comment_text, $comment = null ): string {
	if ( ! is_admin() || wp_doing_ajax() || ! ( $comment instanceof WP_Comment ) ) {
		return $comment_text;
	}

	global $pagenow;
	if ( 'edit-comments.php' !== $pagenow ) {
		return $comment_text;
	}

	$comment_id = (int) $comment->comment_ID;
	$admin_ids  = vc_admin_comment_author_ids();
	if ( in_array( (int) $comment->user_id, $admin_ids, true ) ) {
		return $comment_text;
	}

	$replies_map = vc_admin_replies_by_parent();
	if ( empty( $replies_map[ $comment_id ] ) ) {
		return $comment_text;
	}

	$html = '<div class="vc-admin-inline-replies">';
	foreach ( $replies_map[ $comment_id ] as $reply ) {
		$reply_id   = (int) $reply->comment_ID;
		$edit_url   = admin_url( 'comment.php?action=editcomment&c=' . $reply_id );
		$reply_date = mysql2date( 'd/m/Y \à\s H:i', $reply->comment_date );
		$reply_body = wpautop( esc_html( trim( (string) $reply->comment_content ) ) );

		$html .= '<div class="vc-admin-inline-reply">';
		$html .= '<div class="vc-admin-inline-reply-meta">';
		$html .= '<strong>' . esc_html__( 'Sua resposta', 'viniciuscodes' ) . '</strong>';
		$html .= ' <span class="vc-admin-inline-reply-date">' . esc_html( $reply_date ) . '</span>';
		$html .= ' <a class="vc-admin-inline-reply-edit" href="' . esc_url( $edit_url ) . '">' . esc_html__( 'Editar', 'viniciuscodes' ) . '</a>';
		$html .= '</div>';
		$html .= '<div class="vc-admin-inline-reply-body">' . $reply_body . '</div>';
		$html .= '</div>';
	}
	$html .= '</div>';

	return $comment_text . $html;
}
add_filter( 'comment_text', 'vc_admin_comments_append_inline_replies', 20, 2 );

/**
 * Ajusta as colunas da tabela de comentários:
 * - Remove a coluna redundante "Comment-Type".
 * - Exibe a coluna "Status" apenas quando faz sentido (oculta nas abas já filtradas
 *   por "Sem resposta" ou "Respondidos", onde todas as linhas têm o mesmo status).
 *
 * @param array<string, string> $columns Colunas existentes.
 * @return array<string, string>
 */
function vc_admin_comments_columns( array $columns ): array {
	// Remove coluna redundante Comment-Type (adicionada por plugins ou pelo núcleo).
	foreach ( $columns as $key => $label ) {
		$norm_key   = strtolower( (string) $key );
		$norm_label = strtolower( wp_strip_all_tags( (string) $label ) );
		if ( in_array( $norm_key, array( 'comment_type', 'comment-type', 'type' ), true ) || 'comment-type' === $norm_label ) {
			unset( $columns[ $key ] );
		}
	}

	// Nas abas "Sem resposta" e "Respondidos", a coluna Status seria repetitiva.
	if ( '' !== vc_admin_comments_current_filter() ) {
		return $columns;
	}

	$new_columns = array();
	$inserted    = false;

	foreach ( $columns as $key => $label ) {
		if ( 'date' === $key ) {
			$new_columns['vc_reply_status'] = __( 'Status', 'viniciuscodes' );
			$inserted                       = true;
		}
		$new_columns[ $key ] = $label;
	}

	if ( ! $inserted ) {
		$new_columns['vc_reply_status'] = __( 'Status', 'viniciuscodes' );
	}

	return $new_columns;
}
add_filter( 'manage_edit-comments_columns', 'vc_admin_comments_columns', 999 );

/**
 * Renderiza a etiqueta visual de status para cada linha da lista de comentários.
 *
 * @param string $column     Identificador da coluna.
 * @param int    $comment_id ID do comentário.
 */
function vc_admin_comments_custom_column( string $column, int $comment_id ): void {
	if ( 'vc_reply_status' !== $column ) {
		return;
	}

	$comment = get_comment( $comment_id );
	if ( ! $comment ) {
		return;
	}

	$type = (string) $comment->comment_type;
	if ( '' !== $type && 'comment' !== $type ) {
		echo '<span class="vc-comment-badge vc-comment-badge-neutral">' . esc_html( ucfirst( $type ) ) . '</span>';
		return;
	}

	$admin_ids = vc_admin_comment_author_ids();
	if ( in_array( (int) $comment->user_id, $admin_ids, true ) ) {
		echo '<span class="vc-comment-badge vc-comment-badge-self">' . esc_html__( 'Sua resposta', 'viniciuscodes' ) . '</span>';
		return;
	}

	$replies_map = vc_admin_replies_by_parent();
	if ( ! empty( $replies_map[ $comment_id ] ) ) {
		echo '<span class="vc-comment-badge vc-comment-badge-answered">' . esc_html__( 'Respondido', 'viniciuscodes' ) . '</span>';
		return;
	}

	echo '<span class="vc-comment-badge vc-comment-badge-unanswered">' . esc_html__( 'Sem resposta', 'viniciuscodes' ) . '</span>';
}
add_action( 'manage_comments_custom_column', 'vc_admin_comments_custom_column', 10, 2 );

/**
 * Enfileira o CSS das etiquetas e respostas apenas na tela de Comentários do admin.
 *
 * @param string $hook_suffix Tela atual do wp-admin.
 */
function vc_admin_comments_enqueue_assets( string $hook_suffix ): void {
	if ( 'edit-comments.php' !== $hook_suffix ) {
		return;
	}

	wp_enqueue_style(
		'vc-admin-comments',
		get_theme_file_uri( 'assets/admin-comments.css' ),
		array(),
		vc_asset_ver( 'assets/admin-comments.css' )
	);
}
add_action( 'admin_enqueue_scripts', 'vc_admin_comments_enqueue_assets' );
