(function () {
	'use strict';
	var fallback = '4px';
	function validRadius(value) { return /^\d+(?:\.\d+)?(?:px|rem|em|%)$/.test(String(value || '').trim()); }

	function productSummary(offers) {
		return offers.closest('.summary, .product-summary, .entry-summary, .woocommerce-product-details__summary') ||
			document.querySelector('.summary, .product-summary, .entry-summary, .woocommerce-product-details__summary') || document;
	}

	function directPrice(summary) {
		var prices = summary.querySelectorAll('.price');
		for (var i = 0; i < prices.length; i++) {
			if (!prices[i].closest('form.cart') && !prices[i].closest('.dioprix-offers')) return prices[i];
		}
		return null;
	}

	function syncOfferPosition() {
		document.querySelectorAll('.dioprix-offers').forEach(function (offers) {
			var summary = productSummary(offers);
			var cart = summary.querySelector('form.cart');
			var price = directPrice(summary);
			if (offers.classList.contains('dioprix-offers--position-before_price') && price) {
				if (price.previousElementSibling !== offers) price.insertAdjacentElement('beforebegin', offers);
			} else if (offers.classList.contains('dioprix-offers--position-after_price') && price) {
				if (price.nextElementSibling !== offers) price.insertAdjacentElement('afterend', offers);
			} else if (offers.classList.contains('dioprix-offers--position-before_cart') && cart) {
				if (cart.previousElementSibling !== offers) cart.insertAdjacentElement('beforebegin', offers);
			} else if (offers.classList.contains('dioprix-offers--position-after_cart') && cart) {
				if (cart.nextElementSibling !== offers) cart.insertAdjacentElement('afterend', offers);
			}
		});
	}

	function syncGeometry() {
		document.querySelectorAll('.dioprix-offers').forEach(function (offers) {
			var summary = productSummary(offers);
			var source = summary.querySelector('.single_add_to_cart_button, form.cart button[type="submit"], form.cart .button');
			if (!source) source = summary.querySelector('form.cart input, form.cart select, .quantity input');
			if (!source) return;
			var cs = window.getComputedStyle(source);
			[['tl','borderTopLeftRadius'],['tr','borderTopRightRadius'],['br','borderBottomRightRadius'],['bl','borderBottomLeftRadius']].forEach(function (pair) {
				var value = cs[pair[1]];
				offers.style.setProperty('--dioprix-dr-offer-radius-' + pair[0], validRadius(value) ? value : fallback);
			});
		});
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { syncOfferPosition(); syncGeometry(); }); else { syncOfferPosition(); syncGeometry(); }
	window.addEventListener('load', function () { syncOfferPosition(); syncGeometry(); });
	if (window.jQuery) window.jQuery(document.body).on('updated_wc_div updated_cart_totals updated_checkout found_variation reset_data', function () { syncOfferPosition(); syncGeometry(); });

})();
