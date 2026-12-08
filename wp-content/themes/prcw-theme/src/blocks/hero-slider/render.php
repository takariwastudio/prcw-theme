<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'get_field' ) ) {
    return;
}

$slides = get_field( 'slides' );

if ( empty( $slides ) || ! is_array( $slides ) ) {
    return;
}

$has_multiple_slides = count( $slides ) > 1;
$wrapper_attributes  = get_block_wrapper_attributes( array( 'class' => 'prcw-hero-slider' ) );
?>
<div <?php echo $wrapper_attributes; ?>>
  <div class="swiper">
    <div class="swiper-wrapper">
      <?php foreach ( $slides as $slide_idx => $slide ) :
        $layout      = ! empty( $slide['layout'] ) ? $slide['layout'] : 'centered';
        $bg          = $slide['background_image'] ?? null;
        $title       = $slide['title'] ?? '';
        $subtitle    = $slide['subtitle'] ?? '';
        $btn_text    = $slide['button_label'] ?? '';
        $btn_url     = $slide['button_url'] ?? '';
        $side_img    = $slide['side_image'] ?? null;
        $title_color = ! empty( $slide['title_color'] ) ? $slide['title_color'] : '#494848';
        $is_first    = ( 0 === $slide_idx );
        $slide_bg    = ( $bg && function_exists( 'prcw_render_acf_image' ) )
            ? prcw_render_acf_image(
                $bg,
                '1536x1536',
                array(
                    'class'         => 'prcw-hero-slider__bg-img',
                    'fetchpriority' => $is_first ? 'high' : null,
                    'loading'       => $is_first ? 'eager' : 'lazy',
                    'decoding'      => 'async',
                    'sizes'         => '100vw',
                    'alt'           => '',
                )
            )
            : '';
      ?>
        <div class="swiper-slide prcw-hero-slider__slide prcw-hero-slider__slide--<?php echo esc_attr( $layout ); ?>">
          <?php echo $slide_bg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
          <div class="prcw-hero-slider__overlay"></div>

          <?php if ( 'image_left' === $layout ) : ?>

            <div class="prcw-hero-slider__content prcw-hero-slider__content--split">
              <?php if ( is_array( $side_img ) && ! empty( $side_img['url'] ) ) : ?>
                <div class="prcw-hero-slider__side-image">
                  <?php
                  echo function_exists( 'prcw_render_acf_image' )
                      ? prcw_render_acf_image(
                          $side_img,
                          'large',
                          array(
                              'loading'  => $is_first ? 'eager' : 'lazy',
                              'decoding' => 'async',
                              'sizes'    => '260px',
                          )
                      )
                      : sprintf( '<img src="%s" alt="%s">', esc_url( $side_img['url'] ), esc_attr( $side_img['alt'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                  ?>
                </div>
              <?php endif; ?>

              <div class="prcw-hero-slider__text prcw-hero-slider__text--left">
                <?php if ( $title ) : ?><h2 class="prcw-hero-slider__title" style="color: <?php echo esc_attr( $title_color ); ?>;"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
                <?php if ( $subtitle ) : ?><p class="prcw-hero-slider__subtitle"><?php echo esc_html( $subtitle ); ?></p><?php endif; ?>
                <?php if ( $btn_text && $btn_url ) : ?>
                  <a class="prcw-hero-slider__button" href="<?php echo esc_url( $btn_url ); ?>"><?php echo esc_html( $btn_text ); ?></a>
                <?php endif; ?>
              </div>
            </div>

          <?php else : ?>

            <div class="prcw-hero-slider__content prcw-hero-slider__content--centered">
              <div class="prcw-hero-slider__text prcw-hero-slider__text--center">
                <?php if ( $title ) : ?><h2 class="prcw-hero-slider__title" style="color: <?php echo esc_attr( $title_color ); ?>;"><?php echo esc_html( $title ); ?></h2><?php endif; ?>
                <?php if ( $subtitle ) : ?><p class="prcw-hero-slider__subtitle"><?php echo esc_html( $subtitle ); ?></p><?php endif; ?>
                <?php if ( $btn_text && $btn_url ) : ?>
                  <a class="prcw-hero-slider__button" href="<?php echo esc_url( $btn_url ); ?>"><?php echo esc_html( $btn_text ); ?></a>
                <?php endif; ?>
              </div>
            </div>

          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if ( $has_multiple_slides ) : ?>
    <button type="button" class="prcw-hero-slider__prev" aria-label="Anterior">
      <img src="<?php echo esc_url( PRCW_THEME_URI . '/assets/images/arrow-next.svg' ); ?>" alt="Previous slide">
    </button>
    <button type="button" class="prcw-hero-slider__next" aria-label="Siguiente">
      <img src="<?php echo esc_url( PRCW_THEME_URI . '/assets/images/arrow-prev.svg' ); ?>" alt="Next slide">
    </button>
  <?php endif; ?>
</div>
