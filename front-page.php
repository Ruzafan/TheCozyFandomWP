<?php
/**
 * Template Name: Cozy Fandom – Home
 * Front page template for The Cozy Fandom storefront.
 */
get_header();
?>
<div id="cozy-front-page">
<?php

/* License collection cards — each links to its product_brand archive (see cozy_licence_url()) */
$cozy_cats = [
    [
        'title'       => 'El Rincón de Snoopy',
        'licencia'    => 'snoopy',
        'icon'        => cozy_icon( 'paw', '18' ),
        'image'       => get_stylesheet_directory_uri() . '/assets/images/snoopy-heart.webp',
        'description' => 'El beagle más adorable del mundo en tazas, figuras, papelería y mucho más. Todo con ese toque cozy que enamora.',
        'link_text'   => 'Ver colección Snoopy',
        'card_bg'     => 'bg-white',
        'icon_bg'     => 'bg-cozy-mintLight',
        'icon_color'  => 'text-cozy-mint',
        'ring_color'  => 'bg-cozy-mint/10',
    ],
    [
        'title'       => 'Escoge tu Casa',
        'licencia'    => 'harry-potter',
        'icon'        => cozy_icon( 'hat-wizard', '18' ),
        'image'       => get_stylesheet_directory_uri() . '/assets/images/harry-potter.webp',
        'description' => 'Gryffindor, Slytherin, Hufflepuff o Ravenclaw. Llena tu rincón de magia con la colección de Harry Potter.',
        'link_text'   => 'Entrar al castillo',
        'card_bg'     => 'bg-cozy-sand',
        'icon_bg'     => 'bg-white',
        'icon_color'  => 'text-cozy-accent',
        'ring_color'  => 'bg-cozy-accent/10',
    ],
    [
        'title'       => 'La Magia de Disney',
        'licencia'    => 'disney',
        'icon'        => cozy_icon( 'star', '18' ),
        'image'       => get_stylesheet_directory_uri() . '/assets/images/disney.webp',
        'description' => 'Princesas, clásicos y villanos de ensueño. Objetos coleccionables y detalles mágicos para los fans de siempre.',
        'link_text'   => 'Explorar Disney',
        'card_bg'     => 'bg-white',
        'icon_bg'     => 'bg-cozy-mintLight',
        'icon_color'  => 'text-cozy-mint',
        'ring_color'  => 'bg-cozy-mint/10',
    ],
];
?>

<!-- ============================================================ -->
<!--  HERO SECTION + TRUST BADGES                                  -->
<!-- ============================================================ -->
<?php $shop_url = class_exists( 'WooCommerce' ) ? get_permalink( wc_get_page_id( 'shop' ) ) : '#productos'; ?>
<section id="home" class="relative" style="overflow:hidden;">

    <!-- Banner image, fixed height, with overlay copy -->
    <div class="relative w-full h-[60vh] md:h-[80vh]">

        <?php /* Portrait phones only ever see the centre of the 2400px banner (object-cover),
                 so they get a pre-cropped square instead. Media query must match the
                 preload in functions.php (cozy_hero_mobile_media()). */ ?>
        <picture>
            <source media="<?php echo esc_attr( cozy_hero_mobile_media() ); ?>"
                    srcset="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/banner-mobile.webp' ); ?>"
                    width="900" height="900">
            <img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/images/banner.webp' ); ?>"
                 alt="" aria-hidden="true" loading="eager" fetchpriority="high" data-no-lazy="1" data-skip-lazy="1"
                 width="2400" height="1018"
                 class="skip-lazy absolute inset-0 w-full h-full object-cover object-center pointer-events-none select-none">
        </picture>

        <!-- Copy: glass card aligned within max-w-7xl -->
        <div class="relative z-10 h-full flex items-center">
            <div class="w-full max-w-7xl mx-auto px-6 md:px-16">
            <div class="rounded-[28px] p-8 md:p-10 max-w-[460px] shadow-sm"
                 style="background:rgba(255,255,255,0.76); backdrop-filter:blur(14px); -webkit-backdrop-filter:blur(14px);">

                <h1 class="font-serif text-4xl md:text-5xl font-semibold leading-tight text-cozy-coffee m-0 p-0 border-0">
                    Tu rincón friki <span class="italic text-cozy-mintInk font-normal block md:inline">más acogedor</span>
                </h1>
                <p class="text-sm md:text-base text-cozy-coffee/80 leading-relaxed mt-4 mb-6 max-w-sm">
                    Coleccionables bonitos, esenciales aesthetic y detalles con alma para un hogar relajado. Merchandising oficial seleccionado con un toque cálido y sofisticado.
                </p>

                <a href="<?php echo esc_url( $shop_url ); ?>"
                class="inline-flex items-center gap-2 bg-cozy-mint hover:bg-cozy-mintDark text-cozy-coffee font-semibold px-7 py-3.5 rounded-2xl shadow-md hover:shadow-lg transition-all transform hover:-translate-y-0.5">
                    Ver la Colección <?php echo cozy_icon( 'arrow-right', '12' ); ?>
                </a>
            </div>
            </div>
        </div>

    </div>
    <!-- Trust badges: floating card below the banner, on the section's cream background -->
    <div class="px-6 md:px-16 py-8 md:py-10">
        <div class="max-w-7xl mx-auto">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 rounded-[24px] px-6 md:px-10 shadow-sm"
                 style="background:rgba(255,255,255,0.76); backdrop-filter:blur(10px); -webkit-backdrop-filter:blur(10px);">

                <?php
                get_template_part( 'template-parts/trust-badges', null, [
                    'icon_bg_class'   => 'bg-cozy-mintLight',
                    'text_size_title' => 'text-sm',
                    'text_size_desc'  => 'text-xs',
                    'text_desc_muted' => 'text-cozy-coffee/70',
                    'item_class'      => 'py-4 md:py-5',
                    'has_border'      => true,
                ] );
                ?>

            </div>
        </div>
    </div>
</section>

<!-- ============================================================ -->
<!--  NEW PRODUCTS SECTION                                         -->
<!-- ============================================================ -->
<section id="nuevos" class="bg-cozy-sand/50 py-16 px-6 md:px-12 relative rounded-[32px]" style="max-width: 80rem !important;margin: 20px auto 0;">
    <div class="max-w-7xl mx-auto">

        <div class="flex flex-col md:flex-row md:items-end justify-between mb-12">
            <div>
                <span class="text-xs font-bold text-cozy-mintInk uppercase tracking-widest block mb-2">Recién Llegados</span>
                <h2 class="font-serif text-3xl md:text-4xl font-bold text-cozy-coffee">Lo más nuevo en la boutique</h2>
                <p class="text-sm text-cozy-coffee/70 mt-2">Los últimos tesoros en incorporarse a nuestra colección.</p>
            </div>
            <?php if ( class_exists( 'WooCommerce' ) ) : ?>
            <div class="mt-4 md:mt-0">
                <a href="<?php echo esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ); ?>"
                   class="bg-white hover:bg-cozy-mintLight text-cozy-coffee px-5 py-2 rounded-full text-xs font-medium border border-cozy-sand transition-colors">
                    Ver todos los productos →
                </a>
            </div>
            <?php endif; ?>
        </div>

        <div>
        <?php
        $new_pids    = function_exists( 'cozy_get_home_new_product_ids' ) ? cozy_get_home_new_product_ids() : [];
        $new_products = [];
        if ( ! empty( $new_pids ) && function_exists( 'wc_get_product' ) ) {
            foreach ( $new_pids as $pid ) {
                $p = wc_get_product( $pid );
                if ( $p && $p->is_visible() ) {
                    $new_products[] = $p;
                }
            }
        }

        if ( $new_products ) :
            cozy_render_product_grid( $new_products, 'Home: Nuevos', 'quad', function() {
                return [ 'cozy_badge' => '✨ Nuevo' ];
            } );
        else : ?>
            <div class="col-span-4 text-center py-16">
                <?php echo cozy_icon( 'store', '48', 'text-cozy-coffee/20 block mb-4' ); ?>
                <p class="text-cozy-coffee/60 text-sm">Cargando productos... Asegúrate de que WooCommerce está activo y tienes productos publicados.</p>
                <?php if ( current_user_can( 'manage_options' ) ) : ?>
                <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>"
                   class="inline-block mt-4 bg-cozy-mint text-cozy-coffee px-6 py-2 rounded-xl text-sm font-bold">
                    Añadir primer producto
                </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        </div>

    </div>
</section>

<!-- ============================================================ -->
<!--  CATEGORIES SECTION                                           -->
<!-- ============================================================ -->
<section id="categorias" class="py-16 px-6 md:px-12 max-w-7xl mx-auto rounded-[32px]">

    <div class="text-center max-w-2xl mx-auto mb-16">
        <span class="text-xs font-bold text-cozy-mintInk uppercase tracking-widest block mb-2">Universos Favoritos</span>
        <h2 class="font-serif text-3xl md:text-4xl font-bold text-cozy-coffee">Elige tu fandom</h2>
        <p class="text-sm text-cozy-coffee/70 mt-3">Sumérgete en el universo que más te llama. Colecciones pensadas para los fans de verdad.</p>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
    <?php
    foreach ( $cozy_cats as $cat ) :
        // The licence's own archive (/licencia/snoopy/), not a ?licencia= shop filter.
        $cat_url = cozy_licence_url( [ $cat['licencia'] ] );
    ?>
        <a href="<?php echo esc_url( $cat_url ); ?>" class="group <?php echo esc_attr( $cat['card_bg'] ); ?> rounded-[32px] p-8 border border-cozy-sand shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between min-h-[320px] relative overflow-hidden no-underline">
            <?php if ( empty( $cat['image'] ) ) : ?>
            <div class="absolute -right-8 -bottom-8 w-32 h-32 <?php echo esc_attr( $cat['ring_color'] ); ?> rounded-full group-hover:scale-150 transition-transform duration-500" aria-hidden="true"></div>
            <?php endif; ?>
            <?php if ( ! empty( $cat['image'] ) ) : ?>
            <img src="<?php echo esc_url( $cat['image'] ); ?>"
                 alt="" aria-hidden="true" loading="lazy" width="200" height="200"
                 class="absolute object-contain object-bottom pointer-events-none select-none group-hover:scale-105 transition-transform duration-500 z-0"
                 style="width:200px;height:200px;bottom:-8px;right:-8px;">
            <?php endif; ?>
            <div class="relative z-10" <?php echo ! empty( $cat['image'] ) ? 'style="max-width:52%"' : ''; ?>>
                <div class="w-12 h-12 rounded-2xl <?php echo esc_attr( $cat['icon_bg'] ); ?> flex items-center justify-center <?php echo esc_attr( $cat['icon_color'] ); ?> text-lg mb-6">
                    <?php echo $cat['icon']; // Already escaped SVG markup ?>
                </div>
                <h3 class="font-serif text-2xl font-bold text-cozy-coffee mb-2"><?php echo esc_html( $cat['title'] ); ?></h3>
                <p class="text-xs text-cozy-coffee/70 leading-relaxed <?php echo ! empty( $cat['image'] ) ? 'max-w-[160px]' : 'max-w-[200px]'; ?>"><?php echo esc_html( $cat['description'] ); ?></p>
            </div>
            <div class="pt-6 z-10">
                <span class="inline-flex items-center gap-2 text-xs font-bold text-cozy-coffee group-hover:text-cozy-mint transition-colors">
                    <?php echo esc_html( $cat['link_text'] ); ?> <?php echo cozy_icon( 'arrow-right-long', '12', 'group-hover:translate-x-1 transition-transform' ); ?>
                </span>
            </div>
        </a>
    <?php endforeach; ?>
    </div>

</section>

<!-- ============================================================ -->
<!--  TOP SELLS SECTION (products tagged "top-sell")               -->
<!-- ============================================================ -->
<section id="top-ventas" class="relative overflow-hidden bg-gradient-to-br from-cozy-mintLight/80 via-cozy-cream to-cozy-sand/50 py-16 px-6 md:px-12 rounded-[32px] border border-cozy-mint/30 shadow-sm" style="max-width: 80rem !important;margin: 20px auto 0;">

    <!-- Decorative ambient glowing blobs -->
    <div class="absolute -top-20 -right-20 w-72 h-72 bg-cozy-mint/25 rounded-full blur-3xl pointer-events-none" aria-hidden="true"></div>
    <div class="absolute -bottom-20 -left-20 w-72 h-72 bg-cozy-accent/20 rounded-full blur-3xl pointer-events-none" aria-hidden="true"></div>

    <div class="max-w-7xl mx-auto relative z-10">

        <div class="flex flex-col md:flex-row md:items-end justify-between mb-12">
            <div>
                <span class="inline-flex items-center gap-1.5 bg-white/80 backdrop-blur-sm text-cozy-accent text-xs font-bold px-3.5 py-1 rounded-full border border-cozy-accent/20 shadow-xs mb-3">
                    🔥 Los Más Buscados
                </span>
                <h2 class="font-serif text-3xl md:text-4xl font-bold text-cozy-coffee">Top ventas de la comunidad</h2>
                <p class="text-sm text-cozy-coffee/75 mt-2">Los favoritos indiscutibles de nuestros fans cozy.</p>
            </div>
            <?php if ( class_exists( 'WooCommerce' ) ) : ?>
            <div class="mt-4 md:mt-0">
                <a href="<?php echo esc_url( get_permalink( wc_get_page_id( 'shop' ) ) ); ?>"
                   class="inline-flex items-center bg-white hover:bg-cozy-mintLight text-cozy-coffee px-5 py-2.5 rounded-full text-xs font-semibold border border-cozy-sand shadow-sm hover:border-cozy-mint transition-all duration-200">
                    Ver todos los productos →
                </a>
            </div>
            <?php endif; ?>
        </div>

        <!-- Products Grid -->
        <div>
        <?php
        $top_pids     = function_exists( 'cozy_get_home_top_product_ids' ) ? cozy_get_home_top_product_ids() : [];
        $top_products = [];
        if ( ! empty( $top_pids ) && function_exists( 'wc_get_product' ) ) {
            foreach ( $top_pids as $pid ) {
                $p = wc_get_product( $pid );
                if ( $p && $p->is_visible() ) {
                    $top_products[] = $p;
                }
            }
        }

        if ( $top_products ) :
            cozy_render_product_grid( $top_products, 'Home: Top ventas', 'quad', function( $product, $index ) {
                return [ 'cozy_rank' => $index + 1 ];
            } );
        else : ?>
            <div class="col-span-4 text-center py-16">
                <?php echo cozy_icon( 'fire', '48', 'text-cozy-coffee/20 block mb-4' ); ?>
                <p class="text-cozy-coffee/70 text-sm font-medium">Aún no hay productos marcados como "Top Venta".</p>
                <?php if ( current_user_can( 'manage_options' ) ) : ?>
                <p class="text-cozy-coffee/50 text-xs mt-2">Añade la etiqueta <code>top-sell</code> a tus productos más vendidos desde Productos → Editar producto → Etiquetas del producto.</p>
                <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=product' ) ); ?>"
                   class="inline-block mt-4 bg-cozy-mint hover:bg-cozy-mintDark text-cozy-coffee px-6 py-2.5 rounded-xl text-sm font-bold shadow-sm transition-colors">
                    Gestionar productos
                </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        </div>

    </div>
</section>


<?php /* Customer reviews — renders nothing until there are enough (inc/trust-signals.php) */
if ( function_exists( 'cozy_render_home_reviews' ) ) cozy_render_home_reviews(); ?>

<!-- ============================================================ -->
<!--  NEWSLETTER                                                   -->
<!-- ============================================================ -->
<section id="newsletter" class="px-6 md:px-12 py-16 md:py-20 rounded-[32px]">
    <div class="max-w-2xl mx-auto bg-cozy-sand rounded-[40px] px-8 md:px-16 py-16 md:py-20 text-center relative overflow-hidden">

        <!-- Decorative blobs -->
        <div class="absolute -top-16 -left-16 w-64 h-64 bg-cozy-cream rounded-full blur-3xl opacity-60 pointer-events-none" aria-hidden="true"></div>
        <div class="absolute -bottom-16 -right-16 w-64 h-64 bg-cozy-cream rounded-full blur-3xl opacity-60 pointer-events-none" aria-hidden="true"></div>

        <div class="relative z-10 flex flex-col items-center gap-5">

            <!-- Badge -->
            <span class="inline-flex items-center gap-1.5 bg-white text-cozy-accent text-xs font-bold px-4 py-1.5 rounded-full border border-cozy-accent/20">
                ✨ Únete al Cozy Club
            </span>

            <!-- Title -->
            <h2 class="font-serif text-3xl md:text-4xl font-bold text-cozy-coffee leading-tight m-0">
                Un rincón de paz en tu<br> bandeja de entrada.
            </h2>

            <!-- Body -->
            <p class="text-sm md:text-base text-cozy-coffee/80 max-w-md leading-relaxed m-0">
                Apúntate a nuestra newsletter y recibe un <strong>5% de descuento</strong> en tu primer pedido. Cero spam, solo novedades bonitas, tips de decoración geek y ofertas exclusivas para la comunidad.
            </p>

            <!-- Form (Hostinger Reach native subscription block) -->
            <div class="w-full mt-2 cozy-reach-form">
                <?php cozy_reach_subscription_form( 'a87ce047-ee47-4dd0-865a-c37dd40e52d6' ); ?>
            </div>

            <!-- Micro-text -->
            <p class="text-cozy-coffee/60 m-0" style="font-size:11px">
                Prometemos cuidar de tus datos tanto como cuidamos nuestros envíos.
            </p>

        </div>
    </div>
</section>

</div><!-- /#cozy-front-page -->
<?php
get_footer();
