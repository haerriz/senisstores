define([
    'jquery',
    'Magento_Customer/js/customer-data',
    'Haerriz_Seo/js/funnel-v2/ga4-transport'
], function ($, customerData, transport) {
    'use strict';

    var cartData = customerData.get('cart'),
        lastCart,
        addRequestUntil = 0,
        watching = false,
        refreshing = false;

    function usable(cart) {
        return cart && Array.isArray(cart.items) && typeof cart.summary_count !== 'undefined';
    }

    function itemValue(item) {
        return {
            item_id: String(item.product_sku || item.item_sku || item.product_id || ''),
            item_name: String(item.product_name || item.item_name || ''),
            price: Number(item.product_price_value || 0),
            quantity: Number(item.qty || 1)
        };
    }

    function payload(cart, items) {
        return {
            currency: String(cart.currencyCode || 'INR'),
            value: Math.round(items.reduce(function (value, item) {
                return value + item.price * item.quantity;
            }, 0) * 100) / 100,
            items: items
        };
    }

    function snapshot(cart) {
        return cart.items.reduce(function (items, item) {
            if (item.item_id) {
                items[item.item_id] = itemValue(item);
            }
            return items;
        }, Object.create(null));
    }

    function increases(later, earlier) {
        return Object.keys(later).reduce(function (items, key) {
            var item = later[key], quantity = item.quantity - (earlier[key] ? earlier[key].quantity : 0);

            if (quantity > 0) {
                items.push(Object.assign({}, item, {quantity: quantity}));
            }
            return items;
        }, []);
    }

    function update(cart) {
        var next, added, removed;

        if (!usable(cart)) {
            return;
        }
        next = {items: snapshot(cart), count: Number(cart.summary_count || 0)};
        if (lastCart && next.count > lastCart.count && Date.now() < addRequestUntil) {
            added = increases(next.items, lastCart.items);
            if (added.length) {
                transport.emit('add_to_cart', payload(cart, added));
                addRequestUntil = 0;
            }
        }
        if (lastCart && next.count < lastCart.count) {
            removed = increases(lastCart.items, next.items);
            if (removed.length) {
                transport.emit('remove_from_cart', payload(cart, removed));
            }
        }
        lastCart = next;
    }

    function commerce() {
        if (watching) {
            return;
        }
        watching = true;
        update(cartData());
        cartData.subscribe(update);
        $(document).on('ajax:addToCart', function (_event, data) {
            if (data && data.response && !data.response.backUrl) {
                addRequestUntil = Date.now() + 15000;
            }
        });
    }

    commerce.currentPayload = function () {
        var cart = cartData();

        if (usable(cart) && cart.items.length) {
            return payload(cart, cart.items.map(itemValue));
        }
    };

    commerce.whenCartReady = function (callback) {
        var subscription;

        function read(cart) {
            if (!usable(cart) || !cart.items.length) {
                return false;
            }
            if (subscription) {
                subscription.dispose();
            }
            callback(payload(cart, cart.items.map(itemValue)));
            return true;
        }

        if (!read(cartData())) {
            subscription = cartData.subscribe(read);
            if (!refreshing) {
                refreshing = true;
                customerData.reload(['cart'], false).always(function () {
                    refreshing = false;
                });
            }
        }
    };

    return commerce;
});
