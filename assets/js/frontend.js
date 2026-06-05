/* WooCommerce Category Filter — Frontend scripts */
(function ($) {
	'use strict';

	$(function () {

		var $body = $(document.body);

		/* ===== Mobile toggle: open/close the collapsible dropdown ===== */
		$(document).on('click', '.wcf-filter .wcf-mobile-toggle', function (e) {
			e.preventDefault();
			e.stopPropagation();
			var $filter = $(this).closest('.wcf-filter');
			var isOpen  = $filter.toggleClass('is-open').hasClass('is-open');
			$(this).attr('aria-expanded', isOpen ? 'true' : 'false');
		});

		/* Close any open mobile dropdown when tapping outside of it. */
		$(document).on('click', function (e) {
			if ($(e.target).closest('.wcf-filter').length) {
				return;
			}
			$('.wcf-filter.is-open')
				.removeClass('is-open')
				.find('.wcf-mobile-toggle')
				.attr('aria-expanded', 'false');
		});

		/* Clean up the open state when resizing back up to desktop. */
		$(window).on('resize', function () {
			if (window.innerWidth > 768) {
				$('.wcf-filter.is-open')
					.removeClass('is-open')
					.find('.wcf-mobile-toggle')
					.attr('aria-expanded', 'false');
				$('.wcf-search.is-open').removeClass('is-open');
			}
		});


		/**
		 * Find the products container in the current theme.
		 * Tries the standard WooCommerce containers first.
		 */
		function findProductsContainer() {
			var $c = $('.woocommerce-products-wrapper, ul.products').first();
			if (!$c.length) {
				$c = $('.products').first();
			}
			return $c;
		}

		/* ===== Live product search ===== */
		var wcfSearchTimer = null;

		function wcfGoToSearch(term) {
			term = $.trim(term || '');
			if (!term) {
				return;
			}
			var base = WCF_DATA.home_url || '/';
			var sep  = base.indexOf('?') === -1 ? '?' : '&';
			window.location.href = base + sep + 's=' + encodeURIComponent(term) + '&post_type=product';
		}

		// Type to search — debounced AJAX, results render below.
		$(document).on('input', '.wcf-search .wcf-search-input', function () {
			var $search  = $(this).closest('.wcf-search');
			var $results = $search.find('.wcf-search-results');
			var term     = $.trim($(this).val());
			var min      = parseInt($search.attr('data-min'), 10) || 2;

			clearTimeout(wcfSearchTimer);

			if (term.length < min) {
				$results.removeClass('is-visible').empty();
				return;
			}

			wcfSearchTimer = setTimeout(function () {
				$search.addClass('is-loading');
				$.ajax({
					url: WCF_DATA.ajax_url,
					method: 'POST',
					data: {
						action: 'wcf_search_products',
						nonce:  WCF_DATA.nonce,
						term:   term,
						min:    min
					}
				}).done(function (resp) {
					if (resp && resp.success && resp.data && typeof resp.data.html === 'string') {
						if (resp.data.html) {
							$results.html(resp.data.html).addClass('is-visible');
						} else {
							$results.removeClass('is-visible').empty();
						}
					}
				}).always(function () {
					$search.removeClass('is-loading');
				});
			}, 300);
		});

		// Enter key submits a full product-search page.
		$(document).on('keydown', '.wcf-search .wcf-search-input', function (e) {
			if (e.which === 13 || e.key === 'Enter') {
				e.preventDefault();
				wcfGoToSearch($(this).val());
			}
		});

		// Search button: on mobile (collapsed) it opens the box; otherwise submits.
		$(document).on('click', '.wcf-search .wcf-search-btn', function (e) {
			e.preventDefault();
			e.stopPropagation();
			var $search = $(this).closest('.wcf-search');
			var $input  = $search.find('.wcf-search-input');
			var isMobile = window.innerWidth <= 768;

			if (isMobile && !$search.hasClass('is-open')) {
				$search.addClass('is-open');
				$input.trigger('focus');
				return;
			}

			var term = $.trim($input.val());
			if (term) {
				wcfGoToSearch(term);
			} else if (isMobile) {
				// Open but empty — tapping the icon again closes it.
				$search.removeClass('is-open');
			}
		});

		// Tapping outside closes the results (and the mobile search box).
		$(document).on('click', function (e) {
			if (!$(e.target).closest('.wcf-search').length) {
				$('.wcf-search').removeClass('is-open')
					.find('.wcf-search-results').removeClass('is-visible');
			}
		});


		$(document).on('change', '.wcf-filter select.wcf-dropdown', function () {
			var url = $(this).val();
			if (url) {
				window.location.href = url;
			}
		});

		/* ===== List / Button / Checkbox modes ===== */
		$(document).on('click', '.wcf-filter .wcf-link', function (e) {
			var $filter = $(this).closest('.wcf-filter');
			var isReload = $filter.data('reload') === 1 || $filter.attr('data-reload') === '1';
			// "Reload on filter" forces full page navigation, overriding AJAX.
			var isAjax  = ($filter.data('ajax') === 1 || $filter.attr('data-ajax') === '1') && !isReload;
			var isMulti = $filter.data('multi') === 1 || $filter.attr('data-multi') === '1';

			// If user just clicked the checkbox itself, let the change handler take it.
			if ($(e.target).is('input[type="checkbox"]')) {
				return;
			}

			if (isMulti) {
				e.preventDefault();
				var $cb = $(this).find('.wcf-checkbox');
				if ($cb.length) {
					$cb.prop('checked', !$cb.prop('checked')).trigger('change');
				} else {
					// Toggle active class manually in multi mode without checkbox.
					$(this).closest('.wcf-item').toggleClass('is-active');
					triggerFilter($filter);
				}
				return;
			}

			if (isAjax) {
				e.preventDefault();
				var slug = $(this).data('slug') || '';
				$filter.find('.wcf-item').removeClass('is-active');
				$(this).closest('.wcf-item').addClass('is-active');
				triggerFilter($filter, slug ? [slug] : []);
			}
			// otherwise: regular link navigation (browser handles it).
		});

		/* ===== Checkbox change in multi/checkbox mode ===== */
		$(document).on('change', '.wcf-filter .wcf-checkbox', function () {
			var $filter = $(this).closest('.wcf-filter');
			var $item   = $(this).closest('.wcf-item');
			$item.toggleClass('is-active', this.checked);
			triggerFilter($filter);
		});

		/**
		 * Run the AJAX filter with all currently-selected category slugs in the
		 * filter, OR navigate to the first selected URL if AJAX is disabled.
		 */
		function triggerFilter($filter, forcedSlugs) {
			var isReload = $filter.data('reload') === 1 || $filter.attr('data-reload') === '1';
			// "Reload on filter" forces full page navigation, overriding AJAX.
			var isAjax = ($filter.data('ajax') === 1 || $filter.attr('data-ajax') === '1') && !isReload;

			var slugs = forcedSlugs;
			if (!slugs) {
				slugs = [];
				$filter.find('.wcf-item.is-active').each(function () {
					var $link = $(this).find('> .wcf-link');
					var slug  = $link.data('slug');
					if (slug) {
						slugs.push(slug);
					}
				});
			}

			if (!isAjax) {
				// No AJAX: build URL and navigate.
				if (!slugs.length) {
					if (WCF_DATA.shop_url) {
						window.location.href = WCF_DATA.shop_url;
					}
				} else if (slugs.length === 1) {
					// Single slug: prefer the canonical term archive URL.
					var $link = $filter.find('.wcf-link[data-slug="' + slugs[0] + '"]').first();
					if ($link.length && $link.attr('href')) {
						window.location.href = $link.attr('href');
					} else {
						var sep = WCF_DATA.shop_url.indexOf('?') === -1 ? '?' : '&';
						window.location.href = WCF_DATA.shop_url + sep + 'product_cat=' + slugs.join(',');
					}
				} else {
					var sep2 = WCF_DATA.shop_url.indexOf('?') === -1 ? '?' : '&';
					window.location.href = WCF_DATA.shop_url + sep2 + 'product_cat=' + slugs.join(',');
				}
				return;
			}

			// AJAX path.
			var $products = findProductsContainer().parent();
			if (!$products.length) {
				return;
			}

			$filter.addClass('is-loading');

			$.ajax({
				url: WCF_DATA.ajax_url,
				method: 'POST',
				data: {
					action: 'wcf_filter_products',
					nonce:  WCF_DATA.nonce,
					slugs:  slugs.join(','),
					paged:  1
				}
			}).done(function (resp) {
				if (resp && resp.success && resp.data && typeof resp.data.html === 'string') {
					var $container = findProductsContainer();
					if ($container.length) {
						$container.replaceWith(resp.data.html);
					}
					// Update URL without reloading.
					try {
						var url = new URL(window.location.href);
						if (slugs.length) {
							url.searchParams.set('product_cat', slugs.join(','));
						} else {
							url.searchParams.delete('product_cat');
						}
						window.history.replaceState({}, '', url.toString());
					} catch (err) {
						// Older browsers without URL API — ignore.
					}
					$body.trigger('wcf:products_updated', [resp.data]);

					// Single-select on mobile: close the dropdown so the
					// refreshed products are visible. Multi-select stays open.
					var filterIsMulti = $filter.data('multi') === 1 || $filter.attr('data-multi') === '1';
					if (!filterIsMulti && $filter.hasClass('is-open')) {
						$filter.removeClass('is-open')
							.find('.wcf-mobile-toggle')
							.attr('aria-expanded', 'false');
					}
				}
			}).always(function () {
				$filter.removeClass('is-loading');
			});
		}
	});

})(jQuery);
