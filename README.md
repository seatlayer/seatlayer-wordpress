# SeatLayer for WordPress: sell reserved seats on your site

[![Plugin checks](https://github.com/seatlayer/seatlayer-wordpress/actions/workflows/ci.yml/badge.svg)](https://github.com/seatlayer/seatlayer-wordpress/actions/workflows/ci.yml)
[![WordPress plugin](https://img.shields.io/wordpress/plugin/v/seatlayer-seating-charts.svg)](https://wordpress.org/plugins/seatlayer-seating-charts/)
[![License: MIT](https://img.shields.io/badge/license-MIT-111827.svg)](LICENSE)

![Sell the exact seat on your WordPress site](.wordpress-org/banner-1544x500.png)

Visitors open your seating chart, pick their exact seats and pay, all on your
WordPress page. The money goes into your own payment account, and every buyer
gets a ticket with a QR code by email.

[Install from WordPress.org](https://wordpress.org/plugins/seatlayer-seating-charts/) ·
[Setup guide with pictures](https://docs.seatlayer.io/integrations/wordpress/) ·
[Try the seat map](https://app.seatlayer.io/demo/play/grand-theatre) ·
[Pricing](https://seatlayer.io/pricing/)

| | |
| --- | --- |
| ![The seating chart in a popup, with two seats chosen](.wordpress-org/screenshot-1.png) | ![Three events, each with a Book now button](.wordpress-org/screenshot-2.png) |
| ![The hall in 3D](.wordpress-org/screenshot-4.png) | ![The event, the seats and the checkout on a phone](.wordpress-org/screenshot-6.png) |

## What it does

- **A seating chart on any page**, with a block or a shortcode. Or an event card
  with a Book now button that opens the chart in a popup.
- **The exact seat**: free seats, prices and the view from a seat in 3D, or the
  best seats together. Rows, tables, booths and standing areas in one chart.
- **Seats are kept while a buyer pays**, so nobody else can buy them.
- **14 payment gateways**, Stripe, PayPal and Square among them, each with your
  own account ([all 14](https://seatlayer.io/payments/)).
- **Your members buy as themselves**, and an event can be for members only.

The plugin is free. SeatLayer costs $0.50 for each confirmed ticket, and your
first 25 tickets are free.

## Set it up

1. Install and activate the plugin from WordPress.org.
2. In the [SeatLayer dashboard](https://app.seatlayer.io/), create your seating
   chart and your event, and connect your payment gateway under **Payments**.
3. Under **Developer → Embed**, add the address of your site. Buyers who pay on
   a gateway's own page then come back to your page.
4. Add the **SeatLayer seating chart** block to a WordPress page and enter the
   event key.

A secret key is optional and stays on your server. It fills the list of events in
the editor, and lets you [sell to your members](#sell-to-your-members).

## Shortcode

```text
[seatlayer_chart event="your-event"]
[seatlayer_chart event="your-event" show="card" button_text="Book now"]
```

| Attribute | Values | What it does |
| --- | --- | --- |
| `event` | The event key | Required |
| `show` | `map` (default), `look`, `card`, `button` | The seating chart, the chart to look at with a button, the event with a button, or the button alone |
| `open` | `popup`, `page` | The button opens the chart in a popup, or the event on your ticket site. Without it, the settings decide |
| `button_text` | Any words | The words on the button. Without it, `Book now` in the event's language |
| `height` | 320 to 2000, default 640 | The height of the chart in pixels |
| `max_selection` | 1 to 50, default 10 | The most seats one buyer can choose |
| `locale` | Such as `de` | The language of the chart |
| `currency` | Such as `USD` | Used only when the event has no currency of its own |

## Sell to your members

Under **Settings → SeatLayer**, choose where people sign in on your site. Whoever
is signed in then buys with their name and email filled in, and the order has
their member ID. Everyone else buys as a guest. For an event that is for members
only, everyone can choose seats, and Book now asks them to sign in. The
[guide](https://docs.seatlayer.io/integrations/wordpress/#sell-to-your-members)
has every step.

Two filters let a site decide for itself:

```php
// The club's own member number, or '' for someone who is not a member.
add_filter( 'seatlayer_member_id', function ( $id, $user ) {
	return (string) get_user_meta( $user->ID, 'member_number', true );
}, 10, 2 );

// Whether this user's email address is known to be theirs.
add_filter( 'seatlayer_email_confirmed', function ( $confirmed, $user ) {
	return $confirmed || (bool) get_user_meta( $user->ID, 'email_verified', true );
}, 10, 2 );
```

The pages stay the same for every visitor, so a page cache can keep them. Who is
signed in is asked separately, when someone uses the chart.

## Good to know

- Seats, prices, orders and tickets are kept in SeatLayer, not in your WordPress
  database.
- The code of the chart loads only on pages that show an event. There is no inline
  JavaScript, so it works under a strict Content Security Policy.
- What is sent to SeatLayer, and when, is listed under *External services* in
  [readme.txt](readme.txt).
- For your own cart or checkout, use the
  [JavaScript, React, Vue or Angular SDK](https://seatlayer.io/developers/)
  in place of this plugin.

## Development

There is no build step and no Composer or npm dependency. The chart comes from the
exact `seatlayer-js@1.9.0` release on our CDN. Change `SEATLAYER_SDK_VERSION` only
to a release you have checked.

```sh
for file in seatlayer.php uninstall.php includes/*.php; do php -l "$file"; done
for file in assets/js/*.js; do node --check "$file"; done
php tests/settings-logic.php
php tests/members-logic.php
node tests/frontend-options.js
node tests/consent.js
```

[CONTRIBUTING.md](CONTRIBUTING.md) explains how the plugin is built, and
[RELEASE.md](RELEASE.md) how a version or a new listing goes to WordPress.org.
Found a problem? [Open an issue](https://github.com/seatlayer/seatlayer-wordpress/issues).

## License

[MIT](LICENSE) © SeatLayer
