# PAHO OPS Login Theme

OpenEMR custom module that brands the login screen (`interface/login/login.php`)
with the **logo and colors of the institution** that uses it, or the **OPS logo** when none is set. It does **not** modify any OpenEMR core
file: it uses core events, so it is update-safe and distributable to any OpenEMR 8.0 install.

On OpenEMR 8.3.0 it also gives OpenEMR the PAIO theme: the menu as a sidebar in groups, a top bar
with patient search, quick actions, and the PAIO colors on the main screen and inside the tabs. On
any other version this part stays off and only the login branding shows.

Version 1.3.0 adds the logo and colors of the institution, version 1.2.0 the Clinical Dashboard, version 1.1.0 the theme. Version 1.0.0 had the login branding only.

## Switch the theme on and off

The theme is on after the module is installed or updated. The login branding stays in all cases.

- **Administration > Config > PAIO Theme > Use the PAIO theme.** Log in again to see the change.
- **Administration > Config > PAIO Theme > Open the Clinical Dashboard first.** When off, OpenEMR opens
  its own tabs after login and the menu has no dashboard entry. The rest of the theme stays.
- **Emergency switch:** create an empty file named `theme.off` in the module folder. The theme is
  off from the next page load. Delete the file to switch it on again.

Errors are written to the PHP error log with the prefix `[PAIO Theme]`.

## What is locked vs. customizable

- **Ships with the module:** the OPS logo, shown while the institution has no logo of its own.
- **Per institution (no code):** the logo at the top of the menu and on the login screen, the menu
  color and the button color. Each OpenEMR instance has its own.

## Installation

1. Place this module under `custom_modules/` in your OpenEMR install.
2. Log in as admin → **Modules → Manage Modules**.
3. Find **PAHO OPS Login Theme** under "Unregistered" → **Register** → **Install**
   → **Enable**.
4. Open the login page in a private window to confirm the OPS branding.

## Logo and colors of the institution

**Administration > Config > PAIO Theme.** Log in again to see a change.

| Setting | Effect |
|---|---|
| Institution logo | Replaces the OPS logo at the top of the menu and on the login screen, on white. SVG, PNG, JPG or WebP, up to 300 KB. Saved at once, without the Save button |
| Menu color | Background of the menu and of the top of the login screen. Default `#0D204A` |
| Button and highlight color | Buttons, links and the active menu entry. Default `#1F5FD0` |

- With the default colors and no logo the theme looks as in version 1.2.0.
- Menu and button text keeps a contrast of at least 4.5 to 1. A light button color is therefore shown
  darker under white text, and a light menu gets black text.
- The logo is the file `sites/<site>/documents/paio_login_theme/logo.<type>`. A module update keeps it.
  To copy an instance with its look, copy this file and the settings `paio_menu_color` and
  `paio_accent_color`.
- The login screen has the logo and colors also when the theme is off.

## Second logo in the band of the login screen

1. Copy the logo to `sites/<site>/images/logos/core/login/secondary/` on the server, with the file
   name `logo`, for example `logo.png`. Keep one image in that folder.
2. **Administration > Config > Login Page** > tick **Show Secondary Logo on Login**.
3. It appears under the OPS logo, inside the band. With an institution logo, see above, the band and this logo are not shown.

## Main menu logo

With the theme on, the sidebar shows the institution logo, or without one the OPS logo of the login page, in place of the OpenEMR logo. With
the sidebar as icons, only the word OPS of it shows. A site that
set its own main menu logo (`sites/<site>/images/logos/core/menu/primary/`) or logo link
(**Config > Branding**) sees it at the start of the top bar. Below 768 pixels of window width it is
not shown. The setting **Display main menu logo** still hides it.

## Replacing the bundled OPS logo

The white OPS logo lives at `public/img/ops-logo.png`. Replace that file with the
official OPS white-on-transparent asset, keeping the file name and the size of 300 x 126 pixels or a
multiple of it. The login page (`src/Login/LoginBranding.php`) and the sidebar (`public/css/sidebar.css`)
use it. With other proportions, adjust `.paio-brand-logo` in `sidebar.css` and `sidebar-small.css`.

## Retuning colors

- Login page: the `:root` variables at the top of `public/css/login.css`.
- Theme: `public/css/variables.css`, the only theme stylesheet that holds color values. The colors set in
  Config replace part of them.

## How it works

- `src/Bootstrap.php` connects the login branding, the Config section and, while the theme is
  active, the areas of the theme in `src/Area/`.
- `src/Login/LoginBranding.php` registers the `templates/` folder with Twig, swaps the template of
  `login/login.php` for `templates/login/paho_ops_login.html.twig` and locks `primaryLogo` to the
  bundled OPS asset. The template extends the core `login/base.html.twig` and includes the core
  login input partials, so OpenEMR's login form logic is unchanged.
- `src/Institution/` holds the logo and colors of the institution. `Palette.php` makes all colors from
  the two of Config, and `public/colors.php` prints them as a stylesheet. The colors are in its address,
  so it needs no session. `Logo.php` keeps the file and accepts it by content, not by name.
  `public/institution_logo.php` saves or removes it, for administrators only.
- `src/Theme/ThemeState.php` decides if the theme is active: setting, tested version, `theme.off`.
- `src/Area/Sidebar.php` shows the OpenEMR menu as a sidebar. `src/Theme/ShellTemplates.php` checks
  the templates in `templates-shell/` on each load of the main screen. If a template, stylesheet or
  script of the main screen fails, the user gets the complete standard menu and one line is logged.
- `public/js/sidebar-small.js` collapses the sidebar to icons and keeps the choice in the browser.
  Below 1200 pixels the sidebar opens over the page with the menu button. Arrow keys, Home, End and
  Escape work in the menu. If this script fails, the sidebar keeps its full width and still works.
- `src/Area/MenuGroups.php` puts the menu entries in the sidebar groups; the rules are in
  `src/Menu/GroupRules.php`. It runs after OpenEMR filters the menu by permission and only moves
  entries. An entry without a rule stays visible after Administration. If the entries before and
  after differ, the menu keeps the OpenEMR order and one line is logged.
- `src/Area/TopBar.php` is the top bar: search, bell, help and user menu. Ctrl+K, or Cmd+K on Mac,
  puts the cursor in the search, also from a tab (`public/js/topbar-inner.js`). The bell shows the
  count OpenEMR already requests every minute and replaces the messages button of the patient bar.
- `src/Area/ResultFields.php` widens fields that cut a clinical value, on the screens it lists only.
- `src/Area/Tabs.php` adds `public/css/tabs.css`, the look of the tab strip, the patient bar and the
  therapy group bar. Their markup stays the one of OpenEMR.
- `src/Area/QuickActions.php` adds New Patient, New Appointment and New Note below the menu. A button
  shows only with the permission its screen asks for, and the screen checks it again. If
  `public/js/quick-actions.js` fails, the buttons stay hidden and the menu works.
- `public/js/patient-check.js` opens a new visit only when the patient bar and the server session have
  the same patient; if not, it opens the chart of the patient in the bar first. New Note, the menu
  entry Create Visit and the plus button of the patient bar use it. If this script fails, the last
  two work as in standard OpenEMR and New Note is hidden.
- `src/Area/DashboardTab.php` opens the Clinical Dashboard as first tab after login, before the tabs
  that OpenEMR opens. A page for an expired password stays first. The change is only in the session.
- `public/dashboard.php` is that page. `public/dashboard_card.php` gives the content of one card, after
  it checked the session, the token and the permission of the card. The user comes from the session.
  The cards are listed in `src/Dashboard/Cards.php`. If one fails, only that card shows an error.
  When the session has ended, the next click in the dashboard opens the login screen. With no click the
  page stays as it is, like every OpenEMR screen.
- The four counters at the top are Today's Appointments (`patients/appt`), Tasks Due (login only), Results
  to Review (`patients/lab` and `patients/sign`) and Messages (`patients/notes`). A counter without
  permission is not shown. A number that cannot be read shows a dash, never 0.
- `public/results.php` lists the reports not reviewed of the orders of the logged-in user, the newest
  first and those without date before them. Show more adds the next 20, until all are shown. It continues
  after the last row shown, so none is lost or repeated when one is signed or arrives in between. A row opens the OpenEMR review screen, which shows every report of that patient that is
  not reviewed, also those ordered by other users, and signs all of them together. Reports of an order
  that was deleted from its visit are left out, as in that screen. The source is
  `src/Dashboard/ResultsToReview.php`.
- The card of today's appointments shows the appointments of the logged-in user as provider, without
  canceled ones. It needs the permission `patients/appt`.
- The tasks card shows the reminders due and, with the permission `patients/notes`, the active messages of
  the logged-in user. After a confirmation it marks one as done with the OpenEMR functions, which keep the
  user and the time. The server checks that the task belongs to the user and is still open. A message is
  stored once per recipient, so the others keep theirs. A reminder with several recipients, and a message
  to all portal users, is done for all of them; the confirmation says so.
- `translations/es/` holds the Spanish texts. They need no install step. A translation stored in
  the OpenEMR language tables wins over them.

## Tests

```
docker exec paio_openemr php \
  /var/www/localhost/htdocs/openemr/interface/modules/custom_modules/paio_login_theme/tests/run.php
```

Plain PHP without PHPUnit. The sidebar test uses the Twig library of the OpenEMR installation that
holds the module. `theme.off` must be absent.

## License

GPL-3.0.
