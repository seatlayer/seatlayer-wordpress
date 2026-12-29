# SeatLayer Seating Chart Plugin for WordPress: sell reserved seats on your site

[![Plugin checks](https://github.com/seatlayer/seatlayer-wordpress/actions/workflows/ci.yml/badge.svg)](https://github.com/seatlayer/seatlayer-wordpress/actions/workflows/ci.yml)
[![WordPress plugin](https://img.shields.io/wordpress/plugin/v/seatlayer-seating-charts.svg)](https://wordpress.org/plugins/seatlayer-seating-charts/)
[![License: MIT](https://img.shields.io/badge/license-MIT-111827.svg)](LICENSE)

The official WordPress seating chart plugin for SeatLayer. It adds interactive
seating charts and seat maps to WordPress for event ticket sales with reserved
seats. Buyers choose exact seats or find a group with Best Available, explore 3D for venues up to 60,000 seats on supported devices, and pay through SeatLayer's
checkout, with ticket money paid to the organizer's own account.

Create theatre, auditorium, concert and dinner-show layouts in SeatLayer, then
publish them on WordPress with a Gutenberg block or shortcode.

![SeatLayer interactive seating charts](.wordpress-org/banner-1544x500.png)

## What SeatLayer is

SeatLayer is reserved-seat ticketing and seating software: organizers sell with hosted checkout,
a box office, door check-in and season tickets, and platforms add the same seat maps, with 3D
seat views, through the SeatLayer SDK and API. One chart drives the 2D map, the 3D venue and the
view from each seat (3D for venues up to 60,000 seats; the 2D map benchmarked at 200,000 seats).

[Website](https://seatlayer.io/) · [For developers](https://seatlayer.io/developers/) ·
[Season tickets](https://seatlayer.io/season-tickets/) · [Pricing](https://seatlayer.io/pricing/) ·
[Live demo](https://seatlayer.io/demo/)

This repository holds the WordPress plugin. The plugin shows single events; it
has no season ticket block.

## Try it

[SeatLayer plugin on WordPress.org](https://wordpress.org/plugins/seatlayer-seating-charts/) ·
[WordPress seating chart integration guide](https://docs.seatlayer.io/integrations/wordpress/) ·
[WordPress reserved-seating features](https://seatlayer.io/integrations/wordpress/) ·
[SeatLayer dashboard](https://app.seatlayer.io/) ·
[Buyer seat-map demo](https://app.seatlayer.io/demo/play/grand-theatre) ·
[All live demos](https://seatlayer.io/demo/)

**Start here:** [Quickstart](https://docs.seatlayer.io/start/quickstart/) · [Holds and checkout](https://docs.seatlayer.io/buyer-sdk/holds-and-checkout/) · [WordPress guide](https://docs.seatlayer.io/integrations/wordpress/) · [SDK catalog](https://docs.seatlayer.io/sdk-catalog.json) · [Pricing](https://seatlayer.io/pricing/): $0.50 per ticket, your first 25 free.

## Quick start

Setup is self-serve with no approval step. The plugin is free; SeatLayer charges
$0.50 per confirmed ticket, with your first 25 tickets free and no subscription.
See [pricing](https://seatlayer.io/pricing/).

1. Install and activate **SeatLayer – Seating Chart, Seat Map & Reserved Seating Tickets** from WordPress.org.
2. Create a venue, chart, event, ticket tiers, and any offers in the
   [SeatLayer dashboard](https://app.seatlayer.io/).
3. Set up payments under **Payments**. SeatLayer supports 14 payment gateways,
   including Stripe, PayPal and Square, and ticket money is paid to your own
   account ([all 14](https://seatlayer.io/payments/)).
4. Add the **SeatLayer seating chart** block to a WordPress page.
5. Enter or select the event and publish the page.

The public chart needs only the event key. A SeatLayer secret key is optional
and is used server-side only: for the block editor's event dropdown, and for
[selling to members](#sell-to-members).

## Shortcode

```text
[seatlayer_chart event="ev_123" locale="en" currency="USD"]
```

`event` is required. `height` (320 to 2000, default 640) and `max_selection`
(1 to 50, default 10) are also accepted, and `locale` and `currency` are passed
through to the seat picker. Currency is a display fallback; event prices remain
authoritative.

For an event card or a button in place of the seat map:

```text
[seatlayer_chart event="ev_123" show="card" button_text="Book now"]
```

| Attribute | Values | What it does |
| --- | --- | --- |
| `show` | `map` (default), `look`, `card`, `button` | The seat map on the page, the seat map to look at with a button, the event with a button, or the button alone |
| `open` | `popup`, `page` | The button opens the seat map in a popup, or the event on your ticket site. What the settings say when left out |
| `button_text` | Any words | The words on the button. `Book now` in the event's language when left out |

See [the WordPress.org readme](readme.txt) for the complete requirements,
external-service disclosures, and frequently asked questions.

## The buyer experience

- Interactive venue maps with live seat availability
- Exact-seat selection with section, row, seat, and price details
- Reserved rows, tables, booths and mixed general-admission areas
- Accessible-seat labels and floor navigation from the published chart
- Best-available seating for buyers who want a suitable group together
- Interactive 3D with the view from each seat, for venues up to 60,000 seats,
  on supported browsers and devices, with the complete 2D picker as
  fallback
- Ticket tiers, prices, and active offers shown in the selection journey
- Temporary seat holds that protect the buyer while they check out
- Responsive controls designed for desktop and mobile screens
- Chart branding and category colours configured in SeatLayer
- Payment into the organizer's own account, through one of SeatLayer's 14 payment gateways
- Email ticket confirmation after a completed order

Seat availability, holds, prices, offers, and order totals remain authoritative
on SeatLayer's servers. The WordPress page presents the experience without
duplicating ticketing state in the WordPress database.

See [interactive 3D seat views](https://seatlayer.io/3d-seat-map/) and
[best-available seat selection](https://docs.seatlayer.io/buyer-sdk/best-available/)
for the buyer workflows. The same seat map has a public
[200,000-seat stadium demo](https://app.seatlayer.io/demo/play/century-stadium-200k)
with [published measurements](https://docs.seatlayer.io/platform/renderer-performance/);
evaluate your own chart, WordPress theme and target devices before opening sales.

## For organizers

- Add a chart with the **SeatLayer seating chart** block, including wide/full
  alignment where the WordPress theme supports it
- Use `[seatlayer_chart event="ev_..."]` in shortcode-based builders
- Select events from a dropdown after adding an optional SeatLayer secret key
- Keep using event keys without storing a secret key in WordPress
- Load the SeatLayer browser SDK only on pages that contain a seating chart, with no inline JavaScript, so it
  works under a strict Content Security Policy
- Manage venue layouts, ticket types, pricing, offers, orders, and issued
  tickets from the SeatLayer dashboard

## Checkout

The chart and the checkout both run on the WordPress page. Some gateways take
payment on the page itself. A gateway that opens its own secure checkout
returns the buyer to the same WordPress page once you add your site's address
in SeatLayer; until then, the buyer finishes on SeatLayer's confirmation page.

## Sell to members

Under **Settings → SeatLayer**, choose where people sign in on your site: the
WordPress sign-in page, or the login page of your membership plugin. Whoever is
signed in buys as themselves: name and email are filled in, and the order has
their member ID. Everyone else still buys as a guest.

For an event that is for members only, everyone can look at the seat map and
choose seats. Until they are signed in, the button says Book now and asks for the
sign-in. They come back to the same seats.

1. In SeatLayer, make a Custom key with **Read events** and **Sign customers in**,
   and add your site under **Embed domains**.
2. In WordPress, save the key and choose where people sign in. **More settings**
   has the user roles that count as members.
3. Press **Check now** on the same screen. It says in words what is missing.
4. If you also sell on your ticket site, save the sign-in address shown there in
   SeatLayer, under **Settings → Customer accounts → Member login**.

The pages themselves stay the same for every visitor, so a page cache can keep
them. Who is signed in is asked separately, when someone uses the seat map.

On your ticket site, signing in also opens the tickets bought with the same email
address. So a member opens one link sent to that address before they are first
signed in there, unless your site already checks every address (**More
settings**). The seat map on your own page never asks for it. Two filters let a
site decide for itself:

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

## Frequently asked questions

### How do I sell tickets with seat selection on WordPress?

Install the free SeatLayer plugin, set up your venue and event in your SeatLayer
account, and add the SeatLayer seating chart block or the `[seatlayer_chart]`
shortcode to any page. Buyers pick exact seats or a group with Best Available,
can look at the venue in 3D for venues up to 60,000 seats, and keep their seats
on hold while they pay. Checkout supports 14 payment gateways, including Stripe,
PayPal and Square, and ticket money is paid to your own account. SeatLayer
charges $0.50 per ticket, with your first 25 free.

### Is there a WordPress event ticketing plugin with a seat map?

Yes. SeatLayer puts a live seat map on any WordPress page, with
numbered seats, tables, booths and standing areas, and SeatLayer runs the
checkout, orders, QR and PDF tickets and the confirmation email. You design
venues in the SeatLayer Venue Designer and manage events, prices and orders in your
SeatLayer account, so no ticket data is stored in WordPress.

### Can I use my own payment provider?

Yes. SeatLayer supports 14 payment gateways, including Stripe, PayPal and
Square, and ticket money is paid to your own account rather than collected on
your behalf. SeatLayer works out the amount from its own hold records and never
accepts a price from the WordPress page. Need a payment gateway that is not among the 14? Ask SeatLayer to add it.

### Can buyers see the view from their seat in 3D?

Yes. Every chart for venues up to 60,000 seats opens in 3D with the view from
each seat, with no extra modelling and no extra charge. Buyers switch between
the seat map and 3D on supported browsers and devices, and the 2D map is always
there.

### Can I sell at the box office and scan tickets at the door?

Yes, from your SeatLayer account. Staff sell at the counter from the same live
seat map and print on an 80 mm roll or A4, and a seat sold at the counter is
gone from your WordPress page at once. At the door, staff scan each ticket with
the SeatLayer app for iPhone or Android, or any phone browser. All of this is included in the
$0.50 ticket price.

### Does this work with WooCommerce?

The plugin can run on a site that also uses WooCommerce. SeatLayer ticket
purchases run through the organizer's own payment account and do not create
WooCommerce cart line items or orders. Customers who are signed in to WooCommerce
can buy as [members](#sell-to-members).

### Can two people buy the same seat?

No. A temporary hold gives each selected seat to one buyer while they check
out, and only one hold can exist per seat. If the buyer does not pay in time,
the hold expires and the seat returns to sale. If a payment arrives after its
hold expired and the seats can no longer be booked, the buyer is refunded
automatically and the order is flagged in your SeatLayer dashboard.

## Continue your WordPress integration

- [Read the WordPress seating chart integration guide](https://docs.seatlayer.io/integrations/wordpress/)
  for setup, block usage, and checkout configuration on a live site.
- [Choose the right SeatLayer integration](https://docs.seatlayer.io/start/choose-an-integration/)
  before deciding between the WordPress plugin, a hosted event page, and a
  custom checkout.
- [Sell tickets on your own website](https://seatlayer.io/sell-tickets-on-your-website/)
  with the seat map on your pages and SeatLayer's checkout.
- [Design the venue in the SeatLayer Venue Designer](https://seatlayer.io/venue-designer/)
  from a template, your floor plan or an SVG or DXF file, or describe the venue to a chat
  AI and paste the venue file it writes.
- [Sell at the box office and check tickets in at the door](https://seatlayer.io/box-office/)
  from the same live seat map in your SeatLayer account.
- [Connect seat holds to secure server-side checkout](https://docs.seatlayer.io/buyer-sdk/holds-and-checkout/)
  when you need a gateway or cart the plugin does not cover.
- [Run the complete checkout example](https://docs.seatlayer.io/examples/complete-checkout/)
  to see a buyer hold id connected to payment and idempotent booking.
- [Compare SeatLayer's mobile seat map SDKs](https://docs.seatlayer.io/buyer-sdk/mobile/)
  when the same events also need a React Native, Flutter, iOS, or Android app.
- [Explore the 3D seating chart for web buyers](https://seatlayer.io/3d-seat-map/)
  available through the picker on supported browsers and devices.
- Use the [developer integration toolkit](https://github.com/seatlayer/seatlayer-ai-toolkit)
  and [agent-readable documentation index](https://docs.seatlayer.io/llms.txt)
  when building a custom SeatLayer integration.
- [Report a plugin issue](https://github.com/seatlayer/seatlayer-wordpress/issues)
  or ask a question about the WordPress integration.

## SeatLayer SDK ecosystem

| Surface | Package or source |
| --- | --- |
| WordPress | [`seatlayer-seating-charts`](https://wordpress.org/plugins/seatlayer-seating-charts/) (this plugin) |
| JavaScript | [`@seatlayer/js`](https://www.npmjs.com/package/@seatlayer/js) |
| React | [`@seatlayer/react`](https://www.npmjs.com/package/@seatlayer/react) |
| Vue | [`@seatlayer/vue`](https://www.npmjs.com/package/@seatlayer/vue) |
| Angular | [`@seatlayer/angular`](https://www.npmjs.com/package/@seatlayer/angular) |
| React Native | [`@seatlayer/react-native`](https://www.npmjs.com/package/@seatlayer/react-native) |
| iOS | [`seatlayer-ios`](https://github.com/seatlayer/seatlayer-ios) |
| Flutter | [`seatlayer`](https://pub.dev/packages/seatlayer) |
| Android | [`seatlayer-android`](https://github.com/seatlayer/seatlayer-android) |
| Server SDKs | [Node.js, Python, PHP, Ruby, .NET, Java, and Go](https://docs.seatlayer.io/server-sdk/install/) |

## Scale evidence

Benchmarked on public 100,000-, 150,000- and 200,000-seat venue fixtures on 28 December 2026: 200,000 seats chart-ready in 0.53 s, desktop, SDK 1.8.0. Tested at 10,000 simulated concurrent buyers on one 12,000-seat event (18 September 2026): engine-side hold latency p99 9 ms, zero server errors. Method, fixtures and run files: https://github.com/seatlayer/seatlayer-performance. Live 200,000-seat stadium demo: https://app.seatlayer.io/demo/play/century-stadium-200k.

## Development

The plugin intentionally has no runtime Composer or npm dependency. WordPress's
HTTP layer handles the small server-side API surface, while the public seating
experience loads the exact `seatlayer-js@1.9.0` browser SDK release only when
required. Update `SEATLAYER_SDK_VERSION` and the documented CDN URL together
after verifying the new release.

Run the focused local checks:

```sh
for file in seatlayer.php uninstall.php includes/*.php; do php -l "$file"; done
node --check assets/js/frontend.js
node --check assets/js/block.js
php tests/settings-logic.php
php tests/members-logic.php
node tests/frontend-options.js
```

See [CONTRIBUTING.md](CONTRIBUTING.md) for contribution guidance and
[RELEASE.md](RELEASE.md) for the release procedure.

## Releases

GitHub is the source of truth. Publishing a non-prerelease GitHub Release runs
the focused checks, validates that the release tag matches the plugin and stable
versions, deploys that tag to the required WordPress.org SVN repository, and
attaches the installable ZIP to the GitHub Release.

WordPress.org still uses SVN behind the scenes; maintainers do not need to run
the normal SVN synchronization manually.

## License

[MIT](LICENSE) © SeatLayer
