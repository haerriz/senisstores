define([], function () {
    'use strict';

    var pending = [], measurementId;

    function send(eventName, payload) {
        window.dataLayer.push({ecommerce: null});
        window.dataLayer.push({event: eventName, ecommerce: payload});
        window.gtag('event', eventName, Object.assign({send_to: measurementId}, payload));
        document.documentElement.setAttribute('data-senis-ga4-last-event', eventName);
    }

    return {
        connect: function (id) {
            measurementId = id;
            document.documentElement.setAttribute('data-senis-ga4', 'ready');
            pending.splice(0).forEach(function (event) {
                send(event.name, event.payload);
            });
        },
        emit: function (eventName, payload) {
            if (measurementId) {
                send(eventName, payload);
            } else if (pending.length < 32) {
                pending.push({name: eventName, payload: payload});
            }
        }
    };
});
