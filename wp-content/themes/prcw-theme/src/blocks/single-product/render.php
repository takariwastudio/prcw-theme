<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'wc_get_product' ) ) {
    if ( is_admin() ) {
        echo '<div class="prcw-single-product--editor-placeholder"><p>' . esc_html__( 'WooCommerce debe estar activo para mostrar la ficha de producto.', 'prcw-theme' ) . '</p></div>';
    }
    return;
}

$product_id = get_the_ID();
$wc_product = $product_id ? wc_get_product( $product_id ) : false;

if ( ! $wc_product || ! is_a( $wc_product, 'WC_Product' ) ) {
    if ( is_admin() ) {
        echo '<div class="prcw-single-product--editor-placeholder"><h3>PRCW Single Product</h3><p>' . esc_html__( 'Vista previa de plantilla: se renderizará automáticamente con la imagen, precio, formulario y detalles de cada producto.', 'prcw-theme' ) . '</p></div>';
    }
    return;
}

wp_enqueue_script( 'wc-single-product' );
wp_enqueue_script( 'wc-add-to-cart' );
if ( $wc_product->is_type( 'variable' ) ) {
    wp_enqueue_script( 'wc-add-to-cart-variation' );
}

global $product;
$previous_product = $product ?? null;
$product          = $wc_product;

// Categorías como badges limpios (sin enlaces hacia archivos vacíos de tienda)
$category_names = array();
$terms          = get_the_terms( $wc_product->get_id(), 'product_cat' );
if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
    foreach ( $terms as $term ) {
        if ( 'uncategorized' !== $term->slug ) {
            $category_names[] = $term->name;
        }
    }
}

// Imagen principal + galería
$main_image_id  = $wc_product->get_image_id();
$gallery_ids    = $wc_product->get_gallery_image_ids();
$all_image_ids  = array_values( array_unique( array_filter( array_merge( array( $main_image_id ), $gallery_ids ) ) ) );

$title             = $wc_product->get_name();
$price_html        = $wc_product->get_price_html();
$short_description = $wc_product->get_short_description();
$full_description  = $wc_product->get_description();

$clean_short = trim( wp_strip_all_tags( $short_description ) );
$clean_full  = trim( wp_strip_all_tags( $full_description ) );
$show_full   = ( '' !== $clean_full && $clean_full !== $clean_short );

// Captura el formulario nativo de compra (dispara todos los hooks de Tickera, WPC Name Your Price, Bundles, etc.)
$cart_form_html = '';
if ( ! is_admin() && function_exists( 'woocommerce_template_single_add_to_cart' ) ) {
    ob_start();
    woocommerce_template_single_add_to_cart();
    $cart_form_html = trim( ob_get_clean() );
}
$has_cart_form = ( false !== strpos( $cart_form_html, '<form' ) );

$wrapper_attributes = get_block_wrapper_attributes( array( 'class' => 'prcw-single-product-shell alignfull' ) );
?>
<section <?php echo $wrapper_attributes; ?>>
  <div class="prcw-single-product__container">

    <?php if ( ! is_admin() && function_exists( 'wc_print_notices' ) ) : ?>
      <div class="prcw-single-product__notices woocommerce">
        <?php do_action( 'woocommerce_before_single_product' ); ?>
      </div>
    <?php endif; ?>

    <div id="product-<?php echo esc_attr( $wc_product->get_id() ); ?>" <?php wc_product_class( 'prcw-single-product__card', $wc_product ); ?>>

      <div class="prcw-single-product__grid">

        <div class="prcw-single-product__media">
          <div class="prcw-single-product__main-image">
            <?php if ( $wc_product->is_on_sale() ) : ?>
              <span class="prcw-single-product__badge prcw-single-product__badge--sale">
                <?php esc_html_e( 'Sale', 'prcw-theme' ); ?>
              </span>
            <?php elseif ( ! $wc_product->is_in_stock() ) : ?>
              <span class="prcw-single-product__badge prcw-single-product__badge--soldout">
                <?php esc_html_e( 'Sold Out', 'prcw-theme' ); ?>
              </span>
            <?php endif; ?>

            <?php if ( $main_image_id ) : ?>
              <?php echo wp_get_attachment_image( $main_image_id, 'large', false, array( 'class' => 'prcw-single-product__img' ) ); ?>
            <?php elseif ( function_exists( 'wc_placeholder_img' ) ) : ?>
              <?php echo wc_placeholder_img( 'large' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            <?php endif; ?>
          </div>

          <?php if ( count( $all_image_ids ) > 1 ) : ?>
            <div class="prcw-single-product__thumbs">
              <?php foreach ( $all_image_ids as $index => $img_id ) :
                $full_src = wp_get_attachment_image_url( $img_id, 'large' );
                $img_alt  = get_post_meta( $img_id, '_wp_attachment_image_alt', true ) ?: $title;
                if ( ! $full_src ) {
                    continue;
                }
              ?>
                <button
                  type="button"
                  class="prcw-single-product__thumb <?php echo 0 === $index ? 'is-active' : ''; ?>"
                  data-full-src="<?php echo esc_url( $full_src ); ?>"
                  data-full-alt="<?php echo esc_attr( $img_alt ); ?>"
                  aria-label="<?php echo esc_attr( sprintf( __( 'Ver imagen %d', 'prcw-theme' ), $index + 1 ) ); ?>"
                >
                  <?php echo wp_get_attachment_image( $img_id, 'thumbnail' ); ?>
                </button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>

        <div class="prcw-single-product__summary">

          <?php if ( ! empty( $category_names ) ) : ?>
            <div class="prcw-single-product__categories">
              <?php foreach ( $category_names as $cat_name ) : ?>
                <span class="prcw-single-product__category-pill"><?php echo esc_html( $cat_name ); ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <h1 class="prcw-single-product__title"><?php echo esc_html( $title ); ?></h1>

          <?php if ( $price_html ) : ?>
            <div class="prcw-single-product__price">
              <?php echo wp_kses_post( $price_html ); ?>
            </div>
          <?php endif; ?>

          <?php if ( $short_description ) : ?>
            <div class="prcw-single-product__excerpt">
              <?php echo wp_kses_post( wpautop( $short_description ) ); ?>
            </div>
          <?php elseif ( $full_description && ! $show_full ) : ?>
            <div class="prcw-single-product__excerpt">
              <?php echo wp_kses_post( wpautop( $full_description ) ); ?>
            </div>
          <?php endif; ?>

          <?php if ( $has_cart_form ) : ?>
            <div class="prcw-single-product__purchase woocommerce">
              <?php echo $cart_form_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Native WooCommerce add-to-cart template ?>
            </div>

            <div class="prcw-single-product__trust">
              <?php if ( function_exists( 'prcw_render_icon' ) ) : ?>
                <span class="prcw-single-product__trust-icon"><?php echo prcw_render_icon( 'shield' ); ?></span>
              <?php endif; ?>
              <span><?php esc_html_e( 'Secure checkout via PayPal & ATH Móvil', 'prcw-theme' ); ?></span>
            </div>
          <?php else : ?>
            <div class="prcw-single-product__unavailable">
              <?php if ( $cart_form_html ) : ?>
                <?php echo wp_kses_post( $cart_form_html ); ?>
              <?php else : ?>
                <p><?php esc_html_e( 'Tickets or registration for this item are currently unavailable.', 'prcw-theme' ); ?></p>
              <?php endif; ?>
            </div>
          <?php endif; ?>

        </div>

      </div>

      <?php if ( $show_full ) : ?>
        <div class="prcw-single-product__details">
          <div class="prcw-single-product__details-header">
            <span class="prcw-single-product__details-accent" aria-hidden="true"></span>
            <h2 class="prcw-single-product__details-title"><?php esc_html_e( 'Event & Product Details', 'prcw-theme' ); ?></h2>
          </div>
          <div class="prcw-single-product__details-body">
            <?php echo wp_kses_post( apply_filters( 'the_content', $full_description ) ); ?>
          </div>
        </div>
      <?php endif; ?>

    </div>

    <?php if ( ! is_admin() ) : ?>
      <?php do_action( 'woocommerce_after_single_product' ); ?>
    <?php endif; ?>

  </div>
</section>
<?php
$product = $previous_product;
