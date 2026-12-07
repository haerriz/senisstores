define(['jquery', 'mage/cookies', 'Haerriz_Seo/js/funnel-v2/ga4-transport'], function ($, cookies, transport) {
    'use strict';

    return function (initializeNative) {
        var initialized = false;

        return function (config) {
            var allowedWebsites, measurementId, result;

            if (initialized || !config || !config.pageTrackingData) {
                return;
            }

            measurementId = config.pageTrackingData.measurementId;
            if (!/^G-[A-Z0-9]+$/.test(measurementId)) {
                return initializeNative.apply(this, arguments);
            }

            if (config.isCookieRestrictionModeEnabled) {
                try {
                    allowedWebsites = JSON.parse($.mage.cookies.get(config.cookieName));
                } catch (error) {
                    return;
                }
                if (!allowedWebsites || allowedWebsites[config.currentWebsite] !== 1) {
                    return;
                }
            }

            result = initializeNative.apply(this, arguments);
            window.dataLayer = window.dataLayer || [];
            window.gtag = window.gtag || function () {
                window.dataLayer.push(arguments);
            };
            initialized = true;
            transport.connect(measurementId);
            return result;
        };
    };
});
