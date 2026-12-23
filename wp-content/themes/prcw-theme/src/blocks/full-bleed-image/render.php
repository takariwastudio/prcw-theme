<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'get_field' ) ) {
    return;
}

$image = get_field( 'image' );

if ( ! $image ) {
    return;
}

$img_html = function_exists( 'prcw_render_acf_image' )
    ? prcw_render_acf_image(
        $image,
        'full',
        array(
            'class'         => 'prcw-full-bleed-image__img',
            'decoding'      => 'async',
            'sizes'         => '100vw',
        )
    )
    : sprintf(
        '<img class="prcw-full-bleed-image__img" src="%s" alt="%s" decoding="async">',
        esc_url( $image['url'] ),
        esc_attr( $image['alt'] ?? '' )
    );

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'prcw-full-bleed-image' ) );
?>
<div <?php echo $wrapper_attributes; ?>>
  <?php echo $img_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
</div>