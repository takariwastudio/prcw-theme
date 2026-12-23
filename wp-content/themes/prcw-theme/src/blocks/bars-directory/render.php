<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'get_field' ) ) {
    return;
}

$section_title      = get_field( 'section_title' ) ?: 'OFFICIAL BARS GUIDE';
$intro_text         = get_field( 'intro_text' );
$guide_button_label = get_field( 'guide_button_label' ) ?: 'DOWNLOAD GUIDE';
$guide_file         = get_field( 'guide_file' );
$guide_button_url   = get_field( 'guide_button_url' );
$apply_title        = get_field( 'apply_title' );
$apply_text         = get_field( 'apply_text' );
$apply_button_label = get_field( 'apply_button_label' ) ?: 'APPLY HERE';
$apply_button_url   = get_field( 'apply_button_url' );
$bars               = get_field( 'bars' );
$bars               = is_array( $bars ) ? $bars : array();

$guide_download_url = '';
$guide_filename     = '';

if ( is_array( $guide_file ) && ! empty( $guide_file['url'] ) ) {
    $guide_download_url = (string) $guide_file['url'];
    $guide_filename     = ! empty( $guide_file['filename'] ) ? (string) $guide_file['filename'] : '';
} elseif ( is_string( $guide_file ) && '' !== trim( $guide_file ) ) {
    $guide_download_url = trim( $guide_file );
} elseif ( '' !== trim( (string) $guide_button_url ) ) {
    $guide_download_url = trim( (string) $guide_button_url );
}

$has_apply_col = (
    '' !== trim( (string) $apply_title ) ||
    '' !== trim( (string) $apply_text ) ||
    '' !== trim( (string) $apply_button_url )
);

if ( empty( $bars ) && ! $section_title && ! $intro_text && ! $guide_download_url && ! $has_apply_col ) {
    return;
}

// Regiones y ciudades únicas por región, respetando el orden de aparición
$has_pr           = false;
$has_usa          = false;
$cities_by_region = array(
    'pr'  => array(),
    'usa' => array(),
);

// Datos para el mapa (usa lat/lng manuales o los extrae automáticamente del enlace de Google Maps)
$map_points = array();

foreach ( $bars as $idx => $bar ) {
    $raw_region = isset( $bar['region'] ) ? strtolower( trim( (string) $bar['region'] ) ) : 'pr';
    $region     = ( 'usa' === $raw_region ) ? 'usa' : 'pr';

    $bars[ $idx ]['_region'] = $region;

    if ( 'usa' === $region ) {
        $has_usa = true;
    } else {
        $has_pr = true;
    }

    $city = trim( (string) ( $bar['city'] ?? '' ) );
    if ( '' !== $city && ! in_array( $city, $cities_by_region[ $region ], true ) ) {
        $cities_by_region[ $region ][] = $city;
    }

    $lat      = $bar['lat'] ?? '';
    $lng      = $bar['lng'] ?? '';
    $maps_url = (string) ( $bar['maps_url'] ?? '' );

    if ( ( '' === $lat || '' === $lng || ! is_numeric( $lat ) || ! is_numeric( $lng ) ) && '' !== $maps_url ) {
        if ( function_exists( 'prcw_extract_coords_from_maps_string' ) ) {
            $extracted = prcw_extract_coords_from_maps_string( $maps_url );
            if ( $extracted ) {
                $lat = $extracted['lat'];
                $lng = $extracted['lng'];
            }
        } elseif ( preg_match( '/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/', $maps_url, $m ) ) {
            $lat = $m[1];
            $lng = $m[2];
        } elseif ( preg_match( '/@(-?\d+\.\d+),(-?\d+\.\d+)/', $maps_url, $m ) ) {
            $lat = $m[1];
            $lng = $m[2];
        } elseif ( preg_match( '/[?&]q=(-?\d+\.\d+),(-?\d+\.\d+)/', $maps_url, $m ) ) {
            $lat = $m[1];
            $lng = $m[2];
        }
    }

    if ( '' !== $lat && '' !== $lng && is_numeric( $lat ) && is_numeric( $lng ) ) {
        $map_points[] = array(
            'lat'    => floatval( $lat ),
            'lng'    => floatval( $lng ),
            'name'   => sanitize_text_field( (string) ( $bar['name'] ?? '' ) ),
            'city'   => sanitize_text_field( $city ),
            'region' => $region,
        );
    }
}

$default_region      = $has_pr ? 'pr' : ( $has_usa ? 'usa' : 'pr' );
$show_region_buttons = ( $has_pr && $has_usa );
$has_any_cities      = ! empty( $cities_by_region['pr'] ) || ! empty( $cities_by_region['usa'] );
$default_has_cities  = ! empty( $cities_by_region[ $default_region ] );

$wrapper_attributes = get_block_wrapper_attributes( array(
    'class'               => 'prcw-bars-directory',
    'data-default-region' => $default_region,
) );
?>
<div <?php echo $wrapper_attributes; ?>>
  <div class="prcw-bars-directory__inner">

    <?php if ( $has_apply_col ) : ?>
      <div class="prcw-bars-directory__header prcw-bars-directory__header--split">
        <div class="prcw-bars-directory__header-main">
          <?php if ( $section_title ) : ?>
            <h1 class="prcw-bars-directory__title"><?php echo esc_html( $section_title ); ?></h1>
          <?php endif; ?>

          <?php if ( $intro_text ) : ?>
            <div class="prcw-bars-directory__intro"><?php echo wp_kses_post( wpautop( $intro_text ) ); ?></div>
          <?php endif; ?>

          <?php if ( $guide_download_url ) : ?>
            <div class="prcw-bars-directory__guide-actions">
              <a
                href="<?php echo esc_url( $guide_download_url ); ?>"
                class="prcw-bars-directory__guide-btn"
                target="_blank"
                rel="noopener noreferrer"
                <?php echo $guide_filename ? 'download="' . esc_attr( $guide_filename ) . '"' : 'download'; ?>
              >
                <?php if ( function_exists( 'prcw_render_icon' ) ) : ?>
                  <span class="prcw-bars-directory__guide-btn-icon" aria-hidden="true"><?php echo prcw_render_icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
                <?php endif; ?>
                <span><?php echo esc_html( $guide_button_label ); ?></span>
              </a>
            </div>
          <?php endif; ?>
        </div>

        <aside class="prcw-bars-directory__apply-card">
          <?php if ( $apply_title ) : ?>
            <h2 class="prcw-bars-directory__apply-title"><?php echo esc_html( $apply_title ); ?></h2>
          <?php endif; ?>

          <?php if ( $apply_text ) : ?>
            <div class="prcw-bars-directory__apply-text"><?php echo wp_kses_post( wpautop( $apply_text ) ); ?></div>
          <?php endif; ?>

          <?php if ( $apply_button_url ) : ?>
            <a href="<?php echo esc_url( $apply_button_url ); ?>" class="prcw-bars-directory__apply-btn">
              <?php echo esc_html( $apply_button_label ); ?>
            </a>
          <?php endif; ?>
        </aside>
      </div>
    <?php else : ?>
      <div class="prcw-bars-directory__header">
        <?php if ( $section_title ) : ?>
          <h1 class="prcw-bars-directory__title"><?php echo esc_html( $section_title ); ?></h1>
        <?php endif; ?>

        <?php if ( $intro_text ) : ?>
          <div class="prcw-bars-directory__intro"><?php echo wp_kses_post( wpautop( $intro_text ) ); ?></div>
        <?php endif; ?>

        <?php if ( $guide_download_url ) : ?>
          <div class="prcw-bars-directory__guide-actions">
            <a
              href="<?php echo esc_url( $guide_download_url ); ?>"
              class="prcw-bars-directory__guide-btn"
              target="_blank"
              rel="noopener noreferrer"
              <?php echo $guide_filename ? 'download="' . esc_attr( $guide_filename ) . '"' : 'download'; ?>
            >
              <?php if ( function_exists( 'prcw_render_icon' ) ) : ?>
                <span class="prcw-bars-directory__guide-btn-icon" aria-hidden="true"><?php echo prcw_render_icon( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
              <?php endif; ?>
              <span><?php echo esc_html( $guide_button_label ); ?></span>
            </a>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ( ! empty( $bars ) ) : ?>

      <?php if ( $show_region_buttons ) : ?>
        <div class="prcw-bars-directory__regions" role="tablist" aria-label="Filter by region">
          <button
            type="button"
            role="tab"
            aria-selected="<?php echo 'pr' === $default_region ? 'true' : 'false'; ?>"
            class="prcw-bars-directory__region-btn <?php echo 'pr' === $default_region ? 'is-active' : ''; ?>"
            data-region="pr"
          >
            Puerto Rico
          </button>
          <button
            type="button"
            role="tab"
            aria-selected="<?php echo 'usa' === $default_region ? 'true' : 'false'; ?>"
            class="prcw-bars-directory__region-btn <?php echo 'usa' === $default_region ? 'is-active' : ''; ?>"
            data-region="usa"
          >
            USA
          </button>
        </div>
      <?php endif; ?>

      <?php if ( $has_any_cities ) : ?>
        <div class="prcw-bars-directory__filters"<?php echo $default_has_cities ? '' : ' style="display:none;"'; ?>>
          <button type="button" class="prcw-bars-directory__filter is-active" data-city="all">All</button>
          <?php foreach ( array( 'pr', 'usa' ) as $reg_key ) : ?>
            <?php foreach ( $cities_by_region[ $reg_key ] as $city ) : ?>
              <button
                type="button"
                class="prcw-bars-directory__filter"
                data-region="<?php echo esc_attr( $reg_key ); ?>"
                data-city="<?php echo esc_attr( $city ); ?>"
                <?php echo $reg_key === $default_region ? '' : 'style="display:none;"'; ?>
              >
                <?php echo esc_html( $city ); ?>
              </button>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <div
        class="prcw-bars-directory__map"
        data-points="<?php echo esc_attr( wp_json_encode( $map_points ) ); ?>"
      ></div>

      <div class="prcw-bars-directory__grid">
        <?php foreach ( $bars as $bar ) :
          $photo       = $bar['photo'] ?? null;
          $name        = $bar['name'] ?? '';
          $city        = trim( (string) ( $bar['city'] ?? '' ) );
          $region      = $bar['_region'] ?? 'pr';
          $description = $bar['description'] ?? '';
          $phone       = $bar['phone'] ?? '';
          $social_url  = $bar['social_url'] ?? '';
          $maps_url    = $bar['maps_url'] ?? '';
        ?>
          <div
            class="prcw-bars-directory__card"
            data-region="<?php echo esc_attr( $region ); ?>"
            data-city="<?php echo esc_attr( $city ); ?>"
            <?php echo $region === $default_region ? '' : 'style="display:none;"'; ?>
          >

            <?php if ( is_array( $photo ) && ! empty( $photo['url'] ) ) : ?>
              <div class="prcw-bars-directory__card-image">
                <?php
                echo function_exists( 'prcw_render_acf_image' )
                    ? prcw_render_acf_image(
                        $photo,
                        'large',
                        array(
                            'loading'  => 'lazy',
                            'decoding' => 'async',
                            'sizes'    => '(min-width: 1024px) 380px, (min-width: 768px) 50vw, 100vw',
                            'alt'      => $name,
                        )
                    )
                    : sprintf( '<img src="%s" alt="%s" loading="lazy" decoding="async">', esc_url( $photo['url'] ), esc_attr( $name ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                ?>
              </div>
            <?php endif; ?>

            <div class="prcw-bars-directory__card-content">
              <?php if ( $name ) : ?>
                <h3 class="prcw-bars-directory__card-name"><?php echo esc_html( $name ); ?></h3>
              <?php endif; ?>

              <?php if ( $city ) : ?>
                <p class="prcw-bars-directory__card-city"><?php echo esc_html( $city ); ?></p>
              <?php endif; ?>

              <?php if ( $description ) : ?>
                <p class="prcw-bars-directory__card-desc"><?php echo esc_html( $description ); ?></p>
              <?php endif; ?>

              <?php if ( $phone || $social_url || $maps_url ) :
                $social_icon = 'link-2';
                if ( $social_url ) {
                  $social_lower = strtolower( (string) $social_url );
                  if ( false !== strpos( $social_lower, 'instagram.com' ) ) {
                    $social_icon = 'instagram';
                  } elseif ( false !== strpos( $social_lower, 'facebook.com' ) ) {
                    $social_icon = 'facebook';
                  }
                }
              ?>
                <div class="prcw-bars-directory__card-links">
                  <?php if ( $phone ) : ?>
                    <a href="tel:<?php echo esc_attr( preg_replace( '/[^0-9+]/', '', $phone ) ); ?>" class="prcw-bars-directory__card-link">
                      <?php if ( function_exists( 'prcw_render_icon' ) ) { echo prcw_render_icon( 'phone-call' ); } ?>
                      <span><?php echo esc_html( $phone ); ?></span>
                    </a>
                  <?php endif; ?>

                  <?php if ( $social_url ) : ?>
                    <a href="<?php echo esc_url( $social_url ); ?>" target="_blank" rel="noopener noreferrer" class="prcw-bars-directory__card-link">
                      <?php if ( function_exists( 'prcw_render_icon' ) ) { echo prcw_render_icon( $social_icon ); } ?>
                      <span>Social</span>
                    </a>
                  <?php endif; ?>

                  <?php if ( $maps_url ) : ?>
                    <a href="<?php echo esc_url( $maps_url ); ?>" target="_blank" rel="noopener noreferrer" class="prcw-bars-directory__card-link">
                      <?php if ( function_exists( 'prcw_render_icon' ) ) { echo prcw_render_icon( 'map-pin' ); } ?>
                      <span>Directions</span>
                    </a>
                  <?php endif; ?>
                </div>
              <?php endif; ?>
            </div>

          </div>
        <?php endforeach; ?>
      </div>

    <?php endif; ?>

  </div>
</div>