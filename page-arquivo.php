<?php
/**
 * Template Name: Arquivo
 *
 * Página de Arquivo (/arquivo/): índice completo de todos os textos publicados,
 * agrupados por ano em sanfonas nativas (<details>/<summary>), sem JavaScript.
 *
 * @package ViniciusCodes
 */

get_header();

$vc_posts = get_posts(
	array(
		'post_type'              => 'post',
		'post_status'            => 'publish',
		'posts_per_page'         => -1,
		'orderby'                => 'date',
		'order'                  => 'DESC',
		'no_found_rows'          => true,
		'update_post_meta_cache' => false,
		'update_post_term_cache' => true,
	)
);

$vc_por_ano = array();
foreach ( $vc_posts as $vc_post ) {
	$vc_ano = get_the_date( 'Y', $vc_post );
	if ( ! isset( $vc_por_ano[ $vc_ano ] ) ) {
		$vc_por_ano[ $vc_ano ] = array();
	}
	$vc_por_ano[ $vc_ano ][] = $vc_post;
}

$vc_total = count( $vc_posts );
$vc_anos  = array_keys( $vc_por_ano );
?>
<article class="article" data-page="arquivo">
	<header class="article__header">
		<h1 class="article__title"><?php echo esc_html( mb_strtolower( get_the_title() ?: 'arquivo', 'UTF-8' ) ); ?></h1>
		<p class="vc-archive-intro">
			<?php
			if ( $vc_total > 0 && count( $vc_anos ) > 1 ) {
				echo esc_html(
					sprintf(
						'%d textos publicados entre %s e %s.',
						$vc_total,
						end( $vc_anos ),
						reset( $vc_anos )
					)
				);
			} elseif ( $vc_total > 0 ) {
				echo esc_html(
					sprintf(
						'%d %s publicado%s em %s.',
						$vc_total,
						1 === $vc_total ? 'texto' : 'textos',
						1 === $vc_total ? '' : 's',
						reset( $vc_anos )
					)
				);
			} else {
				echo 'nenhum texto publicado ainda.';
			}
			?>
		</p>
	</header>

	<form role="search" method="get" class="vc-archive-search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="sr-only" for="vc-archive-search-input">buscar textos no blog</label>
		<input id="vc-archive-search-input" class="vc-archive-search__input" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="buscar por palavra-chave nos textos…" />
		<button class="vc-archive-search__submit" type="submit">buscar</button>
	</form>

	<?php if ( ! empty( $vc_por_ano ) ) : ?>
		<section class="vc-archive-years" aria-label="Textos agrupados por ano">
			<?php
			$vc_primeiro = true;
			foreach ( $vc_por_ano as $vc_ano => $vc_lista ) :
				$vc_qtd = count( $vc_lista );
				?>
				<details class="vc-archive-year"<?php echo $vc_primeiro ? ' open' : ''; ?>>
					<summary class="vc-archive-year__summary">
						<span class="vc-archive-year__label"><?php echo esc_html( (string) $vc_ano ); ?></span>
						<span class="vc-archive-year__count">
							<?php echo esc_html( $vc_qtd . ' ' . ( 1 === $vc_qtd ? 'texto' : 'textos' ) ); ?>
						</span>
					</summary>

					<ol class="vc-archive-list">
						<?php foreach ( $vc_lista as $vc_item ) : ?>
							<li class="vc-archive-list__item">
								<time class="vc-archive-list__date" datetime="<?php echo esc_attr( get_the_date( DATE_W3C, $vc_item ) ); ?>">
									<?php echo esc_html( mb_strtolower( get_the_date( 'd M', $vc_item ), 'UTF-8' ) ); ?>
								</time>
								<a class="vc-archive-list__link" href="<?php echo esc_url( get_permalink( $vc_item ) ); ?>">
									<?php echo esc_html( get_the_title( $vc_item ) ); ?>
								</a>
								<?php
								$vc_item_temas = function_exists( 'vc_temas_do_post' ) ? vc_temas_do_post( (int) $vc_item->ID ) : array();
								if ( ! empty( $vc_item_temas ) ) :
									$vc_tema_pri = $vc_item_temas[0];
									?>
									<a class="vc-archive-list__topic" href="<?php echo esc_url( home_url( '/tema/' . $vc_tema_pri['slug'] . '/' ) ); ?>">
										#<?php echo esc_html( mb_strtolower( (string) $vc_tema_pri['nome'], 'UTF-8' ) ); ?>
									</a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ol>
				</details>
				<?php
				$vc_primeiro = false;
			endforeach;
			?>
		</section>
	<?php endif; ?>
</article>
<?php
get_footer();
