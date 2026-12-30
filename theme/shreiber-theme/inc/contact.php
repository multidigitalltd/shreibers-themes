<?php
/**
 * Forms: the contact form in the footer, and forms inside pages by [shreiber_form].
 *
 * Pages are fully cached, so the script fetches a fresh token before sending. Without
 * JavaScript the form posts to admin-post.php. Messages are emailed and not stored.
 *
 * @package Shreiber
 */

defined( 'ABSPATH' ) || exit;

const SHREIBER_CONTACT_ACTION = 'shreiber_contact';

/**
 * Kinds of forms. Every form also has a message and a consent.
 *
 * @return array<string, array{title: string, subject: string, fields: array<string, array{0: string, 1: string, 2: string}>, required: string[]}>
 */
function shreiber_forms(): array {
	$fields = array(
		'name'  => array( __( 'שם', 'shreiber-theme' ), 'text', 'name' ),
		'email' => array( __( 'מייל', 'shreiber-theme' ), 'email', 'email' ),
		'phone' => array( __( 'טלפון', 'shreiber-theme' ), 'tel', 'tel' ),
	);
	return array(
		'contact' => array(
			'title'    => __( 'יצירת קשר', 'shreiber-theme' ),
			'subject'  => __( 'פנייה חדשה מהאתר', 'shreiber-theme' ),
			'fields'   => $fields,
			'required' => array( 'name' ),
		),
		'cancel'  => array(
			'title'    => __( 'ביטול עסקה', 'shreiber-theme' ),
			'subject'  => __( 'בקשה לביטול עסקה', 'shreiber-theme' ),
			'fields'   => array(
				'phone' => array( __( 'טלפון שאיתו בוצעה ההזמנה', 'shreiber-theme' ), 'tel', 'tel' ),
				'order' => array( __( 'מספר הזמנה', 'shreiber-theme' ), 'text', 'off' ),
			) + $fields,
			'required' => array( 'name', 'email', 'phone', 'order' ),
		),
	);
}

/**
 * Status messages.
 *
 * @return array<string, string>
 */
function shreiber_contact_messages(): array {
	return array(
		'sent'    => __( 'תודה, ההודעה נשלחה.', 'shreiber-theme' ),
		'invalid' => __( 'יש למלא את כל שדות החובה, עם מייל או טלפון תקין, ולאשר את מדיניות הפרטיות.', 'shreiber-theme' ),
		'limited' => __( 'נשלחו יותר מדי הודעות. אפשר לנסות שוב בעוד כמה דקות.', 'shreiber-theme' ),
		'expired' => __( 'העמוד היה פתוח זמן רב. אפשר לשלוח שוב.', 'shreiber-theme' ),
		'error'   => __( 'ההודעה לא נשלחה. אפשר לנסות שוב או להתקשר אלינו.', 'shreiber-theme' ),
		'sending' => __( 'שולח…', 'shreiber-theme' ),
	);
}

/**
 * Register the token and submit routes. Both are public: the form is for anonymous visitors.
 */
function shreiber_contact_routes(): void {
	register_rest_route(
		'shreiber/v1',
		'/contact',
		array(
			array(
				'methods'             => WP_REST_Server::READABLE,
				'permission_callback' => '__return_true',
				'callback'            => static fn() => shreiber_contact_response( array( 'token' => wp_create_nonce( SHREIBER_CONTACT_ACTION ) ) ),
			),
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'permission_callback' => static fn( WP_REST_Request $request ) => is_string( $request['token'] ) && wp_verify_nonce( $request['token'], SHREIBER_CONTACT_ACTION ),
				'callback'            => static fn( WP_REST_Request $request ) => shreiber_contact_response( array( 'status' => shreiber_contact_process( $request->get_params() ) ) ),
			),
		)
	);
}
add_action( 'rest_api_init', 'shreiber_contact_routes' );

/**
 * REST response that no cache may keep.
 *
 * @param array<string, string> $data Response data.
 */
function shreiber_contact_response( array $data ): WP_REST_Response {
	return new WP_REST_Response( $data, 200, array( 'Cache-Control' => 'no-store, private' ) );
}

/**
 * Submission without JavaScript.
 */
function shreiber_contact_post(): void {
	$token  = isset( $_POST['token'] ) ? sanitize_key( $_POST['token'] ) : '';
	$status = 'expired';
	if ( wp_verify_nonce( $token, SHREIBER_CONTACT_ACTION ) ) {
		$status = shreiber_contact_process( wp_unslash( $_POST ) );
	}
	$back = wp_get_referer();
	wp_safe_redirect( add_query_arg( 'contact', $status, $back ? $back : home_url( '/' ) ) . '#contact' );
	exit;
}
add_action( 'admin_post_' . SHREIBER_CONTACT_ACTION, 'shreiber_contact_post' );
add_action( 'admin_post_nopriv_' . SHREIBER_CONTACT_ACTION, 'shreiber_contact_post' );

/**
 * One text field of the submission; anything that is not text counts as empty.
 *
 * @param array<string, mixed> $data Submitted fields.
 * @param string               $key  Field name.
 */
function shreiber_contact_field( array $data, string $key ): string {
	return is_scalar( $data[ $key ] ?? '' ) ? trim( (string) ( $data[ $key ] ?? '' ) ) : '';
}

/**
 * Validate and send one message.
 *
 * @param array<string, mixed> $data Submitted fields, unslashed.
 * @return string Key of shreiber_contact_messages().
 */
function shreiber_contact_process( array $data ): string {
	// Honeypot: only bots fill this field. Report success so they do not retry.
	if ( '' !== shreiber_contact_field( $data, 'company' ) ) {
		return 'sent';
	}
	$name    = mb_substr( sanitize_text_field( shreiber_contact_field( $data, 'name' ) ), 0, 100 );
	$email   = sanitize_email( shreiber_contact_field( $data, 'email' ) );
	$phone   = mb_substr( preg_replace( '/[^0-9+\-\s()]/', '', shreiber_contact_field( $data, 'phone' ) ), 0, 30 );
	$message = mb_substr( sanitize_textarea_field( shreiber_contact_field( $data, 'message' ) ), 0, 2000 );
	$order   = mb_substr( sanitize_text_field( shreiber_contact_field( $data, 'order' ) ), 0, 40 );
	$digits  = strlen( preg_replace( '/\D/', '', $phone ) );
	$forms   = shreiber_forms();
	$form    = $forms[ shreiber_contact_field( $data, 'form' ) ] ?? $forms['contact'];

	foreach ( $form['required'] as $key ) {
		if ( '' === compact( 'name', 'email', 'phone', 'order' )[ $key ] ) {
			return 'invalid';
		}
	}
	if ( '' === shreiber_contact_field( $data, 'consent' ) || ( ! is_email( $email ) && $digits < 9 ) ) {
		return 'invalid';
	}
	if ( ! shreiber_contact_within_limit() ) {
		return 'limited';
	}

	$to      = sanitize_email( shreiber_option( 'contact_recipient' ) );
	$headers = is_email( $email ) ? array( 'Reply-To: ' . $email ) : array();
	$body    = sprintf(
		/* translators: 1: name, 2: email, 3: phone, 4: message. */
		__( "שם: %1\$s\nמייל: %2\$s\nטלפון: %3\$s\n\n%4\$s", 'shreiber-theme' ),
		$name,
		$email,
		$phone,
		$message
	);
	if ( '' !== $order ) {
		/* translators: %s: order number. */
		$body = sprintf( __( 'מספר הזמנה: %s', 'shreiber-theme' ), $order ) . "\n" . $body;
	}

	/**
	 * Fires before a contact message is emailed, for example to pass it to Flashy.
	 *
	 * @param array $lead Sanitized fields.
	 */
	do_action( 'shreiber_contact_submitted', compact( 'name', 'email', 'phone', 'message', 'order' ) );

	$sent = wp_mail( $to ? $to : get_option( 'admin_email' ), $form['subject'], $body, $headers );
	return $sent ? 'sent' : 'error';
}

/**
 * Count this message: up to 5 per visitor in 10 minutes and 60 per hour for the whole site.
 */
function shreiber_contact_within_limit(): bool {
	$ip     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$limits = array(
		'shreiber_cf_' . substr( wp_hash( $ip ), 0, 20 ) => array( 5, 10 * MINUTE_IN_SECONDS ),
		'shreiber_cf_all_' . gmdate( 'YmdH' )            => array( 60, HOUR_IN_SECONDS ),
	);
	foreach ( $limits as $key => $limit ) {
		if ( (int) get_transient( $key ) >= $limit[0] ) {
			return false;
		}
	}
	foreach ( $limits as $key => $limit ) {
		set_transient( $key, (int) get_transient( $key ) + 1, $limit[1] );
	}
	return true;
}

/**
 * Print a form.
 *
 * @param string $type Kind of form.
 * @param string $id   ID of the form on the page.
 */
function shreiber_contact_form( string $type = 'contact', string $id = 'contact' ): void {
	$forms    = shreiber_forms();
	$type     = isset( $forms[ $type ] ) ? $type : 'contact';
	$form     = $forms[ $type ];
	$messages = shreiber_contact_messages();
	$status   = isset( $_GET['contact'] ) ? sanitize_key( $_GET['contact'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
	$privacy  = get_privacy_policy_url();
	?>
	<form class="contact-form" id="<?php echo esc_attr( $id ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
		data-endpoint="<?php echo esc_url( rest_url( 'shreiber/v1/contact' ) ); ?>" data-messages="<?php echo esc_attr( wp_json_encode( $messages ) ); ?>">
		<h2 class="contact-form__title"><?php shreiber_icon( 'chat', 32 ); ?> <?php echo esc_html( $form['title'] ); ?></h2>
		<input type="hidden" name="action" value="<?php echo esc_attr( SHREIBER_CONTACT_ACTION ); ?>">
		<input type="hidden" name="form" value="<?php echo esc_attr( $type ); ?>">
		<input type="hidden" name="token" value="<?php echo esc_attr( wp_create_nonce( SHREIBER_CONTACT_ACTION ) ); ?>">
		<div hidden><label><?php esc_html_e( 'נא להשאיר ריק', 'shreiber-theme' ); ?> <input type="text" name="company" tabindex="-1" autocomplete="off"></label></div>
		<?php foreach ( $form['fields'] as $key => $field ) : ?>
			<label class="screen-reader-text" for="<?php echo esc_attr( "{$id}-{$key}" ); ?>"><?php echo esc_html( $field[0] ); ?></label>
			<input class="contact-form__input" id="<?php echo esc_attr( "{$id}-{$key}" ); ?>" type="<?php echo esc_attr( $field[1] ); ?>" name="<?php echo esc_attr( $key ); ?>" autocomplete="<?php echo esc_attr( $field[2] ); ?>" placeholder="<?php echo esc_attr( $field[0] ); ?>" maxlength="100"<?php echo in_array( $key, $form['required'], true ) ? ' required' : ''; ?>>
		<?php endforeach; ?>
		<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>-message"><?php esc_html_e( 'כמה מילים', 'shreiber-theme' ); ?></label>
		<textarea class="contact-form__input" id="<?php echo esc_attr( $id ); ?>-message" name="message" rows="3" maxlength="2000" placeholder="<?php esc_attr_e( 'כמה מילים', 'shreiber-theme' ); ?>"></textarea>
		<p class="contact-form__consent">
			<input type="checkbox" id="<?php echo esc_attr( $id ); ?>-consent" name="consent" value="1" required>
			<label for="<?php echo esc_attr( $id ); ?>-consent">
				<?php esc_html_e( 'קראתי ואני מאשר/ת את', 'shreiber-theme' ); ?>
				<a href="<?php echo esc_url( $privacy ? $privacy : home_url( '/מדיניות-פרטיות/' ) ); ?>"><?php esc_html_e( 'מדיניות הפרטיות', 'shreiber-theme' ); ?></a>
				<?php esc_html_e( 'של האתר', 'shreiber-theme' ); ?>
			</label>
		</p>
		<button class="contact-form__submit" type="submit"><?php esc_html_e( 'שליחה', 'shreiber-theme' ); ?></button>
		<p class="contact-form__status" role="status"><?php echo esc_html( $messages[ $status ] ?? '' ); ?></p>
	</form>
	<?php
}

/**
 * Form inside a page: [shreiber_form type="contact"] or [shreiber_form type="cancel"].
 *
 * @param array|string $atts Attributes.
 */
function shreiber_form_shortcode( $atts ): string {
	static $count = 0;
	ob_start();
	shreiber_contact_form( sanitize_key( ( (array) $atts )['type'] ?? 'contact' ), 'page-form-' . ( ++$count ) );
	return (string) ob_get_clean();
}
add_shortcode( 'shreiber_form', 'shreiber_form_shortcode' );
