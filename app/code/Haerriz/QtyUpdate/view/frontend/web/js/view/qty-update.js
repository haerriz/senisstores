define([
    'jquery',
    'ko',
    'uiComponent',
    'Magento_Customer/js/customer-data'
], function ($, ko, Component, customerData) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Haerriz_QtyUpdate/qty-update',
            minQty: 1,
            maxQty: 10000,
            inputId: '',
            cartItemId: null
        },

        initObservable: function () {
            this._super();
            this.qty = ko.observable(this.initialQty || 1);
            return this;
        },

        initialize: function () {
            this._super();
            var self = this;

            // Sync with input field if defined
            this.qty.subscribe(function (newValue) {
                if (self.inputId) {
                    var $input = $('#' + self.inputId);
                    if ($input.length && $input.val() != newValue) {
                        $input.val(newValue).trigger('input').trigger('change');
                        
                        // If this is in the cart, trigger the update cart action
                        if (self.cartItemId) {
                            self.updateCartItem(newValue);
                        }
                    }
                }
            });

            return this;
        },

        increment: function () {
            var currentQty = parseFloat(this.qty());
            if (currentQty < this.maxQty) {
                this.qty(currentQty + 1);
            }
        },

        decrement: function () {
            var currentQty = parseFloat(this.qty());
            if (currentQty > this.minQty) {
                this.qty(currentQty - 1);
            }
        },

        updateCartItem: function (newQty) {
            // Logic to seamlessly update cart via AJAX if cartItemId exists
            // Triggers Magento's native form update
            $('[name="update_cart_action"]').trigger('click');
        }
    });
});
