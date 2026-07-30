/**
 * Alumni Portal scripts.
 *
 * Trimmed from the main MSC site script: only the behaviour this markup actually
 * has is kept. Removed were the nine owl carousels (banner, testimonials,
 * publications, panelists, clients…), counterUp, mCustomScrollbar, the flag /
 * country selector, the search bar, the footer link dropdown and the plus/minus
 * accordion — none of those elements exist on these pages, and each was either
 * throwing a console error or silently doing nothing.
 *
 * AOS is initialised by the theme (see functions.php), not here.
 */

/* Shrink the header once the page is scrolled. */
function scrollAddClass() {
	if ($(window).scrollTop() > 10) {
		$('header').addClass('shrink');
	} else {
		$('header').removeClass('shrink');
	}
}

/* Reveal the back-to-top button once the page is scrolled. */
function backToTop() {
	var offset = 20;
	var duration = 400;

	if ($(window).scrollTop() > offset) {
		$('.back-to-top').slideDown(duration);
	} else {
		$('.back-to-top').slideUp(duration);
	}
}

$(document).ready(function () {

	// Run once on load, so a page opened part-way down starts in the right state.
	scrollAddClass();
	backToTop();

	// Back to top.
	$('body').on('click', '.back-to-top', function (event) {
		event.preventDefault();

		$('html, body').animate({ scrollTop: 0 }, 400);

		return false;
	});

	// Mobile menu.
	$('.menu-btn').on('click', function () {
		$('body').toggleClass('menu-open');
	});

	$('.close-btn').on('click', function () {
		$('body').removeClass('menu-open');
	});

	// Tapping a menu link should close the menu behind it.
	$('.alumni-menu li a').on('click', function () {
		$('body').removeClass('menu-open');
	});
});

$(window).on('scroll', function () {
	scrollAddClass();
	backToTop();
});
