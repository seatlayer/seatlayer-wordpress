=== SeatLayer – Seating Chart, Seat Map & Reserved Seating Tickets ===
Contributors: navincse
Tags: seating chart, ticketing, event tickets, reserved seating, seat map
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.3.0
License: MIT
License URI: https://opensource.org/licenses/MIT

Sell event tickets with a seating chart on your site. Buyers pick their exact seats and pay into your own payment account.

== Description ==

**Sell seats, not only tickets, on your own WordPress site.** Visitors open your seating chart, pick their exact seats and pay. The money goes into your own payment account, and every buyer gets their tickets by email.

It is made for events where people have a seat: theatre, concerts, dance and school shows, dinner shows, clubs and stadiums.

[Try the seat map](https://app.seatlayer.io/demo/play/grand-theatre) · [Setup guide with pictures](https://docs.seatlayer.io/integrations/wordpress/) · [Pricing](https://seatlayer.io/pricing/)

= What you get =

* **A seating chart on any page.** Or an event card with a Book now button that opens the chart in a popup.
* **The exact seat.** Buyers see free seats, prices and the view from a seat in 3D. Or they ask for the best seats together.
* **No seat sold twice.** Seats are kept while a buyer pays, and go back on sale if they don't.
* **Your money goes to you.** 14 payment gateways, Stripe, PayPal and Square among them, each with your own account.
* **Tickets with a QR code.** One for every seat, by email and as a PDF. Scan them at the door with the SeatLayer app for iPhone and Android, or in a phone browser.
* **Sales to your members.** Whoever is signed in on your site buys with their name and email filled in. An event can be for members only.
* **Rows, tables, booths and standing areas** in one chart, with wheelchair seats, ticket types such as Adult and Child, and discount codes.

= How it works =

1. In SeatLayer, draw your venue or start from a template, and create your event.
2. Connect your payment gateway.
3. In WordPress, add the **SeatLayer seating chart** block to a page and choose the event.

= What it costs =

The plugin is free. SeatLayer costs $0.50 for each confirmed ticket, and your first 25 tickets are free. There is no subscription and no percentage. Your payment gateway charges its own fee.

= Block and shortcode =

Use the block in the WordPress editor, or a shortcode in Elementor and other page builders:

`[seatlayer_chart event="your-event"]`

`[seatlayer_chart event="your-event" show="card"]`

* `show`: `map` for the seating chart, `card` for the event with a button, `button` for the button alone, `look` for a chart to look at, with a button.
* `open`: what the button opens, `popup` or `page` for your ticket site.
* `button_text`, `height`, `max_selection`, `locale` and `currency` are optional. The [guide](https://docs.seatlayer.io/integrations/wordpress/) explains each one.

== Installation ==

1. Install and activate the plugin.
2. Make a free account at [SeatLayer](https://app.seatlayer.io/). Create your seating chart and your event, and connect your payment gateway under **Payments**.
3. In SeatLayer, open **Developer → Embed** and add the address of your site. Buyers who pay on a gateway's own page then come back to your page.
4. In WordPress, add the **SeatLayer seating chart** block to a page and paste your event key.
5. Try it with a test booking, then publish the page.

A secret key under **Settings → SeatLayer** is optional. With it you choose events from a list, and can sell to your members.

== Frequently Asked Questions ==

= Is it free? =

The plugin is free and open source. SeatLayer costs $0.50 for each confirmed ticket, and the first 25 are free.

= Do I need a SeatLayer account? =

Yes, a free one. You make your seating chart, events and prices there, and see your orders. WordPress shows the chart and sells the seats.

= Which payment gateways can I use? =

Stripe, PayPal, Square, Braintree, Authorize.Net, Checkout.com, Mollie, Razorpay, Tap, Mercado Pago, Xendit, Flutterwave, Paystack and iyzico. You use your own account, and the money goes straight to it.

= Can only my members buy? =

Yes. Turn on **Members only** for the event in SeatLayer, and choose in the plugin's settings where people sign in. Everyone can look and choose seats. Book now asks them to sign in, and they come back to the same seats. It works with plugins that sign people in as WordPress users, such as ARMember, Ultimate Member and WooCommerce.

= Does it work with WooCommerce? =

Both run on the same site. Tickets are paid in the SeatLayer checkout, not in the WooCommerce cart, and make no WooCommerce order.

= Does it work with Elementor and other page builders? =

Yes. Paste the shortcode into any builder that accepts shortcodes.

= Can I draw the seating chart inside WordPress? =

You draw it in SeatLayer, from a template or from your floor plan. Then you show it on any WordPress page.

= Does it work on phones? =

Yes. Buyers move the chart with a finger, zoom in and tap a seat. It speaks 43 languages.

= Do buyers see the view from their seat? =

Yes, in 3D, in browsers that support it. The very largest stadiums show the flat map only.

= Can I also sell at the counter? =

Yes, in your SeatLayer account. The counter sells from the same chart, so a seat sold there is gone from your website at once.

= Can I sell tickets without seats? =

A standing area works inside a seating chart. For an event with no chart at all, use another plugin.

= Will it slow down my site? =

The chart's code loads only on pages that show a chart, a card or a button.

= Is my secret key safe? =

It stays on your server and is never sent to visitors. Anyone with access to your database can read it. You can also set it in wp-config.php as `SEATLAYER_SECRET_KEY`, or use none.

== External services ==

The seating chart and the ticket sale run on [SeatLayer](https://seatlayer.io/), so the plugin connects to it and needs a SeatLayer account. Here is what is sent, and when. SeatLayer's [privacy policy](https://seatlayer.io/privacy/) says what happens with it.

* **A page with a chart, card or button** loads a script from `app.seatlayer.io` and the seating chart from `cdn.seatlayer.io` (behind a button, once it is pressed), and reads the event, its prices and free seats from `api.seatlayer.io`. These see the visitor's IP address and browser, as every website does. A short technical report says how fast the chart loaded, or why it did not. It names no visitor and no seat.
* **When somebody buys**, SeatLayer gets the seats, the email address, the name if given, and what else your event asks for. It also gets the address of the page, to bring the buyer back, and a random ID of the browser tab, to limit how many seats one buyer can keep.
* **The payment** is taken by your own payment gateway. It gets the amount, the currency and the buyer's email. Card details go straight to it, never through this plugin or your database. If your site's address is not added in SeatLayer, a buyer who pays on the gateway's own page ends on SeatLayer's confirmation page.
* **If you save a secret key**, your server uses it to list your events in the editor.
* **If you choose where people sign in**, your server sends SeatLayer the email address, name and member ID of a visitor who is signed in, when they use a chart or open your ticket site, and tells it when they sign out. Nothing is sent for anyone else.
* **After a paid order**, the script tells the ad tags that are already on your page (Meta Pixel, TikTok Pixel, Google tag or Tag Manager) the event, the amount, the number of tickets and a code for the order. It adds no tag of its own. The payment can also carry what those tags stored in the browser: Meta's `_fbp` and `_fbc`, TikTok's `_ttp` and click ID. SeatLayer keeps these, with the buyer's IP address and browser, only if you set up server events for Meta or TikTok there.
* **A visitor's no counts.** The ad tags hear nothing, and SeatLayer gets no ad IDs, after a no in a consent plugin that works with the WP Consent API, or from a browser that asks not to be tracked. Without such a plugin, SeatLayer keeps the ad IDs only for visitors outside the EU, the UK and Switzerland.
* **One cookie, `sl_consent`**, holds the visitor's yes or no for your ticket site. It is set only if your buttons open the ticket site and your consent plugin works with the WP Consent API.

== Screenshots ==

1. Buyers pick their exact seats in a popup over your page.
2. Your events on your own page, each with a Book now button.
3. The seating chart on the page itself, with free seats and prices.
4. The hall in 3D, with the view from every seat.
5. A member who is signed in buys with their name and email filled in.
6. On a phone: the event, the seats and the checkout.
7. The block in the WordPress editor.
8. The settings: where people sign in, and what Book now opens.

== Changelog ==

= 0.3.0 =
* New: a Book now button or an event card, which opens the seating chart in a popup or on your ticket site.
* New: people who are signed in on your site buy with their name, email and member ID.
* New: events for members only. Everyone can choose seats, and Book now asks them to sign in.
* New: a seating chart only to look at, with a Book now button.
* New: the ad tags on your page hear of each sale (Meta Pixel, TikTok Pixel, Google tag, Tag Manager). If your own code already sends sales, remove it, or they count twice.
* New: your ticket site follows the cookie choice made on your WordPress site.
* The secret key can be set in wp-config.php as `SEATLAYER_SECRET_KEY`.

= 0.2.9 =
* The checkout takes discount codes, and shows booking fees and group discounts.
* A new look for venues in 3D. A chart set to open in 3D now does so on your page.
* Your theme's styles no longer change the seating chart or the checkout.
* Wide and full width, chosen in the block toolbar, now work on the page.
* Tested with WordPress 7.2.

[All versions](https://github.com/seatlayer/seatlayer-wordpress/releases)
