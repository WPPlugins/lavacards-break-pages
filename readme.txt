=== lava.cards Break Pages for Whatnot ===
Contributors: lavacards
Tags: whatnot, live shopping, trading cards, breaks, woocommerce
Requires at least: 6.3
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.3
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect Whatnot and every break show gets its own page on your site, with a countdown, join button and spots crossed off live as they sell.

== Description ==

lava.cards Break Pages gives live card breakers a proper home for their shows on their own WordPress site, and keeps it up to date for you.

**Connect Whatnot once and it runs itself.** Paste a read-only key from your Whatnot shop and:

* Every show you schedule on Whatnot appears on your site with its title, start time and thumbnail
* Spots are crossed off as they sell, live on the page, with no refresh needed
* Random spots waiting for their draw are counted, and filled in once the draw lands
* Shows from Whatnot go "Live now" when you go live and "Ended" when you finish there
* Cancelled shows come off the site

**Spot lists, like on stream.** Save your spot lists once under Shows → Spot lists: type or paste them, pick a ready-made list, or connect a Google Sheet (one tab per break). Every spot shows as available until it sells on Whatnot, then it's crossed off. New Whatnot shows pick their list by themselves: from words in the show title ("Star Wars"), or the list your last show with the same title used. No list? The page shows the spots sold so far.

Each show page has:

* Show image, start time and a live countdown
* A big "Join on Whatnot" button (or "Watch live" once the show starts)
* A spot grid showing which spots are available and which are sold
* Prices per spot, spots left and the price range
* "Live now" and "Ended" badges that switch over on their own

Plus a Shows page listing your upcoming and past shows.

**Brings viewers in.**

* **Add to calendar** on every upcoming show: Google Calendar, or Apple / Outlook (.ics) with a 15-minute reminder
* **Proper share previews**: links shared on Instagram, Facebook, Discord or Messenger show the show image, title, start time and spots left (works alongside Yoast SEO and Rank Math)
* **Share button** that opens the phone's share sheet, or copies the link
* **Next show bar** at the top of every page with a countdown and the Join button, switching to "Live now" when you go live (can be turned off)
* **Find your spot**: a search box where buyers type a team, player or character and see every upcoming show where it's still open
* **"Only 3 spots left!"** badge and a bar showing how much has sold
* **Discord and Telegram announcements** when a show is booked, goes live, or is nearly sold out

**Sell from your shop too.** With WooCommerce, each show can be listed as a product (External/Affiliate) in the category you choose, with its image, price and a button to Whatnot or to the show page, in your own words. It stays up to date as the show changes and leaves the shop when the show ends.

**Not on Whatnot, or want a show by hand?** Add it under Shows → Add New.

**Quick to fill in.** Add spots one by one, paste a list (with prices if you like), or pick a ready-made list: NBA, NFL, MLB, NHL, AFL, NRL or numbered spots. Tick spots off as they sell. Duplicate last week's show in one click.

**Fits your site, or matches your stream.** Use your theme's colours, fonts and buttons, or pick one of the nine lava.cards board looks: Lava Neon, Stadium, Electric, Storybook, Hero, Arcade, Refractor, Cosmic and Treasure. Pick a default look and a different one for any show or spot list, e.g. Stadium for sports breaks, Refractor for Topps Chrome and Storybook for Lorcana.

**Make it yours.** Pick one of four header layouts (image left, image right, banner, or hero with the details over the image). Under Shows → Customise: button and highlight colours, tile size, how sold spots look (crossed off, SOLD stamp, faded or hidden), what shows (time, prices, spots left, Share, Add to calendar…) and every bit of wording visitors see. Fonts are bundled with the plugin; nothing is loaded from outside your site. Start times show in each visitor's own time zone. Works with block themes and classic themes.

**Put shows anywhere.** Use the Break Show, Break Shows List and Find a Spot blocks, or the shortcodes below. **Built for Elementor:** Break Show, Break Shows, Break Spots and Find a Spot widgets with full Style tab controls (colours, backgrounds, fonts, borders, spacing for every part) and "this page's show" for Theme Builder templates.

* `[lava_shows]` lists upcoming shows. Options: `limit="6"`, `when="upcoming|past|all"`, `columns="1-4"`.
* `[lava_show]` shows your next show with its spots. Add `id="123"` for a set show, `spots="no"` to hide the spots, `layout="side|side-rev|stack|overlay"` and `look="hero"` to change how it looks.
* `[lava_find_spot]` adds the Find your spot search. Option: `title="Find your team"`.
* `[lava_spots]` shows just the spot grid of the page's show (a show page or a shop product), or `id="123"`.

**Easy start.** A Get started page walks you through connecting Whatnot and picking a look, and can make a sample show so you see it working straight away.

**Found by Google.** Each show page includes event details (date, image, prices) that search engines understand.

Free, with no lava.cards account needed. Your site talks to Whatnot directly with your own key. Whatnot is a trademark of its owner; this plugin is not made by or connected with Whatnot.

= More Whatnot tools from lava.cards =

Everything in this plugin is free. The looks come from the lava.cards stream overlays, so if you want the same board on your stream, crossing spots off as they sell, try the lava.cards Whatnot tools: stream overlays, Pack & Ship (packing slips and shipping labels), Finance Manager, sold alerts and more, each with a 14-day free trial and no card needed. See [lava.cards/whatnot-tools](https://lava.cards/whatnot-tools/).

== External services ==

This plugin connects to the **Whatnot Seller API** (api.whatnot.com), only after you paste your own Whatnot key in Shows → Settings.

* What it's for: to list your scheduled, live and recent shows, and to read your recent orders and the items in them so sold spots can be crossed off.
* What is sent: your Whatnot key (in the request header) and requests for your own shows and orders. No visitor data is sent. Buyer names are not stored.
* When: when you connect or press "Check Whatnot now", every 5 minutes by WordPress's scheduler while connected, and at most once every 45 seconds (for the whole site) while someone has the page of a live show open. The page itself checks your own site every 20 seconds; only your site talks to Whatnot.
* Show thumbnails are downloaded once from images.whatnot.com into your Media Library.

It also reads **Google Sheets** (docs.google.com), only for spot lists you set to "Read it from a Google Sheet":

* What it's for: to read the sheet's tab names and the spot names and prices in a tab.
* What is sent: a plain request for the sheet's public view and CSV export. No key or visitor data is sent. The sheet must be shared as "Anyone with the link can view".
* When: when you save the list, and every 5 minutes while a show using it is coming up or live.
* Google's terms and privacy policy: [Terms](https://policies.google.com/terms), [Privacy](https://policies.google.com/privacy).

It posts to **Discord** (a Discord webhook at discord.com, or the older discordapp.com, ptb.discord.com and canary.discord.com webhook addresses Discord also gives out) and/or **Telegram** (api.telegram.org), only if you add a Discord webhook or a Telegram bot in Shows → Settings → Announcements:

* What it's for: to announce your shows in your own Discord channel or Telegram chat.
* What is sent: the show's title, start time, spots left, links to the show page and Whatnot, and the show image link. No visitor data is sent.
* When: when a show is booked, goes live, or has only a few spots left (as you choose), checked every 5 minutes, and when you press "Send a test post".
* Discord's [Terms](https://discord.com/terms) and [Privacy policy](https://discord.com/privacy); Telegram's [Terms](https://telegram.org/tos) and [Privacy policy](https://telegram.org/privacy).

Whatnot's [Terms of service](https://www.whatnot.com/terms), [Privacy policy](https://www.whatnot.com/privacy) and [Seller API documentation](https://developers.whatnot.com/). Disconnect at any time in Shows → Settings; uninstalling the plugin deletes the key.

Links only (nothing is sent until a visitor clicks): "Add to calendar" opens Google Calendar (calendar.google.com) with the show's title, time and link filled in, so the visitor can save it. Google's [Terms](https://policies.google.com/terms) and [Privacy policy](https://policies.google.com/privacy).

== Installation ==

1. Install and activate the plugin, then open Shows → Get started: connect Whatnot, pick a look and make a sample show.
2. A Shows page is made for you, listing your shows. Add it to your menu.
3. Go to Shows → Settings and connect Whatnot: on a computer open whatnot.com/dashboard/developer, press Generate new token (No expiration), turn on Read for Shows and Orders, and paste the key. Your shows come in straight away.
4. Optional: open a show and load its spot list so visitors see which spots are still open.
5. Optional: pick a look and currency in Settings, and colours, wording and more in Shows → Customise.

== Frequently Asked Questions ==

= How are sold spots matched to my spot list? =

From the title of what sold on Whatnot, e.g. "Prizm Hobby Case - Boston Celtics" crosses off "Boston Celtics". Case, accents, brackets like (RC), "Other Phoenix Suns" and LA / Los Angeles are allowed for. Anything that sold but isn't on your list is listed under "Also sold" so you can fix the name.

= How often does it update? =

Every 5 minutes in the background. While someone has the page of a live show open, the page checks for changes every 20 seconds, and the plugin asks Whatnot for new sales at most once every 45 seconds for the whole site.

= How do I use a Google Sheet for my spots? =

Put spot names in column A (and prices in column B if you like), one tab per break. Share the sheet as "Anyone with the link" (Viewer). In Shows → Spot lists → Add New List, choose "Read it from a Google Sheet", paste the link and pick the tab. Changes in the sheet come through within 5 minutes.

= How does a new Whatnot show pick its spot list? =

Give a list some title words, e.g. "Star Wars" or "Prizm Basketball". A new show whose title has all the words of a phrase uses that list. Otherwise it uses the list of your last show with the same title (hype words like "Spots Live!" are ignored). You can always change it on the show.

= Can I mark a spot sold by hand? =

Yes, for spots typed into the show itself (Spot list: "Spots for this show only"): tick Sold and press Update.

= Where do I get the Whatnot link for a show I add by hand? =

On Whatnot, open your scheduled show, tap Share and copy the link. Paste it into Show details → Whatnot link.

= When does a show say "Live now" and "Ended"? =

Shows from Whatnot follow Whatnot: "Live now" when you go live and "Ended" when you end the show there. Shows you add by hand are live from their start time for the show length set in Settings (4 hours unless you change it). On any show, tick "Show has finished" to end it straight away.

= My theme shows the show image twice =

The plugin hides the theme's own featured image on show pages, as the show card already shows it. If your theme still shows it twice, let us know which theme you use. To keep the theme's image instead, add `add_filter( 'lavabp_hide_theme_featured_image', '__return_false' );`.

= Why does the show editor look like the classic editor? =

So the start time, Whatnot link and spots sit right on screen. To use the block editor for shows, add `add_filter( 'lavabp_use_block_editor', '__return_true' );`.

= My site gets few visitors. Will sold spots still update? =

WordPress runs its scheduler when someone visits the site, and anyone watching a live show's page keeps it updating. For a fully reliable 5-minute sync, set up a real cron job for wp-cron.php (most hosts have a one-click option).

= Does it work with Elementor? =

Yes. Search "Break" in the Elementor panel for four widgets: Break Show, Break Shows, Break Spots and Find a Spot. Every part can be styled on the Style tab (colours, backgrounds, fonts, borders, spacing), each widget can pick a look, a header layout and its own wording, and "This page's show" makes them work in Elementor Pro Theme Builder templates for show pages and shop products.

= Can I sell shows in my WooCommerce shop? =

Turn on Shows → Settings → WooCommerce shop and each show is listed as an External/Affiliate product in the category you choose, with its image, lowest price, live spot grid and a button to Whatnot (or to the show page) in your own words. Nothing is paid for in your shop; the sale happens on Whatnot.

= How do I post shows to Discord or Telegram? =

Add a Discord webhook (channel settings → Integrations → Webhooks) and/or a Telegram bot token and channel in Shows → Settings → Announcements, then press "Send a test post". Each show is posted when it's booked, when it goes live and when it's nearly sold out (you choose which).

= Is this made by Whatnot? =

No. lava.cards Break Pages is made by lava.cards, a card breaker in Australia, and uses Whatnot's Seller API with your own key. It is not made by, endorsed by or connected with Whatnot.

= Can developers change the data? =

Yes. `lavabp_show_data` filters a show's data before it is displayed, `lavabp_list_query` filters the listing query, `lavabp_spot_presets` filters the ready-made spot lists and `lavabp_wrapper_class` adds classes.

== Screenshots ==

1. A show page in the Lava Neon look: countdown, Join button, spots left and the live spot grid.
2. The nine board looks, from the lava.cards stream overlays.
3. Four header layouts: image left, image right, banner and hero.
4. Get started: connect Whatnot, pick a look, make a sample show.
5. Shows → Customise: layout, colours, what shows, spot grid and wording.
6. Settings: connect Whatnot, Discord and Telegram announcements, and shop products in WooCommerce.
7. A show listed in a WooCommerce shop, with its spot grid under the button.
8. Find your spot: buyers search a team and see every show where it's still open.

== Credits ==

Bundled fonts (SIL Open Font License 1.1, see assets/fonts/OFL.txt): Bricolage Grotesque, Space Grotesk, Oswald, Bebas Neue, Chakra Petch, Fredoka, Bangers, Rajdhani, Cinzel, and renamed subsets of Press Start 2P ("LBP Pixel"), Orbitron ("LBP Orbit") and Pirata One ("LBP Pirate").

== Changelog ==

= 1.0.3 =
* Renamed to lava.cards Break Pages for Whatnot (slug lavacards-break-pages).
* Clearer readme on update timing and when shows go live and end; external services documented in full.
* Safer JSON-LD output; the setup reminder no longer shows on the Dashboard.

= 1.0.2 =
* Tidier handling of saved spot lists (Plugin Check).

= 1.0.1 =
* Show cards: the See spots link and Join button line up along the bottom of every card. In Elementor, choose bottom or straight under the text, and left, centre, right, side by side or full width.

= 1.0.0 =
* First release on WordPress.org.
* Whatnot shows on your site automatically, with countdown, Join button and spots crossed off live as they sell.
* Spot lists: typed, ready-made or from a Google Sheet.
* Nine board looks, four header layouts, Shows → Customise, and full Elementor styling.
* Add to calendar, share previews, next show bar, Find your spot, "Only N spots left" badge.
* Discord and Telegram announcements, WooCommerce products, Get started page with a sample show.
