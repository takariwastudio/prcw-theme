<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Declara soporte nativo de WooCommerce en el theme y limpia elementos de tienda pública
 * (ya que los usuarios van directo al producto, carrito o checkout, sin catálogo /shop/).
 */
function prcw_woocommerce_setup() {
    add_theme_support( 'woocommerce' );
    add_theme_support( 'wc-product-gallery-zoom' );
    add_theme_support( 'wc-product-gallery-lightbox' );
    add_theme_support( 'wc-product-gallery-slider' );
}
add_action( 'after_setup_theme', 'prcw_woocommerce_setup' );

/**
 * Quita breadcrumbs hacia /shop/ y productos relacionados en la ficha individual.
 */
function prcw_clean_single_product_layout() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }
    remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );
    remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );
}
add_action( 'wp', 'prcw_clean_single_product_layout' );

/**
 * Evita que WooCommerce reemplace /checkout/order-received/ con su plantilla sin header/footer
 * (order-confirmation), manteniendo siempre page-checkout.html con Header y Footer PRCW.
 */
function prcw_use_checkout_page_template_for_endpoints( $templates ) {
    if ( is_array( $templates ) ) {
        $templates = array_values( array_diff( $templates, array( 'order-confirmation' ) ) );
    }
    return $templates;
}
add_filter( 'page_template_hierarchy', 'prcw_use_checkout_page_template_for_endpoints', 100 );

/**
 * Como no existe tienda pública (/shop/), el botón de carrito vacío vuelve al inicio.
 */
function prcw_return_to_home_url() {
    return home_url( '/' );
}
add_filter( 'woocommerce_return_to_shop_redirect', 'prcw_return_to_home_url' );

function prcw_return_to_home_text() {
    return __( 'BACK TO HOME', 'prcw-theme' );
}
add_filter( 'woocommerce_return_to_shop_text', 'prcw_return_to_home_text' );

/**
 * Encola los estilos PRCW para Cart, Checkout, Single Product, Order Received y Failed.
 */
function prcw_enqueue_woocommerce_styles() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        return;
    }

    $deps = array();
    foreach ( array( 'woocommerce-general', 'woocommerce-layout', 'woocommerce-smallscreen', 'woocommerce-blocktheme' ) as $handle ) {
        if ( wp_style_is( $handle, 'registered' ) || wp_style_is( $handle, 'enqueued' ) ) {
            $deps[] = $handle;
        }
    }

    wp_enqueue_style(
        'prcw-woocommerce',
        PRCW_THEME_URI . '/assets/css/woocommerce.css',
        $deps,
        PRCW_THEME_VERSION
    );
}
add_action( 'wp_enqueue_scripts', 'prcw_enqueue_woocommerce_styles', 30 );

/**
 * Adapta dinámicamente el título del bloque PRCW Page Header cuando se está en los
 * endpoints de Checkout: Thank You (order-received), Failed o Complete Payment (order-pay).
 */
function prcw_resolve_dynamic_wc_header_title( $title ) {
    if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
        return $title;
    }

    if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-received' ) ) {
        $order_id = absint( get_query_var( 'order-received' ) );
        $order    = ( $order_id && function_exists( 'wc_get_order' ) ) ? wc_get_order( $order_id ) : false;
        if ( $order && method_exists( $order, 'has_status' ) && $order->has_status( 'failed' ) ) {
            return __( 'PAYMENT FAILED', 'prcw-theme' );
        }
        return __( 'THANK YOU!', 'prcw-theme' );
    }

    if ( function_exists( 'is_wc_endpoint_url' ) && is_wc_endpoint_url( 'order-pay' ) ) {
        return __( 'COMPLETE PAYMENT', 'prcw-theme' );
    }

    return $title;
}

/**
 * Cambia el texto del botón "Add to cart" a "Add Donation"
 * solo para el producto de Tip Jar configurado en PRCW Settings (fallback: 327)
 */
function prcw_tip_jar_button_text( $text, $product ) {
    if ( ! class_exists( 'WooCommerce' ) || ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
        return $text;
    }

    $tip_jar_product_id = function_exists( 'prcw_get_tip_jar_product_id' ) ? prcw_get_tip_jar_product_id() : 95582;
    if ( $tip_jar_product_id > 0 && (int) $product->get_id() === $tip_jar_product_id ) {
        return __( 'ADD DONATION', 'prcw-theme' );
    }

    return $text;
}
add_filter( 'woocommerce_product_single_add_to_cart_text', 'prcw_tip_jar_button_text', 10, 2 );
add_filter( 'woocommerce_product_add_to_cart_text', 'prcw_tip_jar_button_text', 10, 2 );
