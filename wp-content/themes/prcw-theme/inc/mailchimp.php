<?php
/**
 * Integración nativa y opcional con Mailchimp Marketing API v3 para el formulario
 * de Newsletter en Contact Form 7 (campos: nl-email, nl-first-name, nl-last-name).
 *
 * Si las credenciales aún no están configuradas en PRCW Settings (o wp-config.php),
 * el formulario CF7 sigue funcionando normalmente por correo sin arrojar errores.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function prcw_get_mailchimp_api_key() {
    if ( defined( 'PRCW_MAILCHIMP_API_KEY' ) && PRCW_MAILCHIMP_API_KEY ) {
        return trim( (string) PRCW_MAILCHIMP_API_KEY );
    }
    if ( function_exists( 'get_field' ) ) {
        $val = get_field( 'mailchimp_api_key', 'option' );
        if ( is_string( $val ) && '' !== trim( $val ) ) {
            return trim( $val );
        }
    }
    $raw = get_option( 'options_mailchimp_api_key' );
    return is_string( $raw ) ? trim( $raw ) : '';
}

function prcw_get_mailchimp_list_id() {
    if ( defined( 'PRCW_MAILCHIMP_LIST_ID' ) && PRCW_MAILCHIMP_LIST_ID ) {
        return trim( (string) PRCW_MAILCHIMP_LIST_ID );
    }
    if ( function_exists( 'get_field' ) ) {
        $val = get_field( 'mailchimp_list_id', 'option' );
        if ( is_string( $val ) && '' !== trim( $val ) ) {
            return trim( $val );
        }
    }
    $raw = get_option( 'options_mailchimp_list_id' );
    return is_string( $raw ) ? trim( $raw ) : '';
}

function prcw_is_mailchimp_double_optin() {
    if ( function_exists( 'get_field' ) ) {
        return (bool) get_field( 'mailchimp_double_optin', 'option' );
    }
    return (bool) get_option( 'options_mailchimp_double_optin' );
}

/**
 * Sincroniza el suscriptor en Mailchimp tras enviarse exitosamente un CF7 con `nl-email`.
 */
function prcw_sync_cf7_newsletter_to_mailchimp( $contact_form ) {
    if ( ! class_exists( 'WPCF7_Submission' ) ) {
        return;
    }

    $submission = WPCF7_Submission::get_instance();
    if ( ! $submission ) {
        return;
    }

    $data = $submission->get_posted_data();
    if ( ! is_array( $data ) || empty( $data['nl-email'] ) ) {
        return; // No es el formulario de Newsletter
    }

    $api_key = prcw_get_mailchimp_api_key();
    $list_id = prcw_get_mailchimp_list_id();

    // Opcional: si aún no hay credenciales configuradas, salir silenciosamente
    if ( '' === $api_key || '' === $list_id || false === strpos( $api_key, '-' ) ) {
        return;
    }

    $email = sanitize_email( (string) $data['nl-email'] );
    if ( ! is_email( $email ) ) {
        return;
    }

    $first_name = isset( $data['nl-first-name'] ) ? sanitize_text_field( (string) $data['nl-first-name'] ) : '';
    $last_name  = isset( $data['nl-last-name'] ) ? sanitize_text_field( (string) $data['nl-last-name'] ) : '';

    $parts = explode( '-', $api_key );
    $dc    = preg_replace( '/[^a-z0-9]/i', '', (string) end( $parts ) );
    if ( '' === $dc ) {
        return;
    }

    $subscriber_hash = md5( strtolower( $email ) );
    $endpoint        = sprintf(
        'https://%s.api.mailchimp.com/3.0/lists/%s/members/%s',
        $dc,
        rawurlencode( $list_id ),
        $subscriber_hash
    );

    $status_if_new = prcw_is_mailchimp_double_optin() ? 'pending' : 'subscribed';

    $payload = array(
        'email_address' => $email,
        'status_if_new' => $status_if_new,
        'merge_fields'  => array(
            'FNAME' => $first_name,
            'LNAME' => $last_name,
        ),
    );

    $response = wp_remote_request(
        $endpoint,
        array(
            'method'  => 'PUT',
            'timeout' => 8,
            'headers' => array(
                'Authorization' => 'Basic ' . base64_encode( 'prcw:' . $api_key ),
                'Content-Type'  => 'application/json',
            ),
            'body'    => wp_json_encode( $payload ),
        )
    );

    if ( defined( 'WP_DEBUG' ) && WP_DEBUG && is_wp_error( $response ) ) {
        error_log( 'PRCW Mailchimp sync error: ' . $response->get_error_message() );
    }
}
add_action( 'wpcf7_mail_sent', 'prcw_sync_cf7_newsletter_to_mailchimp' );
