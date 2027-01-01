<?php
/**
 * O template de comentários zen e minimalista.
 *
 * Princípios:
 * 1. Sem ruído visual ou caixas pesadas.
 * 2. Tipografia alinhada ao restante do site.
 * 3. Campos simples (nome, e-mail, comentário) e honeypot anti-spam.
 * 4. Suporte nativo a comentários locais e webmentions/pingbacks da IndieWeb.
 *
 * @package ViniciusCodes
 */

if ( post_password_required() ) {
	return;
}
?>

<section id="comentarios" class="post-comments" aria-label="comentários e respostas">
	<?php if ( have_comments() ) : ?>
		<?php
		global $wp_query;
		$vc_todos_comentarios = is_array( $wp_query->comments ?? null ) ? $wp_query->comments : array();
		$vc_comentarios_humanos = array_filter(
			$vc_todos_comentarios,
			static function ( $c ): bool {
				return '' === $c->comment_type || 'comment' === $c->comment_type;
			}
		);
		$vc_webmentions = array_filter(
			$vc_todos_comentarios,
			static function ( $c ): bool {
				return '' !== $c->comment_type && 'comment' !== $c->comment_type;
			}
		);
		$vc_qtd_humanos     = count( $vc_comentarios_humanos );
		$vc_qtd_webmentions = count( $vc_webmentions );
		?>

		<?php if ( $vc_qtd_humanos > 0 ) : ?>
			<header class="post-comments__header">
				<h2 class="post-comments__title">
					<span>comentários</span>
					<span class="post-comments__count">(<?php echo (int) $vc_qtd_humanos; ?>)</span>
				</h2>
			</header>

			<ol class="post-comments__list">
				<?php
				wp_list_comments(
					array(
						'style'       => 'ol',
						'type'        => 'comment',
						'short_ping'  => false,
						'avatar_size' => 36,
						'format'      => 'html5',
						'callback'    => function ( $comment, $args, $depth ) {
							$tag = ( 'div' === $args['style'] ) ? 'div' : 'li';
							?>
							<<?php echo $tag; ?> id="comment-<?php comment_ID(); ?>" <?php comment_class( 'post-comment', $comment ); ?>>
								<article class="post-comment__body">
									<header class="post-comment__meta">
										<?php echo get_avatar( $comment, 32, '', '', array( 'class' => 'post-comment__avatar' ) ); ?>
										<strong class="post-comment__author"><?php comment_author_link(); ?></strong>
										<span class="post-comment__dot" aria-hidden="true">·</span>
										<time class="post-comment__date" datetime="<?php comment_time( 'c' ); ?>">
											<?php echo esc_html( vc_data_comentario_longa( (int) $comment->comment_ID ) ); ?>
										</time>
									</header>

									<?php if ( '0' === $comment->comment_approved ) : ?>
										<p class="post-comment__moderation">
											<em>seu comentário foi recebido e aguarda aprovação prévia.</em>
										</p>
									<?php endif; ?>

									<div class="post-comment__content">
										<?php comment_text(); ?>
									</div>

									<div class="post-comment__reply">
										<?php
										comment_reply_link(
											array_merge(
												$args,
												array(
													'depth'      => $depth,
													'max_depth'  => $args['max_depth'],
													'reply_text' => 'responder',
												)
											)
										);
										?>
									</div>
								</article>
							<?php
						},
					)
				);
				?>
			</ol>
		<?php endif; ?>

		<?php if ( $vc_qtd_webmentions > 0 ) : ?>
			<div class="post-webmentions">
				<h2 class="post-webmentions__title">
					<span>menções e webmentions</span>
					<span class="post-comments__count">(<?php echo (int) $vc_qtd_webmentions; ?>)</span>
				</h2>
				<ul class="post-webmentions__list">
					<?php foreach ( $vc_webmentions as $vc_wm ) : ?>
						<?php
						$vc_wm_url    = (string) $vc_wm->comment_author_url;
						$vc_wm_author = trim( (string) $vc_wm->comment_author );
						$vc_wm_host   = '' !== $vc_wm_url ? (string) wp_parse_url( $vc_wm_url, PHP_URL_HOST ) : '';
						$vc_wm_label  = '' !== $vc_wm_author ? $vc_wm_author : ( '' !== $vc_wm_host ? $vc_wm_host : 'menção externa' );
						?>
						<li id="comment-<?php echo (int) $vc_wm->comment_ID; ?>" class="post-webmentions__item">
							<?php if ( '' !== $vc_wm_url ) : ?>
								<a class="post-webmentions__link" href="<?php echo esc_url( $vc_wm_url ); ?>" target="_blank" rel="noopener noreferrer ugc"><?php echo esc_html( $vc_wm_label ); ?></a>
							<?php else : ?>
								<span class="post-webmentions__link"><?php echo esc_html( $vc_wm_label ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== $vc_wm_host ) : ?>
								<span class="post-webmentions__host"><?php echo esc_html( $vc_wm_host ); ?></span>
							<?php endif; ?>
							<time class="post-webmentions__date" datetime="<?php echo esc_attr( get_comment_date( 'c', $vc_wm ) ); ?>">
								<?php echo esc_html( get_comment_date( 'd/m/Y', $vc_wm ) ); ?>
							</time>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endif; ?>

		<?php if ( get_comment_pages_count() > 1 && get_option( 'page_comments' ) ) : ?>
			<nav class="post-comments__nav" aria-label="navegação de comentários">
				<?php paginate_comments_links(); ?>
			</nav>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( comments_open() ) : ?>
		<div class="post-comments__form-wrapper">
			<?php
			$commenter = wp_get_current_commenter();
			$consent   = empty( $commenter['comment_author_email'] ) && empty( $commenter['comment_author'] ) ? '' : ' checked="checked"';

			$google_autofill = '';
			if ( ! is_user_logged_in() ) {
				$google_autofill = '<div class="post-comments__google">'
					. '<div id="vc-google-signin">'
					. '<button type="button" id="vc-google-trigger" class="post-comments__google-btn">preencher nome e e-mail com Google</button>'
					. '</div>'
					. '<span id="vc-google-status" class="post-comments__google-status" aria-live="polite"></span>'
					. '</div>';
			}

			comment_form(
				array(
					'title_reply'          => 'deixar um comentário',
					'title_reply_before'   => '<h2 id="reply-title" class="comment-reply-title">',
					'title_reply_after'    => '</h2>',
					'title_reply_to'       => 'responder a %s',
					'cancel_reply_link'    => 'cancelar resposta',
					'label_submit'         => 'publicar comentário',
					'class_submit'         => 'post-comments__submit',
					'comment_notes_before' => $google_autofill,
					'comment_notes_after'  => '',
					'comment_field'        => '<div class="post-comments__field">'
						. '<label for="comment">mensagem <span class="required" aria-hidden="true">*</span></label>'
						. '<textarea id="comment" name="comment" cols="45" rows="5" required aria-required="true"></textarea>'
						. '</div>',
					'fields'               => array(
						'author'  => '<div class="post-comments__field">'
							. '<label for="author">nome ou como prefere ser chamado <span class="required" aria-hidden="true">*</span></label>'
							. '<input id="author" name="author" type="text" value="' . esc_attr( $commenter['comment_author'] ?? '' ) . '" size="30" required aria-required="true" autocomplete="name" />'
							. '</div>',
						'email'   => '<div class="post-comments__field">'
							. '<label for="email">e-mail <span class="post-comments__hint">(não será publicado; informe e-mail ou site)</span></label>'
							. '<input id="email" name="email" type="email" value="' . esc_attr( $commenter['comment_author_email'] ?? '' ) . '" size="30" autocomplete="email" />'
							. '</div>',
						'url'     => '<div class="post-comments__field">'
							. '<label for="url">seu blog ou site pessoal <span class="post-comments__hint">(informe site ou e-mail)</span></label>'
							. '<input id="url" name="url" type="text" value="' . esc_attr( $commenter['comment_author_url'] ?? '' ) . '" size="30" placeholder="ex.: viniciuscodes.com.br" autocomplete="url" />'
							. '</div>',
						'cookies' => '<div class="post-comments__cookies">'
							. '<input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"' . $consent . ' />'
							. '<label for="wp-comment-cookies-consent">salvar meu nome, e-mail e site neste navegador para a próxima vez que eu comentar</label>'
							. '</div>',
					),
				)
			);
			?>
		</div>
		<?php if ( ! is_user_logged_in() ) : ?>
			<script>
			(function () {
				var CLIENT_ID = '179344902133-nen7urdiu9jd4g61suvlm5ht2aqvd5hl.apps.googleusercontent.com';
				var gsiLoading = false;

				function decodeJwtPayload(token) {
					var parts = token.split('.');
					if (parts.length < 2) return null;
					var base64 = parts[1].replace(/-/g, '+').replace(/_/g, '/');
					while (base64.length % 4) base64 += '=';
					var binary = atob(base64);
					var bytes = new Uint8Array(binary.length);
					for (var i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
					return JSON.parse(new TextDecoder('utf-8').decode(bytes));
				}

				function onGoogleCredential(response) {
					if (!response || !response.credential) return;
					try {
						var payload = decodeJwtPayload(response.credential);
						if (!payload) return;
						var authorEl = document.getElementById('author');
						var emailEl = document.getElementById('email');
						var consentEl = document.getElementById('wp-comment-cookies-consent');
						var statusEl = document.getElementById('vc-google-status');
						var commentEl = document.getElementById('comment');

						if (authorEl && payload.name) authorEl.value = payload.name;
						if (emailEl && payload.email) {
							emailEl.value = payload.email;
							emailEl.setCustomValidity('');
						}
						var urlEl = document.getElementById('url');
						if (urlEl) urlEl.setCustomValidity('');
						if (consentEl) consentEl.checked = true;
						if (statusEl) {
							statusEl.textContent = 'nome e e-mail preenchidos com Google.';
						}
						if (commentEl && !commentEl.value.trim()) {
							commentEl.focus();
						}
					} catch (e) {}
				}

				function isDarkTheme() {
					var docTheme = document.documentElement.dataset.theme;
					if (docTheme === 'dark') return true;
					if (docTheme === 'light') return false;
					return !!(window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
				}

				function initGoogleButton() {
					var container = document.getElementById('vc-google-signin');
					if (!container || !window.google || !google.accounts || !google.accounts.id) return false;
					container.innerHTML = '';
					google.accounts.id.initialize({
						client_id: CLIENT_ID,
						callback: onGoogleCredential
					});
					google.accounts.id.renderButton(container, {
						theme: isDarkTheme() ? 'filled_black' : 'outline',
						size: 'medium',
						text: 'continue_with',
						shape: 'rectangular',
						locale: 'pt-BR'
					});
					return true;
				}

				var triggerBtn = document.getElementById('vc-google-trigger');
				if (triggerBtn) {
					triggerBtn.addEventListener('click', function () {
						if (gsiLoading) return;
						var statusEl = document.getElementById('vc-google-status');
						if (initGoogleButton()) {
							if (statusEl) statusEl.textContent = '';
							return;
						}
						gsiLoading = true;
						triggerBtn.disabled = true;
						if (statusEl) statusEl.textContent = 'carregando Google…';

						var script = document.createElement('script');
						script.src = 'https://accounts.google.com/gsi/client';
						script.async = true;
						script.onload = function () {
							gsiLoading = false;
							if (initGoogleButton()) {
								if (statusEl) statusEl.textContent = '';
							} else {
								triggerBtn.disabled = false;
								if (statusEl) statusEl.textContent = 'não foi possível iniciar o login do Google.';
							}
						};
						script.onerror = function () {
							gsiLoading = false;
							triggerBtn.disabled = false;
							if (statusEl) statusEl.textContent = 'não foi possível carregar o login do Google.';
						};
						document.head.appendChild(script);
					});
				}

				var commentForm = document.getElementById('commentform');
				var emailInput = document.getElementById('email');
				var urlInput = document.getElementById('url');
				if (commentForm && emailInput && urlInput) {
					var clearContactValidity = function () {
						emailInput.setCustomValidity('');
						urlInput.setCustomValidity('');
					};
					emailInput.addEventListener('input', clearContactValidity);
					urlInput.addEventListener('input', clearContactValidity);
					commentForm.addEventListener('submit', function (event) {
						var emailVal = emailInput.value.trim();
						var urlVal = urlInput.value.trim();
						var hasEmail = emailVal !== '';
						var hasUrl = urlVal !== '' && urlVal.indexOf('.') !== -1;
						if (!hasEmail && !hasUrl) {
							event.preventDefault();
							if (urlVal !== '' && urlVal.indexOf('.') === -1) {
								urlInput.setCustomValidity('informe um endereço de site válido (ex.: seusite.com.br) ou preencha seu e-mail.');
								urlInput.reportValidity();
							} else {
								emailInput.setCustomValidity('informe pelo menos seu e-mail ou o endereço do seu site/blog.');
								emailInput.reportValidity();
							}
						} else {
							clearContactValidity();
						}
					});
				}
			})();
			</script>
		<?php endif; ?>
	<?php else : ?>
		<p class="post-comments__closed">os comentários para este texto estão encerrados.</p>
	<?php endif; ?>
</section>
