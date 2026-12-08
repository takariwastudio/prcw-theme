<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Theme setup
 */
function prcw_theme_setup() {
    // Soporte para bloques y FSE
    add_theme_support( 'wp-block-styles' );
    add_theme_support( 'editor-styles' );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'align-wide' );

    // Logo personalizable
    add_theme_support( 'custom-logo', array(
        'height'      => 100,
        'width'       => 300,
        'flex-height' => true,
        'flex-width'  => true,
    ) );

    // Traducciones
    load_theme_textdomain( 'prcw-theme', PRCW_THEME_DIR . '/languages' );
}
add_action( 'after_setup_theme', 'prcw_theme_setup' );

/**
 * Carga las fuentes locales (Futura PT / Futura PT Condensed)
 */
function prcw_enqueue_fonts() {
    wp_enqueue_style(
        'prcw-fonts',
        PRCW_THEME_URI . '/assets/fonts/fonts.css',
        array(),
        PRCW_THEME_VERSION
    );
}
add_action( 'wp_enqueue_scripts', 'prcw_enqueue_fonts' );
add_action( 'enqueue_block_editor_assets', 'prcw_enqueue_fonts' ); // para que se vea igual en el editor

function prcw_enqueue_header_styles() {
    wp_enqueue_style(
        'prcw-header',
        PRCW_THEME_URI . '/assets/css/header.css',
        array(),
        PRCW_THEME_VERSION
    );
}
add_action( 'wp_enqueue_scripts', 'prcw_enqueue_header_styles' );

/**
 * WooCommerce auto-inserta el bloque "Mi Cuenta" después del bloque Navigation
 * en temas FSE (Block Hooks). Lo desactivamos porque no está en el diseño
 * y ya manejamos el carrito manualmente en el header.
 */
function prcw_remove_customer_account_hook( $hooked_block_types, $relative_position, $anchor_block, $context ) {
    if ( 'core/navigation' === $anchor_block && 'after' === $relative_position ) {
        $hooked_block_types = array_diff( $hooked_block_types, array( 'woocommerce/customer-account' ) );
    }
    return $hooked_block_types;
}
add_filter( 'hooked_block_types', 'prcw_remove_customer_account_hook', 10, 4 );

/**
 * Sistema global de animación al hacer scroll — aplica automáticamente
 * a CUALQUIER bloque prcw/* (sin tocar cada render.php individualmente).
 */
function prcw_enqueue_scroll_animations() {
    wp_enqueue_style(
        'prcw-animations',
        PRCW_THEME_URI . '/assets/css/animations.css',
        array(),
        PRCW_THEME_VERSION
    );

    wp_enqueue_script(
        'prcw-scroll-animations',
        PRCW_THEME_URI . '/assets/js/scroll-animations.js',
        array(),
        PRCW_THEME_VERSION,
        true
    );
}
add_action( 'wp_enqueue_scripts', 'prcw_enqueue_scroll_animations' );

/**
 * Renderiza un formulario de Contact Form 7 de forma segura.
 * Evita warnings si el campo devuelve ID/array y evita imprimir el shortcode crudo si CF7 está inactivo.
 */
function prcw_render_cf7_form( $form ) {
    if ( empty( $form ) || ! shortcode_exists( 'contact-form-7' ) ) {
        return '';
    }

    $form_id = 0;
    if ( is_object( $form ) && isset( $form->ID ) ) {
        $form_id = absint( $form->ID );
    } elseif ( is_array( $form ) && isset( $form['ID'] ) ) {
        $form_id = absint( $form['ID'] );
    } elseif ( is_numeric( $form ) ) {
        $form_id = absint( $form );
    }

    if ( ! $form_id ) {
        return '';
    }

    return do_shortcode( sprintf( '[contact-form-7 id="%d"]', $form_id ) );
}

/**
 * Aviso informativo en WP Admin si faltan plugins requeridos por el theme.
 */
function prcw_missing_dependencies_admin_notice() {
    if ( ! current_user_can( 'activate_plugins' ) ) {
        return;
    }

    $missing = array();

    if ( ! function_exists( 'get_field' ) || ! function_exists( 'acf_register_block_type' ) ) {
        $missing[] = 'Advanced Custom Fields PRO';
    }
    if ( ! class_exists( 'WooCommerce' ) ) {
        $missing[] = 'WooCommerce';
    }
    if ( ! class_exists( 'WPCF7' ) && ! shortcode_exists( 'contact-form-7' ) ) {
        $missing[] = 'Contact Form 7';
    }

    if ( empty( $missing ) ) {
        return;
    }

    printf(
        '<div class="notice notice-warning"><p><strong>PRCW Theme:</strong> %s <code>%s</code>.</p></div>',
        esc_html__( 'Para el funcionamiento completo del sitio activa:', 'prcw-theme' ),
        esc_html( implode( ', ', $missing ) )
    );
}
add_action( 'admin_notices', 'prcw_missing_dependencies_admin_notice' );

/**
 * Purga automáticamente cachés de WordPress / SiteGround / plugins de caché
 * la primera vez que se ejecuta una nueva versión del theme.
 */
function prcw_maybe_purge_caches_on_version_change() {
    if ( get_option( 'prcw_flushed_version' ) === PRCW_THEME_VERSION ) {
        return;
    }

    update_option( 'prcw_flushed_version', PRCW_THEME_VERSION, true );

    if ( function_exists( 'wp_clean_themes_cache' ) ) {
        wp_clean_themes_cache();
    }
    if ( function_exists( 'wp_cache_flush' ) ) {
        wp_cache_flush();
    }
    if ( function_exists( 'sg_cachepress_purge_everything' ) ) {
        sg_cachepress_purge_everything();
    } elseif ( function_exists( 'sg_cachepress_purge_cache' ) ) {
        sg_cachepress_purge_cache();
    }
}
add_action( 'init', 'prcw_maybe_purge_caches_on_version_change', 20 );

/**
 * Genera un texto alt descriptivo y limpio cuando una imagen no tiene atributo alt manual.
 */
function prcw_resolve_image_alt( $image, $fallback = 'Puerto Rico Cocktail Week' ) {
    $att_id = 0;
    $url    = '';

    if ( is_array( $image ) ) {
        if ( ! empty( $image['alt'] ) && is_string( $image['alt'] ) && '' !== trim( $image['alt'] ) ) {
            return trim( $image['alt'] );
        }
        if ( ! empty( $image['ID'] ) ) {
            $att_id = absint( $image['ID'] );
        } elseif ( ! empty( $image['id'] ) ) {
            $att_id = absint( $image['id'] );
        }
        if ( ! empty( $image['title'] ) && is_string( $image['title'] ) && '' !== trim( $image['title'] ) ) {
            $clean_title = trim( preg_replace( '/[-_]+/', ' ', $image['title'] ) );
            if ( '' !== $clean_title ) {
                return ucwords( $clean_title );
            }
        }
        if ( ! empty( $image['url'] ) ) {
            $url = (string) $image['url'];
        }
    } elseif ( is_numeric( $image ) ) {
        $att_id = absint( $image );
    } elseif ( is_string( $image ) ) {
        $url = $image;
    }

    if ( $att_id > 0 ) {
        $meta_alt = trim( (string) get_post_meta( $att_id, '_wp_attachment_image_alt', true ) );
        if ( '' !== $meta_alt ) {
            return $meta_alt;
        }
        $post_title = trim( (string) get_the_title( $att_id ) );
        if ( '' !== $post_title ) {
            $clean_title = trim( preg_replace( '/[-_]+/', ' ', $post_title ) );
            if ( '' !== $clean_title ) {
                return ucwords( $clean_title );
            }
        }
    }

    if ( '' !== $url ) {
        $path = wp_parse_url( $url, PHP_URL_PATH );
        if ( $path ) {
            $base  = pathinfo( $path, PATHINFO_FILENAME );
            $clean = trim( preg_replace( '/[-_]+/', ' ', preg_replace( '/-\d+x\d+$/', '', $base ) ) );
            if ( '' !== $clean ) {
                return ucwords( $clean );
            }
        }
    }

    return $fallback;
}

/**
 * Asegura que ninguna imagen generada por WordPress (logo, productos, bloques) quede con alt vacío.
 */
add_filter( 'wp_get_attachment_image_attributes', function ( $attr, $attachment ) {
    if ( empty( $attr['alt'] ) || '' === trim( (string) $attr['alt'] ) ) {
        $att_id      = ( $attachment instanceof WP_Post ) ? $attachment->ID : 0;
        $attr['alt'] = prcw_resolve_image_alt( $att_id, 'Puerto Rico Cocktail Week' );
    }
    return $attr;
}, 20, 2 );

/**
 * Renderiza una imagen de ACF usando wp_get_attachment_image() para aprovechar
 * srcset, sizes, tamaños optimizados (evitando descargar originales pesados de varios MB)
 * y atributos de prioridad (fetchpriority / loading / decoding).
 */
function prcw_render_acf_image( $image, $size = '1536x1536', $attrs = array(), $fallback_url = '' ) {
    $att_id = 0;
    $url    = $fallback_url;
    $alt    = isset( $attrs['alt'] ) ? trim( (string) $attrs['alt'] ) : '';

    if ( is_array( $image ) ) {
        if ( ! empty( $image['ID'] ) ) {
            $att_id = absint( $image['ID'] );
        } elseif ( ! empty( $image['id'] ) ) {
            $att_id = absint( $image['id'] );
        }
        if ( ! empty( $image['url'] ) ) {
            $url = (string) $image['url'];
        }
        if ( '' === $alt && ! empty( $image['alt'] ) ) {
            $alt = trim( (string) $image['alt'] );
        }
    } elseif ( is_numeric( $image ) ) {
        $att_id = absint( $image );
    } elseif ( is_string( $image ) && '' !== $image ) {
        $url = $image;
    }

    if ( '' === $alt ) {
        $alt = prcw_resolve_image_alt( $image ?: $url, 'Puerto Rico Cocktail Week' );
    }

    $attrs['alt'] = $alt;
    if ( ! isset( $attrs['decoding'] ) ) {
        $attrs['decoding'] = 'async';
    }

    if ( $att_id > 0 ) {
        $html = wp_get_attachment_image( $att_id, $size, false, $attrs );
        if ( $html ) {
            return $html;
        }
    }

    if ( '' === $url ) {
        return '';
    }

    $attr_parts = array( sprintf( 'src="%s"', esc_url( $url ) ) );
    foreach ( $attrs as $key => $val ) {
        if ( null === $val || false === $val ) {
            continue;
        }
        $attr_parts[] = sprintf( '%s="%s"', sanitize_key( $key ), esc_attr( (string) $val ) );
    }

    return '<img ' . implode( ' ', $attr_parts ) . '>';
}

/**
 * Pre-carga (preload + fetchpriority="high") la imagen principal del banner superior (LCP)
 * desde <head> para que páginas como Volunteer Program inicien la descarga de inmediato.
 */
function prcw_preload_lcp_banner_image() {
    if ( is_admin() || ! is_singular() ) {
        return;
    }

    $post = get_queried_object();
    if ( ! ( $post instanceof WP_Post ) || empty( $post->post_content ) ) {
        return;
    }

    $raw_blocks     = parse_blocks( $post->post_content );
    $content_blocks = array();
    foreach ( $raw_blocks as $b ) {
        if ( ! empty( $b['blockName'] ) ) {
            $content_blocks[] = $b;
            if ( count( $content_blocks ) >= 2 ) {
                break;
            }
        }
    }

    if ( empty( $content_blocks ) ) {
        return;
    }

    $preload_att_id = 0;
    $fallback_href  = '';

    foreach ( $content_blocks as $idx => $block ) {
        $name = $block['blockName'];
        $data = $block['attrs']['data'] ?? array();

        if ( 'prcw/page-header' === $name ) {
            $candidate = $data['background_image'] ?? 0;
            if ( is_numeric( $candidate ) && absint( $candidate ) > 0 ) {
                $preload_att_id = absint( $candidate );
                break;
            }
            if ( 0 === $idx ) {
                $fallback_href = PRCW_THEME_URI . '/assets/images/page-header-default.webp';
            }
        } elseif ( 'prcw/hero' === $name ) {
            $candidate = $data['hero_imagen'] ?? 0;
            if ( is_numeric( $candidate ) && absint( $candidate ) > 0 ) {
                $preload_att_id = absint( $candidate );
                break;
            }
        } elseif ( 'prcw/banner-cta' === $name ) {
            $candidate = $data['background_image'] ?? 0;
            if ( is_numeric( $candidate ) && absint( $candidate ) > 0 ) {
                $preload_att_id = absint( $candidate );
                break;
            }
        } elseif ( 'prcw/full-bleed-image' === $name || 'prcw/media-text' === $name ) {
            $candidate = $data['image'] ?? 0;
            if ( is_numeric( $candidate ) && absint( $candidate ) > 0 ) {
                $preload_att_id = absint( $candidate );
                break;
            }
        } elseif ( 'prcw/hero-slider' === $name ) {
            $candidate = $data['slides_0_background_image'] ?? 0;
            if ( is_numeric( $candidate ) && absint( $candidate ) > 0 ) {
                $preload_att_id = absint( $candidate );
                break;
            }
        }
    }

    if ( $preload_att_id > 0 ) {
        $href   = wp_get_attachment_image_url( $preload_att_id, '1536x1536' );
        $srcset = wp_get_attachment_image_srcset( $preload_att_id, '1536x1536' );
        if ( $href ) {
            if ( $srcset ) {
                printf(
                    "<link rel=\"preload\" as=\"image\" href=\"%s\" imagesrcset=\"%s\" imagesizes=\"100vw\" fetchpriority=\"high\">\n",
                    esc_url( $href ),
                    esc_attr( $srcset )
                );
            } else {
                printf(
                    "<link rel=\"preload\" as=\"image\" href=\"%s\" fetchpriority=\"high\">\n",
                    esc_url( $href )
                );
            }
        }
    } elseif ( '' !== $fallback_href ) {
        printf(
            "<link rel=\"preload\" as=\"image\" href=\"%s\" fetchpriority=\"high\">\n",
            esc_url( $fallback_href )
        );
    }
}
add_action( 'wp_head', 'prcw_preload_lcp_banner_image', 2 );
