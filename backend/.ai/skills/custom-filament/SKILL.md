---
name: custom-filament
description: Create and modify Filament admin resources and CRUD screens, preserving the installed Filament version's official resource generator and the project's Pages, Schemas and Tables directory structure. Activate for Filament resource, page, form, infolist and table tasks.
---

# Filament admin resource conventions

- Verify the installed Filament version via Composer and consult documentation for that major version before changes. Inspect similar existing resources before creating or editing a resource.
- When creating resource screens, use the installed Filament Artisan resource generator, not handwritten replacement scaffolding. Inspect `php artisan make:filament-resource --help` (or its documented equivalent in the installed version). In Filament 5 the command is `php artisan make:filament-resource <Model>`. Select the correct model namespace and panel, requested operations, and generation options. Use `--not-embedded` to preserve separate schema and table classes and `--view` when a view page is requested. Use `--generate` only when appropriate for the actual database schema. Never use `--force` to overwrite existing resources without explicit approval.
- Keep the framework-generated resource structure; do not use `--simple`, `--embed-schemas`, or `--embed-table` unless the user specifically requests a different structure. Do not scatter resource-related classes into unrelated directories or invent an alternative folder architecture.
- For this project's Filament 5 resources, follow the existing structure under `app/Filament/Resources/<PluralModel>/`. The Address resource is the canonical example:

```text
Addresses/
  AddressResource.php
  Pages/
    CreateAddress.php
    EditAddress.php
    ListAddresses.php
    ViewAddress.php
  Schemas/
    AddressForm.php
    AddressInfolist.php
  Tables/
    AddressesTable.php
```

- Resource class defines the associated model, navigation metadata, and routes, and delegates form(), infolist(), and table() configuration to the generated schema/table classes.
- Pages contain page-specific actions, buttons and behavior; Schemas contain form fields and infolist entries; Tables contain columns, filters and table actions. Add only operations requested or appropriate to the task. Reuse an existing model instead of generating duplicates.
- After scaffolding, customize the generated classes for the requested fields and actions, keeping the generated namespace and responsibility boundaries. Check the actual resource registration and render relevant pages, without automatically generating tests.
