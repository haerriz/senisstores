define([
    'jquery',
    'Magento_Customer/js/customer-data'
], function($, customerData) {
    'use strict';

    return function(config, element) {
        var $wrapper = $(element);
        var $input = $wrapper.find('input.qty');
        
        $wrapper.on('click', '.action', function(e) {
            e.preventDefault();
            var $btn = $(this);
            var val = parseFloat($input.val());
            
            if (isNaN(val)) val = 0;
            
            if ($btn.hasClass('plus')) {
                $input.val(val + 1);
            } else if (val > 0) {
                $input.val(val - 1);
            }
            
            $input.trigger('change');
            
            // Trigger Magento's native cart update action
            var $form = $('#form-validate');
            var url = $form.attr('action');
            
            if(url) {
                $('body').trigger('processStart');
                
                $.ajax({
                    url: url,
                    data: $form.serialize(),
                    type: 'post',
                    success: function(res) {
                        // The response is full HTML page. We extract the cart pieces.
                        var $resHtml = $(res);
                        
                        // Replace the form cart table
                        $('.cart-container').replaceWith($resHtml.find('.cart-container'));
                        
                        // Reload minicart
                        customerData.reload(['cart'], true);
                        
                        $('body').trigger('processStop');
                    },
                    error: function() {
                        // fallback to standard submit if AJAX fails
                        $form.submit();
                    }
                });
            } else {
                $form.submit();
            }
        });
    };
});
