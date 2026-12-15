<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'get_field' ) ) {
    return;
}

$last_events_heading  = get_field( 'last_events_heading' ) ?: 'LAST EVENTS';
$featured_button_text = get_field( 'featured_button_text' ) ?: 'VIEW GALLERY';

$split    = prcw_get_event_years_split();
$featured = $split['featured'];
$recent   = $split['recent'];
$archive  = $split['archive'];

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'prcw-events-archive' ) );
?>
<div <?php echo $wrapper_attributes; ?>>
  <div class="prcw-events-archive__inner">

    <?php if ( $featured ) :
      $featured_id    = $featured->ID;
      $featured_label = prcw_get_event_year_label( $featured_id );
      $featured_desc  = get_field( 'description', $featured_id );
      $featured_cover = prcw_get_event_year_cover_url( $featured_id );
      $featured_link  = get_permalink( $featured_id );
    ?>
      <section class="prcw-events-archive__featured">
        <a href="<?php echo esc_url( $featured_link ); ?>" class="prcw-events-archive__featured-media" aria-label="<?php echo esc_attr( $featured_label ); ?>">
          <?php if ( $featured_cover ) : ?>
            <img src="<?php echo esc_url( $featured_cover ); ?>" alt="<?php echo esc_attr( $featured_label ); ?>" loading="eager">
          <?php else : ?>
            <span class="prcw-events-archive__placeholder" aria-hidden="true"></span>
          <?php endif; ?>
        </a>

        <div class="prcw-events-archive__featured-content">
          <h2 class="prcw-events-archive__featured-title">
            <a href="<?php echo esc_url( $featured_link ); ?>">
              <?php echo esc_html( $featured_label ); ?>
            </a>
          </h2>

          <?php if ( $featured_desc ) : ?>
            <p class="prcw-events-archive__featured-desc"><?php echo esc_html( $featured_desc ); ?></p>
          <?php endif; ?>

          <div class="prcw-events-archive__featured-actions">
            <a href="<?php echo esc_url( $featured_link ); ?>" class="prcw-events-archive__button">
              <?php echo esc_html( $featured_button_text ); ?>
            </a>
          </div>
        </div>
      </section>
    <?php endif; ?>

    <?php if ( ! empty( $recent ) ) : ?>
      <section class="prcw-events-archive__recent">
        <div class="prcw-events-archive__cards">
          <?php foreach ( $recent as $post ) :
            $post_id = $post->ID;
            $label   = prcw_get_event_year_label( $post_id );
            $cover   = prcw_get_event_year_cover_url( $post_id );
            $link    = get_permalink( $post_id );
          ?>
            <article class="prcw-events-archive__card">
              <a href="<?php echo esc_url( $link ); ?>" class="prcw-events-archive__card-media" aria-label="<?php echo esc_attr( $label ); ?>">
                <?php if ( $cover ) : ?>
                  <img src="<?php echo esc_url( $cover ); ?>" alt="<?php echo esc_attr( $label ); ?>" loading="lazy">
                <?php else : ?>
                  <span class="prcw-events-archive__placeholder" aria-hidden="true"></span>
                <?php endif; ?>
              </a>

              <h3 class="prcw-events-archive__card-title">
                <a href="<?php echo esc_url( $link ); ?>">
                  <?php echo esc_html( $label ); ?>
                </a>
              </h3>
            </article>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>

    <?php if ( ! empty( $archive ) ) : ?>
      <section class="prcw-events-archive__archive">
        <h2 class="prcw-events-archive__archive-heading"><?php echo esc_html( $last_events_heading ); ?></h2>

        <ul class="prcw-events-archive__archive-list">
          <?php foreach ( $archive as $post ) :
            $post_id      = $post->ID;
            $label        = prcw_get_event_year_label( $post_id );
            $external_url = get_field( 'archive_dropbox_url', $post_id );
            $is_external  = ! empty( $external_url );
            $href         = $is_external ? $external_url : get_permalink( $post_id );
          ?>
            <li class="prcw-events-archive__archive-item">
              <a
                href="<?php echo esc_url( $href ); ?>"
                class="prcw-events-archive__archive-link"
                <?php if ( $is_external ) : ?>
                  target="_blank" rel="noopener noreferrer"
                <?php endif; ?>
              >
                <span><?php echo esc_html( $label ); ?></span>
                <span class="prcw-events-archive__archive-arrow" aria-hidden="true">&rarr;</span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>

    <?php if ( ! $featured && empty( $recent ) && empty( $archive ) ) : ?>
      <p class="prcw-events-archive__empty">Galleries coming soon!</p>
    <?php endif; ?>

  </div>
</div>