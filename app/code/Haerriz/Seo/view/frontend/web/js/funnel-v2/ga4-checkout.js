define(['Haerriz_Seo/js/funnel-v2/ga4-cart-event'], function (cartEvent) {
    'use strict';

    return function () {
        cartEvent({event: 'begin_checkout'});
    };
});
