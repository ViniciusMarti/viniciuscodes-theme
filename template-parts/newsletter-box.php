<?php
/**
 * Caixa discreta e reutilizável de inscrição na newsletter por e-mail.
 *
 * Reaproveita as classes nativas de formulário, botão, aviso e honeypot de
 * `assets/substack-stage2.css` (.vc-contact-form__field, .vc-contact-form__submit,
 * .vc-contact-notice, .vc-contact-form__privacy, .vc-hp-field).
 *
 * Aceita argumentos via get_template_part( 'template-parts/newsletter-box', null, $args ):
 * - 'origem'   (string): 'artigo' | 'meio-artigo' | 'home' | 'arquivo' | 'rodape'
 * - 'variante' (string): 'card' | 'inline' | 'compact' | 'footer'
 * - 'titulo'   (string): título opcional
 * - 'texto'    (string): descrição curta opcional
 *
 * @package ViniciusCodes
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$vc_args     = is_array( $args ?? null ) ? $args : array();
$vc_origem   = isset( $vc_args['origem'] ) ? sanitize_key( (string) $vc_args['origem'] ) : 'artigo';
$vc_variante = isset( $vc_args['variante'] ) ? sanitize_key( (string) $vc_args['variante'] ) : 'card';

$vc_defaults = array(
	'artigo'      => array(
		'titulo' => 'receba os próximos textos por e-mail',
		'texto'  => 'envio único às 7h da manhã, só nos dias em que houver publicação nova. sem spam e com cancelamento em um clique.',
	),
	'meio-artigo' => array(
		'titulo' => 'gostando da leitura?',
		'texto'  => 'receba os próximos textos por e-mail às 7h, só nos dias em que sair algo novo.',
	),
	'home'        => array(
		'titulo' => 'acompanhe o blog por e-mail',
		'texto'  => 'um e-mail às 7h apenas quando sair texto novo. se preferir, também há RSS.',
	),
	'arquivo'     => array(
		'titulo' => 'quer receber os novos textos por e-mail?',
		'texto'  => 'disparo diário às 7h somente quando houver publicação nova, sem algoritmos.',
	),
	'rodape'      => array(
		'titulo' => 'receba novos textos por e-mail',
		'texto'  => 'só quando há publicação nova, às 7h. sem spam.',
	),
);

$vc_padrao = $vc_defaults[ $vc_origem ] ?? $vc_defaults['artigo'];
$vc_titulo = isset( $vc_args['titulo'] ) && '' !== $vc_args['titulo'] ? (string) $vc_args['titulo'] : $vc_padrao['titulo'];
$vc_texto  = isset( $vc_args['texto'] ) && '' !== $vc_args['texto'] ? (string) $vc_args['texto'] : $vc_padrao['texto'];

$vc_nl_status        = isset( $_GET['nl_status'] ) ? sanitize_key( wp_unslash( $_GET['nl_status'] ) ) : '';
$vc_nl_origem        = isset( $_GET['nl_origem'] ) ? sanitize_key( wp_unslash( $_GET['nl_origem'] ) ) : '';
$vc_mostrar_feedback = ( '' !== $vc_nl_status ) && ( '' === $vc_nl_origem || $vc_nl_origem === $vc_origem );

$vc_mensagens = array(
	'aguardando_confirmacao' => array(
		'classe' => 'vc-contact-notice vc-contact-notice--ok',
		'texto'  => 'quase lá! enviamos um link de confirmação para o seu e-mail. abra sua caixa de entrada e clique para ativar.',
	),
	'confirmado'             => array(
		'classe' => 'vc-contact-notice vc-contact-notice--ok',
		'texto'  => 'inscrição confirmada. quando houver texto novo, você receberá às 7h da manhã.',
	),
	'ja_inscrito'            => array(
		'classe' => 'vc-contact-notice vc-contact-notice--ok',
		'texto'  => 'este e-mail já está inscrito e ativo na lista.',
	),
	'cancelado'              => array(
		'classe' => 'vc-contact-notice vc-contact-notice--ok',
		'texto'  => 'sua assinatura foi cancelada com sucesso.',
	),
	'email_invalido'         => array(
		'classe' => 'vc-contact-notice vc-contact-notice--err',
		'texto'  => 'informe um endereço de e-mail válido.',
	),
);

$vc_req_uri    = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( (string) $_SERVER['REQUEST_URI'] ) : '/';
$vc_redirect   = home_url( $vc_req_uri );
$vc_redirect   = remove_query_arg( array( 'nl_status', 'nl_origem' ), $vc_redirect );
$vc_section_id = 'vc-newsletter-' . $vc_origem;
$vc_input_id   = 'vc-nl-email-' . $vc_origem;
$vc_nonce      = wp_create_nonce( 'vc_newsletter_inscrever' );
$vc_classes    = 'vc-nl-box vc-nl-box--' . $vc_variante . ' vc-nl-box--' . $vc_origem;
?>
<aside id="<?php echo esc_attr( $vc_section_id ); ?>" class="<?php echo esc_attr( $vc_classes ); ?>" aria-label="Inscrição na newsletter por e-mail">
	<div class="vc-nl-box__copy">
		<p class="vc-nl-box__title"><?php echo esc_html( $vc_titulo ); ?></p>
		<p class="vc-nl-box__desc"><?php echo esc_html( $vc_texto ); ?></p>
	</div>

	<?php if ( $vc_mostrar_feedback && isset( $vc_mensagens[ $vc_nl_status ] ) ) : ?>
		<p class="<?php echo esc_attr( $vc_mensagens[ $vc_nl_status ]['classe'] ); ?> vc-nl-box__feedback" role="status">
			<?php echo esc_html( $vc_mensagens[ $vc_nl_status ]['texto'] ); ?>
		</p>
	<?php endif; ?>

	<form class="vc-nl-box__form" method="post" action="<?php echo esc_url( home_url( '/assinar/' ) ); ?>">
		<input type="hidden" name="vc_nonce" value="<?php echo esc_attr( $vc_nonce ); ?>">
		<input type="hidden" name="vc_newsletter_action" value="inscrever">
		<input type="hidden" name="vc_origem" value="<?php echo esc_attr( $vc_origem ); ?>">
		<input type="hidden" name="vc_redirect" value="<?php echo esc_url( $vc_redirect . '#' . $vc_section_id ); ?>">

		<div class="vc-hp-field" aria-hidden="true">
			<label for="<?php echo esc_attr( $vc_input_id . '-hp' ); ?>">Não preencha este campo</label>
			<input id="<?php echo esc_attr( $vc_input_id . '-hp' ); ?>" type="text" name="vc_hp" tabindex="-1" autocomplete="off">
		</div>

		<div class="vc-contact-form__field vc-nl-box__field">
			<label for="<?php echo esc_attr( $vc_input_id ); ?>" class="sr-only">Seu endereço de e-mail</label>
			<input
				id="<?php echo esc_attr( $vc_input_id ); ?>"
				type="email"
				name="email"
				placeholder="seu@email.com"
				autocomplete="email"
				inputmode="email"
				required
			>
		</div>
		<button class="vc-contact-form__submit vc-nl-box__submit" type="submit">inscrever</button>
	</form>

	<p class="vc-contact-form__privacy vc-nl-box__alt">
		veja como trato seu e-mail na <a href="<?php echo esc_url( home_url( '/privacidade/' ) ); ?>">página de privacidade</a>.
		<?php if ( 'footer' !== $vc_variante && 'inline' !== $vc_variante ) : ?>
			prefere leitor de feeds? <a href="<?php echo esc_url( home_url( '/assinar/' ) ); ?>">assine por RSS</a>.
		<?php endif; ?>
	</p>
</aside>
