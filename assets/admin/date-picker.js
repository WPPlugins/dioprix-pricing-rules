/* Dioprix: popup calendar and time list for the rule dates and times (replaces the browser's own pickers). */
( function () {
	'use strict';
	var L = window.dioprixPicker || {};
	var lang = document.documentElement.lang || 'en';
	var pad = function ( n ) { return ( n < 10 ? '0' : '' ) + n; };
	var iso = function ( d ) { return d.getFullYear() + '-' + pad( d.getMonth() + 1 ) + '-' + pad( d.getDate() ); };
	var parse = function ( v ) { var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec( v || '' ); return m ? new Date( +m[1], m[2] - 1, +m[3] ) : null; };
	var fmtDay;
	try { fmtDay = new Intl.DateTimeFormat( lang, { day: 'numeric', month: 'long', year: 'numeric' } ); } catch ( e ) { fmtDay = null; }
	var monthTitle = function ( d ) { var t; try { t = new Intl.DateTimeFormat( lang, { month: 'long', year: 'numeric' } ).format( d ); } catch ( e ) { t = iso( d ).slice( 0, 7 ); } return t.charAt( 0 ).toUpperCase() + t.slice( 1 ); };
	var weekdays = ( function () {
		var out = [], base = new Date( 2024, 0, 1 ); // a Monday
		for ( var i = 0; i < 7; i++ ) {
			var day = new Date( base ); day.setDate( base.getDate() + i );
			try { out.push( new Intl.DateTimeFormat( lang, { weekday: 'short' } ).format( day ).replace( '.', '' ) ); } catch ( e ) { out.push( 'MTWTFSS'[ i ] ); }
		}
		return out;
	}() );
	var icon = {
		date: '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="15" rx="2"/><path d="M3.5 9.5h17M8 3v4M16 3v4"/></svg>',
		time: '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/></svg>'
	};
	var openPop = null;
	function close() { if ( openPop ) { openPop.pop.remove(); openPop.button.setAttribute( 'aria-expanded', 'false' ); openPop = null; } }
	document.addEventListener( 'mousedown', function ( e ) { if ( openPop && ! openPop.pop.contains( e.target ) && ! openPop.button.contains( e.target ) ) close(); } );
	document.addEventListener( 'keydown', function ( e ) { if ( 'Escape' === e.key ) close(); } );
	window.addEventListener( 'resize', close );

	function label( input, kind ) {
		if ( ! input.value ) return kind === 'date' ? ( L.chooseDate || 'Choose a date' ) : ( L.chooseTime || '--:--' );
		if ( kind === 'time' ) return input.value;
		var d = parse( input.value );
		return d && fmtDay ? fmtDay.format( d ) : input.value;
	}

	function place( pop, button ) {
		var r = button.getBoundingClientRect();
		var below = window.innerHeight - r.bottom, above = r.top, h = pop.offsetHeight + 12;
		// Opens upwards when there is no room below the field.
		pop.style.top = ( window.scrollY + ( below < h && above > below ? r.top - pop.offsetHeight - 6 : r.bottom + 6 ) ) + 'px';
		pop.style.left = Math.max( 8, Math.min( window.scrollX + r.left, window.scrollX + document.documentElement.clientWidth - pop.offsetWidth - 8 ) ) + 'px';
	}

	function setValue( input, button, kind, value ) {
		input.value = value;
		input.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		button.querySelector( '.dioprix-picker__text' ).textContent = label( input, kind );
		button.classList.toggle( 'is-empty', ! value );
	}

	function dateGrid( pop, input, button, view ) {
		var selected = parse( input.value ), today = new Date();
		var first = new Date( view.getFullYear(), view.getMonth(), 1 );
		var start = new Date( first ); start.setDate( 1 - ( ( first.getDay() + 6 ) % 7 ) );
		var html = '<div class="dioprix-picker__head"><button type="button" class="dioprix-picker__nav" data-step="-1" aria-label="' + ( L.prev || 'Previous month' ) + '">‹</button><strong>' + monthTitle( first ) + '</strong><button type="button" class="dioprix-picker__nav" data-step="1" aria-label="' + ( L.next || 'Next month' ) + '">›</button></div><div class="dioprix-picker__grid">';
		weekdays.forEach( function ( w ) { html += '<span class="dioprix-picker__wd">' + w + '</span>'; } );
		for ( var i = 0; i < 42; i++ ) {
			var d = new Date( start ); d.setDate( start.getDate() + i );
			var cls = 'dioprix-picker__day' + ( d.getMonth() !== first.getMonth() ? ' is-other' : '' ) + ( iso( d ) === iso( today ) ? ' is-today' : '' ) + ( selected && iso( d ) === iso( selected ) ? ' is-selected' : '' );
			html += '<button type="button" class="' + cls + '" data-date="' + iso( d ) + '">' + d.getDate() + '</button>';
		}
		html += '</div><div class="dioprix-picker__foot"><button type="button" data-act="clear">' + ( L.clear || 'Clear' ) + '</button><button type="button" data-act="today">' + ( L.today || 'Today' ) + '</button></div>';
		pop.innerHTML = html;
		pop.onclick = function ( e ) {
			var t = e.target.closest( 'button' ); if ( ! t ) return;
			if ( t.dataset.step ) { dateGrid( pop, input, button, new Date( view.getFullYear(), view.getMonth() + ( +t.dataset.step ), 1 ) ); return; }
			if ( t.dataset.date ) setValue( input, button, 'date', t.dataset.date );
			else if ( t.dataset.act === 'today' ) setValue( input, button, 'date', iso( new Date() ) );
			else if ( t.dataset.act === 'clear' ) setValue( input, button, 'date', '' );
			close();
		};
	}

	function timeLists( pop, input, button ) {
		var cur = /^(\d{2}):(\d{2})/.exec( input.value || '' ), h = cur ? cur[1] : '', m = cur ? cur[2] : '';
		var col = function ( count, step, kind, selected ) {
			var out = '<div class="dioprix-picker__col" data-kind="' + kind + '">';
			for ( var i = 0; i < count; i += step ) out += '<button type="button" data-' + kind + '="' + pad( i ) + '" class="' + ( pad( i ) === selected ? 'is-selected' : '' ) + '">' + pad( i ) + '</button>';
			return out + '</div>';
		};
		pop.innerHTML = '<div class="dioprix-picker__times">' + col( 24, 1, 'h', h ) + col( 60, 5, 'm', m ) + '</div><div class="dioprix-picker__foot"><button type="button" data-act="clear">' + ( L.clear || 'Clear' ) + '</button><button type="button" data-act="done">' + ( L.done || 'Done' ) + '</button></div>';
		pop.querySelectorAll( '.is-selected' ).forEach( function ( b ) { b.parentNode.scrollTop = b.offsetTop - 60; } );
		pop.onclick = function ( e ) {
			var t = e.target.closest( 'button' ); if ( ! t ) return;
			if ( t.dataset.h ) h = t.dataset.h;
			if ( t.dataset.m ) m = t.dataset.m;
			if ( t.dataset.h || t.dataset.m ) {
				t.parentNode.querySelectorAll( 'button' ).forEach( function ( b ) { b.classList.toggle( 'is-selected', b === t ); } );
				setValue( input, button, 'time', ( h || '00' ) + ':' + ( m || '00' ) );
				if ( t.dataset.m ) close();
				return;
			}
			if ( t.dataset.act === 'clear' ) setValue( input, button, 'time', '' );
			close();
		};
	}

	function enhance( input ) {
		if ( input.dataset.picker ) return;
		var kind = input.type === 'time' ? 'time' : 'date';
		input.dataset.picker = kind;
		var button = document.createElement( 'button' );
		button.type = 'button';
		button.className = 'dioprix-picker dioprix-picker--' + kind + ( input.value ? '' : ' is-empty' );
		button.setAttribute( 'aria-haspopup', 'dialog' );
		button.setAttribute( 'aria-expanded', 'false' );
		button.innerHTML = icon[ kind ] + '<span class="dioprix-picker__text"></span>';
		button.querySelector( '.dioprix-picker__text' ).textContent = label( input, kind );
		input.type = 'hidden';
		input.insertAdjacentElement( 'afterend', button );
		button.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			var same = openPop && openPop.button === button;
			close();
			if ( same ) return;
			var pop = document.createElement( 'div' );
			pop.className = 'dioprix-picker__pop dioprix-picker__pop--' + kind;
			pop.setAttribute( 'role', 'dialog' );
			document.body.appendChild( pop );
			if ( kind === 'date' ) dateGrid( pop, input, button, parse( input.value ) || new Date() );
			else timeLists( pop, input, button );
			place( pop, button );
			button.setAttribute( 'aria-expanded', 'true' );
			openPop = { pop: pop, button: button };
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		document.querySelectorAll( '.dioprix-admin--modern input[type="date"], .dioprix-admin--modern input[type="time"]' ).forEach( enhance );
	} );
}() );
