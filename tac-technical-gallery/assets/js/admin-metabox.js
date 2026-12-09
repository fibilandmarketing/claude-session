/*!
 * TAC Technical Gallery 2.0.0 – product meta box.
 * Keeps an ordered list of { id, title } in the hidden field; saved with the product.
 */
(function ($) {
	'use strict';

	$(function () {
		var root = document.getElementById('tac-tg-admin');
		if (!root || !window.wp || !wp.media) {
			return;
		}

		var list = root.querySelector('.tac-ta-list');
		var field = root.querySelector('#tac-tg-data');
		var count = root.querySelector('.tac-ta-count');
		var empty = root.querySelector('.tac-ta-empty');
		var addBtn = root.querySelector('.tac-ta-add');
		var serial = 0;
		var rows;

		try {
			rows = JSON.parse(root.dataset.initial || '[]').map(function (r) {
				return { id: Number(r.id), title: r.title || '', thumb: r.thumb || '', key: ++serial };
			});
		} catch (err) {
			return; // Leave the stored value untouched.
		}

		function el(tag, cls, text) {
			var n = document.createElement(tag);
			if (cls) { n.className = cls; }
			if (text !== undefined) { n.textContent = text; }
			return n;
		}

		function sync() {
			field.value = JSON.stringify(rows.map(function (r) { return { id: r.id, title: r.title }; }));
			count.textContent = rows.length + ' تصویر';
			empty.hidden = rows.length > 0;
		}

		function button(text, cls, label, fn) {
			var b = el('button', 'button ' + cls, text);
			b.type = 'button';
			if (label) {
				b.setAttribute('aria-label', label);
				b.title = label;
			}
			b.addEventListener('click', fn);
			return b;
		}

		function focusRow(key, selector) {
			var row = list.querySelector('[data-key="' + key + '"]');
			var target = row && row.querySelector(selector);
			if (target) { target.focus(); }
		}

		function find(key) {
			for (var i = 0; i < rows.length; i++) {
				if (rows[i].key === key) { return i; }
			}
			return -1;
		}

		function move(key, delta) {
			var i = find(key);
			var j = i + delta;
			if (i < 0 || j < 0 || j >= rows.length) { return; }
			var tmp = rows[i];
			rows[i] = rows[j];
			rows[j] = tmp;
			render();
			focusRow(key, delta < 0 ? '.tac-ta-up' : '.tac-ta-down');
		}

		function fromAttachment(a) {
			var sizes = a.sizes || {};
			return {
				id: Number(a.id),
				thumb: (sizes.thumbnail && sizes.thumbnail.url) || (sizes.medium && sizes.medium.url) || a.url || ''
			};
		}

		function picker(row) {
			var frame = wp.media({
				title: row ? 'تغییر تصویر فنی' : 'انتخاب تصاویر فنی',
				button: { text: row ? 'انتخاب تصویر' : 'افزودن تصاویر' },
				library: { type: 'image' },
				multiple: !row
			});
			frame.on('select', function () {
				var selection = frame.state().get('selection').toJSON();
				if (row) {
					if (selection[0] && selection[0].id) { $.extend(row, fromAttachment(selection[0])); }
				} else {
					selection.forEach(function (a) {
						if (a.id) { rows.push($.extend(fromAttachment(a), { title: '', key: ++serial })); }
					});
				}
				render();
				if (row) {
					focusRow(row.key, '.tac-ta-change');
				} else if (rows.length) {
					focusRow(rows[rows.length - 1].key, 'input');
				}
			});
			frame.open();
		}

		function render() {
			list.textContent = '';
			rows.forEach(function (r, i) {
				var row = el('div', 'tac-ta-row');
				row.dataset.key = r.key;

				var handle = el('span', 'tac-ta-handle', '⠿');
				handle.title = 'برای تغییر ترتیب بکشید';
				handle.setAttribute('aria-hidden', 'true');
				row.appendChild(handle);

				var thumb = el('span', 'tac-ta-thumb');
				if (r.thumb) {
					var im = el('img');
					im.src = r.thumb;
					im.alt = '';
					im.loading = 'lazy';
					thumb.appendChild(im);
				} else {
					thumb.textContent = 'تصویر ناموجود';
				}
				row.appendChild(thumb);

				var fields = el('div', 'tac-ta-fields');
				var input = el('input');
				var label = el('label', '', 'عنوان تصویر ' + (i + 1));
				input.type = 'text';
				input.id = 'tac-ta-title-' + r.key;
				input.value = r.title || '';
				input.placeholder = 'مثلاً راهنمای سیم‌بندی';
				label.htmlFor = input.id;
				input.addEventListener('input', function () {
					r.title = input.value;
					sync();
				});
				fields.appendChild(label);
				fields.appendChild(input);
				row.appendChild(fields);

				var actions = el('div', 'tac-ta-actions');
				var up = button('↑', 'tac-ta-up', 'انتقال به بالا', function () { move(r.key, -1); });
				var down = button('↓', 'tac-ta-down', 'انتقال به پایین', function () { move(r.key, 1); });
				up.disabled = i === 0;
				down.disabled = i === rows.length - 1;
				actions.appendChild(up);
				actions.appendChild(down);
				actions.appendChild(button('تغییر', 'tac-ta-change', 'تغییر تصویر', function () { picker(r); }));
				actions.appendChild(button('حذف', 'tac-ta-remove', 'حذف تصویر از گالری', function () {
					rows = rows.filter(function (a) { return a.key !== r.key; });
					render();
					var next = rows[Math.min(i, rows.length - 1)];
					if (next) { focusRow(next.key, 'input'); } else { addBtn.focus(); }
				}));
				row.appendChild(actions);

				list.appendChild(row);
			});
			sync();
			if ($.fn.sortable && $(list).hasClass('ui-sortable')) {
				$(list).sortable('refresh');
			}
		}

		addBtn.addEventListener('click', function () { picker(null); });
		render();

		if ($.fn.sortable) {
			$(list).sortable({
				items: '.tac-ta-row',
				handle: '.tac-ta-handle',
				axis: 'y',
				placeholder: 'tac-ta-placeholder',
				forcePlaceholderSize: true,
				tolerance: 'pointer',
				update: function () {
					var map = {};
					rows.forEach(function (r) { map[String(r.key)] = r; });
					rows = Array.prototype.map.call(list.children, function (n) { return map[n.dataset.key]; }).filter(Boolean);
					render();
				}
			});
		}
	});
})(jQuery);
