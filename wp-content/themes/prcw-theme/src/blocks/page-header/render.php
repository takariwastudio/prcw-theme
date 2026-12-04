<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'get_field' ) ) {
    return;
}

$bg          = get_field( 'background_image' );
$title       = get_field( 'title' );
if ( $title && function_exists( 'prcw_resolve_dynamic_wc_header_title' ) ) {
    $title = prcw_resolve_dynamic_wc_header_title( $title );
}
$title_color = get_field( 'title_color' ) ?: '#7a7a7a';

$default_bg = PRCW_THEME_URI . '/assets/images/page-header-default.webp';
$bg_img     = function_exists( 'prcw_render_acf_image' )
    ? prcw_render_acf_image(
        $bg,
        '1536x1536',
        array(
            'class'         => 'prcw-page-header__bg-img',
            'fetchpriority' => 'high',
            'loading'       => 'eager',
            'decoding'      => 'async',
            'sizes'         => '100vw',
            'alt'           => '',
        ),
        $default_bg
    )
    : sprintf( '<img class="prcw-page-header__bg-img" src="%s" alt="" fetchpriority="high" loading="eager" decoding="async">', esc_url( $bg ? $bg['url'] : $default_bg ) );

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'prcw-page-header' ) );
?>
<div <?php echo $wrapper_attributes; ?>>
  <div class="prcw-page-header__bg"><?php echo $bg_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
  <div class="prcw-page-header__gradient"></div>

  <?php if ( $title ) : ?>
    <div class="prcw-page-header__content">
      <h1 class="prcw-page-header__title" style="color: <?php echo esc_attr( $title_color ); ?>;">
        <?php echo esc_html( $title ); ?>
      </h1>
    </div>
  <?php endif; ?>
</div>
