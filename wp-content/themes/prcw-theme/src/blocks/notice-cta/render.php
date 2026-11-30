<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'get_field' ) ) {
    return;
}

$button_label  = get_field( 'button_label' ) ?: 'APPLY HERE';
$button_url    = get_field( 'button_url' );
$icon          = get_field( 'icon' ) ?: 'alert-circle';
$text          = get_field( 'text' );
$link_label    = get_field( 'link_label' );
$link_action   = get_field( 'link_action' ) ?: 'url';
$link_url      = get_field( 'link_url' );
$modal_title   = get_field( 'modal_title' );
$modal_content = get_field( 'modal_content' );

$is_modal  = ( 'modal' === $link_action ) && $link_label && ( $modal_title || $modal_content );
$modal_uid = $is_modal ? wp_unique_id( 'prcw-notice-modal-' ) : '';

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'prcw-notice-cta' ) );
?>
<div <?php echo $wrapper_attributes; ?>>
  <div class="prcw-notice-cta__inner">

    <?php if ( $button_label && $button_url ) : ?>
      <a class="prcw-notice-cta__button" href="<?php echo esc_url( $button_url ); ?>">
        <?php echo esc_html( $button_label ); ?>
      </a>
    <?php endif; ?>

    <?php if ( $icon ) : ?>
      <span class="prcw-notice-cta__icon"><?php echo prcw_render_icon( $icon ); ?></span>
    <?php endif; ?>

    <?php if ( $text ) : ?>
      <div class="prcw-notice-cta__text"><?php echo wp_kses_post( wpautop( $text ) ); ?></div>
    <?php endif; ?>

    <?php if ( $is_modal ) : ?>
      <button
        type="button"
        class="prcw-notice-cta__link prcw-notice-cta__link--modal"
        aria-haspopup="dialog"
        aria-controls="<?php echo esc_attr( $modal_uid ); ?>"
        aria-expanded="false"
      >
        <?php echo esc_html( $link_label ); ?>
      </button>
    <?php elseif ( $link_label && $link_url ) : ?>
      <a class="prcw-notice-cta__link" href="<?php echo esc_url( $link_url ); ?>">
        <?php echo esc_html( $link_label ); ?>
      </a>
    <?php endif; ?>

  </div>

  <?php if ( $is_modal && ! is_admin() ) : ?>
    <div
      id="<?php echo esc_attr( $modal_uid ); ?>"
      class="prcw-notice-cta__modal"
      role="dialog"
      aria-modal="true"
      <?php echo $modal_title ? 'aria-labelledby="' . esc_attr( $modal_uid . '-title' ) . '"' : ''; ?>
      hidden
    >
      <div class="prcw-notice-cta__modal-overlay" data-modal-close></div>
      <div class="prcw-notice-cta__modal-dialog">
        <div class="prcw-notice-cta__modal-header">
          <?php if ( $modal_title ) : ?>
            <h3 id="<?php echo esc_attr( $modal_uid . '-title' ); ?>" class="prcw-notice-cta__modal-title">
              <?php echo esc_html( $modal_title ); ?>
            </h3>
          <?php else : ?>
            <span></span>
          <?php endif; ?>
          <button type="button" class="prcw-notice-cta__modal-close" aria-label="<?php esc_attr_e( 'Cerrar', 'prcw-theme' ); ?>" data-modal-close>
            &times;
          </button>
        </div>
        <?php if ( $modal_content ) : ?>
          <div class="prcw-notice-cta__modal-body">
            <?php echo wp_kses_post( $modal_content ); ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</div>