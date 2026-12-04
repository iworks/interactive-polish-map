/*! Interactive Polish Map - v2.0.0
 * https://github.com/iworks/interactive-polish-map
 * Copyright (c) 2024; * Licensed GPL-3.0
 */
(function ($) {
	"use strict";

	$(document).on("click", ".ipm-copy-shortcode", function (event) {
		event.preventDefault();
		var button = $(this);
		var shortcode = button.data("shortcode");
		var done = function () {
			var label = button.attr("title");
			button.attr("title", button.data("copied"));
			setTimeout(function () {
				button.attr("title", label);
			}, 1500);
		};
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(shortcode).then(done);
		} else {
			var field = button.siblings("input.ipm-shortcode-column");
			field.trigger("focus");
			field[0].select();
			document.execCommand("copy");
			done();
		}
	});
})(jQuery);
