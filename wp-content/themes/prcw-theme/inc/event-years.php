<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

function prcw_register_event_year_cpt() {
    register_post_type( 'prcw_event_year', array(
        'labels' => array(
            'name'          => 'Event Years',
            'singular_name' => 'Event Year',
            'add_new_item'  => 'Add New Event Year',
        ),
        'public'       => true,
        'has_archive'  => false,
        'rewrite'      => array( 'slug' => 'events' ),
        'supports'     => array( 'title', 'thumbnail' ),
        'menu_icon'    => 'dashicons-calendar-alt',
        'show_in_rest' => true,
    ) );
}
add_action( 'init', 'prcw_register_event_year_cpt' );

/**
 * Resuelve un valor de configuración de Cloudinary.
 * Prioridad: constante wp-config.php > ACF option > wp_options > filtro.
 */
function prcw_resolve_cloudinary_option( $field_name, $constant_name, $filter_name, $default = '' ) {
    $value = '';

    if ( $constant_name && defined( $constant_name ) && '' !== (string) constant( $constant_name ) ) {
        $value = (string) constant( $constant_name );
    } elseif ( function_exists( 'get_field' ) ) {
        $acf_val = get_field( $field_name, 'option' );
        if ( null !== $acf_val && '' !== (string) $acf_val ) {
            $value = (string) $acf_val;
        }
    }

    if ( '' === $value ) {
        $raw = get_option( 'options_' . $field_name );
        if ( false !== $raw && '' !== (string) $raw ) {
            $value = (string) $raw;
        }
    }

    if ( '' === $value ) {
        $value = (string) $default;
    }

    return trim( (string) apply_filters( $filter_name, $value ) );
}

/**
 * Devuelve la configuración de Cloudinary (cloud_name, api_key, api_secret, cache_hours).
 */
function prcw_get_cloudinary_config() {
    $cache_hours_raw = prcw_resolve_cloudinary_option(
        'cloudinary_cache_hours',
        'PRCW_CLOUDINARY_CACHE_HOURS',
        'prcw_cloudinary_cache_hours',
        '6'
    );

    return array(
        'cloud_name'  => prcw_resolve_cloudinary_option( 'cloudinary_cloud_name', 'PRCW_CLOUDINARY_CLOUD_NAME', 'prcw_cloudinary_cloud_name' ),
        'api_key'     => prcw_resolve_cloudinary_option( 'cloudinary_api_key', 'PRCW_CLOUDINARY_API_KEY', 'prcw_cloudinary_api_key' ),
        'api_secret'  => prcw_resolve_cloudinary_option( 'cloudinary_api_secret', 'PRCW_CLOUDINARY_API_SECRET', 'prcw_cloudinary_api_secret' ),
        'cache_hours' => max( 0, absint( $cache_hours_raw ) ),
    );
}

/**
 * Inserta transformaciones de Cloudinary en una secure_url devuelta por la API.
 */
function prcw_transform_cloudinary_url( $secure_url, $transformation ) {
    if ( empty( $secure_url ) || empty( $transformation ) ) {
        return $secure_url;
    }

    $needle = '/image/upload/';
    $pos    = strpos( $secure_url, $needle );
    if ( false === $pos ) {
        return $secure_url;
    }

    return substr_replace( $secure_url, $needle . trim( $transformation, '/' ) . '/', $pos, strlen( $needle ) );
}

/**
 * Ejecuta una consulta paginada a la Search API de Cloudinary para una expresión dada.
 */
function prcw_cloudinary_search_resources( $config, $expression, $max_pages = 5 ) {
    $endpoint  = sprintf( 'https://api.cloudinary.com/v1_1/%s/resources/search', rawurlencode( $config['cloud_name'] ) );
    $auth      = 'Basic ' . base64_encode( $config['api_key'] . ':' . $config['api_secret'] );
    $resources = array();
    $cursor    = null;

    for ( $page = 0; $page < $max_pages; $page++ ) {
        $payload = array(
            'expression'  => $expression,
            'sort_by'     => array( array( 'created_at' => 'desc' ) ),
            'max_results' => 500,
        );

        if ( $cursor ) {
            $payload['next_cursor'] = $cursor;
        }

        $response = wp_remote_post(
            $endpoint,
            array(
                'timeout' => 15,
                'headers' => array(
                    'Authorization' => $auth,
                    'Content-Type'  => 'application/json',
                ),
                'body'    => wp_json_encode( $payload ),
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $body = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code < 200 || $code >= 300 || ! is_array( $body ) ) {
            return new WP_Error( 'cloudinary_api_error', 'Cloudinary API error (HTTP ' . $code . ')' );
        }

        if ( ! empty( $body['resources'] ) && is_array( $body['resources'] ) ) {
            $resources = array_merge( $resources, $body['resources'] );
        }

        if ( empty( $body['next_cursor'] ) ) {
            break;
        }

        $cursor = $body['next_cursor'];
    }

    return $resources;
}

/**
 * Obtiene las fotos de una carpeta en Cloudinary (ej. "prcw/2026").
 * Devuelve un array de objetos con: public_id, thumb, full, download, filename, alt, width, height.
 */
function prcw_get_cloudinary_photos( $folder_path, $limit = null ) {
    $folder = trim( (string) $folder_path, " \t\n\r\0\x0B/" );
    if ( '' === $folder ) {
        return array();
    }

    $config = prcw_get_cloudinary_config();
    if ( '' === $config['cloud_name'] || '' === $config['api_key'] || '' === $config['api_secret'] ) {
        return array();
    }

    $cache_key = 'prcw_cld_v1_' . md5( $config['cloud_name'] . '|' . $folder );
    $photos    = false;

    if ( $config['cache_hours'] > 0 ) {
        $photos = get_transient( $cache_key );
    }

    if ( false === $photos ) {
        $escaped_folder = str_replace( array( '\\', '"' ), array( '\\\\', '\"' ), $folder );

        // 1. Dynamic Folder Mode (cuentas modernas de Cloudinary)
        $resources = prcw_cloudinary_search_resources(
            $config,
            sprintf( 'resource_type:image AND asset_folder="%s"', $escaped_folder )
        );

        // 2. Fallback a Fixed Folder Mode si devolvió error o vacío
        if ( is_wp_error( $resources ) || empty( $resources ) ) {
            $fallback = prcw_cloudinary_search_resources(
                $config,
                sprintf( 'resource_type:image AND folder="%s"', $escaped_folder )
            );

            if ( ! is_wp_error( $fallback ) && ! empty( $fallback ) ) {
                $resources = $fallback;
            }
        }

        $photos = array();

        if ( ! is_wp_error( $resources ) && is_array( $resources ) ) {
            foreach ( $resources as $item ) {
                if ( empty( $item['secure_url'] ) ) {
                    continue;
                }

                $secure_url = $item['secure_url'];
                $public_id  = isset( $item['public_id'] ) ? (string) $item['public_id'] : '';
                $format     = isset( $item['format'] ) ? (string) $item['format'] : 'jpg';
                $base_name  = ! empty( $item['filename'] ) ? (string) $item['filename'] : basename( $public_id );
                $clean_name = sanitize_file_name( $base_name );
                if ( $format && ! preg_match( '/\.' . preg_quote( $format, '/' ) . '$/i', $clean_name ) ) {
                    $clean_name .= '.' . $format;
                }

                $alt_text = '';
                if ( ! empty( $item['context']['alt'] ) ) {
                    $alt_text = (string) $item['context']['alt'];
                } elseif ( ! empty( $item['context']['custom']['alt'] ) ) {
                    $alt_text = (string) $item['context']['custom']['alt'];
                } elseif ( $base_name ) {
                    $alt_text = ucwords( str_replace( array( '-', '_' ), ' ', pathinfo( $base_name, PATHINFO_FILENAME ) ) );
                }

                $photos[] = array(
                    'public_id' => $public_id,
                    'thumb'     => prcw_transform_cloudinary_url( $secure_url, 'f_auto,q_auto,w_800,c_limit' ),
                    'full'      => prcw_transform_cloudinary_url( $secure_url, 'f_auto,q_auto,w_2000,c_limit' ),
                    'download'  => prcw_transform_cloudinary_url( $secure_url, 'fl_attachment' ),
                    'filename'  => $clean_name ?: 'prcw-photo.jpg',
                    'alt'       => $alt_text,
                    'width'     => isset( $item['width'] ) ? absint( $item['width'] ) : 0,
                    'height'    => isset( $item['height'] ) ? absint( $item['height'] ) : 0,
                );
            }
        }

        if ( $config['cache_hours'] > 0 && ! is_wp_error( $resources ) ) {
            set_transient( $cache_key, $photos, $config['cache_hours'] * HOUR_IN_SECONDS );
            $tracked = get_option( 'prcw_cloudinary_cache_keys', array() );
            if ( ! is_array( $tracked ) ) {
                $tracked = array();
            }
            if ( ! in_array( $cache_key, $tracked, true ) ) {
                $tracked[] = $cache_key;
                update_option( 'prcw_cloudinary_cache_keys', $tracked, false );
            }
        }
    }

    if ( ! is_array( $photos ) ) {
        return array();
    }

    if ( null !== $limit && absint( $limit ) > 0 ) {
        return array_slice( $photos, 0, absint( $limit ) );
    }

    return $photos;
}

/**
 * Limpia todos los transients de caché de Cloudinary registrados por el theme.
 */
function prcw_clear_cloudinary_cache() {
    $tracked = get_option( 'prcw_cloudinary_cache_keys', array() );
    if ( is_array( $tracked ) ) {
        foreach ( $tracked as $key ) {
            delete_transient( $key );
        }
    }
    delete_option( 'prcw_cloudinary_cache_keys' );
}

add_action( 'save_post_prcw_event_year', 'prcw_clear_cloudinary_cache' );

add_action( 'acf/save_post', function( $post_id ) {
    if ( 'options' === $post_id ) {
        prcw_clear_cloudinary_cache();
    }
}, 20 );

add_action( 'admin_post_prcw_clear_cloudinary_cache', function() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( 'No autorizado.' );
    }
    check_admin_referer( 'prcw_clear_cloudinary_cache' );
    prcw_clear_cloudinary_cache();

    $redirect = wp_get_referer() ?: admin_url( 'admin.php?page=prcw-settings' );
    wp_safe_redirect( add_query_arg( 'prcw_cld_cleared', '1', $redirect ) );
    exit;
} );

add_action( 'admin_notices', function() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }

    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    if ( ! $screen || false === strpos( $screen->id, 'prcw-settings' ) ) {
        return;
    }

    if ( isset( $_GET['prcw_cld_cleared'] ) && '1' === $_GET['prcw_cld_cleared'] ) {
        echo '<div class="notice notice-success is-dismissible"><p>Caché de galerías de Cloudinary limpiado. Las fotos se sincronizarán en la próxima visita.</p></div>';
    }

    $clear_url = wp_nonce_url(
        admin_url( 'admin-post.php?action=prcw_clear_cloudinary_cache' ),
        'prcw_clear_cloudinary_cache'
    );

    echo '<div class="notice notice-info" style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 14px;">'
        . '<p style="margin:0;"><strong>Cloudinary Gallery:</strong> ¿Subiste fotos nuevas a Cloudinary? Limpia el caché para verlas al instante en la web.</p>'
        . '<a href="' . esc_url( $clear_url ) . '" class="button button-secondary">Sincronizar fotos ahora</a>'
        . '</div>';
} );

/**
 * Wrapper de compatibilidad retroactiva (devuelve solo URLs).
 */
function prcw_get_dropbox_photos( $folder_path, $random_count = null ) {
    $photos = prcw_get_cloudinary_photos( $folder_path, $random_count );
    return array_map( function( $photo ) {
        return $photo['thumb'];
    }, $photos );
}

/**
 * Devuelve la imagen de portada de un Event Year.
 * Prioridad: Imagen destacada WP > ACF archive_background > primera foto en Cloudinary.
 */
function prcw_get_event_year_cover_url( $post_id ) {
    $thumb_url = get_the_post_thumbnail_url( $post_id, 'large' );
    if ( $thumb_url ) {
        return $thumb_url;
    }

    if ( function_exists( 'get_field' ) ) {
        $bg = get_field( 'archive_background', $post_id );
        if ( is_array( $bg ) ) {
            if ( ! empty( $bg['sizes']['large'] ) ) {
                return $bg['sizes']['large'];
            }
            if ( ! empty( $bg['url'] ) ) {
                return $bg['url'];
            }
        }

        $folder_path = get_field( 'dropbox_folder_path', $post_id );
        if ( $folder_path ) {
            $first = prcw_get_cloudinary_photos( $folder_path, 1 );
            if ( ! empty( $first[0]['thumb'] ) ) {
                return $first[0]['thumb'];
            }
        }
    }

    return '';
}

/**
 * Devuelve el título visible de un Event Year (ej. "PRCW 2026" o el título del post).
 */
function prcw_get_event_year_label( $post_id ) {
    $title = get_the_title( $post_id );
    if ( $title ) {
        return $title;
    }

    $year = function_exists( 'get_field' ) ? get_field( 'year', $post_id ) : '';
    return $year ? 'PRCW ' . $year : '';
}

/**
 * Divide los Event Years ordenados del más reciente al más antiguo:
 * - featured: año más reciente (1)
 * - recent:   siguientes 3 años (hasta 3)
 * - archive:  resto de años anteriores (lista de links)
 */
function prcw_get_event_years_split() {
    $query = new WP_Query( array(
        'post_type'      => 'prcw_event_year',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'meta_key'       => 'year',
        'orderby'        => 'meta_value_num',
        'order'          => 'DESC',
    ) );

    $all = $query->posts;

    return array(
        'featured' => isset( $all[0] ) ? $all[0] : null,
        'recent'   => array_slice( $all, 1, 3 ),
        'archive'  => array_slice( $all, 4 ),
        'active'   => array_slice( $all, 0, 3 ),
    );
}