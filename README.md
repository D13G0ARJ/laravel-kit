# Laravel Kit

[Español](README.es.md)

A starting point for business systems with Laravel 13, Inertia 3, Vue 3 and TypeScript. It comes with the parts every project needs and with checks that fail when the code starts to rot.

![Users table with search, filters and pagination](docs/table.png)

## What it includes

- **Modules.** Each one brings its routes, permissions, menu entry, migrations and tests. Adding one edits no shared file.
- **A generator.** `php artisan make:module Products` creates a working module: table, form, permissions and tests.
- **Users, roles and audit log**, plus the two-step verification and passkeys of the official Laravel starter kit.
- **Protected forms.** They keep a draft on the device, ask before losing changes, queue new records without a connection and never create the same record twice.
- **One table component**, always paginated, searched, filtered and ordered on the server.
- **Enforced architecture.** Giant controllers, loose tables, duplicated code or real email addresses in test data fail the build.

![Save, discard or keep editing](docs/unsaved-changes.png)

The interface is in Spanish; the code and the URLs, in English.

## Start a project

Requires PHP 8.4, Composer and Node 22. Press **Use this template** on GitHub, clone your copy and run:

```bash
composer setup         # installs, migrates, compiles and enables the Git hook
composer deps:update   # latest compatible versions, checked for vulnerabilities
php artisan db:seed    # invented data; user admin@example.com, password «password»
composer dev
```

Then change `APP_NAME` in `.env`, and `name` in `composer.json`. Do not run `db:seed` with demo data on a public server.

## Create a module

```bash
php artisan make:module Products --label=Productos --singular=Producto
php artisan migrate && php artisan permissions:sync && php artisan wayfinder:generate --with-form
```

It starts with a `name` field. [CLAUDE.md](CLAUDE.md) explains where each piece goes, for people and for coding agents.

## Checks

| Command                 | What it does                                                                        |
| ----------------------- | ----------------------------------------------------------------------------------- |
| `composer check:fast`   | Style, types and architecture. Runs before each commit                              |
| `composer check`        | The above plus duplicated code and tests                                            |
| `composer test:browser` | Forms and tables in a real browser. First time: `npx playwright install chromium`   |
| `composer deps:update`  | Updates, looks for vulnerabilities and runs the checks; goes back if anything fails |

GitHub runs everything on each push and every Monday, and Dependabot proposes the updates.

## Limits worth knowing

- The browser's **Back** button does not ask before leaving a form. The draft is recovered when you open it again.
- Closing the tab shows the browser's own warning, which does not allow custom buttons.
- An open page survives losing the connection, but the app cannot be opened offline: it is not a PWA.
- Edits are not queued offline, only kept as a draft, so an old change cannot overwrite a newer one.
- Drafts live in the browser for up to seven days, unencrypted. List secret fields in `sensitive`.
- Anyone can register, without permissions. For a private system, remove `Features::registration()` in `config/fortify.php` and delete `pages/auth/Register.vue` and the link in `Login.vue`.

## License

[MIT](LICENSE)
