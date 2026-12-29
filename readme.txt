=== SeatLayer – Seating Chart, Seat Map & Reserved Seating Tickets ===
Contributors: navincse
Tags: seating chart, ticketing, event tickets, reserved seating, seat map
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.3.0
License: MIT
License URI: https://opensource.org/licenses/MIT

Free WordPress seating chart plugin for reserved seating. Buyers pick exact seats on an interactive seat map and pay into your own account.

== Description ==

SeatLayer is a WordPress seating chart plugin for selling event tickets with
reserved seats. Add an interactive seat map to a page or post, let visitors
choose where they sit, and take payment into your own account.

Build theatre, auditorium, concert and dinner-show seating plans in SeatLayer,
then publish them on WordPress with a Gutenberg block or shortcode.

[Explore the WordPress seating chart features](https://seatlayer.io/integrations/wordpress/) ·
[Try the interactive seat selection demo](https://app.seatlayer.io/demo/play/grand-theatre)

= Scale evidence =

Tested on public venue files in December 2026: a 200,000-seat stadium is
ready to browse in 0.53 s on desktop. For buyers on one event at the same time,
see the stadium answer under Frequently Asked Questions. Method and every run:
https://github.com/seatlayer/seatlayer-performance ·
Try the live stadium demo: https://app.seatlayer.io/demo/play/century-stadium-200k

= Interactive seat maps and reserved seating =

* **Numbered seats and venue sections.** Show row, seat, section, price and
  availability for exact-seat selection.
* **Tables, booths and general-admission areas.** Combine reserved rows with
  other seating and capacity areas in one published venue chart.
* **Accessible seating and multiple floors.** Show your configured seat labels
  and floor layouts.
* **Best Available for groups.** Find a suitable group together using
  [best-available seat selection](https://docs.seatlayer.io/buyer-sdk/best-available/).

= 3D seat views and mobile seat selection =

Buyers can switch between the map and **interactive 3D**, with the view from
each seat, for venues up to 60,000 seats, on supported browsers and devices,
with a full 2D fallback. Explore SeatLayer's
[3D seating charts](https://seatlayer.io/3d-seat-map/).

The responsive picker adapts to the space on your page, with touch selection,
pinch-to-zoom and a mobile selection summary. Chart branding and category
colours come from your SeatLayer venue configuration.

= Live availability, ticket types and checkout holds =

* **Live seat availability** updates as inventory changes.
* **Ticket types and category pricing** show the options configured for the
  event, such as Adult, Child or Senior tickets.
* **Active event offers** appear in the buyer journey when configured in
  SeatLayer.
* **Temporary seat holds** protect the selected inventory during checkout,
  with a countdown and automatic release when a hold expires.
* **Confirmed bookings and ticket emails** follow successful payment into
  the organizer's own account.

SeatLayer manages inventory, payment totals and bookings centrally, without
duplicating ticket inventory in your WordPress database.

= A Book now button, a popup, or your ticket site =

Show an event card or a button on your page, one for each event if you like. It
opens the seat map in a popup over your page, or the event on your SeatLayer
ticket site. You choose once in the settings, and can choose differently for one
block. The seat map can also be on the page itself, or be there just to look at,
with live seats, prices and a Book now button.

= Sell to the members of your WordPress site =

Choose in the settings where people sign in on your site: the WordPress sign-in
page, or the login page of your membership plugin. Whoever is signed in buys as
themselves: name and email are filled in, and the order has their member ID.
Everyone else still buys as a guest.

For an event that is for members only, everyone can look at the seat map and
choose seats. Until they are signed in, the button says Book now and asks for the
sign-in. They come back to the same seats.

= Gutenberg block and seating chart shortcode =

Add the **SeatLayer seating chart** block in the WordPress editor, or use:

`[seatlayer_chart event="your-event" height="720" max_selection="6"]`

Set the event, height, maximum seat selection, `locale` and `currency`. For a
button, use:

`[seatlayer_chart event="your-event" show="card"]`

`show` is `map`, `look` (the map to look at, with a button), `card` or `button`. `open` is `popup`, or `page` for your ticket
site; without it, the button does what the settings say. `button_text` changes
the words on the button.
The block supports wide/full alignment where your theme provides it. Currency
is a display fallback; the event's configured prices remain authoritative.

Enter an event key or use an optional server-side secret key for an event
dropdown. Scripts and styles load only on pages containing a chart.

See the [WordPress seat map setup guide](https://docs.seatlayer.io/integrations/wordpress/)
for block settings and shortcode options.

= Accept payments into your own payment account =

Buyers pay on your WordPress page, and the money goes into your own account.
Some gateways take payment on the page itself. A gateway that opens its own
secure checkout returns the buyer to your page once you add your site's address
in SeatLayer; until then, the buyer finishes on SeatLayer's confirmation page.

SeatLayer supports 14 payment gateways, including Stripe, PayPal and Square.
Ticket money goes straight to your own account.

Manage venue layouts, events, ticket prices, offers, orders, refunds and ticket
delivery in the [SeatLayer dashboard](https://app.seatlayer.io/). Buyers get a
QR code and printable PDF ticket for every seat, and you can check tickets in at
the door from a phone browser.

= Pricing =

The plugin is free. Selling is self-serve with no approval step: you need a free
SeatLayer account, a published seating chart, an event and payments set up
under Payments. SeatLayer charges $0.50 per confirmed ticket, and your first 25 tickets
are free. There is no subscription and no percentage of the ticket price; your
payment gateway charges its own processing fee. See
[pricing](https://seatlayer.io/pricing/).

== Installation ==

1. Install and activate **SeatLayer – Seating Chart, Seat Map & Reserved Seating Tickets**.
2. Sign up free at [SeatLayer](https://app.seatlayer.io/), create and publish
   a venue chart, then create your event.
3. Set up payments under **Payments** in the SeatLayer dashboard. SeatLayer
   supports 14 payment gateways, including Stripe, PayPal and Square, and ticket
   money is paid to your own account.
4. Add the **SeatLayer seating chart** block or `[seatlayer_chart]` shortcode
   to a WordPress page and enter your event key.
5. Check the seating chart and checkout flow, then publish your event page.

A secret key under **Settings → SeatLayer** is optional. It enables the
editor's event dropdown and selling to your members; the public chart works with
the event key alone.

== Frequently Asked Questions ==

= Is the plugin free? =

Yes. The plugin is free and MIT licensed. SeatLayer charges $0.50 per confirmed
ticket, your first 25 tickets are free, and there is no subscription.

= Is this a WordPress seating chart plugin or a full ticketing plugin? =

Both, for seated events. WordPress renders the interactive seating chart and
the seat picker, and the buyer completes checkout through the organizer's own
payment account, so ticket money arrives in your own payment account. Venue
layouts, inventory, holds, orders and ticket delivery stay in SeatLayer, which
bills its hosted-ticket usage separately from your gateway's fees.

= Does it work with Elementor and other page builders? =

Yes. Use the block in the block editor, or paste the `[seatlayer_chart]`
shortcode into any builder or classic editor that accepts shortcodes, including
Elementor.

= Which payment gateways can buyers use? =

SeatLayer supports 14 payment gateways, including Stripe, PayPal and Square,
paid to your own account. Need a payment gateway that is not among the 14? Ask SeatLayer to add it.

= Do buyers get e-tickets with QR codes? =

Yes. Each buyer gets a confirmation email with a QR code and a printable PDF
ticket for every seat, and your staff scan tickets at the door with the
SeatLayer app for iPhone or Android, or any phone browser.

= Can I sell at the box office and scan tickets at the door? =

Yes, from your SeatLayer account. Staff sell at the counter from the same live
seat map and print on an 80 mm roll or A4, and a seat sold at the counter is
gone from your WordPress page at once. At the door, staff scan each ticket with
the SeatLayer app for iPhone or Android, or any phone browser. All of this is included in the
$0.50 ticket price.

= Can I sell tickets for a stadium or arena from WordPress? =

Yes. SeatLayer's seat map handles stadium charts: a 200,000-seat stadium is
ready to browse in 0.53 s on desktop. Tested at 10,000 simulated concurrent buyers on one 12,000-seat event (18 September 2026): engine-side hold latency p99 9 ms, zero server errors. Method, fixtures and run files: https://github.com/seatlayer/seatlayer-performance.
Also evaluate your own chart, WordPress theme and target devices before opening sales.

= Can buyers see the view from their seat in 3D? =

Yes. Every chart for venues up to 60,000 seats opens in 3D with the view from
each seat, with no extra modelling and no extra charge. Buyers switch between
the seat map and 3D on supported browsers and devices, and the 2D map is always
there.

= Can I create the seating plan inside WordPress? =

You draw it in the SeatLayer Venue Designer: start from a template, click your floor plan into seats, bring an SVG or DXF
file, or describe the venue to a chat AI and paste the venue file it writes. Then show the published chart on any WordPress page with the block or
shortcode. The plugin provides the buyer picker and display settings.

= Can I use table seating or general admission? =

Yes, within a published chart alongside reserved seats. A pure-GA event
without a chart uses a different ticketing flow.

= Can I use it for a large theatre, arena or stadium? =

The plugin uses SeatLayer's seat map. Read the
[large-chart renderer measurements](https://docs.seatlayer.io/platform/renderer-performance/)
for what it does on big venue charts: 200,000 seats chart-ready in 0.53 s on
desktop, with SDK 1.8.0. Those measure the seat map itself; also
evaluate your own chart, WordPress theme and target devices before opening sales.

= Does this integrate with WooCommerce checkout? =

It can run on a site that also uses WooCommerce. SeatLayer ticket purchases go
through the organizer's own payment account and do not create WooCommerce cart
line items or orders.

= Can only the members of my website buy? =

Yes. Turn on **Members only** for the event in SeatLayer, and choose in the
plugin's settings where people sign in. Everyone can look at the seat map and
choose seats. Until they are signed in, the button says Book now and asks for the
sign-in on your site. They come back to the same seats. It works with any plugin that signs people in as WordPress users.

= Why does a member get an email to confirm their address? =

Only on your ticket site, and only once. Signing in there also opens the tickets
bought with the same email address, and some plugins, such as WooCommerce, sign
people in before their address is checked. Setting a password by email counts. If
your site already checks every address, say so under **More settings** and nobody
gets that email. The seat map on your own page never asks for it.

= Can two buyers purchase the same seat? =

No. Only one active hold can own a seat, and an expired hold returns its seats
to sale. If a payment completes after its hold expired and the seat cannot be
booked, SeatLayer refunds the buyer automatically and flags the order.

= Where is my optional secret key stored? =

In your WordPress database, used server-side and never sent to visitors.
Database administrators can read it. You can set it in wp-config.php as
`SEATLAYER_SECRET_KEY` instead, or leave it blank and enter event keys directly.

= Can I build a custom seat booking integration? =

Yes. Developers who need their own buyer controls, cart or payment flow can use
the SeatLayer JavaScript seat map SDK and the seat booking API instead. This
plugin provides the hosted ticketing flow described above.

== External services ==

This plugin connects to SeatLayer's hosted seating and ticketing service. It
requires a SeatLayer account. These services are contacted during use:

**SeatLayer CDN (`cdn.seatlayer.io`)**

Loads the seating-chart renderer only on pages containing a chart, from
`https://cdn.seatlayer.io/seatlayer-js@1.9.0/seatlayer.js`.
The browser sends its normal IP address, user agent and referrer; the plugin
adds no visitor data to that script request.

**SeatLayer API (`api.seatlayer.io`)**

On chart load, fetches the layout and live availability. During selection and
checkout, creates seat holds and payment sessions. Requests include the event
key and selected inventory; payment also needs the buyer's email and optional
name. If the event asks for more, such as a phone number, answers to the organizer's
questions, a discount code or a yes to news by email, checkout sends what the
buyer enters. Hold requests carry a random ID that the browser tab keeps until
it closes; it limits how many seats one buyer can hold and says nothing about
who they are. Payment starts with the hold ID, and SeatLayer computes the amount from
its records. Checkout also sends the page URL so a card buyer returns to it; SeatLayer
only uses it if it matches a site address you added.

When a chart loads, or fails to load, the page also sends SeatLayer a short
technical report: the event key, loading times or the error, the number of seats
and the renderer version. It contains no buyer details and no seat choice.

If an administrator saves a secret key, the WordPress server uses it to list
events in the block editor. That key is not sent to visitors.

If an administrator chooses where people sign in, the WordPress server also tells
SeatLayer who is signed in: their email address, name and member ID. It does so
when a signed-in visitor uses a seat map or opens your ticket site, and when they
sign out. Nothing is sent for visitors who are not signed in.

When a payment for a paid ticket starts, it can also carry what your ad tags stored
in the browser: Meta's `_fbp` and `_fbc`, TikTok's `_ttp` and click ID, and the
page's address. SeatLayer keeps them, with the buyer's IP address and browser, only
if you set up server events for Meta or TikTok there, to tell them of the sale. Nothing is sent after a visitor's no: a
no to marketing or statistics cookies in a consent plugin that works with the WP
Consent API, or a browser that asks not to be tracked. If your site has no such
plugin, SeatLayer keeps them only for visitors outside the EU, the UK and
Switzerland.

**SeatLayer event card, button and event pages (`app.seatlayer.io`)**

A page with an event card, a button or a seat map loads a script from
`https://app.seatlayer.io/sl-event-widget@0.js`. For a card or a button, the
script reads the event's public details from the SeatLayer API, and loads the seat
map from the SeatLayer CDN when a visitor presses the button. After a paid order,
it tells the ad tags that are already on your page (Meta Pixel, TikTok Pixel,
Google tag or Tag Manager) of the sale: the event, the amount, the number of
tickets and a code that can't be turned back into the order. It adds no tag of its
own, and tells nothing after a visitor's no. A button that opens your ticket site leads
to the event's page at `https://app.seatlayer.io/e/EVENT`, or on your own ticket
site address.

If your buttons open your ticket site and your site has a consent plugin that works
with the WP Consent API, the plugin keeps the visitor's cookie choice in one more
cookie for your whole domain: `sl_consent`, with `granted` or `denied`. A ticket site
on your own domain follows it. It is written only after the visitor has answered.

If your site's address is not added in SeatLayer, a buyer who pays on a
gateway's own checkout page returns to `https://app.seatlayer.io/e/EVENT`,
SeatLayer's confirmation page. The URL carries the event key and a one-time
return code, not an amount, a hold ID or buyer details.

**The organizer's payment gateway (one of the 14 SeatLayer supports, such as Stripe, PayPal or Square)**

After seat selection, processes payment into the organizer's own payment
account. SeatLayer sends the amount, currency and buyer email needed for
payment. Card details go directly to the payment provider and never pass
through this plugin or your WordPress database.

[Stripe Privacy Policy](https://stripe.com/privacy) ·
[PayPal Privacy Statement](https://www.paypal.com/myaccount/privacy/privacyhub) ·
[Razorpay Privacy Policy](https://razorpay.com/privacy) ·
[Tap Privacy Policy](https://www.tap.company/en-kw/privacy) ·
[Mercado Pago (Mercado Libre) Privacy Statement](https://www.mercadolibre.com/privacy/privacy-notice) ·
[Xendit Privacy Policy](https://www.xendit.co/en/privacy-policy/) ·
[Flutterwave Privacy Policy](https://flutterwave.com/us/privacy-policy) ·
[Square Privacy Notice](https://squareup.com/us/en/legal/general/privacy) ·
[Braintree (a PayPal service) Privacy Statement](https://www.paypal.com/myaccount/privacy/privacyhub) ·
[Authorize.Net (a Visa company) Privacy Policy](https://www.visa.com/en-us/legal/privacy-policy) ·
[Checkout.com Privacy Notice](https://www.checkout.com/legal/privacy-notice) ·
[Mollie Privacy Statement](https://www.mollie.com/legal/privacy) ·
[Paystack Merchant Privacy Policy](https://paystack.com/privacy/merchant) ·
[iyzico Privacy Policy](https://www.iyzico.com/en/privacy-policy) ·
[SeatLayer Terms of Service](https://seatlayer.io/terms) ·
[SeatLayer Privacy Policy](https://seatlayer.io/privacy)

== Screenshots ==

1. Interactive seating chart on a WordPress page, with venue sections, category prices and live availability.
2. Seat map zoomed to individual numbered seats, with a chosen seat in the selection panel.
3. 3D seat view of the venue, so buyers can judge the view before they buy.
4. Checkout hold countdown protecting the selected seats while the buyer pays.
5. Mobile seat selection: touch seat map, numbered seats and the selection summary on a phone.
6. Stadium-scale seat map: a large arena chart in the same buyer renderer.
7. The SeatLayer seating chart block in the WordPress block editor, with its block settings.
8. The seating chart shortcode in the block editor, for classic and page-builder layouts.
9. Plugin settings page in wp-admin, with the optional server-side secret key and the step that returns card buyers to your page

== Changelog ==

= 0.3.0 =
* New: show an event card or a Book now button in place of the seat map, or the seat map to look at with a Book now button. It opens the seat map in a popup, or the event on your ticket site.
* New: people who are signed in on your site can buy as themselves, with their member ID on the order. Choose where they sign in under Settings > SeatLayer.
* New: events for members only sell on your WordPress page. Everyone can choose seats. Visitors sign in on your site when they press Book now, and come back to the same seats.
* New: a sale on your page reaches the ad tags your site already has: Meta Pixel, TikTok Pixel, Google tag or Tag Manager. If your own code sends the sale already, remove that code, or it counts twice.
* New: your ticket site follows the cookie choice made on your WordPress site, with a consent plugin that works with the WP Consent API.
* The secret key can be set in wp-config.php as SEATLAYER_SECRET_KEY.
* Update the pinned buyer SDK CDN release from 1.7.8 to the verified 1.9.0.

= 0.2.9 =
* Update the pinned buyer SDK CDN release from 1.2.1 to the verified 1.7.8.
* The checkout card takes discount codes, shows booking fees and group discounts, and says clearly what happened after a declined, refunded or repeated payment.
* 3D venues have a new look, and a chart set to open in 3D now does so on your page.
* Buttons for venue levels show the names you gave them.
* Your theme's styles for headings and paragraphs no longer change the seat map or the checkout card.
* Security and reliability improvements.
* The settings page shows a rejected key once instead of twice, and says where to add your site's address in SeatLayer.
* Wide and full alignment, chosen in the block toolbar, now take effect on the page.
* The block uses the current WordPress block version. Tested with WordPress 7.2.
* Describe the load report, the hold ID and the optional checkout answers under External services.

= 0.2.8 =
* Listing update: new plugin name and short description.
* Documentation and release metadata only; plugin behavior is unchanged.

= 0.2.7 =
* Checkout now always opens on your WordPress page. The redirect to SeatLayer's event page, which arrived with no seats in the cart, is removed, together with the "Let buyers pay without leaving this site" and "Checkout URL" settings.
* Update the pinned buyer SDK CDN release to the verified 1.2.1.

= 0.2.6 =
* Listing update: self-serve setup with no approval step, all seven supported payment gateways, current pricing, and new answers on price, page builders, gateways and QR tickets.
* Documentation and release metadata only; plugin behavior is unchanged.

= 0.2.5 =
* Refreshed listing screenshots for the block editor and settings screen.

= 0.2.4 =
* Add listing screenshots of the seat map, 3D seat view, mobile seat selection, hold countdown, block editor and shortcode.
* Update the pinned buyer SDK CDN release to the verified 0.92.5.
* Reword payment, scale and FAQ copy, and add seating chart and stadium answers.

= 0.2.3 =
* Detail seating chart features, 3D seat views, WordPress controls and setup answers.
* Add relevant demo, feature and developer documentation links.
* Pin the buyer SDK CDN to the verified 0.80.3 release.

= 0.2.2 =
* Refresh the plugin listing with clearer seating chart and seat map setup guidance.
* Document the Managed Ticketing account requirement and link the WordPress integration guide.
* Clarify checkout holds, WooCommerce coexistence, and browser SDK loading.
* Documentation and release metadata only; plugin behavior is unchanged.

= 0.2.1 =
* Documentation only. Refreshes the plugin listing text and the project
  README. No plugin behaviour changes.

= 0.2.0 =
* Add optional in-page checkout with hosted-checkout fallback.
* Return card buyers to the registered WordPress page after payment.
* Remove plugin settings on uninstall and translate chart error messages.
* Document external services and data sent.

= 0.1.0 =
* First release: seating chart block, shortcode and hosted payment handoff.
