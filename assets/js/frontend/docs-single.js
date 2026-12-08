(function ($) {
	'use strict';

	$(document).ready(function () {
		const applyFadeGradient = () => {
			/**
			 * Match Fade gradient Shadow color
			 * Used it for the fade gradient shadow on the Read More button
			 * @type {string}
			 */
			const docArea = document.querySelector('.doc_documentation_area');
			if (!docArea) {
				return;
			}
			let bgColor = window
				.getComputedStyle(docArea, null)
				.getPropertyValue('background-color'),
				bgColorRGBA = bgColor ? bgColor.replace(')', ', 0)').replace('rgb', 'rgba') : '';

			if (bgColor) {
				$('.fadeGradient').css(
					'background',
					'-webkit-linear-gradient(bottom, ' +
					bgColor +
					' 15%, ' +
					bgColorRGBA +
					' 100%)'
				);
			}
		}

		// Apply fade gradient initially
		applyFadeGradient();

		/**
		 * Watch for body background-color changes and reapply fade gradient
		 * This handles dark/light mode switches and any other background color changes
		 */
		(function () {
			let lastBgColor = window.getComputedStyle(document.body, null).getPropertyValue('background-color');

			// Create a MutationObserver to watch for changes on the body element
			const observer = new MutationObserver(function (mutations) {
				// Get the current background color
				const currentBgColor = window.getComputedStyle(document.body, null).getPropertyValue('background-color');

				// Only call applyFadeGradient if the background color actually changed
				if (currentBgColor !== lastBgColor) {
					lastBgColor = currentBgColor;
					applyFadeGradient();
				}
			});

			// Start observing the body element for attribute and style changes
			observer.observe(document.body, {
				attributes: true,        // Watch for attribute changes (like class changes)
				attributeFilter: ['class', 'style'], // Only watch class and style attributes
				childList: false,        // Don't watch for child additions/removals
				subtree: false          // Don't watch descendants
			});
		})();

		/**
		 * Social Share options
		 * Copy the current page link to clipboard
		 */
		if ($('.share-this-doc').length) {
			$('.share-this-doc').on('click', function (e) {
				e.preventDefault();
				let success_message = $(this).data('success-message');
				let $temp = $('<input>');
				$('body').append($temp);
				$temp.val($(location).attr('href')).select();
				document.execCommand('copy');
				$temp.remove();

				setTimeout(function () {
					$('.ezd-link-copied-wrap')
						.text(success_message)
						.addClass('copied');
				}, 500);

				setTimeout(function () {
					$('.ezd-link-copied-wrap').removeClass('copied');
				}, 3500);
			});
		}

		$('.ezd-link-copied-wrap').click(function () {
			$(this).removeClass('copied');
		});

		$.fn.ezd_social_popup = function (
			e,
			intWidth,
			intHeight,
			strResize,
			blnResize
		) {
			// Prevent default anchor event
			e.preventDefault();

			// Set values for window
			intWidth = intWidth || '500';
			intHeight = intHeight || '400';
			strResize = blnResize ? 'yes' : 'no';

			// Set title and open popup with focus on it
			var strTitle =
				typeof this.attr('title') !== 'undefined'
					? this.attr('title')
					: 'Social Share',
				strParam =
					'width=' +
					intWidth +
					',height=' +
					intHeight +
					',resizable=' +
					strResize,
				objWindow = window
					.open(this.attr('href'), strTitle, strParam)
					.focus();
		};
		$('.social-links a:not(:first)').on('click', function (e) {
			$(this).ezd_social_popup(e);
		});

		// Add scroll spy attributes to body
		$('body').attr({
			// 'data-bs-spy': 'scroll',
			'data-bs-target': '#eazydocs-toc',
		});

		// Sanitize URL hash on page load
		if (window.location.hash) {
			try {
				// Decode the percent-encoded hash
				const decoded = decodeURIComponent(window.location.hash.substring(1));
				const safe = decoded.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^\w\-]/g, '');

				// If sanitized differs, rewrite it before any plugin runs
				if (safe && safe !== window.location.hash.substring(1)) {
					// Update the URL fragment instantly (no reload)
					history.replaceState(null, '', '#' + safe);
				}
			} catch (e) {
				console.warn('Invalid hash encoding:', e);
			}
		}

		/**
		 * Calculate vertical offset needed so anchor targets clear a fixed WP admin bar.
		 *
		 * @return {number} Pixel offset from top of viewport.
		 */
		function ezdGetScrollOffset() {
			const adminBar = document.getElementById('wpadminbar');
			let adminBarHeight = 0;
			if (adminBar && window.getComputedStyle(adminBar).position === 'fixed') {
				adminBarHeight = adminBar.getBoundingClientRect().height || 0;
			}
			return adminBarHeight + 12;
		}

		/**
		 * Smoothly scroll to a target element while avoiding CSS scroll-behavior conflicts.
		 *
		 * @param {HTMLElement} targetEl Target DOM element.
		 * @param {boolean} instant Whether to jump immediately instead of smooth scrolling.
		 */
		function ezdScrollToElement(targetEl, instant) {
			if (!targetEl) {
				return;
			}
			const targetTop = Math.max(0, $(targetEl).offset().top - ezdGetScrollOffset());
			const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
			window.scrollTo({
				top: targetTop,
				behavior: (instant || prefersReducedMotion) ? 'auto' : 'smooth',
			});
		}

		/**
		 * Make the Titles clickable with anchor js
		 * If no selector is provided, it falls back to a default selector of:
		 * 'h2, h3, h4, h5, h6'
		*/
		const ezdHeadingSelector = '.doc-scrollable h2, .doc-scrollable h3, .doc-scrollable h4';
		function ezdSetupHeadingAnchors() {
			const $headings = $(ezdHeadingSelector);
			$headings.each(function () {
				// Preserve existing IDs (from Gutenberg HTML anchors or Toc.init) so TOC hrefs never drift.
				if (this.id) {
					return;
				}
				if (window.Toc && window.Toc.helpers && typeof window.Toc.helpers.generateAnchor === 'function') {
					window.Toc.helpers.generateAnchor(this);
					return;
				}
				const text = $(this).text();
				const base = text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9\s\-_\/]/g, '').trim().replace(/\s+/g, '-').replace(/-+/g, '-').replace(/^-+|-+$/g, '') || this.tagName.toLowerCase();
				let candidate = base;
				let counter = 1;
				while (document.getElementById(candidate)) {
					candidate = base + '-' + counter;
					counter++;
				}
				$(this).attr('id', candidate);
			});
			$headings.find('.anchorjs-link').remove();
			anchors.add(ezdHeadingSelector);
		}

		window.ezd_heading_anchors = ezdSetupHeadingAnchors;
		ezdSetupHeadingAnchors();

		// Anchor JS scroll — use getElementById so IDs with / or _ don't break jQuery CSS selectors
		var urlHash = window.location.href.split('#')[1];
		if (urlHash) {
			try {
				var hashTarget = document.getElementById(decodeURIComponent(urlHash));
				if (hashTarget) {
					ezdScrollToElement(hashTarget, true);
				}
			} catch (e) {
				// Ignore malformed URL hash encoding.
			}
		}

		/**
		 * Feedback Contact Form Ajax Handler
		 */
		$('form#edocs-contact-form').on('submit', function (e) {
			e.preventDefault();
			let that = $(this),
				url = that.attr('action'),
				type = that.attr('method');
			let name = $('#name').val();
			let email = $('#email').val();
			let subject = $('#subject').val();
			let doc_id = $('#doc_id').val();
			let message = $('#massage').val();

			if (nameDisallowedCharacters(name)) {
				$('.form-name-field').append('<span class="ezd-input-warning-text">Special characters not allowed</span>');
				$('.ezd-input-warning-text:not(:last)').remove();
				// remove the error message after 3 seconds
				setTimeout(function () {
					$('.ezd-input-warning-text').remove();
				}, 3000);

			} else if (emailDisallowedCharacters(email)) {
				$('.form-email-field').append('<span class="ezd-input-warning-text">Invalid email format.</span>');
				$('.ezd-input-warning-text:not(:last)').remove();
				// remove the error message after 3 seconds
				setTimeout(function () {
					$('.ezd-input-warning-text').remove();
				}, 3000);

			} else {

				$.ajax({
					url: eazydocs_local_object.ajaxurl,
					type: 'post',
					dataType: 'json',
					data: {
						action: 'eazydocs_feedback_email',
						name: name,
						email: email,
						subject: subject,
						doc_id: doc_id,
						message: message,
						security: eazydocs_local_object.nonce,
					},
					beforeSend: function () {
						$('.eazydocs-form-result').html(
							'<div class="spinner-border spinner-border-sm" role="status">\n' +
							'<span class="visually-hidden">Loading...</span>\n' +
							'</div>'
						);
					},
					success: function (response) {
						if (response.success) {
							$('.eazydocs-form-result').html(response.data);
						} else {
							$('.eazydocs-form-result').html('Something went wrong.');
						}
						setTimeout(function () {
							$('.eazydocs-form-result').html('');
						}, 3000);
					},

					error: function () {
						$('.eazydocs-form-result').html(
							'Oops! Something wrong, try again!'
						);
					},
				});
				$('form#edocs-contact-form')[0].reset();
			}

			// Check for disallowed characters in the name field
			function nameDisallowedCharacters(str) {
				// Regular expression to check for disallowed characters
				var pattern = /[#$%^&*()+={}\[\];:'",<>\/?@]/;
				return pattern.test(str);
			}

			// Check for disallowed characters in the email field
			function emailDisallowedCharacters(email) {
				// Regular expression to check for disallowed characters
				var mailPattern = /[#$%^&*()+={}\[\];:'",<>\/?]/;
				// Check if there is more than one "@" symbol
				var atSymbolCount = (email.match(/@/g) || []).length;
				return atSymbolCount !== 1 || mailPattern.test(email);
			}
		});

		/**
		 * Feedback voting Handler
		 */
		$(document).on('click', '.vote-link-wrap a.h_btn', function (e) {
			e.preventDefault();
			let self = $(this);
			$.ajax({
				url: eazydocs_local_object.ajaxurl,
				method: 'post',
				data: {
					action: 'eazydocs_handle_feedback',
					post_id: self.data('id'),
					type: self.data('type'),
					security: eazydocs_local_object.nonce,
				},
				beforeSend: function () {
					$('.eazydocs-feedback-wrap .vote-link-wrap').html(
						'<div class="spinner-border spinner-border-sm" role="status">\n' +
						'  <span class="visually-hidden">Loading...</span>\n' +
						'</div>'
					);
				},
				success: function (response) {
					$('.eazydocs-feedback-wrap').html(response.data);
				},
				error: function () {
					console.log('Oops! Something wrong, try again!');
				},
			});
		});

		/**
		 * Expand and collapse the sidebar menu on clicking on the arrow icon
		 */
		if ($('.nav-sidebar > li').hasClass('active')) {
			$('.nav-sidebar > li.active').find('ul').slideDown(700);
		}

		// Handle click event for all .icon elements inside .nav-sidebar
		$('.nav-sidebar').on('click', '.doc-link .icon', function (e) {
			// Prevent default action
			e.preventDefault();

			// Find the closest parent li element and toggle its active class
			let parentLi = $(this).closest('li.nav-item');
			parentLi.toggleClass('active');

			// Toggle the display of the immediate child ul element
			parentLi.children('ul.dropdown_nav').toggle(300);

			// Hide sibling submenus
			parentLi.siblings().find('ul.dropdown_nav').hide(300);
			parentLi.siblings().removeClass('active');
		});

		/**
		 * Print doc
		 *
		 * Builds a clean, self-contained printout via printThis: sets a proper
		 * document title (so "Save as PDF" yields a meaningful filename), prepends
		 * a source header (title + URL + date), shows a busy state on the button,
		 * and guards against repeat clicks spawning multiple print dialogs.
		 */
		let ezdIsPrinting = false;

		// HTML-escape helper to keep injected title/URL safe.
		function ezdEscapeHtml(value) {
			return $('<div>').text(value == null ? '' : value).html();
		}

		$('.pageSideSection .print').on('click', function (e) {
			e.preventDefault();

			if (ezdIsPrinting) {
				return;
			}

			const $btn = $(this);
			const $content = $(
				'.doc-middle-content .doc-post-content, body.single-onepage-docs .documentation_info'
			);

			if (!$content.length) {
				return;
			}

			// Prefer the doc heading for the title; fall back to the page title.
			const docTitle = ($content.find('h1').first().text() || document.title || '').trim();
			const printDate = new Date().toLocaleDateString(undefined, {
				year: 'numeric',
				month: 'long',
				day: 'numeric',
			});

			const printHeader =
				'<div class="ezd-print-header">' +
				'<span class="ezd-print-header__title">' + ezdEscapeHtml(docTitle) + '</span>' +
				'<span class="ezd-print-header__meta">' +
				'<span class="ezd-print-header__url">' + ezdEscapeHtml(window.location.href) + '</span>' +
				'<span class="ezd-print-header__date">' + ezdEscapeHtml(printDate) + '</span>' +
				'</span>' +
				'</div>';

			ezdIsPrinting = true;
			$btn.addClass('is-printing').attr('aria-busy', 'true');

			function ezdRestorePrintButton() {
				ezdIsPrinting = false;
				$btn.removeClass('is-printing').removeAttr('aria-busy');
			}

			// Append the plugin version so the print stylesheet busts cache on release.
			const printCssVer = eazydocs_local_object.EZD_VERSION
				? '?ver=' + encodeURIComponent(eazydocs_local_object.EZD_VERSION)
				: '';

			$content.printThis({
				loadCSS: eazydocs_local_object.EZD_STYLES + 'print.css' + printCssVer,
				pageTitle: docTitle,
				header: printHeader,
				afterPrint: ezdRestorePrintButton,
			});

			// Safety net if afterPrint never fires (e.g. dialog dismissed instantly).
			setTimeout(ezdRestorePrintButton, 5000);
		});

		/**
		 * ============================
		 * Navbar Show / Hide Script
		 * ============================
		 * This script handles dynamic adjustments of the navbar's top margin based on user interactions:
		 * - Clicking internal page anchor links (.doc_menu and .ezd-note-indicator)
		 * - Clicking outside the anchor links
		 * - Scrolling the page
		 * ============================
		 */

		// Function to handle navbar margin adjustments
		function ezdSetNavbarMarginTop(active) {
			let $fixedNav = $('.navbar.navbar_fixed');
			if (!$fixedNav.length) {
				return;
			}
			let height = $fixedNav.outerHeight(); // Get navbar height
			let adminBarOffset = $('body').hasClass('admin-bar') ? 32 : 0; // Check for admin bar
			let marginTop = active ? `-${height}px` : `${adminBarOffset}px`;

			// Apply the appropriate margin and toggle active class
			$fixedNav.toggleClass('doc_menu_active', active).css('margin-top', marginTop);
		}

		/**
		 * Delegated click handler for internal TOC & footnote navigation.
		 * Resolves targets directly by ID from href so h1-h6, duplicate titles,
		 * custom HTML anchors, footnotes, and AJAX-loaded docs all work reliably.
		 */
		$(document).on('click', '.doc_menu a[href^="#"]:not([href="#"]), .ezd-note-indicator', function (event) {
			const href = $(this).attr('href');
			if (!href || href.length < 2) {
				return;
			}

			let targetId = href.slice(1);
			try {
				targetId = decodeURIComponent(targetId);
			} catch (e) {
				// Keep raw fragment if URI decoding fails.
			}

			const targetEl = targetId ? document.getElementById(targetId) : null;
			event.preventDefault();

			if (!targetEl) {
				return;
			}

			ezdSetNavbarMarginTop(true);

			if (window.history && typeof window.history.replaceState === 'function') {
				window.history.replaceState(null, '', href);
			}

			ezdScrollToElement(targetEl, false);
		});

		/**
		 * Handle scroll events
		 * Reset navbar margin when scrolled near the top.
		 */
		// Look the navbar up per event only when it could exist; skip entirely
		// when the theme has no fixed navbar (was a DOM query on every scroll).
		if ($('.navbar').length) {
			$(window).on('scroll', function () {
				var $fixedNav = $('.navbar.navbar_fixed');
				if ($fixedNav.length && $(this).scrollTop() <= $fixedNav.outerHeight()) {
					ezdSetNavbarMarginTop(false);
				}
			});
		}

		/**
		 * ============================
		 * End of Navbar Show / Hide Script
		 * ============================
		 */

		// Ensure sidebars are sticky and toggle logic works properly
		if ($('.doc_documentation_area').length > 0) {
			var leftOpen = false;
			var rightOpen = false;

			// Right sidebar toggle
			$(document).on('click', '#mobile-right-toggle, .doc_rightsidebar.opened .doc_menu a', function (e) {
				e.preventDefault();
				e.stopPropagation();
				if (leftOpen) closeLeftSidebar();

				if (!rightOpen) {
					$('.doc_documentation_area').addClass('overlay');
					$('.doc_rightsidebar').addClass('opened').animate({ right: '0px' }, 100);
					rightOpen = true;
				} else {
					closeRightSidebar();
				}
			});

			// Left sidebar toggle
			$(document).on('click', '#mobile-left-toggle', function (e) {
				e.preventDefault();
				e.stopPropagation();
				if (rightOpen) closeRightSidebar();

				if (!leftOpen) {
					$('.doc_documentation_area').addClass('overlay');
					$('.left-column .doc_left_sidebarlist')
						.addClass('opened')
						.animate({ left: '0px' }, 300);
					leftOpen = true;
				} else {
					closeLeftSidebar();
				}
			});

			// Close sidebars when clicking outside
			$(document).on('click', function (e) {
				if (
					!$(e.target).closest('.doc_rightsidebar, .doc_rightsidebar.opened .doc_menu a, .left-column, #mobile-right-toggle, #mobile-left-toggle').length
				) {
					if (leftOpen) closeLeftSidebar();
					if (rightOpen) closeRightSidebar();
				}
			});

			function closeLeftSidebar() {
				var screenWidth = $(window).width(); // Get current window width
				var animationDistance = (screenWidth < 360) ? '-280px' : '-330px'; // Set distance based on screen width

				$('.doc_documentation_area').removeClass('overlay');
				$('.left-column .doc_left_sidebarlist')
					.removeClass('opened')
					.animate({ left: animationDistance }, 300);

				leftOpen = false;
			}

			function closeRightSidebar() {
				$('.doc_documentation_area').removeClass('overlay');
				$('.doc_rightsidebar').removeClass('opened').animate({ right: '-290px' }, 100);
				rightOpen = false;
			}
		}

		// Mobile menu on the Doc single page
		$(document).on('click', '.single-docs .mobile_menu_btn', function () {
			$('body').removeClass('menu-is-closed').addClass('menu-is-opened');
		});

		$(document).on('click', '.single-docs .close_nav', function (e) {
			if ($('.side_menu').hasClass('menu-opened')) {
				$('.side_menu').removeClass('menu-opened');
				$('body').removeClass('menu-is-opened');
			} else {
				$('.side_menu').addClass('menu-opened');
			}
		});

		/**
		 * Filter doc menu items on the left sidebar
		 **/
		if ($('#doc_filter').length) {
			$('#doc_filter').keyup(function () {
				var value = $(this).val().toLowerCase();
				$('.nav-sidebar .page_item').each(function () {
					var lcval = $(this).text().toLowerCase();
					if (lcval.indexOf(value) > -1) {
						$(this).show(500);
					} else {
						$(this).hide(500);
					}
					if (value.length > 0) {
						$('.left-sidebar-results')
							.find('li')
							.addClass('active');
						$('.left-sidebar-results').find('li > ul').show(500);
					} else {
						$('.left-sidebar-results')
							.find('li')
							.removeClass('active');
						$('.left-sidebar-results').find('li > ul').hide(500);
					}
				});
			});

			document
				.getElementById('doc_filter')
				.addEventListener('search', function (event) {
					$('.nav-sidebar .page_item').show(300);
					$('.left-sidebar-results').find('li').removeClass('active');
					$('.left-sidebar-results').find('li > ul').hide(500);
				});
		}

		/**
		 * Collapse left sidebar
		 **/
		function docLeftSidebarToggle() {
			let left_column = $('.doc_mobile_menu');
			let middle_column = $('.doc-middle-content');
			$(document).on(
				'click',
				'.left-sidebar-toggle .left-arrow',
				function () {
					$('.doc_mobile_menu').hide(500);

					if (middle_column.hasClass('ezd-xl-col-7')) {
						$('.doc-middle-content')
							.removeClass('ezd-xl-col-7')
							.addClass('ezd-xl-col-10 ezd-col-extended');
					} else if (middle_column.hasClass('ezd-xl-col-8')) {
						$('.doc-middle-content')
							.removeClass('ezd-xl-col-8')
							.addClass('ezd-xl-col-10');
					}

					$('.left-sidebar-toggle .left-arrow').hide(500);
					$('.left-sidebar-toggle .right-arrow').show(500);
				}
			);

			$(document).on(
				'click',
				'.left-sidebar-toggle .right-arrow',
				function () {
					$('.doc_mobile_menu').show(500);

					if (middle_column.hasClass('ezd-xl-col-10')) {
						$('.doc-middle-content')
							.removeClass('ezd-xl-col-10 ezd-col-extended')
							.addClass('ezd-xl-col-7');
					} else if (middle_column.hasClass('ezd-xl-col-8')) {
						$('.doc-middle-content')
							.removeClass('ezd-xl-col-10 ezd-col-extended')
							.addClass('ezd-xl-col-8');
					}

					$('.left-sidebar-toggle .left-arrow').show(500);
					$('.left-sidebar-toggle .right-arrow').hide(500);
				}
			);
		}

		docLeftSidebarToggle();

		//  page scroll
		function bodyFixed() {
			let windowWidth = $(window).width();
			let middle_column = $('.doc-middle-content');

			if ($('#sticky_doc').length) {
				if (windowWidth > 576) {
					let tops = $('#sticky_doc');
					let leftOffset = tops.offset().top;

					$(window).on('scroll', function () {
						let scroll = $(window).scrollTop();
						if (scroll >= leftOffset) {
							tops.addClass('body_fixed');
						} else {
							tops.removeClass('body_fixed');
						}
					});
				}
			}
		}

		bodyFixed();

		// TOC area
		function bodyFixed2() {
			var windowWidth = $(window).width();

			if ($('#sticky_doc2').length) {
				if (windowWidth > 576) {
					var tops = $('#sticky_doc2');
					var topOffset = tops.offset().top;
					var blogForm = $('.blog_comment_box');
					var blogFormTop = blogForm.length ? blogForm.offset().top - 300 : 0;

					$(window).on('scroll', function () {
						var scrolls = $(window).scrollTop();
						if (scrolls >= topOffset) {
							tops.addClass('stick');
						} else {
							tops.removeClass('stick');
						}
					});

					var $hackers = $('#hackers');
					var hackersPaddingActive = false;

					$('a[href="#hackers"]').click(function () {
						$hackers.css('padding-top', '100px');
						hackersPaddingActive = true;
					});

					$(window).on('scroll', function () {
						if (!hackersPaddingActive) {
							return;
						}
						var hackersOffset = $hackers.offset().top;
						var scrolls = $(window).scrollTop();
						if (scrolls < hackersOffset) {
							$hackers.css('padding-top', '0px');
							hackersPaddingActive = false;
						}
					});
				}
			}
		}

		bodyFixed2();

		function tocSidebarScrollHeight() {
			var leftSidebarScrollElement = $('.doc_left_sidebarlist  .ezd-scroll');
			if (leftSidebarScrollElement.length) {
				var leftSidebarScrollOffset = leftSidebarScrollElement.position().top;
				var maxHeightLeftSidebar = `calc(100vh - ${leftSidebarScrollOffset}px)`;
				leftSidebarScrollElement.css('max-height', maxHeightLeftSidebar);
			}

			var rightSidebarScrollElement = $('.single-docs .doc_rightsidebar .toc_right');
			if (rightSidebarScrollElement.length) {
				var rightSidebarScrollOffset = rightSidebarScrollElement.position().top;
				var maxHeightRightSidebar = `calc(100vh - ${rightSidebarScrollOffset + 70}px)`;
				rightSidebarScrollElement.css('max-height', maxHeightRightSidebar);
			}
		}
		tocSidebarScrollHeight();

		/*  Menu Click js  */
		if ($('.submenu').length) {
			$('.submenu > .dropdown-toggle').click(function () {
				var location = $(this).attr('href');
				window.location.href = location;
				return false;
			});
		}

		/*------------ Cookie functions and color js ------------*/
		function createCookie(name, value, days) {
			var expires = '';
			if (days) {
				var date = new Date();
				date.setTime(date.getTime() + days * 24 * 60 * 60 * 1000);
				expires = '; expires=' + date.toUTCString();
			}
			document.cookie = name + '=' + value + expires + '; path=/';
		}

		function readCookie(name) {
			var nameEQ = name + '=';
			var ca = document.cookie.split(';');
			for (var i = 0; i < ca.length; i++) {
				var c = ca[i];
				while (c.charAt(0) == ' ') c = c.substring(1, c.length);
				if (c.indexOf(nameEQ) == 0)
					return c.substring(nameEQ.length, c.length);
			}
			return null;
		}

		function eraseCookie(name) {
			createCookie(name, '', -1);
		}

		/**
		 * Dark mode switcher.
		 *
		 * The server already paints the correct theme before this runs (the
		 * `body_dark` class is added server-side from the cookie / admin default,
		 * and the first-visit "follow system" case is handled by an inline script
		 * on wp_body_open). So here we only mirror that state onto the toggle UI,
		 * persist the visitor's choice on change, and — while no explicit choice
		 * exists and the default is "follow system" — track live OS changes.
		 * Keeping the body class as the single source of truth removes the old
		 * flicker and the competing active-state logic.
		 */
		if (eazydocs_local_object.ezd_dark_switcher === '1') {
			var $darkSwitch = $('#ezd_dark_switch');

			function syncDarkUI(isDark) {
				$darkSwitch.prop('checked', isDark);
				$('.light-mode').toggleClass('active', !isDark);
				$('.dark-mode').toggleClass('active', isDark);
			}

			function setDarkMode(isDark) {
				$('body').toggleClass('body_dark', isDark);
				syncDarkUI(isDark);
			}

			// Reflect whatever the server decided.
			syncDarkUI($('body').hasClass('body_dark'));

			$darkSwitch.on('change', function () {
				var isDark = $(this).is(':checked');
				setDarkMode(isDark);
				createCookie('body_dark', isDark ? 'true' : 'false', 999);
			});

			// Live-follow the OS preference until the visitor makes a choice.
			if (
				window.matchMedia &&
				readCookie('body_dark') === null &&
				eazydocs_local_object.ezd_dark_default === 'system'
			) {
				var darkScheme = window.matchMedia('(prefers-color-scheme: dark)');
				var onSchemeChange = function (e) {
					if (readCookie('body_dark') !== null) return; // a choice was made meanwhile
					setDarkMode(e.matches);
				};
				if (darkScheme.addEventListener) {
					darkScheme.addEventListener('change', onSchemeChange);
				} else if (darkScheme.addListener) {
					darkScheme.addListener(onSchemeChange);
				}
			}
		}

		// CONTRIBUTOR SEARCH
		$('#ezd-contributor-search').on('input', function () {
			let value = $(this).val().toLowerCase();

			if (value === '') {
				// Show all users when input is cleared
				$('.users_wrap_item').show();
			} else {
				// Filter the users based on input
				$('.users_wrap_item').filter(function () {
					$(this).toggle(
						$(this).text().toLowerCase().indexOf(value) > -1
					);
				});
			}
		});

		/*
		* Font size switcher
		* Check if there are buttons for font size switcher
		*/

		if ($('#rvfs-controllers button').length) {
			var $speech = $('#post p, #post ul li:not(.process_tab_shortcode ul li), #post h1, #post h2, #post h3, #post h4, #post h5, #post h6, #post ol li, #post table:not(.basic_table_info,.table-dark), #post table tr td, #post .tab-content');
			var originalSizes = {};

			// Function to check if cookie exists and apply font size
			function checkFontSize() {
				var cookieFontSize = readCookie("fontSize");
				if (cookieFontSize) {
					var sizeFactor = parseFloat(cookieFontSize);
					$speech.each(function () {
						var tagName = $(this).prop('tagName').toLowerCase();
						var originalSize = originalSizes[tagName];
						$(this).css('fontSize', originalSize * sizeFactor + 'px');
					});
				}
			}
			// Store the original font sizes
			$speech.each(function () {
				var tagName = $(this).prop('tagName').toLowerCase();
				if (!originalSizes[tagName]) {
					originalSizes[tagName] = parseFloat($(this).css('fontSize'));
				}
			});

			// Apply font size when page loads
			checkFontSize();

			// Event handler for font size buttons
			$(document).on('click', '#rvfs-controllers button', function () {
				var sizeFactor;
				var currentFactor = parseFloat(readCookie("fontSize")) || 1;

				switch (this.id) {
					case 'switcher-large':
						sizeFactor = currentFactor * 1.1;
						break;
					case 'switcher-small':
						sizeFactor = currentFactor / 1.1;
						break;
					case 'switcher-default':
						sizeFactor = 1;
						break;
					default:
						sizeFactor = 1;
				}

				if (sizeFactor === 1) {
					$speech.each(function () {
						var tagName = $(this).prop('tagName').toLowerCase();
						$(this).css('fontSize', originalSizes[tagName] + 'px');
					});
					eraseCookie("fontSize");
				} else {
					$speech.each(function () {
						var tagName = $(this).prop('tagName').toLowerCase();
						var originalSize = originalSizes[tagName];
						$(this).css('fontSize', originalSize * sizeFactor + 'px');
					});
					createCookie("fontSize", sizeFactor, 30);
				}
			});
		}

		/**
		 * Enables sticky behavior for the sidebar when it reaches the top of the viewport.
		 * This applies to both the left sidebar and mobile right sidebar in smaller screens.
		 */
		function ezd_sidebar_enable_sticky() {
			// One-page layouts manage sidebar stickiness via CSS (.ezd-sticky-lg-top)
			// and the off-canvas drawer. The JS `.sticky` toggle below applies
			// `position: fixed`, which detaches the one-page drawer/aside from its
			// column — so restrict this to the single-doc layout only.
			var $stickyElements = $('.left-column .doc_left_sidebarlist, .doc_right_mobile_menu .doc_rightsidebar')
				.filter(function () {
					return $(this).closest('.onepage_doc_area').length === 0;
				}); // Select single-doc sidebar elements

			if ($stickyElements.length === 0) return; // Exit if no target elements found

			var stickyOffset = $stickyElements.offset().top; // Get initial top position

			$(window).on('scroll', function () {
				var scrollTop = $(window).scrollTop(); // Current scroll position

				if (scrollTop >= stickyOffset) {
					$stickyElements.addClass('sticky');
				} else {
					$stickyElements.removeClass('sticky');
				}
			});
		}

		// Initialize the sticky sidebar function 
		ezd_sidebar_enable_sticky();

		// Google Login script
		$(".ezd-google-login-btn").on("click", function (e) {
			e.preventDefault();
			var $btn = $(this);
			var googleUrl = $btn.data("href");

			// Bind the OAuth round-trip to this browser: a random token goes into a
			// short-lived cookie and is appended to the signed `state`; the server
			// rejects callbacks where the two don't match (login CSRF protection).
			try {
				var bytes = new Uint8Array(16);
				window.crypto.getRandomValues(bytes);
				var token = Array.prototype.map.call(bytes, function (b) {
					return ("0" + b.toString(16)).slice(-2);
				}).join("");
				document.cookie = "ezd_g_csrf=" + token + "; path=/; max-age=900; SameSite=Lax" + (window.location.protocol === "https:" ? "; Secure" : "");
				var authUrl = new URL(googleUrl, window.location.href);
				authUrl.searchParams.set("state", (authUrl.searchParams.get("state") || "") + "." + token);
				googleUrl = authUrl.toString();
			} catch (err) {
				// Very old browsers: the server will refuse the callback and show the login error.
			}

			// Open popup
			var width = 600;
			var height = 600;
			var left = (screen.width / 2) - (width / 2);
			var top = (screen.height / 2) - (height / 2);
			var popup = window.open(googleUrl, "GoogleLogin", "width=" + width + ",height=" + height + ",top=" + top + ",left=" + left);

			// Loading feedback
			var originalText = $btn.find("span").text();
			$btn.find("span").text("Connecting...");
			$btn.css("opacity", "0.7");

			// Reset after 10s
			setTimeout(function () {
				$btn.find("span").text(originalText);
				$btn.css("opacity", "1");
			}, 10000);
		});

		/**
		 * EazyDocs Accordion Functionality
		 * Sync with updated markup: .ezd-doc-attached-files-accordion
		 * Maintains ARIA states and toggle icons.
		 */
		function ezdDocAttachedFile() {
			const $accordion = $('.ezd-doc-attached-files-accordion');

			// Set initial collapsed state
			$accordion.find('.accordion__content').addClass('is-collapsed').hide();
			$accordion.find('.accordion__header').attr('aria-expanded', 'false');
			$accordion.find('.accordion__toggle i')
				.removeClass('arrow_carrot-up')
				.addClass('arrow_carrot-down');

			// Click on header or toggle button
			$accordion.on('click', '.accordion__header, .accordion__toggle', function (e) {
				e.preventDefault();
				const $wrapper = $(this).closest('.ezd-doc-attached-files-accordion');
				const $content = $wrapper.find('.accordion__content');
				const $header = $wrapper.find('.accordion__header');
				const $icon = $wrapper.find('.accordion__toggle i');
				const expanded = $header.attr('aria-expanded') === 'true';

				if (expanded) {
					$content.slideUp(250).addClass('is-collapsed');
					$header.attr('aria-expanded', 'false');
					$icon.removeClass('arrow_carrot-up').addClass('arrow_carrot-down');
				} else {
					$content.slideDown(250).removeClass('is-collapsed');
					$header.attr('aria-expanded', 'true');
					$icon.removeClass('arrow_carrot-down').addClass('arrow_carrot-up');
				}
			});
		}
		// Initialize accordion functionality
		ezdDocAttachedFile();
	});
})(jQuery);

// Listen for messages from the Google login popup window.
// Hardened against cross-origin open redirect / javascript: URL injection:
// only same-origin senders and same-origin http(s) redirect targets are honored.
window.addEventListener("message", function (event) {
	// Reject messages from any origin other than this site.
	if (event.origin !== window.location.origin) {
		return;
	}

	var data = event.data;
	if (!data || data.type !== "google_login_success" || !data.redirect) {
		return;
	}

	// Resolve and validate the redirect target before navigating.
	var target;
	try {
		target = new URL(data.redirect, window.location.origin);
	} catch (err) {
		return;
	}

	if (
		(target.protocol === "http:" || target.protocol === "https:") &&
		target.origin === window.location.origin
	) {
		window.location.href = target.href;
	}
});