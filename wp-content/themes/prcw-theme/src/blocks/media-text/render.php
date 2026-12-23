<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! function_exists( 'get_field' ) ) {
    return;
}

$media_position = get_field( 'media_position' ) ?: 'right';
$media_type      = get_field( 'media_type' ) ?: 'image';
$image           = get_field( 'image' );
$video_url       = get_field( 'video_url' );
$large_title     = get_field( 'large_title' );
$title           = get_field( 'title' );
$paragraph       = get_field( 'paragraph' );
$button_label    = get_field( 'button_label' );
$button_url      = get_field( 'button_url' );
$top_heading    = get_field( 'top_heading' );
$rich_paragraph = get_field( 'rich_paragraph' );
$content_align       = get_field( 'content_align' ) ?: 'left';
$background_override = get_field( 'background_override' );
$row_width = get_field( 'row_width' ) ?: 'full';

$wrapper_classes = 'prcw-media-text prcw-media-text--media-' . esc_attr( $media_position ) . ' prcw-media-text--align-' . esc_attr( $content_align );

$wrapper_attributes = get_block_wrapper_attributes( array(
    'class' => $wrapper_classes,
) );

$row_style = $background_override ? ' style="background: ' . esc_attr( $background_override ) . ';"' : '';
?>
<div <?php echo $wrapper_attributes; ?>>

  <?php if ( $top_heading ) : ?>
    <h2 class="prcw-media-text__top-heading"><?php echo esc_html( $top_heading ); ?></h2>
  <?php endif; ?>

  <div class="prcw-media-text__row prcw-media-text__row--<?php echo esc_attr( $row_width ); ?>"<?php echo $row_style; ?>>

  <div class="prcw-media-text__media">
    <?php if ( 'video' === $media_type && $video_url ) : ?>
      <?php
      $youtube_id = '';
      if ( preg_match( '~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', (string) $video_url, $yt_matches ) ) {
          $youtube_id = $yt_matches[1];
      }
      ?>
      <?php if ( $youtube_id ) : ?>
        <?php
        $video_title = $title ?: 'Puerto Rico Cocktail Week';
        $poster_url  = 'https://i.ytimg.com/vi/' . $youtube_id . '/hqdefault.jpg';
        ?>
        <div
          class="prcw-media-text__video-wrap prcw-media-text__video-wrap--youtube"
          data-youtube-id="<?php echo esc_attr( $youtube_id ); ?>"
          data-video-title="<?php echo esc_attr( $video_title ); ?>"
        >
          <button
            type="button"
            class="prcw-media-text__video-trigger"
            aria-label="<?php echo esc_attr( sprintf( __( 'Play video: %s', 'prcw-theme' ), $video_title ) ); ?>"
          >
            <img
              class="prcw-media-text__video-poster"
              src="<?php echo esc_url( $poster_url ); ?>"
              alt="<?php echo esc_attr( $video_title ); ?>"
              loading="lazy"
              decoding="async"
            >
            <span class="prcw-media-text__video-play" aria-hidden="true">
              <svg viewBox="0 0 68 48" width="68" height="48" focusable="false">
                <path class="prcw-media-text__video-play-bg" d="M66.52 7.74c-.78-2.93-2.49-5.41-5.42-6.19C55.79.13 34 0 34 0S12.21.13 6.9 1.55c-2.93.78-4.63 3.26-5.42 6.19C.06 13.05 0 24 0 24s.06 10.95 1.48 16.26c.78 2.93 2.49 5.41 5.42 6.19C12.21 47.87 34 48 34 48s21.79-.13 27.1-1.55c2.93-.78 4.64-3.26 5.42-6.19C67.94 34.95 68 24 68 24s-.06-10.95-1.48-16.26z" fill="#f00"/>
                <path d="M45 24 27 14v20" fill="#fff"/>
              </svg>
            </span>
          </button>
        </div>
      <?php else : ?>
        <div class="prcw-media-text__video-wrap">
          <?php echo wp_oembed_get( $video_url ); ?>
        </div>
      <?php endif; ?>
    <?php elseif ( 'image' === $media_type && $image ) : ?>
      <?php
      echo function_exists( 'prcw_render_acf_image' )
          ? prcw_render_acf_image(
              $image,
              'large',
              array(
                  'class'    => 'prcw-media-text__image',
                  'decoding' => 'async',
                  'sizes'    => '(min-width: 768px) 50vw, 100vw',
              )
          )
          : sprintf( '<img class="prcw-media-text__image" src="%s" alt="%s" decoding="async">', esc_url( $image['url'] ), esc_attr( $image['alt'] ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
      ?>
    <?php endif; ?>
  </div>

  <div class="prcw-media-text__content">
    <?php if ( $title ) : ?>
      <h2 class="prcw-media-text__title <?php echo $large_title ? 'prcw-media-text__title--large' : ''; ?>">
        <?php echo esc_html( $title ); ?>
      </h2>
    <?php endif; ?>

    <?php if ( $rich_paragraph ) : ?>
  <div class="prcw-media-text__paragraph">
    <?php echo wp_kses_post( $rich_paragraph ); ?>
  </div>
<?php elseif ( $paragraph ) : ?>
  <div class="prcw-media-text__paragraph">
    <?php echo wp_kses_post( wpautop( $paragraph ) ); ?>
  </div>
<?php endif; ?>

    <?php if ( $button_label && $button_url ) : ?>
      <a class="prcw-media-text__button" href="<?php echo esc_url( $button_url ); ?>">
        <?php echo esc_html( $button_label ); ?>
      </a>
    <?php endif; ?>
  </div>
</div>
</div>
