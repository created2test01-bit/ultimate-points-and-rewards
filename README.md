# Ultimate Points and Rewards Program

WooCommerce plugin slug: `ultimate-points-and-rewards`  
Text domain: `asp-upr-ultimate-points-and-rewards-program`

## Structure

- `includes/` core services, database schema, gateway, emails, and bootstrap classes.
- `admin/` WooCommerce settings tab, product fields, and reports export.
- `public/` frontend asset loader.
- `templates/` cart, My Account, and WooCommerce email templates.
- `assets/` frontend CSS and JavaScript.
- `languages/` translation files.

## Implemented Foundation

- WooCommerce dependency check and HPOS compatibility declaration.
- PSR-4 style namespaced autoloading.
- Custom tables for point ledger, rules, and referral tracking.
- Atomic ledger API with `add_points()`, `deduct_points()`, `get_balance()`, `get_history()`, and `reverse_transaction()`.
- Rule engine with `asp_upr_calculate_points` and `asp_upr_round_value` filters.
- Native WooCommerce settings tab: WooCommerce > Settings > Reward Points.
- Product purchase earning, reversal on refunds/cancellations, action rewards, referrals, cashback, partial redemption, full-points payment gateway, expiry cron, ranks, My Account history, shortcode, and dynamic block registration.
- WooCommerce email classes and overrideable templates.

## Manual QA

1. Activate WooCommerce, then activate this plugin.
2. Confirm the tables are created: `wp_asp_upr_points_ledger`, `wp_asp_upr_points_rules`, and `wp_asp_upr_referrals`.
3. Visit WooCommerce > Settings > Reward Points and save each section.
4. Place a logged-in order and mark it completed; confirm purchase points appear in My Account > Points.
5. Apply points in cart and place an order; confirm a negative fee and ledger debit.
6. Enable the Reward Points gateway under WooCommerce > Settings > Payments and test a full-points checkout.
