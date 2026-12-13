<?php
/**
 * O pé de toda página.
 *
 * Fecha o que o `header.php` abriu (o `div.content__inner`, o `main` e o
 * `div.layout`) e imprime o colofão em 3 colunas (2 de navegação + selo Entreblogs).
 *
 * @package ViniciusCodes
 */
?>
		</div><!-- .content__inner -->
	</main><!-- .content -->
</div><!-- .layout -->

<footer class="colophon">
	<?php if ( ! is_page( 'assinar' ) ) : ?>
		<div class="colophon__newsletter">
			<?php
			get_template_part(
				'template-parts/newsletter-box',
				null,
				array(
					'origem'   => 'rodape',
					'variante' => 'footer',
				)
			);
			?>
		</div>
	<?php endif; ?>

	<div class="colophon__inner colophon__inner--4col">
		<nav class="colophon__col" aria-label="Páginas do blog">
			<h2 class="colophon__heading">explorar</h2>
			<ul class="colophon__list">
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/sobre/' ) ); ?>">sobre</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/arquivo/' ) ); ?>">arquivo</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/leituras/' ) ); ?>">leituras</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/viagens/' ) ); ?>">viagens</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/tema/videos/' ) ); ?>">vídeos</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/blogmas/' ) ); ?>">blogmas</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/blogroll/' ) ); ?>">blogs que leio</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/contato/' ) ); ?>">contato</a></li>
			</ul>
		</nav>

		<nav class="colophon__col" aria-label="Temas do blog">
			<h2 class="colophon__heading">temas</h2>
			<ul class="colophon__list">
				<?php
				$vc_footer_temas = function_exists( 'vc_temas_ordenados' ) ? vc_temas_ordenados( true ) : get_categories( array( 'hide_empty' => true ) );
				foreach ( $vc_footer_temas as $vc_ft ) :
					?>
					<li>
						<a class="colophon__link" href="<?php echo esc_url( home_url( '/tema/' . $vc_ft->slug . '/' ) ); ?>">
							<?php echo esc_html( mb_strtolower( (string) $vc_ft->name, 'UTF-8' ) ); ?>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		</nav>

		<nav class="colophon__col" aria-label="Sobre este site e assinatura">
			<h2 class="colophon__heading">este site</h2>
			<ul class="colophon__list">
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/assinar/' ) ); ?>" title="Assinar por RSS ou E-mail">assinar (rss e e-mail)</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/usos/' ) ); ?>">usos</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/colofao/' ) ); ?>">colofão</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/ia/' ) ); ?>">uso de ia</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/privacidade/' ) ); ?>">privacidade</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/humans.txt' ) ); ?>">humans.txt</a></li>
			</ul>
		</nav>

		<section class="colophon__selo colophon__col--selo" aria-label="Selo Entreblogs">
			<a class="colophon__selo-link" href="https://entreblogs.com.br" target="_blank" rel="noopener noreferrer">
				<img class="colophon__selo-img" src="https://blogger.googleusercontent.com/img/b/R29vZ2xl/AVvXsEi0Bbck0NgwO4Lq0vPdvH7Qi8VU72pCgJKgNeqaoBzQBbOGDBAzzkTS0PlRop4L-HhgjGj36W2w0079R704GQabAYigZZmgGf5QexmFN0IqM0uLzmrhyphenhyphenRRMXCFSKJDxDX5ZuRLHtsazL7YKALC3kMAo0t5bQhddiRUrOl_xb6aRojyb8oWIZ-0fU0olmxMJ/s700/GIF%20Selo%202.0.gif" alt="Selo Entreblogs 2.0" width="400" loading="lazy" decoding="async" />
			</a>
		</section>

		<div class="colophon__bottom">
			<p class="colophon__copy">
				&copy; <?php echo esc_html( date_i18n( 'Y' ) ); ?> @viniciuscodes &middot; Feito à mão em Curitiba &middot; <a class="colophon__link" href="mailto:contato@viniciuscodes.com.br">contato@viniciuscodes.com.br</a>
			</p>
			<?php if ( defined( 'VC_MODO_NATAL' ) && VC_MODO_NATAL ) : ?>
				<p class="natal-colophon-note">&#10022; Boas festas e um ótimo <?php echo esc_html( (string) ( (int) date_i18n( 'Y' ) + 1 ) ); ?>.</p>
			<?php endif; ?>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
