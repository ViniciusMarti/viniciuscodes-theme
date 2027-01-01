<?php
/**
 * O cartão que fecha uma avaliação de lugar: onde fica, o nome, a nota e o mapa.
 *
 * REÚSO DE CLASSES `book-review__*`
 * --------------------------------
 * `book-review__*` é o nome do módulo de avaliação do site. Reutilizar essas
 * classes mantém o CSS unificado para avaliações de lugares (onde fica e mapa).
 *
 * SEM CAPA, e por isso o `--sem-capa` no corpo: a foto do lugar já está no
 * texto, logo acima, com a legenda dela. Repetir a mesma foto dentro do cartão
 * seria dizer duas vezes a mesma coisa.
 *
 * DESENHADO PELO LAYOUT, NÃO ESCRITO NO CORPO DO TEXTO: o dado vive no campo
 * `_vinicius_local` do texto, e não em parágrafos com marcação à mão, que
 * quebram na primeira edição pelo painel.
 *
 * A nota é escrita em texto ao lado das estrelas (`5 de 5 estrelas`) e as
 * estrelas são `aria-hidden`: "★★★★★" é ruído para quem usa leitor de tela.
 *
 * @package ViniciusCodes
 */

$vc_local = vc_local( (int) get_the_ID() );

if ( ! $vc_local ) {
	return;
}

$vc_link = (string) ( $vc_local['link'] ?? '' );
$vc_nota = isset( $vc_local['nota'] ) ? (int) round( (float) $vc_local['nota'] ) : null;
$vc_nota = ( null === $vc_nota ) ? null : max( 0, min( 5, $vc_nota ) );

$vc_estrelas = ( null === $vc_nota )
	? null
	: str_repeat( '★', $vc_nota ) . str_repeat( '☆', 5 - $vc_nota );

$vc_atributos = '' !== $vc_link ? sprintf( 'href="%s" rel="noopener noreferrer"', esc_url( $vc_link ) ) : '';
?>
<aside class="book-review" aria-labelledby="avaliacao-titulo">
	<p class="book-review__kicker"><?php echo esc_html( (string) ( $vc_local['onde'] ?? 'avaliação do local' ) ); ?></p>

	<div class="book-review__body book-review__body--sem-capa">
		<div class="book-review__text">
			<h2 class="book-review__title" id="avaliacao-titulo">
				<?php if ( '' !== $vc_atributos ) : ?>
					<a <?php echo $vc_atributos; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- montado acima com esc_url. ?>><?php echo esc_html( (string) $vc_local['nome'] ); ?></a>
				<?php else : ?>
					<?php echo esc_html( (string) $vc_local['nome'] ); ?>
				<?php endif; ?>
			</h2>

			<?php if ( ! empty( $vc_local['endereco'] ) ) : ?>
				<p class="book-review__author"><?php echo esc_html( (string) $vc_local['endereco'] ); ?></p>
			<?php endif; ?>

			<?php if ( null !== $vc_estrelas ) : ?>
				<p class="book-review__rating">
					<span class="book-review__stars" aria-hidden="true"><?php echo esc_html( $vc_estrelas ); ?></span>
					<span class="book-review__rating-text"><?php echo (int) $vc_nota; ?> de 5 estrelas</span>
				</p>
			<?php endif; ?>

			<?php if ( ! empty( $vc_local['linha'] ) ) : ?>
				<p class="book-review__format"><?php echo esc_html( (string) $vc_local['linha'] ); ?></p>
			<?php endif; ?>

			<?php if ( '' !== $vc_link ) : ?>
				<p class="book-review__action">
					<a class="book-review__button" <?php echo $vc_atributos; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
						<?php echo esc_html( (string) ( $vc_local['botao'] ?? 'ver o endereço no Google Maps' ) ); ?><span class="book-review__sr"> (endereço externo)</span>
						<span aria-hidden="true"> ↗</span>
					</a>
				</p>
			<?php endif; ?>
		</div>
	</div>
</aside>
