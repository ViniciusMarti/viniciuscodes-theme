<?php
/**
 * Template Name: Blogroll
 *
 * A página `/blogroll/`: sites e blogs que eu acompanho pela internet.
 *
 * Cada linha exibe o favicon local do site, o nome do blog e o domínio correspondente.
 * O clique na linha abre o site em uma nova aba.
 *
 * @package ViniciusCodes
 */

get_header();

$vc_blogroll = vc_blogroll_lista();

$vc_canais_youtube = array(
	array( 'nome' => 'Almanaque SOS', 'handle' => '@AlmanaqueSOS', 'url' => 'https://www.youtube.com/@AlmanaqueSOS' ),
	array( 'nome' => 'Almanaque SOS Receitinhas', 'handle' => '@SOSReceitinhas', 'url' => 'https://www.youtube.com/@SOSReceitinhas' ),
	array( 'nome' => 'André Miranda', 'handle' => '@andremiranda.youtube', 'url' => 'https://www.youtube.com/@andremiranda.youtube' ),
	array( 'nome' => 'Arbóreo Literário', 'handle' => '@ArboreoLiterario', 'url' => 'https://www.youtube.com/@ArboreoLiterario' ),
	array( 'nome' => 'Baú Explica', 'handle' => '@BauExplica', 'url' => 'https://www.youtube.com/@BauExplica' ),
	array( 'nome' => 'Braian Rizzo', 'handle' => '@braian', 'url' => 'https://www.youtube.com/@braian' ),
	array( 'nome' => 'Bruk', 'handle' => '@brukwear', 'url' => 'https://www.youtube.com/@brukwear' ),
	array( 'nome' => 'Bruno Miranda', 'handle' => '@bubarim', 'url' => 'https://www.youtube.com/@bubarim' ),
	array( 'nome' => 'Cadê a chave?', 'handle' => '@cadeachave', 'url' => 'https://www.youtube.com/@cadeachave' ),
	array( 'nome' => 'Canal Nostalgia', 'handle' => '@nostalgia', 'url' => 'https://www.youtube.com/@nostalgia' ),
	array( 'nome' => 'Coisa de Nerd', 'handle' => '@coisadenerd', 'url' => 'https://www.youtube.com/@coisadenerd' ),
	array( 'nome' => 'CORTES - Leon e Nilce [Oficial]', 'handle' => '@cortes-leonenilceoficial4101', 'url' => 'https://www.youtube.com/@cortes-leonenilceoficial4101' ),
	array( 'nome' => 'Darley Oliveira', 'handle' => '@darleyoliveira_', 'url' => 'https://www.youtube.com/@darleyoliveira_' ),
	array( 'nome' => 'Eixo XYZ', 'handle' => '@eixoxyz', 'url' => 'https://www.youtube.com/@eixoxyz' ),
	array( 'nome' => 'Felipe Herrera', 'handle' => '@felipeherreraof', 'url' => 'https://www.youtube.com/@felipeherreraof' ),
	array( 'nome' => 'Isabela Boscov', 'handle' => '@IsabelaBoscov', 'url' => 'https://www.youtube.com/@IsabelaBoscov' ),
	array( 'nome' => 'Japão Nosso De Cada Dia', 'handle' => '@japaonossodecadadia', 'url' => 'https://www.youtube.com/@japaonossodecadadia' ),
	array( 'nome' => 'Jão', 'handle' => '@JAO', 'url' => 'https://www.youtube.com/@JAO' ),
	array( 'nome' => 'Lincoln Lohan', 'handle' => '@olincolnlohan', 'url' => 'https://www.youtube.com/@olincolnlohan' ),
	array( 'nome' => 'Luis na China', 'handle' => '@LuisNaChina', 'url' => 'https://www.youtube.com/@LuisNaChina' ),
	array( 'nome' => 'Manual do Mundo', 'handle' => '@manualdomundo', 'url' => 'https://www.youtube.com/@manualdomundo' ),
	array( 'nome' => 'Matando Matheus a Grito', 'handle' => '@matandomatheus', 'url' => 'https://www.youtube.com/@matandomatheus' ),
	array( 'nome' => 'Matheus e Guigo Show', 'handle' => '@matheuseguigoshow', 'url' => 'https://www.youtube.com/@matheuseguigoshow' ),
	array( 'nome' => 'Matheus Menucci', 'handle' => '@menuccimatheus', 'url' => 'https://www.youtube.com/@menuccimatheus' ),
	array( 'nome' => 'Minha Pequena Revolução', 'handle' => '@PequenaRevolucao', 'url' => 'https://www.youtube.com/@PequenaRevolucao' ),
	array( 'nome' => 'Mundo Sem Fim', 'handle' => '@MundoSemFim', 'url' => 'https://www.youtube.com/@MundoSemFim' ),
	array( 'nome' => 'Not Just Bikes', 'handle' => '@NotJustBikes', 'url' => 'https://www.youtube.com/@NotJustBikes' ),
	array( 'nome' => 'Nátaly Neri', 'handle' => '@NatalyNeri', 'url' => 'https://www.youtube.com/@NatalyNeri' ),
	array( 'nome' => 'Par de Malas', 'handle' => '@PardeMalas', 'url' => 'https://www.youtube.com/@PardeMalas' ),
	array( 'nome' => 'PH Santos', 'handle' => '@phsantos', 'url' => 'https://www.youtube.com/@phsantos' ),
	array( 'nome' => 'Que nem marceneiro', 'handle' => '@quenem_marceneiro', 'url' => 'https://www.youtube.com/@quenem_marceneiro' ),
	array( 'nome' => 'Ramon e Victor', 'handle' => '@ramonevictor', 'url' => 'https://www.youtube.com/@ramonevictor' ),
	array( 'nome' => 'REVELANDO', 'handle' => '@revelando_br', 'url' => 'https://www.youtube.com/@revelando_br' ),
	array( 'nome' => 'Tech Isma', 'handle' => '@techisma', 'url' => 'https://www.youtube.com/@techisma' ),
	array( 'nome' => 'Tito Melo', 'handle' => '@oTitoMelo', 'url' => 'https://www.youtube.com/@oTitoMelo' ),
	array( 'nome' => 'Técnico Sincero', 'handle' => '@Tecnico.Sincero', 'url' => 'https://www.youtube.com/@Tecnico.Sincero' ),
	array( 'nome' => 'Vou na Janela', 'handle' => '@VounaJanela', 'url' => 'https://www.youtube.com/@VounaJanela' ),
	array( 'nome' => 'Vou sem volta', 'handle' => '@Vousemvolta', 'url' => 'https://www.youtube.com/@Vousemvolta' ),
);

?>
<article data-page="blogroll">
	<header class="term-header">
		<h1 class="term-header__name"><?php the_title(); ?></h1>
		<p class="term-header__desc">blogs e páginas pessoais que eu acompanho pela internet (o tradicional <em>blogroll</em>, lista de recomendações de leitura).</p>
		<?php
		$vc_opml_qtd = function_exists( 'vc_blogroll_feeds_opml' ) ? count( vc_blogroll_feeds_opml() ) : 0;
		if ( $vc_opml_qtd > 0 ) :
			?>
			<div class="blogroll-opml">
				<a
					class="vc-btn"
					href="<?php echo esc_url( home_url( '/blogroll.opml?download=1' ) ); ?>"
					download="viniciuscodes-blogroll.opml"
				>
					baixar OPML (<?php echo esc_html( (string) $vc_opml_qtd ); ?> feeds)
				</a>
				<span class="blogroll-opml__hint">importe todos no seu leitor de RSS em um clique.</span>
			</div>
		<?php endif; ?>
	</header>

	<ul class="blogroll-list">
		<?php foreach ( $vc_blogroll as $vc_item ) : ?>
			<?php
			$vc_fav_arquivo = $vc_item['favicon'] ?? ( $vc_item['dominio'] . '.png' );
			$vc_favicon_src = get_theme_file_uri( "assets/favicons/{$vc_fav_arquivo}" );
			$vc_nota        = trim( (string) ( $vc_item['nota'] ?? '' ) );
			?>
			<li class="blogroll-item">
				<a href="<?php echo esc_url( $vc_item['url'] ); ?>" class="blogroll-item__link" target="_blank" rel="noopener noreferrer">
					<img class="blogroll-item__favicon" src="<?php echo esc_url( $vc_favicon_src ); ?>" alt="" width="18" height="18" loading="lazy" decoding="async">
					<span class="blogroll-item__nome"><?php echo esc_html( $vc_item['nome'] ); ?></span>
					<span class="blogroll-item__dominio" aria-hidden="true"><?php echo esc_html( $vc_item['dominio'] ); ?></span>
				</a>
				<?php if ( '' !== $vc_nota ) : ?>
					<p class="blogroll-item__nota"><?php echo esc_html( $vc_nota ); ?></p>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>

	<header class="term-header">
		<h2 class="term-header__name">canais no youtube</h2>
		<p class="term-header__desc">criadores, ensaístas e produções audiovisuais que acompanho no youtube.</p>
	</header>

	<ul class="blogroll-list">
		<?php foreach ( $vc_canais_youtube as $vc_canal ) : ?>
			<?php
			$vc_yt_fav_arquivo = $vc_canal['favicon'] ?? ( 'yt-' . strtolower( ltrim( $vc_canal['handle'], '@' ) ) . '.jpg' );
			$vc_yt_favicon_src = get_theme_file_uri( "assets/favicons/{$vc_yt_fav_arquivo}" );
			$vc_yt_nota        = trim( (string) ( $vc_canal['nota'] ?? '' ) );
			?>
			<li class="blogroll-item">
				<a href="<?php echo esc_url( $vc_canal['url'] ); ?>" class="blogroll-item__link" target="_blank" rel="noopener noreferrer">
					<img class="blogroll-item__favicon" src="<?php echo esc_url( $vc_yt_favicon_src ); ?>" alt="" width="18" height="18" loading="lazy" decoding="async">
					<span class="blogroll-item__nome"><?php echo esc_html( $vc_canal['nome'] ); ?></span>
					<span class="blogroll-item__dominio" aria-hidden="true"><?php echo esc_html( $vc_canal['handle'] ); ?></span>
				</a>
				<?php if ( '' !== $vc_yt_nota ) : ?>
					<p class="blogroll-item__nota"><?php echo esc_html( $vc_yt_nota ); ?></p>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>

</article>

<?php
get_footer();
