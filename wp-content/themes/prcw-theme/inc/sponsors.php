<?php
/**
 * Gestión global de Sponsors (Sponsors Settings) + renderizado compartido
 * para el bloque PRCW Sponsors y el Footer global en páginas normales.
 */
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_action( 'acf/init', function () {
    if ( function_exists( 'acf_add_options_page' ) ) {
        acf_add_options_page( array(
            'page_title' => 'Sponsors Settings',
            'menu_title' => 'Sponsors Settings',
            'menu_slug'  => 'sponsors-settings',
            'capability' => 'edit_posts',
            'icon_url'   => 'dashicons-awards',
            'position'   => 59,
        ) );
    }

    if ( function_exists( 'acf_add_local_field_group' ) ) {
        acf_add_local_field_group( array(
            'key'    => 'group_prcw_global_sponsors',
            'title'  => 'Sponsors Globales (Todas las páginas normales)',
            'fields' => array(
                array(
                    'key'           => 'field_prcw_enable_global_sponsors',
                    'label'         => 'Mostrar Sponsors automáticamente antes del Footer',
                    'name'          => 'enable_global_sponsors',
                    'type'          => 'true_false',
                    'instructions'  => 'Se muestra automáticamente en todas las páginas normales (se oculta solo en Cart, Checkout y entradas de blog).',
                    'default_value' => 1,
                    'ui'            => 1,
                    'wrapper'       => array( 'width' => '40' ),
                ),
                array(
                    'key'           => 'field_prcw_sponsors_section_title',
                    'label'         => 'Título de sección',
                    'name'          => 'sponsors_section_title',
                    'type'          => 'text',
                    'default_value' => 'OUR SPONSORS',
                    'wrapper'       => array( 'width' => '35' ),
                ),
                array(
                    'key'           => 'field_prcw_sponsors_autoplay_ms',
                    'label'         => 'Rotación automática (ms)',
                    'name'          => 'sponsors_autoplay_ms',
                    'type'          => 'number',
                    'instructions'  => '2000 = cambia de tab cada 2 seg.',
                    'default_value' => 2000,
                    'min'           => 500,
                    'step'          => 250,
                    'wrapper'       => array( 'width' => '25' ),
                ),
                array(
                    'key'          => 'field_prcw_global_sponsors_list',
                    'label'        => 'Sponsors',
                    'name'         => 'global_sponsors',
                    'type'         => 'repeater',
                    'layout'       => 'table',
                    'button_label' => 'Add Sponsor',
                    'sub_fields'   => array(
                        array(
                            'key'           => 'field_prcw_gs_logo',
                            'label'         => 'Logo',
                            'name'          => 'logo',
                            'type'          => 'image',
                            'return_format' => 'array',
                            'preview_size'  => 'thumbnail',
                            'wrapper'       => array( 'width' => '30' ),
                        ),
                        array(
                            'key'         => 'field_prcw_gs_tier',
                            'label'       => 'Nivel (Tab)',
                            'name'        => 'tier',
                            'type'        => 'text',
                            'placeholder' => 'Ej: Gold, Silver, Media...',
                            'wrapper'     => array( 'width' => '25' ),
                        ),
                        array(
                            'key'         => 'field_prcw_gs_name',
                            'label'       => 'Nombre (opcional)',
                            'name'        => 'name',
                            'type'        => 'text',
                            'placeholder' => 'Nombre o Alt text',
                            'wrapper'     => array( 'width' => '20' ),
                        ),
                        array(
                            'key'         => 'field_prcw_gs_url',
                            'label'       => 'URL (opcional)',
                            'name'        => 'url',
                            'type'        => 'url',
                            'placeholder' => 'https://...',
                            'wrapper'     => array( 'width' => '25' ),
                        ),
                    ),
                ),
            ),
            'location' => array(
                array(
                    array(
                        'param'    => 'options_page',
                        'operator' => '==',
                        'value'    => 'sponsors-settings',
                    ),
                ),
            ),
            'menu_order'            => 0,
            'position'              => 'normal',
            'style'                 => 'default',
            'label_placement'       => 'top',
            'instruction_placement' => 'label',
        ) );
    }
} );

/**
 * Extrae recursivamente el bloque prcw/sponsors de un árbol de bloques Gutenberg.
 */
function prcw_find_sponsors_block_recursive( $blocks ) {
    if ( empty( $blocks ) || ! is_array( $blocks ) ) {
        return null;
    }
    foreach ( $blocks as $block ) {
        if ( isset( $block['blockName'] ) && 'prcw/sponsors' === $block['blockName'] && ! empty( $block['attrs']['data'] ) ) {
            return $block['attrs']['data'];
        }
        if ( ! empty( $block['innerBlocks'] ) ) {
            $found = prcw_find_sponsors_block_recursive( $block['innerBlocks'] );
            if ( $found ) {
                return $found;
            }
        }
    }
    return null;
}

/**
 * Lee los sponsors guardados en el bloque prcw/sponsors de la página Home
 * y, la primera vez, los copia automáticamente a Sponsors Settings para no tener que re-subirlos.
 */
function prcw_extract_sponsors_from_home_block() {
    $front_id = (int) get_option( 'page_on_front' );
    $post     = $front_id > 0 ? get_post( $front_id ) : get_page_by_path( 'home' );
    if ( ! $post || empty( $post->post_content ) ) {
        return null;
    }

    $data = prcw_find_sponsors_block_recursive( parse_blocks( $post->post_content ) );
    if ( ! is_array( $data ) || empty( $data['sponsors'] ) ) {
        return null;
    }

    $count = intval( $data['sponsors'] );
    if ( $count <= 0 ) {
        return null;
    }

    $rows = array();
    for ( $i = 0; $i < $count; $i++ ) {
        $logo_raw = $data[ "sponsors_{$i}_logo" ] ?? '';
        $tier     = $data[ "sponsors_{$i}_tier" ] ?? '';
        $url      = $data[ "sponsors_{$i}_url" ] ?? '';
        $name     = $data[ "sponsors_{$i}_name" ] ?? '';

        $logo_id = is_numeric( $logo_raw ) ? absint( $logo_raw ) : 0;
        if ( ! $logo_id && '' === trim( (string) $name ) ) {
            continue;
        }

        $rows[] = array(
            'logo' => $logo_id ?: null,
            'tier' => sanitize_text_field( (string) $tier ),
            'name' => sanitize_text_field( (string) $name ),
            'url'  => esc_url_raw( (string) $url ),
        );
    }

    if ( empty( $rows ) ) {
        return null;
    }

    return array(
        'title' => ! empty( $data['section_title'] ) ? sanitize_text_field( (string) $data['section_title'] ) : 'OUR SPONSORS',
        'rows'  => $rows,
    );
}

add_action( 'init', function () {
    if ( get_option( 'prcw_seeded_global_sponsors_v1' ) ) {
        return;
    }
    if ( ! function_exists( 'get_field' ) || ! function_exists( 'update_field' ) ) {
        return;
    }

    $existing = get_field( 'global_sponsors', 'option' );
    if ( ! empty( $existing ) && is_array( $existing ) ) {
        update_option( 'prcw_seeded_global_sponsors_v1', 1, true );
        return;
    }

    $migrated = prcw_extract_sponsors_from_home_block();
    if ( $migrated && ! empty( $migrated['rows'] ) ) {
        update_field( 'field_prcw_sponsors_section_title', $migrated['title'], 'option' );
        update_field( 'field_prcw_global_sponsors_list', $migrated['rows'], 'option' );
        update_option( 'prcw_seeded_global_sponsors_v1', 1, true );
    }
}, 25 );

/**
 * Determina si en la vista actual deben mostrarse los Sponsors globales antes del Footer:
 * SOLO en páginas normales (sin blogs, productos, cart, checkout ni my-account)
 * y evitando duplicar si la página ya tiene insertado manualmente el bloque prcw/sponsors.
 */
function prcw_should_render_global_sponsors() {
    if ( is_admin() || ! is_page() ) {
        return false;
    }
    if ( function_exists( 'is_cart' ) && is_cart() ) {
        return false;
    }
    if ( function_exists( 'is_checkout' ) && is_checkout() ) {
        return false;
    }
    if ( function_exists( 'is_account_page' ) && is_account_page() ) {
        return false;
    }

    if ( function_exists( 'get_field' ) ) {
        $enabled = get_field( 'enable_global_sponsors', 'option' );
        if ( null !== $enabled && '' !== $enabled && ! $enabled ) {
            return false;
        }
    }

    $queried_id = get_queried_object_id();
    if ( $queried_id && has_block( 'prcw/sponsors', $queried_id ) ) {
        return false; // Evita duplicado si la página aún conserva el bloque manual
    }

    return true;
}

/**
 * Obtiene los datos globales de Sponsors listos para renderizar.
 */
function prcw_get_global_sponsors_config() {
    $title       = 'OUR SPONSORS';
    $autoplay_ms = 2000;
    $sponsors    = array();

    if ( function_exists( 'get_field' ) ) {
        $opt_title = get_field( 'sponsors_section_title', 'option' );
        if ( is_string( $opt_title ) && '' !== trim( $opt_title ) ) {
            $title = $opt_title;
        }

        $opt_ms = get_field( 'sponsors_autoplay_ms', 'option' );
        if ( is_numeric( $opt_ms ) && intval( $opt_ms ) >= 500 ) {
            $autoplay_ms = intval( $opt_ms );
        }

        $opt_rows = get_field( 'global_sponsors', 'option' );
        if ( is_array( $opt_rows ) && ! empty( $opt_rows ) ) {
            $sponsors = $opt_rows;
        }
    }

    // Fallback directo al bloque de Home si aún no hubiese opciones guardadas
    if ( empty( $sponsors ) ) {
        $fallback = prcw_extract_sponsors_from_home_block();
        if ( $fallback && ! empty( $fallback['rows'] ) ) {
            $title = $fallback['title'];
            foreach ( $fallback['rows'] as $row ) {
                $logo_arr = null;
                if ( ! empty( $row['logo'] ) ) {
                    $url = wp_get_attachment_image_url( (int) $row['logo'], 'full' );
                    if ( $url ) {
                        $logo_arr = array(
                            'url' => $url,
                            'alt' => get_post_meta( (int) $row['logo'], '_wp_attachment_image_alt', true ),
                        );
                    }
                }
                $sponsors[] = array(
                    'logo' => $logo_arr,
                    'tier' => $row['tier'],
                    'name' => $row['name'],
                    'url'  => $row['url'],
                );
            }
        }
    }

    return array(
        'title'       => $title,
        'autoplay_ms' => $autoplay_ms,
        'sponsors'    => $sponsors,
    );
}

/**
 * Encola el CSS y JS del bloque prcw/sponsors cuando se va a renderizar globalmente en el Footer.
 */
add_action( 'wp_enqueue_scripts', function () {
    if ( ! prcw_should_render_global_sponsors() ) {
        return;
    }

    $cfg = prcw_get_global_sponsors_config();
    if ( empty( $cfg['sponsors'] ) ) {
        return;
    }

    if ( function_exists( 'generate_block_asset_handle' ) ) {
        $style_handle  = generate_block_asset_handle( 'prcw/sponsors', 'style' );
        $script_handle = generate_block_asset_handle( 'prcw/sponsors', 'viewScript' );
        if ( wp_style_is( $style_handle, 'registered' ) ) {
            wp_enqueue_style( $style_handle );
        }
        if ( wp_script_is( $script_handle, 'registered' ) ) {
            wp_enqueue_script( $script_handle );
        }
    }
}, 20 );

/**
 * Renderiza el HTML de Sponsors (usado tanto por el bloque prcw/sponsors como por el Footer global).
 */
function prcw_render_sponsors_markup( $section_title, $sponsors, $autoplay_ms = 2000, $wrapper_attributes = '' ) {
    if ( empty( $sponsors ) || ! is_array( $sponsors ) ) {
        return;
    }

    $tiers = array();
    foreach ( $sponsors as $sponsor ) {
        $tier_name = trim( (string) ( $sponsor['tier'] ?? '' ) ) ?: 'General';
        if ( ! isset( $tiers[ $tier_name ] ) ) {
            $tiers[ $tier_name ] = array();
        }
        $tiers[ $tier_name ][] = $sponsor;
    }

    if ( empty( $tiers ) ) {
        return;
    }

    if ( '' === $wrapper_attributes ) {
        $wrapper_attributes = 'class="prcw-sponsors prcw-sponsors--global"';
    }

    $autoplay_attr = sprintf( 'data-autoplay="%d"', max( 500, intval( $autoplay_ms ) ) );
    $first         = true;
    ?>
    <div <?php echo $wrapper_attributes; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> <?php echo $autoplay_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
      <div class="prcw-sponsors__inner">
        <?php if ( $section_title ) : ?>
          <h3 class="prcw-sponsors__title"><?php echo esc_html( $section_title ); ?></h3>
        <?php endif; ?>

        <div class="prcw-sponsors__tabs" role="tablist">
          <?php foreach ( $tiers as $tier_name => $items ) : ?>
            <button
              type="button"
              role="tab"
              aria-selected="<?php echo $first ? 'true' : 'false'; ?>"
              class="prcw-sponsors__tab <?php echo $first ? 'is-active' : ''; ?>"
              data-tab="<?php echo esc_attr( sanitize_title( $tier_name ) ); ?>"
            >
              <?php echo esc_html( $tier_name ); ?>
            </button>
            <?php $first = false; ?>
          <?php endforeach; ?>
        </div>

        <?php $first = true; ?>
        <?php foreach ( $tiers as $tier_name => $items ) :
            $with_logo    = array_filter( $items, fn( $s ) => is_array( $s['logo'] ?? null ) && ! empty( $s['logo']['url'] ) );
            $without_logo = array_filter( $items, fn( $s ) => ( empty( $s['logo'] ) || ! is_array( $s['logo'] ) || empty( $s['logo']['url'] ) ) && ! empty( $s['name'] ) );
        ?>
          <div
            role="tabpanel"
            class="prcw-sponsors__panel <?php echo $first ? 'is-active' : ''; ?>"
            data-tab="<?php echo esc_attr( sanitize_title( $tier_name ) ); ?>"
          >
            <?php if ( ! empty( $with_logo ) ) : ?>
              <div class="prcw-sponsors__grid">
                <?php foreach ( $with_logo as $sponsor ) :
                    $logo         = $sponsor['logo'];
                    $url          = $sponsor['url'] ?? '';
                    $sponsor_name = ! empty( $sponsor['name'] ) ? trim( (string) $sponsor['name'] ) : '';
                    if ( '' === $sponsor_name ) {
                        $sponsor_name = function_exists( 'prcw_resolve_image_alt' )
                            ? prcw_resolve_image_alt( $logo, 'Puerto Rico Cocktail Week Sponsor' )
                            : ( ! empty( $logo['alt'] ) ? $logo['alt'] : 'Puerto Rico Cocktail Week Sponsor' );
                    }

                    $img_html = sprintf(
                        '<img class="prcw-sponsors__logo" src="%s" alt="%s" loading="lazy" decoding="async">',
                        esc_url( $logo['url'] ),
                        esc_attr( $sponsor_name )
                    );
                ?>
                  <div class="prcw-sponsors__card">
                    <?php if ( $url ) : ?>
                      <a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo $img_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a>
                    <?php else : ?>
                      <?php echo $img_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                    <?php endif; ?>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <?php if ( ! empty( $without_logo ) ) : ?>
              <p class="prcw-sponsors__list">
                <?php
                $names = array_map( fn( $s ) => esc_html( (string) ( $s['name'] ?? '' ) ), $without_logo );
                echo implode( ', ', $names ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                ?>
              </p>
            <?php endif; ?>
          </div>
          <?php $first = false; ?>
        <?php endforeach; ?>
      </div>
    </div>
    <?php
}
