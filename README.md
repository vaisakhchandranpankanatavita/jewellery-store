# Jewellery store (WooCommerce)

## Run it locally

```powershell
npm install
npm start
```

Open http://127.0.0.1:9400. The first start takes a few minutes. The demo store is rebuilt on every start, so orders and edits are lost.
Each run keeps about 260 MB of temporary files in the Windows Temp folder, and they can stay behind after it stops.

`npm test` runs the pricing tests.

## What is in the folder

| Folder | Contents |
|---|---|
| `wp-content/plugins/jewel-pricing` | Gold-rate pricing, product fields, price breakup, 15-minute price hold, PAN capture, filters |
| `wp-content/themes/jewel-type` | Storefront design, motion, photos (`assets/photos`) |
| `setup` | Demo data only. Never run it on a live store |

Change the gold rate in WordPress admin under WooCommerce, Gold rate.

Set delivery PIN codes, the insured limit, showroom details and pickup days under WooCommerce, Delivery and pickup.
The demo values (PIN codes starting 680, 682 and 673, a ₹5 lakh limit, the address and the hours) are samples.
No courier is connected. A courier check can be added through the `jewel_pin_serviceable` filter.

## Before going live

- Rates, products, HUIDs and the shop name are samples.
- Payment is a bank transfer placeholder. Razorpay is not connected.
- Confirm GST treatment with an accountant, and the PAN rule against current tax rules.
- Confirm you may use the photos commercially. Two show a mark that image generators add.
- PAN is saved on the order as plain text. Decide who may see it and how long it is kept.
- Not built yet: live courier connection, GST invoice, coupons setup, OTP and Google login, wishlist, appointments, gold savings scheme, WhatsApp messages, analytics, security hardening.
