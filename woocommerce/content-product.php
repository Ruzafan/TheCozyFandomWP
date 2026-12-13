<?php
/**
 * Product Card – Cozy Fandom Design
 * Template override: woocommerce/content-product.php
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( empty( $product ) || ! $product->is_visible() ) {
    return;
}

/* Optional args when rendered through cozy_render_product_grid() (home,
   blog, empty cart) rather than the shop loop:
   $cozy_badge (e.g. "✨ Nuevo"), $cozy_rank (top-sellers position) and
   $cozy_lazy (grid is below the fold, so don't let WP mark it eager/high). */
$cozy_badge = isset( $cozy_badge ) ? (string) $cozy_badge : '';
$cozy_rank  = isset( $cozy_rank ) ? absint( $cozy_rank ) : 0;
$cozy_img   = [ 'class' => 'bg-white w-full h-full object-contain' ];
if ( ! empty( $cozy_lazy ) ) {
    $cozy_img['loading'] = 'lazy';
}
?>

<li <?php wc_product_class( 'bg-white rounded-[24px] overflow-hidden border border-cozy-sand shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 flex flex-col', $product ); ?>
    data-ga-item-id="<?php echo absint( $product->get_id() ); ?>"
    data-ga-item-name="<?php echo esc_attr( $product->get_name() ); ?>"
    data-ga-item-price="<?php echo esc_attr( $product->get_price() ); ?>"
    data-ga-item-position="<?php echo isset( $GLOBALS['cozy_ga_loop_index'] ) ? absint( $GLOBALS['cozy_ga_loop_index']++ ) + 1 : ''; ?>">

    <!-- Full-bleed image -->
    <div class="relative">
        <a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="block no-underline">
            <div class="bg-white h-40 sm:h-52 lg:h-64 overflow-hidden">
                <?php echo $product->get_image( 'woocommerce_thumbnail', $cozy_img ); ?>
            </div>
        </a>

        <?php if ( $cozy_rank > 0 ) : ?>
        <span class="absolute top-2 left-2 w-8 h-8 bg-cozy-coffee rounded-[10px] flex items-center justify-center text-xs font-bold text-white/80 leading-none shadow-md pointer-events-none z-[1]">
            <?php echo absint( $cozy_rank ); ?>
        </span>
        <?php elseif ( $product->is_on_sale() ) : ?>
        <span class="absolute top-2 left-2 bg-cozy-mint text-cozy-coffee text-[11px] font-bold px-2.5 py-1 rounded-full uppercase tracking-wider pointer-events-none z-[1]">
            <?php esc_html_e( 'Oferta', 'woocommerce' ); ?>
        </span>
        <?php elseif ( ! $product->is_in_stock() ) : ?>
        <span class="absolute top-2 left-2 bg-cozy-sand text-cozy-coffee/70 text-[11px] font-bold px-2.5 py-1 rounded-full uppercase tracking-wider pointer-events-none z-[1]">
            <?php esc_html_e( 'Agotado', 'woocommerce' ); ?>
        </span>
        <?php elseif ( '' !== $cozy_badge ) : ?>
        <span class="absolute top-2 left-2 bg-cozy-mint text-cozy-coffee text-[11px] font-bold px-2.5 py-1 rounded-full uppercase tracking-wider pointer-events-none z-[1]">
            <?php echo esc_html( $cozy_badge ); ?>
        </span>
        <?php endif; ?>

        <button type="button" data-action="toggle-favorite"
                class="cozy-fav-btn cozy-fav-icon absolute top-2 right-2 z-10 w-10 h-10 rounded-full bg-white/80 backdrop-blur-sm flex items-center justify-center text-cozy-coffee/40 hover:text-red-400 hover:bg-white shadow-sm"
                data-product-id="<?php echo absint( $product->get_id() ); ?>"
                data-product-name="<?php echo esc_attr( $product->get_name() ); ?>"
                data-product-price="<?php echo esc_attr( $product->get_price() ); ?>"
                aria-label="<?php esc_attr_e( 'Guardar en favoritos', 'woocommerce' ); ?>">
            <svg class="cozy-fav-heart" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        </button>
    </div>

    <!-- Content -->
    <div class="p-2.5 sm:p-4 flex flex-col gap-2 flex-grow">

        <h3 class="font-bold text-xs sm:text-[13px] text-cozy-coffee/80 uppercase leading-snug flex-grow m-0">
            <a href="<?php echo esc_url( $product->get_permalink() ); ?>"
               class="hover:text-cozy-mintInk transition-colors no-underline">
                <?php echo esc_html( $product->get_name() ); ?>
            </a>
        </h3>

        <?php if ( function_exists( 'cozy_is_blind_box_product' ) && cozy_is_blind_box_product( $product ) ) : ?>
        <p class="m-0 text-[11px] font-medium text-cozy-mintInk bg-cozy-mintLight/80 border border-cozy-mint/25 rounded-lg px-2 py-0.5 self-start leading-snug">
            1 unidad aleatoria (caja sorpresa)
        </p>
        <?php endif; ?>

        <?php
        $rating_count = $product->get_rating_count();
        $average      = $product->get_average_rating();
        if ( $rating_count > 0 ) :
        ?>
        <div class="flex items-center gap-1 text-[11px] text-cozy-coffee/60 my-0.5">
            <span class="text-amber-400 flex items-center gap-0.5" aria-hidden="true">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1" class="text-amber-400"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            </span>
            <span class="font-bold text-cozy-coffee/80"><?php echo esc_html( number_format( (float) $average, 1 ) ); ?></span>
            <span class="text-cozy-coffee/40 text-[10px]">(<?php echo esc_html( $rating_count ); ?>)</span>
        </div>
        <?php endif; ?>

        <?php /* flex-wrap: in narrow grid cells (4 columns beside the filters
                 sidebar) the button drops under the price instead of being clipped. */ ?>
        <div class="flex flex-wrap items-center justify-between gap-1.5 pt-2 border-t border-cozy-sand/50">
            <span class="text-sm font-bold text-cozy-coffee shrink-0">
                <?php echo $product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
            </span>
            <?php $is_ajax = $product->is_type( 'simple' ) && $product->is_in_stock() && $product->is_purchasable(); ?>
            <a href="<?php echo esc_url( $is_ajax ? $product->get_permalink() : $product->add_to_cart_url() ); ?>" rel="nofollow"
               <?php if ( $is_ajax ) : ?>
               data-product_id="<?php echo absint( $product->get_id() ); ?>"
               data-product_sku="<?php echo esc_attr( $product->get_sku() ); ?>"
               data-product-name="<?php echo esc_attr( $product->get_name() ); ?>"
               data-product-price="<?php echo esc_attr( $product->get_price() ); ?>"
               data-quantity="1"
               <?php endif; ?>
               aria-label="<?php echo esc_attr( ( $is_ajax ? 'Añadir al carrito: ' : 'Ver ' ) . $product->get_name() ); ?>"
               class="<?php echo $product->is_in_stock() ? 'bg-cozy-mint hover:bg-cozy-mintDark text-cozy-coffee' : 'bg-cozy-sand text-cozy-coffee/60 pointer-events-none'; ?> <?php echo $is_ajax ? 'add_to_cart_button ajax_add_to_cart' : ''; ?> ml-auto px-3 sm:px-3.5 py-2 rounded-full text-xs font-bold transition-colors flex items-center gap-1 no-underline shrink-0">
                <?php echo cozy_icon( $is_ajax ? 'basket-shopping' : ( $product->is_in_stock() ? 'eye' : 'ban' ), '12' ); ?>
                <span class="hidden sm:inline"><?php echo $is_ajax ? 'Añadir' : ( $product->is_in_stock() ? 'Ver opciones' : 'Sin stock' ); ?></span>
                <span class="sm:hidden"><?php echo $is_ajax ? '+' : ( $product->is_in_stock() ? 'Ver' : '—' ); ?></span>
            </a>
        </div>

    </div>

</li>
