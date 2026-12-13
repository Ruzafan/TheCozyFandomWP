<?php
/**
 * Cozy Fandom Child Theme — functions & definitions
 */

require_once get_stylesheet_directory() . '/inc/cozy-icons.php';
require_once get_stylesheet_directory() . '/inc/coming-soon.php';
require_once get_stylesheet_directory() . '/inc/cozy-events.php';
require_once get_stylesheet_directory() . '/inc/seo-meta-seed.php';
require_once get_stylesheet_directory() . '/inc/licence-landings.php';
require_once get_stylesheet_directory() . '/inc/shop-incentives.php';
require_once get_stylesheet_directory() . '/inc/trust-pages.php';
require_once get_stylesheet_directory() . '/inc/trust-signals.php';
require_once get_stylesheet_directory() . '/inc/review-requests.php';
require_once get_stylesheet_directory() . '/inc/cache-warmer.php';
require_once get_stylesheet_directory() . '/inc/ga4-item-export.php';
require_once get_stylesheet_directory() . '/inc/agent-ready.php';
require_once get_stylesheet_directory() . '/inc/apple-pay-domain.php';

/* ------------------------------------------------------------------ */
/*  RESOURCE PRELOADS (Critical Fonts & LCP Hero Banner)              */
/* ------------------------------------------------------------------ */
/* Viewports where the hero box (60vh tall below md) is narrower than it is
   tall: the square banner-mobile.webp crop then shows exactly what the full
   banner would under object-cover. width/(0.6*height) <= 1  <=>  aspect <= 3/5. */
function cozy_hero_mobile_media() {
    return '(max-width: 767px) and (max-aspect-ratio: 3/5)';
}

add_action( 'wp_head', function() {
    $font_dir = get_stylesheet_directory_uri() . '/assets/fonts/';
    $img_dir  = get_stylesheet_directory_uri() . '/assets/images/';
    ?>
    <link rel="preload" href="<?php echo esc_url( $font_dir . 'PlusJakartaSans-Variable.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?php echo esc_url( $font_dir . 'PlayfairDisplay-Variable.woff2' ); ?>" as="font" type="font/woff2" crossorigin>
    <?php if ( is_front_page() ) : ?>
    <link rel="preload" as="image" href="<?php echo esc_url( $img_dir . 'banner-mobile.webp' ); ?>" media="<?php echo esc_attr( cozy_hero_mobile_media() ); ?>" fetchpriority="high">
    <link rel="preload" as="image" href="<?php echo esc_url( $img_dir . 'banner.webp' ); ?>" media="not all and <?php echo esc_attr( cozy_hero_mobile_media() ); ?>" fetchpriority="high">
    <?php endif; ?>
    <?php
}, 0 );

/* ------------------------------------------------------------------ */
/*  GOOGLE ANALYTICS (GA4) — Consent Mode v2 Advanced                  */
/* ------------------------------------------------------------------ */
/* Consent Mode v2 Advanced: all 4 storage signals default to 'denied'
   before gtag.js loads. With denied consent, gtag.js sends cookieless
   pings (no _ga cookies, ad click IDs redacted) so GA4 can model visits
   and conversions while staying RGPD-compliant. Once the visitor accepts
   cookies, consent updates to 'granted' seamlessly. */
define( 'COZY_GA4_ID', 'G-3KDLH6MJ94' );

add_action( 'wp_head', function() {
    if ( is_admin() ) return;
    ?>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){
            /* Drop Site Kit's stripped WooCommerce add_to_cart duplicate —
               our theme already sends full-fidelity add_to_cart with items[]. */
            if ( arguments[0] === 'event' && arguments[1] === 'add_to_cart'
                 && arguments[2] && arguments[2].googlesitekit_event_provider === 'woocommerce' ) {
                return;
            }
            dataLayer.push(arguments);
        }

        /* Google Consent Mode v2 (default denied until the visitor chooses).
           Pushed before GTM/gtag.js load so both read it immediately. */
        gtag('consent', 'default', {
            ad_storage: 'denied',
            ad_user_data: 'denied',
            ad_personalization: 'denied',
            analytics_storage: 'denied',
            wait_for_update: 500
        });
        gtag('set', 'ads_data_redaction', true);
        gtag('set', 'url_passthrough', true);

        window.cozyParseConsent = function (raw) {
            if ( 'all' === raw )       return { analytics: true,  marketing: true  };
            if ( 'analytics' === raw || 'granted' === raw ) return { analytics: true, marketing: false };
            if ( 'marketing' === raw ) return { analytics: false, marketing: true  };
            if ( 'denied' === raw )    return { analytics: false, marketing: false };
            return null;
        };

        window.cozyGaLoaded = false;
        window.cozyLoadGA = function () {
            if ( window.cozyGaLoaded ) return;
            window.cozyGaLoaded = true;
            /* js/config are queued here, before any event the page pushes
               afterwards — gtag.js drops events that precede their config. */
            gtag('js', new Date());
            gtag('config', '<?php echo esc_js( COZY_GA4_ID ); ?>');
            var s = document.createElement('script');
            s.async = true;
            s.src = 'https://www.googletagmanager.com/gtag/js?id=<?php echo esc_js( COZY_GA4_ID ); ?>';
            document.head.appendChild(s);
        };

        window.cozyLastConsentKey = null;
        window.cozyApplyConsent = function (prefs) {
            if ( ! prefs ) return;
            var a = prefs.analytics ? 'granted' : 'denied';
            var m = prefs.marketing ? 'granted' : 'denied';
            var key = a + '|' + m;
            if ( window.cozyLastConsentKey !== key ) {
                window.cozyLastConsentKey = key;
                gtag('consent', 'update', {
                    analytics_storage: a,
                    ad_storage: m,
                    ad_user_data: m,
                    ad_personalization: m
                });
            }
            /* Bridge to WP Consent API (used by Google for WooCommerce / ad plugins) */
            if ( typeof window.wp_set_consent === 'function' ) {
                try {
                    window.wp_set_consent('statistics', prefs.analytics ? 'allow' : 'deny');
                    window.wp_set_consent('marketing', prefs.marketing ? 'allow' : 'deny');
                } catch (e) {}
            }
            window.cozyLoadGA();
            if ( ( prefs.analytics || prefs.marketing ) && typeof window.cozyLoadGTM === 'function' ) {
                window.cozyLoadGTM();
            }
        };

        /* Read the visitor's real cookie client-side (LiteSpeed full-page cache safe).
           Always load gtag.js in Consent Mode v2 Advanced: if the visitor already
           granted consent, the update above runs first; otherwise gtag.js runs in
           cookieless ping mode (all signals denied). */
        (function () {
            var match = document.cookie.match(/(?:^|;\s*)cozy_consent=([^;]+)/);
            var raw   = match ? decodeURIComponent(match[1]) : '';
            var prefs = window.cozyParseConsent(raw);
            if ( prefs ) {
                window.cozyApplyConsent(prefs);
            } else {
                window.cozyLoadGA();
            }
        })();
    </script>
    <?php
}, 1 );

/* ------------------------------------------------------------------ */
/*  COOKIE CONSENT BANNER                                               */
/* ------------------------------------------------------------------ */
/* Always rendered (hidden by default) so the markup is identical for every
   visitor and safe to serve from LiteSpeed's full-page cache. cozyInitConsent()
   in cozy-main.js reads the real cozy_consent cookie client-side on
   DOMContentLoaded and un-hides it only for visitors who haven't decided yet.
   Buttons are wired via the data-action dispatcher in cozy-main.js (CSP-safe). */
add_action( 'wp_footer', function() {
    if ( is_admin() ) return;
    ?>
    <?php /* tailwind.config.js has `important: true`, so every Tailwind utility
       (including the `flex` class below) compiles as `!important` — a plain
       `display:none` inline style can't win against `.flex{display:flex!important}`.
       Only an inline `!important` outranks that. */ ?>
    <div id="cozy-consent-banner" style="display:none !important"
         class="fixed inset-0 z-[3000] bg-cozy-coffee/45 backdrop-blur-[2px] flex items-end sm:items-center justify-center p-4 sm:p-6"
         role="dialog" aria-modal="true" aria-labelledby="cozy-consent-title">
        <div class="w-full max-w-[440px] bg-cozy-cream border border-cozy-sand rounded-[28px] p-5 sm:p-6 shadow-2xl text-cozy-coffee flex flex-col gap-4 max-h-[90vh] overflow-y-auto">
            <div class="flex items-start gap-3">
                <span class="shrink-0 w-10 h-10 rounded-2xl bg-cozy-mintLight text-lg flex items-center justify-center shadow-2xs" aria-hidden="true">🍪</span>
                <div class="min-w-0">
                    <h2 id="cozy-consent-title" class="font-serif text-lg sm:text-xl font-bold text-cozy-coffee leading-snug m-0 mb-1">
                        ¿Unas cookies para acompañar tu visita?
                    </h2>
                    <p class="text-xs sm:text-[13px] text-cozy-coffee/80 leading-relaxed m-0">
                        Usamos cookies propias y de terceros para recordar tu experiencia, saber qué productos cozy gustan más y mostrarte novedades relevantes. Puedes aceptarlas, rechazarlas o elegir cuáles activar.
                    </p>
                </div>
            </div>

            <div id="cozy-consent-prefs" class="hidden border-t border-cozy-sand pt-3.5 flex flex-col gap-3">
                <label class="flex items-start gap-2.5 p-2.5 rounded-2xl bg-white/75 border border-cozy-sand/80 cursor-pointer m-0 text-xs">
                    <input type="checkbox" id="cozy-consent-analytics" class="mt-0.5 accent-[#88C4B5] shrink-0">
                    <span><strong class="text-cozy-coffee block">Analíticas</strong><span class="text-cozy-coffee/70">Nos ayudan a saber qué productos y secciones gustan más para mejorar la tienda.</span></span>
                </label>
                <label class="flex items-start gap-2.5 p-2.5 rounded-2xl bg-white/75 border border-cozy-sand/80 cursor-pointer m-0 text-xs">
                    <input type="checkbox" id="cozy-consent-marketing" class="mt-0.5 accent-[#88C4B5] shrink-0">
                    <span><strong class="text-cozy-coffee block">Marketing</strong><span class="text-cozy-coffee/70">Permiten medir nuestras campañas y mostrarte novedades que encajen contigo.</span></span>
                </label>
                <button type="button" data-action="consent-save"
                        class="w-full bg-cozy-coffee hover:bg-cozy-coffee/90 text-white text-xs sm:text-[13px] font-bold px-4 py-2.5 rounded-2xl border-0 transition-colors cursor-pointer">
                    Guardar preferencias
                </button>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <button type="button" data-action="consent-reject"
                        class="w-full bg-white hover:bg-cozy-sand/40 text-cozy-coffee border border-cozy-sand text-xs sm:text-[13px] font-bold px-4 py-3 rounded-2xl transition-colors cursor-pointer">
                    Rechazar
                </button>
                <button type="button" data-action="consent-accept"
                        class="w-full bg-cozy-mint hover:bg-cozy-mintDark text-cozy-coffee border border-cozy-mint text-xs sm:text-[13px] font-bold px-4 py-3 rounded-2xl transition-colors cursor-pointer shadow-xs">
                    Aceptar todas
                </button>
            </div>

            <div class="flex items-center justify-center gap-3 text-[11px] text-cozy-coffee/65 pt-0.5">
                <button type="button" data-action="consent-toggle-prefs" aria-expanded="false" aria-controls="cozy-consent-prefs"
                        class="bg-transparent border-0 p-0 text-[11px] font-semibold text-cozy-coffee/75 hover:text-cozy-coffee underline cursor-pointer">
                    Configurar preferencias
                </button>
                <span aria-hidden="true">·</span>
                <a href="<?php echo esc_url( cozy_fandom_legal_link( 'politica-de-cookies' ) ); ?>"
                   class="text-cozy-coffee/75 hover:text-cozy-coffee underline">
                    Política de cookies
                </a>
            </div>
        </div>
    </div>
    <?php
}, 5 );

/* ------------------------------------------------------------------ */
/*  GA4 ECOMMERCE — core funnel events (view_item, purchase)            */
/*  add_to_cart is pushed client-side (cozy-main.js, added_to_cart hook) */
/*  begin_checkout is pushed on the checkout page itself (see below)     */
/* ------------------------------------------------------------------ */
add_action( 'wp_footer', function() {
    if ( ! function_exists( 'is_product' ) || ! is_product() ) return;
    global $product;
    if ( ! $product instanceof WC_Product ) return;
    ?>
    <script>
    gtag('event', 'view_item', {
        currency: 'EUR',
        value: <?php echo wp_json_encode( (float) $product->get_price() ); ?>,
        items: [{
            item_id:   <?php echo wp_json_encode( (string) $product->get_id() ); ?>,
            item_name: <?php echo wp_json_encode( $product->get_name() ); ?>,
            price:     <?php echo wp_json_encode( (float) $product->get_price() ); ?>,
            quantity:  1
        }]
    });
    </script>
    <?php
}, 20 );

/* view_item_list — shop/category/tag/search archive pages.
   select_item is pushed client-side (cozy-main.js) from the same data-ga-* attributes. */
add_action( 'wp_footer', function() {
    if ( is_admin() || ! function_exists( 'is_shop' ) ) return;
    if ( ! ( is_shop() || is_product_category() || is_product_tag() || is_tax( 'product_brand' ) || ( is_search() && 'product' === get_query_var( 'post_type' ) ) ) ) return;
    global $wp_query;
    if ( empty( $wp_query->posts ) ) return;

    $list_name = ( is_product_category() || is_tax( 'product_brand' ) ) ? single_term_title( '', false ) : ( is_search() ? 'Resultados de búsqueda' : 'Tienda' );
    $items     = [];
    $position  = 0;
    foreach ( $wp_query->posts as $post_obj ) {
        $prod = wc_get_product( $post_obj->ID );
        if ( ! $prod ) continue;
        $position++;
        $items[] = [
            'item_id'       => (string) $prod->get_id(),
            'item_name'     => $prod->get_name(),
            'price'         => (float) $prod->get_price(),
            'index'         => $position,
            'item_list_name' => $list_name,
        ];
    }
    if ( empty( $items ) ) return;
    ?>
    <script>
    gtag('event', 'view_item_list', {
        item_list_name: <?php echo wp_json_encode( $list_name ); ?>,
        items: <?php echo wp_json_encode( $items ); ?>
    });
    </script>
    <?php
}, 20 );

/* remove_from_cart — the "✕" link (cart page + drawer) navigates with ?remove_item=key,
   which WooCommerce processes server-side before this page re-renders. We flash the
   removed item's data via a one-time cookie (same pattern as sign_up/login below) so the
   event fires on the very next page load, then it's cleared so it never fires twice. */
add_action( 'woocommerce_cart_item_removed', function( $cart_item_key, $cart ) {
    if ( is_admin() ) return;
    $item = $cart->removed_cart_contents[ $cart_item_key ] ?? null;
    if ( ! $item || empty( $item['data'] ) ) return;
    $product = $item['data'];
    $payload = wp_json_encode( [
        'item_id'   => (string) $product->get_id(),
        'item_name' => $product->get_name(),
        'price'     => (float) $product->get_price(),
        'quantity'  => $item['quantity'],
    ] );
    setcookie( 'cozy_ga_removed_item', $payload, time() + MINUTE_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true );
}, 10, 2 );

add_action( 'wp_footer', function() {
    if ( empty( $_COOKIE['cozy_ga_removed_item'] ) ) return;
    $item = json_decode( wp_unslash( $_COOKIE['cozy_ga_removed_item'] ), true );
    setcookie( 'cozy_ga_removed_item', '', time() - HOUR_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN );
    if ( ! is_array( $item ) ) return;
    ?>
    <script>
    gtag('event', 'remove_from_cart', {
        currency: 'EUR',
        value: <?php echo wp_json_encode( (float) $item['price'] * (int) $item['quantity'] ); ?>,
        items: [<?php echo wp_json_encode( $item ); ?>]
    });
    </script>
    <?php
}, 21 );

/* Checkout page: begin_checkout on load + add_shipping_info / add_payment_info
   on the visitor's first interaction with each block (classic single-page
   checkout) + checkout_error when "Realizar pedido" bounces.
   begin_checkout used to be pushed only from the drawer's "Finalizar pedido"
   button, so visitors who went through the Cart page (or landed on
   /finalizar-compra/ directly) were never counted. Firing it on the page
   itself covers every route in. Each step is mirrored to the internal log
   (inc/cozy-events.php) via window.cozyLogEvent. */
add_action( 'wp_footer', function() {
    if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() || WC()->cart->is_empty() ) return;

    $items = [];
    foreach ( WC()->cart->get_cart() as $cart_item ) {
        $product = $cart_item['data'];
        $items[] = [
            'item_id'   => (string) $cart_item['product_id'],
            'item_name' => $product->get_name(),
            'price'     => (float) wc_get_price_to_display( $product ),
            'quantity'  => $cart_item['quantity'],
        ];
    }
    ?>
    <script>
    (function () {
        var checkoutValue = <?php echo wp_json_encode( (float) WC()->cart->get_cart_contents_total() ); ?>;
        var items = <?php echo wp_json_encode( $items ); ?>;
        function ga(name, params) { if (typeof gtag === 'function') gtag('event', name, params); }
        function log(type, extra) { if (typeof window.cozyLogEvent === 'function') window.cozyLogEvent(type, extra); }

        ga('begin_checkout', { currency: 'EUR', value: checkoutValue, items: items });

        /* The store uses the Checkout BLOCK (page "checkout"), whose radios
           are React inputs (no #shipping_method / name="payment_method"), so
           the old classic-checkout listeners never fired. Shipping and
           payment are pre-selected, so a visitor may never "change" them:
           each step fires on the first explicit change OR, at the latest,
           when "Realizar el pedido" is pressed. Classic selectors are kept
           in case the page is ever switched back to the shortcode. */
        var firedShipping = false, firedPayment = false, shippingTier = '', paymentType = '';
        function readShippingTier() {
            var checked = checkedValue(SHIP_SEL);
            if (checked) return checked;
            var lbl = document.querySelector('.wc-block-components-shipping-rates-control .wc-block-components-radio-control__label, .wc-block-components-totals-shipping .wc-block-components-totals-item__label');
            return lbl ? lbl.textContent.trim().slice(0, 60) : 'default_shipping';
        }
        function readPaymentType() {
            var checked = checkedValue(PAY_SEL);
            if (checked) return checked;
            var active = document.querySelector('.wc-block-components-radio-control-accordion-option--checked input[type="radio"]');
            return active ? active.value : 'default_payment';
        }
        function shipping(tier) {
            if (tier) shippingTier = tier;
            if (!shippingTier) shippingTier = readShippingTier();
            if (firedShipping) return;
            firedShipping = true;
            ga('add_shipping_info', { currency: 'EUR', value: checkoutValue, shipping_tier: shippingTier, items: items });
            log('add_shipping_info', { value: checkoutValue, method: shippingTier });
        }
        function payment(type) {
            if (type) paymentType = type;
            if (!paymentType) paymentType = readPaymentType();
            if (firedPayment) return;
            firedPayment = true;
            ga('add_payment_info', { currency: 'EUR', value: checkoutValue, payment_type: paymentType, items: items });
            log('add_payment_info', { value: checkoutValue, method: paymentType });
        }
        function checkedValue(selector) {
            var el = document.querySelector(selector + ':checked');
            return el ? el.value : '';
        }
        var SHIP_SEL = '.wc-block-components-shipping-rates-control input[type="radio"], .woocommerce-shipping-methods input, #shipping_method input';
        var PAY_SEL  = 'input[name="radio-control-wc-payment-method-options"], input[name="payment_method"]';
        var ADDR_SEL = '#shipping-postcode, #billing-postcode, #shipping-city, #billing-city';
        var PLACE_ORDER_SEL = '.wc-block-components-checkout-place-order-button, .wc-block-checkout__actions_row button[type="button"], .wc-block-checkout__actions_row button[type="submit"], #place_order';

        document.body.addEventListener('change', function (e) {
            if (!e.target.matches) return;
            if (e.target.matches(SHIP_SEL)) shipping(e.target.value);
            if (e.target.matches(PAY_SEL))  payment(e.target.value);
            if (e.target.matches(ADDR_SEL) && e.target.value && e.target.value.trim().length >= 4) {
                shipping(readShippingTier());
            }
        });

        var submittedAt = 0;
        document.body.addEventListener('click', function (e) {
            if (!e.target.closest) return;
            if (e.target.closest(PLACE_ORDER_SEL)) {
                submittedAt = Date.now();
                shipping(readShippingTier());
                payment(readPaymentType());
                return;
            }
            /* Express Checkout (Apple Pay, Google Pay, PayPal Express) */
            var expressBtn = e.target.closest('.wc-block-components-express-payment button, .wc-block-components-express-payment [role="button"], .wc-block-components-express-payment iframe');
            if (expressBtn) {
                submittedAt = Date.now();
                shipping(readShippingTier());
                payment('express_checkout');
            }
        }, true);

        /* checkout_error — the order was rejected (missing field, card
           declined…). Block checkout shows an error notice banner; classic
           checkout triggers a jQuery event. Only the fact is reported, never
           the message (it can echo what the visitor typed). */
        var lastError = 0;
        function checkoutError() {
            if (Date.now() - lastError < 3000) return; // one per attempt
            lastError = Date.now();
            ga('checkout_error', { currency: 'EUR', value: checkoutValue });
            log('checkout_error', { value: checkoutValue });
        }
        if (window.MutationObserver) {
            new MutationObserver(function (mutations) {
                if (!submittedAt || Date.now() - submittedAt > 30000) return;
                for (var i = 0; i < mutations.length; i++) {
                    for (var j = 0; j < mutations[i].addedNodes.length; j++) {
                        var n = mutations[i].addedNodes[j];
                        if (n.nodeType === 1 && (n.matches('.wc-block-components-notice-banner.is-error, .wc-block-components-validation-error') ||
                            n.querySelector('.wc-block-components-notice-banner.is-error, .wc-block-components-validation-error'))) {
                            checkoutError();
                            return;
                        }
                    }
                }
            }).observe(document.body, { childList: true, subtree: true });
        }
        if (window.jQuery) {
            // Classic checkout: the internal log already gets this server-side
            // (woocommerce_after_checkout_validation, with error codes).
            window.jQuery(document.body).on('checkout_error', function () {
                ga('checkout_error', { currency: 'EUR', value: checkoutValue });
            });
        }
    })();
    </script>
    <?php
}, 35 ); // after cozy-events.php defines window.cozyLogEvent (priority 30)

/* Full-fidelity view_cart (with items[]) on the real Cart page.
   The drawer also pushes a lighter view_cart (value only) when opened —
   see openCart() in cozy-main.js. */
add_action( 'wp_footer', function() {
    if ( ! function_exists( 'is_cart' ) || ! is_cart() || WC()->cart->is_empty() ) return;

    $items = [];
    foreach ( WC()->cart->get_cart() as $cart_item ) {
        $product = $cart_item['data'];
        $items[] = [
            'item_id'   => (string) $product->get_id(),
            'item_name' => $product->get_name(),
            'price'     => (float) wc_get_price_to_display( $product ),
            'quantity'  => $cart_item['quantity'],
        ];
    }
    ?>
    <script>
    gtag('event', 'view_cart', {
        currency: <?php echo wp_json_encode( get_woocommerce_currency() ); ?>,
        value:    <?php echo wp_json_encode( (float) WC()->cart->get_cart_contents_total() ); ?>,
        items:    <?php echo wp_json_encode( $items ); ?>
    });
    </script>
    <?php
}, 20 );

/* purchase — the hook is "woocommerce_thankyou" (fired by
   woocommerce/checkout/thankyou.php). It used to be "woocommerce_thank_you",
   which WooCommerce never fires, so no purchase reached GA4 until 2026-11. */
add_action( 'woocommerce_thankyou', function( $order_id ) {
    if ( ! $order_id ) return;
    $order = wc_get_order( $order_id );
    if ( ! $order || $order->has_status( 'failed' ) || $order->get_meta( '_cozy_ga4_tracked' ) ) return;

    $items = [];
    foreach ( $order->get_items() as $item ) {
        $items[] = [
            'item_id'   => (string) $item->get_product_id(),
            'item_name' => $item->get_name(),
            'price'     => (float) $order->get_item_total( $item, false, false ),
            'quantity'  => $item->get_quantity(),
        ];
    }
    ?>
    <script>
    gtag('event', 'purchase', {
        transaction_id: <?php echo wp_json_encode( $order->get_order_number() ); ?>,
        value:          <?php echo wp_json_encode( (float) $order->get_total() ); ?>,
        tax:            <?php echo wp_json_encode( (float) $order->get_total_tax() ); ?>,
        shipping:       <?php echo wp_json_encode( (float) $order->get_shipping_total() ); ?>,
        currency:       <?php echo wp_json_encode( $order->get_currency() ); ?>,
        items:          <?php echo wp_json_encode( $items ); ?>
    });
    </script>
    <?php
    $order->update_meta_data( '_cozy_ga4_tracked', 1 );
    $order->save();
}, 20 );

/* ------------------------------------------------------------------ */
/*  GA4 — sign_up / login                                               */
/*  Both hooks fire mid-request (during form processing, before any      */
/*  output), so the event itself is flashed via a one-time cookie and    */
/*  fired on the very next page load (the post-login/registration        */
/*  redirect), then cleared so it never fires twice.                      */
/* ------------------------------------------------------------------ */
add_action( 'user_register', function( $user_id ) {
    if ( is_admin() ) return; // skip accounts created manually from wp-admin
    setcookie( 'cozy_ga_signup', '1', time() + MINUTE_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true );
} );

add_action( 'wp_login', function( $user_login, $user ) {
    if ( $user instanceof WP_User && user_can( $user, 'manage_options' ) ) return; // skip the store owner's own logins
    setcookie( 'cozy_ga_login', '1', time() + MINUTE_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true );
}, 10, 2 );

add_action( 'wp_footer', function() {
    $is_signup = ! empty( $_COOKIE['cozy_ga_signup'] );
    $is_login  = ! empty( $_COOKIE['cozy_ga_login'] );
    if ( ! $is_signup && ! $is_login ) return;

    setcookie( 'cozy_ga_signup', '', time() - HOUR_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN );
    setcookie( 'cozy_ga_login', '', time() - HOUR_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN );
    ?>
    <script>
    gtag('event', '<?php echo $is_signup ? 'sign_up' : 'login'; ?>', { method: 'woocommerce_account' });
    </script>
    <?php
}, 21 );

/* ------------------------------------------------------------------ */
/*  THEME SETUP                                                         */
/* ------------------------------------------------------------------ */
function cozy_fandom_theme_setup() {
    add_theme_support( 'align-wide' );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'editor-styles' );
    add_theme_support( 'custom-logo' );
    add_editor_style( 'style.css' );

    register_nav_menus( [
        'cozy-primary-menu' => __( 'Menú principal Cozy', 'cozy-fandom-child' ),
    ] );
}
add_action( 'after_setup_theme', 'cozy_fandom_theme_setup' );

/* Remove Astra's flex wrapper on front page so our sections stack vertically */
add_action( 'wp', function() {
    if ( is_front_page() ) {
        remove_action( 'wp_body_open', 'astra_body_top' );
    }
}, 5 );

/* The cart drawer opens automatically on added_to_cart, so the WC
   "X se ha añadido a tu carrito" banner is redundant — remove it. */
add_filter( 'wc_add_to_cart_message_html', '__return_empty_string' );

/* Translate WooCommerce & plugin strings to Spanish */
add_filter( 'gettext', function( $translated_text, $text ) {
    if ( 'Your cart is currently empty!' === $text ) return 'Tu carrito está vacío';
    if ( 'New in store' === $text ) return 'Novedades en la tienda';
    if ( 'Browse store' === $text ) return 'Volver a la tienda';
    if ( 'Confirm your email address to check for past orders and link them to your account.' === $text ||
         'Confirm email address' === $text ||
         false !== strpos( $text, 'Confirm your email address to check for past orders' ) ||
         false !== strpos( $text, 'Confirma tu dirección de correo electrónico para consultar tus pedidos' ) ) {
        return '';
    }
    if ( 'Card' === $text ) {
        return 'Tarjeta de crédito / débito';
    }
    if ( false !== strpos( $text, 'cargue en tu tarjeta futuros pagos' ) || false !== strpos( $text, 'charge your card for future payments' ) ) {
        return 'Al facilitar los datos de tu tarjeta, autorizas a The Cozy Fandom a procesar el pago de forma segura conforme a nuestros términos y condiciones.';
    }
    return $translated_text;
}, 20, 2 );

/* Suppress email confirmation / verification notices and empty notices in WooCommerce */
add_filter( 'woocommerce_add_notice', function( $message ) {
    if ( ! $message || ( is_string( $message ) && (
        false !== strpos( $message, 'Confirm your email' ) ||
        false !== strpos( $message, 'Confirma tu dirección' ) ||
        false !== strpos( $message, 'Confirm email' ) ||
        false !== strpos( $message, 'Confirmar correo' )
    ) ) ) {
        return false;
    }
    return $message;
}, 20 );

add_action( 'template_redirect', function() {
    if ( function_exists( 'wc_get_notices' ) && isset( WC()->session ) && WC()->session ) {
        $notices = wc_get_notices();
        if ( ! empty( $notices ) ) {
            $updated = false;
            foreach ( $notices as $type => $notice_list ) {
                foreach ( (array) $notice_list as $key => $notice ) {
                    $notice_text = is_array( $notice ) ? ( $notice['notice'] ?? '' ) : $notice;
                    $clean_text  = is_string( $notice_text ) ? trim( wp_strip_all_tags( $notice_text ) ) : '';

                    if (
                        empty( $clean_text ) ||
                        false !== strpos( $clean_text, 'Confirm your email' ) ||
                        false !== strpos( $clean_text, 'Confirma tu dirección' ) ||
                        false !== strpos( $clean_text, 'Confirm email' ) ||
                        false !== strpos( $clean_text, 'Confirmar correo' )
                    ) {
                        unset( $notices[ $type ][ $key ] );
                        $updated = true;
                    }
                }
                if ( empty( $notices[ $type ] ) ) {
                    unset( $notices[ $type ] );
                }
            }
            if ( $updated && isset( WC()->session ) && WC()->session ) {
                WC()->session->set( 'wc_notices', $notices );
            }
        }
    }
}, 20 );

/* Change payment gateway title 'Card' to Spanish */
add_filter( 'woocommerce_gateway_title', function( $title, $id ) {
    if ( 'Card' === trim( $title ) ) {
        return 'Tarjeta de crédito / débito';
    }
    return $title;
}, 20, 2 );

add_filter( 'render_block', function( $block_content, $block ) {
    if ( ! empty( $block['blockName'] ) && false !== strpos( $block['blockName'], 'woocommerce' ) ) {
        if ( class_exists( 'WooCommerce' ) && isset( WC()->cart ) && WC()->cart && WC()->cart->is_empty() ) {
            if ( in_array( $block['blockName'], array( 'woocommerce/cart', 'woocommerce/empty-cart-block' ), true ) ) {
                $template = get_stylesheet_directory() . '/woocommerce/cart/cart-empty.php';
                if ( file_exists( $template ) ) {
                    ob_start();
                    include $template;
                    return ob_get_clean();
                }
            }
        }
        $block_content = str_replace( 'Your cart is currently empty!', 'Tu carrito está vacío', $block_content );
        $block_content = str_replace( 'Browse store', 'Volver a la tienda', $block_content );
        $block_content = str_replace( 'New in store', 'Novedades en la tienda', $block_content );
    }
    return $block_content;
}, 10, 2 );

/**
 * True when one of the request path's segments is exactly one of $slugs
 * (e.g. /es/carrito/ or /mi-cuenta/orders/). Matching whole segments — not a
 * substring — keeps the multilingual /es/ fallback without also catching
 * unrelated URLs such as /producto/cartera-snoopy/ or /cartas-de-hogwarts/.
 */
function cozy_request_path_has_segment( array $slugs ) {
    $path     = (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
    $segments = array_filter( explode( '/', strtolower( rawurldecode( $path ) ) ) );
    return (bool) array_intersect( $segments, $slugs );
}

/* Ensure Cart page content renders reliably for both empty & non-empty states */
add_filter( 'the_content', function( $content ) {
    static $in_cart_filter = false;

    if ( is_admin() || $in_cart_filter ) {
        return $content;
    }

    if ( class_exists( 'WooCommerce' ) && isset( WC()->cart ) && WC()->cart ) {
        $cart_page_id = wc_get_page_id( 'cart' );
        $is_cart_page = is_cart()
            || ( $cart_page_id > 0 && is_page( $cart_page_id ) )
            || is_page( 'cart' )
            || is_page( 'carrito' )
            || ( is_page() && cozy_request_path_has_segment( [ 'cart', 'carrito' ] ) );

        if ( $is_cart_page ) {
            $in_cart_filter = true;

            if ( WC()->cart->is_empty() ) {
                if ( function_exists( 'wc_clear_notices' ) && isset( WC()->session ) && WC()->session ) {
                    wc_clear_notices();
                }
                $template = get_stylesheet_directory() . '/woocommerce/cart/cart-empty.php';
                if ( file_exists( $template ) ) {
                    ob_start();
                    include $template;
                    $output = ob_get_clean();
                    $in_cart_filter = false;
                    return $output;
                }
            } else {
                $template = get_stylesheet_directory() . '/woocommerce/cart/cart.php';
                if ( file_exists( $template ) ) {
                    ob_start();
                    include $template;
                    $output = ob_get_clean();
                    $in_cart_filter = false;
                    return $output;
                }
            }

            $in_cart_filter = false;
        }
    }
    return $content;
}, 99 );

/* Single product page: remove redundant category/tag output.
   - woocommerce_template_single_meta (priority 40) outputs the SKU/Category/Tag row.
   - Astra injects the product category above the title at priority 3 via its own hook.
   Both are replaced by the custom category pill in single-product.php. */
add_action( 'wp', function() {
    if ( ! is_product() ) return;
    remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_meta', 40 );
    remove_action( 'woocommerce_single_product_summary', 'astra_woo_product_category', 3 );
    remove_action( 'woocommerce_single_product_summary', 'astra_woo_single_product_taxonomy', 3 );
}, 20 );

// Show 24 products per page on the shop/category listing instead of the default 12
add_filter( 'loop_shop_per_page', function () {
    return 24;
}, 20 );

/* ------------------------------------------------------------------ */
/*  LICENCIA — URL-based shop filtering via WooCommerce Brands (Marca) */
/* ------------------------------------------------------------------ */

// Filter shop/category queries when ?licencia=snoopy,disney is in the URL
add_action( 'pre_get_posts', function ( WP_Query $q ) {
    if ( ! $q->is_main_query() || is_admin() ) return;
    if ( ! is_shop() && ! is_product_category() && ! is_product_tag() ) return;

    $raw   = sanitize_text_field( wp_unslash( $_GET['licencia'] ?? '' ) );
    $slugs = array_filter( array_map( 'sanitize_title', explode( ',', $raw ) ) );
    if ( empty( $slugs ) ) return;

    $tq   = (array) $q->get( 'tax_query' );
    $tq[] = [
        'taxonomy' => 'product_brand',
        'field'    => 'slug',
        'terms'    => array_values( $slugs ),
        'operator' => 'IN',
    ];
    $q->set( 'tax_query', $tq );
} );

/**
 * URL for a set of selected licences outside a product category:
 * exactly one licence → its own indexable product_brand archive
 * (e.g. /licencia/snoopy/), none → the shop root, several → the shop
 * filtered with ?licencia=a,b (a noindex facet, see cozy_is_filtered_listing()).
 * Inside a product category the ?licencia= facet is kept as-is instead.
 */
function cozy_licence_url( array $slugs ) {
    $slugs = array_values( array_unique( array_filter( $slugs ) ) );
    $shop  = function_exists( 'wc_get_page_id' ) ? get_permalink( wc_get_page_id( 'shop' ) ) : home_url( '/' );

    if ( 1 === count( $slugs ) ) {
        $term = get_term_by( 'slug', $slugs[0], 'product_brand' );
        if ( $term && ! is_wp_error( $term ) ) {
            $link = get_term_link( $term );
            if ( ! is_wp_error( $link ) ) return $link;
        }
    }
    return $slugs ? add_query_arg( 'licencia', implode( ',', $slugs ), $shop ) : $shop;
}

/**
 * Licences to offer in the shop filter. Inside a product category only the
 * licences that actually have products there (incl. subcategories) — listing
 * every licence led to empty results, e.g. Anime inside Accesorios. Licences
 * currently selected always stay so they can be unticked.
 */
function cozy_filter_licences( array $selected = [] ) {
    $all = get_terms( [ 'taxonomy' => 'product_brand', 'hide_empty' => true ] );
    if ( is_wp_error( $all ) || ! is_product_category() ) {
        return is_wp_error( $all ) ? [] : $all;
    }

    $query = [
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'fields'         => 'ids',
        'no_found_rows'  => true,
        'tax_query'      => [ [ 'taxonomy' => 'product_cat', 'field' => 'term_id', 'terms' => get_queried_object_id() ] ], // phpcs:ignore WordPress.DB.SlowDBQuery
    ];
    if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
        $query['meta_query'] = [ [ 'key' => '_stock_status', 'value' => 'instock' ] ]; // phpcs:ignore WordPress.DB.SlowDBQuery
    }
    $ids = get_posts( $query );
    $in_listing = $ids ? wp_get_object_terms( $ids, 'product_brand', [ 'fields' => 'slugs' ] ) : [];
    if ( is_wp_error( $in_listing ) ) {
        return $all;
    }
    $keep = array_merge( $in_listing, $selected );

    return array_values( array_filter( $all, function( $term ) use ( $keep ) {
        return in_array( $term->slug, $keep, true );
    } ) );
}

/* ------------------------------------------------------------------ */
/*  FILTERED LISTINGS — noindex,follow for facet/sort URLs             */
/* ------------------------------------------------------------------ */
/**
 * True on product listings whose URL carries a filter or sort parameter
 * (price, rating, attribute, licence facet, orderby). Those are near-duplicates
 * of the clean category/licence URL, so they are kept out of the index but
 * still crawled for their links. Not done via robots.txt, which would stop
 * Google from ever seeing the noindex.
 */
function cozy_is_filtered_listing() {
    if ( ! function_exists( 'is_shop' ) ) return false;
    if ( ! ( is_shop() || is_product_taxonomy() ) ) return false;

    foreach ( array_keys( $_GET ) as $key ) { // phpcs:ignore WordPress.Security.NonceVerification
        if ( in_array( $key, [ 'licencia', 'min_price', 'max_price', 'rating_filter', 'orderby' ], true )
            || 0 === strpos( $key, 'filter_' )
            || 0 === strpos( $key, 'query_type_' ) ) {
            return true;
        }
    }
    return false;
}

add_filter( 'wpseo_robots', function ( $robots ) {
    return cozy_is_filtered_listing() ? 'noindex, follow' : $robots;
}, 20 );

/* Fallback for when Yoast isn't handling the robots meta (core wp_robots). */
add_filter( 'wp_robots', function ( $robots ) {
    if ( ! defined( 'WPSEO_VERSION' ) && cozy_is_filtered_listing() ) {
        $robots['noindex'] = true;
        $robots['follow']  = true;
        unset( $robots['index'] );
    }
    return $robots;
}, 20 );

/* Hide the WooCommerce "Marca" brand from product detail pages.
   Brands are for internal use / filtering only, not customer-facing.
   WC_Brands hooks show_brand() into woocommerce_product_meta_end at
   plugins_loaded:11, so we remove it at init (which runs later). */
add_action( 'init', function() {
    if ( ! empty( $GLOBALS['WC_Brands'] ) ) {
        remove_action( 'woocommerce_product_meta_end', [ $GLOBALS['WC_Brands'], 'show_brand' ] );
    }
} );

/* WooCommerce core auto-hooks WC_Privacy_Policy::registration_privacy_policy_text()
   onto woocommerce_register_form, which duplicates the privacy text our
   woocommerce/myaccount/form-login.php template already renders manually
   (with its own cozy styling). Remove the core auto-injected copy, keeping
   only the theme's styled one. */
add_action( 'init', function() {
    global $wp_filter;
    if ( empty( $wp_filter['woocommerce_register_form'] ) ) {
        return;
    }
    foreach ( $wp_filter['woocommerce_register_form']->callbacks as $priority => $callbacks ) {
        foreach ( $callbacks as $callback ) {
            $fn = $callback['function'];
            if ( is_array( $fn ) && is_object( $fn[0] ) && 'WC_Privacy_Policy' === get_class( $fn[0] ) ) {
                remove_action( 'woocommerce_register_form', $fn, $priority );
            }
        }
    }
}, 20 );

/* Catalog/shop-loop product images were capped at 300x300 (WooCommerce's
   default), even though uploads and the single-product image go up to
   600-700px. Bump the registered "woocommerce_thumbnail" size so listings
   render sharp. Width alone only produces a 600x600 crop when the store's
   cropping ratio is "1:1"; height is forced too so it's 600x600 regardless
   of that setting. Existing images still need Regenerate Thumbnails to
   actually produce files at the new size. */
add_filter( 'pre_option_woocommerce_thumbnail_image_width', function() {
    return 600;
} );
add_filter( 'pre_option_woocommerce_thumbnail_image_height', function() {
    return 600;
} );
add_filter( 'pre_option_woocommerce_thumbnail_cropping', function() {
    return '1:1';
} );

/* ------------------------------------------------------------------ */
/*  PRODUCT REVIEWS                                                   */
/* ------------------------------------------------------------------ */
/* Review verification and registration settings are managed directly
   via WooCommerce > Settings > Products > Reviews to avoid breaking
   review plugins like Customer Reviews for WooCommerce (CusRev). */
remove_action( 'woocommerce_review_before', 'woocommerce_review_display_gravatar', 10 );

/* Hide the "Valoraciones (0)" tab while a product has no reviews — an empty
   reviews section reads as "nobody buys here". It comes back on its own with
   the first review, and stays visible for logged-in customers who bought the
   product so they can still leave that first one (logged-in pages aren't
   served from the LiteSpeed cache, so this per-user check is safe). */
add_filter( 'woocommerce_product_tabs', function( $tabs ) {
    global $product;
    if ( ! isset( $tabs['reviews'] ) || ! $product instanceof WC_Product || $product->get_review_count() > 0 ) {
        return $tabs;
    }
    if ( is_user_logged_in() && wc_customer_bought_product( '', get_current_user_id(), $product->get_id() ) ) {
        return $tabs;
    }
    unset( $tabs['reviews'] );
    return $tabs;
}, 98 );


/* ------------------------------------------------------------------ */
/*  STYLES                                                              */
/* ------------------------------------------------------------------ */
function cozy_fandom_enqueue_styles() {
    /* Google Fonts removed — now self-hosted via @font-face in input.css */
    /* Font Awesome removed — replaced by inline SVGs (inc/cozy-icons.php) */
    /* style.css is kept only as WordPress theme header metadata, no HTTP request needed */

    wp_enqueue_style(
        'cozy-main-style',
        get_stylesheet_directory_uri() . '/assets/css/main.min.css',
        [],
        filemtime( get_stylesheet_directory() . '/assets/css/main.min.css' )
    );

    $custom_cart_css = "
        .woocommerce-cart .woocommerce-info,
        .woocommerce-cart .woocommerce-message,
        .page-id-carrito .woocommerce-info,
        .page-id-cart .woocommerce-info { display: none !important; }
        .wc-block-cart__empty-image,
        .wc-block-components-empty-cart__icon { display: none !important; }
        .wp-block-woocommerce-cart, .wc-block-cart, .wc-block-cart.empty { display: block !important; width: 100% !important; max-width: 100% !important; }
    ";
    wp_add_inline_style( 'cozy-main-style', $custom_cart_css );
}
add_action( 'wp_enqueue_scripts', 'cozy_fandom_enqueue_styles' );

/* ------------------------------------------------------------------ */
/*  SCRIPTS & PERFORMANCE                                              */
/* ------------------------------------------------------------------ */
function cozy_fandom_enqueue_scripts() {
    wp_enqueue_script(
        'cozy-main',
        get_stylesheet_directory_uri() . '/assets/js/cozy-main.js',
        [ 'jquery' ],
        filemtime( get_stylesheet_directory() . '/assets/js/cozy-main.js' ),
        true
    );

    $fav_ids = is_user_logged_in()
        ? array_values( array_filter( array_map( 'absint', (array) get_user_meta( get_current_user_id(), '_cozy_wishlist', true ) ) ) )
        : [];

    $auto_open_cart = false;
    if ( class_exists( 'WooCommerce' ) && WC()->cart ) {
        if ( isset( $_GET['add-to-cart'] ) || isset( $_POST['add-to-cart'] ) ) {
            $auto_open_cart = true;
        }
    }

    wp_localize_script( 'cozy-main', 'cozyAjax', [
        'url'          => admin_url( 'admin-ajax.php' ),
        'nonce'        => wp_create_nonce( 'cozy_newsletter' ),
        'favNonce'     => wp_create_nonce( 'cozy_favorites' ),
        'cartNonce'    => wp_create_nonce( 'cozy_cart' ),
        'isLoggedIn'   => is_user_logged_in(),
        'favorites'    => $fav_ids,
        'loginUrl'     => class_exists( 'WooCommerce' ) ? get_permalink( wc_get_page_id( 'myaccount' ) ) : wp_login_url(),
        'autoOpenCart' => $auto_open_cart,
    ] );

    /* Only load wc-add-to-cart for AJAX buttons on shop/catalog/front/product pages. */
    if ( class_exists( 'WooCommerce' ) && ( is_woocommerce() || is_cart() || is_checkout() || is_front_page() || is_product() ) ) {
        wp_enqueue_script( 'wc-add-to-cart' );
    }

    if ( is_cart() || is_page( 'cart' ) || is_page( 'carrito' ) ) {
        $custom_cart_css = "
        .wc-block-grid__empty-cart-image, .wc-block-cart__empty-cart__image, .wc-block-cart__empty-cart-image, .wc-block-empty-cart__image, .wc-block-components-empty-cart-block__image, .wp-block-woocommerce-empty-cart-block .wc-block-cart__empty-cart__image, .wp-block-woocommerce-empty-cart-block svg { display: none !important; visibility: hidden !important; opacity: 0 !important; height: 0 !important; width: 0 !important; }
        .woocommerce-cart #primary, .woocommerce-cart .entry-content, .woocommerce-cart .ast-container, .wp-block-woocommerce-cart, .wp-block-woocommerce-cart.alignwide, .wp-block-woocommerce-empty-cart-block, .wc-block-cart--empty { display: block !important; width: 100% !important; max-width: 100% !important; padding: 0 !important; margin: 0 auto !important; background: transparent !important; border: none !important; box-shadow: none !important; align-items: stretch !important; align-self: stretch !important; }
        .wp-block-woocommerce-empty-cart-block { display: flex !important; flex-direction: column !important; align-items: center !important; }
        .wp-block-woocommerce-empty-cart-block > h2.wc-block-grid__title:first-of-type, .wp-block-woocommerce-empty-cart-block > h2.wc-block-cart__empty-text, .wc-block-cart__empty-cart-title { background: #ffffff !important; border: 1px solid #F2E6D5 !important; border-radius: 32px 32px 0 0 !important; padding: 3rem 2.5rem 1rem !important; max-width: 36rem !important; width: 100% !important; margin: 2rem auto 0 !important; font-family: 'Playfair Display', Georgia, serif !important; font-size: 1.875rem !important; font-weight: 700 !important; color: #3A3128 !important; text-align: center !important; box-shadow: 0 -4px 20px rgba(58, 49, 40, 0.03) !important; display: block !important; }
        .wp-block-woocommerce-empty-cart-block > h2.wc-block-grid__title:first-of-type::before, .wp-block-woocommerce-empty-cart-block > h2.wc-block-cart__empty-text::before, .wc-block-cart__empty-cart-title::before { content: '' !important; display: block !important; width: 4.5rem !important; height: 4.5rem !important; margin: 0 auto 1.25rem !important; border-radius: 24px !important; background: #EAF6F3 url(\"data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' width='36' height='36' viewBox='0 0 24 24' fill='none' stroke='%2388C4B5' stroke-width='1.75' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z'/%3E%3Cpath d='m3.3 7 8.7 5 8.7-5'/%3E%3Cpath d='M12 22V12'/%3E%3C/svg%3E\") center no-repeat !important; box-shadow: 0 4px 12px rgba(136, 196, 181, 0.2) !important; }
        .wp-block-woocommerce-empty-cart-block > .wp-block-buttons, .cozy-empty-cart-btn-wrap { background: #ffffff !important; border-left: 1px solid #F2E6D5 !important; border-right: 1px solid #F2E6D5 !important; border-bottom: 1px solid #F2E6D5 !important; border-radius: 0 0 32px 32px !important; margin-top: 0 !important; padding: 0 2.5rem 2.5rem !important; max-width: 36rem !important; width: 100% !important; margin-left: auto !important; margin-right: auto !important; display: flex !important; justify-content: center !important; margin-bottom: 3.5rem !important; box-shadow: 0 4px 20px rgba(58, 49, 40, 0.04) !important; }
        .wp-block-woocommerce-empty-cart-block .wp-block-button__link, .wp-block-woocommerce-empty-cart-block .wp-element-button, .cozy-empty-cart-btn-wrap a { background: #88C4B5 !important; color: #3A3128 !important; font-weight: 700 !important; border-radius: 16px !important; padding: 0.875rem 2.25rem !important; font-size: 0.875rem !important; text-decoration: none !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; gap: 0.5rem !important; transition: all 0.2s ease-in-out !important; border: none !important; box-shadow: 0 2px 8px rgba(136, 196, 181, 0.25) !important; }
        .wp-block-woocommerce-empty-cart-block .wp-block-button__link:hover, .wp-block-woocommerce-empty-cart-block .wp-element-button:hover, .cozy-empty-cart-btn-wrap a:hover { background: #72B0A2 !important; transform: translateY(-1px) !important; box-shadow: 0 4px 14px rgba(136, 196, 181, 0.35) !important; }
        .wp-block-woocommerce-empty-cart-block > h2.wc-block-grid__title:nth-of-type(2), .wp-block-woocommerce-empty-cart-block > h2.wc-block-grid__title:not(:first-of-type) { font-family: 'Playfair Display', Georgia, serif !important; font-size: 1.5rem !important; font-weight: 700 !important; color: #3A3128 !important; text-align: center !important; margin-top: 3rem !important; margin-bottom: 1.5rem !important; width: 100% !important; max-width: 100% !important; background: transparent !important; border: none !important; box-shadow: none !important; padding: 0 !important; }
        .wp-block-woocommerce-empty-cart-block .wc-block-grid, .wp-block-woocommerce-empty-cart-block ul.wc-block-grid__products { display: grid !important; grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 1.25rem !important; width: 100% !important; max-width: 75rem !important; margin: 0 auto 3rem !important; padding: 0 1rem !important; list-style: none !important; align-self: stretch !important; }
        @media (min-width: 768px) { .wp-block-woocommerce-empty-cart-block ul.wc-block-grid__products { grid-template-columns: repeat(4, minmax(0, 1fr)) !important; } }
        .wp-block-woocommerce-empty-cart-block li.wc-block-grid__product { background: #ffffff !important; border: 1px solid #F2E6D5 !important; border-radius: 24px !important; padding: 1.25rem !important; display: flex !important; flex-direction: column !important; justify-content: space-between !important; text-align: left !important; transition: all 0.3s ease !important; box-shadow: 0 1px 3px rgba(0,0,0,0.02) !important; margin: 0 !important; width: 100% !important; min-width: 0 !important; }
        .wp-block-woocommerce-empty-cart-block li.wc-block-grid__product:hover { transform: translateY(-4px) !important; box-shadow: 0 10px 25px -5px rgba(74,63,53,0.08) !important; border-color: #88C4B5 !important; }
        .wp-block-woocommerce-empty-cart-block .wc-block-grid__product-image { border-radius: 16px !important; overflow: hidden !important; margin-bottom: 0.75rem !important; background: #FAF6EE !important; }
        .wp-block-woocommerce-empty-cart-block .wc-block-grid__product-title { font-family: 'Plus Jakarta Sans', sans-serif !important; font-size: 0.8125rem !important; font-weight: 700 !important; color: #3A3128 !important; margin-bottom: 0.5rem !important; line-height: 1.35 !important; }
        .wp-block-woocommerce-empty-cart-block .wc-block-grid__product-price { font-size: 0.875rem !important; font-weight: 700 !important; color: #3A3128 !important; margin-bottom: 0.75rem !important; }
        .wp-block-woocommerce-empty-cart-block .wc-block-grid__product-add-to-cart, .wp-block-woocommerce-empty-cart-block .wc-block-grid__product-add-to-cart a, .wp-block-woocommerce-empty-cart-block li.wc-block-grid__product .wp-block-button__link { width: 100% !important; white-space: nowrap !important; overflow: hidden !important; text-overflow: ellipsis !important; display: flex !important; align-items: center !important; justify-content: center !important; background: #88C4B5 !important; color: #3A3128 !important; font-weight: 700 !important; font-size: 0.75rem !important; border-radius: 9999px !important; padding: 0.625rem 1rem !important; text-decoration: none !important; transition: background 0.2s, transform 0.2s !important; border: none !important; box-shadow: 0 2px 6px rgba(136, 196, 181, 0.25) !important; margin: 0 !important; }
        .wp-block-woocommerce-empty-cart-block .wc-block-grid__product-add-to-cart a:hover, .wp-block-woocommerce-empty-cart-block li.wc-block-grid__product .wp-block-button__link:hover { background: #72B0A2 !important; transform: translateY(-1px) !important; }
        ";
        wp_add_inline_style( 'cozy-main', $custom_cart_css );
    }
}
add_action( 'wp_enqueue_scripts', 'cozy_fandom_enqueue_scripts', 20 );

// Defer custom JS and Astra frontend JS so #ast-scroll-top in footer is in the DOM before execution.
// Also protect Packlink PRO checkout scripts from LiteSpeed JS Delay so its window.onload init always runs.
add_filter( 'script_loader_tag', function( $tag, $handle, $src ) {
    if ( in_array( $handle, [ 'cozy-main', 'astra-theme-js' ], true ) && false === strpos( $tag, 'defer' ) ) {
        return str_replace( '<script ', '<script defer ', $tag );
    }
    if ( function_exists( 'is_checkout' ) && is_checkout() && is_string( $src ) && false !== strpos( $src, 'packlink-pro-shipping' ) ) {
        if ( false === strpos( $tag, 'data-no-optimize' ) ) {
            $tag = str_replace( '<script ', '<script data-no-optimize="1" data-no-defer="1" ', $tag );
        }
    }
    return $tag;
}, 10, 3 );

// Disable cart fragments outside classic cart (blocks checkout uses Store API)
add_action( 'wp_enqueue_scripts', function() {
    if ( ! is_cart() ) {
        wp_dequeue_script( 'wc-cart-fragments' );
    }
}, 99 );

/* Render-blocking CSS we don't need:
   - Astra's Google Fonts stylesheet: the same families are self-hosted in
     main.min.css, so it only adds two third-party connections before first paint.
   - PhotoSwipe + Customer Reviews assets on home, cart, and checkout: none of
     them open a product gallery lightbox or render review widgets. */
add_action( 'wp_enqueue_scripts', function() {
    wp_dequeue_style( 'astra-google-fonts' );

    if ( is_front_page() || is_cart() || is_checkout() ) {
        foreach ( [ 'photoswipe', 'photoswipe-default-skin', 'cr-frontend-css' ] as $handle ) {
            wp_dequeue_style( $handle );
        }
        foreach ( [ 'wc-photoswipe', 'wc-photoswipe-ui-default', 'cr-frontend-js', 'cr-colcade' ] as $handle ) {
            wp_dequeue_script( $handle );
        }
        if ( is_front_page() ) {
            wp_add_inline_style( 'cozy-main-style', '.pswp{display:none!important}' );
        }
    }
}, 100 );

/* WooCommerce's core 'wc-cart' script AJAX-submits the "Actualizar carrito"
   form and injects the response into specific selectors it expects
   (.cart_totals, etc.). Our woocommerce/cart/cart.php override renders its
   own Tailwind markup instead of those template parts, so the AJAX call
   recalculates the cart server-side but has nothing matching to update on
   screen — the button looks like it does nothing. Dequeue it so the form
   submits natively (full page reload), which this custom template already
   renders correctly from the recalculated cart. */
add_action( 'wp_enqueue_scripts', function() {
    if ( is_cart() ) {
        wp_dequeue_script( 'wc-cart' );
    }
}, 99 );

/* ------------------------------------------------------------------ */
/*  SHIPPING — hide paid methods once Free Shipping is available       */
/* ------------------------------------------------------------------ */
/* By default WooCommerce lists every enabled method in a zone as its own
   radio option, so once the cart crosses the free-shipping threshold the
   customer sees both "Envío gratis" AND the paid method (e.g. tarifa
   plana) instead of just the free one. */
add_filter( 'woocommerce_package_rates', function( $rates ) {
    $free = [];
    foreach ( $rates as $rate_id => $rate ) {
        if ( 'free_shipping' === $rate->method_id ) {
            $free[ $rate_id ] = $rate;
        }
    }
    return ! empty( $free ) ? $free : $rates;
}, 100 );

/* ------------------------------------------------------------------ */
/*  PERFORMANCE TRANSIENTS (Nav Menu & Front Page Queries)            */
/* ------------------------------------------------------------------ */

/**
 * Returns cached header navigation (categories + licenses).
 * Eliminates 10-15 SQL queries on every single page load.
 */
/* One-off full-page-cache purge after a deploy that changes markup on every
   page (LiteSpeed would otherwise keep serving the old HTML until it expires).
   Bump the value to purge again on a future deploy. */
const COZY_DEPLOY_PURGE = '2026-12-13-cookie-modal-ga4';
// wp_loaded, not init: LiteSpeed registers its litespeed_purge_all listener during init.
add_action( 'wp_loaded', function() {
    if ( get_option( 'cozy_deploy_purge' ) === COZY_DEPLOY_PURGE ) {
        return;
    }
    update_option( 'cozy_deploy_purge', COZY_DEPLOY_PURGE, false );
    do_action( 'litespeed_purge_all' );
} );

/* The transient holds term data only — never URLs. Links are built per
   request so TranslatePress localises them for the page's language; caching
   them once leaked /en/… (and its translated /en/brand/… base, a 404) into
   the menu of every Spanish page. */
function cozy_get_header_nav_data() {
    $data = get_transient( 'cozy_header_nav_data_v3' );
    if ( false === $data || ! is_array( $data ) ) {
        $data = cozy_build_header_nav_data();
        set_transient( 'cozy_header_nav_data_v3', $data, 12 * HOUR_IN_SECONDS );
    }

    $link = function( $item, $taxonomy ) {
        $url = get_term_link( (int) $item['term_id'], $taxonomy );
        return is_wp_error( $url ) ? null : $url;
    };
    foreach ( $data['cats'] as $i => $cat ) {
        $data['cats'][ $i ]['url'] = $link( $cat, 'product_cat' );
        foreach ( $cat['children'] as $j => $child ) {
            $data['cats'][ $i ]['children'][ $j ]['url'] = $link( $child, 'product_cat' );
        }
    }
    foreach ( $data['licenses'] as $i => $lic ) {
        $data['licenses'][ $i ]['url'] = $link( $lic, 'product_brand' );
    }
    return $data;
}

function cozy_build_header_nav_data() {

    $uncategorised_id = absint( get_option( 'default_product_cat' ) );
    $nav_cats_raw = get_terms( [
        'taxonomy'   => 'product_cat',
        'hide_empty' => true,
        'exclude'    => $uncategorised_id ? [ $uncategorised_id ] : [],
        'parent'     => 0,
        'orderby'    => 'count',
        'order'      => 'DESC',
        'number'     => 10,
    ] );

    $nav_cats = [];
    if ( ! is_wp_error( $nav_cats_raw ) && ! empty( $nav_cats_raw ) ) {
        foreach ( $nav_cats_raw as $cat ) {
            $cat_url = get_term_link( $cat );
            if ( is_wp_error( $cat_url ) ) continue;

            $children_raw = get_terms( [
                'taxonomy'   => 'product_cat',
                'hide_empty' => true,
                'parent'     => $cat->term_id,
                'orderby'    => 'name',
                'order'      => 'ASC',
            ] );

            $children = [];
            if ( ! is_wp_error( $children_raw ) && ! empty( $children_raw ) ) {
                foreach ( $children_raw as $child ) {
                    $children[] = [
                        'term_id' => $child->term_id,
                        'name'    => $child->name,
                    ];
                }
            }

            $nav_cats[] = [
                'term_id'  => $cat->term_id,
                'name'     => $cat->name,
                'children' => $children,
            ];
        }
    }

    /* Empty licences are left out: they'd link to an archive with no products. */
    $nav_licenses_raw = get_terms( [ 'taxonomy' => 'product_brand', 'hide_empty' => true ] );
    $nav_licenses = [];
    if ( ! is_wp_error( $nav_licenses_raw ) && ! empty( $nav_licenses_raw ) ) {
        foreach ( $nav_licenses_raw as $lic ) {
            $nav_licenses[] = [
                'term_id' => $lic->term_id,
                'name'    => $lic->name,
                'slug'    => $lic->slug,
            ];
        }
    }

    return [
        'cats'     => $nav_cats,
        'licenses' => $nav_licenses,
    ];
}

/**
 * Returns cached product IDs for the front page "Nuevos" section.
 */
function cozy_get_home_new_product_ids() {
    $cached = get_transient( 'cozy_home_new_pids' );
    if ( false !== $cached && is_array( $cached ) ) {
        return $cached;
    }

    $products = function_exists( 'wc_get_products' ) ? wc_get_products( [
        'limit'   => 4,
        'status'  => 'publish',
        'orderby' => 'date',
        'order'   => 'DESC',
        'return'  => 'ids',
    ] ) : [];

    set_transient( 'cozy_home_new_pids', $products, 6 * HOUR_IN_SECONDS );
    return $products;
}

/**
 * Returns cached product IDs for the front page "Top Ventas" section.
 */
function cozy_get_home_top_product_ids() {
    $cached = get_transient( 'cozy_home_top_pids' );
    if ( false !== $cached && is_array( $cached ) ) {
        return $cached;
    }

    $products = function_exists( 'wc_get_products' ) ? wc_get_products( [
        'limit'   => 4,
        'status'  => 'publish',
        'tag'     => [ 'top-sell' ],
        'orderby' => 'date',
        'order'   => 'DESC',
        'return'  => 'ids',
    ] ) : [];

    set_transient( 'cozy_home_top_pids', $products, 6 * HOUR_IN_SECONDS );
    return $products;
}

/**
 * Invalidate navigation & home product transients on changes.
 */
function cozy_clear_performance_transients() {
    delete_transient( 'cozy_header_nav_data' ); // pre-licence-URL cache key
    delete_transient( 'cozy_header_nav_data_v2' );
    delete_transient( 'cozy_header_nav_data_v3' );
    delete_transient( 'cozy_home_new_pids' );
    delete_transient( 'cozy_home_top_pids' );
}
add_action( 'created_product_cat',   'cozy_clear_performance_transients' );
add_action( 'edited_product_cat',    'cozy_clear_performance_transients' );
add_action( 'delete_product_cat',    'cozy_clear_performance_transients' );
add_action( 'created_product_brand', 'cozy_clear_performance_transients' );
add_action( 'edited_product_brand',  'cozy_clear_performance_transients' );
add_action( 'delete_product_brand',  'cozy_clear_performance_transients' );
add_action( 'save_post_product',     'cozy_clear_performance_transients' );

/* ------------------------------------------------------------------ */
/*  NEWSLETTER — Hostinger Reach subscription block                    */
/* ------------------------------------------------------------------ */

/**
 * Renders a Hostinger Reach subscription form outside the block editor by
 * running its block markup through do_blocks(), the same rendering path
 * Gutenberg uses. Avoids hardcoding the plugin's internal REST endpoint,
 * which isn't public API and could change without notice.
 *
 * inc/coming-soon.php builds its page manually and never calls wp_head()/
 * wp_footer(). That's a bigger problem than just "assets don't get printed":
 * WordPress core fires the 'wp_enqueue_scripts' action — the hook virtually
 * every plugin, including Reach, uses to register/enqueue its scripts and
 * styles in the first place — from inside wp_head() (see wp-includes/
 * default-filters.php: add_action('wp_head', 'wp_enqueue_scripts', 1)).
 * Skip wp_head() and that action never fires, so Reach's submit-handling JS
 * never even gets registered, let alone printed — confirmed live: the form
 * fell back to a native GET submit with the email sitting in the URL.
 * Firing the action ourselves first gives Reach (and everything else) its
 * normal chance to register before we render the block and print its assets.
 */
function cozy_reach_subscription_form( $form_id ) {
    if ( ! did_action( 'wp_enqueue_scripts' ) ) {
        do_action( 'wp_enqueue_scripts' );
    }

    $block_html = do_blocks( '<!-- wp:hostinger-reach/subscription {"formId":"' . esc_attr( $form_id ) . '"} /-->' );

    // If Reach rendered a valid form, output it:
    if ( ! empty( trim( $block_html ) ) && false !== strpos( $block_html, '<form' ) ) {
        echo $block_html;
        wp_print_styles();
        wp_print_scripts();
        return;
    }

    // Fallback: render native Cozy newsletter form with 1st layer legal information (RGPD/AEPD)
    cozy_render_newsletter_form();
}

/**
 * Generates the GDPR / AEPD 1st layer legal information and consent checkbox markup
 * for newsletter capture forms in The Cozy Fandom.
 *
 * Compliance: RGPD (Reglamento General de Protección de Datos) & LOPDGDD / AEPD.
 * Structure:
 * - Checkbox (mandatory, unchecked by default)
 * - Collapsible "+ Info legal" layer containing:
 *   - Responsable
 *   - Finalidad
 *   - Legitimación
 *   - Destinatarios
 *   - Derechos
 *   - Información adicional / Más info (link to full Privacy Policy)
 *
 * @param string $input_name Form input name for consent (default 'metadata.marketing_consent' for Reach, 'marketing_consent' for native).
 * @return string HTML markup.
 */
function cozy_get_newsletter_legal_layer_html( $input_name = 'metadata.marketing_consent' ) {
    $privacy_url = cozy_fandom_legal_link( 'politica-de-privacidad' );
    if ( '#' === $privacy_url || empty( $privacy_url ) ) {
        $privacy_url = home_url( '/politica-de-privacidad/' );
    }
    $admin_email = get_option( 'admin_email', 'hola@thecozyfandom.com' );
    $site_name   = get_bloginfo( 'name' ) ?: 'The Cozy Fandom';

    ob_start();
    ?>
    <div class="hostinger-reach-block-form-field cozy-reach-consent">
        <!-- Checkbox de consentimiento obligatorio (desmarcada por defecto) -->
        <label class="cozy-reach-consent__label">
            <input type="checkbox" name="<?php echo esc_attr( $input_name ); ?>" value="1" required>
            <span>
                Acepto recibir novedades y promociones de <?php echo esc_html( $site_name ); ?> y he leído la 
                <a href="<?php echo esc_url( $privacy_url ); ?>" target="_blank">Política de Privacidad</a>.
            </span>
        </label>

        <!-- Desplegable discreto (+ Info legal) -->
        <details class="cozy-reach-legal-details">
            <summary class="cozy-reach-legal-summary">+ Info legal</summary>
            <div class="cozy-reach-legal-content">
                <strong>Responsable:</strong> <?php echo esc_html( $site_name ); ?><br>
                <strong>Finalidad:</strong> Envío del descuento del 5% y comunicaciones comerciales.<br>
                <strong>Legitimación:</strong> Consentimiento expreso.<br>
                <strong>Destinatarios:</strong> Plataforma de email marketing (encargado de tratamiento). No se cederán datos a terceros salvo obligación legal.<br>
                <strong>Derechos:</strong> Acceder, rectificar y suprimir datos en <a href="mailto:<?php echo esc_attr( $admin_email ); ?>"><?php echo esc_html( $admin_email ); ?></a>.<br>
                <strong>Más info:</strong> Ver <a href="<?php echo esc_url( $privacy_url ); ?>" target="_blank">Política de Privacidad</a> completa.
            </div>
        </details>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * Injects mandatory GDPR marketing consent, 1st layer legal information (+ Info legal),
 * button text ("Conseguir mi 5%"), and email placeholder ("Introduce tu email")
 * into the Reach subscription block's rendered HTML.
 */
add_filter( 'render_block_hostinger-reach/subscription', function ( $block_content ) {
    // 1. Customize submit button text to "Conseguir mi 5%" unless in coming-soon mode
    if ( ! get_option( 'cozy_coming_soon_mode' ) ) {
        $block_content = preg_replace(
            '/(<button[^>]*class="[^"]*hostinger-reach-block-submit[^"]*"[^>]*>)(.*?)(<\/button>)/is',
            '$1<span>Conseguir mi 5%</span>$3',
            $block_content
        );
    }

    // 2. Customize email input placeholder to "Introduce tu email"
    if ( preg_match( '/<input[^>]*type="email"/i', $block_content ) ) {
        if ( preg_match( '/placeholder="[^"]*"/i', $block_content ) ) {
            $block_content = preg_replace(
                '/(<input[^>]*type="email"[^>]*?)placeholder="[^"]*"/i',
                '$1placeholder="Introduce tu email"',
                $block_content
            );
        } else {
            $block_content = preg_replace(
                '/(<input[^>]*type="email")/i',
                '$1 placeholder="Introduce tu email"',
                $block_content
            );
        }
    }

    // 3. Build GDPR legal layer (checkbox + details)
    $consent_field = cozy_get_newsletter_legal_layer_html( 'metadata.marketing_consent' );

    // Place after submit button: [ Input email ] -> [ Button: Conseguir mi 5% ] -> [ Consent Checkbox ] -> [ + Info legal ]
    if ( false !== strpos( $block_content, '</button>' ) ) {
        return preg_replace( '/(<\/button>)/i', '$1' . $consent_field, $block_content, 1 );
    }

    return str_replace( '</form>', $consent_field . '</form>', $block_content );
}, 10, 1 );

/**
 * Renders the native Cozy newsletter form with the RGPD/AEPD 1st layer legal information.
 * Used as a fallback whenever Reach block is unavailable.
 */
function cozy_render_newsletter_form() {
    ?>
    <form class="newsletter-form cozy-newsletter-form w-full flex flex-col gap-3" method="post" action="">
        <?php wp_nonce_field( 'cozy_newsletter', 'nonce' ); ?>
        
        <!-- Campo de email y botón -->
        <div class="flex flex-col sm:flex-row gap-3 w-full">
            <input type="email" name="email" placeholder="Introduce tu email" required
                   class="cozy-newsletter-input flex-1 bg-white border-2 border-white rounded-2xl px-5 py-3.5 text-sm text-cozy-coffee placeholder-cozy-coffee/40 outline-none focus:border-cozy-mint transition-colors"
                   style="border-radius:16px;">
            <button type="submit"
                    class="cozy-newsletter-submit shrink-0 bg-cozy-mint hover:bg-cozy-mintDark text-white font-bold px-7 py-3.5 rounded-2xl text-sm transition-all hover:-translate-y-0.5 hover:shadow-lg whitespace-nowrap cursor-pointer"
                    style="border-radius:16px;">
                Conseguir mi 5%
            </button>
        </div>

        <!-- Checkbox de consentimiento obligatorio y desplegable legal -->
        <?php echo cozy_get_newsletter_legal_layer_html( 'marketing_consent' ); ?>

        <!-- Mensajes de estado -->
        <div class="cozy-newsletter-status hidden text-center py-2 text-sm font-semibold"></div>
    </form>
    <?php
}

/* ------------------------------------------------------------------ */
/*  NEWSLETTER — Mailchimp API subscription (legacy, unused by default) */
/* ------------------------------------------------------------------ */

// Settings fields in WP Admin > Ajustes > Generales
add_action( 'admin_init', function () {
    // Mailchimp API Key
    register_setting( 'general', 'cozy_mailchimp_api_key', 'sanitize_text_field' );
    add_settings_field(
        'cozy_mailchimp_api_key',
        'Mailchimp API Key (Newsletter)',
        function () {
            $val = get_option( 'cozy_mailchimp_api_key', '' );
            echo '<input type="text" name="cozy_mailchimp_api_key" value="' . esc_attr( $val ) . '" class="regular-text" placeholder="xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx-us14">';
            echo '<p class="description">Clave de API de Mailchimp. Encuéntrala en <a href="https://admin.mailchimp.com/account/api/" target="_blank">admin.mailchimp.com/account/api</a></p>';
        },
        'general'
    );

    // Mailchimp List ID
    register_setting( 'general', 'cozy_mailchimp_list_id', 'sanitize_text_field' );
    add_settings_field(
        'cozy_mailchimp_list_id',
        'Mailchimp List ID (Newsletter)',
        function () {
            $val = get_option( 'cozy_mailchimp_list_id', '' );
            echo '<input type="text" name="cozy_mailchimp_list_id" value="' . esc_attr( $val ) . '" class="regular-text" placeholder="667877ef18">';
            echo '<p class="description">ID de la lista (Audience ID) de Mailchimp.</p>';
        },
        'general'
    );

    // WhatsApp Number
    register_setting( 'general', 'cozy_whatsapp_number', 'sanitize_text_field' );
    add_settings_field(
        'cozy_whatsapp_number',
        'WhatsApp Number',
        function () {
            $val = get_option( 'cozy_whatsapp_number', '' );
            echo '<input type="text" name="cozy_whatsapp_number" value="' . esc_attr( $val ) . '" class="regular-text" placeholder="34612345678">';
            echo '<p class="description">Número de WhatsApp (con código de país, sin +, sin espacios ni guiones). Si se deja vacío, el botón flotante no se mostrará.</p>';
        },
        'general'
    );

    // Instagram URL
    register_setting( 'general', 'cozy_instagram_url', 'esc_url_raw' );
    add_settings_field(
        'cozy_instagram_url',
        'Instagram URL',
        function () {
            $val = get_option( 'cozy_instagram_url', '' );
            echo '<input type="url" name="cozy_instagram_url" value="' . esc_url( $val ) . '" class="regular-text" placeholder="https://instagram.com/tu_perfil">';
            echo '<p class="description">Enlace al perfil de Instagram.</p>';
        },
        'general'
    );

    // TikTok URL
    register_setting( 'general', 'cozy_tiktok_url', 'esc_url_raw' );
    add_settings_field(
        'cozy_tiktok_url',
        'TikTok URL',
        function () {
            $val = get_option( 'cozy_tiktok_url', '' );
            echo '<input type="url" name="cozy_tiktok_url" value="' . esc_url( $val ) . '" class="regular-text" placeholder="https://tiktok.com/@tu_perfil">';
            echo '<p class="description">Enlace al perfil de TikTok.</p>';
        },
        'general'
    );
} );

add_action( 'wp_ajax_cozy_newsletter_subscribe',        'cozy_newsletter_subscribe' );
add_action( 'wp_ajax_nopriv_cozy_newsletter_subscribe', 'cozy_newsletter_subscribe' );

function cozy_newsletter_subscribe() {
    check_ajax_referer( 'cozy_newsletter', 'nonce' );

    $email = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
    if ( ! is_email( $email ) ) {
        wp_send_json_error( [ 'message' => 'Por favor introduce un email válido.' ] );
    }

    $result = cozy_mailchimp_upsert_subscriber( $email );

    if ( is_wp_error( $result ) ) {
        wp_send_json_error( [ 'message' => $result->get_error_message() ] );
    }

    wp_send_json_success();
}

/**
 * Adds/updates a subscriber in Mailchimp using the theme's configured API key + list.
 * Shared by the footer newsletter form and the "coming soon" waitlist form.
 *
 * @return true|WP_Error True on success, WP_Error with a user-facing message on failure.
 */
function cozy_mailchimp_upsert_subscriber( $email ) {
    // Check theme option → MC4WP plugin → Mailchimp for WooCommerce plugin
    $api_key = get_option( 'cozy_mailchimp_api_key', '' );
    if ( ! $api_key ) {
        $mc4wp   = get_option( 'mc4wp', [] );
        $api_key = $mc4wp['api_key'] ?? '';
    }
    if ( ! $api_key ) {
        $mc_options = get_option( 'mailchimp-woocommerce', [] );
        $api_key    = $mc_options['api_key'] ?? '';
    }

    if ( ! $api_key ) {
        return new WP_Error( 'cozy_no_mailchimp', 'Newsletter no configurada.' );
    }

    // Data center is the suffix after the last dash (e.g. "us14")
    $dc      = substr( $api_key, strrpos( $api_key, '-' ) + 1 );
    $list_id = get_option( 'cozy_mailchimp_list_id', '667877ef18' );
    $url     = "https://{$dc}.api.mailchimp.com/3.0/lists/{$list_id}/members/" . md5( strtolower( $email ) );

    $response = wp_remote_request( $url, [
        'method'  => 'PUT',
        'headers' => [
            'Authorization' => 'Basic ' . base64_encode( 'anystring:' . $api_key ),
            'Content-Type'  => 'application/json',
        ],
        'body'    => wp_json_encode( [
            'email_address' => $email,
            'status_if_new' => 'subscribed',
            'status'        => 'subscribed',
        ] ),
        'timeout' => 10,
    ] );

    if ( is_wp_error( $response ) ) {
        return new WP_Error( 'cozy_mailchimp_conn', 'Error de conexión. Inténtalo de nuevo.' );
    }

    $code = wp_remote_retrieve_response_code( $response );
    if ( $code === 200 || $code === 201 ) {
        return true;
    }

    $body = json_decode( wp_remote_retrieve_body( $response ), true );
    return new WP_Error( 'cozy_mailchimp_api', $body['detail'] ?? 'Error al suscribir. Inténtalo de nuevo.' );
}

/* ------------------------------------------------------------------ */
/*  FAVORITOS — wishlist stored in user meta                           */
/* ------------------------------------------------------------------ */
add_action( 'wp_ajax_cozy_toggle_favorite', 'cozy_toggle_favorite' );

function cozy_toggle_favorite() {
    check_ajax_referer( 'cozy_favorites', 'nonce' );

    $product_id = absint( $_POST['product_id'] ?? 0 );
    if ( ! $product_id ) {
        wp_send_json_error( [ 'message' => 'Producto no válido.' ] );
    }

    $user_id   = get_current_user_id();
    $favorites = array_values( array_filter( array_map( 'absint', (array) get_user_meta( $user_id, '_cozy_wishlist', true ) ) ) );

    $key = array_search( $product_id, $favorites, true );
    if ( false !== $key ) {
        unset( $favorites[ $key ] );
        $is_favorited = false;
        $item_html    = '';
    } else {
        $favorites[]  = $product_id;
        $is_favorited = true;
        ob_start();
        cozy_render_favorite_item( $product_id );
        $item_html = ob_get_clean();
    }

    update_user_meta( $user_id, '_cozy_wishlist', array_values( $favorites ) );

    wp_send_json_success( [
        'is_favorited' => $is_favorited,
        'count'        => count( $favorites ),
        'product_id'   => $product_id,
        'item_html'    => $item_html,
    ] );
}

/* ------------------------------------------------------------------ */
/*  FAVORITOS DE INVITADO — guests keep their wishlist in localStorage;   */
/*  these two endpoints let the browser render item cards for IDs it     */
/*  already has, and merge them into the account once the guest logs in. */
/* ------------------------------------------------------------------ */
add_action( 'wp_ajax_cozy_get_wishlist_items',        'cozy_get_wishlist_items' );
add_action( 'wp_ajax_nopriv_cozy_get_wishlist_items',  'cozy_get_wishlist_items' );

function cozy_get_wishlist_items() {
    $ids   = isset( $_POST['ids'] ) ? array_values( array_filter( array_map( 'absint', (array) $_POST['ids'] ) ) ) : [];
    $items = [];

    foreach ( $ids as $id ) {
        if ( ! wc_get_product( $id ) ) continue;
        ob_start();
        cozy_render_favorite_item( $id );
        $items[] = [ 'id' => $id, 'html' => ob_get_clean() ];
    }

    wp_send_json_success( [ 'items' => $items ] );
}

add_action( 'wp_ajax_cozy_merge_wishlist', 'cozy_merge_wishlist' );

function cozy_merge_wishlist() {
    check_ajax_referer( 'cozy_favorites', 'nonce' );

    $incoming = isset( $_POST['ids'] ) ? array_values( array_filter( array_map( 'absint', (array) $_POST['ids'] ) ) ) : [];
    if ( empty( $incoming ) ) {
        wp_send_json_success( [ 'count' => 0, 'added' => [] ] );
    }

    $user_id  = get_current_user_id();
    $existing = array_values( array_filter( array_map( 'absint', (array) get_user_meta( $user_id, '_cozy_wishlist', true ) ) ) );
    $new_ids  = array_values( array_diff( $incoming, $existing ) );
    $merged   = array_values( array_unique( array_merge( $existing, $new_ids ) ) );

    update_user_meta( $user_id, '_cozy_wishlist', $merged );

    $added = [];
    foreach ( $new_ids as $id ) {
        if ( ! wc_get_product( $id ) ) continue;
        ob_start();
        cozy_render_favorite_item( $id );
        $added[] = [ 'id' => $id, 'html' => ob_get_clean() ];
    }

    wp_send_json_success( [ 'count' => count( $merged ), 'added' => $added ] );
}

function cozy_render_favorite_item( $product_id ) {
    $product = wc_get_product( $product_id );
    if ( ! $product ) return;
    ?>
    <div class="cozy-fav-item flex items-center gap-3 py-3 border-b border-cozy-sand" data-product-id="<?php echo absint( $product_id ); ?>">
        <a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="shrink-0">
            <div class="w-16 h-16 rounded-xl overflow-hidden bg-cozy-cream flex items-center justify-center">
                <?php echo $product->get_image( 'thumbnail', [ 'class' => 'w-full h-full object-cover' ] ); // phpcs:ignore ?>
            </div>
        </a>
        <div class="flex-1 min-w-0">
            <h4 class="font-bold text-xs text-cozy-coffee line-clamp-2 mb-0.5">
                <a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="hover:text-cozy-mint transition-colors no-underline">
                    <?php echo esc_html( $product->get_name() ); ?>
                </a>
            </h4>
            <p class="text-xs text-cozy-coffee/60 m-0"><?php echo $product->get_price_html(); // phpcs:ignore ?></p>
        </div>
        <div class="flex flex-col items-center gap-1.5 shrink-0">
            <a href="<?php echo esc_url( $product->get_permalink() ); ?>"
               class="text-[10px] font-bold bg-cozy-mintLight text-cozy-mint px-2.5 py-1 rounded-lg hover:bg-cozy-mint hover:text-white transition-colors no-underline">
                Ver
            </a>
            <button type="button" data-action="toggle-favorite" data-product-id="<?php echo absint( $product_id ); ?>"
                    class="text-cozy-coffee/30 hover:text-red-400 transition-colors leading-none"
                    aria-label="Quitar de favoritos">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>
    </div>
    <?php
}

/* ------------------------------------------------------------------ */
/*  WOOCOMMERCE CART FRAGMENTS                                          */
/* ------------------------------------------------------------------ */
add_filter( 'woocommerce_add_to_cart_fragments', function ( $fragments ) {
    if ( ! class_exists( 'WooCommerce' ) ) return $fragments;

    $count = WC()->cart->get_cart_contents_count();

    $fragments['#cart-badge'] = sprintf(
        '<span id="cart-badge" data-cart-value="%s" class="%sabsolute -top-0.5 -right-0.5 bg-cozy-mintInk text-white text-[10px] w-5 h-5 rounded-full flex items-center justify-center font-bold shadow-sm">%d</span>',
        esc_attr( WC()->cart->get_cart_contents_total() ),
        $count > 0 ? '' : 'hidden ',
        $count
    );

    $fragments['#cart-badge-mobile'] = sprintf(
        '<span id="cart-badge-mobile" class="%scozy-mobile-action-badge">%d</span>',
        $count > 0 ? '' : 'hidden ',
        $count
    );

    $fragments['#cart-total'] = '<span id="cart-total" class="text-lg text-cozy-coffee">' . WC()->cart->get_cart_total() . '</span>';

    ob_start();
    cozy_render_mini_cart();
    $fragments['#cart-items'] = ob_get_clean();

    return $fragments;
} );

/* ------------------------------------------------------------------ */
/*  AJAX ADD TO CART HANDLER                                            */
/* ------------------------------------------------------------------ */
// Prevent WooCommerce core WC_Form_Handler from auto-adding items during wp_loaded on cozy_ajax_add_to_cart requests
add_action( 'init', function() {
    if ( isset( $_REQUEST['action'] ) && 'cozy_ajax_add_to_cart' === $_REQUEST['action'] ) {
        remove_action( 'wp_loaded', array( 'WC_Form_Handler', 'add_to_cart_action' ), 20 );
    }
} );

function cozy_ajax_add_to_cart() {
    check_ajax_referer( 'cozy_cart', 'nonce' );

    if ( ! class_exists( 'WooCommerce' ) || ! WC()->cart ) {
        wp_send_json_error( [ 'message' => __( 'WooCommerce no está activo.', 'woocommerce' ) ] );
    }

    $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
    if ( ! $product_id && isset( $_POST['add-to-cart'] ) ) {
        $product_id = absint( $_POST['add-to-cart'] );
    }

    if ( ! $product_id ) {
        wp_send_json_error( [ 'message' => __( 'Producto no encontrado.', 'woocommerce' ) ] );
    }

    $quantity     = isset( $_POST['quantity'] ) ? wc_stock_amount( wp_unslash( $_POST['quantity'] ) ) : 1;
    $variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
    $variations   = [];

    foreach ( $_POST as $key => $value ) {
        if ( 0 === strpos( $key, 'attribute_' ) ) {
            $variations[ $key ] = sanitize_text_field( wp_unslash( $value ) );
        }
    }

    $passed_validation = apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variations );

    if ( $passed_validation ) {
        $cart_item_key = WC()->cart->add_to_cart( $product_id, $quantity, $variation_id, $variations );

        if ( $cart_item_key ) {
            do_action( 'woocommerce_ajax_added_to_cart', $product_id );

            $count = WC()->cart->get_cart_contents_count();

            $fragments = [
                '#cart-badge' => sprintf(
                    '<span id="cart-badge" data-cart-value="%s" class="%sabsolute -top-0.5 -right-0.5 bg-cozy-mintInk text-white text-[10px] w-5 h-5 rounded-full flex items-center justify-center font-bold shadow-sm">%d</span>',
                    esc_attr( WC()->cart->get_cart_contents_total() ),
                    $count > 0 ? '' : 'hidden ',
                    $count
                ),
                '#cart-badge-mobile' => sprintf(
                    '<span id="cart-badge-mobile" class="%scozy-mobile-action-badge">%d</span>',
                    $count > 0 ? '' : 'hidden ',
                    $count
                ),
                '#cart-total' => '<span id="cart-total" class="text-lg text-cozy-coffee">' . WC()->cart->get_cart_total() . '</span>',
            ];

            ob_start();
            cozy_render_mini_cart();
            $fragments['#cart-items'] = ob_get_clean();

            $fragments = apply_filters( 'woocommerce_add_to_cart_fragments', $fragments );

            // GA4 add_to_cart item — the single-product button has no data-*
            // attributes, so the JS takes the item from here.
            $added = wc_get_product( $variation_id ?: $product_id );

            wp_send_json_success( [
                'fragments' => $fragments,
                'cart_hash' => WC()->cart->get_cart_hash(),
                'ga_item'   => $added ? [
                    'item_id'   => (string) $product_id,
                    'item_name' => $added->get_name(),
                    'price'     => (float) wc_get_price_to_display( $added ),
                    'quantity'  => (int) $quantity,
                ] : null,
            ] );
        }
    }

    $notices = wc_get_notices( 'error' );
    wc_clear_notices();
    $message = ! empty( $notices ) && isset( $notices[0]['notice'] )
        ? wp_strip_all_tags( $notices[0]['notice'] )
        : __( 'No se pudo añadir el producto al carrito.', 'woocommerce' );

    wp_send_json_error( [ 'message' => $message ] );
}
add_action( 'wp_ajax_cozy_ajax_add_to_cart',        'cozy_ajax_add_to_cart' );
add_action( 'wp_ajax_nopriv_cozy_ajax_add_to_cart', 'cozy_ajax_add_to_cart' );

/* ------------------------------------------------------------------ */
/*  FREE SHIPPING THRESHOLD — read from WooCommerce > Envío            */
/* ------------------------------------------------------------------ */
/**
 * Minimum amount of the "Envío gratuito" method in the shipping zone that
 * matches the store's base address, so the header banner and the cart-drawer
 * progress bar can't drift from what checkout actually charges.
 * Falls back to 60 when no minimum-amount free shipping method is configured.
 */
function cozy_get_free_shipping_threshold() {
    static $threshold = null;
    if ( null !== $threshold ) return $threshold;

    $threshold = 60.0;
    if ( class_exists( 'WC_Shipping_Zones' ) && function_exists( 'WC' ) && WC()->countries ) {
        $zone = WC_Shipping_Zones::get_zone_matching_package( [
            'destination' => [
                'country'  => WC()->countries->get_base_country(),
                'state'    => WC()->countries->get_base_state(),
                'postcode' => WC()->countries->get_base_postcode(),
            ],
        ] );
        foreach ( $zone->get_shipping_methods( true ) as $method ) {
            if ( 'free_shipping' === $method->id
                && in_array( $method->requires, [ 'min_amount', 'either', 'both' ], true )
                && (float) $method->min_amount > 0 ) {
                $threshold = (float) $method->min_amount;
                break;
            }
        }
    }

    $threshold = (float) apply_filters( 'cozy_free_shipping_threshold', $threshold );
    return $threshold;
}

/* Formatted for display, without decimals when it's a round amount ("60 €"). */
function cozy_get_free_shipping_threshold_html() {
    $threshold = cozy_get_free_shipping_threshold();
    if ( ! function_exists( 'wc_price' ) ) return number_format_i18n( $threshold ) . ' €';
    return wc_price( $threshold, [ 'decimals' => floor( $threshold ) == $threshold ? 0 : 2 ] );
}

/* ------------------------------------------------------------------ */
/*  MINI CART RENDERER                                                  */
/* ------------------------------------------------------------------ */
function cozy_render_mini_cart() {
    if ( ! class_exists( 'WooCommerce' ) ) return;
    $threshold = cozy_get_free_shipping_threshold();
    // Total neto tras descuentos + impuestos del carrito
    $subtotal = (float) WC()->cart->get_cart_contents_total() + (float) WC()->cart->get_cart_contents_tax();
    $remaining = max( 0, $threshold - $subtotal );
    $percent   = $threshold > 0 ? min( 100, max( 0, ( $subtotal / $threshold ) * 100 ) ) : 100;
    ?>
    <div id="cart-items" class="flex flex-col flex-grow min-h-0 overflow-hidden">
        <div id="cart-shipping-bar" class="px-5 py-3.5 bg-cozy-mintLight/40 border-b border-cozy-sand shrink-0">
            <div class="flex items-center justify-between text-xs font-semibold text-cozy-coffee mb-1.5">
                <?php if ( $subtotal >= $threshold ) : ?>
                    <span class="text-cozy-coffee font-bold flex items-center gap-1">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#88C4B5" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        ¡Enhorabuena! Tienes <strong class="text-cozy-mintDark">Envío GRATIS</strong>
                    </span>
                <?php else : ?>
                    <span><?php echo wp_kses_post( cozy_shipping_progress_html( $subtotal ) ); // inc/shop-incentives.php ?></span>
                <?php endif; ?>
                <span class="text-[11px] text-cozy-coffee/60 font-bold ml-1"><?php echo round( $percent ); ?>%</span>
            </div>
            <?php $reduced = cozy_reduced_shipping(); ?>
            <div class="relative w-full h-2 bg-white rounded-full overflow-hidden border border-cozy-sand/60">
                <div class="h-full bg-cozy-mint rounded-full transition-all duration-500 <?php echo $subtotal >= $threshold ? 'cozy-free-shipping-glow' : ''; ?>" style="width: <?php echo $percent; ?>%"></div>
                <?php if ( $reduced && $threshold > 0 ) : // tick at the reduced-shipping step ?>
                <span class="absolute top-0 bottom-0 w-0.5 bg-cozy-coffee/25" style="left: <?php echo esc_attr( round( $reduced['min'] / $threshold * 100, 2 ) ); ?>%" aria-hidden="true"></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="p-6 overflow-y-auto flex-grow space-y-4">
        <?php if ( WC()->cart->is_empty() ) : ?>
            <div class="text-center py-12 space-y-4">
                <?php echo cozy_icon( 'box-open', '48', 'text-cozy-coffee/20 block' ); ?>
                <p class="text-sm text-cozy-coffee/60">Aún no hay tesoros en tu carrito.</p>
                <button type="button" data-action="close-cart" class="text-xs font-bold text-cozy-mint hover:underline">¡Empezar a explorar!</button>
            </div>
        <?php else :
            foreach ( WC()->cart->get_cart() as $key => $item ) :
                $product    = $item['data'];
                $name       = $product->get_name();
                $qty        = $item['quantity'];
                $price      = WC()->cart->get_product_price( $product );
                $remove_url = wc_get_cart_remove_url( $key );
                $thumb      = $product->get_image( 'thumbnail', [ 'class' => 'w-full h-full object-cover' ] );
            ?>
            <div class="flex items-center gap-3 py-3 border-b border-cozy-sand">
                <div class="w-16 h-16 rounded-xl overflow-hidden bg-cozy-cream shrink-0"><?php echo $thumb; ?></div>
                <div class="flex-1 min-w-0">
                    <h4 class="font-bold text-xs text-cozy-coffee line-clamp-2"><?php echo esc_html( $name ); ?></h4>
                    <p class="text-xs text-cozy-coffee/60 mt-0.5"><?php echo $price; ?> × <?php echo $qty; ?></p>
                </div>
                <a href="<?php echo esc_url( $remove_url ); ?>"
                   class="shrink-0 text-cozy-coffee/40 hover:text-red-400 transition-colors ml-2"
                   title="Eliminar">
                    <?php echo cozy_icon( 'xmark', '14' ); ?>
                </a>
            </div>
            <?php endforeach; ?>
            <?php cozy_render_cart_suggestions( $subtotal ); // "Completa tu pedido" — inc/shop-incentives.php ?>
        <?php endif; ?>
        </div>
    </div>
    <?php
}

/* ------------------------------------------------------------------ */
/*  CUSTOM FOOTER                                                       */
/* ------------------------------------------------------------------ */
/* Resolves a legal page by slug; falls back to '#' until the page is created in WP Admin */
function cozy_fandom_legal_link( $slug ) {
    $page = get_page_by_path( $slug );
    return $page ? get_permalink( $page ) : '#';
}

function cozy_fandom_render_footer() {
    $shop_url    = class_exists( 'WooCommerce' ) ? get_permalink( wc_get_page_id( 'shop' ) ) : home_url( '/' );
    $account_url = class_exists( 'WooCommerce' ) ? get_permalink( wc_get_page_id( 'myaccount' ) ) : home_url( '/' );
    $cart_url    = class_exists( 'WooCommerce' ) ? wc_get_cart_url() : home_url( '/' );
    $blog_page_id = get_option( 'page_for_posts' );
    $blog_url     = $blog_page_id ? get_permalink( $blog_page_id ) : home_url( '/blog/' );

    $instagram_url = get_option( 'cozy_instagram_url', '' );
    $tiktok_url    = get_option( 'cozy_tiktok_url', '' );
    ?>
    <footer class="cozy-footer bg-cozy-coffee text-white/70 pt-14 pb-6 px-6 md:px-12 relative overflow-hidden">
        <div class="absolute top-0 left-1/4 w-72 h-72 bg-cozy-mint/10 rounded-full blur-3xl pointer-events-none" aria-hidden="true"></div>

        <div class="max-w-7xl mx-auto relative z-10">

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-10 pb-10 border-b border-white/10">

                <!-- Brand + social -->
                <div class="space-y-4">
                    <span class="font-serif text-xl font-bold text-white block">🌿 The Cozy Fandom</span>
                    <p class="text-xs text-white/60 leading-relaxed max-w-xs">
                        Coleccionables bonitos, esenciales aesthetic y detalles con alma para un hogar relajado.
                    </p>
                    <?php if ( ( ! empty( $instagram_url ) && $instagram_url !== '#' ) || ( ! empty( $tiktok_url ) && $tiktok_url !== '#' ) ) : ?>
                    <div class="flex items-center gap-3 pt-1">
                        <?php if ( ! empty( $instagram_url ) && $instagram_url !== '#' ) : ?>
                        <a href="<?php echo esc_url( $instagram_url ); ?>" target="_blank" rel="noopener noreferrer"
                           aria-label="Instagram"
                           class="w-10 h-10 rounded-full bg-white/10 hover:bg-cozy-mint flex items-center justify-center text-white hover:text-cozy-coffee transition-colors">
                            <?php echo cozy_icon( 'instagram', '16' ); ?>
                        </a>
                        <?php endif; ?>
                        <?php if ( ! empty( $tiktok_url ) && $tiktok_url !== '#' ) : ?>
                        <a href="<?php echo esc_url( $tiktok_url ); ?>" target="_blank" rel="noopener noreferrer"
                           aria-label="TikTok"
                           class="w-10 h-10 rounded-full bg-white/10 hover:bg-cozy-mint flex items-center justify-center text-white hover:text-cozy-coffee transition-colors">
                            <?php echo cozy_icon( 'tiktok', '16' ); ?>
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Tienda -->
                <div>
                    <h4 class="text-white font-bold text-xs uppercase tracking-wider mb-4">Tienda</h4>
                    <ul class="space-y-2.5 text-xs">
                        <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="hover:text-cozy-mint transition-colors">Inicio</a></li>
                        <li><a href="<?php echo esc_url( $shop_url ); ?>" class="hover:text-cozy-mint transition-colors">Boutique</a></li>
                        <li><a href="<?php echo esc_url( $blog_url ); ?>" class="hover:text-cozy-mint transition-colors">Blog</a></li>
                        <li><a href="<?php echo esc_url( $account_url ); ?>" class="hover:text-cozy-mint transition-colors">Mi cuenta</a></li>
                        <li><a href="<?php echo esc_url( $cart_url ); ?>" class="hover:text-cozy-mint transition-colors">Carrito</a></li>
                    </ul>
                </div>

                <!-- Legal / información -->
                <div>
                    <h4 class="text-white font-bold text-xs uppercase tracking-wider mb-4">Información</h4>
                    <ul class="space-y-2.5 text-xs">
                        <?php foreach ( [ 'sobre-nosotros' => 'Sobre nosotros', 'contacto' => 'Contacto', 'preguntas-frecuentes' => 'Preguntas frecuentes' ] as $trust_slug => $trust_label ) :
                            $trust_url = cozy_published_page_link( $trust_slug ); // only once published (inc/trust-pages.php)
                            if ( $trust_url ) : ?>
                        <li><a href="<?php echo esc_url( $trust_url ); ?>" class="hover:text-cozy-mint transition-colors"><?php echo esc_html( $trust_label ); ?></a></li>
                        <?php endif; endforeach; ?>
                        <li><a href="<?php echo esc_url( cozy_fandom_legal_link( 'envios-y-devoluciones' ) ); ?>" class="hover:text-cozy-mint transition-colors">Envíos y devoluciones</a></li>
                        <li><a href="<?php echo esc_url( cozy_fandom_legal_link( 'politica-de-privacidad' ) ); ?>" class="hover:text-cozy-mint transition-colors">Política de privacidad</a></li>
                        <li><a href="<?php echo esc_url( cozy_fandom_legal_link( 'politica-de-cookies' ) ); ?>" class="hover:text-cozy-mint transition-colors">Política de cookies</a></li>
                        <li><button type="button" data-action="open-cookie-settings" class="hover:text-cozy-mint transition-colors bg-transparent border-0 p-0 m-0 cursor-pointer text-left font-inherit">Cambiar mi decisión sobre cookies</button></li>
                        <li><a href="<?php echo esc_url( cozy_fandom_legal_link( 'terminos-y-condiciones' ) ); ?>" class="hover:text-cozy-mint transition-colors">Términos y condiciones</a></li>
                        <li><a href="<?php echo esc_url( cozy_fandom_legal_link( 'aviso-legal' ) ); ?>" class="hover:text-cozy-mint transition-colors">Aviso legal</a></li>
                        <li><a href="<?php echo esc_url( home_url( '/mapa-del-sitio/' ) ); ?>" class="hover:text-cozy-mint transition-colors">Mapa del sitio</a></li>
                    </ul>
                </div>

                <!-- Licencias — sitewide links to the /marca/… landings (see inc/licence-landings.php) -->
                <?php $footer_licences = cozy_licence_landing_links(); ?>
                <?php if ( $footer_licences ) : ?>
                <div>
                    <h4 class="text-white font-bold text-xs uppercase tracking-wider mb-4">Licencias</h4>
                    <ul class="space-y-2.5 text-xs">
                        <?php foreach ( $footer_licences as $label => $url ) : ?>
                        <li><a href="<?php echo esc_url( $url ); ?>" class="hover:text-cozy-mint transition-colors"><?php echo esc_html( $label ); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- Contacto -->
                <div>
                    <h4 class="text-white font-bold text-xs uppercase tracking-wider mb-4">Contacto</h4>
                    <p class="text-xs text-white/60 leading-relaxed mb-3">¿Tienes dudas? Te atendemos con un té calentito 🍵</p>
                    <a href="mailto:<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" class="text-xs font-bold text-cozy-mint hover:underline break-all">
                        <?php echo esc_html( get_option( 'admin_email' ) ); ?>
                    </a>
                </div>

            </div>

            <div class="pt-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-[11px] text-white/40">
                <span>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> The Cozy Fandom. Todos los derechos reservados.</span>
                <span>Hecho con ❤️ para fans cozy</span>
            </div>

        </div>
    </footer>
    <?php
}
add_action( 'wp_footer', 'cozy_fandom_render_footer' );

/* ------------------------------------------------------------------ */
/*  PRODUCT GRID OUTSIDE THE SHOP LOOP (home, blog posts, empty cart)  */
/* ------------------------------------------------------------------ */
/* Renders the same card as the shop archives (woocommerce/content-product.php)
   so a product looks identical everywhere. The .woocommerce wrapper gives
   pages that aren't WooCommerce pages the shop's ul.products grid CSS.
   $layout: 'quad' (2 → 4 columns) or 'pair' (always 2, for narrow columns).
   $card_args: callable( $product, $index ) returning content-product.php
   args ('cozy_badge', 'cozy_rank'). */
function cozy_render_product_grid( array $products, $list_name, $layout = 'quad', $card_args = null ) {
    global $product, $post;

    $products = array_filter( $products, function( $p ) {
        return $p instanceof WC_Product && $p->is_visible();
    } );
    if ( ! $products ) {
        return;
    }

    $prev_product = $product;
    $prev_post    = $post;
    $GLOBALS['cozy_ga_loop_index'] = 0;

    echo '<div class="woocommerce" data-ga-list-name="' . esc_attr( $list_name ) . '">';
    echo '<ul class="products cozy-grid-' . esc_attr( $layout ) . '">';
    $index = 0;
    foreach ( $products as $grid_product ) {
        $product = $grid_product;
        $post    = get_post( $grid_product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
        setup_postdata( $post );
        $args = is_callable( $card_args ) ? (array) call_user_func( $card_args, $grid_product, $index ) : [];
        wc_get_template( 'content-product.php', array_merge( [ 'cozy_lazy' => true ], $args ) );
        $index++;
    }
    echo '</ul></div>';

    $product = $prev_product;
    $post    = $prev_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
    wp_reset_postdata();
}

/* ─── My Account menu tweaks ────────────────────────────────── */
add_filter( 'woocommerce_account_menu_items', function ( $items ) {
    unset( $items['downloads'] );
    return $items;
} );

/* ─── Edit Account: hide currency plugin field + add Cerrar cuenta ─ */
add_action( 'woocommerce_edit_account_form_end', function () {
    ?>
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('p.form-row, .woocommerce-form-row, .form-row').forEach(function (row) {
            var lbl = row.querySelector('label');
            if (lbl && /currency/i.test(lbl.textContent || lbl.innerText || '')) {
                row.remove();
            }
        });
        document.querySelectorAll('[class*="currency"],[id*="currency"]').forEach(function (el) {
            var row = el.closest('p.form-row, .woocommerce-form-row, .form-row');
            if (row) { row.remove(); } else { el.remove(); }
        });
    });
    </script>
    <?php
} );

add_action( 'woocommerce_after_edit_account_form', function () {
    ?>
    <div style="margin-top:2rem;padding-top:1.25rem;border-top:1px solid #f2e6d5;">
        <p style="font-size:0.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:rgba(74,63,53,.5);margin:0 0 .6rem;">Gestión de la cuenta</p>
        <a href="<?php echo esc_url( wc_get_account_endpoint_url( 'delete-account' ) ); ?>"
           style="display:inline-flex;align-items:center;gap:.5rem;font-size:0.75rem;font-weight:600;color:#f87171;text-decoration:none;">
            <?php echo cozy_icon( 'user-xmark', '14' ); ?>
            Eliminar mi cuenta
        </a>
        <p style="font-size:0.7rem;color:rgba(74,63,53,.5);margin:.4rem 0 0;">Te pediremos confirmación antes de dar de baja tu cuenta.</p>
    </div>
    <?php
} );

/* ─── Delete Account endpoint ────────────────────────────────── */
add_action( 'init', function () {
    add_rewrite_endpoint( 'delete-account', EP_ROOT | EP_PAGES );
} );

add_action( 'woocommerce_account_delete-account_endpoint', function () {
    if (
        isset( $_POST['cozy_delete_account'], $_POST['_wpnonce'] )
        && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'cozy_delete_account' )
    ) {
        $user_id = get_current_user_id();
        if ( $user_id && ! user_can( $user_id, 'manage_options' ) ) {
            $password = isset( $_POST['cozy_confirm_password'] ) ? sanitize_text_field( wp_unslash( $_POST['cozy_confirm_password'] ) ) : '';
            $user     = get_userdata( $user_id );

            if ( $user && wp_check_password( $password, $user->user_pass, $user->ID ) ) {
                require_once ABSPATH . 'wp-admin/includes/user.php';
                wp_delete_user( $user_id );
                wp_logout();
                wp_safe_redirect( add_query_arg( 'cuenta_eliminada', '1', home_url( '/' ) ) );
                exit;
            } else {
                wp_safe_redirect( add_query_arg( 'error', 'password', wc_get_account_endpoint_url( 'delete-account' ) ) );
                exit;
            }
        }
    }
    wc_get_template( 'myaccount/delete-account.php' );
} );

/* ─── Rename flat-rate shipping label ───────────────────────── */
add_filter( 'woocommerce_shipping_rate_label', function ( $label, $method ) {
    if ( $method->get_method_id() === 'flat_rate' ) {
        $label = 'Gastos de envío';
    }
    return $label;
}, 10, 2 );

/* ─── Format 0€ shipping cost as "Gratis" in cart/checkout ────── */
add_filter( 'woocommerce_cart_shipping_method_full_label', function( $label, $method ) {
    $cost = (float) $method->cost;
    if ( $method->get_shipping_tax() > 0 && WC()->cart && WC()->cart->display_prices_including_tax() ) {
        $cost += (float) $method->get_shipping_tax();
    }

    if ( 0.0 === $cost || ( $cost < 0.01 && $cost >= 0 ) ) {
        $method_name = $method->get_label();
        if ( false !== mb_strpos( mb_strtolower( $method_name ), 'gratis' ) ) {
            return esc_html( $method_name ) . ' <span class="text-green-600 font-bold">(Gratis)</span>';
        }
        return esc_html( $method_name ) . ': <span class="text-green-600 font-bold">Gratis</span>';
    }

    return $label;
}, 10, 2 );

/* ─── Force Shipping Calculation on Cart Page ────────────────── */
add_filter( 'option_woocommerce_shipping_cost_requires_address', '__return_false' );

add_filter( 'option_woocommerce_default_customer_address', function( $val ) {
    return $val ? $val : 'base';
} );

// Ensure shipping packages always have a destination country (defaults to ES / store base)
add_filter( 'woocommerce_cart_shipping_packages', function( $packages ) {
    $base_loc = function_exists( 'wc_get_base_location' ) ? wc_get_base_location() : [ 'country' => 'ES' ];
    $default_country = ! empty( $base_loc['country'] ) ? $base_loc['country'] : 'ES';

    foreach ( $packages as $i => $package ) {
        if ( empty( $package['destination']['country'] ) ) {
            $packages[ $i ]['destination']['country'] = $default_country;
        }
    }
    return $packages;
}, 10, 1 );

// Ensure customer shipping country is set & shipping recalculated on cart page load
add_action( 'template_redirect', function() {
    if ( is_admin() || ! class_exists( 'WooCommerce' ) ) return;
    if ( is_cart() || is_page( 'cart' ) || is_page( 'carrito' ) ) {
        if ( isset( WC()->customer ) && WC()->customer ) {
            $shipping_country = WC()->customer->get_shipping_country();
            if ( empty( $shipping_country ) ) {
                $base_loc = function_exists( 'wc_get_base_location' ) ? wc_get_base_location() : [ 'country' => 'ES' ];
                $default_country = ! empty( $base_loc['country'] ) ? $base_loc['country'] : 'ES';

                WC()->customer->set_billing_country( $default_country );
                WC()->customer->set_shipping_country( $default_country );
                WC()->customer->save();
            }
        }
        if ( isset( WC()->cart ) && WC()->cart ) {
            WC()->cart->calculate_shipping();
            WC()->cart->calculate_totals();
        }
    }
}, 5 );

/* ─── Tracking number block on view-order page ──────────────── */
add_action( 'woocommerce_order_details_after_order_table', function ( $order ) {
    $codigo  = $order->get_meta( 'numero_seguimiento', true );
    $enlace  = $order->get_meta( 'enlace_seguimiento', true );

    if ( empty( $codigo ) ) {
        return;
    }

    $has_link = ! empty( $enlace ) && filter_var( $enlace, FILTER_VALIDATE_URL );
    ?>
    <div style="margin-top:1.5rem;background:#FAFAF8;border:1px solid #EEE4D8;border-radius:20px;padding:1.25rem 1.5rem;display:flex;align-items:center;gap:1rem;flex-wrap:wrap;">
        <div style="width:40px;height:40px;background:#D4EDE1;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <?php echo cozy_icon( 'truck', '16', 'text-[#3A7D5A]' ); ?>
        </div>
        <div style="flex:1;min-width:0;">
            <p style="margin:0 0 .2rem;font-size:.65rem;font-weight:700;text-transform:uppercase;letter-spacing:.08em;color:rgba(74,63,53,.45);">Número de seguimiento</p>
            <?php if ( $has_link ) : ?>
            <a href="<?php echo esc_url( $enlace ); ?>" target="_blank" rel="noopener noreferrer"
               style="font-size:.95rem;font-weight:700;color:#3A7D5A;text-decoration:none;word-break:break-all;display:inline-flex;align-items:center;gap:.4rem;">
                <?php echo esc_html( $codigo ); ?>
                <?php echo cozy_icon( 'arrow-up-right-from-square', '10', 'opacity-70' ); ?>
            </a>
            <?php else : ?>
            <span style="font-size:.95rem;font-weight:700;color:#3A4A3A;word-break:break-all;"><?php echo esc_html( $codigo ); ?></span>
            <?php endif; ?>
        </div>
        <?php if ( $has_link ) : ?>
        <a href="<?php echo esc_url( $enlace ); ?>" target="_blank" rel="noopener noreferrer"
           style="flex-shrink:0;background:#88c4b5;color:#3a3128;font-size:.75rem;font-weight:700;padding:.5rem 1.1rem;border-radius:999px;text-decoration:none;display:inline-flex;align-items:center;gap:.4rem;">
            <?php echo cozy_icon( 'magnifying-glass', '14' ); ?>
            Rastrear paquete
        </a>
        <?php endif; ?>
    </div>
    <?php
} );


/* ─── AJAX Product Search Suggestions ────────────────────────── */
add_action( 'wp_ajax_cozy_ajax_search',        'cozy_ajax_search' );
add_action( 'wp_ajax_nopriv_cozy_ajax_search', 'cozy_ajax_search' );

function cozy_ajax_search() {
    $term = isset( $_GET['term'] ) ? sanitize_text_field( wp_unslash( $_GET['term'] ) ) : '';
    if ( strlen( $term ) < 2 ) {
        wp_send_json_success( [] );
        exit;
    }

    if ( ! class_exists( 'WooCommerce' ) ) {
        wp_send_json_success( [] );
        exit;
    }

    $products = wc_get_products( [
        'status'     => 'publish',
        'limit'      => 6,
        's'          => $term,
        'visibility' => 'catalog',
    ] );

    $suggestions = [];
    foreach ( $products as $product ) {
        $suggestions[] = [
            'id'    => $product->get_id(),
            'title' => $product->get_name(),
            'url'   => $product->get_permalink(),
            'image' => wp_get_attachment_image_url( $product->get_image_id(), 'thumbnail' ) ?: wc_placeholder_img_src(),
            'price' => $product->get_price_html(),
        ];
    }

    wp_send_json_success( $suggestions );
    exit;
}

/* ------------------------------------------------------------------ */
/*  TELÉFONO OBLIGATORIO — lo exige el transportista                    */
/* ------------------------------------------------------------------ */
/* Cubre: checkout clásico (shortcode), y las pantallas de dirección de
   facturación/envío en "Mi cuenta". El checkout por BLOQUES (Gutenberg)
   no lee estos filtros — ese se configura aparte, ver nota más abajo. */
add_filter( 'woocommerce_checkout_fields', function ( $fields ) {
    if ( isset( $fields['billing']['billing_phone'] ) ) {
        $fields['billing']['billing_phone']['required'] = true;
        $fields['billing']['billing_phone']['label'] = 'Teléfono *';
    }
    if ( isset( $fields['shipping']['shipping_phone'] ) ) {
        $fields['shipping']['shipping_phone']['required'] = true;
        $fields['shipping']['shipping_phone']['label'] = 'Teléfono *';
    }
    return $fields;
}, 9999 );

add_filter( 'woocommerce_billing_fields', function ( $fields ) {
    if ( isset( $fields['billing_phone'] ) ) {
        $fields['billing_phone']['required'] = true;
    }
    return $fields;
}, 9999 );

add_filter( 'woocommerce_shipping_fields', function ( $fields ) {
    if ( ! isset( $fields['shipping_phone'] ) ) {
        $fields['shipping_phone'] = [
            'label'        => __( 'Teléfono', 'woocommerce' ),
            'required'     => true,
            'type'         => 'tel',
            'class'        => [ 'form-row-wide' ],
            'priority'     => 25,
            'validate'     => [ 'phone' ],
            'autocomplete' => 'tel',
        ];
    } else {
        $fields['shipping_phone']['required'] = true;
    }
    return $fields;
}, 9999 );

/* Validación en servidor: bloquea el pedido si falta el teléfono,
   sea cual sea el checkout usado (clásico shortcode o bloques Gutenberg).
   Los filtros de arriba solo cambian el HTML del formulario; esto es lo
   que realmente lo hace obligatorio a nivel de pedido. */
add_action( 'woocommerce_after_checkout_validation', function ( $data, $errors ) {
    $billing_phone  = ! empty( $data['billing_phone'] ) ? trim( $data['billing_phone'] ) : '';
    $shipping_phone = ! empty( $data['shipping_phone'] ) ? trim( $data['shipping_phone'] ) : '';

    if ( empty( $billing_phone ) && empty( $shipping_phone ) ) {
        $errors->add( 'billing_phone', 'Por favor introduce un número de teléfono — es necesario para la entrega.' );
    }
}, 10, 2 );

add_action( 'woocommerce_store_api_checkout_update_order_from_request', function ( $order, $request ) {
    $phone = $order->get_billing_phone() ?: $order->get_shipping_phone();
    if ( ! $phone ) {
        throw new Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
            'cozy_phone_required',
            'Por favor introduce un número de teléfono — es necesario para la entrega.',
            400
        );
    }
    // Aseguramos que el teléfono quede guardado tanto en facturación como en envío para las agencias de transporte
    if ( ! $order->get_billing_phone() && $phone ) {
        $order->set_billing_phone( $phone );
    }
    if ( ! $order->get_shipping_phone() && $phone ) {
        $order->set_shipping_phone( $phone );
    }
}, 10, 2 );

/* ------------------------------------------------------------------ */
/*  ADMIN — filtro "Solo con 1 imagen" en el listado de Productos       */
/* ------------------------------------------------------------------ */
/* Detecta productos con imagen destacada pero sin ninguna imagen de
   galería (_product_image_gallery vacío o inexistente), útil para
   encontrar fichas incompletas tras una importación. */
add_action( 'restrict_manage_posts', function( $post_type ) {
    if ( 'product' !== $post_type ) return;
    $selected = isset( $_GET['cozy_single_image'] ) ? sanitize_text_field( wp_unslash( $_GET['cozy_single_image'] ) ) : '';
    ?>
    <select name="cozy_single_image">
        <option value=""><?php esc_html_e( 'Todas las imágenes', 'cozy-fandom-child' ); ?></option>
        <option value="1" <?php selected( $selected, '1' ); ?>><?php esc_html_e( 'Solo con 1 imagen', 'cozy-fandom-child' ); ?></option>
    </select>
    <?php
} );

add_action( 'pre_get_posts', function( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() ) return;
    if ( 'product' !== $query->get( 'post_type' ) ) return;
    if ( empty( $_GET['cozy_single_image'] ) ) return;

    $meta_query   = (array) $query->get( 'meta_query' );
    $meta_query[] = [
        'key'     => '_thumbnail_id',
        'compare' => 'EXISTS',
    ];
    $meta_query[] = [
        'relation' => 'OR',
        [
            'key'     => '_product_image_gallery',
            'compare' => 'NOT EXISTS',
        ],
        [
            'key'     => '_product_image_gallery',
            'value'   => '',
            'compare' => '=',
        ],
    ];
    $query->set( 'meta_query', $meta_query );
} );

/* ------------------------------------------------------------------ */
/*  ADMIN — Filtro "Sin marca / Sin licencia" en listado de Productos  */
/* ------------------------------------------------------------------ */
/* 1. Añade la opción "— Sin marca —" dentro del desplegable de marcas
   existente en la pantalla de Productos de wp-admin. */
add_filter( 'wp_dropdown_cats', function( $output, $r ) {
    global $pagenow, $post_type;
    if ( ! is_admin() || 'edit.php' !== $pagenow || 'product' !== $post_type ) {
        return $output;
    }

    if ( isset( $r['taxonomy'] ) && 'product_brand' === $r['taxonomy'] ) {
        $selected = isset( $_GET['product_brand'] ) ? sanitize_text_field( wp_unslash( $_GET['product_brand'] ) ) : '';
        $is_selected = in_array( $selected, [ 'no_brand', 'cozy_no_brand', 'none', 'sin-marca' ], true );
        $no_brand_option = '<option value="no_brand"' . ( $is_selected ? ' selected="selected"' : '' ) . '>— Sin marca / Sin licencia —</option>';

        // Insertar justo después de la primera opción ("Filtrar por marca")
        $pos = strpos( $output, '</option>' );
        if ( false !== $pos ) {
            $output = substr_replace( $output, '</option>' . "\n\t" . $no_brand_option, $pos, 9 );
        }
    }
    return $output;
}, 10, 2 );

/* 2. Modifica la consulta para buscar productos sin ninguna marca asignada (NOT EXISTS). */
add_action( 'pre_get_posts', function( $query ) {
    if ( ! is_admin() || ! $query->is_main_query() ) return;
    if ( 'product' !== $query->get( 'post_type' ) ) return;

    $brand = isset( $_GET['product_brand'] ) ? sanitize_text_field( wp_unslash( $_GET['product_brand'] ) ) : '';
    if ( in_array( $brand, [ 'no_brand', 'cozy_no_brand', 'none', 'sin-marca' ], true ) ) {
        // Limpiar el query var para evitar que WP intente buscar un término con slug 'no_brand'
        unset( $query->query_vars['product_brand'], $query->query['product_brand'] );

        $tax_query = (array) $query->get( 'tax_query' );
        // Eliminar cualquier condición previa sobre product_brand
        $tax_query = array_filter( $tax_query, function( $clause ) {
            if ( is_array( $clause ) && isset( $clause['taxonomy'] ) && 'product_brand' === $clause['taxonomy'] ) {
                return false;
            }
            return true;
        } );

        // Añadir la condición NOT EXISTS para filtrar productos sin marca
        $tax_query[] = [
            'taxonomy' => 'product_brand',
            'operator' => 'NOT EXISTS',
        ];

        $query->set( 'tax_query', $tax_query );
    }
}, 5 );

/* ------------------------------------------------------------------ */
/*  FECHA DE NACIMIENTO (Birthdate) in WooCommerce & WP Admin         */
/* ------------------------------------------------------------------ */

// Guardar fecha de nacimiento desde la página "Detalles de la cuenta" de WooCommerce
add_action( 'woocommerce_save_account_details', function( $user_id ) {
    if ( isset( $_POST['account_birthdate'] ) ) {
        $birthdate = sanitize_text_field( wp_unslash( $_POST['account_birthdate'] ) );
        update_user_meta( $user_id, 'birthdate', $birthdate );
    }
} );

// Mostrar el campo de fecha de nacimiento en el perfil de usuario en WP Admin
add_action( 'show_user_profile', 'cozy_show_extra_profile_fields' );
add_action( 'edit_user_profile', 'cozy_show_extra_profile_fields' );

function cozy_show_extra_profile_fields( $user ) {
    $birthdate = get_user_meta( $user->ID, 'birthdate', true );
    ?>
    <h3><?php esc_html_e( 'Información personal adicional', 'woocommerce' ); ?></h3>
    <table class="form-table">
        <tr>
            <th><label for="birthdate"><?php esc_html_e( 'Fecha de nacimiento', 'woocommerce' ); ?></label></th>
            <td>
                <input type="date" name="birthdate" id="birthdate" value="<?php echo esc_attr( $birthdate ); ?>" class="regular-text" />
                <p class="description"><?php esc_html_e( 'Fecha de nacimiento del cliente / usuario.', 'woocommerce' ); ?></p>
            </td>
        </tr>
    </table>
    <?php
}

// Guardar el campo de fecha de nacimiento desde el perfil de usuario en WP Admin
add_action( 'personal_options_update', 'cozy_save_extra_profile_fields' );
add_action( 'edit_user_profile_update', 'cozy_save_extra_profile_fields' );

function cozy_save_extra_profile_fields( $user_id ) {
    if ( ! current_user_can( 'edit_user', $user_id ) ) {
        return false;
    }
    if ( isset( $_POST['birthdate'] ) ) {
        update_user_meta( $user_id, 'birthdate', sanitize_text_field( wp_unslash( $_POST['birthdate'] ) ) );
    }
}

/* ------------------------------------------------------------------ */
/*  LIMPIAR NOTIFICACIONES DE CARRITO EN MI CUENTA                    */
/* ------------------------------------------------------------------ */
add_action( 'template_redirect', function () {
    if ( ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
        return;
    }
    if ( ! function_exists( 'wc_get_notices' ) || ! function_exists( 'wc_set_notices' ) ) {
        return;
    }

    $all_notices = wc_get_notices();
    if ( empty( $all_notices ) ) {
        return;
    }

    $modified = false;
    foreach ( $all_notices as $type => $notices ) {
        foreach ( $notices as $key => $notice_data ) {
            $notice_text = is_array( $notice_data ) ? ( $notice_data['notice'] ?? '' ) : (string) $notice_data;

            // Filtrar avisos del carrito (eliminaciones, enlace ¿Deshacer?, adiciones) que no corresponden a Mi Cuenta
            if (
                strpos( $notice_text, 'eliminado' ) !== false ||
                strpos( $notice_text, 'Deshacer' ) !== false ||
                strpos( $notice_text, 'removed' ) !== false ||
                strpos( $notice_text, 'undo' ) !== false ||
                strpos( $notice_text, 'añadido' ) !== false ||
                strpos( $notice_text, 'carrito' ) !== false
            ) {
                unset( $all_notices[ $type ][ $key ] );
                $modified = true;
            }
        }

        if ( empty( $all_notices[ $type ] ) ) {
            unset( $all_notices[ $type ] );
        }
    }

    if ( $modified ) {
        wc_set_notices( $all_notices );
    }
}, 5 );

/* ------------------------------------------------------------------ */
/*  FIRST-PURCHASE ONLY COUPONS (e.g. cozywelcome)                    */
/* ------------------------------------------------------------------ */
/**
 * Check if a customer (by user ID or billing email) has any previous paid/completed orders.
 */
function cozy_is_first_order_customer( $email = '', $user_id = 0 ) {
    if ( ! $user_id && is_user_logged_in() ) {
        $user_id = get_current_user_id();
    }

    // 1. Check logged-in user orders count
    if ( $user_id > 0 ) {
        $order_count = wc_get_customer_order_count( $user_id );
        if ( $order_count > 0 ) {
            return false;
        }
        if ( empty( $email ) ) {
            $user = get_userdata( $user_id );
            if ( $user && ! empty( $user->user_email ) ) {
                $email = $user->user_email;
            }
        }
    }

    // 2. Check billing email history against completed, processing, or on-hold orders
    if ( ! empty( $email ) ) {
        // Check if there is an existing WP user with this email who has orders
        $existing_user = get_user_by( 'email', $email );
        if ( $existing_user && $existing_user->ID ) {
            if ( wc_get_customer_order_count( $existing_user->ID ) > 0 ) {
                return false;
            }
        }

        // Check past orders by billing email
        $past_orders = wc_get_orders( [
            'billing_email' => $email,
            'limit'         => 1,
            'status'        => [ 'wc-completed', 'wc-processing', 'wc-on-hold' ],
            'return'        => 'ids',
        ] );

        if ( ! empty( $past_orders ) ) {
            return false;
        }
    }

    return true;
}

/**
 * Filter when applying coupon (Cart & Checkout pages, including AJAX updates).
 */
add_filter( 'woocommerce_coupon_is_valid', function( $is_valid, $coupon, $discount ) {
    if ( ! $is_valid ) {
        return $is_valid;
    }

    $first_order_coupons = apply_filters( 'cozy_first_order_coupons', [ 'cozywelcome' ] );
    $code = strtolower( $coupon->get_code() );

    if ( in_array( $code, $first_order_coupons, true ) ) {
        $email = '';
        if ( is_user_logged_in() ) {
            $current_user = wp_get_current_user();
            $email = $current_user ? $current_user->user_email : '';
        } elseif ( ! empty( $_POST['billing_email'] ) ) {
            $email = sanitize_email( wp_unslash( $_POST['billing_email'] ) );
        } elseif ( ! empty( $_POST['post_data'] ) ) {
            $post_data = [];
            parse_str( wp_unslash( $_POST['post_data'] ), $post_data );
            if ( ! empty( $post_data['billing_email'] ) ) {
                $email = sanitize_email( $post_data['billing_email'] );
            }
        } elseif ( function_exists( 'WC' ) && WC()->customer && WC()->customer->get_billing_email() ) {
            $email = sanitize_email( WC()->customer->get_billing_email() );
        }

        if ( ! empty( $email ) || is_user_logged_in() ) {
            if ( ! cozy_is_first_order_customer( $email, get_current_user_id() ) ) {
                throw new Exception( sprintf( __( 'El cupón "%s" solo es válido para tu primera compra.', 'cozy-fandom-child' ), $coupon->get_code() ) );
            }
        }
    }

    return $is_valid;
}, 10, 3 );

/**
 * Final validation during checkout processing (catches guests who entered coupon before typing email).
 */
add_action( 'woocommerce_after_checkout_validation', function( $data, $errors ) {
    if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
        return;
    }

    $applied_coupons = WC()->cart->get_applied_coupons();
    if ( empty( $applied_coupons ) ) {
        return;
    }

    $first_order_coupons = apply_filters( 'cozy_first_order_coupons', [ 'cozywelcome' ] );
    $email = ! empty( $data['billing_email'] ) ? sanitize_email( $data['billing_email'] ) : '';

    foreach ( $applied_coupons as $code ) {
        if ( in_array( strtolower( $code ), $first_order_coupons, true ) ) {
            if ( ! cozy_is_first_order_customer( $email, get_current_user_id() ) ) {
                WC()->cart->remove_coupon( $code );
                $errors->add( 'coupon_error', sprintf( __( 'El cupón "%s" solo es válido para clientes en su primera compra.', 'cozy-fandom-child' ), $code ) );
                break;
            }
        }
    }
}, 10, 2 );

/* ------------------------------------------------------------------ */
/*  SITE KIT SIGN-IN WITH GOOGLE — COZY DESIGN CUSTOMIZATION           */
/* ------------------------------------------------------------------ */
/**
 * Customize Site Kit Sign-in with Google button options to match Cozy aesthetic.
 */
add_filter( 'script_loader_tag', function( $tag, $handle, $src ) {
    if ( strpos( $tag, 'data-siwg-config' ) !== false ) {
        // Adjust button to pill shape, large size, and proportional width
        $tag = str_replace( '"shape":"rectangular"', '"shape":"pill","size":"large","width":340', $tag );
    }
    return $tag;
}, 10, 3 );

/* ------------------------------------------------------------------ */
/*  LLMS.TXT GENERATOR — Dynamic AI Indexing for WooCommerce           */
/* ------------------------------------------------------------------ */
add_action( 'init', function() {
    add_rewrite_rule( '^llms\.txt$', 'index.php?cozy_llms_txt=1', 'top' );
    add_rewrite_rule( '^llms-full\.txt$', 'index.php?cozy_llms_txt=full', 'top' );
} );

add_filter( 'query_vars', function( $vars ) {
    $vars[] = 'cozy_llms_txt';
    return $vars;
} );

// Refrescar reglas de reescritura automáticamente si la regla de llms.txt aún no está registrada
add_action( 'wp_loaded', function() {
    $rules = get_option( 'rewrite_rules' );
    if ( ! isset( $rules['^llms\.txt$'] ) ) {
        flush_rewrite_rules();
    }
} );

add_action( 'template_redirect', function() {
    $mode = get_query_var( 'cozy_llms_txt' );
    if ( ! $mode ) {
        return;
    }

    status_header( 200 );
    header( 'Content-Type: text/plain; charset=utf-8' );
    header( 'Cache-Control: public, max-age=3600' );

    $site_name = get_bloginfo( 'name' );
    $site_desc = get_bloginfo( 'description' );

    echo "# " . $site_name . "\n\n";
    echo "> " . ( $site_desc ?: 'Tienda online de productos cozy, papelería, ramen, merchandising fandom y regalos adorables.' ) . "\n\n";

    echo "## Páginas Principales\n";
    echo "- [Inicio](" . esc_url( home_url( '/' ) ) . "): Página principal de la tienda.\n";
    if ( function_exists( 'wc_get_page_id' ) ) {
        $shop_page_id = wc_get_page_id( 'shop' );
        if ( $shop_page_id > 0 ) {
            echo "- [Tienda](" . esc_url( get_permalink( $shop_page_id ) ) . "): Catálogo completo de productos.\n";
        }
    }
    echo "\n";

    // Categorías de productos
    if ( taxonomy_exists( 'product_cat' ) ) {
        $categories = get_terms( [
            'taxonomy'   => 'product_cat',
            'hide_empty' => true,
        ] );

        if ( ! empty( $categories ) && ! is_wp_error( $categories ) ) {
            echo "## Categorías de Productos\n";
            foreach ( $categories as $cat ) {
                $cat_url  = get_term_link( $cat );
                $cat_desc = ! empty( $cat->description ) ? wp_strip_all_tags( $cat->description ) : 'Productos de la categoría ' . $cat->name;
                echo "- [" . esc_html( $cat->name ) . "](" . esc_url( $cat_url ) . "): " . esc_html( $cat_desc ) . "\n";
            }
            echo "\n";
        }
    }

    // Catálogo completo de productos
    echo "## Catálogo Completo de Productos\n\n";

    if ( function_exists( 'wc_get_products' ) ) {
        $products = wc_get_products( [
            'status'  => 'publish',
            'limit'   => -1,
            'orderby' => 'title',
            'order'   => 'ASC',
        ] );

        foreach ( $products as $product ) {
            if ( ! $product instanceof WC_Product ) {
                continue;
            }
            $title     = $product->get_name();
            $permalink = $product->get_permalink();
            $price     = $product->get_price();
            $currency  = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '€';
            $price_str = $price !== '' ? $price . ' ' . $currency : '';
            $stock     = $product->is_in_stock() ? 'En stock' : 'Agotado';

            $raw_desc   = $product->get_short_description() ?: $product->get_description();
            $desc_clean = trim( wp_strip_all_tags( html_entity_decode( $raw_desc, ENT_QUOTES, 'UTF-8' ) ) );
            $desc_clean = preg_replace( '/\s+/', ' ', $desc_clean );
            if ( mb_strlen( $desc_clean ) > 140 ) {
                $desc_clean = mb_substr( $desc_clean, 0, 137 ) . '...';
            }

            $info_parts = array_filter( [ $price_str, $stock, $desc_clean ] );
            $info_text  = implode( ' | ', $info_parts );

            echo "- [" . esc_html( $title ) . "](" . esc_url( $permalink ) . "): " . esc_html( $info_text ) . "\n";
        }
    }

    exit;
} );

/* ------------------------------------------------------------------ */
/*  WOOCOMMERCE EMAIL — Ocultar suscripción a Newsletter              */
/* ------------------------------------------------------------------ */

/**
 * Filtra los campos meta de WooCommerce para evitar que la casilla o estado
 * de suscripción a la newsletter aparezca en los emails del pedido.
 */
add_filter( 'woocommerce_email_order_meta_fields', 'cozy_remove_newsletter_from_order_emails', 10, 3 );
function cozy_remove_newsletter_from_order_emails( $fields, $sent_to_admin, $order ) {
    $keys_to_remove = array(
        'newsletter',
        'subscribe_newsletter',
        'subscribe_to_newsletter',
        'marketing_consent',
        'mailchimp_woocommerce_newsletter',
        'mailpoet_checkout_subscribe',
        'suscribirse_newsletter',
        'suscripcion_newsletter',
        'suscrito_newsletter',
        'boletin',
        'Boletín',
        'Newsletter',
    );

    foreach ( $keys_to_remove as $key ) {
        if ( isset( $fields[ $key ] ) ) {
            unset( $fields[ $key ] );
        }
    }

    return $fields;
}

add_filter( 'woocommerce_email_order_meta_keys', 'cozy_remove_newsletter_meta_keys_from_emails', 10, 1 );
function cozy_remove_newsletter_meta_keys_from_emails( $keys ) {
    $keys_to_remove = array(
        'newsletter',
        'subscribe_newsletter',
        'subscribe_to_newsletter',
        'marketing_consent',
        'mailchimp_woocommerce_newsletter',
        'suscribirse_newsletter',
        'suscripcion_newsletter',
        'suscrito_newsletter',
        'boletin',
    );

    return array_diff( $keys, $keys_to_remove );
}

/**
 * Oculta cualquier metadato con relación a newsletter o boletín de la tabla
 * de metadatos formateados cuando WooCommerce genera el HTML de los emails.
 */
add_filter( 'woocommerce_order_get_formatted_meta_data', 'cozy_hide_newsletter_formatted_meta_in_emails', 10, 2 );
function cozy_hide_newsletter_formatted_meta_in_emails( $formatted_meta, $order ) {
    if ( did_action( 'woocommerce_email_header' ) ) {
        foreach ( $formatted_meta as $key => $meta ) {
            $meta_key_lower   = isset( $meta->key ) ? strtolower( (string) $meta->key ) : '';
            $meta_label_lower = isset( $meta->display_key ) ? strtolower( (string) $meta->display_key ) : '';

            if (
                strpos( $meta_key_lower, 'newsletter' ) !== false ||
                strpos( $meta_key_lower, 'marketing' ) !== false ||
                strpos( $meta_key_lower, 'boletin' ) !== false ||
                strpos( $meta_label_lower, 'newsletter' ) !== false ||
                strpos( $meta_label_lower, 'boletín' ) !== false ||
                strpos( $meta_label_lower, 'suscrito' ) !== false
            ) {
                unset( $formatted_meta[ $key ] );
            }
        }
    }
    return $formatted_meta;
}

/* ------------------------------------------------------------------ */
/*  RELATED PRODUCTS (in-stock only), SCHEMA & SPANISH TITLES         */
/* ------------------------------------------------------------------ */
// Exclude out-of-stock products from single-product "Productos relacionados"
add_filter( 'woocommerce_related_products', function ( $related_posts ) {
    if ( empty( $related_posts ) || ! is_array( $related_posts ) ) {
        return $related_posts;
    }
    return array_values( array_filter( $related_posts, function ( $pid ) {
        $p = wc_get_product( $pid );
        return $p && $p->is_in_stock() && $p->is_visible();
    } ) );
}, 20 );

// Avoid duplicate BreadcrumbList JSON-LD when Yoast SEO already outputs one
add_filter( 'woocommerce_structured_data_breadcrumblist', function ( $markup ) {
    if ( defined( 'WPSEO_VERSION' ) ) {
        return [];
    }
    return $markup;
}, 20 );

// Replace Yoast's default English "Home" breadcrumb label with "Inicio"
add_filter( 'wpseo_breadcrumb_links', function ( $links ) {
    if ( ! empty( $links[0]['text'] ) && 'home' === strtolower( trim( (string) $links[0]['text'] ) ) ) {
        $links[0]['text'] = 'Inicio';
    }
    return $links;
}, 20 );

// Translate Yoast's default English search title ("You searched for …")
add_filter( 'wpseo_title', function ( $title ) {
    if ( is_search() && is_string( $title ) && false !== stripos( $title, 'You searched for' ) ) {
        $query = trim( (string) get_search_query() );
        if ( '' !== $query ) {
            return sprintf( 'Resultados de búsqueda: %s - %s', $query, get_bloginfo( 'name' ) );
        }
    }
    return $title;
}, 20 );

// Ensure the WooCommerce Checkout Block always has a semantic H1 heading (excluding Order Received)
add_filter( 'render_block_woocommerce/checkout', function ( $content ) {
    if ( ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) || false !== stripos( $content, '<h1' ) ) {
        return $content;
    }
    $heading = '<h1 class="cozy-checkout-heading font-serif text-2xl md:text-3xl font-bold text-cozy-coffee m-0 mb-5">Finalizar compra</h1>';
    return $heading . $content;
}, 5 );

/* ------------------------------------------------------------------ */
/*  NEWSLETTER POPUP MODAL (First-time visit only)                    */
/* ------------------------------------------------------------------ */
add_action( 'wp_footer', function() {
    if ( is_admin() || get_option( 'cozy_coming_soon_mode' ) || ( function_exists( 'is_checkout' ) && is_checkout() ) || ( function_exists( 'is_cart' ) && is_cart() ) ) {
        return;
    }
    ?>
    <div id="cozy-newsletter-modal"
         class="fixed inset-0 z-[4000] hidden items-center justify-center p-4 sm:p-6 bg-cozy-coffee/60 backdrop-blur-sm transition-opacity duration-300"
         role="dialog" aria-modal="true" aria-label="Modal Newsletter">
        
        <!-- Backdrop (click to close) — wired via data-close-on-self in cozy-main.js;
             inline onclick is blocked by the site's CSP (script-src-attr 'none'). -->
        <div class="absolute inset-0" data-close-on-self="close-newsletter-modal"></div>

        <!-- Modal Card Container -->
        <div class="relative z-10 w-full max-w-lg bg-cozy-cream border border-cozy-sand rounded-[32px] sm:rounded-[40px] px-6 sm:px-10 py-8 sm:py-12 text-center shadow-2xl overflow-hidden animate-in fade-in zoom-in-95 duration-200 max-h-[90vh] overflow-y-auto">
            
            <!-- Decorative Blobs -->
            <div class="absolute -top-16 -left-16 w-64 h-64 bg-cozy-mint/10 rounded-full blur-3xl opacity-60 pointer-events-none" aria-hidden="true"></div>
            <div class="absolute -bottom-16 -right-16 w-64 h-64 bg-cozy-accent/10 rounded-full blur-3xl opacity-60 pointer-events-none" aria-hidden="true"></div>

            <!-- Close Button (X) -->
            <button type="button"
                    data-action="close-newsletter-modal"
                    class="absolute top-4 right-4 sm:top-5 sm:right-5 w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-white/80 hover:bg-white text-cozy-coffee/70 hover:text-cozy-coffee border border-cozy-sand flex items-center justify-center transition-all cursor-pointer shadow-xs focus:outline-none z-20"
                    aria-label="Cerrar modal">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
            </button>

            <div class="relative z-10 flex flex-col items-center gap-4 sm:gap-5">

                <!-- Badge -->
                <span class="inline-flex items-center gap-1.5 bg-white text-cozy-accent text-xs font-bold px-4 py-1.5 rounded-full border border-cozy-accent/20 shadow-2xs">
                    ✨ Únete al Cozy Club
                </span>

                <!-- Title -->
                <h2 class="font-serif text-2xl sm:text-3xl font-bold text-cozy-coffee leading-tight m-0">
                    Un rincón de paz en tu<br> bandeja de entrada.
                </h2>

                <!-- Body -->
                <p class="text-xs sm:text-sm text-cozy-coffee/80 max-w-md leading-relaxed m-0">
                    Apúntate a nuestra newsletter y recibe un <strong>5% de descuento</strong> en tu primer pedido. Cero spam, solo novedades bonitas, tips de decoración geek y ofertas exclusivas para la comunidad.
                </p>

                <!-- Form -->
                <div class="w-full mt-1 cozy-reach-form">
                    <?php cozy_reach_subscription_form( 'a87ce047-ee47-4dd0-865a-c37dd40e52d6' ); ?>
                </div>

                <!-- Legal Footer Micro-text -->
                <p class="text-cozy-coffee/60 m-0 text-[11px]">
                    Prometemos cuidar de tus datos tanto como cuidamos nuestros envíos.
                </p>

            </div>
        </div>
    </div>
    <?php
}, 30 );



