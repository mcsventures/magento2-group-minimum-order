# Magento 2 Group Minimum Order

Free Magento 2 module from M-Connect Media. With it you can set a different minimum order amount for each customer group, for example $500 for Wholesale and no minimum for retail shoppers, per website.

- Product page: [mconnectmedia.com/magento-2-group-minimum-order.html](https://www.mconnectmedia.com/magento-2-group-minimum-order.html)
- Background and setup notes: [Minimum order amount per customer group in Magento](https://www.mconnectmedia.com/blog/magento-minimum-order-amount-customer-group/)

## The problem

Magento has one minimum order amount setting (Stores > Configuration > Sales > Sales > Minimum Order Amount). You can set it per website, but it applies to every shopper on that website. A store that sells to trade customers at wholesale prices and to the public at retail prices cannot ask trade accounts for $500 per order while letting a retail shopper buy a single item. The usual workarounds are a second website just for trade customers, or a paid extension.

## What this module does

- Adds a **Group Rules** table to Stores > Configuration > M-Connect Media > Group Minimum Order. Each row has a customer group, a minimum amount and an optional message. You can fill it at Default Config and override it per website.
- When a quote belongs to a customer group that has a row, the row's amount replaces the core minimum for that quote. A row with `0` means no minimum for that group, even when the core minimum is on. Groups without a row keep the core setting, unchanged.
- The totals are the same ones core uses: subtotal after discount when **Include Discount Amount** is Yes, subtotal before discount when it is No, plus tax when **Include Tax to Amount** is Yes. Amounts are in the base currency.
- The module hooks `Magento\Quote\Model\Quote::validateMinimumAmount()`, the method core calls everywhere it checks the minimum. So the group amount applies to the cart page notice, the disabled Proceed to Checkout button, the redirect from `/checkout` back to the cart, the PayPal shortcut buttons, and place order through the storefront checkout, REST and GraphQL. Core skips the minimum check for orders created in the admin (`Magento/Quote/etc/adminhtml/di.xml` leaves the minimum amount rule out), so the module adds its own check there: with **Apply to Admin-Created Orders** set to Yes, an admin order below the group rule is refused with the same message. Groups without a rule are not checked in the admin, the same as core.
- The cart and place order message comes from the row's Message (use `%1` for the formatted amount). With no row message it uses the core Description Message, and with neither it uses the core text "Minimum order amount is %1" with the group amount.
- Off by default. With Enabled set to No, or with no rows, Magento behaves exactly as before.
- If anything goes wrong inside the module, it writes the error to `var/log/group_minimum_order.log` and returns the core result, so checkout keeps working.

<!-- mcm-screenshots:start -->
## Video guide

[![Group Minimum Order for Magento 2 video guide](docs/guide-poster.jpg)](docs/guide.mp4)

Click the image to watch the video guide (MP4).

## Screenshots

![Group Minimum Order for Magento 2: Group Rules table: Wholesale must spend $500 with its own message, Retailer $250](docs/group-rules-settings.png)
*Group Rules table: Wholesale must spend $500 with its own message, Retailer $250* Each customer group can have its own minimum order amount and its own message. Groups without a row keep the core Minimum Order Amount setting.

![Group Minimum Order for Magento 2: Adding a $100 rule for shoppers who are not logged in, with a custom message](docs/add-guest-rule.png)
*Adding a $100 rule for shoppers who are not logged in, with a custom message* Add Rule creates a row for any group, here shoppers who are not logged in. Use %1 in the message to show the amount.

![Group Minimum Order for Magento 2: Cart below the group minimum: the notice shows the group message and Proceed to Checkout is disabled](docs/cart-below-minimum.png)
*Cart below the group minimum: the notice shows the group message and Proceed to Checkout is disabled* A shopper below their group's minimum sees the group's message on the cart page, and Proceed to Checkout is greyed out.

![Group Minimum Order for Magento 2: Same shopper after raising the quantity: no notice, checkout is open](docs/cart-minimum-reached.png)
*Same shopper after raising the quantity: no notice, checkout is open* Once the cart reaches the minimum for the shopper's group, the notice goes away and the checkout button works again.

![Group Minimum Order for Magento 2, step by step](docs/flow.gif)

<!-- mcm-screenshots:end -->

## What it does not do

- No minimums per product, per category or per item quantity, and no maximum order amount.
- Amounts are per website (or default), not per store view. Messages are per website too; translate them with a translation CSV if you run several languages.
- In multi-address checkout the group amount is compared with the total of all addresses, not with each address. A customer below the group minimum doesn't get the multiple addresses link and is sent back to the cart, also when the core minimum is off.
- If your core Description Message names an amount ("Orders must be at least $50"), that text also shows to groups with their own rule when the row Message is empty. Fill in Message on each row in that case.
- It does not change prices, totals or quote data, and it sends nothing to any outside server.

## Settings

Stores > Configuration > M-Connect Media > Group Minimum Order. Default and website scope.

| Setting | Config path | Default |
|---|---|---|
| Enabled | `mconnect_group_minimum_order/general/enabled` | `0` |
| Apply to Admin-Created Orders | `mconnect_group_minimum_order/general/apply_admin` | `1` |
| Group Rules (customer group, minimum amount, message) | `mconnect_group_minimum_order/general/rules` | empty |

The rules are stored as JSON, the same way Magento stores its own field tables. Each customer group can appear once per scope. A row without a group, or with an amount below 0, is rejected on save with an error.

These core settings under Stores > Configuration > Sales > Sales > Minimum Order Amount also apply to group rules:

| Core setting | Config path | Effect on group rules |
|---|---|---|
| Include Discount Amount | `sales/minimum_order/include_discount_amount` | Yes = compare subtotal after discount |
| Include Tax to Amount | `sales/minimum_order/tax_including` | Yes = add tax to the subtotal |
| Description Message | `sales/minimum_order/description` | Used when a row has no Message |

The core **Enable** switch is not needed for group rules. You can leave it off and use only group rules.

## Requirements

| | |
|---|---|
| Magento | Open Source or Adobe Commerce 2.4.4 or later |
| Tested on | 2.4.8 and 2.4.9 |
| PHP | 7.4 or later (any version your Magento release supports) |
| Modules | `Magento_Quote`, `Magento_Customer`, `Magento_Config`, `Magento_Store`, `Magento_Sales` |

## Install with Composer

```bash
composer config repositories.magento2-group-minimum-order vcs https://github.com/mcsventures/magento2-group-minimum-order
composer require mconnect/module-group-minimum-order:^1.0
bin/magento module:enable Mconnect_GroupMinimumOrder
bin/magento setup:upgrade
bin/magento setup:di:compile        # production mode only
bin/magento cache:flush
```

## Install manually

Copy the repository contents to `app/code/Mconnect/GroupMinimumOrder`, then run the same `bin/magento` commands as above.

## Check that it works

1. Confirm the module is on:

```bash
bin/magento module:status Mconnect_GroupMinimumOrder
```

2. Find the customer group IDs:

```bash
mysql -e "SELECT customer_group_id, customer_group_code FROM customer_group" your_database
```

3. In the admin, open Stores > Configuration > M-Connect Media > Group Minimum Order, set Enabled to Yes, click **Add Rule**, choose Wholesale, enter `500`, and save. Check what was stored:

```bash
bin/magento config:show mconnect_group_minimum_order/general/rules
```

4. Sign in on the storefront as a customer in the Wholesale group and add products worth less than $500. The cart shows "Minimum order amount is $500.00" (or your message), Proceed to Checkout is disabled, and opening `/checkout` sends you back to the cart.

5. Sign in as a General group customer with the same cart. With the core minimum off, checkout opens as normal.

6. Place order through REST for a Wholesale customer below the minimum. `POST /rest/V1/carts/mine/payment-information` returns HTTP 400 with the same message.

To turn it off quickly:

```bash
bin/magento config:set mconnect_group_minimum_order/general/enabled 0
bin/magento cache:clean config
```

## Uninstall

```bash
bin/magento module:disable Mconnect_GroupMinimumOrder
composer remove mconnect/module-group-minimum-order
bin/magento setup:upgrade
bin/magento cache:flush
```

The module has no database table. To remove its settings: `DELETE FROM core_config_data WHERE path LIKE 'mconnect_group_minimum_order/%';`

## Need help with your store?

This module is free under the MIT license and comes without warranty. Report problems in [GitHub issues](https://github.com/mcsventures/magento2-group-minimum-order/issues).

M-Connect Media builds and maintains Magento 2 stores and extensions, including stores that sell to trade and retail customers side by side. If you want us to review your checkout and pricing setup, or look after the store month to month, see our [Magento code audit](https://www.mconnectmedia.com/magento-code-audit), [Magento support services](https://www.mconnectmedia.com/magento-support-services) or [contact us](https://www.mconnectmedia.com/contact).

Need minimums per category, per product or per store view? Our [Magento module development](https://www.mconnectmedia.com/magento-module-development) team can build that on top of this module.

## More free extensions from M-Connect Media

- Payflow Guard: [GitHub](https://github.com/mcsventures/magento2-payflow-guard), [product page](https://www.mconnectmedia.com/magento-2-payflow-guard.html)
- Guest Coupon Limit: [GitHub](https://github.com/mcsventures/magento2-guest-coupon-limit), [product page](https://www.mconnectmedia.com/magento-2-guest-coupon-limit.html)
- Order Fraud Hold: [GitHub](https://github.com/mcsventures/magento2-order-fraud-hold), [product page](https://www.mconnectmedia.com/magento-2-order-fraud-hold.html)
- Guest Cart Guard: [GitHub](https://github.com/mcsventures/magento2-guest-cart-guard), [product page](https://www.mconnectmedia.com/magento-2-guest-cart-guard.html)
- Pending Order Cancel: [GitHub](https://github.com/mcsventures/magento2-pending-order-cancel), [product page](https://www.mconnectmedia.com/magento-2-pending-order-cancel.html)
- Store Health Check: [GitHub](https://github.com/mcsventures/magento2-store-health-check), [product page](https://www.mconnectmedia.com/magento-2-store-health-check.html)

- Salable Qty Fixer: [GitHub](https://github.com/mcsventures/magento2-salable-qty-fixer) | [Product page](https://www.mconnectmedia.com/magento-2-salable-qty-fixer.html)

- Promo Mass Actions: [GitHub](https://github.com/mcsventures/magento2-promo-mass-actions) | [Product page](https://www.mconnectmedia.com/magento-2-promo-mass-actions.html)

All our Magento 2 extensions: [https://www.mconnectmedia.com/magento-2-extensions.html](https://www.mconnectmedia.com/magento-2-extensions.html)

## License

MIT. See [LICENSE](LICENSE).
