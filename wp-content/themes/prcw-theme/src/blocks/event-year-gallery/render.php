<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'get_field' ) ) {
    return;
}

$post_id     = get_the_ID();
$label       = prcw_get_event_year_label( $post_id );
$description = get_field( 'description', $post_id );
$folder_path = get_field( 'dropbox_folder_path', $post_id );
$photos      = prcw_get_cloudinary_photos( $folder_path );

$lightbox_items = array_map( function( $photo ) {
    return array(
        'full'     => $photo['full'],
        'download' => $photo['download'],
        'filename' => $photo['filename'],
        'alt'      => $photo['alt'],
    );
}, $photos );

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'prcw-event-year-gallery' ) );
?>
<div <?php echo $wrapper_attributes; ?>>
  <div class="prcw-event-year-gallery__inner">

    <?php if ( $label || $description ) : ?>
      <header class="prcw-event-year-gallery__header">
        <?php if ( $label ) : ?>
          <h1 class="prcw-event-year-gallery__title"><?php echo esc_html( $label ); ?></h1>
        <?php endif; ?>

        <?php if ( $description ) : ?>
          <p class="prcw-event-year-gallery__desc"><?php echo esc_html( $description ); ?></p>
        <?php endif; ?>
      </header>
    <?php endif; ?>

    <?php if ( ! empty( $photos ) ) : ?>
      <div class="prcw-event-year-gallery__grid">
        <?php foreach ( $photos as $index => $photo ) : ?>
          <button
            type="button"
            class="prcw-event-year-gallery__photo"
            data-lightbox-index="<?php echo esc_attr( $index ); ?>"
            aria-label="<?php echo esc_attr( sprintf( 'View photo %d of %d', $index + 1, count( $photos ) ) ); ?>"
          >
            <img
              src="<?php echo esc_url( $photo['thumb'] ); ?>"
              alt="<?php echo esc_attr( $photo['alt'] ); ?>"
              loading="lazy"
              decoding="async"
            >
          </button>
        <?php endforeach; ?>
      </div>

      <div
        class="prcw-event-year-gallery__lightbox"
        role="dialog"
        aria-modal="true"
        aria-hidden="true"
        aria-label="<?php echo esc_attr( $label ? $label . ' photo viewer' : 'Photo viewer' ); ?>"
      >
        <div class="prcw-event-year-gallery__lightbox-topbar">
          <span class="prcw-event-year-gallery__lightbox-counter" aria-live="polite"></span>

          <div class="prcw-event-year-gallery__lightbox-actions">
            <a
              href="#"
              download
              class="prcw-event-year-gallery__lightbox-download"
              aria-label="Download photo"
            >
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <polyline points="7 10 12 15 17 10" />
                <line x1="12" y1="15" x2="12" y2="3" />
              </svg>
              <span>Download</span>
            </a>

            <button
              type="button"
              class="prcw-event-year-gallery__lightbox-close"
              aria-label="Close"
            >&times;</button>
          </div>
        </div>

        <button
          type="button"
          class="prcw-event-year-gallery__lightbox-prev"
          aria-label="Previous photo"
        >
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="15 18 9 12 15 6" />
          </svg>
        </button>

        <div class="prcw-event-year-gallery__lightbox-stage">
          <img class="prcw-event-year-gallery__lightbox-img" src="" alt="">
        </div>

        <button
          type="button"
          class="prcw-event-year-gallery__lightbox-next"
          aria-label="Next photo"
        >
          <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="9 18 15 12 9 6" />
          </svg>
        </button>
      </div>

      <script type="application/json" class="prcw-event-year-gallery__data">
        <?php echo wp_json_encode( array_values( $lightbox_items ) ); ?>
      </script>
    <?php else : ?>
      <p class="prcw-event-year-gallery__empty">Photos coming soon!</p>
    <?php endif; ?>

  </div>
</div>