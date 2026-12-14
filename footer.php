<?php
/**
 * O pé de toda página.
 *
 * Fecha o que o `header.php` abriu (o `div.content__inner`, o `main` e o
 * `div.layout`) e imprime o colofão em 4 colunas (3 de navegação + selos Lerama e Entreblogs).
 *
 * @package ViniciusCodes
 */
?>
		</div><!-- .content__inner -->
	</main><!-- .content -->
</div><!-- .layout -->

<footer class="colophon">
	<div class="colophon__inner colophon__inner--4col">
		<nav class="colophon__col" aria-label="Páginas do blog">
			<h2 class="colophon__heading">explorar</h2>
			<ul class="colophon__list">
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/sobre/' ) ); ?>">sobre</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/arquivo/' ) ); ?>">arquivo</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/leituras/' ) ); ?>">leituras</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/viagens/' ) ); ?>">viagens</a></li>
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
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/assinar/' ) ); ?>" title="Assinar por RSS, Bluesky ou Fediverso">assinar (rss e fediverso)</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/colofao/' ) ); ?>">colofão</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/ia/' ) ); ?>">uso de ia</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/privacidade/' ) ); ?>">privacidade</a></li>
				<li><a class="colophon__link" href="<?php echo esc_url( home_url( '/humans.txt' ) ); ?>">humans.txt</a></li>
			</ul>
		</nav>

		<section class="colophon__selo colophon__col--selo" aria-label="Selos da web independente">
			<a class="colophon__selo-link" href="https://lerama.pcdomanual.com" target="_blank" rel="noopener noreferrer">
				<img class="colophon__selo-img colophon__selo-img--88x31" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/botao-lerama-88x31.gif' ) ); ?>" alt="Botão Lerama 88x31" width="88" height="31" loading="lazy" decoding="async" />
			</a>
			<a class="colophon__selo-link" href="https://entreblogs.com.br/" target="_blank" rel="noopener noreferrer">
				<img class="colophon__selo-img colophon__selo-img--88x31" src="<?php echo esc_url( get_theme_file_uri( 'assets/images/entreblogs-88x31.gif' ) ); ?>" alt="Botão Entreblogs 88x31" width="88" height="31" loading="lazy" decoding="async" />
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
