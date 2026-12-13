<?php
/**
 * Compartilhar e curtir. Reproduz o `PostShare.astro`.
 *
 * Aceita argumento opcional via get_template_part( 'template-parts/article', 'share', $args ):
 * - 'posicao' (string): 'topo' | 'rodape' (padrão: 'rodape')
 *
 * O JavaScript fica em `assets/site.js`, enfileirado.
 *
 * @package ViniciusCodes
 */

$vc_share_args = is_array( $args ?? null ) ? $args : array();
$vc_posicao    = isset( $vc_share_args['posicao'] ) ? sanitize_key( (string) $vc_share_args['posicao'] ) : 'rodape';
$vc_eh_topo    = ( 'topo' === $vc_posicao );
$vc_url        = get_permalink();
$vc_titulo     = get_the_title();
$vc_classe     = $vc_eh_topo ? 'post-share post-share--top' : 'post-share';
?>
<aside
	class="<?php echo esc_attr( $vc_classe ); ?>"
	aria-label="curtir e compartilhar este texto"
	data-post-share
	data-url="<?php echo esc_url( $vc_url ); ?>"
	data-title="<?php echo esc_attr( $vc_titulo ); ?>"
>
	<?php if ( ! $vc_eh_topo ) : ?>
		<p class="post-share__label">compartilhar</p>
	<?php endif; ?>

	<div class="post-share__actions">
		<?php get_template_part( 'template-parts/article', 'like' ); ?>
		<button type="button" class="post-share__btn post-share__btn--primary" data-share-native hidden>
			<?php echo vc_icone( 'share-2', 16 ); ?>
			compartilhar
		</button>
	</div>

	<p class="post-share__status" role="status" aria-live="polite" data-share-status></p>
</aside>
