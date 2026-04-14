=== DoorSplit ===
Contributors: doorsplit
Tags: events, tickets, live music, embed, ticketing
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage your DoorSplit organizations and events, and embed upcoming event listings with ticket purchase links on your WordPress site.

== Description ==

[DoorSplit](https://doorsplit.app) helps venues, bands, promoters, and event organizers sell tickets, split revenue, and manage the door — all from one platform.

This plugin connects your WordPress site to DoorSplit so you can:

* **Sign in** with your DoorSplit account (powered by EngagePlus authentication).
* **Manage organizations** — create and edit your bands, venues, or promoter groups.
* **Manage events** — create events with tiered pricing, set capacity, and publish.
* **Embed events** — display upcoming events on any page or post with a simple shortcode. Visitors can browse events and click through to purchase tickets.

= Shortcode =

Display all upcoming events for an organization:

`[doorsplit_events org_id="YOUR_ORG_ID"]`

Display a single event:

`[doorsplit_events event_id="EVENT_ID"]`

Optional attributes:

* `theme` — `"light"` (default) or `"dark"`.

= Requirements =

* A DoorSplit account — sign up free at [doorsplit.app](https://doorsplit.app).
* At least one organization created in DoorSplit.

== Installation ==

1. Upload the `doorsplit` folder to `/wp-content/plugins/`.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Navigate to **DoorSplit** in the admin sidebar.
4. Sign in with your DoorSplit account.
5. Manage your organizations and events from the admin panel.
6. Add the `[doorsplit_events]` shortcode to any page or post.

== Frequently Asked Questions ==

= Do I need a DoorSplit account? =

Yes. Create a free account at [doorsplit.app](https://doorsplit.app) to get started.

= Is the embed widget free? =

Yes. The embed widget displays your published events and links visitors to the DoorSplit checkout page where they can purchase tickets.

= Where is my data stored? =

All event and organization data lives on DoorSplit's servers. This plugin communicates with the DoorSplit API (`api.doorsplit.app`) and the EngagePlus authentication service (`doorsplit.auth.engageplus.id`) to manage your account. No event data is stored in your WordPress database.

The only data stored locally is an encrypted access token used to authenticate API requests.

== Changelog ==

= 1.0.0 =
* Initial release.
* Organization management (create, edit).
* Event management (create, edit, delete) with tiered pricing.
* `[doorsplit_events]` shortcode for embedding events on the frontend.
* EngagePlus-powered authentication.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
