define(['Haerriz_Seo/js/funnel-v2/ga4-transport'], function (transport) {
    'use strict';

    return function (payload) {
        transport.emit('view_item', payload);
    };
});
