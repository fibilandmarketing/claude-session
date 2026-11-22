/*!
 * Neuron Black Friday landing — interactions.
 * Ported from the approved design, plus a medium "playful" layer:
 * scroll progress, scroll-spy nav, smooth FAQ, button ripple, copy bounce.
 * Everything respects prefers-reduced-motion.
 */
(function () {
	'use strict';

	function boot(root) {
		if (!root || root.__nbf) return;
		root.__nbf = true;

		var CFG = window.NBF_CFG || {};
		var END = new Date(CFG.end || '2026-12-01T23:59:59+03:30').getTime();
		var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
		var $$ = function (sel) { return Array.prototype.slice.call(root.querySelectorAll(sel)); };
		var faD = function (s) { return String(s).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.charAt(+d); }); };

		/* ── header, dock, progress ── */
		var hdr = root.querySelector('#hdr'), mbar = root.querySelector('#mbar'), prog = root.querySelector('.prog');
		function onScrollUI() {
			var y = window.scrollY, docH = document.documentElement.scrollHeight, vh = window.innerHeight;
			if (hdr) hdr.classList.toggle('solid', y > 20);
			if (prog) prog.style.setProperty('--p', Math.min(1, y / Math.max(1, docH - vh)).toFixed(4));
			if (mbar) {
				var nearEnd = (vh + y) > (docH - 260);
				mbar.classList.toggle('show', y > (window.innerWidth < 760 ? 520 : 760) && !nearEnd);
			}
		}

		/* ── reveal ── */
		var rvs = $$('.rv');
		if ('IntersectionObserver' in window && !reduce) {
			var io = new IntersectionObserver(function (es) {
				es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
			}, { rootMargin: '0px 0px -8% 0px', threshold: .08 });
			rvs.forEach(function (el) { io.observe(el); });
		} else rvs.forEach(function (el) { el.classList.add('in'); });

		/* ── scroll-spy nav ── */
		var navLinks = $$('.hdr-nav a[href^="#"]');
		if (navLinks.length && 'IntersectionObserver' in window) {
			var map = {};
			navLinks.forEach(function (a) {
				var t = root.querySelector(a.getAttribute('href'));
				if (t) map[t.id] = a;
			});
			var spy = new IntersectionObserver(function (es) {
				es.forEach(function (e) {
					if (!e.isIntersecting) return;
					navLinks.forEach(function (a) { a.classList.remove('on'); });
					if (map[e.target.id]) map[e.target.id].classList.add('on');
				});
			}, { rootMargin: '-45% 0px -50% 0px' });
			Object.keys(map).forEach(function (id) { spy.observe(root.querySelector('#' + id)); });
		}

		/* ── countdown ── */
		var cds = $$('.js-cd'), mini = root.querySelector('.js-mini'), cap = root.querySelector('.js-cap span');
		function setDigits(row, vals) {
			var dgs = row.querySelectorAll('.dg');
			vals.join('').split('').forEach(function (ch, i) {
				var d = dgs[i]; if (!d) return;
				var sp = d.firstChild, v = faD(ch);
				if (sp.textContent !== v) {
					sp.textContent = v;
					if (!reduce) { d.classList.remove('flip'); void d.offsetWidth; d.classList.add('flip'); }
				}
			});
		}
		function pad(n) { return (n < 10 ? '0' : '') + n; }
		var ended = false, iv;
		function tick() {
			var ms = Math.max(0, END - Date.now());
			var s = Math.floor(ms / 1000), d = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60), sc = s % 60;
			var vals = [pad(Math.min(d, 99)), pad(h), pad(m), pad(sc)];
			cds.forEach(function (r) { setDigits(r, vals); });
			var mt = d > 0 ? faD(d) + ' روز ' + faD(pad(h)) + ':' + faD(pad(m)) : faD(pad(h)) + ':' + faD(pad(m)) + ':' + faD(pad(sc));
			$$('.js-mini2').forEach(function (el) { el.textContent = mt; });
			if (mini) mini.textContent = d > 0 ? faD(d) + ' روز و ' + faD(pad(h)) + ':' + faD(pad(m)) : faD(pad(h)) + ':' + faD(pad(m)) + ':' + faD(pad(sc));
			if (ms <= 0 && !ended) {
				ended = true;
				root.classList.add('is-ended');
				if (cap && CFG.ended) cap.textContent = CFG.ended;
				if (mini && CFG.ended) mini.textContent = '—';
				clearInterval(iv);
			}
		}
		tick(); iv = setInterval(tick, 1000);

		/* ── copy + confetti + toast ── */
		var toast = root.querySelector('#toast'), toastT = root.querySelector('#toastT'), tTimer;
		function showToast(t) {
			if (!toast) return;
			toastT.textContent = t; toast.classList.add('show');
			clearTimeout(tTimer); tTimer = setTimeout(function () { toast.classList.remove('show'); }, 2400);
		}
		function confetti(x, y) {
			if (reduce || CFG.confetti === false || CFG.confetti === '' || !Element.prototype.animate) return;
			var cols = ['#F48026', '#FFB06E', '#FF4B2B', '#FFFFFF', '#FFD2A8'];
			for (var i = 0; i < 26; i++) {
				var c = document.createElement('span'); c.className = 'cf';
				c.style.background = cols[i % cols.length]; c.style.left = x + 'px'; c.style.top = y + 'px';
				root.appendChild(c);
				var a = Math.random() * Math.PI * 2, v = 90 + Math.random() * 140;
				c.animate([
					{ transform: 'translate(0,0) rotate(0)', opacity: 1 },
					{ transform: 'translate(' + Math.cos(a) * v + 'px,' + (Math.sin(a) * v - 60 + 160) + 'px) rotate(' + (Math.random() * 720 - 360) + 'deg)', opacity: 0 }
				], { duration: 900 + Math.random() * 500, easing: 'cubic-bezier(.2,.7,.3,1)' }).onfinish = (function (el) { return function () { el.remove(); }; })(c);
			}
		}
		function copyText(t) {
			if (navigator.clipboard && window.isSecureContext) return navigator.clipboard.writeText(t);
			return new Promise(function (res, rej) {
				var ta = document.createElement('textarea'); ta.value = t; ta.setAttribute('readonly', '');
				ta.style.position = 'fixed'; ta.style.opacity = '0'; document.body.appendChild(ta); ta.select();
				try { document.execCommand('copy') ? res() : rej(); } catch (e) { rej(e); }
				ta.remove();
			});
		}
		root.addEventListener('click', function (e) {
			var b = e.target.closest && e.target.closest('[data-copy]'); if (!b) return;
			var code = b.getAttribute('data-copy'), r = b.getBoundingClientRect();
			copyText(code).then(function () {
				showToast(String(CFG.toast || 'کد {code} کپی شد').replace('{code}', code));
				confetti(r.left + r.width / 2, r.top + r.height / 2);
				if (b.classList.contains('dk')) {
					b.classList.remove('done'); void b.offsetWidth; b.classList.add('done');
					setTimeout(function () { b.classList.remove('done'); }, 2000);
				}
				if (b.classList.contains('code')) {
					var l = b.querySelector('.code-c span'), old = b.__lbl || l.textContent;
					b.__lbl = old; b.classList.remove('done'); void b.offsetWidth;
					b.classList.add('done'); l.textContent = CFG.copied || 'کپی شد';
					clearTimeout(b.__t); b.__t = setTimeout(function () { b.classList.remove('done'); l.textContent = old; }, 2200);
				}
			}, function () { showToast('کد: ' + code); });
		});

		/* ── button ripple ── */
		if (!reduce) {
			root.addEventListener('pointerdown', function (e) {
				var b = e.target.closest && e.target.closest('.btn'); if (!b) return;
				var r = b.getBoundingClientRect(), size = Math.max(r.width, r.height) * 2.2, s = document.createElement('span');
				s.className = 'rp'; s.style.width = s.style.height = size + 'px';
				s.style.left = (e.clientX - r.left - size / 2) + 'px'; s.style.top = (e.clientY - r.top - size / 2) + 'px';
				b.appendChild(s); setTimeout(function () { s.remove(); }, 700);
			});
		}

		/* ── tilt (playful) ── */
		if (!reduce && matchMedia('(hover: hover)').matches) {
			$$('[data-tilt]').forEach(function (el) {
				el.addEventListener('pointermove', function (e) {
					if (!el.classList.contains('in')) return;
					var r = el.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
					el.style.transform = 'perspective(900px) rotateX(' + (-y * 6) + 'deg) rotateY(' + (x * 8) + 'deg) translateY(-4px)';
				});
				el.addEventListener('pointerleave', function () { el.style.transform = ''; });
			});
		}

		/* ── smooth FAQ ── */
		$$('.qa').forEach(function (d) {
			var sum = d.querySelector('summary'), body = d.querySelector('.qa-body');
			if (!sum || !body || reduce || !Element.prototype.animate) return;
			sum.addEventListener('click', function (e) {
				e.preventDefault();
				if (d.__anim) return;
				var opening = !d.open;
				if (opening) d.open = true;
				var h = body.scrollHeight;
				var a = body.animate(
					opening ? [{ height: '0px', opacity: 0 }, { height: h + 'px', opacity: 1 }] : [{ height: h + 'px', opacity: 1 }, { height: '0px', opacity: 0 }],
					{ duration: 420, easing: 'cubic-bezier(.2,.85,.2,1)' }
				);
				d.__anim = true;
				a.onfinish = function () { d.__anim = false; if (!opening) d.open = false; };
			});
		});

		/* ── product slider ── */
		var sl = root.querySelector('#slider');
		function slUpd() {
			if (!sl) return;
			var max = sl.scrollWidth - sl.clientWidth, x = Math.abs(sl.scrollLeft);
			$$('[data-snav]').forEach(function (b) { var d = +b.getAttribute('data-snav'); b.disabled = d > 0 ? x <= 12 : x >= max - 12; });
		}
		root.addEventListener('click', function (e) {
			var b = e.target.closest && e.target.closest('[data-snav]'); if (!b || !sl) return;
			var c = sl.querySelector('.sc');
			sl.scrollBy({ left: (+b.getAttribute('data-snav')) * (c ? c.getBoundingClientRect().width + 18 : 300), behavior: 'smooth' });
		});
		if (sl) { sl.addEventListener('scroll', slUpd, { passive: true }); window.addEventListener('resize', slUpd); slUpd(); }

		window.addEventListener('scroll', onScrollUI, { passive: true });
		window.addEventListener('resize', onScrollUI);
		onScrollUI();
	}

	function init() { Array.prototype.forEach.call(document.querySelectorAll('[data-nbf]'), boot); }
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
