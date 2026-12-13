<?php
/**
 * Barra de compartilhamento editorial (Web Raiz):
 * - Desktop: Bluesky, WhatsApp, Telegram, LinkedIn, X, Copiar link (+ Mais se suportado).
 * - Mobile (<= 680px): versão enxuta com Compartilhar nativo, WhatsApp e Copiar link.
 *
 * @package ViniciusCodes
 */

$vc_url        = (string) get_permalink();
$vc_titulo     = html_entity_decode( wp_strip_all_tags( (string) get_the_title() ), ENT_QUOTES, 'UTF-8' );
$vc_url_enc    = rawurlencode( $vc_url );
$vc_titulo_enc = rawurlencode( $vc_titulo );
$vc_texto_enc  = rawurlencode( $vc_titulo . ' ' . $vc_url );
?>
<section class="compartilhe" aria-labelledby="titulo-compartilhe">
	<p id="titulo-compartilhe" class="compartilhe__titulo">
		<span>gostou? compartilhe</span>
		<svg aria-hidden="true" class="compartilhe__icone compartilhe__icone--coracao" focusable="false" viewBox="0 0 24 24"><path d="M12 21s-7.5-4.6-9.6-9.2C.9 8.4 3 4.5 6.7 4.5c2.1 0 3.6 1.2 4.3 2.4l1 1.4 1-1.4c.7-1.2 2.2-2.4 4.3-2.4 3.7 0 5.8 3.9 4.3 7.3C19.5 16.4 12 21 12 21z" fill="currentColor"></path></svg>
	</p>

	<ul class="compartilhe__lista">
		<li class="compartilhe__nativo-item" hidden>
			<button class="compartilhe__botao compartilhe__nativo" type="button" data-url="<?php echo esc_url( $vc_url ); ?>" data-titulo="<?php echo esc_attr( $vc_titulo ); ?>">
				<svg aria-hidden="true" class="compartilhe__icone" focusable="false" viewBox="0 0 24 24"><path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11c.54.5 1.25.81 2.04.81 1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3c0 .24.04.47.09.7L8.04 9.81C7.5 9.31 6.79 9 6 9c-1.66 0-3 1.34-3 3s1.34 3 3 3c.79 0 1.5-.31 2.04-.81l7.12 4.16c-.05.21-.08.43-.08.65 0 1.61 1.31 2.92 2.92 2.92s2.92-1.31 2.92-2.92-1.31-2.92-2.92-2.92z" fill="currentColor"></path></svg>
				<span class="compartilhe__rotulo">compartilhar</span>
			</button>
		</li>

		<li>
			<a class="compartilhe__botao" href="<?php echo esc_url( 'https://wa.me/?text=' . $vc_texto_enc ); ?>" target="_blank" rel="noopener noreferrer nofollow" title="Compartilhar no WhatsApp">
				<svg aria-hidden="true" class="compartilhe__icone" focusable="false" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" fill="currentColor"></path></svg>
				<span class="sr-only">Compartilhar no WhatsApp</span>
			</a>
		</li>

		<li class="compartilhe__item--desktop">
			<a class="compartilhe__botao" href="<?php echo esc_url( 'https://bsky.app/intent/compose?text=' . $vc_texto_enc ); ?>" target="_blank" rel="noopener noreferrer nofollow" title="Compartilhar no Bluesky">
				<svg aria-hidden="true" class="compartilhe__icone" focusable="false" viewBox="0 0 24 24"><path d="M5.202 2.857C7.954 4.922 10.913 9.11 12 11.358c1.087-2.247 4.046-6.436 6.798-8.501C20.783 1.366 24 .213 24 3.883c0 .732-.42 6.156-.667 7.037-.856 3.061-3.978 3.842-6.755 3.37 4.854.826 6.089 3.562 3.422 6.299-5.065 5.196-7.28-1.304-7.847-2.97-.104-.305-.152-.448-.153-.327 0-.121-.05.022-.153.327-.568 1.666-2.782 8.166-7.847 2.97-2.667-2.737-1.432-5.473 3.422-6.3-2.777.473-5.899-.308-6.755-3.369C.42 10.04 0 4.615 0 3.883c0-3.67 3.217-2.517 5.202-1.026Z" fill="currentColor"></path></svg>
				<span class="sr-only">Compartilhar no Bluesky</span>
			</a>
		</li>

		<li class="compartilhe__item--desktop">
			<a class="compartilhe__botao" href="<?php echo esc_url( 'https://t.me/share/url?url=' . $vc_url_enc . '&text=' . $vc_titulo_enc ); ?>" target="_blank" rel="noopener noreferrer nofollow" title="Compartilhar no Telegram">
				<svg aria-hidden="true" class="compartilhe__icone" focusable="false" viewBox="0 0 24 24"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z" fill="currentColor"></path></svg>
				<span class="sr-only">Compartilhar no Telegram</span>
			</a>
		</li>

		<li class="compartilhe__item--desktop">
			<a class="compartilhe__botao" href="<?php echo esc_url( 'https://www.linkedin.com/sharing/share-offsite/?url=' . $vc_url_enc ); ?>" target="_blank" rel="noopener noreferrer nofollow" title="Compartilhar no LinkedIn">
				<svg aria-hidden="true" class="compartilhe__icone" focusable="false" viewBox="0 0 448 512"><path d="M100.3 448l-92.9 0 0-299.1 92.9 0 0 299.1zM53.8 108.1C24.1 108.1 0 83.5 0 53.8 0 39.5 5.7 25.9 15.8 15.8s23.8-15.8 38-15.8 27.9 5.7 38 15.8 15.8 23.8 15.8 38c0 29.7-24.1 54.3-53.8 54.3zM447.9 448l-92.7 0 0-145.6c0-34.7-.7-79.2-48.3-79.2-48.3 0-55.7 37.7-55.7 76.7l0 148.1-92.8 0 0-299.1 89.1 0 0 40.8 1.3 0c12.4-23.5 42.7-48.3 87.9-48.3 94 0 111.3 61.9 111.3 142.3l0 164.3-.1 0z" fill="currentColor"></path></svg>
				<span class="sr-only">Compartilhar no LinkedIn</span>
			</a>
		</li>

		<li class="compartilhe__item--desktop">
			<a class="compartilhe__botao" href="<?php echo esc_url( 'https://x.com/intent/post?text=' . $vc_titulo_enc . '&url=' . $vc_url_enc ); ?>" target="_blank" rel="noopener noreferrer nofollow" title="Compartilhar no X">
				<svg aria-hidden="true" class="compartilhe__icone" focusable="false" viewBox="0 0 24 24"><path d="M14.234 10.162 22.977 0h-2.072l-7.591 8.824L7.251 0H.258l9.168 13.343L.258 24H2.33l8.016-9.318L16.749 24h6.993zm-2.837 3.299-.929-1.329L3.076 1.56h3.182l5.965 8.532.929 1.329 7.754 11.09h-3.182z" fill="currentColor"></path></svg>
				<span class="sr-only">Compartilhar no X</span>
			</a>
		</li>

		<li>
			<button class="compartilhe__botao compartilhe__copiar" type="button" data-url="<?php echo esc_url( $vc_url ); ?>">
				<svg aria-hidden="true" class="compartilhe__icone compartilhe__icone--link" focusable="false" viewBox="0 0 24 24"><path d="M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z" fill="currentColor"></path></svg>
				<svg aria-hidden="true" class="compartilhe__icone compartilhe__icone--check" focusable="false" viewBox="0 0 24 24"><path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z" fill="currentColor"></path></svg>
				<span class="compartilhe__rotulo" aria-live="polite">copiar link</span>
			</button>
		</li>
	</ul>
</section>
