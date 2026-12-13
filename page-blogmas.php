<?php
/**
 * Template Name: Blogmas
 *
 * Página `/blogmas/`: calendário do advento colorido de 1º a 25 de dezembro,
 * com o título de cada texto dentro da respectiva portinha do dia.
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
$vc_percentual      = (int) round( ( $vc_dias_concluidos / $vc_meta_dias ) * 100 );

$vc_proximo_dia = 0;
for ( $d = 1; $d <= $vc_meta_dias; $d++ ) {
	if ( ! isset( $vc_posts_dia[ $d ] ) ) {
		$vc_proximo_dia = $d;
		break;
	}
}

$vc_icones_advento = array( 'tree-pine', 'snowflake', 'candy-cane', 'bell', 'sparkles', 'gift' );
$vc_cores_advento  = array( 'pine', 'berry', 'gold', 'holly' );
?>

<article class="blogmas-page" data-page="blogmas">
	<header class="blogmas-hero">
		<div class="blogmas-hero__ornaments" aria-hidden="true">
			<span><?php echo vc_icone( 'snowflake', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span><?php echo vc_icone( 'tree-pine', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span><?php echo vc_icone( 'sparkles', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span><?php echo vc_icone( 'bell', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span><?php echo vc_icone( 'candy-cane', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span><?php echo vc_icone( 'gift', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
		</div>
		<p class="blogmas-hero__kind">calendário do advento</p>
		<h1 class="blogmas-hero__title">blogmas <?php echo esc_html( (string) $vc_ano_blogmas ); ?></h1>
		<p class="blogmas-hero__desc">25 dias de textos até o Natal. clique em qualquer portinha aberta para ler o texto do dia.</p>

		<div class="blogmas-progress" aria-label="Progresso da meta de 25 dias">
			<div class="blogmas-progress__row">
				<span class="blogmas-progress__label">
					<span class="blogmas-inline-icon" aria-hidden="true"><?php echo vc_icone( 'gift', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<strong><?php echo (int) $vc_dias_concluidos; ?></strong> de <?php echo (int) $vc_meta_dias; ?> portinhas abertas
				</span>
				<span class="blogmas-progress__pct"><?php echo (int) $vc_percentual; ?>%</span>
			</div>
			<progress class="blogmas-progress__bar" value="<?php echo (int) $vc_dias_concluidos; ?>" max="<?php echo (int) $vc_meta_dias; ?>" aria-label="<?php echo esc_attr( $vc_dias_concluidos . ' de ' . $vc_meta_dias . ' dias concluídos' ); ?>"></progress>
		</div>
	</header>

	<section class="blogmas-calendar" aria-label="Calendário do Advento de 1 a 25 de dezembro">
		<div class="blogmas-grid">
			<?php
			for ( $vc_d = 1; $vc_d <= $vc_meta_dias; $vc_d++ ) :
				$vc_aberto  = isset( $vc_posts_dia[ $vc_d ] );
				$vc_proximo = ( ! $vc_aberto && $vc_d === $vc_proximo_dia );
				$vc_natal   = ( $vc_meta_dias === $vc_d );
				$vc_vespera = ( 24 === $vc_d );
				$vc_num_fmt = str_pad( (string) $vc_d, 2, '0', STR_PAD_LEFT );
				$vc_cor     = $vc_cores_advento[ ( $vc_d - 1 ) % count( $vc_cores_advento ) ];

				$vc_classes = array( 'blogmas-day', 'blogmas-day--' . $vc_cor );
				if ( $vc_aberto ) {
					$vc_classes[] = 'blogmas-day--open';
				} elseif ( $vc_proximo ) {
					$vc_classes[] = 'blogmas-day--next';
				} else {
					$vc_classes[] = 'blogmas-day--locked';
				}
				if ( $vc_natal ) {
					$vc_classes[] = 'blogmas-day--christmas';
				}

				$vc_icone_dia = $vc_icones_advento[ ( $vc_d - 1 ) % count( $vc_icones_advento ) ];
				if ( $vc_natal ) {
					$vc_icone_dia = 'gift';
				} elseif ( $vc_vespera ) {
					$vc_icone_dia = 'sparkles';
				}

				$vc_badge_svg = '<span class="blogmas-day__icon" aria-hidden="true">' . vc_icone( $vc_icone_dia, $vc_natal ? 22 : 18 ) . '</span>';

				if ( $vc_aberto ) :
					$vc_principal = $vc_posts_dia[ $vc_d ];
					?>
					<a class="<?php echo esc_attr( implode( ' ', $vc_classes ) ); ?>" href="<?php echo esc_url( $vc_principal['url'] ); ?>" aria-label="<?php echo esc_attr( 'Dia ' . $vc_num_fmt . ': ' . $vc_principal['titulo'] ); ?>">
						<span class="blogmas-day__head">
							<span class="blogmas-day__num"><?php echo esc_html( $vc_num_fmt ); ?></span>
							<?php echo $vc_badge_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</span>
						<span class="blogmas-day__title"><?php echo esc_html( $vc_principal['titulo'] ); ?></span>
					</a>
				<?php else : ?>
					<div class="<?php echo esc_attr( implode( ' ', $vc_classes ) ); ?>" aria-label="<?php echo esc_attr( 'Dia ' . $vc_num_fmt . ' ainda fechado' ); ?>">
						<span class="blogmas-day__head">
							<span class="blogmas-day__num"><?php echo esc_html( $vc_num_fmt ); ?></span>
							<?php echo $vc_badge_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</span>
						<span class="blogmas-day__status">
							<?php echo $vc_natal ? 'Natal' : ( $vc_proximo ? 'próximo dia' : 'em breve' ); ?>
						</span>
					</div>
				<?php endif; ?>
			<?php endfor; ?>
		</div>
	</section>
</article>

<?php
get_footer();
