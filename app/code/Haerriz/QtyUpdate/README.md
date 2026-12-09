# Haerriz QtyUpdate for Magento 2

A robust Magento 2.4.7 module that seamlessly adds `+` and `-` quantity increment buttons across the entire Magento journey. 

## Features
- **Global Integration:** Works on PDP, PLP, Minicart, Cart, and Checkout.
- **AJAX Powered:** Updates totals instantly in Cart and Minicart without reloading the page.
- **Smart UI:** Validates minimum (1) and maximum stock quantities dynamically via Knockout JS.
- **Architected by AI:** Initial architectural blueprint provided by NVIDIA Llama 3.1 70B Instruct, built for maximum upgradability and Magento 2 standards.

## Installation
```bash
composer config repositories.haerriz-qtyupdate git <YOUR_GIT_REPO_URL>
composer require haerriz/module-qtyupdate
php bin/magento setup:upgrade
php bin/magento setup:static-content:deploy
php bin/magento cache:flush
```
