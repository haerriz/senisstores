define(['Haerriz_Seo/js/funnel-v2/ga4-commerce', 'Haerriz_Seo/js/funnel-v2/ga4-transport'], function (commerce, transport) {
    'use strict';

    return function (config) {
        commerce.whenCartReady(function (payload) {
            transport.emit(config.event, payload);
        });
    };
});
