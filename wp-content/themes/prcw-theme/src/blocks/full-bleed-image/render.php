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

$att_id = 0;
$url    = '';
$width  = '';
$height = '';

if ( is_array( $image ) ) {
    $att_id = ! empty( $image['ID'] ) ? absint( $image['ID'] ) : ( ! empty( $image['id'] ) ? absint( $image['id'] ) : 0 );
    $url    = ! empty( $image['url'] ) ? (string) $image['url'] : '';
    $width  = ! empty( $image['width'] ) ? absint( $image['width'] ) : '';
    $height = ! empty( $image['height'] ) ? absint( $image['height'] ) : '';
} elseif ( is_numeric( $image ) ) {
    $att_id = absint( $image );
} elseif ( is_string( $image ) ) {
    $url = $image;
}

if ( $att_id > 0 ) {
    $full_src = wp_get_attachment_image_src( $att_id, 'full' );
    if ( ! empty( $full_src[0] ) ) {
        $url    = $full_src[0];
        $width  = ! empty( $full_src[1] ) ? absint( $full_src[1] ) : $width;
        $height = ! empty( $full_src[2] ) ? absint( $full_src[2] ) : $height;
    }
}

if ( '' === $url ) {
    return;
}

$alt = function_exists( 'prcw_resolve_image_alt' )
    ? prcw_resolve_image_alt( $image, 'Puerto Rico Cocktail Week' )
    : ( is_array( $image ) && ! empty( $image['alt'] ) ? (string) $image['alt'] : 'Puerto Rico Cocktail Week' );

$dim_attrs = '';
if ( $width && $height ) {
    $dim_attrs = sprintf( ' width="%d" height="%d"', $width, $height );
}

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'prcw-full-bleed-image' ) );
?>
<div <?php echo $wrapper_attributes; ?>>
  <img
    class="prcw-full-bleed-image__img"
    src="<?php echo esc_url( $url ); ?>"
    alt="<?php echo esc_attr( $alt ); ?>"<?php echo $dim_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    loading="eager"
    decoding="async"
    fetchpriority="high"
  >
</div>