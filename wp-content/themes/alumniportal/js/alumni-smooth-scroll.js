/**
 * Smooth scrolling for the header menu.
 *
 * The header becomes position:fixed once it picks up .shrink, so a plain anchor
 * jump would tuck the section heading underneath it. We measure the header at
 * click time rather than hardcoding a height, because it shrinks on scroll and
 * changes height again on mobile.
 */
(function () {
	'use strict';

	var header = document.querySelector('.alumni-header');

	function offset() {
		return header ? header.offsetHeight : 0;
	}

	function scrollToTarget(target) {
		var top = target.getBoundingClientRect().top + window.pageYOffset - offset();

		window.scrollTo({
			top: Math.max(top, 0),
			behavior: 'smooth'
		});
	}

	/**
	 * True when the link points at a section on the page we are already on.
	 * Menu items store absolute URLs (home/#about), so compare paths, not just hashes.
	 */
	function targetFor(link) {
		if (!link.hash || link.pathname !== window.location.pathname) {
			return null;
		}

		try {
			return document.querySelector(link.hash);
		} catch (e) {
			return null; // Not a valid selector — let the browser handle it.
		}
	}

	document.addEventListener('click', function (event) {
		var link = event.target.closest('a[href*="#"]');

		if (!link) {
			return;
		}

		var target = targetFor(link);

		if (!target) {
			return;
		}

		event.preventDefault();
		scrollToTarget(target);
		history.pushState(null, '', link.hash);

		// Close the mobile menu if it is open, otherwise it covers the section.
		document.body.classList.remove('menu-open');
		var nav = document.querySelector('.alumni-nav');
		if (nav) {
			nav.classList.remove('active', 'open');
		}
	});

	// Arriving with a hash already in the URL (e.g. from another page) lands the
	// section under the fixed header, so correct it once the layout has settled.
	window.addEventListener('load', function () {
		if (!window.location.hash) {
			return;
		}

		var target = document.querySelector(window.location.hash);

		if (target) {
			setTimeout(function () {
				scrollToTarget(target);
			}, 100);
		}
	});
}());
