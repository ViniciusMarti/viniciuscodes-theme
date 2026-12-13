<?php
/**
 * Template Name: Blogmas
 *
 * Página `/blogmas/`: índice editorial simples dos 25 textos de dezembro.
 *
 * @package ViniciusCodes
 */

get_header();

$vc_ano_blogmas = 2026;
$vc_meta_dias   = 25;

$vc_query = new WP_Query(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => -1,
		'orderby'             => 'date',
		'order'               => 'ASC',
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'date_query'          => array(
			array(
				'after'     => array(
					'year'  => $vc_ano_blogmas,
					'month' => 12,
					'day'   => 1,
				),
				'before'    => array(
					'year'  => $vc_ano_blogmas,
					'month' => 12,
					'day'   => 25,
				),
				'inclusive' => true,
			),
		),
	)
);

$vc_posts_dia = array();

if ( $vc_query->have_posts() ) {
	while ( $vc_query->have_posts() ) {
		$vc_query->the_post();

		$vc_id  = (int) get_the_ID();
		$vc_dia = (int) get_the_date( 'j', $vc_id );

		if ( $vc_dia >= 1 && $vc_dia <= $vc_meta_dias && ! isset( $vc_posts_dia[ $vc_dia ] ) ) {
			$vc_posts_dia[ $vc_dia ] = array(
				'id'     => $vc_id,
				'titulo' => get_the_title( $vc_id ),
				'url'    => get_permalink( $vc_id ),
			);
		}
	}
	wp_reset_postdata();
}

$vc_dias_concluidos = count( $vc_posts_dia );
?>

<article class="blogmas-page" data-page="blogmas">
	<header class="article__header">
		<h1 class="article__title">blogmas <?php echo esc_html( (string) $vc_ano_blogmas ); ?></h1>
		<p class="blogmas-intro">
			o blogmas (mistura de blog com christmas, inspirado no vlogmas do youtube) é uma tradição em que a gente publica um texto por dia de 1º a 25 de dezembro, como um calendário do advento em forma de escrita. por aqui eu misturo histórias de fim de ano, cotidiano e assuntos soltos do blog para manter o ritmo leve até o Natal (<?php echo (int) $vc_dias_concluidos; ?> de <?php echo (int) $vc_meta_dias; ?> publicados).
		</p>
	</header>

	<section class="blogmas-calendar" aria-label="Textos do Blogmas de 1 a 25 de dezembro">
		<ol class="blogmas-list">
			<?php
			for ( $vc_d = 1; $vc_d <= $vc_meta_dias; $vc_d++ ) :
				$vc_aberto  = isset( $vc_posts_dia[ $vc_d ] );
				$vc_natal   = ( $vc_meta_dias === $vc_d );
				$vc_num_fmt = str_pad( (string) $vc_d, 2, '0', STR_PAD_LEFT );
				$vc_item_cl = 'blogmas-list__item' . ( $vc_aberto ? ' is-open' : ' is-pending' ) . ( $vc_natal ? ' is-christmas' : '' );
				?>
				<li class="<?php echo esc_attr( $vc_item_cl ); ?>">
					<span class="blogmas-list__date"><?php echo esc_html( $vc_num_fmt . ' dez' ); ?></span>
					<?php if ( $vc_aberto ) : ?>
						<a class="blogmas-list__link" href="<?php echo esc_url( $vc_posts_dia[ $vc_d ]['url'] ); ?>">
							<?php echo esc_html( $vc_posts_dia[ $vc_d ]['titulo'] ); ?>
						</a>
					<?php else : ?>
						<span class="blogmas-list__pending">
							<?php echo $vc_natal ? 'Natal (em breve)' : 'em breve'; ?>
						</span>
					<?php endif; ?>
				</li>
			<?php endfor; ?>
		</ol>
	</section>
</article>

<?php
get_footer();
