( function () {
	'use strict';

	document.addEventListener( 'DOMContentLoaded', function () {
		var tabs = document.querySelectorAll( '[data-settings-tab]' );
		var panels = document.querySelectorAll( '[data-settings-panel]' );
		var activateTab = function ( name ) {
			tabs.forEach( function ( tab ) {
				var active = tab.getAttribute( 'data-settings-tab' ) === name;
				tab.classList.toggle( 'is-active', active );
				tab.setAttribute( 'aria-selected', active ? 'true' : 'false' );
				tab.setAttribute( 'tabindex', active ? '0' : '-1' );
			} );
			panels.forEach( function ( panel ) {
				var active = panel.getAttribute( 'data-settings-panel' ) === name;
				panel.classList.toggle( 'is-active', active );
				panel.hidden = ! active;
			} );
			var field = document.querySelector( '[data-settings-active-tab]' );
			if ( field ) field.value = name;
			try {
				var url = new URL( window.location.href );
				url.searchParams.set( 'tab', name );
				url.searchParams.delete( 'updated' );
				window.history.replaceState( null, '', url.toString() );
			} catch ( error ) {}
		};

		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function () {
				activateTab( tab.getAttribute( 'data-settings-tab' ) );
			} );
		} );

		// A field with a wrong value on a hidden tab would block "Save" without any message:
		// open that tab and show the browser's message next to the field.
		var settingsForm = document.querySelector( 'form.dioprix-settings-form' );
		if ( settingsForm ) {
			settingsForm.addEventListener( 'invalid', function ( event ) {
				var panel = event.target.closest( '[data-settings-panel]' );
				if ( ! panel || ! panel.hidden ) return;
				event.preventDefault();
				activateTab( panel.getAttribute( 'data-settings-panel' ) );
				window.setTimeout( function () {
					event.target.focus();
					event.target.reportValidity();
				}, 0 );
			}, true );
		}

		document.querySelectorAll( '.dioprix-badge-style-option input[type="radio"]' ).forEach( function ( radio ) {
			radio.addEventListener( 'change', function () {
				document.querySelectorAll( '.dioprix-badge-style-option' ).forEach( function ( option ) { option.classList.toggle( 'is-selected', option.querySelector('input').checked ); } );
			} );
		} );

		var signal = document.querySelector( '.dioprix-toast-signal' );
		if ( signal && signal.dataset.message ) {
			var toast = document.createElement( 'div' );
			toast.className = 'dioprix-admin-toast';
			toast.setAttribute( 'role', 'status' );
			toast.textContent = signal.dataset.message;
			document.body.appendChild( toast );
			window.setTimeout( function () {
				toast.classList.add( 'is-hiding' );
				window.setTimeout( function () { toast.remove(); }, 260 );
			}, 3500 );
		}

		var list = document.querySelector( '.dioprix-execution-list' );
		var draggedRow = null;
		if ( ! list ) return;
		list.addEventListener( 'keydown', function ( event ) {
			var grip = event.target.closest( '.dioprix-execution-grip' );
			if ( ! grip || ( event.key !== 'ArrowUp' && event.key !== 'ArrowDown' ) ) return;
			var row = grip.closest( '.dioprix-execution-item' );
			event.preventDefault();
			if ( event.key === 'ArrowUp' && row.previousElementSibling ) list.insertBefore( row, row.previousElementSibling );
			if ( event.key === 'ArrowDown' && row.nextElementSibling ) list.insertBefore( row.nextElementSibling, row );
			grip.focus();
		} );
		list.addEventListener( 'dragstart', function ( event ) {
			var grip = event.target.closest( '.dioprix-execution-grip' );
			if ( ! grip ) {
				event.preventDefault();
				return;
			}
			draggedRow = grip.closest( '.dioprix-execution-item' );
			draggedRow.classList.add( 'is-dragging' );
			event.dataTransfer.effectAllowed = 'move';
			event.dataTransfer.setData( 'text/plain', draggedRow.querySelector( 'input[name="execution_order[]"]' ).value );
		} );
		list.addEventListener( 'dragover', function ( event ) {
			if ( ! draggedRow ) return;
			event.preventDefault();
			event.dataTransfer.dropEffect = 'move';
			var target = event.target.closest( '.dioprix-execution-item' );
			if ( ! target || target === draggedRow ) return;
			var bounds = target.getBoundingClientRect();
			var insertAfter = event.clientY > bounds.top + bounds.height / 2;
			list.insertBefore( draggedRow, insertAfter ? target.nextElementSibling : target );
		} );
		list.addEventListener( 'drop', function ( event ) {
			if ( draggedRow ) event.preventDefault();
		} );
		list.addEventListener( 'dragend', function () {
			if ( draggedRow ) draggedRow.classList.remove( 'is-dragging' );
			draggedRow = null;
		} );
	} );
}() );


/* Announcement bar: WordPress color pickers with a live preview. */
( function ( $ ) {
	'use strict';
	if ( ! $ || ! $.fn || ! $.fn.wpColorPicker ) return;
	$( function () {
		var preview = document.getElementById( 'dioprix-ab-preview' );
		// Same rule as Dioprix_Offer_Blocks::ink(): dark text on light colors, white on dark ones.
		var inkFor = function ( hex ) {
			var h = String( hex || '' ).replace( '#', '' );
			if ( 3 === h.length ) h = h[0] + h[0] + h[1] + h[1] + h[2] + h[2];
			if ( 6 !== h.length ) return '#ffffff';
			var c = [ 0, 2, 4 ].map( function ( i ) { var v = parseInt( h.substr( i, 2 ), 16 ) / 255; return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 ); } );
			return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2] > 0.45 ? '#1f2328' : '#ffffff';
		};
		var apply = function ( input, color ) {
			var target = input.getAttribute( 'data-preview-target' ) ? document.querySelector( input.getAttribute( 'data-preview-target' ) ) : preview;
			var value = color || input.getAttribute( 'data-default-color' );
			if ( target && input.getAttribute( 'data-preview-var' ) ) target.style.setProperty( input.getAttribute( 'data-preview-var' ), value );
			if ( target && input.getAttribute( 'data-preview-ink' ) ) target.style.setProperty( input.getAttribute( 'data-preview-ink' ), inkFor( value ) );
		};
		$( '.dioprix-color-picker' ).each( function () {
			var input = this;
			$( input ).wpColorPicker( {
				change: function ( event, ui ) { apply( input, ui.color.toString() ); },
				clear: function () { apply( input, '' ); }
			} );
		} );
	} );
}( window.jQuery ) );


/* Announcement bar: show the slider / shortcode fields only for that placement. */
( function () {
	'use strict';
	document.addEventListener( 'DOMContentLoaded', function () {
		var select = document.getElementById( 'dlv_sdr_announce_placement' );
		if ( ! select ) return;
		var sync = function () {
			document.querySelectorAll( '[data-show-for-placement]' ).forEach( function ( field ) {
				field.hidden = field.getAttribute( 'data-show-for-placement' ).split( ' ' ).indexOf( select.value ) === -1;
			} );
		};
		select.addEventListener( 'change', sync );
		sync();
	} );
}() );


/* "?" help buttons on the settings page (same behaviour as in the rule editor). */
( function () {
	'use strict';
	var closeAll = function ( except ) {
		document.querySelectorAll( '.dioprix-settings .dioprix-help-holder.is-open' ).forEach( function ( holder ) {
			if ( holder === except ) return;
			holder.classList.remove( 'is-open' );
			var button = holder.querySelector( '.dioprix-help-button' );
			if ( button ) button.setAttribute( 'aria-expanded', 'false' );
		} );
	};
	document.addEventListener( 'click', function ( event ) {
		var button = event.target.closest ? event.target.closest( '.dioprix-settings .dioprix-help-button' ) : null;
		if ( ! button ) {
			if ( ! ( event.target.closest && event.target.closest( '.dioprix-help-popover' ) ) ) closeAll( null );
			return;
		}
		// Inside a collapsible header the button must not open or close the section.
		event.preventDefault();
		event.stopPropagation();
		var holder = button.parentNode;
		var open = ! holder.classList.contains( 'is-open' );
		closeAll( holder );
		holder.classList.toggle( 'is-open', open );
		button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
	}, true );
	document.addEventListener( 'keydown', function ( event ) {
		if ( 'Escape' === event.key ) closeAll( null );
	} );
}() );


/* Promo badges: show the chosen shape on the position icons. */
document.addEventListener( 'change', function ( event ) {
	if ( ! event.target || 'promo_badge_shape' !== event.target.name ) return;
	var section = event.target.closest( '.dioprix-stickers' );
	if ( section ) section.setAttribute( 'data-shape', event.target.value );
} );

/* Product offers: texts typed in the settings show up in the preview right away. */
( function () {
	'use strict';
	document.addEventListener( 'input', function ( event ) {
		var input = event.target;
		if ( ! input.matches || ! input.matches( '[data-preview-text]' ) ) return;
		var targets = document.querySelectorAll( input.getAttribute( 'data-preview-text' ) );
		if ( ! targets.length ) return;
		var template = input.value.trim() || input.getAttribute( 'placeholder' ) || '';
		var tokens = {};
		try { tokens = JSON.parse( input.getAttribute( 'data-preview-tokens' ) || '{}' ); } catch ( error ) {}
		targets.forEach( function ( target ) {
			// Elements such as discount steps carry their own values ({quantity}, {discount}).
			var own = {};
			try { own = JSON.parse( target.getAttribute( 'data-tokens' ) || '{}' ); } catch ( error ) {}
			var all = Object.assign( {}, tokens, own );
			var text = template;
			Object.keys( all ).forEach( function ( key ) { text = text.split( key ).join( all[ key ] ); } );
			if ( target.hasAttribute( 'data-preview-html' ) ) return;
			target.textContent = text;
		} );
	} );
	document.addEventListener( 'change', function ( event ) {
		var input = event.target;
		if ( ! input.matches || ! input.matches( '[data-preview-toggle]' ) ) return;
		document.querySelectorAll( input.getAttribute( 'data-preview-toggle' ) ).forEach( function ( node ) { node.hidden = ! input.checked; } );
	} );
} )();

/* Collapsible sections stay closed by default, but the ones open when saving are open again after the save. */
( function () {
	'use strict';
	var key = 'dioprixOpenSections';
	document.addEventListener( 'submit', function ( event ) {
		if ( ! event.target.matches || ! event.target.matches( '.dioprix-settings-form' ) ) return;
		var ids = [];
		document.querySelectorAll( '.dioprix-settings details[open][id]' ).forEach( function ( node ) { ids.push( node.id ); } );
		try { window.sessionStorage.setItem( key, JSON.stringify( ids ) ); } catch ( error ) {}
	} );
	document.addEventListener( 'DOMContentLoaded', function () {
		var ids = [];
		try {
			ids = JSON.parse( window.sessionStorage.getItem( key ) || '[]' );
			window.sessionStorage.removeItem( key );
		} catch ( error ) {}
		ids.forEach( function ( id ) { var node = document.getElementById( id ); if ( node ) node.open = true; } );
	} );
}() );
