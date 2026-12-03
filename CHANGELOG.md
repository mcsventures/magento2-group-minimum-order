# Changelog

## 1.0.0 - 2026-12-27
- First release.
- Minimum order amount per customer group and website, set in a table under Stores > Configuration > M-Connect Media > Group Minimum Order.
- A rule replaces the core minimum for that group. A rule of 0 removes the minimum for that group. Groups without a rule keep the core setting.
- Uses the core Include Discount Amount and Include Tax to Amount settings, in the base currency.
- Applies wherever core checks the minimum: cart notice, Proceed to Checkout button, checkout redirect, PayPal shortcut buttons, place order through storefront checkout, REST and GraphQL. Also checks orders created in the admin, which core skips (can be switched off).
- Optional message per rule with %1 for the amount; falls back to the core Description Message, then to "Minimum order amount is %1".
- Off by default. Errors are logged to var/log/group_minimum_order.log and the core result is used.
