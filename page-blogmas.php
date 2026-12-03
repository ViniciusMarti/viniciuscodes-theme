<?php
/**
 * Template Name: Blogmas
 *
 * Página `/blogmas/`: reúne automaticamente todos os posts publicados entre
 * 1º e 25 de dezembro, com progresso da meta de 25 dias (mais de 1 post no
 * mesmo dia conta como 1 dia) e calendário do advento mobile-first.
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
		'order'               => 'DESC',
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

$vc_posts_lista = array();
$vc_posts_dia   = array();

if ( $vc_query->have_posts() ) {
	while ( $vc_query->have_posts() ) {
		$vc_query->the_post();

		$vc_id    = (int) get_the_ID();
		$vc_dia   = (int) get_the_date( 'j', $vc_id );
		$vc_tempo = max( 1, (int) round( str_word_count( wp_strip_all_tags( get_the_content() ) ) / 200 ) );
		$vc_data  = mb_strtoupper( get_the_date( 'M j, Y', $vc_id ), 'UTF-8' );
		$vc_item  = array(
			'id'        => $vc_id,
			'dia'       => $vc_dia,
			'titulo'    => get_the_title( $vc_id ),
			'url'       => get_permalink( $vc_id ),
			'data'      => $vc_data,
			'datetime'  => get_the_date( DATE_W3C, $vc_id ),
			'timestamp' => (int) get_post_timestamp( $vc_id ),
			'tempo'     => $vc_tempo,
		);

		$vc_posts_lista[] = $vc_item;

		if ( $vc_dia >= 1 && $vc_dia <= $vc_meta_dias ) {
			if ( ! isset( $vc_posts_dia[ $vc_dia ] ) ) {
				$vc_posts_dia[ $vc_dia ] = array();
			}
			$vc_posts_dia[ $vc_dia ][] = $vc_item;
		}
	}
	wp_reset_postdata();
}

$vc_dias_concluidos = count( $vc_posts_dia );
$vc_total_textos    = count( $vc_posts_lista );
$vc_percentual      = (int) round( ( $vc_dias_concluidos / $vc_meta_dias ) * 100 );

$vc_proximo_dia = 0;
for ( $d = 1; $d <= $vc_meta_dias; $d++ ) {
	if ( ! isset( $vc_posts_dia[ $d ] ) ) {
		$vc_proximo_dia = $d;
		break;
	}
}

$vc_ancoras_impressas = array();
$vc_icones_advento    = array( 'tree-pine', 'snowflake', 'candy-cane', 'bell', 'sparkles', 'gift' );
?>

<article class="blogmas-page" data-page="blogmas">
	<header class="term-header">
		<p class="term-header__kind">especial de dezembro</p>
		<h1 class="term-header__name">
			<span class="term-header__icon" aria-hidden="true"><?php echo vc_icone( 'tree-pine', 30 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
			<span>blogmas <?php echo esc_html( (string) $vc_ano_blogmas ); ?></span>
		</h1>
		<div class="term-header__desc">
			<p>meta pessoal de publicar 25 dias de textos até o Natal. todos os posts publicados em dezembro entram automaticamente aqui e abrem o calendário abaixo.</p>
		</div>
	</header>

	<section class="blogmas-progress" aria-label="Progresso da meta de 25 dias">
		<div class="blogmas-progress__row">
			<span class="blogmas-progress__label">
				<span class="blogmas-inline-icon" aria-hidden="true"><?php echo vc_icone( 'gift', 15 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<strong><?php echo (int) $vc_dias_concluidos; ?></strong> de <?php echo (int) $vc_meta_dias; ?> dias
				<?php if ( $vc_total_textos > $vc_dias_concluidos ) : ?>
					<span class="blogmas-progress__extra">(<?php echo (int) $vc_total_textos; ?> textos)</span>
				<?php endif; ?>
			</span>
			<span><?php echo (int) $vc_percentual; ?>%</span>
		</div>
		<progress class="blogmas-progress__bar" value="<?php echo (int) $vc_dias_concluidos; ?>" max="<?php echo (int) $vc_meta_dias; ?>" aria-label="<?php echo esc_attr( $vc_dias_concluidos . ' de ' . $vc_meta_dias . ' dias concluídos' ); ?>"></progress>
	</section>

	<section class="blogmas-calendar" aria-label="Calendário de 1 a 25 de dezembro">
		<div class="blogmas-grid">
			<?php
			for ( $vc_d = 1; $vc_d <= $vc_meta_dias; $vc_d++ ) :
				$vc_aberto  = isset( $vc_posts_dia[ $vc_d ] );
				$vc_proximo = ( ! $vc_aberto && $vc_d === $vc_proximo_dia );
				$vc_natal   = ( $vc_meta_dias === $vc_d );
				$vc_vespera = ( 24 === $vc_d );
				$vc_num_fmt = str_pad( (string) $vc_d, 2, '0', STR_PAD_LEFT );

				$vc_classes = array( 'blogmas-day' );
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

				$vc_icone_dia = '';
				if ( $vc_natal ) {
					$vc_icone_dia = 'gift';
				} elseif ( $vc_vespera ) {
					$vc_icone_dia = 'sparkles';
				} elseif ( $vc_aberto ) {
					$vc_icone_dia = $vc_icones_advento[ ( $vc_d - 1 ) % count( $vc_icones_advento ) ];
				}

				$vc_badge_svg = '' !== $vc_icone_dia
					? '<span class="blogmas-day__icon" aria-hidden="true">' . vc_icone( $vc_icone_dia, 12 ) . '</span>'
					: '';

				if ( $vc_aberto ) :
					$vc_qtd_dia   = count( $vc_posts_dia[ $vc_d ] );
					$vc_resumo_hi = $vc_qtd_dia > 1
						? sprintf( 'dia %s: %d textos publicados', $vc_num_fmt, $vc_qtd_dia )
						: sprintf( 'dia %s: %s', $vc_num_fmt, $vc_posts_dia[ $vc_d ][0]['titulo'] );
					?>
					<a class="<?php echo esc_attr( implode( ' ', $vc_classes ) ); ?>" href="#dia-<?php echo (int) $vc_d; ?>" title="<?php echo esc_attr( $vc_resumo_hi ); ?>" data-blogmas-hint="<?php echo esc_attr( $vc_resumo_hi ); ?>">
						<span><?php echo esc_html( $vc_num_fmt ); ?></span>
						<?php echo $vc_badge_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</a>
				<?php else : ?>
					<span class="<?php echo esc_attr( implode( ' ', $vc_classes ) ); ?>" aria-label="<?php echo esc_attr( 'Dia ' . $vc_num_fmt . ' ainda não publicado' ); ?>">
						<span><?php echo esc_html( $vc_num_fmt ); ?></span>
						<?php echo $vc_badge_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>
				<?php endif; ?>
			<?php endfor; ?>
		</div>
		<p class="blogmas-calendar__hint" data-blogmas-hint-output>toque em um dia publicado para ir direto ao texto.</p>
	</section>

	<section aria-label="Textos publicados no Blogmas">
		<div class="blogmas-feed-head">
			<h2 class="blogmas-feed-head__title">
				<span class="blogmas-inline-icon" aria-hidden="true"><?php echo vc_icone( 'snowflake', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<span>textos publicados</span>
			</h2>
			<?php if ( $vc_total_textos > 1 ) : ?>
				<div class="blogmas-sort" role="group" aria-label="Ordenar textos">
					<button type="button" class="blogmas-sort__btn is-active" data-blogmas-sort="desc">recentes</button>
					<button type="button" class="blogmas-sort__btn" data-blogmas-sort="asc">1 ao 25</button>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( ! empty( $vc_posts_lista ) ) : ?>
			<div class="substack-feed" data-blogmas-feed>
				<?php
				foreach ( $vc_posts_lista as $vc_post ) :
					$vc_dia_fmt = str_pad( (string) $vc_post['dia'], 2, '0', STR_PAD_LEFT );
					$vc_id_attr = '';
					if ( ! isset( $vc_ancoras_impressas[ $vc_post['dia'] ] ) ) {
						$vc_ancoras_impressas[ $vc_post['dia'] ] = true;
						$vc_id_attr                              = ' id="dia-' . (int) $vc_post['dia'] . '"';
					}
					?>
					<article<?php echo $vc_id_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> class="substack-feed__item" data-blogmas-ts="<?php echo (int) $vc_post['timestamp']; ?>">
						<div class="substack-feed__texto">
							<div class="substack-feed__meta">
								<span>DIA <?php echo esc_html( $vc_dia_fmt ); ?></span>
								<span>&bull;</span>
								<time datetime="<?php echo esc_attr( $vc_post['datetime'] ); ?>"><?php echo esc_html( $vc_post['data'] ); ?></time>
							</div>
							<h2 class="substack-feed__title"><a href="<?php echo esc_url( $vc_post['url'] ); ?>"><?php echo esc_html( $vc_post['titulo'] ); ?></a></h2>
							<div class="substack-feed__footer"><span><?php echo (int) $vc_post['tempo']; ?> min de leitura</span></div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>
		<?php else : ?>
			<p class="empty">o primeiro texto do blogmas chega em breve.</p>
		<?php endif; ?>
	</section>
</article>

<?php
get_footer();
