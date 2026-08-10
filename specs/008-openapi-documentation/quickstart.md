# Quickstart: Validate OpenAPI Documentation

## Prerequisites

- Dependencies installed: `composer install`
- `config/l5-swagger.php` published and configured (see plan.md /
  tasks.md for the exact publish + config edit)

## 1. Generate the spec from current attributes

```bash
php artisan l5-swagger:generate
```

**Expected**: exits 0, writes `storage/api-docs/api-docs.json`. A non-zero
exit or an exception (e.g. "Required @OA\PathItem() not found" or an
unresolved `$ref`) means an attribute is malformed or a `$ref` points to a
schema that doesn't exist — fix before continuing (see spec.md Edge Cases:
generation must fail loudly, not silently produce an incomplete document).

## 2. Confirm every real endpoint is present

```bash
php artisan route:list --path=api --json > /tmp/routes.json
php -r '
$routes = json_decode(file_get_contents("/tmp/routes.json"), true);
$docs = json_decode(file_get_contents("storage/api-docs/api-docs.json"), true);
$docPaths = array_keys($docs["paths"] ?? []);
foreach ($routes as $r) {
    $path = "/" . preg_replace("#^api/#", "", $r["uri"]);
    $found = in_array($path, $docPaths, true);
    echo ($found ? "OK   " : "MISSING ") . $r["method"] . " " . $path . PHP_EOL;
}
'
```

**Expected**: every line reads `OK`, none read `MISSING` — this is SC-001
(100% of registered routes appear in the published reference).

## 3. Open the browsable UI

```bash
php artisan serve
```

Then open `http://127.0.0.1:8000/api/documentation` in a browser.

**Expected**: a rendered Swagger UI page loads (not a JSON download, not an
error), grouped by tag (`roles`, `permissions`, `users`, `ecosystems`,
`auth`) per FR-011. Expanding any endpoint that requires authentication
shows a lock icon and lists `401` among its responses (FR-006). Expanding
`POST /roles` (or any endpoint with a request body) shows the required
fields and an example value (FR-004/User Story 2).

## 4. Automated check (CI)

```bash
vendor/bin/phpunit
```

**Expected**: green, including the new OpenAPI feature test (added in
implementation) that requests the generated docs JSON route and asserts
every currently-registered route's path is present — this is what makes
SC-004 ("loads successfully ... in the project's CI environment on a clean
checkout") continuously verified rather than a one-time manual check.
