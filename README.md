# Petstore Directory (WordPress Plugin)

Custom WordPress plugin that pulls pet listings from the public Swagger Petstore API and displays them in a formatted table through a custom Elementor widget.

## Requirements

- WordPress 6.0+
- PHP 7.4+
- [Elementor](https://wordpress.org/plugins/elementor/) (free) active

## Installation

1. Upload the `petstore-directory` plugin folder to `wp-content/plugins/`, **or** install the provided `.zip` via **Plugins → Add New → Upload Plugin**.
2. Activate **Petstore Directory**.
3. Ensure **Elementor** is installed and active.

## Configuration

Go to **Settings → Petstore Directory**:

| Setting | Description |
|---|---|
| **API Base URL** | Defaults to `https://petstore.swagger.io/v2`. OpenAPI 3 base `https://petstore3.swagger.io/api/v3` also works. |
| **Default Status Filter** | `available`, `pending`, or `sold`. Used by the widget when fetching pets. |

Saving settings clears the plugin’s API response cache so the next page view fetches fresh data.

## Widget usage

1. Edit a page with Elementor.
2. Open the widget panel and find **Petstore Directory → Petstore Pet List**.
3. Drop the widget onto the canvas.
4. Configure controls:
   - **Rows Per Page** (content)
   - **Border Color**, **Table Header Background**, **Header Text Color** (style)

The table shows **Photo**, **Name**, **Category**, and **Status**. If the API is unreachable or returns an error, a graceful front-end message is shown instead of a broken layout.

## Caching

API responses are stored in WordPress **transients** (15 minutes for success; shorter for errors) keyed by base URL + status. This avoids hitting the external API on every page render.

## Development notes

- Proper plugin header, activation/deactivation hooks.
- Input sanitization, output escaping, and Settings API nonces on the admin form.
- Free Elementor only — no Pro features.

## Deliverables in this repo

- Plugin source
- `README.md` (this file)
- `DECISION-LOG.md`
- `AI-COLLABORATION-TRANSCRIPT.md`
- Installable zip (build with the command below)

```powershell
Compress-Archive -Path petstore-directory.php,includes,assets,README.md -DestinationPath petstore-directory.zip -Force
```
