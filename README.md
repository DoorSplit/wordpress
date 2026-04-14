# DoorSplit WordPress Plugin

A WordPress plugin that connects your site to [DoorSplit](https://doorsplit.app) — the ticketing platform for venues, bands, promoters, and live event organizers.

## Features

- **Authentication** — Sign in with your DoorSplit account via EngagePlus.
- **Organization Management** — Create and edit organizations (bands, venues, promoters).
- **Event Management** — Create, edit, and delete events with tiered pricing, capacity, and scheduling.
- **Embed Widget** — Display upcoming events on any page with the `[doorsplit_events]` shortcode. Each event card links to the DoorSplit checkout for ticket purchases.

## Installation

1. Copy the `doorsplit/` folder into your WordPress `wp-content/plugins/` directory.
2. Activate **DoorSplit** in **Plugins → Installed Plugins**.
3. Go to the **DoorSplit** menu in the admin sidebar and sign in.

## Shortcode Usage

**All events for an organization:**

```
[doorsplit_events org_id="YOUR_ORG_ID"]
```

**Single event:**

```
[doorsplit_events event_id="EVENT_ID"]
```

**Attributes:**

| Attribute  | Description                                  |
|------------|----------------------------------------------|
| `org_id`   | Show all upcoming events for an organization |
| `event_id` | Show a single event                          |
| `theme`    | `"light"` (default) or `"dark"`              |

## External Services

This plugin communicates with:

- **DoorSplit API** (`https://api.doorsplit.app`) — event and organization management. [API docs](https://doorsplit.app/docs)
- **EngagePlus** (`https://doorsplit.auth.engageplus.id`) — authentication widget. [EngagePlus](https://engageplus.id)
- **DoorSplit Embed** (`https://doorsplit.app/embed.js`) — frontend event cards.

No user data is stored in your WordPress database beyond an encrypted access token.

## Requirements

- WordPress 5.8+
- PHP 7.4+
- A [DoorSplit](https://doorsplit.app) account

## License

GPL-2.0-or-later
