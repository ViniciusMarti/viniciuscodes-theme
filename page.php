<?php
/**
 * O template padrão para páginas estáticas (com suporte a template dedicado por slug).
 *
 * @package ViniciusCodes
 */

$vc_slug = (string) get_post_field( 'post_name' );

$template_especifico = get_theme_file_path( "page-{$vc_slug}.php" );
if ( file_exists( $template_especifico ) ) {
	include $template_especifico;
	return;
}

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article data-page="<?php echo esc_attr( $vc_slug ); ?>">
		<header class="article__header">
			<h1 class="article__title"><?php the_title(); ?></h1>
		</header>

		<div class="prose"><?php the_content(); ?></div>

		<?php if ( in_array( $vc_slug, array( 'ia', 'colofao' ), true ) ) : ?>
			<aside class="vc-not-by-ai" aria-label="Selo de conteúdo escrito por humano">
				<img class="vc-not-by-ai__img vc-not-by-ai__img--light" src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/not-by-ai-black.svg' ) ); ?>" alt="Written by a Human, Not by AI" width="131" height="42" loading="lazy" decoding="async" />
				<img class="vc-not-by-ai__img vc-not-by-ai__img--dark" src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/not-by-ai-white.svg' ) ); ?>" alt="Written by a Human, Not by AI" width="131" height="42" loading="lazy" decoding="async" />
			</aside>
		<?php endif; ?>
	</article>
	<?php
endwhile;

get_footer();
