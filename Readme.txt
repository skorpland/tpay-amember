Tpay Payment Plugin for aMember Pro
==================================

Requirements
------------
- aMember Pro 4.x / 5.x / 6.x
- PHP 7.2+

Installation
------------
1. Upload `tpay.php` to your aMember installation directory:
   `/application/default/plugins/payment/tpay.php`
   (or `/application/default/plugin/payment/tpay.php` depending on your aMember version).
2. Log in to the aMember Admin Panel and go to **Configuration -> Setup/Configuration -> Plugins**.
3. Enable **tpay** under Payment Plugins.

Get Your API Credentials
------------------------
Obtain your **Merchant ID / Key ID** and **IPN Secret** from:
https://21t.cc/payment-gateway/apis/apikey

Configuration
-------------
In aMember Admin -> **Configuration -> Setup/Configuration -> Tpay**, configure:
1. **Tpay Merchant ID (or Key ID)** — Your Tpay Key ID (live or test).
2. **Tpay IPN Secret** — Your IPN / Webhook secret used to verify callbacks.
3. **Test Mode** — Enable for sandbox testing, disable for live payments.
4. Click **Save**.

Supported Currencies
--------------------
- `INR`, `USD` and all major currencies.

Support
-------
Visit https://support.21t.cc or https://21t.cc for assistance.
