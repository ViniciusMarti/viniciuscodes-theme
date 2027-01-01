<?php
/**
 * A página inicial: fluxo paginado de publicações do blog com imagens.
 *
 * @package ViniciusCodes
 */

get_header();

$vc_pagina = max( 1, (int) get_query_var( 'paged' ) );
?>
<h1 class="sr-only">Vinicius Codes (@viniciuscodes): blog pessoal sobre tecnologia, dados e vida em Curitiba</h1>
<?php if ( 1 === $vc_pagina ) : ?>
<section class="home-intro" aria-label="apresentação do autor">
	<img class="home-intro__avatar" src="<?php echo esc_url( home_url( '/wp-content/uploads/2026/10/vinicius-profile-1-150x150.avif' ) ); ?>" alt="" width="56" height="56" loading="eager" decoding="async" />
	<div class="home-intro__body">
		<p class="home-intro__text">
			oi, eu sou o <strong>Vinicius Oliveira</strong>. sou product owner de dados na região de Curitiba, autista e TDAH, leitor assíduo e entusiasta da web independente. por aqui compartilho notas sobre tecnologia, livros, viagens e o dia a dia.
		</p>
		<p class="home-intro__links">
			<a href="<?php echo esc_url( home_url( '/sobre/' ) ); ?>">sobre mim</a>
			<span aria-hidden="true">&middot;</span>
			<a href="<?php echo esc_url( home_url( '/leituras/' ) ); ?>">leituras</a>
			<span aria-hidden="true">&middot;</span>
			<a href="<?php echo esc_url( home_url( '/assinar/' ) ); ?>">assinar rss</a>
		</p>
	</div>
</section>
<?php endif; ?>
<?php
if ( have_posts() ) :
	?>
	<div class="substack-feed substack-feed--imagens h-feed">
		<?php
		$indice = 0;
		while ( have_posts() ) :
			the_post();

			$vc_id    = (int) get_the_ID();
			$vc_temas = vc_temas_do_post( $vc_id );
			$vc_data  = mb_strtoupper( get_the_date( 'M j, Y', $vc_id ), 'UTF-8' );
			$vc_pri   = ( 0 === $indice && 1 === $vc_pagina );
			$vc_html  = vc_imagem_do_texto( $vc_id, $vc_pri ? 'large' : 'medium', 0 === $indice ? 'eager' : 'lazy' );
			$vc_img   = '' !== $vc_html;
			$vc_dest  = ( $vc_pri && $vc_img );
			?>
			<article id="post-<?php echo (int) $vc_id; ?>" class="h-entry substack-feed__item<?php echo $vc_img ? ' substack-feed__item--com-imagem' : ''; ?><?php echo $vc_dest ? ' substack-feed__item--destaque' : ''; ?>">
				<div class="substack-feed__texto">
					<div class="substack-feed__meta">
						<time class="dt-published" datetime="<?php echo esc_attr( get_the_date( DATE_W3C, $vc_id ) ); ?>"><?php echo esc_html( $vc_data ); ?></time>
						<?php if ( ! empty( $vc_temas ) ) : ?>
							<span>&bull;</span>
							<a href="<?php echo esc_url( home_url( '/tema/' . $vc_temas[0]['slug'] . '/' ) ); ?>" class="substack-feed__tag p-category"><?php echo esc_html( mb_strtolower( $vc_temas[0]['nome'], 'UTF-8' ) ); ?></a>
						<?php endif; ?>
					</div>

					<h2 class="substack-feed__title"><a class="u-url p-name" href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
					<?php if ( $vc_pri ) :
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
	<?php
	global $wp_query;
	vc_paginacao( (int) $wp_query->max_num_pages, $vc_pagina );
else :
	echo '<p class="empty">nada por aqui ainda.</p>';
endif;

get_footer();
