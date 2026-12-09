/*!
 * TAC Technical Gallery 2.0.0 – settings page live preview.
 */
(function ($) {
	'use strict';

	$(function () {
		var demo = document.getElementById('tac-tg-demo');
		if (!demo || !$.fn.wpColorPicker) {
			return;
		}
		var $fields = $('.tac-tg-color-field');
		var $presets = $('.tac-tg-preset');
		var plate = $('#tac-tg-plate-color');

		function value(input) {
			var v = String(input.val() || '').trim();
			return /^#([0-9a-f]{3}){1,2}$/i.test(v) ? v : (input.attr('data-default-color') || '');
		}

		function update() {
			$fields.each(function () {
				var input = $(this);
				demo.style.setProperty(input.attr('data-var'), value(input));
			});
			var current = value(plate).toUpperCase();
			$presets.each(function () {
				this.setAttribute('aria-pressed', String(this.getAttribute('data-color').toUpperCase() === current));
			});
		}

		$fields.wpColorPicker({
			change: function () { window.requestAnimationFrame(update); },
			clear: function () { window.requestAnimationFrame(update); }
		});
		$fields.on('input change', update);

		$presets.on('click', function () {
			plate.wpColorPicker('color', this.getAttribute('data-color'));
			update();
		});

		$('#tac-tg-swing').on('change', function () {
			demo.classList.toggle('tac-tg--sway', this.checked);
		});

		update();
	});
})(jQuery);
