# PAHO OPS Login Theme

OpenEMR custom module that brands the login screen (`interface/login/login.php`)
with the **OPS logo and color palette**. It does **not** modify any OpenEMR core
file — it hooks the core `TemplatePageEvent` and `TwigEnvironmentEvent`, so it is
update-safe and distributable to any OpenEMR 8.0 install.

## What is locked vs. customizable

- **Locked (ships with the module):** the OPS logo, the blue band, the button and
  accent colors. A site admin cannot remove these.
- **Per-site (no code):** each site adds **its own logo** through OpenEMR's native
  logo manager — it renders under the OPS logo.

## Installation

1. Place this module under `custom_modules/` in your OpenEMR install.
2. Log in as admin → **Modules → Manage Modules**.
3. Find **PAHO OPS Login Theme** under "Unregistered" → **Register** → **Install**
   → **Enable**.
4. Open the login page in a private window to confirm the OPS branding.

## Add a site logo

1. **Administration → Logos** → upload your logo as the **Secondary Login Logo**
   (`core/login/secondary`).
2. **Administration → Globals → Appearance** → enable the secondary login logo.
3. It appears under the OPS logo.

## Replacing the bundled OPS logo

The white OPS logo lives at `public/img/ops-logo.svg`. Replace that file with the
official OPS white-on-transparent asset, keeping the filename (or update the URL in
`src/Bootstrap.php`).

## Retuning colors

Edit the `:root` variables at the top of `public/css/login.css`. They are the
single source of brand color for the page.

## How it works

- `src/Bootstrap.php` subscribes to:
  - `TwigEnvironmentEvent::EVENT_CREATED` — registers this module's `templates/`
    directory with Twig.
  - `TemplatePageEvent::RENDER_EVENT` — on `login/login.php`, swaps the rendered
    template to `templates/login/paho_ops_login.html.twig`, injects the stylesheet
    URL, and locks `primaryLogo` to the bundled OPS asset.
- The template extends the core `login/base.html.twig` and includes the core login
  input partials, so OpenEMR's login form logic is unchanged.

## License

GPL-3.0.
