# DoorSplit WordPress Plugin

A WordPress plugin that connects your site to [DoorSplit](https://doorsplit.app) — the ticketing platform for venues, bands, promoters, and live event organizers.

## Features

- **Authentication** — Sign in with your DoorSplit account via EngagePlus.
- **Organization Management** — Create and edit organizations (bands, venues, promoters).
- **Event Management** — Create, edit, and delete events with tiered pricing, capacity, and scheduling.
- **Widget Configurations** — Save up to 3 widget configurations per organization with layout, theme, color, and display settings. Manage them from the admin panel and reuse across your site.
- **Embed Widget** — Display upcoming events on any page with the `[doorsplit_events]` shortcode. Supports card grid, list row, and compact layouts with inline popup checkout so visitors buy tickets without leaving your site.
- **Shortcode Builder** — Visual shortcode builder in the admin panel to configure all widget options and copy the generated shortcode.

## Installation

1. Copy the `doorsplit/` folder into your WordPress `wp-content/plugins/` directory.
2. Activate **DoorSplit** in **Plugins → Installed Plugins**.
3. Go to the **DoorSplit** menu in the admin sidebar and sign in.

## Shortcode Usage

**All events for an organization:**

```
[doorsplit_events org_id="YOUR_ORG_ID"]
```

**By organization slug:**

```
[doorsplit_events org_slug="your-org-slug"]
```

**Single event:**

```
[doorsplit_events event_id="EVENT_ID"]
```

**Dark theme with custom accent color and list layout:**

```
[doorsplit_events org_id="YOUR_ORG_ID" theme="dark" layout="list" accent_color="#2dd4bf"]
```

**Compact list, no posters, limit to 3 events:**

```
[doorsplit_events org_id="YOUR_ORG_ID" layout="compact" show_poster="false" max_events="3"]
```

**Redirect checkout instead of inline popup:**

```
[doorsplit_events org_id="YOUR_ORG_ID" checkout="redirect"]
```

### Attributes

| Attribute          | Description                                                        |
|--------------------|--------------------------------------------------------------------|
| `org_id`           | Organization UUID — show all upcoming events                       |
| `org_slug`         | Organization slug — alternative to `org_id`                        |
| `event_id`         | Show a single specific event                                       |
| `layout`           | `"card"` (default), `"list"`, or `"compact"`                       |
| `theme`            | `"light"` (default) or `"dark"`                                    |
| `accent_color`     | CSS color for buttons and accents (e.g. `"#2dd4bf"`)               |
| `bg_color`         | Custom background color                                            |
| `text_color`       | Custom text color                                                  |
| `show_poster`      | Show event poster images — `"true"` (default) or `"false"`        |
| `show_description` | Show event description — `"true"` (default) or `"false"`          |
| `max_events`       | Maximum number of events to display (default 50)                   |
| `checkout`         | `"popup"` (default) for inline checkout, or `"redirect"` to DoorSplit |

## Widget Configurations

From the **Embed Widget** tab in the DoorSplit admin panel, you can:

1. Select an organization and create up to **3 saved widget configurations**.
2. Each configuration stores layout, theme, colors, poster/description visibility, max events, and checkout mode.
3. Click **Use** on any saved config to populate the shortcode builder with those settings.
4. Copy the generated shortcode and paste it into any page or post.

## External Services

This plugin communicates with:

- **DoorSplit API** (`https://api.doorsplit.app`) — event, organization, and widget configuration management. [API docs](https://doorsplit.app/docs)
- **EngagePlus** (`https://doorsplit.auth.engageplus.id`) — authentication widget. [EngagePlus](https://engageplus.id)
- **DoorSplit Embed Widget** (`https://api.doorsplit.app/widget/v1/embed.js`) — frontend event cards and checkout.

All API requests use a Bearer JWT access token stored as an encrypted WordPress option. No API keys are used or required. No event data is stored in your WordPress database.

## Requirements

- WordPress 5.8+
- PHP 7.4+
- A [DoorSplit](https://doorsplit.app) account

## License

GPL-2.0-or-later
