# Project guide

Laravel 13, Inertia 3, Vue 3 and TypeScript, organized in modules. Code and URLs in English; what the user reads, in Spanish.

## Where things go

| Piece            | Place                            | Does                                                                     |
| ---------------- | -------------------------------- | ------------------------------------------------------------------------ |
| Controller       | `app/Modules/X/Http/Controllers` | Authorizes, calls one action or listing, responds. Resource methods only |
| Request          | `Http/Requests`                  | Authorizes, validates and builds the `Data` with `toData()`              |
| Action           | `Actions`                        | One use case, one `handle()`. Transaction and audit inside               |
| Listing          | `Queries`                        | Table data. Extends `ListingQuery`                                       |
| Data             | `Data`                           | Immutable input of an action                                             |
| Screen           | `resources/js/pages/x`           | Combines components. No raw controls                                     |
| Module component | `resources/js/modules/x`         | Only that module uses it                                                 |
| Shared component | `resources/js/components`        | Two or more modules use it                                               |

A module may use another one only through its `Actions`, `Data`, `Enums` and `Models`. `app/Shared` knows no module.

## Rules that fail the build

- Controllers up to 120 lines, methods 30, classes 250, pages 200, components 300. Split by responsibility; do not raise the limit.
- Tables only with `DataTable` and `ListingQuery`: paginated, searched, filtered and ordered on the server.
- Module forms only with `FormModal` and `useProtectedForm`.
- No duplicated code. Before writing a component, look in `resources/js/components`.
- Invented people only, with `@example.com` addresses. Never real data, not even the developer's.

## Rules nobody checks for you

- Fields with secrets go in `sensitive`: they are never stored on the device.
- `queueOffline` only for new records. A late edit could overwrite a newer one.
- Emails and other external effects of an action go in `DB::afterCommit`.
- Do not physically delete what has history: hide it or deactivate it.

## Commands

- `composer dev`: development server.
- `composer check:fast`: style, types and architecture. Runs before each commit.
- `composer check`: everything, except the browser tests.
- `composer deps:update`: safe update of dependencies, with rollback.
- `composer test:browser`: compiles and tests in a real browser.
- `php artisan make:module Products --label=Productos --singular=Producto`: complete module. See the `new-module` skill.
