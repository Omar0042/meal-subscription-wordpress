# Meal-subscription website on WordPress and WooCommerce

A complete website I built for a customer in Saudi Arabia with WordPress and WooCommerce: the pages, the store and checkout, the members' area, and the custom code that turns it into a nutrition service. Customers work out their daily calorie target, subscribe, then pick meals each day and watch their calories and macros add up. Published with the customer's permission.

![Three steps. Calculate: a daily target of 2,174 kcal split into 299 g carbs, 109 g protein and 60 g fat. Subscribe: each payment gives 30 days of access. Track: meals picked through the day add up, here 964 of 2,174 kcal](docs/how-it-works.svg)

## What I built

- **The whole site.** The home page, sign-up and login, the store and checkout, and the members' area, in Arabic.
- **Calorie calculator.** Takes sex, age, height, weight and activity level, and returns a daily target using the Mifflin-St Jeor formula and an activity multiplier. The target is split into carbohydrates, protein and fat and saved to the customer's account.
- **Subscriptions.** When WooCommerce reports a completed payment, the site stores the status and a 30-day expiry for the customer. A daily job marks expired subscriptions, and the account page shows the current status.
- **Members-only pages.** The calculator and the meals are open to active subscribers. Everyone else is sent to sign in or subscribe.
- **Daily tracking.** Customers pick meals, and the page saves each choice and updates the day's calories, carbohydrates, protein and fat without reloading. Totals reset at midnight.
- **Meals and recipes.** Meals live in their own database table with search and suggestions. Recipes are a custom post type with nutrition fields and meal categories, and can be added to a meal or a saved meal plan.
- **Nutrition dashboard.** One page with the daily calorie and macro targets, the week's meal plan, today's intake, and progress by week and month.

## How it is built

| Feature | WordPress mechanism |
|---|---|
| Subscription start and expiry | `woocommerce_payment_complete` hook, user meta, a daily WP-Cron event |
| Saving meal choices and daily intake | `wp_ajax_*` endpoints; the meal-status save is checked with `check_ajax_referer` |
| Meals and progress data | Custom tables created with `dbDelta` |
| Recipes | Custom post type, meta boxes saved behind a nonce and a capability check, a `meal_category` taxonomy |
| Members-only pages | `template_redirect` check and a subscription check before the content is shown |
| Calculator | A shortcode in its own file, included from the theme |
| Nutrition dashboard | A custom page template |

## What is in this repository

The custom code: `functions.php` (subscriptions, meal tracking, recipes), `calorie-calculator.php` (the calculator) and `page-dashboard.php` (the dashboard). The theme, plugins, content and database are not included.
