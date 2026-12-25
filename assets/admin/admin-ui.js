(function () {
	'use strict';
	function loading(button) {
		if (!button || button.classList.contains('dioprix-is-loading')) return;
		button.classList.add('dioprix-is-loading');
		button.setAttribute('aria-busy', 'true');
		if (button.matches('input[type="submit"]')) {
			var spinner = document.createElement('span');
			spinner.className = 'dioprix-submit-spinner';
			spinner.setAttribute('aria-hidden', 'true');
			button.insertAdjacentElement('afterend', spinner);
		}
	}
	document.addEventListener('submit', function (event) {
		var form = event.target.closest('.dioprix-admin--modern form');
		if (!form) return;
		var submitter = event.submitter || form.querySelector('button[type="submit"], input[type="submit"], .button-primary');
		loading(submitter);
	});
	document.addEventListener('click', function (event) {
		var button = event.target.closest('.dioprix-admin--modern a.button[data-dioprix-loading]');
		if (button) loading(button);
	});
})();

/* 0.67.3 — custom single-select dropdowns in the plugin style. The native select stays in the form and keeps the value. */
(function () {
	'use strict';
	var SKIP = 'select[name="discount_type"], [multiple], .wc-enhanced-select, .wc-product-search, .wc-customer-search, .select2-hidden-accessible, .dioprix-type-select, [data-native-select], .dioprix-picker select';
	var openBox = null;

	function place(box) {
		var list = box.querySelector('.dioprix-dd__list'), r = box.querySelector('.dioprix-dd__btn').getBoundingClientRect();
		var below = window.innerHeight - r.bottom, up = below < 280 && r.top > below;
		box.classList.toggle('is-up', up);
		list.style.position = 'fixed';
		list.style.left = r.left + 'px';
		list.style.width = r.width + 'px';
		list.style.right = 'auto';
		if (up) { list.style.top = 'auto'; list.style.bottom = (window.innerHeight - r.top + 6) + 'px'; list.style.maxHeight = Math.min(280, r.top - 12) + 'px'; }
		else { list.style.bottom = 'auto'; list.style.top = (r.bottom + 6) + 'px'; list.style.maxHeight = Math.min(280, below - 12) + 'px'; }
	}
	function close(box, focus) {
		if (!box) return;
		box.classList.remove('is-open');
		box.querySelector('.dioprix-dd__btn').setAttribute('aria-expanded', 'false');
		if (focus) box.querySelector('.dioprix-dd__btn').focus();
		if (openBox === box) openBox = null;
	}

	function enhance(select) {
		if (select.dataset.dlvDd || select.matches(SKIP)) return;
		select.dataset.dlvDd = '1';
		var box = document.createElement('div');
		box.className = 'dioprix-dd';
		var w = select.style.width || '';
		if (w) box.style.width = w;
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'dioprix-dd__btn';
		btn.setAttribute('aria-haspopup', 'listbox');
		btn.setAttribute('aria-expanded', 'false');
		if (select.id) {
			var label = document.querySelector('label[for="' + select.id + '"]');
			if (label) { label.addEventListener('click', function (e) { e.preventDefault(); btn.focus(); }); btn.setAttribute('aria-label', label.textContent.trim()); }
		}
		btn.innerHTML = '<span class="dioprix-dd__value"></span><svg class="dioprix-dd__chev" viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
		var list = document.createElement('ul');
		list.className = 'dioprix-dd__list';
		list.setAttribute('role', 'listbox');
		list.tabIndex = -1;
		box.appendChild(btn);
		box.appendChild(list);
		select.classList.add('dioprix-dd-native');
		select.insertAdjacentElement('afterend', box);
		var active = -1;

		function build() {
			list.innerHTML = '';
			Array.prototype.forEach.call(select.options, function (opt, i) {
				if (opt.hidden) return;
				var li = document.createElement('li');
				li.className = 'dioprix-dd__opt';
				li.setAttribute('role', 'option');
				li.dataset.index = i;
				li.textContent = opt.textContent;
				if (opt.disabled) li.setAttribute('aria-disabled', 'true');
				list.appendChild(li);
			});
			sync();
		}
		function sync() {
			var opt = select.options[select.selectedIndex];
			box.querySelector('.dioprix-dd__value').textContent = opt ? opt.textContent : '';
			btn.disabled = select.disabled;
			list.querySelectorAll('.dioprix-dd__opt').forEach(function (li) {
				var on = +li.dataset.index === select.selectedIndex;
				li.classList.toggle('is-selected', on);
				li.setAttribute('aria-selected', on ? 'true' : 'false');
			});
		}
		function items() { return Array.prototype.slice.call(list.querySelectorAll('.dioprix-dd__opt:not([aria-disabled])')); }
		function highlight(i) {
			var all = items();
			if (!all.length) return;
			active = Math.max(0, Math.min(all.length - 1, i));
			all.forEach(function (li, k) { li.classList.toggle('is-active', k === active); });
			var el = all[active];
			if (el.offsetTop < list.scrollTop) list.scrollTop = el.offsetTop - 6;
			else if (el.offsetTop + el.offsetHeight > list.scrollTop + list.clientHeight) list.scrollTop = el.offsetTop + el.offsetHeight - list.clientHeight + 6;
		}
		function open() {
			if (select.disabled) return;
			if (openBox && openBox !== box) close(openBox);
			sync();
			box.classList.add('is-open');
			place(box);
			btn.setAttribute('aria-expanded', 'true');
			openBox = box;
			var all = items();
			highlight(Math.max(0, all.findIndex(function (li) { return li.classList.contains('is-selected'); })));
		}
		function choose(li) {
			if (!li || li.getAttribute('aria-disabled')) return;
			var idx = +li.dataset.index;
			if (idx !== select.selectedIndex) {
				select.selectedIndex = idx;
				select.dispatchEvent(new Event('input', { bubbles: true }));
				select.dispatchEvent(new Event('change', { bubbles: true }));
				if (window.jQuery) window.jQuery(select).trigger('change.dlvdd');
			}
			sync();
			close(box, true);
		}
		btn.addEventListener('click', function () { box.classList.contains('is-open') ? close(box) : open(); });
		list.addEventListener('mousedown', function (e) { e.preventDefault(); });
		list.addEventListener('click', function (e) { choose(e.target.closest('.dioprix-dd__opt')); });
		list.addEventListener('mousemove', function (e) {
			var li = e.target.closest('.dioprix-dd__opt:not([aria-disabled])');
			if (li) highlight(items().indexOf(li));
		});
		var typed = '', typedAt = 0;
		btn.addEventListener('keydown', function (e) {
			var isOpen = box.classList.contains('is-open');
			if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
				e.preventDefault();
				if (!isOpen) { open(); return; }
				highlight(active + (e.key === 'ArrowDown' ? 1 : -1));
			} else if (e.key === 'Enter' || e.key === ' ') {
				if (isOpen) { e.preventDefault(); choose(items()[active]); } else if (e.key === ' ') { e.preventDefault(); open(); }
			} else if (e.key === 'Escape' && isOpen) {
				e.preventDefault(); close(box, true);
			} else if (e.key === 'Tab' && isOpen) {
				close(box);
			} else if (e.key.length === 1) {
				var now = Date.now(); typed = (now - typedAt > 700 ? '' : typed) + e.key.toLowerCase(); typedAt = now;
				var all = items(), hit = all.findIndex(function (li) { return li.textContent.trim().toLowerCase().indexOf(typed) === 0; });
				if (hit > -1) { if (!isOpen) open(); highlight(hit); }
			}
		});
		select.addEventListener('change', sync);
		new MutationObserver(build).observe(select, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled', 'hidden', 'selected'] });
		build();
	}

	function scan(root) {
		(root || document).querySelectorAll('.dioprix-admin--modern select').forEach(enhance);
	}
	document.addEventListener('mousedown', function (e) { if (openBox && !openBox.contains(e.target)) close(openBox); });
	window.addEventListener('resize', function () { if (openBox) close(openBox); });
	document.addEventListener('scroll', function (e) { if (openBox && !(e.target.classList && e.target.classList.contains('dioprix-dd__list'))) place(openBox); }, true);
	function init() {
		scan();
		var wrap = document.querySelector('.dioprix-admin--modern');
		if (wrap) new MutationObserver(function () { scan(wrap); }).observe(wrap, { childList: true, subtree: true });
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();

/* 0.68.12 — instant tooltips in the plugin style instead of the browser's delayed title tooltips. */
(function () {
	'use strict';
	var tip = null, owner = null;
	function hide() {
		if (tip) tip.classList.remove('is-visible');
		owner = null;
	}
	function show(el) {
		var text = el.getAttribute('data-dioprix-tip');
		if (!text) return;
		if (!tip) {
			tip = document.createElement('div');
			tip.className = 'dioprix-tip';
			tip.setAttribute('role', 'tooltip');
			document.body.appendChild(tip);
		}
		owner = el;
		tip.textContent = text;
		tip.classList.toggle('is-long', text.length > 40);
		tip.classList.remove('is-above');
		tip.style.left = '0px'; tip.style.top = '0px';
		tip.classList.add('is-visible');
		var r = el.getBoundingClientRect(), w = tip.offsetWidth, h = tip.offsetHeight;
		var left = Math.max(8, Math.min(r.left + r.width / 2 - w / 2, window.innerWidth - w - 8));
		var top = r.bottom + 10;
		if (top + h > window.innerHeight - 8 && r.top - h - 10 > 8) { top = r.top - h - 10; tip.classList.add('is-above'); }
		tip.style.left = left + 'px';
		tip.style.top = top + 'px';
		tip.style.setProperty('--arrow-x', Math.max(10, Math.min(w - 10, r.left + r.width / 2 - left)) + 'px');
		el.setAttribute('aria-describedby', 'dioprix-tip');
		tip.id = 'dioprix-tip';
	}
	function target(e) {
		var el = e.target && e.target.closest ? e.target.closest('.dioprix-admin--modern [title], .dioprix-admin--modern [data-dioprix-tip], #dlv_sdr_analytics_widget [title]') : null;
		if (!el) return null;
		if (el.hasAttribute('title')) {
			var t = el.getAttribute('title');
			el.removeAttribute('title');
			if (t) el.setAttribute('data-dioprix-tip', t);
			if (!el.getAttribute('aria-label') && t) el.setAttribute('aria-label', t);
		}
		return el.getAttribute('data-dioprix-tip') ? el : null;
	}
	document.addEventListener('mouseover', function (e) { var el = target(e); if (el && el !== owner) show(el); else if (!el && owner && !owner.contains(e.target)) hide(); });
	document.addEventListener('focusin', function (e) { var el = target(e); if (el) show(el); });
	document.addEventListener('focusout', hide);
	document.addEventListener('scroll', hide, true);
	window.addEventListener('resize', hide);
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape') hide(); });
})();

/* 0.68.13 — show the chosen file name in the import field */
document.addEventListener('change', function (e) {
	var input = e.target;
	if (!input.closest || !input.closest('.dioprix-file-pick')) return;
	var box = input.closest('.dioprix-file-pick'), name = box.querySelector('.dioprix-file-pick__name');
	var file = input.files && input.files[0];
	name.textContent = file ? file.name : name.getAttribute('data-empty');
	box.classList.toggle('has-file', !!file);
});

/* 0.75.0 — "?" hints in one column: every field sits in a block of the same width and its "?" goes to the top right of it. */
( function () {
	'use strict';
	function align() {
		document.querySelectorAll( '.dioprix-rule-form .form-table td, .dioprix-signup-table td' ).forEach( function ( td ) {
			if ( td.dataset.helpAligned ) return;
			var holder = null;
			Array.prototype.forEach.call( td.children, function ( child ) { if ( ! holder && child.classList.contains( 'dioprix-help-holder' ) ) holder = child; } );
			if ( ! holder ) return;
			td.dataset.helpAligned = '1';
			var main = document.createElement( 'div' );
			main.className = 'dioprix-field-main';
			Array.prototype.slice.call( td.childNodes ).forEach( function ( node ) { if ( node !== holder ) main.appendChild( node ); } );
			var row = document.createElement( 'div' );
			row.className = 'dioprix-has-help';
			row.appendChild( main );
			row.appendChild( holder );
			td.appendChild( row );
			// Long notes under a field (warnings) stay below, so the "?" keeps to the field itself.
			main.querySelectorAll( ':scope > .dioprix-field-warning' ).forEach( function ( warning ) { td.appendChild( warning ); } );
		} );
	}
	function later() { window.setTimeout( align, 0 ); window.setTimeout( align, 400 ); }
	if ( document.readyState === 'loading' ) document.addEventListener( 'DOMContentLoaded', later ); else later();
	window.addEventListener( 'load', align );
} )();

/* Banner about the Pro edition: closing it does not reload the page. */
( function () {
	'use strict';
	document.addEventListener( 'click', function ( event ) {
		var close = event.target.closest && event.target.closest( 'a.dioprix-pro-banner__close' );
		if ( ! close || ! window.fetch ) return;
		event.preventDefault();
		var banner = close.closest( '.dioprix-pro-banner' );
		if ( banner ) banner.remove();
		window.fetch( close.href + '&ajax=1', { credentials: 'same-origin' } );
	} );
}() );

/* Links that ask before they run (for example "Delete rule"). */
document.addEventListener( 'click', function ( event ) {
	var link = event.target.closest ? event.target.closest( 'a[data-confirm]' ) : null;
	if ( link && ! window.confirm( link.getAttribute( 'data-confirm' ) ) ) {
		event.preventDefault();
	}
} );
