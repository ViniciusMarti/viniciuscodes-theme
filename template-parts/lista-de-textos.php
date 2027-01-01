<?php
/**
 * Lista editorial de publicações com imagens (mesmo padrão visual da Home).
 *
 * @package ViniciusCodes
 */

$vc_opcoes = wp_parse_args(
	$args ?? array(),
	array(
		'mostrar_meta'   => true,
		'mostrar_temas'  => true,
		'mostrar_resumo' => false,
		'vazio'          => 'nada por aqui ainda.',
	)
);

if ( ! have_posts() ) {
	printf( '<p class="empty">%s</p>', esc_html( $vc_opcoes['vazio'] ) );
	return;
}

$vc_pagina = max( 1, (int) get_query_var( 'paged' ) );
?>
<div class="substack-feed substack-feed--imagens h-feed">
	<?php
	$indice = 0;
	while ( have_posts() ) :
		the_post();

		$vc_id       = (int) get_the_ID();
		$vc_temas    = vc_temas_do_post( $vc_id );
		$vc_data_fmt = mb_strtoupper( get_the_date( 'M j, Y', $vc_id ), 'UTF-8' );
		$vc_pri      = ( 0 === $indice && 1 === $vc_pagina );
		$vc_html     = vc_imagem_do_texto( $vc_id, $vc_pri ? 'large' : 'medium', 0 === $indice ? 'eager' : 'lazy' );
		$vc_img      = '' !== $vc_html;
		$vc_dest     = ( $vc_pri && $vc_img );
		?>
		<article id="post-<?php echo (int) $vc_id; ?>" class="h-entry substack-feed__item<?php echo $vc_img ? ' substack-feed__item--com-imagem' : ''; ?><?php echo $vc_dest ? ' substack-feed__item--destaque' : ''; ?>">
			<div class="substack-feed__texto">
				<?php if ( ! empty( $vc_opcoes['mostrar_meta'] ) ) : ?>
					<div class="substack-feed__meta">
						<time class="dt-published" datetime="<?php echo esc_attr( get_the_date( DATE_W3C, $vc_id ) ); ?>"><?php echo esc_html( $vc_data_fmt ); ?></time>
						<?php if ( ! empty( $vc_temas ) && $vc_opcoes['mostrar_temas'] ) : ?>
							<span>&bull;</span>
							<a href="<?php echo esc_url( home_url( '/tema/' . $vc_temas[0]['slug'] . '/' ) ); ?>" class="substack-feed__tag p-category">
								<?php echo esc_html( mb_strtolower( $vc_temas[0]['nome'], 'UTF-8' ) ); ?>
							</a>
						<?php endif; ?>
					</div>
				<?php endif; ?>

				<h2 class="substack-feed__title">
					<a class="u-url p-name" href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
				</h2>
				<?php if ( ! empty( $vc_opcoes['mostrar_resumo'] ) ) :
					$vc_resumo = wp_trim_words( wp_strip_all_tags( get_the_excerpt() ), 22, '…' );
					if ( '' !== $vc_resumo ) : ?>
						<p class="substack-feed__excerpt"><?php echo esc_html( $vc_resumo ); ?></p>
					<?php endif; ?>
				<?php endif; ?>
			</div>

			<?php if ( $vc_img ) : ?>
				<a class="substack-feed__imagem" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
					<?php echo $vc_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
			<?php endif; ?>
		</article>
		<?php
		++$indice;
	endwhile;
	?>
</div>
