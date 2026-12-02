<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'get_field' ) ) {
    return;
}

$section_title = get_field( 'section_title' );
$sponsors      = get_field( 'sponsors' );
$autoplay_ms   = 2000;

if ( function_exists( 'prcw_get_global_sponsors_config' ) ) {
    $global_cfg  = prcw_get_global_sponsors_config();
    $autoplay_ms = $global_cfg['autoplay_ms'];

    // Si el bloque se insertó vacío, usa automáticamente la lista global de Sponsors Settings
    if ( empty( $sponsors ) && ! empty( $global_cfg['sponsors'] ) ) {
        $sponsors = $global_cfg['sponsors'];
        if ( ! $section_title ) {
            $section_title = $global_cfg['title'];
        }
    }
}

if ( ! $section_title ) {
    $section_title = 'OUR SPONSORS';
}

if ( empty( $sponsors ) || ! is_array( $sponsors ) ) {
    return;
}

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'prcw-sponsors' ) );

if ( function_exists( 'prcw_render_sponsors_markup' ) ) {
    prcw_render_sponsors_markup( $section_title, $sponsors, $autoplay_ms, $wrapper_attributes );
}
