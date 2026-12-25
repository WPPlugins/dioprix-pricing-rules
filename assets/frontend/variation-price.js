( function ( $ ) {
	'use strict';

	$( function () {
		$( 'form.cart' ).each( function () {
			var $form = $( this );
			var $summary = $form.closest( '.summary' );
			var $mainPrice = $summary.children( 'p.price, div.price, span.price' ).first();
			if ( ! $mainPrice.length ) $mainPrice = $summary.find( '.price' ).not( '.woocommerce-variation-price .price' ).first();
			if ( ! $mainPrice.length ) $mainPrice = $form.closest( '.product' ).find( '.summary .price' ).not( '.woocommerce-variation-price .price' ).first();
			if ( ! $mainPrice.length ) return;

			var initialPrice = $mainPrice.html();
			var activeProductId = 0;
			var timer = null;
			var requestNumber = 0;
			var isVariable = $form.hasClass( 'variations_form' );

			function simpleProductId() {
				return parseInt( $form.find( '[name="add-to-cart"]' ).val() || $form.find( '.single_add_to_cart_button' ).val(), 10 ) || 0;
			}

			function quantity() {
				return Math.max( 1, parseInt( $form.find( 'input.qty' ).first().val(), 10 ) || 1 );
			}

			function requestPrice() {
				var productId = isVariable ? activeProductId : simpleProductId();
				if ( ! productId || ! window.dioprixPricePreview ) return;
				var currentRequest = ++requestNumber;
				$.post( window.dioprixPricePreview.url, {
					action: 'dioprix_price_preview',
					nonce: window.dioprixPricePreview.nonce,
					product_id: productId,
					quantity: quantity()
				} ).done( function ( response ) {
					if ( currentRequest === requestNumber && response && response.success && response.data && response.data.html ) {
						$mainPrice.html( response.data.html );
					}
				} );
			}

			function schedulePriceRequest() {
				window.clearTimeout( timer );
				timer = window.setTimeout( requestPrice, 180 );
			}

			$form.on( 'input change', 'input.qty', schedulePriceRequest );
			if ( isVariable ) {
				$form.on( 'found_variation', function ( event, variation ) {
					if ( ! variation ) return;
					activeProductId = parseInt( variation.variation_id, 10 ) || 0;
					var priceHtml = variation.dioprix_price_html || variation.price_html;
					if ( priceHtml ) $mainPrice.html( priceHtml );
					if ( quantity() > 1 ) schedulePriceRequest();
				} );
				$form.on( 'reset_data hide_variation', function () {
					activeProductId = 0;
					requestNumber++;
					$mainPrice.html( initialPrice );
				} );
			}
		} );
	} );
}( jQuery ) );
