<?php
/**
 * Formulário de contato nativo do tema via shortcode [vc_contato_form].
 *
 * Envia diretamente para contato@viniciuscodes.com.br via wp_mail() com Reply-To
 * apontando para o remetente, proteção anti-spam invisível (nonce + honeypot +
 * tempo mínimo + rate limit por IP) e redirecionamento PRG para evitar reenvio.
 *
 * @package ViniciusCodes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Processa o envio do formulário de contato antes de enviar headers HTTP.
 */
add_action(
	'template_redirect',
	static function (): void {
		if ( 'POST' !== strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
			return;
		}
		if ( empty( $_POST['vc_contato_submit'] ) ) {
			return;
		}

		$redirect_base = is_singular() ? (string) get_permalink( get_queried_object_id() ) : '';
		if ( '' === $redirect_base ) {
			$redirect_base = home_url( '/contato/' );
		}
		$voltar = static function ( string $status ) use ( $redirect_base ): void {
			wp_safe_redirect( add_query_arg( 'contato_status', $status, $redirect_base ) . '#contato-form' );
			exit;
		};

		// 1. Validação de nonce.
		$nonce = isset( $_POST['vc_contato_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['vc_contato_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'vc_contato_enviar' ) ) {
			$voltar( 'erro_seguranca' );
		}

		// 2. Honeypot invisível (se preenchido por bot, finge sucesso sem enviar).
		$hp = isset( $_POST['vc_website_check'] ) ? trim( (string) wp_unslash( $_POST['vc_website_check'] ) ) : '';
		if ( '' !== $hp ) {
			$voltar( 'enviado' );
		}

		// 3. Tempo mínimo de preenchimento (evita envio instantâneo de bots).
		$ts = isset( $_POST['vc_contato_ts'] ) ? (int) $_POST['vc_contato_ts'] : 0;
		if ( $ts <= 0 || ( time() - $ts ) < 3 ) {
			$voltar( 'erro_campos' );
		}

		// 4. Rate limit leve por IP (máx. 3 envios a cada 15 minutos).
		$ip        = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$rate_key  = 'vc_contato_rl_' . md5( $ip );
		$tentativa = (int) get_transient( $rate_key );
		if ( $tentativa >= 3 ) {
			$voltar( 'erro_limite' );
		}

		// 5. Sanitização e validação dos campos.
		$nome     = isset( $_POST['vc_nome'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['vc_nome'] ) ) : '';
		$email    = isset( $_POST['vc_email'] ) ? sanitize_email( wp_unslash( (string) $_POST['vc_email'] ) ) : '';
		$assunto  = isset( $_POST['vc_assunto'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['vc_assunto'] ) ) : '';
		$mensagem = isset( $_POST['vc_mensagem'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['vc_mensagem'] ) ) : '';

		if ( '' === $nome || ! is_email( $email ) || '' === $mensagem ) {
			$voltar( 'erro_campos' );
		}

		// Protege contra header injection no nome/assunto.
		$nome_limpo    = str_replace( array( "\r", "\n" ), '', $nome );
		$assunto_limpo = str_replace( array( "\r", "\n" ), '', $assunto );
		$email_subject = '' !== $assunto_limpo
			? sprintf( '[Contato] %s — %s', $assunto_limpo, $nome_limpo )
			: sprintf( '[Contato] Nova mensagem de %s', $nome_limpo );

		$corpo_html = '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>' . esc_html( $email_subject ) . '</title><style>'
			. 'body{margin:0;padding:0;background-color:#f9f9f8;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;color:#242424;}'
			. '.email-container{max-width:580px;margin:30px auto;background:#fff;border:1px solid #eee;border-radius:8px;overflow:hidden;}'
			. '.email-header{padding:20px 32px;border-bottom:1px solid #f0f0f0;}'
			. '.email-brand{font-size:15px;font-weight:700;color:#242424;text-decoration:none;}'
			. '.email-body{padding:32px;}'
			. '.email-label{font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#737373;margin-bottom:8px;}'
			. '.email-title{font-size:20px;line-height:1.3;font-weight:700;color:#242424;margin:0 0 18px 0;}'
			. '.email-meta{margin:0 0 18px 0;font-size:14px;line-height:1.6;color:#555;}'
			. '.email-msg{margin:0;padding:16px;background:#f4f9f6;border-left:3px solid #478c67;border-radius:4px;font-size:15px;line-height:1.65;color:#242424;}'
			. '.email-footer{padding:20px 32px;background:#fafafa;border-top:1px solid #f0f0f0;font-size:12px;color:#777;}'
			. '</style></head><body><div class="email-container">'
			. '<div class="email-header"><a class="email-brand" href="' . esc_url( home_url( '/' ) ) . '">Vinicius Codes</a></div>'
			. '<div class="email-body">'
			. '<div class="email-label">Mensagem pelo formulário de contato</div>'
			. '<h1 class="email-title">' . esc_html( '' !== $assunto_limpo ? $assunto_limpo : 'Nova mensagem de ' . $nome_limpo ) . '</h1>'
			. '<p class="email-meta"><strong>Nome:</strong> ' . esc_html( $nome_limpo ) . '<br><strong>E-mail:</strong> <a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a></p>'
			. '<div class="email-msg">' . nl2br( esc_html( $mensagem ) ) . '</div>'
			. '</div>'
			. '<div class="email-footer">Enviado por viniciuscodes.com.br/contato/ &middot; Basta responder este e-mail para falar direto com ' . esc_html( $nome_limpo ) . '.</div>'
			. '</div></body></html>';

		$nome_reply = trim( str_replace( array( '"', '<', '>', ',', "\r", "\n" ), '', $nome_limpo ) );
		$headers    = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: Vinicius Codes <contato@viniciuscodes.com.br>',
			'Reply-To: ' . ( '' !== $nome_reply ? $nome_reply . ' <' . $email . '>' : $email ),
		);

		$enviado = wp_mail( 'contato@viniciuscodes.com.br', $email_subject, $corpo_html, $headers );

		if ( $enviado ) {
			set_transient( $rate_key, $tentativa + 1, 15 * MINUTE_IN_SECONDS );
			$voltar( 'enviado' );
		}

		$voltar( 'erro_envio' );
	}
);

/**
 * Shortcode [vc_contato_form] — renderiza o formulário minimalista de contato.
 */
add_shortcode(
	'vc_contato_form',
	static function (): string {
		$status = isset( $_GET['contato_status'] ) ? sanitize_key( wp_unslash( (string) $_GET['contato_status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$feedback = '';
		if ( 'enviado' === $status ) {
			$feedback = '<p class="vc-contact-notice vc-contact-notice--ok" role="status">mensagem enviada! obrigado pelo contato, respondo assim que possível.</p>';
		} elseif ( 'erro_campos' === $status ) {
			$feedback = '<p class="vc-contact-notice vc-contact-notice--err" role="alert">por favor, preencha seu nome, um e-mail válido e a mensagem.</p>';
		} elseif ( 'erro_limite' === $status ) {
			$feedback = '<p class="vc-contact-notice vc-contact-notice--err" role="alert">muitas mensagens enviadas em sequência. aguarde alguns minutos ou escreva direto para contato@viniciuscodes.com.br.</p>';
		} elseif ( 'erro_seguranca' === $status || 'erro_envio' === $status ) {
			$feedback = '<p class="vc-contact-notice vc-contact-notice--err" role="alert">não foi possível enviar agora. tente novamente ou escreva direto para contato@viniciuscodes.com.br.</p>';
		}

		$action_url = get_permalink();
		if ( ! is_string( $action_url ) || '' === $action_url ) {
			$action_url = home_url( '/contato/' );
		}

		ob_start();
		?>
		<section id="contato-form" class="vc-contact-form-wrap" aria-label="formulário de contato">
			<?php echo $feedback; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

			<form class="vc-contact-form" method="post" action="<?php echo esc_url( $action_url . '#contato-form' ); ?>">
				<?php wp_nonce_field( 'vc_contato_enviar', 'vc_contato_nonce' ); ?>
				<input type="hidden" name="vc_contato_ts" value="<?php echo (int) time(); ?>" />

				<div class="vc-hp-field" aria-hidden="true">
					<label for="vc_website_check">não preencha este campo</label>
					<input type="text" id="vc_website_check" name="vc_website_check" tabindex="-1" autocomplete="off" />
				</div>

				<div class="vc-contact-form__row">
					<div class="vc-contact-form__field">
						<label for="vc_nome">nome <span class="required" aria-hidden="true">*</span></label>
						<input type="text" id="vc_nome" name="vc_nome" required aria-required="true" autocomplete="name" />
					</div>

					<div class="vc-contact-form__field">
						<label for="vc_email">e-mail <span class="required" aria-hidden="true">*</span></label>
						<input type="email" id="vc_email" name="vc_email" required aria-required="true" autocomplete="email" />
					</div>
				</div>

				<div class="vc-contact-form__field">
					<label for="vc_assunto">assunto <span class="vc-contact-form__hint">(opcional)</span></label>
					<input type="text" id="vc_assunto" name="vc_assunto" />
				</div>

				<div class="vc-contact-form__field">
					<label for="vc_mensagem">mensagem <span class="required" aria-hidden="true">*</span></label>
					<textarea id="vc_mensagem" name="vc_mensagem" rows="5" required aria-required="true"></textarea>
				</div>

				<div class="vc-contact-form__actions">
					<button type="submit" name="vc_contato_submit" value="1" class="vc-contact-form__submit">enviar mensagem</button>
					<span class="vc-contact-form__privacy">usado apenas para te responder (<a href="<?php echo esc_url( home_url( '/privacidade/' ) ); ?>">privacidade</a>).</span>
				</div>
			</form>
		</section>
		<?php
		return (string) ob_get_clean();
	}
);
