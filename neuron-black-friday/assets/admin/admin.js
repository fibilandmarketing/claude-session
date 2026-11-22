/*!
 * Neuron Black Friday — content manager (wp-admin).
 * Schema-driven: sections, fields and repeaters come from PHP (NBF_ADMIN.schema).
 */
(function () {
	'use strict';

	var A = window.NBF_ADMIN;
	var app = document.getElementById('nbf-admin-app');
	if (!A || !app) return;

	/* ───────── state ───────── */
	var clone = function (o) { return JSON.parse(JSON.stringify(o)); };
	var state = clone(A.data);
	var saved = JSON.stringify(state);
	var pages = A.pages || [];
	var viewUrl = A.viewUrl || '';
	var schema = A.schema;
	var TOOLS = { id: 'tools', title: 'ابزارها و راهنما', icon: 'tools', desc: 'خروجی و ورودی تنظیمات، بازگردانی پیش‌فرض‌ها و راهنمای نوشتن محتوا.' };
	var current = (location.hash || '').replace('#', '') || 'general';
	var open = {}; // expanded repeater items by path key
	var saving = false;

	function isDirty() { return JSON.stringify(state) !== saved; }
	function sectionDirty(id) {
		try { return JSON.stringify(state[id]) !== JSON.stringify(JSON.parse(saved)[id]); } catch (e) { return false; }
	}
	function getPath(path) { return path.reduce(function (o, k) { return o == null ? undefined : o[k]; }, state); }
	function setPath(path, val) {
		var o = state;
		for (var i = 0; i < path.length - 1; i++) o = o[path[i]];
		o[path[path.length - 1]] = val;
	}
	function pkey(path) { return path.join('.'); }

	/* ───────── tiny DOM helper ───────── */
	function h(tag, attrs) {
		var el = document.createElement(tag);
		if (attrs) Object.keys(attrs).forEach(function (k) {
			var v = attrs[k];
			if (v == null || v === false) return;
			if (k === 'class') el.className = v;
			else if (k === 'text') el.textContent = v;
			else if (k === 'html') el.innerHTML = v;
			else if (k.slice(0, 2) === 'on') el.addEventListener(k.slice(2), v);
			else if (k === 'style') el.setAttribute('style', v);
			else if (v === true) el.setAttribute(k, '');
			else el.setAttribute(k, v);
		});
		for (var i = 2; i < arguments.length; i++) add(el, arguments[i]);
		return el;
	}
	function add(el) {
		for (var i = 1; i < arguments.length; i++) {
			var c = arguments[i];
			if (c == null || c === false) continue;
			if (Array.isArray(c)) { c.forEach(function (x) { add(el, x); }); continue; }
			el.appendChild(typeof c === 'string' ? document.createTextNode(c) : c);
		}
	}

	/* ───────── icons (inline stroke svg) ───────── */
	var IC = {
		gear: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
		ticket: '<path d="M3 8.5V7a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v1.5a2.5 2.5 0 0 0 0 5V17a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3.5a2.5 2.5 0 0 0 0-5z"/><path d="M14 5v2M14 11v2M14 17v2"/>',
		menu: '<path d="M4 6h16M4 12h16M4 18h10"/>',
		sparkles: '<path d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8z"/><path d="M19 15l.8 2 2 .8-2 .8-.8 2-.8-2-2-.8 2-.8z"/>',
		tape: '<path d="M3 9l18-4v6L3 15z"/><path d="M3 15l18 4"/>',
		box: '<path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>',
		split: '<path d="M6 3v6a6 6 0 0 0 6 6h0a6 6 0 0 1 6 6"/><path d="M18 3v6a6 6 0 0 1-3 5.2"/><path d="M3 6l3-3 3 3M15 6l3-3 3 3"/>',
		gift: '<rect x="3" y="8" width="18" height="4.5" rx="1.2"/><path d="M5 12.5V20h14v-7.5M12 8v12"/><path d="M12 8C10 4.5 6.5 4 6 6.2 5.6 8 9 8 12 8zM12 8c2-3.5 5.5-4 6-1.8.4 1.8-3 1.8-6 1.8z"/>',
		steps: '<path d="M4 20h5v-5h5v-5h5V5"/>',
		faq: '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.6M12 17h.01"/>',
		flag: '<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>',
		dock: '<rect x="3" y="14" width="18" height="6" rx="3"/><path d="M7 10l5-5 5 5"/>',
		tools: '<path d="M14.5 6.5a4 4 0 0 0-5.3 5.3L4 17l3 3 5.2-5.2a4 4 0 0 0 5.3-5.3l-2.4 2.4-2.4-.6-.6-2.4z"/>',
		eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
		ext: '<path d="M14 4h6v6M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
		save: '<path d="M5 3h11l3 3v13a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M7 3v5h8V3M7 21v-7h10v7"/>',
		up: '<path d="M6 15l6-6 6 6"/>', down: '<path d="M6 9l6 6 6-6"/>',
		copy: '<rect x="8.5" y="8.5" width="12" height="12" rx="2.5"/><path d="M15.5 8.5V6a2.5 2.5 0 0 0-2.5-2.5H6A2.5 2.5 0 0 0 3.5 6v7A2.5 2.5 0 0 0 6 15.5h2.5"/>',
		trash: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
		plus: '<path d="M12 5v14M5 12h14"/>',
		grip: '<circle cx="9" cy="6" r="1"/><circle cx="15" cy="6" r="1"/><circle cx="9" cy="12" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="9" cy="18" r="1"/><circle cx="15" cy="18" r="1"/>',
		image: '<rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',
		clock: '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
		check: '<circle cx="12" cy="12" r="9"/><path d="M8 12.3l2.6 2.6L16 9.5"/>',
		alert: '<path d="M12 3l9.5 17h-19z"/><path d="M12 10v4M12 17h.01"/>',
		download: '<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>', upload: '<path d="M12 20V9M7 14l5-5 5 5M5 4h14"/>',
		reset: '<path d="M4 12a8 8 0 1 0 2.3-5.7L4 8.5"/><path d="M4 4v4.5h4.5"/>',
		page: '<path d="M7 3h7l4 4v14H7z"/><path d="M14 3v4h4"/>',
		x: '<path d="M6 6l12 12M18 6L6 18"/>'
	};
	function icon(name, size) {
		var s = document.createElement('span');
		s.className = 'nbfa-ic';
		s.innerHTML = '<svg width="' + (size || 18) + '" height="' + (size || 18) + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (IC[name] || IC.gear) + '</svg>';
		return s;
	}

	/* ───────── utils ───────── */
	var faD = function (s) { return String(s).replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.charAt(+d); }); };
	var toLatin = function (s) { return String(s).replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); }).replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); }); };
	function price(v) {
		var d = toLatin(v || '').replace(/[^0-9]/g, '');
		return d ? faD(Number(d).toLocaleString('en-US').replace(/,/g, '٬')) : '';
	}
	function asset(v) { return v && v.indexOf('nbf:') === 0 ? A.assetBase + v.slice(4) : v; }
	function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
	function strip(s) { var d = document.createElement('div'); d.innerHTML = String(s || ''); return d.textContent || ''; }
	function endTime() { return new Date((state.general.end || '2026-12-01T23:59') + ':59+03:30').getTime(); }
	function remaining() {
		var ms = endTime() - Date.now();
		if (!(ms > 0)) return null;
		var s = Math.floor(ms / 1000), d = Math.floor(s / 86400), hh = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60), sc = s % 60;
		var p = function (n) { return (n < 10 ? '0' : '') + n; };
		return (d ? faD(d) + ' روز و ' : '') + faD(p(hh) + ':' + p(m) + ':' + p(sc));
	}
	function fieldsOf(id) { for (var i = 0; i < schema.length; i++) if (schema[i].id === id) return schema[i]; return null; }

	/* ───────── toast ───────── */
	var toastEl, toastT;
	function toast(msg, kind) {
		if (!toastEl) return;
		toastEl.className = 'nbfa-toast show ' + (kind || 'ok');
		toastEl.querySelector('.nbfa-toast-t').textContent = msg;
		toastEl.querySelector('.nbfa-ic').replaceWith(icon(kind === 'err' ? 'alert' : 'check', 20));
		clearTimeout(toastT); toastT = setTimeout(function () { toastEl.className = 'nbfa-toast'; }, 2600);
	}

	/* ───────── AJAX ───────── */
	function post(action, extra) {
		var fd = new FormData();
		fd.append('action', action);
		fd.append('_ajax_nonce', A.nonce);
		Object.keys(extra || {}).forEach(function (k) { fd.append(k, extra[k]); });
		return fetch(A.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) { return r.json().catch(function () { throw new Error('پاسخ نامعتبر از سرور (' + r.status + ')'); }); })
			.then(function (j) { if (!j || !j.success) throw new Error((j && j.data && j.data.message) || 'خطا در ارتباط با سرور'); return j.data; });
	}

	function save() {
		if (saving) return;
		saving = true; renderTop();
		post('nbf_save', { data: JSON.stringify(state) }).then(function (d) {
			state = d.data; saved = JSON.stringify(state); viewUrl = d.viewUrl || viewUrl;
			saving = false; renderAll(); toast('تغییرات ذخیره شد و روی لندینگ اعمال شد');
		}).catch(function (e) { saving = false; renderTop(); toast(e.message, 'err'); });
	}

	function preview() {
		var w = window.open('', '_blank');
		if (w) w.document.write('<p style="font-family:Tahoma;direction:rtl;padding:24px">در حال آماده‌سازی پیش‌نمایش…</p>');
		post('nbf_preview', { data: JSON.stringify(state) }).then(function (d) {
			if (w) w.location.href = d.url; else window.open(d.url, '_blank');
		}).catch(function (e) { if (w) w.close(); toast(e.message, 'err'); });
	}

	function createPage() {
		post('nbf_create_page').then(function (d) {
			pages = d.pages; viewUrl = d.viewUrl;
			state.general.page_id = d.id;
			var sv = JSON.parse(saved); sv.general.page_id = d.id; saved = JSON.stringify(sv);
			renderAll(); toast('برگهٔ «بلک فرایدی نورون» ساخته و به‌عنوان لندینگ انتخاب شد');
		}).catch(function (e) { toast(e.message, 'err'); });
	}

	/* ───────── layout ───────── */
	var topEl, navEl, mainEl, barEl;
	function renderAll() { renderTop(); renderNav(); renderMain(); renderBar(); }

	function renderTop() {
		var rem = remaining();
		var page = null;
		pages.forEach(function (p) { if (p.id === +state.general.page_id) page = p; });
		var dirty = isDirty();
		topEl.innerHTML = '';
		add(topEl, [
			h('div', { class: 'nbfa-brand' },
				h('span', { class: 'nbfa-logo' }, h('img', { src: asset(state.general.logo || 'nbf:img/logo.png'), alt: '' })),
				h('div', null,
					h('b', { text: 'لندینگ بلک فرایدی نورون' }),
					h('small', { text: 'مدیریت محتوای همهٔ سکشن‌ها · نسخهٔ ' + faD(A.version) })
				)
			),
			h('div', { class: 'nbfa-status' },
				h('span', { class: 'nbfa-pill ' + (rem ? 'live' : 'off') }, h('i'), h('span', { class: 'js-rem', text: rem ? rem + ' تا پایان' : 'جشنواره تمام شده' })),
				page
					? h('a', { class: 'nbfa-pill', href: A.editPage + page.id, title: 'ویرایش برگه' }, icon('page', 15), 'برگه: ' + page.title + (page.status !== 'publish' ? ' (منتشر نشده)' : ''))
					: h('button', { type: 'button', class: 'nbfa-pill warn', onclick: function () { current = 'general'; renderAll(); } }, icon('alert', 15), 'صفحهٔ لندینگ انتخاب نشده')
			),
			h('div', { class: 'nbfa-actions' },
				h('button', { type: 'button', class: 'nbfa-btn ghost', onclick: preview, title: 'پیش‌نمایش تغییرات ذخیره‌نشده' }, icon('eye'), 'پیش‌نمایش'),
				viewUrl ? h('a', { class: 'nbfa-btn ghost', href: viewUrl, target: '_blank', rel: 'noopener' }, icon('ext'), 'مشاهدهٔ لندینگ') : null,
				h('button', { type: 'button', class: 'nbfa-btn primary' + (saving ? ' busy' : ''), disabled: !dirty || saving, onclick: save }, saving ? h('span', { class: 'nbfa-spin' }) : icon('save'), saving ? 'در حال ذخیره…' : (dirty ? 'ذخیرهٔ تغییرات' : 'ذخیره شده'))
			)
		]);
	}

	function renderNav() {
		navEl.innerHTML = '';
		schema.concat([TOOLS]).forEach(function (sec) {
			var on = !sec.toggle || state[sec.id]._on !== false;
			var item = h('div', { class: 'nbfa-nav-i' + (current === sec.id ? ' cur' : '') + (on ? '' : ' hidden-sec') },
				h('button', { type: 'button', class: 'nbfa-nav-b', 'aria-current': current === sec.id ? 'page' : null, onclick: function () { go(sec.id); } },
					icon(sec.icon, 18),
					h('span', { class: 'nbfa-nav-t', text: sec.title }),
					sec.id !== 'tools' && sectionDirty(sec.id) ? h('i', { class: 'nbfa-dot', title: 'تغییر ذخیره‌نشده' }) : null
				),
				sec.toggle ? sw(on, function (v) { state[sec.id]._on = v; changed(); renderNav(); if (current === sec.id) renderMain(); }, 'نمایش ' + sec.title, true) : null
			);
			navEl.appendChild(item);
		});
	}

	function go(id) {
		current = id;
		history.replaceState(null, '', '#' + id);
		renderNav(); renderMain();
		mainEl.classList.remove('enter'); void mainEl.offsetWidth; mainEl.classList.add('enter');
		var top = app.getBoundingClientRect().top + window.scrollY - 40;
		if (window.scrollY > top) window.scrollTo({ top: top, behavior: 'smooth' });
	}

	function renderBar() {
		barEl.classList.toggle('show', isDirty());
	}

	function changed() { renderBar(); renderTop(); var d = navEl.querySelector('.nbfa-nav-i.cur .nbfa-dot'); if (!d && current !== 'tools') renderNav(); }

	/* ───────── switch ───────── */
	function sw(on, cb, label, small) {
		var b = h('button', { type: 'button', role: 'switch', class: 'nbfa-sw' + (on ? ' on' : '') + (small ? ' sm' : ''), 'aria-checked': on ? 'true' : 'false', 'aria-label': label, title: label },
			h('i'));
		b.addEventListener('click', function (e) {
			e.stopPropagation();
			on = !on; b.classList.toggle('on', on); b.setAttribute('aria-checked', on ? 'true' : 'false'); cb(on);
		});
		return b;
	}

	/* ───────── main panel ───────── */
	function renderMain() {
		var y = window.scrollY;
		mainEl.innerHTML = '';
		if (current === 'tools') { renderTools(); return; }
		var sec = fieldsOf(current);
		if (!sec) { current = 'general'; sec = fieldsOf('general'); }
		var on = !sec.toggle || state[sec.id]._on !== false;
		add(mainEl, h('div', { class: 'nbfa-head' },
			h('span', { class: 'nbfa-head-ic' }, icon(sec.icon, 24)),
			h('div', { class: 'nbfa-head-t' }, h('h2', { text: sec.title }), h('p', { text: sec.desc || '' })),
			sec.toggle ? h('label', { class: 'nbfa-head-sw' }, h('span', { text: on ? 'این بخش نمایش داده می‌شود' : 'این بخش مخفی است' }), sw(on, function (v) { state[sec.id]._on = v; changed(); renderNav(); renderMain(); }, 'نمایش این بخش')) : null
		));
		if (!on) add(mainEl, h('div', { class: 'nbfa-note' }, icon('eye', 18), 'این بخش روی لندینگ مخفی است؛ محتوایش حفظ می‌شود و هر وقت روشنش کنید برمی‌گردد.'));
		add(mainEl, renderFields(sec.fields, [sec.id]));
		window.scrollTo(0, y);
	}

	function renderFields(fields, base) {
		var wrap = h('div', { class: 'nbfa-fields' });
		var card = h('div', { class: 'nbfa-card' });
		var grid = h('div', { class: 'nbfa-grid' });
		card.appendChild(grid);
		var hasContent = false;
		fields.forEach(function (f) {
			if (f.type === 'divider') {
				if (hasContent) wrap.appendChild(card);
				card = h('div', { class: 'nbfa-card' }, h('h3', { class: 'nbfa-card-t', text: f.label }));
				grid = h('div', { class: 'nbfa-grid' }); card.appendChild(grid); hasContent = false;
				if (!hasContent) hasContent = true;
				return;
			}
			grid.appendChild(renderField(f, base.concat([f.key])));
			hasContent = true;
		});
		if (hasContent) wrap.appendChild(card);
		return wrap;
	}

	var WIDE = { textarea: 1, rich: 1, repeater: 1, image: 1, heading: 1 };

	function renderField(f, path) {
		var val = getPath(path);
		var id = 'nbf-' + path.join('-');
		var cls = 'nbfa-f t-' + f.type + (WIDE[f.type] ? ' wide' : '');
		var box = h('div', { class: cls });
		var help = f.help ? h('p', { class: 'nbfa-help', text: f.help }) : null;

		if (f.type === 'toggle') {
			add(box, h('div', { class: 'nbfa-toggle' }, sw(!!val, function (v) { setPath(path, v); changed(); if (path[path.length - 1] === 'show_detail' || path[path.length - 1] === 'inst_ok') renderMain(); }, f.label), h('span', { class: 'nbfa-lbl', text: f.label })), help);
			return box;
		}
		if (f.type === 'repeater') return renderRepeater(f, path, box, help);

		var label = h('label', { class: 'nbfa-lbl', for: id, text: f.label });
		var input;
		var onInput = function (e) {
			var v = e.target.value;
			if (f.type === 'number') v = v === '' ? '' : Number(toLatin(v));
			if (f.type === 'page') v = Number(v);
			setPath(path, v);
			changed();
			afterInput(f, path, box, v);
		};

		switch (f.type) {
			case 'textarea':
			case 'rich':
				input = h('textarea', { id: id, rows: f.type === 'rich' ? 2 : 3, class: 'nbfa-in', oninput: onInput });
				input.value = val == null ? '' : val;
				setTimeout(function () { autosize(input); }, 0);
				input.addEventListener('input', function () { autosize(input); });
				add(box, label);
				if (f.type === 'rich') add(box, richBar(input));
				add(box, input);
				break;
			case 'select':
				input = h('select', { id: id, class: 'nbfa-in', onchange: onInput });
				Object.keys(f.options || {}).forEach(function (k) { input.appendChild(h('option', { value: k, text: f.options[k], selected: k === val })); });
				add(box, label, input);
				break;
			case 'page':
				input = h('select', { id: id, class: 'nbfa-in', onchange: function (e) { onInput(e); renderTop(); } });
				input.appendChild(h('option', { value: '0', text: '— انتخاب برگه —' }));
				pages.forEach(function (p) { input.appendChild(h('option', { value: p.id, text: p.title + (p.status !== 'publish' ? ' (' + p.status + ')' : ''), selected: p.id === +val })); });
				add(box, label, h('div', { class: 'nbfa-row' }, input, h('button', { type: 'button', class: 'nbfa-btn soft', onclick: createPage }, icon('plus', 16), 'ساخت برگهٔ جدید')));
				break;
			case 'image':
				add(box, label, renderImage(f, path, val));
				break;
			case 'datetime':
				input = h('input', { id: id, type: 'datetime-local', class: 'nbfa-in ltr', value: val || '', oninput: onInput });
				add(box, label, input, h('p', { class: 'nbfa-live js-dt' }, icon('clock', 15), h('span', { text: remaining() ? 'مانده: ' + remaining() : 'این زمان گذشته است؛ تایمرها صفر نمایش داده می‌شوند.' })));
				break;
			default:
				input = h('input', {
					id: id, type: f.type === 'number' ? 'number' : (f.type === 'url' ? 'text' : 'text'),
					class: 'nbfa-in' + (f.ltr || f.type === 'url' || f.type === 'slug' || f.type === 'price' ? ' ltr' : ''),
					inputmode: f.type === 'price' || f.type === 'number' ? 'numeric' : null,
					min: f.min, max: f.max, placeholder: f.type === 'url' ? 'https://… یا #بخش' : null,
					oninput: onInput
				});
				input.value = val == null ? '' : val;
				add(box, label, input);
				if (f.type === 'price') add(box, h('p', { class: 'nbfa-live js-price', text: price(val) ? price(val) + ' تومان' : '' }));
				if (f.type === 'heading') add(box, h('p', { class: 'nbfa-live hl js-hl', html: hl(val) }));
		}
		add(box, help);
		return box;
	}

	function hl(v) { return '<span class="nbfa-hl-lbl">نمایش:</span> ' + esc(v || '').replace(/\*([^*]+)\*/g, '<b>$1</b>'); }

	function afterInput(f, path, box, v) {
		if (f.type === 'price') box.querySelector('.js-price').textContent = price(v) ? price(v) + ' تومان' : '';
		if (f.type === 'heading') box.querySelector('.js-hl').innerHTML = hl(v);
		if (f.type === 'datetime') { var r = remaining(); box.querySelector('.js-dt span').textContent = r ? 'مانده: ' + r : 'این زمان گذشته است؛ تایمرها صفر نمایش داده می‌شوند.'; }
		if (path[0] === 'general' && path[1] === 'logo') renderTop();
		// live-update repeater item titles
		var item = box.closest('.nbfa-item');
		if (item && item.__def) {
			var data = getPath(item.__path), d = item.__def;
			var t = item.querySelector(':scope > .nbfa-item-h .nbfa-item-title');
			if (t) t.textContent = itemTitle(d, data, item.__idx);
			var sub = item.querySelector(':scope > .nbfa-item-h .nbfa-item-sub');
			if (sub && d.item_sub) sub.textContent = data[d.item_sub] || '';
			var th = item.querySelector(':scope > .nbfa-item-h .nbfa-item-thumb img');
			if (th && d.item_thumb) th.src = asset(data[d.item_thumb]);
		}
	}

	function autosize(t) { t.style.height = 'auto'; t.style.height = Math.max(t.scrollHeight + 2, 44) + 'px'; }

	function richBar(ta) {
		function wrap(open, close) {
			var s = ta.selectionStart, e = ta.selectionEnd, v = ta.value;
			ta.value = v.slice(0, s) + open + v.slice(s, e) + close + v.slice(e);
			ta.focus(); ta.selectionStart = s + open.length; ta.selectionEnd = e + open.length;
			ta.dispatchEvent(new Event('input', { bubbles: true }));
		}
		return h('div', { class: 'nbfa-rich' },
			h('button', { type: 'button', title: 'پررنگ', onclick: function () { wrap('<b>', '</b>'); } }, h('b', { text: 'B' })),
			h('button', { type: 'button', title: 'برچسب قرمز / تأکید', onclick: function () { wrap('<em>', '</em>'); } }, h('em', { text: 'em' })),
			h('button', { type: 'button', title: 'خط جدید', onclick: function () { wrap('<br>', ''); } }, '↵'),
			h('button', { type: 'button', title: 'کد نقدی', onclick: function () { wrap('{cash}', ''); } }, '{cash}'),
			h('button', { type: 'button', title: 'کد قسطی', onclick: function () { wrap('{inst}', ''); } }, '{inst}')
		);
	}

	/* ───────── image field ───────── */
	function renderImage(f, path, val) {
		var wrapEl = h('div', { class: 'nbfa-img' });
		function draw() {
			var v = getPath(path) || '';
			wrapEl.innerHTML = '';
			add(wrapEl, [
				h('div', { class: 'nbfa-img-p' + (v ? '' : ' empty') }, v ? h('img', { src: asset(v), alt: '' }) : icon('image', 28)),
				h('div', { class: 'nbfa-img-a' },
					h('button', { type: 'button', class: 'nbfa-btn soft', onclick: pick }, icon('upload', 16), v ? 'تغییر تصویر' : 'انتخاب تصویر'),
					v ? h('button', { type: 'button', class: 'nbfa-btn text danger', onclick: function () { setPath(path, ''); changed(); draw(); afterImg(); } }, icon('trash', 16), 'حذف') : null,
					h('span', { class: 'nbfa-img-u ltr', text: v.indexOf('nbf:') === 0 ? 'تصویر پیش‌فرض طرح' : v.split('/').pop() })
				)
			]);
		}
		function afterImg() {
			var box = wrapEl.closest('.nbfa-f');
			if (box) afterInput(f, path, box, getPath(path));
		}
		function pick() {
			if (!window.wp || !wp.media) { var u = prompt('آدرس تصویر را وارد کنید:'); if (u) { setPath(path, u); changed(); draw(); afterImg(); } return; }
			var frame = wp.media({ title: f.label, library: { type: 'image' }, button: { text: 'استفاده از این تصویر' }, multiple: false });
			frame.on('select', function () {
				var a = frame.state().get('selection').first().toJSON();
				setPath(path, a.url); changed(); draw(); afterImg();
			});
			frame.open();
		}
		draw();
		return wrapEl;
	}

	/* ───────── repeater ───────── */
	function itemTitle(def, data, i) {
		var t = data && def.item_label ? strip(String(data[def.item_label] || '').replace(/\{cash\}/g, state.codes.cash_code).replace(/\{inst\}/g, state.codes.inst_code)) : '';
		return t || ('مورد ' + faD(i + 1));
	}

	function blankItem(def) {
		var o = {};
		def.fields.forEach(function (f) {
			if (!f.key) return;
			o[f.key] = f.type === 'toggle' ? false : f.type === 'repeater' ? [] : f.type === 'number' ? 0 : f.type === 'select' ? Object.keys(f.options || {})[0] : '';
		});
		return o;
	}

	var drag = null;

	function renderRepeater(f, path, box, help) {
		var list = getPath(path);
		if (!Array.isArray(list)) { list = []; setPath(path, list); }
		var nested = path.length > 2;
		var head = h('div', { class: 'nbfa-rep-h' }, h('span', { class: 'nbfa-lbl', text: f.label }), h('span', { class: 'nbfa-count', text: faD(list.length) }));
		var ul = h('div', { class: 'nbfa-rep' + (nested ? ' nested' : '') });

		list.forEach(function (data, i) {
			var ipath = path.concat([i]), key = pkey(ipath), isOpen = !!open[key];
			var body = isOpen ? h('div', { class: 'nbfa-item-b' }, renderFields(f.fields, ipath)) : null;
			var item = h('div', { class: 'nbfa-item' + (isOpen ? ' open' : ''), 'data-i': i },
				h('div', { class: 'nbfa-item-h' },
					h('span', { class: 'nbfa-grip', title: 'برای جابه‌جایی بکشید', draggable: 'true' }, icon('grip', 16)),
					f.item_thumb ? h('span', { class: 'nbfa-item-thumb' }, data[f.item_thumb] ? h('img', { src: asset(data[f.item_thumb]), alt: '' }) : icon('image', 16)) : h('span', { class: 'nbfa-item-n', text: faD(i + 1) }),
					h('button', { type: 'button', class: 'nbfa-item-tg', 'aria-expanded': isOpen ? 'true' : 'false', onclick: function () { open[key] = !isOpen; renderMain(); } },
						h('span', { class: 'nbfa-item-title', text: itemTitle(f, data, i) }),
						f.item_sub ? h('span', { class: 'nbfa-item-sub', text: data[f.item_sub] || '' }) : null
					),
					h('span', { class: 'nbfa-item-tools' },
						h('button', { type: 'button', title: 'بالا', disabled: i === 0, onclick: function () { move(path, i, i - 1); } }, icon('up', 16)),
						h('button', { type: 'button', title: 'پایین', disabled: i === list.length - 1, onclick: function () { move(path, i, i + 1); } }, icon('down', 16)),
						h('button', { type: 'button', title: 'تکثیر', onclick: function () { list.splice(i + 1, 0, clone(data)); remapOpen(path, i + 1, 1); open[pkey(path.concat([i + 1]))] = true; changed(); renderMain(); } }, icon('copy', 16)),
						h('button', { type: 'button', title: 'حذف', class: 'danger', onclick: function () {
							if (!confirm('«' + itemTitle(f, data, i) + '» حذف شود؟')) return;
							item.classList.add('leaving');
							setTimeout(function () { list.splice(i, 1); remapOpen(path, i, -1); changed(); renderMain(); }, 220);
						} }, icon('trash', 16)),
						h('button', { type: 'button', class: 'nbfa-chev', title: isOpen ? 'بستن' : 'باز کردن', onclick: function () { open[key] = !isOpen; renderMain(); } }, icon(isOpen ? 'up' : 'down', 16))
					)
				),
				body
			);
			item.__def = f; item.__path = ipath; item.__idx = i;

			// drag & drop reorder
			var grip = item.querySelector('.nbfa-grip');
			grip.addEventListener('dragstart', function (e) { drag = { path: pkey(path), from: i }; item.classList.add('dragging'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', String(i)); e.dataTransfer.setDragImage(item, 20, 20); } catch (x) {} });
			grip.addEventListener('dragend', function () { item.classList.remove('dragging'); drag = null; ul.querySelectorAll('.over').forEach(function (n) { n.classList.remove('over'); }); });
			item.addEventListener('dragover', function (e) { if (!drag || drag.path !== pkey(path)) return; e.preventDefault(); e.stopPropagation(); item.classList.add('over'); });
			item.addEventListener('dragleave', function () { item.classList.remove('over'); });
			item.addEventListener('drop', function (e) { if (!drag || drag.path !== pkey(path)) return; e.preventDefault(); e.stopPropagation(); move(path, drag.from, i); });
			ul.appendChild(item);
		});

		var addBtn = h('button', { type: 'button', class: 'nbfa-add', onclick: function () {
			list.push(blankItem(f)); open[pkey(path.concat([list.length - 1]))] = true; changed(); renderMain();
			setTimeout(function () { var last = mainEl.querySelectorAll('[data-rep="' + pkey(path) + '"] > .nbfa-rep > .nbfa-item'); last = last[last.length - 1]; if (last) { last.classList.add('fresh'); var inp = last.querySelector('.nbfa-in'); if (inp) inp.focus({ preventScroll: false }); } }, 30);
		} }, icon('plus', 16), f.add_label || 'افزودن');

		box.setAttribute('data-rep', pkey(path));
		add(box, head, help, ul, addBtn);
		return box;
	}

	function remapOpen(path, at, delta) {
		var pre = pkey(path) + '.', next = {};
		Object.keys(open).forEach(function (k) {
			if (k.indexOf(pre) !== 0) { next[k] = open[k]; return; }
			var rest = k.slice(pre.length).split('.'), idx = +rest[0];
			if (delta < 0 && idx === at) return;
			if (idx >= at) rest[0] = String(idx + delta);
			next[pre + rest.join('.')] = open[k];
		});
		open = next;
	}

	function move(path, from, to) {
		var list = getPath(path);
		if (to < 0 || to >= list.length || from === to) return;
		var it = list.splice(from, 1)[0];
		list.splice(to, 0, it);
		var pre = pkey(path) + '.', old = open, next = {};
		Object.keys(old).forEach(function (k) {
			if (k.indexOf(pre) !== 0) { next[k] = old[k]; return; }
			var rest = k.slice(pre.length).split('.'), idx = +rest[0], ni = idx;
			if (idx === from) ni = to;
			else if (from < to && idx > from && idx <= to) ni = idx - 1;
			else if (from > to && idx >= to && idx < from) ni = idx + 1;
			rest[0] = String(ni); next[pre + rest.join('.')] = old[k];
		});
		open = next;
		changed(); renderMain();
	}

	/* ───────── tools ───────── */
	function renderTools() {
		add(mainEl, h('div', { class: 'nbfa-head' },
			h('span', { class: 'nbfa-head-ic' }, icon('tools', 24)),
			h('div', { class: 'nbfa-head-t' }, h('h2', { text: TOOLS.title }), h('p', { text: TOOLS.desc }))
		));

		var file = h('input', { type: 'file', accept: 'application/json,.json', class: 'nbfa-hidden', onchange: function (e) {
			var fl = e.target.files[0]; if (!fl) return;
			var rd = new FileReader();
			rd.onload = function () {
				try {
					var j = JSON.parse(rd.result);
					if (!j || typeof j !== 'object' || !j.general || !j.codes) throw new Error();
					state = Object.assign(clone(A.defaults), j);
					changed(); renderAll(); toast('تنظیمات وارد شد؛ برای اعمال روی سایت «ذخیره» را بزنید');
				} catch (x) { toast('فایل معتبر نیست؛ فقط خروجی همین پنل را وارد کنید', 'err'); }
			};
			rd.readAsText(fl);
		} });

		add(mainEl, h('div', { class: 'nbfa-tools' },
			h('div', { class: 'nbfa-card tool' },
				h('span', { class: 'nbfa-tool-ic' }, icon('download', 22)),
				h('h3', { text: 'خروجی گرفتن' }), h('p', { text: 'فایل JSON از کل محتوا (برای پشتیبان یا انتقال به سایت دیگر).' }),
				h('button', { type: 'button', class: 'nbfa-btn soft', onclick: function () {
					var blob = new Blob([JSON.stringify(state, null, 2)], { type: 'application/json' });
					var a = h('a', { href: URL.createObjectURL(blob), download: 'neuron-black-friday-' + new Date().toISOString().slice(0, 10) + '.json' });
					document.body.appendChild(a); a.click(); a.remove();
				} }, icon('download', 16), 'دانلود JSON')
			),
			h('div', { class: 'nbfa-card tool' },
				h('span', { class: 'nbfa-tool-ic' }, icon('upload', 22)),
				h('h3', { text: 'وارد کردن' }), h('p', { text: 'فایل خروجی را وارد کنید؛ پیش از ذخیره می‌توانید بررسی‌اش کنید.' }),
				h('button', { type: 'button', class: 'nbfa-btn soft', onclick: function () { file.click(); } }, icon('upload', 16), 'انتخاب فایل'), file
			),
			h('div', { class: 'nbfa-card tool' },
				h('span', { class: 'nbfa-tool-ic warn' }, icon('reset', 22)),
				h('h3', { text: 'بازگردانی طرح اصلی' }), h('p', { text: 'همهٔ متن‌ها، محصولات و تصاویر به نسخهٔ طرح اولیه برمی‌گردند (تا ذخیره نکنید اعمال نمی‌شود).' }),
				h('button', { type: 'button', class: 'nbfa-btn text danger', onclick: function () {
					if (!confirm('همهٔ محتوا به طرح اولیه برگردد؟ (صفحهٔ انتخاب‌شده حفظ می‌شود)')) return;
					var pid = state.general.page_id; state = clone(A.defaults); state.general.page_id = pid;
					open = {}; changed(); renderAll(); toast('پیش‌فرض‌ها بارگذاری شد؛ برای اعمال «ذخیره» را بزنید');
				} }, icon('reset', 16), 'بازگردانی')
			)
		));

		var sc = '[neuron_black_friday]';
		add(mainEl, h('div', { class: 'nbfa-card guide' },
			h('h3', { class: 'nbfa-card-t', text: 'راهنمای سریع' }),
			h('ul', null,
				h('li', { html: '<b>*کلمه*</b> در تیترها ← آن کلمه با گرادیان نارنجی نمایش داده می‌شود.' }),
				h('li', { html: '<code>{cash}</code> و <code>{inst}</code> در هر متنی ← به‌ترتیب کد نقدی و قسطی جایگزین می‌شوند؛ کافی است کد را فقط در بخش «کدها» عوض کنید.' }),
				h('li', { html: 'در فیلدهای «متن قالب‌دار» می‌توانید از <code>&lt;b&gt;</code> (پررنگ)، <code>&lt;em&gt;</code> (برچسب قرمز) و <code>&lt;br&gt;</code> استفاده کنید.' }),
				h('li', { html: 'قیمت‌ها را فقط با عدد وارد کنید؛ جداکنندهٔ هزارگان و اعداد فارسی خودکار اعمال می‌شود.' }),
				h('li', { html: 'با سوئیچ کنار هر بخش در منوی راست، آن بخش را بدون پاک کردن محتوا مخفی کنید.' }),
				h('li', { html: 'میانبر ذخیره: <kbd>Ctrl</kbd> + <kbd>S</kbd>' })
			),
			h('div', { class: 'nbfa-sc' },
				h('span', { text: 'شورت‌کد برای نمایش لندینگ داخل برگه‌های دیگر:' }),
				h('code', { class: 'ltr', text: sc }),
				h('button', { type: 'button', class: 'nbfa-btn soft sm', onclick: function () { navigator.clipboard && navigator.clipboard.writeText(sc).then(function () { toast('شورت‌کد کپی شد'); }); } }, icon('copy', 15), 'کپی')
			)
		));
	}

	/* ───────── boot ───────── */
	app.innerHTML = '';
	topEl = h('header', { class: 'nbfa-top' });
	navEl = h('nav', { class: 'nbfa-nav', 'aria-label': 'بخش‌های لندینگ' });
	mainEl = h('main', { class: 'nbfa-main enter' });
	barEl = h('div', { class: 'nbfa-bar' },
		h('span', null, icon('alert', 18), 'تغییرات ذخیره نشده دارید'),
		h('button', { type: 'button', class: 'nbfa-btn text', onclick: function () { if (confirm('تغییرات ذخیره‌نشده دور ریخته شود؟')) { state = JSON.parse(saved); renderAll(); } } }, 'لغو تغییرات'),
		h('button', { type: 'button', class: 'nbfa-btn primary', onclick: save }, icon('save'), 'ذخیره')
	);
	toastEl = h('div', { class: 'nbfa-toast', role: 'status', 'aria-live': 'polite' }, icon('check', 20), h('span', { class: 'nbfa-toast-t' }));
	add(app, [topEl, h('div', { class: 'nbfa-body' }, navEl, mainEl), barEl, toastEl]);
	renderAll();

	setInterval(function () {
		var el = topEl.querySelector('.js-rem'), r = remaining();
		if (el) el.textContent = r ? r + ' تا پایان' : 'جشنواره تمام شده';
	}, 1000);

	document.addEventListener('keydown', function (e) {
		if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S' || e.key === 'س')) { e.preventDefault(); if (isDirty()) save(); }
	});
	window.addEventListener('beforeunload', function (e) { if (isDirty()) { e.preventDefault(); e.returnValue = ''; } });
	window.addEventListener('hashchange', function () { var id = location.hash.replace('#', ''); if (id && id !== current) go(id); });
})();
