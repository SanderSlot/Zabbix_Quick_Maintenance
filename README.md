# Quick maintenance — Zabbix frontend module

Adds a page under **Data collection → Quick maintenance** (right below the
built-in "Maintenance" page) for starting and ending maintenance windows,
without going through the full Maintenance period editor.

Built for Zabbix **7.0 LTS**.

## Screenshots

Right below "Maintenance" in the Data collection menu:

![Menu entry](screenshots/menu-entry.png)

The page — pick host groups and/or hosts, a duration, and start:

![Start maintenance form](screenshots/form.png)

Once started, the window shows up in the list with an end date and an End button:

![Active maintenance window](screenshots/active-window.png)

## What it does

- Pick one or more host groups and/or individual hosts (only ones you have
  read-write access to can be picked; at least one of the two is required),
  pick a duration (1–6 hours), press **Start maintenance** — a maintenance
  window is created covering everything selected, starting immediately and
  ending automatically after the chosen duration.
- Every currently active window created by this page is listed in a table
  below the form: the host groups and hosts it covers, when it ends, and an
  **End maintenance** button that deletes it immediately (before it would
  have expired on its own).
- Multiple windows can be active at once — start one for group A, then
  another for a specific host, etc. Each is tracked and ended independently.
- The page only ever manages maintenance windows it created itself,
  identified by a fixed name prefix (`Quick maintenance: `). It won't
  touch unrelated maintenance windows created by hand, unless they happen
  to start with that exact prefix.

## How the menu entry works

Zabbix's module system doesn't expose a declarative "add this to the main
menu" option in `manifest.json`. Instead, `Module.php`'s `init()` hook grabs
the already-built main menu component (`APP::Component()->get('menu.main')`)
and calls the (fully public, framework-provided) `CMenu::insertAfter()` to
insert a new item right after "Maintenance" in the Data collection submenu.
This runs on every request for a logged-in user, so the item behaves exactly
like a native one — including highlighting/expanding correctly when you're
on the page.

## Installation

1. Copy (or clone) this repository into your Zabbix frontend's `modules`
   directory, e.g.:

   ```
   <zabbix-web-root>/modules/quick-maintenance
   ```

   so that `manifest.json` ends up at
   `<zabbix-web-root>/modules/quick-maintenance/manifest.json`.

2. In Zabbix, go to **Administration → General → Modules**, click
   **Scan directory**, then enable the "Quick maintenance" module in the
   list.

3. Reload any page — "Quick maintenance" now shows up under **Data
   collection**, right below "Maintenance".

## Permissions

To start or end maintenance, the logged-in user's role needs:

- UI access to the **Maintenance** section (Administration → Users →
  Roles).
- The **Create and edit maintenance periods** action permission.
- Read-write permission on every host group and host being toggled (the
  pickers only offer groups/hosts the user can already write to).

Without these, the page will show an error message instead of starting or
ending maintenance. Viewing the page itself only requires being a logged-in
user.

## Files

```
manifest.json               Module descriptor (type: module)
Module.php                  Module entry point; injects the menu item
actions/ListPage.php        Renders the page (form + list of active windows)
actions/Toggle.php          Starts a new window or ends an existing one via
                             the Zabbix API, then redirects back to the list
views/maintenancetoggle.list.php  Page markup
```

No custom JavaScript or CSS files: the host group and host pickers are
Zabbix's own `CMultiSelect` component (self-initializing, same one used on
the built-in Maintenance edit form), and both the "start" and each row's
"end" action are plain HTML form POSTs — matching how most of Zabbix's own
configuration pages already work.

## License

[GNU Affero General Public License v3.0](LICENSE) or later.
