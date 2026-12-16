<?php
//Adjust image urls in sitemap
function wpseo_cdn_filter( $uri ) {
  return str_replace( 'https://www.westwoodinstruments.com/wp-content/uploads/', 'https://www.westwoodinstruments.com/media/', $uri );
}
add_filter( 'wpseo_xml_sitemap_img_src', 'wpseo_cdn_filter' );


//Show £0 as free
add_filter( 'woocommerce_cart_item_price', 'change_cart_item_price_html', 10, 3 );
function change_cart_item_price_html( $price_html, $cart_item, $cart_item_key ) {
    if( $cart_item['data']->get_price() == 0 ) {
        return '<span class="woocommerce-Price-amount amount">'.__("FREE", "woocommerce").'</span>';
    }
    return $price_html;
}

// Cart and Checkout
add_filter( 'woocommerce_cart_item_subtotal', 'change_checkout_item_subtotal_html', 10, 3 );
function change_checkout_item_subtotal_html( $subtotal_html, $cart_item, $cart_item_key ) {
    if( $cart_item['data']->get_price() == 0 ) {
        return '<span class="woocommerce-Price-amount amount">'.__("FREE", "woocommerce").'</span>';
    }
    return $subtotal_html;
}


//Delivery details on checkout page
add_filter( 'gettext', 'bbloomer_translate_shippingtodiffaddr', 9999, 3 );  
function bbloomer_translate_shippingtodiffaddr( $translated, $untranslated, $domain ) {
   if ( ! is_admin() && 'woocommerce' === $domain ) {
      switch ( $untranslated ) {
         case 'Ship to a different address?':
            $translated = 'Enter your delivery address below for Merch orders (T-shirts, prints etc).';
            break;
      }
   }   
   return $translated;
}

//Hide screen options
function wpb_remove_screen_options() { 
if(!current_user_can('manage_options')) {
return false;
}
return true; 
}
add_filter('screen_options_show_screen', 'wpb_remove_screen_options');

//Show product images at checkout
add_filter( 'woocommerce_cart_item_name', 'bbloomer_product_image_review_order_checkout', 9999, 3 );
  
function bbloomer_product_image_review_order_checkout( $name, $cart_item, $cart_item_key ) {
    if ( ! is_checkout() ) return $name;
    $product = $cart_item['data'];
    $thumbnail = $product->get_image( array( '125' ), array( 'class' => 'alignleft' ) );
    return $thumbnail . $name;
}


//Hide product removed from cart undo message
add_filter('woocommerce_cart_item_removed_notice_type', '__return_null');

//Hide product added to cart message
add_filter( 'wc_add_to_cart_message_html', '__return_false' );

//No decimals on product prices
add_filter( 'formatted_woocommerce_price', 'dcwd_remove_zero_decimals', 10, 5 );
function dcwd_remove_zero_decimals( $formatted_price, $price, $decimal_places, $decimal_separator, $thousand_separator ) {
/*
	// Leave decimals in on single product page.
	if ( is_product() ) {
		return $formatted_price;
	}
*/
if ( $price - intval( $price ) == 0 ) {
// Format units, including thousands separator if necessary.
return $unit = number_format( intval( $price ), 0, $decimal_separator, $thousand_separator );
	}
else {
return $formatted_price;
	}
}

// Change add to cart text on single product page
add_filter( 'woocommerce_product_single_add_to_cart_text', 'woocommerce_add_to_cart_button_text_single' ); 
function woocommerce_add_to_cart_button_text_single() {
return __( 'Add to Cart', 'woocommerce' ); 
}

//Move email field to top of checkout
add_filter( 'woocommerce_billing_fields', 'move_checkout_email_field' );
function move_checkout_email_field( $address_fields ) {
    $address_fields['billing_email']['priority'] = 1;
    return $address_fields;
}

//Remove phone number field from checkout
function devpress_remove_checkout_phone_field( $fields ) {
	unset( $fields['billing']['billing_phone'] );
	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'devpress_remove_checkout_phone_field' );

// Westwood: keep the redirected /shop archive out of product-sitemap.xml (audit: Technical SEO r118)
add_filter( 'wpseo_sitemap_post_type_archive_link', fn( $link, $type ) => $type === 'product' ? false : $link, 10, 2 );
/**
 * Category-based product URLs
 * Products in Merch or Effects get their own URL base instead of /instruments/:
 *   /merch/tree-rings-t-shirt-black
 *   /effects/foundry
 * All other products stay on /instruments/<slug>.
 * After deploying, go to Settings → Permalinks and click Save so the new URLs work.
 */

// Returns 'merch' or 'effects' if the product is in that category, otherwise ''.
// To give another category its own base, add its slug here and to the rewrite rule below.
function ww_product_base( $post ) {
	foreach ( array( 'merch', 'effects' ) as $base ) {
		if ( has_term( $base, 'product_cat', $post ) ) return $base;
	}
	return '';
}

// Change the product's URL everywhere WordPress outputs it (links, canonical, sitemap, feeds).
// Drafts are skipped so their preview links keep working.
add_filter( 'post_type_link', function ( $link, $post ) {
	if ( 'product' !== $post->post_type || 'publish' !== $post->post_status ) return $link;
	$base = ww_product_base( $post );
	return $base ? home_url( user_trailingslashit( $base . '/' . $post->post_name ) ) : $link;
}, 10, 2 );

// Tell WordPress that /merch/<slug> and /effects/<slug> are product pages.
add_action( 'init', function () {
	add_rewrite_rule( '^(merch|effects)/([^/]+)/?$', 'index.php?product=$matches[2]', 'top' );
} );

// 301 any product visited on the wrong URL to its correct one,
// e.g. the old /instruments/<merch-slug> → /merch/<merch-slug>. Keeps any query string.
add_action( 'template_redirect', function () {
	if ( ! is_singular( 'product' ) || is_preview() ) return;
	$want = get_permalink();
	$path = strtok( $_SERVER['REQUEST_URI'], '?' );
	if ( untrailingslashit( $path ) === untrailingslashit( wp_parse_url( $want, PHP_URL_PATH ) ) ) return;
	if ( ! empty( $_SERVER['QUERY_STRING'] ) ) $want .= '?' . $_SERVER['QUERY_STRING'];
	wp_safe_redirect( $want, 301 );
	exit;
} );

//Show £0 as free (bundled items say "Included" instead)
function westwood_zero_price_label( $html, $cart_item ) {
    if ( $cart_item['data']->get_price() != 0 ) {
        return $html;
    }
    $label = function_exists( 'wc_pb_is_bundled_cart_item' ) && wc_pb_is_bundled_cart_item( $cart_item )
        ? __( 'Included', 'woocommerce' )
        : __( 'FREE', 'woocommerce' );
    return '<span class="woocommerce-Price-amount amount">' . $label . '</span>';
}
add_filter( 'woocommerce_cart_item_price', fn( $h, $ci ) => westwood_zero_price_label( $h, $ci ), 10, 2 );
add_filter( 'woocommerce_cart_item_subtotal', fn( $h, $ci ) => westwood_zero_price_label( $h, $ci ), 10, 2 );
