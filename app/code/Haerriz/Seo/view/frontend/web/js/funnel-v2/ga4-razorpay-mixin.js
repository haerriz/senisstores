define(['Haerriz_Seo/js/funnel-v2/ga4-commerce', 'Haerriz_Seo/js/funnel-v2/ga4-transport'], function (commerce, transport) {
    'use strict';

    return function (payment) {
        var reported = false;

        return payment.extend({
            getRzpOrderId: function () {
                var payload = commerce.currentPayload(),
                    result = this._super.apply(this, arguments);

                result.then(function (response) {
                    if (!reported && payload && response && response.success) {
                        reported = true;
                        payload.payment_type = 'Razorpay';
                        transport.emit('add_payment_info', payload);
                    }
                }, function () {});
                return result;
            }
        });
    };
});
