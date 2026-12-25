( function () {
	'use strict';

	function showToast( message, isError ) {
		if ( ! message ) return;
		document.querySelectorAll( '.dioprix-admin-toast' ).forEach( function ( existingToast ) {
			existingToast.remove();
		} );
		var toast = document.createElement( 'div' );
		toast.className = 'dioprix-admin-toast' + ( isError ? ' is-error' : '' );
		toast.setAttribute( 'role', isError ? 'alert' : 'status' );
		toast.textContent = message;
		document.body.appendChild( toast );
		window.setTimeout( function () {
			toast.classList.add( 'is-hiding' );
			window.setTimeout( function () { toast.remove(); }, 260 );
		}, 3500 );
	}
	window.dioprixToast = showToast;


	// Editor-only presentation: keep translated help text in accessible popovers.
	function enhanceRuleEditor() {
		var form = document.querySelector( '.dioprix-rule-form' );
		if ( ! form ) return;
		form.querySelectorAll( 'p.description' ).forEach( function ( note, index ) {
			if ( note.dataset.helpConverted ) return;
			note.dataset.helpConverted = '1';
			var holder = document.createElement( 'span' );
			holder.className = 'dioprix-help-holder';
			var button = document.createElement( 'button' );
			button.type = 'button';
			button.className = 'dioprix-help-button';
			button.textContent = '?';
			button.setAttribute( 'aria-label', note.textContent.trim() );
			button.setAttribute( 'aria-expanded', 'false' );
			note.id = 'dioprix-help-' + index;
			button.setAttribute( 'aria-controls', note.id );
			note.classList.add( 'dioprix-help-popover' );
			holder.appendChild( button );
			note.parentNode.insertBefore( holder, note );
			holder.appendChild( note );
			// Keep tier help directly to the right of the Add tier button.
			var tierEditor = holder.closest( 'td' ) && holder.closest( 'td' ).querySelector( '.dioprix-tier-editor' );
			if ( tierEditor && holder.closest( 'tr' ).classList.contains( 'dioprix-row-quantity-tiers' ) || tierEditor && holder.closest( 'tr' ).classList.contains( 'dioprix-row-cart-tiers' ) ) {
				var tierButton = tierEditor.querySelector( '.dioprix-tier-add' );
				if ( tierButton ) tierButton.insertAdjacentElement( 'afterend', holder );
			}
			function closeHelp() {
				holder.classList.remove( 'is-open' );
				button.setAttribute( 'aria-expanded', 'false' );
			}
			function openHelp() {
				form.querySelectorAll( '.dioprix-help-holder.is-open' ).forEach( function ( other ) {
					if ( other !== holder ) {
						other.classList.remove( 'is-open' );
						var trigger = other.querySelector( '.dioprix-help-button' );
						if ( trigger ) trigger.setAttribute( 'aria-expanded', 'false' );
					}
				} );
				holder.classList.add( 'is-open' );
				button.setAttribute( 'aria-expanded', 'true' );
				var anchor = button.getBoundingClientRect();
				var popupWidth = Math.min( 340, window.innerWidth - 24 );
				var left = Math.max( 12, Math.min( anchor.left + anchor.width / 2 - 22, window.innerWidth - popupWidth - 12 ) );
				note.style.width = popupWidth + 'px';
				note.style.left = left + 'px';
				var below = anchor.bottom + 12;
				var above = anchor.top - note.offsetHeight - 12;
				var flip = below + note.offsetHeight > window.innerHeight - 12 && above >= 12;
				note.style.top = ( flip ? above : Math.min( below, window.innerHeight - note.offsetHeight - 12 ) ) + 'px';
				note.classList.toggle( 'is-above', flip );
				var arrowX = Math.max( 12, Math.min( popupWidth - 12, anchor.left + anchor.width / 2 - left ) );
				note.style.setProperty( '--dioprix-arrow-x', arrowX + 'px' );
			}
			button.addEventListener( 'mouseenter', openHelp );
			button.addEventListener( 'mouseleave', closeHelp );
			button.addEventListener( 'focus', openHelp );
			button.addEventListener( 'blur', closeHelp );
			button.addEventListener( 'keydown', function ( event ) {
				if ( event.key === 'Escape' ) { closeHelp(); button.blur(); }
			} );
		} );
		var labels = [
			{ field: document.getElementById( 'dlv_sdr_name' ), text: form.dataset.requiredName || 'Укажите название правила.' },
			{ field: document.getElementById( 'dlv_sdr_amount' ), text: form.dataset.requiredDiscount || 'Укажите размер скидки.' }
		];
		function check( item ) {
			if ( ! item.field ) return true;
			var row = item.field.closest( 'tr' );
			var relevant = row && ! row.hidden && ! row.closest( '[hidden]' );
			var empty = relevant && ! String( item.field.value ).trim();
			item.field.classList.toggle( 'dioprix-field-invalid', !! empty );
			item.field.setAttribute( 'aria-invalid', String( !! empty ) );
			var error = row.querySelector( '.dioprix-field-error' );
			if ( empty && ! error ) {
				error = document.createElement( 'span' );
				error.className = 'dioprix-field-error';
				error.setAttribute( 'role', 'alert' );
				error.textContent = item.text;
				item.field.insertAdjacentElement( 'afterend', error );
			} else if ( ! empty && error ) error.remove();
			return ! empty;
		}
		labels.forEach( function ( item ) {
			if ( item.field ) item.field.addEventListener( 'input', function () {
				if ( item.field.classList.contains( 'dioprix-field-invalid' ) ) check( item );
			} );
		} );
		form.addEventListener( 'submit', function ( event ) {
			var first = null;
			labels.forEach( function ( item ) { if ( ! check( item ) && ! first ) first = item.field; } );
			if ( first ) { event.preventDefault(); event.stopImmediatePropagation(); first.focus(); }
		}, true );
	}
	document.addEventListener( 'DOMContentLoaded', enhanceRuleEditor );

	function toggleRows() {
		var type = document.getElementById( 'dlv_sdr_type' );
		if ( ! type ) return;
		var isQuantityTier = type.value === 'quantity_tier';
		document.querySelectorAll( '.dioprix-row-amount' ).forEach( function ( row ) {
			row.hidden = isQuantityTier;
			row.querySelectorAll( 'input' ).forEach( function ( field ) { field.required = ! isQuantityTier; } );
		} );
		document.querySelectorAll( '.dioprix-row-quantity-tiers' ).forEach( function ( row ) {
			row.hidden = ! isQuantityTier;
			row.querySelectorAll( 'input' ).forEach( function ( field ) { field.required = isQuantityTier && field.type === 'number'; } );
		} );
		document.querySelectorAll( '.dioprix-row-max-discount' ).forEach( function ( row ) {
			row.hidden = type.value !== 'percentage';
		} );
		document.querySelectorAll( '.dioprix-row-standard-condition' ).forEach( function ( row ) {
			row.hidden = isQuantityTier;
		} );
	}

	// Rule type as tiles with icons; the original select stays in the form and keeps the value.
	var TYPE_ICONS = {
		percentage: '<circle cx="12" cy="12" r="9"/><path d="M15.2 8.8l-6.4 6.4"/><circle cx="9.2" cy="9.2" r="1.2"/><circle cx="14.8" cy="14.8" r="1.2"/>',
		fixed: '<rect x="3" y="6" width="18" height="12" rx="1.12"/><path d="M14.6 9.4a3.2 3.2 0 1 0 0 5.2M9 11.2h4M9 12.8h4"/>',
		fixed_price: '<path transform="matrix(-1 0 0 1 24 0)" d="M3.7 3H11.6Q12 3 12.3 3.3L20.7 11.7Q21 12 20.7 12.3L12.3 20.7Q12 21 11.7 20.7L3.3 12.3Q3 12 3 11.6V3.7Q3 3 3.7 3Z"/><circle cx="16.4" cy="7.6" r="1.3"/><path d="M13.4 13.6l-3.3-3.3M11.4 15.6l-3.3-3.3"/>',
		quantity_tier: '<rect x="3" y="13" width="8.5" height="8" rx="0.6"/><rect x="3" y="3.5" width="8.5" height="8" rx="0.6"/><path d="M7.25 13v3M7.25 3.5v3"/><path d="M20.50 9.05l-6.40 6.40"/><circle cx="14.50" cy="9.45" r="1.2"/><circle cx="20.10" cy="15.05" r="1.2"/>',
		cart_amount_tier: '<path d="M3 4h2.2l2.2 10.6a.8.8 0 0 0 .8.7h9a.8.8 0 0 0 .8-.6L20.6 8H5.9"/><circle cx="9.5" cy="19.6" r="1.4"/><circle cx="16.8" cy="19.6" r="1.4"/><path d="M15.1 9.6l-3.6 3.4"/><circle cx="11.7" cy="9.9" r=".8"/><circle cx="14.9" cy="12.7" r=".8"/>',
		bogo: '<rect x="1.5" y="7.5" width="10" height="10.5" rx="0.9"/><path d="M6.5 7.5v3.4"/><rect x="12.5" y="9" width="10" height="3.2" rx="0.5"/><rect x="13.4" y="12.2" width="8.2" height="7.3" rx="0.5"/><path d="M17.5 9v10.5"/><path d="M17.5 9s-0.77-2.86-2.42-2.37c-1.21 .32-.75 2.37 2.42 2.37Zm0 0s0.77-2.86 2.42-2.37c1.21 .32.75 2.37-2.42 2.37Z"/>',
		second_item_discount: '<rect x="1.5" y="7" width="9.5" height="11" rx="0.9"/><path d="M6.25 7v3.2"/><rect x="13" y="7" width="9.5" height="11" rx="0.9"/><path d="M20.05 10.20l-4.60 4.60"/><circle cx="15.80" cy="10.55" r="0.95"/><circle cx="19.70" cy="14.45" r="0.95"/>',
		minimum_order: '<path d="M5 3h14v18l-2.3-1.5-2.4 1.5-2.3-1.5-2.3 1.5-2.4-1.5L5 21Z"/><path d="M8.5 7h7M8.5 10.3h7"/><path d="M9.4 14.6l1.8 1.8 3.4-3.6"/>',
		free_gift: '<rect x="3.5" y="8.5" width="17" height="4" rx="0.5"/><rect x="5" y="12.5" width="14" height="8" rx="0.5"/><path d="M12 8.5C11 6 9.3 4.8 7.8 5.4c-1.2.5-1.1 2.4.4 2.8.8.3 2.3.3 3.8.3Zm0 0c1-2.5 2.7-3.7 4.2-3.1 1.2.5 1.1 2.4-.4 2.8-.8.3-2.3.3-3.8.3Z"/><path d="M12 8.5v12M5 12.5h14"/><path d="M19.60 2.00 L20.25 3.51 L21.88 3.66 L20.65 4.74 L21.01 6.34 L19.60 5.50 L18.19 6.34 L18.55 4.74 L17.32 3.66 L18.95 3.51Z"/>'
	};
	function initTypeTiles( select ) {
		if ( ! select || select.dataset.tiles ) return;
		select.dataset.tiles = '1';
		var wrap = document.createElement( 'div' );
		wrap.className = 'dioprix-type-tiles';
		wrap.setAttribute( 'role', 'radiogroup' );
		Array.from( select.options ).forEach( function ( option ) {
			var tile = document.createElement( 'button' );
			tile.type = 'button';
			tile.className = 'dioprix-type-tile';
			tile.dataset.value = option.value;
			tile.setAttribute( 'role', 'radio' );
			tile.innerHTML = '<i class="dioprix-type-tile__ico"><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">' + ( TYPE_ICONS[ option.value ] || TYPE_ICONS.percentage ) + '</svg></i><span></span>';
			tile.querySelector( 'span' ).textContent = option.textContent;
			if ( option.disabled ) {
				// A rule type of the Pro edition: shown with a "Pro" label, opens the Pro page instead of being selected.
				var L = window.dioprixRules || {};
				tile.classList.add( 'is-pro' );
				tile.setAttribute( 'aria-disabled', 'true' );
				tile.title = L.proTitle || '';
				var badge = document.createElement( 'span' );
				badge.className = 'dioprix-pro-badge';
				badge.innerHTML = '<svg class="dioprix-lock" viewBox="0 0 16 16" width="10" height="10" aria-hidden="true" focusable="false"><path d="M4.5 7V5a3.5 3.5 0 0 1 7 0v2" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><rect x="2.5" y="7" width="11" height="8" rx="1.6" fill="currentColor"/></svg>';
				badge.appendChild( document.createTextNode( L.proLabel || 'Pro' ) );
				tile.appendChild( badge );
				tile.addEventListener( 'click', function () { if ( L.proUrl ) window.open( L.proUrl, '_blank', 'noopener' ); } );
				wrap.appendChild( tile );
				return;
			}
			tile.addEventListener( 'click', function () {
				if ( select.value === option.value ) return;
				select.value = option.value;
				select.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			} );
			wrap.appendChild( tile );
		} );
		var sync = function () {
			wrap.querySelectorAll( '.dioprix-type-tile' ).forEach( function ( tile ) {
				var on = tile.dataset.value === select.value;
				tile.classList.toggle( 'is-selected', on );
				tile.setAttribute( 'aria-checked', on ? 'true' : 'false' );
			} );
		};
		select.addEventListener( 'change', sync );
		select.classList.add( 'dioprix-type-select' );
		select.insertAdjacentElement( 'afterend', wrap );
		sync();
	}

	function initQuantityTiers() {
		if ( ! document.getElementById( 'dlv_sdr_tier_editor' ) ) return;
		document.querySelectorAll( '.dioprix-tier-editor' ).forEach( function ( tierEditor ) { tierEditor.addEventListener( 'click', function ( event ) {
			var remove = event.target.closest( '.dioprix-tier-remove' );
			if ( remove ) {
				event.preventDefault();
				if ( tierEditor.querySelectorAll( '.dioprix-tier-row' ).length > 1 ) remove.closest( '.dioprix-tier-row' ).remove();
				return;
			}
			var add = event.target.closest( '.dioprix-tier-add' );
			if ( ! add ) return;
			event.preventDefault();
			var row = tierEditor.querySelector( '.dioprix-tier-row' ).cloneNode( true );
			row.querySelectorAll( 'input' ).forEach( function ( input ) { input.value = ''; } );
			tierEditor.querySelector( '.dioprix-tier-editor__rows' ).appendChild( row );
			row.querySelector( 'input' ).focus();
		} ); } );
	}


	function initRuleSorting() {
		var tableBody = document.querySelector( '.dioprix-sortable-rules' );
		if ( ! tableBody || typeof dioprixRules === 'undefined' ) return;

		var draggedRow = null;
		var orderBeforeDrag = [];

		function currentOrder() {
			return Array.prototype.map.call( tableBody.querySelectorAll( 'tr[data-rule-id]' ), function ( row ) {
				return row.dataset.ruleId;
			} );
		}

		function restoreOrder( order ) {
			order.forEach( function ( ruleId ) {
				var row = tableBody.querySelector( 'tr[data-rule-id="' + ruleId + '"]' );
				if ( row ) tableBody.appendChild( row );
			} );
		}

		function saveOrder( previousOrder ) {
			var params = new URLSearchParams();
			params.append( 'action', 'dioprix_reorder_rules' );
			params.append( 'nonce', dioprixRules.nonce );
			params.append( 'tab', tableBody.dataset.tab || '' );
			currentOrder().forEach( function ( ruleId ) {
				params.append( 'rule_ids[]', ruleId );
			} );
			tableBody.classList.add( 'is-saving' );

			fetch( dioprixRules.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
				body: params.toString()
			} ).then( function ( response ) {
				return response.json();
			} ).then( function ( result ) {
				if ( ! result.success ) throw new Error( result.data && result.data.message ? result.data.message : dioprixRules.errorMessage );
				showToast( result.data && result.data.message ? result.data.message : dioprixRules.savedMessage, false );
			} ).catch( function ( error ) {
				restoreOrder( previousOrder );
				showToast( error.message || dioprixRules.errorMessage, true );
			} ).finally( function () {
				tableBody.classList.remove( 'is-saving' );
			} );
		}

		tableBody.querySelectorAll( '.dioprix-rule-grip' ).forEach( function ( grip ) {
			grip.addEventListener( 'dragstart', function ( event ) {
				draggedRow = grip.closest( 'tr[data-rule-id]' );
				orderBeforeDrag = currentOrder();
				draggedRow.classList.add( 'is-dragging' );
				event.dataTransfer.effectAllowed = 'move';
				event.dataTransfer.setData( 'text/plain', draggedRow.dataset.ruleId );
			} );

			grip.addEventListener( 'dragend', function () {
				if ( ! draggedRow ) return;
				draggedRow.classList.remove( 'is-dragging' );
				var orderAfterDrag = currentOrder();
				if ( orderBeforeDrag.join( ',' ) !== orderAfterDrag.join( ',' ) ) saveOrder( orderBeforeDrag );
				draggedRow = null;
			} );

			grip.addEventListener( 'keydown', function ( event ) {
				if ( event.key !== 'ArrowUp' && event.key !== 'ArrowDown' ) return;
				var row = grip.closest( 'tr[data-rule-id]' );
				var previousOrder = currentOrder();
				var sibling = event.key === 'ArrowUp' ? row.previousElementSibling : row.nextElementSibling;
				if ( ! sibling || ! sibling.dataset.ruleId ) return;
				event.preventDefault();
				if ( event.key === 'ArrowUp' ) tableBody.insertBefore( row, sibling );
				else tableBody.insertBefore( sibling, row );
				grip.focus();
				saveOrder( previousOrder );
			} );
		} );

		tableBody.addEventListener( 'dragover', function ( event ) {
			if ( ! draggedRow ) return;
			event.preventDefault();
			event.dataTransfer.dropEffect = 'move';
			var targetRow = event.target.closest( 'tr[data-rule-id]' );
			if ( ! targetRow || targetRow === draggedRow ) return;
			var targetBox = targetRow.getBoundingClientRect();
			var insertAfter = event.clientY > targetBox.top + targetBox.height / 2;
			tableBody.insertBefore( draggedRow, insertAfter ? targetRow.nextSibling : targetRow );
		} );

		tableBody.addEventListener( 'drop', function ( event ) {
			if ( draggedRow ) event.preventDefault();
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var type = document.getElementById( 'dlv_sdr_type' );
		initQuantityTiers();
		initTypeTiles( type );
		document.querySelectorAll( '.dioprix-type-ico[data-type]' ).forEach( function ( icon ) {
			icon.innerHTML = '<svg viewBox="0 0 24 24" focusable="false">' + ( TYPE_ICONS[ icon.dataset.type ] || TYPE_ICONS.percentage ) + '</svg>';
		} );
		if ( type ) type.addEventListener( 'change', toggleRows );
		toggleRows();

		var signal = document.querySelector( '.dioprix-toast-signal' );
		if ( signal && signal.dataset.message ) {
			showToast( signal.dataset.message, false );
		}

		initRuleSorting();
	} );
}() );

/* "Display on the site" panel: switches mirror the fields of the sections below; "Set up" opens that section. */
( function () {
	'use strict';
	var L = window.dioprixRules || {};
	function realFor( proxy ) {
		var names = ( proxy.getAttribute( 'data-proxy' ) || '' ).split( ',' ).filter( Boolean );
		for ( var i = 0; i < names.length; i++ ) {
			var field = document.querySelector( '.dioprix-rule-form input[type="checkbox"][name="' + names[ i ] + '"]' );
			if ( field && ! field.closest( '[hidden]' ) ) return field;
		}
		return null;
	}
	function refresh() {
		// Only the cards that belong to the chosen rule type are shown; the whole section hides when none is left.
		var typeField = document.querySelector( '.dioprix-rule-form [name="discount_type"]' ), type = typeField ? typeField.value : '';
		document.querySelectorAll( '.dioprix-display-panel' ).forEach( function ( panel ) {
			var visible = 0;
			panel.querySelectorAll( '.dioprix-display-card' ).forEach( function ( card ) {
				var types = ( card.getAttribute( 'data-types' ) || '' ).split( ',' ).filter( Boolean );
				card.hidden = types.length > 0 && types.indexOf( type ) === -1;
				if ( ! card.hidden ) visible++;
			} );
			panel.hidden = visible === 0;
		} );
		document.querySelectorAll( '.dioprix-display-card' ).forEach( function ( card ) {
			var proxy = card.querySelector( 'input[data-proxy]' ), note = card.querySelector( '.dioprix-display-card__note' ), message = '';
			if ( proxy ) {
				var real = realFor( proxy );
				proxy.disabled = ! real;
				proxy.checked = !! ( real && real.checked );
				card.querySelector( '.dioprix-display-card__edit' ).disabled = ! real;
				if ( ! real && card.dataset.card === 'block' ) message = L.displayNoBlock || '';
			}
			var on = card.querySelector( '.dioprix-switch input' );
			card.classList.toggle( 'is-on', !! ( on && on.checked && ! on.disabled ) );
			card.classList.toggle( 'is-unavailable', !! ( proxy && proxy.disabled ) );
			note.hidden = ! message;
			note.textContent = message;
		} );
	}
	document.addEventListener( 'change', function ( event ) {
		var proxy = event.target.closest && event.target.closest( '.dioprix-display-card input[data-proxy]' );
		if ( proxy ) {
			var real = realFor( proxy );
			if ( real ) { real.checked = proxy.checked; real.dispatchEvent( new Event( 'change', { bubbles: true } ) ); }
		}
		window.setTimeout( refresh, 0 );
	} );
	document.addEventListener( 'click', function ( event ) {
		var edit = event.target.closest && event.target.closest( 'button.dioprix-display-card__edit' );
		if ( ! edit ) { if ( event.target.closest && event.target.closest( '.dioprix-type-tile' ) ) window.setTimeout( refresh, 0 ); return; }
		event.preventDefault();
		var target = edit.getAttribute( 'data-target' ) ? document.querySelector( edit.getAttribute( 'data-target' ) ) : null;
		if ( ! target ) { var real = realFor( edit.closest( '.dioprix-display-card' ).querySelector( 'input[data-proxy]' ) ); target = real ? real.closest( 'tr' ) : null; }
		if ( ! target ) return;
		var details = target.matches( 'details' ) ? target : target.closest( 'details' );
		if ( details ) details.open = true;
		target.scrollIntoView( { behavior: 'smooth', block: 'start' } );
		target.classList.add( 'dioprix-flash' );
		window.setTimeout( function () { target.classList.remove( 'dioprix-flash' ); }, 1600 );
	} );
	document.addEventListener( 'DOMContentLoaded', function () { window.setTimeout( refresh, 0 ); } );
}() );


/* Rules list: enable / disable a rule without reloading the page. */
( function () {
	'use strict';
	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest && event.target.closest( 'a.dioprix-toggle-action' );
		if ( ! link || ! window.fetch ) return;
		event.preventDefault();
		if ( link.classList.contains( 'is-busy' ) ) return;
		link.classList.add( 'is-busy' );
		window.fetch( link.href + '&ajax=1', { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } } )
			// Tolerates PHP notices printed before the JSON by other plugins (WP_DEBUG on staging sites).
			.then( function ( r ) { return r.text(); } )
			.then( function ( text ) { var i = text.indexOf( '{"success"' ); return JSON.parse( i > 0 ? text.slice( i ) : text ); } )
			.then( function ( res ) {
				if ( ! res || ! res.success ) throw new Error( 'toggle' );
				var row = link.closest( 'tr' ), pill = row ? row.querySelector( '.dioprix-status' ) : null, icon = link.querySelector( '.dashicons' );
				if ( pill ) { pill.classList.toggle( 'is-active', res.data.enabled ); pill.classList.toggle( 'is-disabled', ! res.data.enabled ); pill.textContent = res.data.label; }
				if ( icon ) { icon.classList.toggle( 'dashicons-controls-pause', res.data.enabled ); icon.classList.toggle( 'dashicons-controls-play', ! res.data.enabled ); var svg = icon.querySelector( 'svg' ); if ( svg ) svg.innerHTML = res.data.enabled ? '<path d="M9 6v12M15 6v12"/>' : '<path d="M8 5.5v13l10.5-6.5Z"/>'; }
				link.title = res.data.action; link.setAttribute( 'aria-label', res.data.action );
				var sr = link.querySelector( '.screen-reader-text' ); if ( sr ) sr.textContent = res.data.action;
				if ( window.dioprixToast ) window.dioprixToast( res.data.message, false );
			} )
			.catch( function () { window.location.href = link.href; } )
			.then( function () { link.classList.remove( 'is-busy' ); } );
	} );
}() );

/* Show the rule form only after every editor script has finished arranging it. */
( function () {
	function ready() {
		window.setTimeout( function () {
			window.requestAnimationFrame( function () {
				document.querySelectorAll( '.dioprix-rule-form' ).forEach( function ( form ) { form.classList.add( 'is-ready' ); } );
			} );
		}, 30 );
	}
	if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', ready ); else ready();
} )();
