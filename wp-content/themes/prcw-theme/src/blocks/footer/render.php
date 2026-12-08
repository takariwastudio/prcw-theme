<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$has_acf          = function_exists( 'get_field' );
$logo             = $has_acf ? get_field( 'footer_logo', 'option' ) : null;
$current_year     = function_exists( 'wp_date' ) ? wp_date( 'Y' ) : gmdate( 'Y' );
$raw_copyright    = $has_acf ? trim( (string) get_field( 'footer_copyright_text', 'option' ) ) : '';
if ( '' === $raw_copyright ) {
    $raw_copyright = '© 2019–{year} PUERTO RICO COCKTAIL WEEK';
}
$copyright        = str_ireplace( array( '{year}', '[year]', '%year%' ), $current_year, $raw_copyright );
$terms_label      = $has_acf ? get_field( 'footer_terms_label', 'option' ) : '';
$terms_url        = $has_acf ? get_field( 'footer_terms_url', 'option' ) : '';
$enable_nl        = $has_acf ? get_field( 'footer_enable_newsletter', 'option' ) : true;
if ( null === $enable_nl || '' === $enable_nl ) {
    $enable_nl = true;
}
$nl_heading       = $has_acf ? get_field( 'footer_newsletter_heading', 'option' ) : '';
$nl_text          = $has_acf ? get_field( 'footer_newsletter_text', 'option' ) : '';
$newsletter_form  = $has_acf ? get_field( 'footer_mailchimp_shortcode', 'option' ) : null;
$newsletter_html  = function_exists( 'prcw_render_cf7_form' ) ? prcw_render_cf7_form( $newsletter_form ) : '';
$fb_url           = $has_acf ? get_field( 'footer_social_facebook', 'option' ) : '';
$ig_url           = $has_acf ? get_field( 'footer_social_instagram', 'option' ) : '';

$show_newsletter = $enable_nl && ( $nl_heading || $nl_text || $newsletter_html );

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'prcw-footer' ) );
?>
<footer <?php echo $wrapper_attributes; ?>>

  <?php
  if ( function_exists( 'prcw_should_render_global_sponsors' ) && prcw_should_render_global_sponsors() && function_exists( 'prcw_get_global_sponsors_config' ) && function_exists( 'prcw_render_sponsors_markup' ) ) {
      $gs_cfg = prcw_get_global_sponsors_config();
      if ( ! empty( $gs_cfg['sponsors'] ) ) {
          if ( function_exists( 'generate_block_asset_handle' ) ) {
              wp_enqueue_style( generate_block_asset_handle( 'prcw/sponsors', 'style' ) );
              wp_enqueue_script( generate_block_asset_handle( 'prcw/sponsors', 'viewScript' ) );
          }
          prcw_render_sponsors_markup( $gs_cfg['title'], $gs_cfg['sponsors'], $gs_cfg['autoplay_ms'] );
      }
  }
  ?>

  <?php if ( $show_newsletter ) : ?>
    <div id="newsletter" class="prcw-footer__newsletter">
      <div class="prcw-footer__newsletter-inner">
        <?php if ( $nl_heading ) : ?>
          <h3 class="prcw-footer__nl-heading"><?php echo esc_html( $nl_heading ); ?></h3>
        <?php endif; ?>

        <?php if ( $nl_text ) : ?>
          <p class="prcw-footer__nl-text"><?php echo esc_html( $nl_text ); ?></p>
        <?php endif; ?>

        <?php if ( $newsletter_html ) : ?>
          <div class="prcw-footer__form">
            <?php echo $newsletter_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered by CF7 shortcode ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

  <div class="prcw-footer__bar">
    <div class="prcw-footer__bar-inner">

      <div class="prcw-footer__bar-left">
        <?php if ( is_array( $logo ) && ! empty( $logo['url'] ) ) : ?>
          <img class="prcw-footer__logo" src="<?php echo esc_url( $logo['url'] ); ?>" alt="<?php echo esc_attr( ! empty( $logo['alt'] ) ? $logo['alt'] : 'Puerto Rico Cocktail Week' ); ?>">
        <?php endif; ?>

        <?php if ( $copyright ) : ?>
          <span class="prcw-footer__copyright"><?php echo esc_html( $copyright ); ?></span>
        <?php endif; ?>

        <?php if ( $terms_label && $terms_url ) : ?>
          <a class="prcw-footer__terms" href="<?php echo esc_url( $terms_url ); ?>"><?php echo esc_html( $terms_label ); ?></a>
        <?php endif; ?>
      </div>

      <div class="prcw-footer__bar-right">
        <?php if ( $fb_url || $ig_url ) : ?>
          <ul class="prcw-footer__social">
            <?php if ( $fb_url ) : ?>
              <li><a href="<?php echo esc_url( $fb_url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Facebook"><?php echo function_exists( 'prcw_render_icon' ) ? prcw_render_icon( 'facebook' ) : 'FB'; ?></a></li>
            <?php endif; ?>
            <?php if ( $ig_url ) : ?>
              <li><a href="<?php echo esc_url( $ig_url ); ?>" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><?php echo function_exists( 'prcw_render_icon' ) ? prcw_render_icon( 'instagram' ) : 'IG'; ?></a></li>
            <?php endif; ?>
          </ul>
        <?php endif; ?>

        <?php if ( function_exists( 'pll_the_languages' ) ) : ?>
          <div class="prcw-footer__lang">
            <?php echo pll_the_languages( array( 'echo' => 0 ) ); ?>
          </div>
        <?php endif; ?>

        <button class="prcw-footer__scroll-top" aria-label="Volver arriba" onclick="window.scrollTo({top:0,behavior:'smooth'})">
          ↑
        </button>
      </div>

    </div>
  </div>

</footer>
