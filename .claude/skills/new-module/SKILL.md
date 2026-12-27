---
name: new-module
description: Create a business module in this project (table, form, permissions, menu and tests). Use it whenever a new entity or section is requested.
---

1. Generate it. Never write a module by hand:
   `php artisan make:module Products --label=Productos --singular=Producto`
2. Add the real fields, in this order: migration, model (`#[Fillable]` and `@property`), `Data`, `Request`, `Save` action, factory, `Listing` (search, filters, order, row), `types.ts`, form and page columns.
3. Give the module its icon in `resources/js/lib/icons.ts` and its roles in the `ServiceProvider`.
4. Extend the generated test with the business rules, one test per rule.
5. Run `php artisan migrate && php artisan permissions:sync && php artisan wayfinder:generate --with-form`, then `composer check`.
