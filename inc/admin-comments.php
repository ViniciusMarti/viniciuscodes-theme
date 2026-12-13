<?php
/**
 * Melhorias na tela de Comentários do ClassicPress (wp-admin/edit-comments.php).
 *
 * Adiciona:
 * 1. Abas de filtro "Sem resposta" e "Respondidos" no topo da lista.
 * 2. Coluna "Status" com etiquetas visuais no padrão nativo do ClassicPress.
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
 * Retorna um mapa (comment_ID => true) de todos os comentários que já receberam
 * pelo menos uma resposta aprovada de um administrador.
 *
 * @return array<int, bool>
 */
function vc_admin_answered_comment_ids(): array {
	static $answered = null;

	if ( null !== $answered ) {
		return $answered;
	}

	global $wpdb;

	$admin_ids = vc_admin_comment_author_ids();
	if ( empty( $admin_ids ) ) {
		$answered = array();
		return $answered;
	}

	$ids_sql = implode( ',', $admin_ids );
	// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
	$parent_ids = $wpdb->get_col(
		"SELECT DISTINCT comment_parent
		 FROM {$wpdb->comments}
		 WHERE comment_parent > 0
		   AND comment_approved = '1'
		   AND user_id IN ({$ids_sql})"
	);

	$answered = array();
	foreach ( (array) $parent_ids as $pid ) {
		$answered[ (int) $pid ] = true;
	}

	return $answered;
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
 * Adiciona as abas "Sem resposta" e "Respondidos" no topo da tela de Comentários.
 *
 * @param array<string, string> $views Abas originais do ClassicPress.
 * @return array<string, string>
 */
function vc_admin_comments_views( array $views ): array {
	$current = vc_admin_comments_current_filter();
	$counts  = vc_admin_comments_reply_counts();

	// Quando uma das nossas abas está ativa, remove o destaque "current" da aba "Todos".
	if ( '' !== $current && isset( $views['all'] ) ) {
		$views['all'] = str_replace( 'class="current"', '', $views['all'] );
		$views['all'] = str_replace( 'aria-current="page"', '', $views['all'] );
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

	// Insere logo após "Todos" para acesso imediato.
	$new_views = array();
	$inserted  = false;
	foreach ( $views as $key => $link ) {
		$new_views[ $key ] = $link;
		if ( 'all' === $key ) {
			$new_views['vc_unanswered'] = $unanswered_link;
			$new_views['vc_answered']   = $answered_link;
			$inserted                   = true;
		}
	}

	if ( ! $inserted ) {
		$new_views['vc_unanswered'] = $unanswered_link;
		$new_views['vc_answered']   = $answered_link;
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

	// Evita interferir em consultas internas auxiliares (como contagem por post).
	if ( ! empty( $query->query_vars['post_id'] ) || ! empty( $query->query_vars['parent'] ) ) {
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
 * Adiciona a coluna "Status" na tabela de comentários do painel.
 *
 * @param array<string, string> $columns Colunas existentes.
 * @return array<string, string>
 */
function vc_admin_comments_columns( array $columns ): array {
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
add_filter( 'manage_edit-comments_columns', 'vc_admin_comments_columns' );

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

	$answered_map = vc_admin_answered_comment_ids();
	if ( isset( $answered_map[ $comment_id ] ) ) {
		echo '<span class="vc-comment-badge vc-comment-badge-answered">' . esc_html__( 'Respondido', 'viniciuscodes' ) . '</span>';
		return;
	}

	echo '<span class="vc-comment-badge vc-comment-badge-unanswered">' . esc_html__( 'Sem resposta', 'viniciuscodes' ) . '</span>';
}
add_action( 'manage_comments_custom_column', 'vc_admin_comments_custom_column', 10, 2 );

/**
 * Enfileira o CSS das etiquetas apenas na tela de Comentários do admin.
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
