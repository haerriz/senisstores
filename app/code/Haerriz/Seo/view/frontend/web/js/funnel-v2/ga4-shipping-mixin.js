define([
    'Magento_Checkout/js/model/quote',
    'Haerriz_Seo/js/funnel-v2/ga4-commerce',
    'Haerriz_Seo/js/funnel-v2/ga4-transport'
], function (quote, commerce, transport) {
    'use strict';

    return function (saveShippingInformation) {
        var reported = false;

        return function () {
            var method = quote.shippingMethod(),
                result = saveShippingInformation.apply(this, arguments);

            result.done(function () {
                if (reported || !method) {
                    return;
                }
                reported = true;
                commerce.whenCartReady(function (payload) {
                    payload.shipping_tier = [method.carrier_title || method.carrier_code,
                        method.method_title || method.method_code].filter(Boolean).join(' - ');
                    transport.emit('add_shipping_info', payload);
                });
            });
            return result;
        };
    };
});
