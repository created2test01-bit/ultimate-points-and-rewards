(function ($) {
	'use strict';

	$(document).on('click', '[data-asp-upr-redeem]', function () {
		var button = $(this);
		var box = button.closest('.asp-upr-redemption-box');
		var result = box.find('.asp-upr-redemption-result');

		$.post(uprPublic.ajaxUrl, {
			action: 'asp_upr_set_redemption',
			nonce: button.data('nonce'),
			points: box.find('#asp-upr-redeem-points').val()
		}).done(function (response) {
			if (response.success) {
				result.text(response.data.discount);
				$(document.body).trigger('wc_update_cart');
			} else {
				result.text(response.data && response.data.message ? response.data.message : '');
			}
		});
	});
})(jQuery);
