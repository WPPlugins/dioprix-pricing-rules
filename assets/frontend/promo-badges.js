( function () {
	'use strict';
	var cfg = window.dioprixPromoBadges || {};
	var CARD = 'li.product,.product.type-product,.wc-block-grid__product';
	var IMAGE = '.product-image,.product-image-wrapper,.woocommerce-loop-product__link img,.wc-block-grid__product-image,img.wp-post-image';
	var HOST = '.product-image,.product-image-wrapper,.woocommerce-loop-product__link,.wc-block-grid__product-image';

	function radii( el, badge ) {
		if ( ! el ) return;
		var s = getComputedStyle( el );
		badge.style.setProperty( '--dioprix-theme-radius-tl', s.borderTopLeftRadius || '4px' );
		badge.style.setProperty( '--dioprix-theme-radius-tr', s.borderTopRightRadius || '4px' );
		badge.style.setProperty( '--dioprix-theme-radius-br', s.borderBottomRightRadius || '4px' );
		badge.style.setProperty( '--dioprix-theme-radius-bl', s.borderBottomLeftRadius || '4px' );
	}

	// "At the image edge": the badge sticks out past the left edge of the photo. Image wrappers
	// usually clip their content, so the badge is attached to the product card and aligned to the photo.
	function alignToImage( badge ) {
		var card = badge.parentNode;
		var image = badge._dioprixImage;
		if ( ! card || ! image ) return;
		var c = card.getBoundingClientRect();
		var i = image.getBoundingClientRect();
		badge.style.setProperty( '--dioprix-edge-left', ( i.left - c.left ) + 'px' );
		badge.style.setProperty( '--dioprix-edge-top', ( i.top - c.top ) + 'px' );
	}

	function place( badge ) {
		if ( badge.dataset.dioprixReady ) return;
		badge.dataset.dioprixReady = '1';
		badge.dataset.style = cfg.style || 'inside-left';
		badge.dataset.shape = cfg.shape || 'standard';
		if ( 'single' === badge.dataset.context ) {
			placeOnGallery( badge );
			return;
		}
		var card = badge.closest( CARD );
		if ( ! card ) return;
		var img = card.querySelector( IMAGE );
		var host = img && ( img.closest( HOST ) || img.parentElement );
		if ( ! host ) return;
		if ( 'edge-left' === badge.dataset.style ) {
			card.classList.add( 'dioprix-promo-badge-host' );
			card.appendChild( badge );
			badge._dioprixImage = host;
			radii( host, badge );
			alignToImage( badge );
			return;
		}
		host.classList.add( 'dioprix-promo-badge-host' );
		host.appendChild( badge );
		radii( host, badge );
	}

	// Product page: the badge sits on the main product photo (gallery), above its slides.
	var GALLERY = [ '.woocommerce-product-gallery', '.product-gallery .product-images', '.product-images', '.wc-block-product-gallery-large-image', '.wp-block-woocommerce-product-image-gallery', '.product-gallery', '.images' ];
	function mainGallery() {
		for ( var i = 0; i < GALLERY.length; i++ ) {
			var nodes = document.querySelectorAll( GALLERY[ i ] );
			for ( var j = 0; j < nodes.length; j++ ) {
				// Skip galleries of related, upsell or quick-view products.
				if ( nodes[ j ].closest( '.related,.upsells,.cross-sells,.products,.quick-view,.mfp-content' ) ) continue;
				if ( nodes[ j ].getBoundingClientRect().width > 80 ) return nodes[ j ];
			}
		}
		return null;
	}
	function placeOnGallery( badge ) {
		var gallery = mainGallery();
		if ( ! gallery ) {
			badge.parentNode.removeChild( badge );
			return;
		}
		gallery.classList.add( 'dioprix-promo-badge-host' );
		gallery.appendChild( badge );
		var img = gallery.querySelector( 'img' );
		radii( img || gallery, badge );
		if ( 'edge-left' === badge.dataset.style ) {
			badge._dioprixImage = gallery;
			alignToImage( badge );
		}
	}

	function run() {
		document.querySelectorAll( '[data-dioprix-promo-badge="1"]' ).forEach( place );
	}

	function realign() {
		document.querySelectorAll( '.dioprix-promo-badge[data-style="edge-left"]' ).forEach( alignToImage );
	}

	document.addEventListener( 'DOMContentLoaded', run );
	window.addEventListener( 'load', function () {
		run();
		realign();
	} );
	window.addEventListener( 'resize', realign );
	new MutationObserver( run ).observe( document.documentElement, { childList: true, subtree: true } );
}() );
