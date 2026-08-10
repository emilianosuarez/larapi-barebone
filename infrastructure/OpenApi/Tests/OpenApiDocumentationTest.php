<?php

namespace Infrastructure\OpenApi\Tests;

use Infrastructure\Testing\TestCase;
use Symfony\Component\Finder\Finder;

/**
 * Covers specs/008-openapi-documentation spec.md User Stories 1-3:
 * every registered route is documented, every documented request/response
 * shape resolves to a real schema (no dangling $ref), and no controller or
 * model reverts to the old, inert docblock-style @OA annotations.
 *
 * L5_SWAGGER_GENERATE_ALWAYS=true (phpunit.xml) forces regeneration from
 * current attributes on every request here, so this always checks live
 * output rather than a stale cached storage/api-docs/api-docs.json.
 */
class OpenApiDocumentationTest extends TestCase
{
    public function test_generated_docs_cover_every_registered_api_route()
    {
        $response = $this->getJson('/docs');
        $response->assertStatus(200);

        $docs = $response->json();
        $documentedPaths = $docs['paths'] ?? [];

        foreach ($this->registeredApiRoutes() as [$method, $path]) {
            $this->assertArrayHasKey(
                $path,
                $documentedPaths,
                "Route {$method} {$path} is not documented in the generated OpenAPI spec."
            );
            $this->assertArrayHasKey(
                $method,
                $documentedPaths[$path],
                "Route {$method} {$path} is missing its {$method} operation in the generated OpenAPI spec."
            );
        }
    }

    public function test_generated_docs_have_no_dangling_schema_refs()
    {
        $response = $this->getJson('/docs');
        $response->assertStatus(200);

        $docs = $response->json();
        $schemaNames = array_keys($docs['components']['schemas'] ?? []);

        $refs = [];
        $this->collectRefs($docs, $refs);

        foreach (array_unique($refs) as $ref) {
            $schemaName = str_replace('#/components/schemas/', '', $ref);
            $this->assertContains(
                $schemaName,
                $schemaNames,
                "\$ref \"{$ref}\" does not resolve to any defined schema."
            );
        }

        $this->assertNotEmpty($schemaNames, 'Expected at least one schema to be defined.');
    }

    public function test_no_docblock_style_oa_annotations_remain()
    {
        $finder = (new Finder())
            ->files()
            ->in([base_path('api'), base_path('infrastructure')])
            ->name('*.php');

        // Built at runtime (not a literal '@OA\' in this file) so this guard
        // test doesn't flag its own source when it scans api/ + infrastructure/.
        $docblockAnnotationMarker = '@' . 'OA' . '\\';

        $offenders = [];
        foreach ($finder as $file) {
            if ($file->getRealPath() === __FILE__) {
                continue;
            }

            if (str_contains($file->getContents(), $docblockAnnotationMarker)) {
                $offenders[] = $file->getRelativePathname();
            }
        }

        $this->assertEmpty(
            $offenders,
            'Found leftover docblock-style @OA annotations (should be #[OA\\...] attributes) in: '
                . implode(', ', $offenders)
        );
    }

    /**
     * @return list<array{0: string, 1: string}> [http method, path relative to /api]
     */
    private function registeredApiRoutes(): array
    {
        $routes = [];

        foreach (app('router')->getRoutes() as $route) {
            $uri = $route->uri();

            if ($uri !== 'api' && ! str_starts_with($uri, 'api/')) {
                continue;
            }

            // l5-swagger's own UI/spec-serving routes, not application
            // endpoints — they aren't (and shouldn't be) part of the
            // generated spec's own `paths`.
            if (str_starts_with((string) $route->getName(), 'l5-swagger.')) {
                continue;
            }

            $path = $uri === 'api' ? '/' : '/' . substr($uri, strlen('api/'));

            foreach ($route->methods() as $method) {
                if ($method === 'HEAD') {
                    continue;
                }

                $routes[] = [strtolower($method), $path];
            }
        }

        return $routes;
    }

    private function collectRefs(mixed $data, array &$refs): void
    {
        if (! is_array($data)) {
            return;
        }

        foreach ($data as $key => $value) {
            if ($key === '$ref' && is_string($value)) {
                $refs[] = $value;
                continue;
            }

            $this->collectRefs($value, $refs);
        }
    }
}
