<laravel-boost-guidelines>
=== .ai/project-conventions rules ===

# Project Conventions

These project-specific conventions take precedence over general Laravel Boost style recommendations where they conflict. Follow the framework's actual API and security requirements.

## Laravel version and documentation

- Before using a Laravel or package API, identify the installed version from Composer and consult the official documentation for that version. Do not copy patterns from a different major version.

## Eloquent models

- Define the mass-assignable attributes explicitly using a `protected $fillable = [...]` property on every Eloquent model. List all model attributes intended for mass assignment, in schema order. Exclude primary keys, automatically maintained timestamps, and privileged or sensitive attributes that must not be mass-assigned. Never use `$guarded = []` as a shortcut.
- Define attribute casts with a `protected $casts = [...]` property. Do not use the `casts()` method or alternative cast definitions. List the casts required by the actual schema and application logic.
- Cast only non-basic attribute types: always explicitly cast booleans, enum attributes (using their PHP enum class), dates and datetimes, JSON/array/object attributes, and other types requiring conversion. Do not add casts for ordinary `string`, `float`, or `integer` columns merely to repeat their database types.
- Use the existing schema and migrations to verify attribute names and types. Do not invent columns or casts.

Example (illustrative attributes only):

```php
protected $fillable = [
    'name',
    'is_active',
];

protected $casts = [
    'is_active' => 'boolean',
];
```

## Fixed value sets and enums

- When an attribute such as `type`, `status`, or `category` represents a known, closed set of domain values, create or reuse a native PHP backed enum with cases for those exact values. Use string or integer backing values that match the existing database schema and external data format.
- Always link that attribute to the enum class in the model's `protected $casts` array (for example, `'type' => CityType::class`). Use enum cases in business logic rather than repeating raw strings or numeric codes.
- Do not use a database lookup table, configuration mapping, or ad hoc constants merely to represent a known fixed enum. For runtime-extensible/user-managed classifications, use the appropriate data model instead.
- Enum names, case names, and string backing values must use English, ASCII identifiers or slugs. Never use Cyrillic or localized labels as internal enum values. Localize human-readable labels at the presentation boundary; map localized imported source data to the canonical enum values.
- Every enum must provide `public function label(): string` to return a human-readable display label for each case. Follow the existing `App\Enums\CityType` and `App\Enums\OsmType` pattern: use an exhaustive `match ($this)` covering all cases. Never hard-code display labels in the enum. Return a Laravel translation using `__()` for each case. Group translation files by enum or domain purpose: each enum should have a dedicated, appropriately named translation file in every supported locale, following the project's naming conventions; do not aggregate all enum translations into a single generic `enums.php` file. For example, `CityType` may use `self::Aul => __('city_type.aul')` with `city_type.php` under each locale's `lang` directory. This is an example, not a required universal filename. Respect the current application locale, defaulting to `APP_LOCALE` through configuration; do not read `env()` directly inside the enum. Keep canonical backing values unchanged. Use `label()` in presentation code instead of maintaining duplicate label mappings.

## Git workflow

- Never create Git commits or push changes without the user's explicit permission. Leave changes in the working tree for the user to review and commit.

## Testing scope

- Do not create new unit or feature tests automatically when implementing a requested controller, service, model, or other application functionality. Implement the initial feature first and perform a focused practical verification of its behavior. Write or extend tests only after the user explicitly requests test authoring. Default to PHPUnit (unit and feature tests), not Pest. Use another framework only if the user explicitly requests it; do not install or introduce Pest otherwise. Do not generate test files through Artisan flags by default.
- Existing relevant tests may be run to verify changes; use the narrowest applicable checks. Report verification performed and any gaps honestly. If new tests are advisable, suggest them without creating them until requested.

## API controllers and resources

- Wrap the operation in every API controller action in an explicit `try` / `catch (Exception $e)` block, following the provided controller examples. Use explicit return type declarations that match the successful resource and `ErrorResource` (or `JsonResponse` if the resource has been converted into a response).
- Validate input using dedicated Laravel Form Request classes, injected into controller method signatures. In particular every POST action must use a dedicated Form Request for its input. Use the validated request or validated data when passing input to the relevant service or other application logic; never accept unvalidated input by default.
- Return all API payloads through Laravel API Resource classes (including collection resources and success/message resources as appropriate). Do not build ad hoc JSON payloads in controllers. Use the resource's response when an explicit HTTP status is required.
- Reuse one shared `ErrorResource` for exceptions. If no equivalent exists, implement a universal JSON resource for errors, consistently exposing a safe `message` and `success: false` with the proper HTTP status based on the exception (e.g. 401 for unauthenticated, 404 for missing entity/file, 422 for validation, appropriate HTTP exception status, 500 otherwise). Report/log unexpected server exceptions and do not expose internal exception details or secrets in production. Validation exceptions raised before entering the controller must retain their correct status and validation details; centralize their formatting where necessary without duplicating the validation logic inside actions.

- By default use exactly one `try` block and one `catch (Exception $e)` block per controller action. Do not nest or multiply exception handlers unless the task specifically requires distinct recovery behavior.

Example based on the provided GET controller method, adapted to return a resource for successful responses as well:

```php
public function get(
): CounterpartyResource|ErrorResource {
    try {
        $counterparty = $this->counterpartyRepository->get();

        return new CounterpartyResource($counterparty);
    } catch (Exception $e) {
        return new ErrorResource($e);
    }
}
```

Use a resource collection instead if the result is a collection; the specific domain classes above are illustrative, not required in unrelated controllers.

## PHP code style and readability

- Import classes with `use` statements after the namespace declaration, and refer to them by their short names throughout PHP code and PHPDoc. Never inline fully qualified class names in signatures, `new`, `catch`, static calls, or PHPDoc tags. Use an explicit import alias for naming conflicts. Example: `use Illuminate\Support\Facades\Http;` then `Http::get(...)`; `use Illuminate\Http\Client\ConnectionException;` then `catch (ConnectionException $e)`.

- Follow PSR-4 for namespaces and autoloading, and PSR-12 for PHP code formatting. Use four-space indentation, consistent braces and spaces, and descriptive English identifiers. Aim for lines of 80 characters or fewer and wrap longer expressions and signatures clearly; use the PSR-12 soft limit of 120 characters, not an arbitrary hard cutoff that damages readability.
- Follow PSR-1/PSR-12 naming conventions and the project's consistent naming choices: PascalCase class/interface/trait/enum names and enum cases, camelCase methods/functions/properties/local variables and parameters, UPPER_SNAKE_CASE ordinary constants. Keep required Laravel names and database attributes (typically snake_case) unchanged. Use meaningful names rather than cryptic abbreviations.
- Visually separate logical steps with a single blank line. Leave a blank line before and after `if`, `foreach`, `for`, `while`, and other control blocks when adjacent to other statements. Keep `else`, `elseif`, `catch` and `finally` attached to their corresponding block, without artificial gaps.
- Group closely related statements together. Separate a call to an injected service or repository from preceding setup and subsequent processing when it represents a distinct logical step. Avoid dense, run-together blocks of code, unnecessary blank lines, or unrelated formatting churn.
- Format changed PHP files using the project's configured Laravel Pint rules; review the resulting code for readability and the project-specific spacing conventions.

## PHPDoc and method signatures

- Start every class method PHPDoc with a short, meaningful description of what the method does or why it exists, followed by a blank PHPDoc line before its tags. Keep it to one concise sentence, without restating every parameter or implementation detail. Preserve the existing bilingual class-level documentation convention.

- Keep PHPDoc parameter and return types concise for arrays, objects, collections, iterables and other container types. Use the actual outer type (e.g. `array`, `object`, `Collection`, `iterable`, or a concrete class when known), preserving unions and nullability. Do not describe internal keys, properties, element types, shapes, generic type arguments or `Type[]` unless the user explicitly requests such detail. Examples: `@param array $data`, `@return array|null`, `@return object`, `@return Collection`.

- Add a concise PHPDoc block to all class methods that accept parameters, return a value or `void`, or may throw exceptions. List each `@param` with its type and name; declare the actual `@return` type (including union, nullable or void types); include `@throws` only for exceptions explicitly thrown or rethrown by the method itself and allowed to propagate to the caller (including direct `throw` of an exception factory result). Do not enumerate implicit exceptions from framework methods, dependencies, database queries, HTTP clients, or hypothetical failures. Do not document returned error resources or exceptions handled within the method as thrown exceptions.
- Declare native PHP parameter and return types wherever possible, including union types, nullable types and `void`. PHPDoc must agree with the signature and actual behavior. Use precise PHPDoc array shapes/generics when native PHP types cannot express them.
- Keep PHPDoc compact: tags only by default; add a short explanatory sentence only when it clarifies non-obvious behavior. Avoid long summaries that merely repeat method names or implementation details.

Example format (illustrative types and method only):

```php
/**
 * Update a record by its identifier.
 *
 * @param int $id
 * @param array $data
 *
 * @return Model|null
 * @throws Exception
 */
public function update(int $id, array $data): ?Model
```

### Class-level and Eloquent model PHPDoc

- Add a concise class-level PHPDoc to services and other classes containing meaningful application/business logic. Describe the class's responsibility in one short Russian sentence and one short English sentence; avoid verbose summaries or descriptions of trivial classes.
- When creating or modifying an Eloquent model, include a short bilingual class description explaining what entity the model represents and what its responsibility is. Below that description document the actual database attributes, their PHP types and nullability with `@property`, computed/read-only attributes and relationships with `@property-read` as appropriate, and useful model-specific dynamic methods if present. Follow the PHPDoc style generated by Laravel IDE Helper (`barryvdh/laravel-ide-helper`); keep the annotations synchronized with migrations, casts, accessors and relationships. Never invent fields or relationships.
- Use the existing IDE Helper generator for the specific model if installed and appropriate, preserving the manual class description. When generating the first model in a project, check whether Laravel IDE Helper is installed. If absent, offer once to install the compatible `barryvdh/laravel-ide-helper` as a development dependency; do not install without the user's approval. If the user declines or the package is unavailable, write equivalent accurate annotations manually. Do not regenerate unrelated models without approval. Document methods that contain logic using the method PHPDoc conventions above.

Illustrative class-level and model PHPDoc examples (replace the names, properties, and types with those of the actual class):

```php
/**
 * Сервис нормализации адресов.
 * Service for normalizing addresses.
 */
class AddressService
{
    /**
     * @param string $address
     *
     * @return string
     */
    public function normalize(string $address): string
    {
        return trim($address);
    }
}
```

```php
/**
 * Модель населённого пункта.
 * Model representing a locality.
 *
 * @property int $id
 * @property string $name
 * @property int|null $region_id
 * @property CityType $type
 * @property-read Region|null $region
 */
class City extends Model
```

## Form Request validation

- Use dedicated Laravel Form Request classes for incoming data requiring validation (POST, PUT, PATCH, and other HTTP methods as applicable). Include explicit `public function authorize(): bool` and `public function rules(): array` methods.
- Return `true` from `authorize()` by default because request classes are responsible for validation. Ensure authentication and any required authorization are implemented through the appropriate middleware, policies, or other established authorization layer; never bypass required access checks.
- In `rules()`, return an associative array of fields mapped to arrays of validation rules, not pipe-delimited strings. Prefer the standard native Laravel rules documented for the installed Laravel version. Use Rule objects when needed; do not invent unsupported rules or copy API syntax from another version.

Example (illustrative validation rules only):

```php
class RegisterRequest extends FormRequest
{
    /**
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }
}
```

Apply only the rules appropriate to the actual request fields, not the illustrative registration schema.

## Throwing exceptions

- Never use Laravel `abort()`, `abort_if()`, or `abort_unless()` helpers for application errors. Use a readable explicit conditional and `throw new Exception(...)` by default. Import Exception with a use statement. Use a specialized exception class only when its type is necessary for distinct recovery, meaningful domain semantics, or preserving the intended HTTP status. Do not introduce specialized types merely for categorization.
- Let exceptions propagate to the agreed controller `try/catch` and shared `ErrorResource` or the global exception handler for errors outside the controller. Do not silently swallow exceptions or leak internal technical details to clients.

Example:

```php
if ($address === null) {
    throw new NotFoundHttpException('Address not found.');
}
```

## Eloquent queries

- Omit redundant `Model::query()` when the query can begin with an equivalent static Eloquent method such as `Model::where()`, `Model::select()`, or `Model::with()`. Keep `query()` only where an explicit builder is needed (e.g. initializing a builder before applying conditional clauses) or removing it changes behavior. Prefer the shortest readable form that preserves query semantics.

Example:

```php
$places = Place::where('is_active', true)
    ->where('category', $category)
    ->get();
```

Do not prepend `Place::query()` in this example.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
