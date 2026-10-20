# Missing API endpoints

The mobile app never opens the web app. A feature the API can't serve doesn't exist in the
app. This file lists what the design shows but the API doesn't provide yet, so we can add it
once the endpoint ships.

The app works around some gaps by computing figures on the device. Those workarounds are
marked **(approximated)** and should switch to a server figure when one exists.

## Ventes

- **Hourly revenue** (Dashboard › "CA par heure"). **(approximated)**: the app buckets the
  `GET /orders` results by hour.
- **Orders aggregates** (Commandes):
  - split by country;
  - average delivery delay;
  - a first-order flag on each order;
  - cancellation rate;
  - payment-method and carrier splits. **(approximated)**: the app counts them from the
    period's orders.
- **Customers** (Clients):
  - repurchase rate;
  - days between the 1st and 2nd order;
  - 90-day repurchase rate;
  - LTV and CAC per segment;
  - last order date on churn-prediction rows.
- **Abandoned carts** (Paniers):
  - stats scoped to a period. **(approximated)**: the app computes them from the
    `GET /abandoned-carts` list;
  - the products abandoned most often.
- **Acquisition**: help for configuring the consent signal. The link was removed.

## Stock

- **Supplier orders**:
  - `items_count` on list rows;
  - margin per item;
  - CSV export. The button was removed.
- **"CA menacé"** (revenue at risk). **(approximated)**: the app derives it from `GET /restock`.

## Prévisions

- **Seasonality heatmap**. **(approximated)**: the app builds it from a year of
  `GET /orders/stats` `daily_breakdown`.
- **Shop events**: create and edit. The "Ajouter" button was removed.
- **Forecast engine details** ("Moteur"). The link was removed.

## Actions

- **Promo products** for recommendations.
- **French `type_label`** on recommendations. Some types come back as the slug itself
  ("Stock_revenue_risk"). **(approximated)**: the app maps known types and otherwise falls back
  to `group_label`.

## Compte & abonnement

- **Billing**:
  - plan catalogue;
  - invoices;
  - next invoice;
  - payment-failure state;
  - managing the payment method. The "Gérer" card was removed.
- **Account deletion**. The danger zone was removed.
- **Signup** ("Essai gratuit 30 jours"). The CTA was removed from Login.
- **Add or connect a shop**. The button was removed from the shop switcher.
- **Documentation**. The item was removed from the account sheet.

## Dashboard

- **PDF export**. The button was removed.
- **`GET /dashboard/summary`: one call for the whole Accueil screen.** Today Accueil makes 13
  requests (sent concurrently since the performance pass, but each still costs a round trip
  and server work):
  - `/auth/me`;
  - `/dashboard/metrics`, `/widgets`, `/insights`, `/top-products` (all with `day`);
  - `/dashboard/status`, `/dashboard/charts` (30 days);
  - `/shops/{id}/goals`, `/stock-depletion`, `/restock?urgency=week`, `/alerts/stats`, `/shops`;
  - `/orders` for the day, up to 3 pages, only to bucket revenue by hour.

  A single endpoint taking `day=today|yesterday` would return the same blocks, plus the
  two figures the app approximates:
  - **hourly revenue**: 24 tax-excluded totals, replacing the order pages;
  - **revenue at risk over 7 days**, replacing the `/restock` estimate.

  The app would then load Accueil in one round trip (about 0.3 s instead of the slowest of
  13).

## Not an API: needs a native plugin

- **Forcing light or dark appearance.** The app always follows the system appearance, so the
  Clair/Sombre picker was removed from Profile. Overriding it needs a plugin that sets `overrideUserInterfaceStyle` on iOS and
  `AppCompatDelegate.setDefaultNightMode` on Android.
