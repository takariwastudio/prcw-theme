<?php
/**
 * Render del bloque Hero
 * Variables disponibles vía ACF: get_field()
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'get_field' ) ) {
    return;
}

$titulo    = get_field( 'hero_titulo' );
$texto     = get_field( 'hero_texto' );
$imagen    = get_field( 'hero_imagen' );
$boton_texto = get_field( 'hero_boton_texto' );
$boton_url   = get_field( 'hero_boton_url' );

$bg_img = ( $imagen && function_exists( 'prcw_render_acf_image' ) )
    ? prcw_render_acf_image(
        $imagen,
        '1536x1536',
        array(
            'class'         => 'prcw-hero__bg-img',
            'fetchpriority' => 'high',
            'loading'       => 'eager',
            'decoding'      => 'async',
            'sizes'         => '100vw',
            'alt'           => '',
        )
    )
    : '';

$wrapper_attributes = get_block_wrapper_attributes( array(
    'class' => 'prcw-hero',
) );
?>

<section <?php echo $wrapper_attributes; ?>>
    <?php echo $bg_img; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    <div class="prcw-hero__content">
      <?php if ( $titulo ) : ?>
        <h1 class="prcw-hero__title"><?php echo esc_html( $titulo ); ?></h1>
      <?php endif; ?>

      <?php if ( $texto ) : ?>
        <p class="prcw-hero__text"><?php echo esc_html( $texto ); ?></p>
      <?php endif; ?>

      <?php if ( $boton_texto && $boton_url ) : ?>
        <a class="prcw-hero__button" href="<?php echo esc_url( $boton_url ); ?>">
          <?php echo esc_html( $boton_texto ); ?>
        </a>
      <?php endif; ?>
    </div>
</section>
