/* WooCommerce Category Filter — Admin scripts */
(function ($) {
	'use strict';

	$(function () {

		/* ---------- Tabs ---------- */
		$('.wcf-tab').on('click', function (e) {
			e.preventDefault();
			var tab = $(this).data('tab');
			$('.wcf-tab').removeClass('active');
			$(this).addClass('active');
			$('.wcf-panel').removeClass('active');
			$('.wcf-panel[data-panel="' + tab + '"]').addClass('active');
		});

		/* ---------- Color picker ---------- */
		if ($.fn.wpColorPicker) {
			$('.wcf-color-picker').wpColorPicker({
				change: function () {
					// Debounced preview update.
					clearTimeout(window._wcfPreviewTimer);
					window._wcfPreviewTimer = setTimeout(updatePreview, 120);
				},
				clear: updatePreview
			});
		}

		/* ---------- Number + Range two-way sync ---------- */
		$('.wcf-range').on('input change', function () {
			var $r = $(this);
			var $n = $('#' + $r.data('for'));
			$n.val($r.val()).trigger('input');
		});
		$('.wcf-field-number .wcf-input').on('input change', function () {
			var $n = $(this);
			var $r = $('.wcf-range[data-for="' + $n.attr('id') + '"]');
			$r.val($n.val());
			updatePreview();
		});

		/* ---------- Any input changes -> update preview ---------- */
		$('#wcf-form').on('change input', 'select, input[type=text], input[type=number], input[type=checkbox], textarea', function () {
			updatePreview();
		});

		/* ---------- Reset button ---------- */
		$('#wcf-reset-defaults').on('click', function (e) {
			e.preventDefault();
			if (!window.confirm(
				'Reset all design settings to their defaults? Your current values will be lost when you save.'
			)) {
				return;
			}
			// Visually reset all form controls back to their default attribute values.
			$('#wcf-form input[type="text"], #wcf-form input[type="number"], #wcf-form textarea').each(function () {
				this.value = this.defaultValue;
			});
			$('#wcf-form input[type="checkbox"]').each(function () {
				this.checked = this.defaultChecked;
			});
			$('#wcf-form select').each(function () {
				$(this).find('option').each(function () {
					this.selected = this.defaultSelected;
				});
			});
			$('.wcf-color-picker').each(function () {
				var def = $(this).data('default-color');
				$(this).wpColorPicker('color', def);
			});
			updatePreview();
		});

		/* ---------- Build CSS in the browser from current form values ---------- */
		function updatePreview() {
			var v = collectValues();

			var shadowMap = {
				none:   'none',
				soft:   '0 1px 3px rgba(0,0,0,0.05), 0 1px 2px rgba(0,0,0,0.04)',
				medium: '0 4px 6px rgba(0,0,0,0.07), 0 2px 4px rgba(0,0,0,0.05)',
				strong: '0 10px 25px rgba(0,0,0,0.1), 0 4px 10px rgba(0,0,0,0.05)'
			};
			var fontMap = {
				inherit: 'inherit',
				system:  '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
				serif:   'Georgia, "Times New Roman", serif',
				mono:    '"SF Mono", Monaco, Consolas, monospace'
			};

			var animate = (v.enable_animation === 'yes')
				? 'all ' + v.animation_speed + 'ms ease'
				: 'none';
			var titleBB = (v.title_border_below === 'yes')
				? ('1px solid ' + v.title_border_color)
				: 'none';
			var titlePB = (v.title_border_below === 'yes') ? '12px' : '0';

			var css = '';
			css += '.wcf-filter{'
				+ 'background:' + v.container_bg + ';'
				+ 'border:' + v.container_border_width + 'px solid ' + v.container_border_color + ';'
				+ 'border-radius:' + v.container_border_radius + 'px;'
				+ 'padding:' + v.container_padding + 'px;'
				+ 'box-shadow:' + (shadowMap[v.container_shadow] || 'none') + ';'
				+ '}';

			css += '.wcf-filter .wcf-title{'
				+ 'color:' + v.title_color + ';'
				+ 'font-size:' + v.title_font_size + 'px;'
				+ 'font-weight:' + v.title_font_weight + ';'
				+ 'text-transform:' + v.title_text_transform + ';'
				+ 'text-align:' + v.title_align + ';'
				+ 'margin:0 0 ' + v.title_margin_bottom + 'px;'
				+ 'padding-bottom:' + titlePB + ';'
				+ 'border-bottom:' + titleBB + ';'
				+ '}';

			css += '.wcf-filter .wcf-list{list-style:none;margin:0;padding:0;}';
			css += '.wcf-filter .wcf-item{margin:' + v.item_margin + 'px 0;}';

			css += '.wcf-filter .wcf-link{'
				+ 'display:flex;align-items:center;justify-content:space-between;gap:8px;'
				+ 'color:' + v.item_text_color + ';'
				+ 'background:' + v.item_bg_color + ';'
				+ 'font-size:' + v.item_font_size + 'px;'
				+ 'font-weight:' + v.item_font_weight + ';'
				+ 'font-family:' + (fontMap[v.item_font_family] || 'inherit') + ';'
				+ 'padding:' + v.item_padding_v + 'px ' + v.item_padding_h + 'px;'
				+ 'border-radius:' + v.item_border_radius + 'px;'
				+ 'text-align:' + v.item_text_align + ';'
				+ 'text-decoration:none;cursor:pointer;'
				+ 'transition:' + animate + ';'
				+ '}';

			css += '.wcf-filter .wcf-link:hover{'
				+ 'color:' + v.hover_text_color + ';'
				+ 'background:' + v.hover_bg_color + ';'
				+ '}';

			css += '.wcf-filter .wcf-item.is-active > .wcf-link{'
				+ 'color:' + v.active_text_color + ';'
				+ 'background:' + v.active_bg_color + ';'
				+ 'font-weight:' + v.active_font_weight + ';'
				+ '}';

			css += '.wcf-filter .wcf-count{'
				+ 'color:' + v.count_text_color + ';'
				+ 'background:' + v.count_bg_color + ';'
				+ 'font-size:' + v.count_font_size + 'px;'
				+ 'padding:' + v.count_padding + 'px ' + v.count_padding + 'px;'
				+ 'border-radius:' + v.count_radius + 'px;'
				+ 'min-width:1.6em;text-align:center;line-height:1;'
				+ '}';

			css += '.wcf-filter select.wcf-dropdown{'
				+ 'width:100%;color:' + v.item_text_color + ';background:' + v.item_bg_color + ';'
				+ 'font-size:' + v.item_font_size + 'px;'
				+ 'padding:' + v.item_padding_v + 'px ' + v.item_padding_h + 'px;'
				+ 'border:1px solid ' + v.container_border_color + ';'
				+ 'border-radius:' + v.item_border_radius + 'px;'
				+ '}';

			css += '.wcf-filter.wcf-mode-buttons .wcf-list{display:flex;flex-wrap:wrap;gap:' + v.item_margin + 'px;}';
			css += '.wcf-filter.wcf-mode-buttons .wcf-item{margin:0;}';
			css += '.wcf-filter.wcf-mode-checkbox .wcf-link{justify-content:flex-start;}';
			css += '.wcf-filter.wcf-mode-checkbox .wcf-checkbox{margin-right:8px;}';

			// Append user custom CSS.
			if (v.custom_css) {
				css += '\n' + v.custom_css;
			}

			$('#wcf-preview-style').text(css);

			// Update preview title text live.
			$('.wcf-preview-stage .wcf-title').text(v.title || '');
		}

		/**
		 * Read all form field values into a flat object keyed by setting name.
		 */
		function collectValues() {
			var v = {};
			$('#wcf-form').find('input, select, textarea').each(function () {
				var name = this.name || '';
				// Extract the key inside wcf_settings[<key>]
				var m = name.match(/\[([^\]]+)\]/);
				if (!m) {
					return;
				}
				var key = m[1];
				if (this.type === 'checkbox') {
					// Checkboxes with a hidden "no" sibling work because the visible
					// checkbox writes "yes" only when checked, otherwise the hidden field
					// supplies "no".
					if (this.checked) {
						v[key] = this.value;
					} else if (!(key in v)) {
						v[key] = 'no';
					}
				} else if (this.type === 'radio') {
					if (this.checked) {
						v[key] = this.value;
					}
				} else {
					v[key] = this.value;
				}
			});
			return v;
		}

		// Initial draw on load.
		updatePreview();
	});

})(jQuery);
