=== DoorSplit ===
Contributors: doorsplit
Tags: events, tickets, live music, embed, ticketing
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage your DoorSplit organizations and events, and embed upcoming event listings with ticket purchase links on your WordPress site.

== Description ==

[DoorSplit](https://doorsplit.app) helps venues, bands, promoters, and event organizers sell tickets, split revenue, and manage the door — all from one platform.

This plugin connects your WordPress site to DoorSplit so you can:

* **Sign in** with your DoorSplit account (powered by EngagePlus authentication).
* **Manage organizations** — create and edit your bands, venues, or promoter groups.
* **Manage events** — create events with tiered pricing, set capacity, and publish.
* **Widget configurations** — save up to 3 widget configurations per organization with layout, theme, color, and display settings. Manage them from the admin panel.
* **Embed events** — display upcoming events on any page or post with a shortcode. Supports card grid, list row, and compact layouts. Visitors can browse events and purchase tickets inline or via redirect.
* **Shortcode builder** — visual shortcode builder in the admin panel to configure all widget options and copy the generated shortcode.

= Shortcode =

Display all upcoming events for an organization:

`[doorsplit_events org_id="YOUR_ORG_ID"]`

Display by organization slug:

`[doorsplit_events org_slug="your-org-slug"]`

Display a single event:

`[doorsplit_events event_id="EVENT_ID"]`

Dark theme with custom accent and list layout:

`[doorsplit_events org_id="YOUR_ORG_ID" theme="dark" layout="list" accent_color="#2dd4bf"]`

= Shortcode Attributes =

* `org_id` — Organization UUID (show all upcoming events).
* `org_slug` — Organization slug (alternative to org_id).
* `event_id` — Show a single specific event.
* `layout` — "card" (default), "list", or "compact".
* `theme` — "light" (default) or "dark".
* `accent_color` — CSS color for buttons and accents.
* `bg_color` — Custom background color.
* `text_color` — Custom text color.
* `show_poster` — Show event poster images ("true" default, or "false").
* `show_description` — Show event description ("true" default, or "false").
* `max_events` — Maximum events to display (default 50).
* `checkout` — "popup" (default) for inline checkout, or "redirect" to DoorSplit.

= Requirements =

* A DoorSplit account — sign up free at [doorsplit.app](https://doorsplit.app).
* At least one organization created in DoorSplit.

== Installation ==

1. Upload the `doorsplit` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Navigate to **DoorSplit** in the admin sidebar.
4. Sign in with your DoorSplit account.
5. Manage your organizations and events from the admin panel.
6. Go to the **Embed Widget** tab to create widget configurations and build shortcodes.
7. Add the `[doorsplit_events]` shortcode to any page or post.

== Frequently Asked Questions ==

= Do I need a DoorSplit account? =

Yes. Create a free account at [doorsplit.app](https://doorsplit.app) to get started.

= Is the embed widget free? =

Yes. The embed widget displays your published events and lets visitors purchase tickets either through an inline popup checkout or by redirecting to DoorSplit.

= What are widget configurations? =

Widget configurations let you save layout, theme, color, and display settings for your embed widget. You can save up to 3 per organization and reuse them across different pages. Create and manage them from the Embed Widget tab in the admin panel.

= Where is my data stored? =

All event and organization data lives on DoorSplit's servers. This plugin communicates with the DoorSplit API (`api.doorsplit.app`) and the EngagePlus authentication service (`doorsplit.auth.engageplus.id`) to manage your account. No event data is stored in your WordPress database.

The only data stored locally is an encrypted access token used to authenticate API requests.

== Changelog ==

= 1.1.0 =
* Widget configuration management — save up to 3 configs per organization with layout, theme, colors, and display settings.
* Full widget embed controls — layout (card/list/compact), theme (light/dark), accent/background/text colors, poster and description visibility, max events, checkout mode (popup/redirect).
* Visual shortcode builder — configure all options from the admin panel and copy the generated shortcode.
* Added `org_slug`, `layout`, `accent_color`, `bg_color`, `text_color`, `show_poster`, `show_description`, `max_events`, and `checkout` shortcode attributes.
* Updated embed script URL to official widget endpoint.

= 1.0.0 =
* Initial release.
* Organization management (create, edit).
* Event management (create, edit, delete) with tiered pricing.
* `[doorsplit_events]` shortcode for embedding events on the frontend.
* EngagePlus-powered authentication.

== Upgrade Notice ==

= 1.1.0 =
Adds widget configuration management, full embed controls (layout, theme, colors, checkout mode), and a visual shortcode builder.

= 1.0.0 =
Initial release.
