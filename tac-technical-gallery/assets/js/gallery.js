/*!
 * TAC Technical Gallery 2.0.0 – lightbox.
 * One delegated click listener; the dialog is built on first use.
 * RTL: the right-hand button / ArrowRight go to the previous image.
 */
(function () {
	'use strict';
	if (window.tacTechnicalGalleryReady) {
		return;
	}
	window.tacTechnicalGalleryReady = true;

	var SVG_NS = 'http://www.w3.org/2000/svg';
	var VARS = ['--tac-tg-plate', '--tac-tg-text'];
	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');

	var ui = null;
	var items = [];
	var index = 0;
	var opener = null;
	var token = 0;
	var touch = null;
	var fallback = false;
	var sway = false;

	function el(tag, cls, text) {
		var n = document.createElement(tag);
		if (cls) { n.className = cls; }
		if (text !== undefined) { n.textContent = text; }
		return n;
	}

	function icon(d) {
		var svg = document.createElementNS(SVG_NS, 'svg');
		svg.setAttribute('viewBox', '0 0 24 24');
		svg.setAttribute('aria-hidden', 'true');
		svg.setAttribute('focusable', 'false');
		var p = document.createElementNS(SVG_NS, 'path');
		p.setAttribute('d', d);
		p.setAttribute('fill', 'none');
		p.setAttribute('stroke', 'currentColor');
		p.setAttribute('stroke-width', '2.6');
		p.setAttribute('stroke-linecap', 'round');
		p.setAttribute('stroke-linejoin', 'round');
		svg.appendChild(p);
		return svg;
	}

	function knob(cls, label, d, fn) {
		var b = el('button', 'tac-tg-lb-btn ' + cls);
		b.type = 'button';
		b.setAttribute('aria-label', label);
		b.title = label;
		b.appendChild(icon(d));
		b.addEventListener('click', fn);
		return b;
	}

	function span(cls) {
		var s = el('span', cls);
		return s;
	}

	function build() {
		var dialog = el('dialog', 'tac-tg-lb');
		dialog.dir = 'rtl';
		dialog.setAttribute('aria-label', 'نمایش تصاویر فنی محصول');

		var panel = el('div', 'tac-tg-lb-panel');
		var top = el('div', 'tac-tg-lb-top');
		var close = knob('tac-tg-lb-close', 'بستن', 'M6 6 L18 18 M18 6 L6 18', hide);
		var counter = el('span', 'tac-tg-lb-counter');
		counter.setAttribute('aria-live', 'polite');
		top.appendChild(close);
		top.appendChild(counter);

		var prev = knob('tac-tg-lb-prev', 'تصویر قبلی', 'M9 5 L16 12 L9 19', function () { step(-1); });
		var next = knob('tac-tg-lb-next', 'تصویر بعدی', 'M15 5 L8 12 L15 19', function () { step(1); });

		var sign = el('figure', 'tac-tg-lb-sign');
		var photo = el('div', 'tac-tg-lb-photo');
		var img = el('img', 'tac-tg-lb-img');
		img.alt = '';
		img.decoding = 'async';
		img.draggable = false;
		var status = el('div', 'tac-tg-lb-status');
		status.setAttribute('role', 'status');
		var gL = span('tac-tg-grommet tac-tg-grommet--l');
		var gR = span('tac-tg-grommet tac-tg-grommet--r');
		photo.appendChild(img);
		photo.appendChild(status);
		photo.appendChild(gL);
		photo.appendChild(gR);

		var hang = el('figcaption', 'tac-tg-hang');
		var plate = span('tac-tg-plate');
		var face = span('tac-tg-plate-face');
		var label = span('tac-tg-plate-label');
		face.appendChild(label);
		plate.appendChild(face);
		['tac-tg-grommet tac-tg-grommet--l', 'tac-tg-grommet tac-tg-grommet--r', 'tac-tg-screw tac-tg-screw--l', 'tac-tg-screw tac-tg-screw--r'].forEach(function (c) {
			var s = span(c);
			s.setAttribute('aria-hidden', 'true');
			plate.appendChild(s);
		});
		hang.appendChild(plate);
		['tac-tg-chain tac-tg-chain--l', 'tac-tg-chain tac-tg-chain--r'].forEach(function (c) {
			var s = span(c);
			s.setAttribute('aria-hidden', 'true');
			hang.appendChild(s);
		});
		hang.addEventListener('animationend', function () { hang.classList.remove('tac-tg-swing-once'); });

		sign.appendChild(photo);
		sign.appendChild(hang);

		var hint = el('p', 'tac-tg-lb-hint', 'برای جابه‌جایی از دکمه‌ها، کلیدهای جهت‌دار یا کشیدن انگشت استفاده کنید.');

		panel.appendChild(top);
		panel.appendChild(prev);
		panel.appendChild(sign);
		panel.appendChild(next);
		panel.appendChild(hint);
		dialog.appendChild(panel);
		document.body.appendChild(dialog);

		dialog.addEventListener('click', function (e) {
			if (e.target === dialog || e.target === panel) { hide(); }
		});
		dialog.addEventListener('cancel', function (e) {
			e.preventDefault();
			hide();
		});
		dialog.addEventListener('keydown', onKey);

		photo.addEventListener('touchstart', function (e) {
			if (e.touches.length !== 1) { touch = null; return; }
			touch = { x: e.touches[0].clientX, y: e.touches[0].clientY };
		}, { passive: true });
		photo.addEventListener('touchmove', function (e) {
			if (e.touches.length !== 1) { touch = null; }
		}, { passive: true });
		photo.addEventListener('touchcancel', function () { touch = null; }, { passive: true });
		photo.addEventListener('touchend', function (e) {
			if (!touch || !e.changedTouches.length) { return; }
			var dx = e.changedTouches[0].clientX - touch.x;
			var dy = e.changedTouches[0].clientY - touch.y;
			touch = null;
			// RTL: swiping to the right reveals the next image.
			if (Math.abs(dx) > 55 && Math.abs(dx) > Math.abs(dy) * 1.5) { step(dx > 0 ? 1 : -1); }
		}, { passive: true });

		return {
			dialog: dialog, close: close, counter: counter, prev: prev, next: next, hint: hint,
			sign: sign, photo: photo, img: img, status: status, grommets: [gL, gR], hang: hang, label: label
		};
	}

	function onKey(e) {
		if (e.key === 'Escape') {
			e.preventDefault();
			hide();
		} else if (e.key === 'ArrowLeft') {
			e.preventDefault();
			step(1);
		} else if (e.key === 'ArrowRight') {
			e.preventDefault();
			step(-1);
		} else if (e.key === 'Tab') {
			var focusable = [ui.close, ui.prev, ui.next].filter(function (b) { return !b.hidden; });
			var first = focusable[0];
			var last = focusable[focusable.length - 1];
			if (e.shiftKey && document.activeElement === first) {
				e.preventDefault();
				last.focus();
			} else if (!e.shiftKey && document.activeElement === last) {
				e.preventDefault();
				first.focus();
			} else if (focusable.indexOf(document.activeElement) < 0) {
				e.preventDefault();
				first.focus();
			}
		}
	}

	function preload(i) {
		var item = items[(i + items.length) % items.length];
		if (item && item.dataset.tacFull) {
			var p = new Image();
			p.decoding = 'async';
			p.src = item.dataset.tacFull;
		}
	}

	function show(animate) {
		var item = items[index];
		if (!item) { return; }
		var current = ++token;
		var caption = item.dataset.tacCaption || '';
		var many = items.length > 1;

		ui.counter.textContent = (index + 1) + ' / ' + items.length;
		ui.counter.hidden = !many;
		ui.prev.hidden = ui.next.hidden = ui.hint.hidden = !many;

		ui.label.textContent = caption;
		ui.hang.hidden = caption === '';
		ui.grommets.forEach(function (g) { g.hidden = caption === ''; });
		ui.dialog.setAttribute('aria-label', caption || 'نمایش تصاویر فنی محصول');

		ui.status.hidden = false;
		ui.status.textContent = 'در حال بارگذاری تصویر…';
		ui.sign.style.width = '';

		// A fresh <img> per image, so a late load/error from the previous one is ignored.
		var img = el('img', 'tac-tg-lb-img');
		img.alt = item.dataset.tacAlt || caption;
		img.decoding = 'async';
		img.draggable = false;
		img.hidden = true;
		img.addEventListener('load', function () {
			if (current !== token) { return; }
			ui.status.hidden = true;
			img.hidden = false;
			fit();
			if (many) { preload(index + 1); preload(index - 1); }
		}, { once: true });
		img.addEventListener('error', function () {
			if (current !== token) { return; }
			ui.status.hidden = false;
			ui.status.textContent = 'تصویر بارگذاری نشد. تصویر دیگری را انتخاب کنید یا دوباره تلاش کنید.';
		}, { once: true });
		ui.img.replaceWith(img);
		ui.img = img;
		img.src = item.dataset.tacFull;

		if (animate && sway && caption !== '' && !(reduceMotion && reduceMotion.matches)) {
			ui.hang.classList.remove('tac-tg-swing-once');
			void ui.hang.offsetWidth; // restart the animation
			ui.hang.classList.add('tac-tg-swing-once');
		}
	}

	// Let the sign hug the displayed image so the plate and chains line up with it.
	function fit() {
		if (!ui || ui.img.hidden) { return; }
		ui.sign.style.width = '';
		var w = ui.img.getBoundingClientRect().width;
		if (w) { ui.sign.style.width = Math.ceil(w) + 'px'; }
	}

	function step(delta) {
		if (items.length < 2) { return; }
		index = (index + delta + items.length) % items.length;
		show(true);
	}

	function open(card) {
		var gallery = card.closest('.tac-tg');
		if (!gallery) { return; }
		items = Array.prototype.slice.call(gallery.querySelectorAll('.tac-tg-card[data-tac-full]'));
		index = items.indexOf(card);
		if (index < 0) { return; }
		opener = card;
		sway = gallery.classList.contains('tac-tg--sway');
		if (!ui) { ui = build(); }

		var styles = getComputedStyle(gallery);
		VARS.forEach(function (name) {
			var value = styles.getPropertyValue(name).trim();
			if (value) { ui.dialog.style.setProperty(name, value); }
		});

		if (!ui.dialog.hasAttribute('open')) {
			try {
				if (typeof ui.dialog.showModal !== 'function') { throw new Error('no dialog'); }
				ui.dialog.showModal();
				fallback = false;
			} catch (err) {
				fallback = true;
				ui.dialog.setAttribute('open', '');
				ui.dialog.setAttribute('role', 'dialog');
				ui.dialog.setAttribute('aria-modal', 'true');
				ui.dialog.classList.add('tac-tg-lb--fallback');
			}
			document.documentElement.classList.add('tac-tg-locked');
		}
		show(true);
		ui.close.focus();
	}

	function hide() {
		if (!ui || !ui.dialog.hasAttribute('open')) { return; }
		if (!fallback && typeof ui.dialog.close === 'function') {
			ui.dialog.close();
		} else {
			ui.dialog.removeAttribute('open');
			ui.dialog.classList.remove('tac-tg-lb--fallback');
		}
		++token;
		ui.img.removeAttribute('src');
		ui.img.hidden = true;
		ui.hang.classList.remove('tac-tg-swing-once');
		items = [];
		touch = null;
		document.documentElement.classList.remove('tac-tg-locked');
		var target = opener;
		opener = null;
		if (target && target.isConnected) {
			try { target.focus({ preventScroll: true }); } catch (err) { target.focus(); }
		}
	}

	window.addEventListener('resize', function () {
		if (ui && ui.dialog.hasAttribute('open')) { window.requestAnimationFrame(fit); }
	});

	document.addEventListener('click', function (e) {
		var t = e.target;
		if (!t || !t.closest) { return; }
		var card = t.closest('.tac-tg button.tac-tg-card[data-tac-full]');
		if (card) {
			e.preventDefault();
			open(card);
		}
	});
})();
