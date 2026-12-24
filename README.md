# دکمه‌های تماس و چت شناور — Persian Social Chat (`WPSCB`)

A lightweight, RTL-first WordPress floating chat & contact widget plugin built specifically for Iranian messengers alongside WhatsApp, Telegram, direct phone calls, and SMS — complete with per-agent scheduling, WooCommerce display rules, live appearance customizer, and built-in click analytics.

- **Version:** `1.3.1`
- **Requires WordPress:** `5.3+` (Tested up to `6.7`)
- **Requires PHP:** `7.4+`
- **License:** GPLv2 or later

---

## Key Features

### 1. Supported Messengers & Contact Channels (10 Channels)
- **Phone (`tel:`):** Direct click-to-call for mobile or landline numbers.
- **SMS (`sms:`):** Direct SMS with optional pre-filled body text.
- **WhatsApp (`wa.me`):** International/Iranian phone normalization (`09...` / `+98...` → `98...`) with optional pre-filled message.
- **Telegram (`t.me`):** Supports `@username`, international phone numbers, or full `https://t.me/...` links.
- **Iranian Messengers** *(username/ID or public/invite link)*:
  - **Eitaa (ایتا)** — `eitaa.com` (including `joinchat/` links)
  - **Bale (بله)** — `ble.ir`
  - **Rubika (روبیکا)** — `rubika.ir` (including `joinc/` links)
  - **Soroush+ (سروش پلاس)** — `splus.ir`
  - **Gap (گپ)** — `gap.im`
  - **iGap (آی‌گپ)** — `igap.net`

### 2. Contact & Schedule Management (`راه‌های ارتباطی`)
- Add, edit, and delete unlimited support agents/channels (tracked by unique `id`).
- Upload custom avatar images from the WordPress Media Library (validated via `wp_attachment_is_image()`).
- Pre-filled greeting message field (shown conditionally for WhatsApp and SMS).
- **Weekly Availability Schedule (Saturday–Friday):**
  - Define multiple time slots per day.
  - Supports overnight shifts (e.g., `22:00` to `02:00` across consecutive days) calculated against WordPress timezone settings (`gmt_offset`).
  - When all agents are outside working hours, the widget remains accessible with an offline notice banner so visitors can still leave messages.

### 3. Widget Appearance & Display Rules (`تنظیمات ویجت و ظاهر`)
- **Two Display Modes:**
  - **Popup Window:** Contact cards with avatars, agent names, and today's working hours.
  - **Speed Dial:** Floating vertical quick-launch messenger icons with tooltips.
- **Button Customization:**
  - Modes: **Icon** (built-in SVG picker or custom sanitized SVG), **Text**, or **Custom Image**.
  - Adjustable button size (`40–80px`), icon/text size (`16–48px`), border radius (`0–50px`), and 9 customizable colors with live preview.
  - High-specificity CSS (`!important`, `z-index: 9999999`) to prevent theme overrides.
- **Display Rules:**
  - Show site-wide, on specific Pages (including Front Page & WooCommerce Shop page), or in specific Categories (supporting both standard `category` and WooCommerce `product_cat` / product pages).
- **Advanced Options:**
  - **Auto Dark Mode:** Automatically switches popup colors to dark theme between `20:00` and `07:00` (WordPress site time).
  - **Hide on Mobile** (`<= 480px`) and **Responsive Scaling**.

### 4. Built-in Click Analytics (`آمار کلیک‌ها`)
- **Non-blocking Tracking:** Uses `navigator.sendBeacon()` (with `fetch(..., { keepalive: true })` fallback) so clicks are recorded reliably even when the user immediately switches to Telegram, WhatsApp, Eitaa, or the phone dialer.
- **Dedicated Database Table:** `{prefix}wpscb_clicks` stores `contact_id`, `network`, `contact_name`, `page_url`, `device` (`mobile` / `desktop`), and `created_at`.
- **Admin Dashboard:**
  - Filter by **Today**, **Last 7 Days**, **Last 30 Days**, or **All Time**.
  - KPI cards: Total clicks, Today's clicks, Top messenger, Mobile vs Desktop split.
  - Breakdown tables with percentage bars by **Messenger**, **Support Agent**, **Top Pages**, and **20 Most Recent Clicks**.
  - One-click **Reset Stats** action (protected by nonce + `manage_options`).

### 5. Performance, Compatibility & Security
- **Zero jQuery on Frontend:** `assets/js/front.js` is pure Vanilla JS and checks `document.readyState` for full compatibility with deferred/delayed JS optimizers (LiteSpeed Cache, WP Rocket, Autoptimize).
- **Automatic Cache Purging:** Automatically flushes LiteSpeed Cache, WP Rocket, W3 Total Cache, WP Super Cache, and Autoptimize when settings or contacts are updated.
- **Hardened Security:**
  - SVG input sanitized on save and output via a shared `wp_kses()` allowlist (`wpscb_allowed_svg()`).
  - All 9 color settings validated with `sanitize_hex_color()`.
  - Admin AJAX endpoints protected with `manage_options` capability and `wpscb_nonce`.
  - Clean uninstall (`uninstall.php`) supporting both single-site and **WordPress Multisite** (deletes options and drops `{prefix}wpscb_clicks`).
- **Accessibility (a11y):** `role="dialog"`, `aria-modal`, `aria-expanded`, `aria-label`, and `Escape` key handling.

---

## Project Structure

```text
persian-social-chat/
├── wpscb.php                        # Plugin bootstrap, constants, activation/deactivation hooks
├── uninstall.php                    # Single-site & Multisite cleanup (options + wpscb_clicks table)
├── readme.txt                       # WordPress readme & full Persian changelog
├── README.md                        # Repository documentation
├── includes/
│   ├── class-wpscb.php              # Core singleton, networks, SVG allowlist, DB schema, cache purge
│   ├── class-wpscb-admin.php        # Admin menus, settings UI, display rule pickers, stats dashboard
│   ├── class-wpscb-ajax.php         # Admin CRUD handlers + public click tracking endpoint
│   └── class-wpscb-frontend.php     # Frontend asset enqueueing, page/WooCommerce rules, widget root
├── assets/
│   ├── css/
│   │   ├── admin.css                # RTL admin panel & live preview styles
│   │   └── front.css                # Floating widget, popup & speed-dial styles
│   └── js/
│       ├── admin.js                 # Contact modal, schedule builder, icon picker, live preview
│       └── front.js                 # Vanilla JS widget renderer, schedule checker, sendBeacon tracker
└── languages/
    └── index.php
```

---

## Database Storage

| Storage | Name | Purpose |
| :--- | :--- | :--- |
| `wp_options` | `wpscb_contacts` | Array of configured contacts/agents and their weekly schedules |
| `wp_options` | `wpscb_settings` | Global enable flag and widget corner position (`right` / `left`) |
| `wp_options` | `wpscb_advanced_settings` | Appearance, colors, custom SVG/image, display rules, dark mode |
| `wp_options` | `wpscb_db_version` | Schema version for `{prefix}wpscb_clicks` (`1.0`) |
| Custom Table | `{prefix}wpscb_clicks` | Click analytics log (`contact_id`, `network`, `contact_name`, `page_url`, `device`, `created_at`) |

---

## Installation

1. Download or zip the `persian-social-chat` directory.
2. In WordPress Admin, go to **Plugins → Add New → Upload Plugin** and upload `persian-social-chat.zip`, or copy the folder to `wp-content/plugins/persian-social-chat`.
3. Activate **دکمه‌های تماس و چت شناور (Persian Social Chat)**.
4. Configure your contacts under **دکمه‌های تماس و چت → راه‌های ارتباطی** and customize appearance under **تنظیمات ویجت و ظاهر**.
