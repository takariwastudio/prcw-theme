<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'get_field' ) ) {
    return;
}

$bg           = get_field( 'background_image' );
$logo         = get_field( 'logo_image' );
$logo_width   = get_field( 'logo_width' ) ?: 335;
$text         = get_field( 'text' );
$button_label = get_field( 'button_label' );
$button_url   = get_field( 'button_url' );

$bg_img = ( $bg && function_exists( 'prcw_render_acf_image' ) )
    ? prcw_render_acf_image(
        $bg,
        '1536x1536',
        array(
            'class'    => 'prcw-banner-cta__bg-img',
            'decoding' => 'async',
            'sizes'    => '100vw',
            'alt'      => '',
        )
    )
    : '';

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'prcw-banner-cta' ) );
?>
<div <?php echo $wrapper_attributes; ?>>
  <?php echo $bg_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
  <div class="prcw-banner-cta__overlay"></div>

  <div class="prcw-banner-cta__content">
<?php if ( $logo ) : ?>
<img class="prcw-banner-cta__logo" style="--logo-width: <?php echo esc_attr( $logo_width ); ?>px;" src="<?php echo esc_url( $logo['url'] ); ?>" alt="<?php echo esc_attr( $logo['alt'] ); ?>" decoding="async">
<?php endif; ?>
    <?php if ( $text ) : ?>
      <div class="prcw-banner-cta__text"><?php echo wp_kses_post( wpautop( $text ) ); ?></div>
    <?php endif; ?>

    <?php if ( $button_label && $button_url ) : ?>
      <a class="prcw-banner-cta__button" href="<?php echo esc_url( $button_url ); ?>">
        <?php echo esc_html( $button_label ); ?>
      </a>
    <?php endif; ?>
  </div>
</div>
