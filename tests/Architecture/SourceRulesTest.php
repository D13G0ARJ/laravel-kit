<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

/**
 * Rules about the text of the code, which the type checkers do not see.
 * Each test returns the offending files so the message says what to fix.
 */
const MAX_CONTROLLER_LINES = 120;
const MAX_METHOD_LINES = 30;
const MAX_CLASS_LINES = 250;
const MAX_PAGE_LINES = 200;
const MAX_COMPONENT_LINES = 300;

/**
 * @param  list<string>|string  $folders
 * @return array<string, string> Relative path => content
 */
function sources(array|string $folders, string $pattern): array
{
    $root = dirname(__DIR__, 2);
    $files = [];

    foreach (Finder::create()->files()->in(array_map(fn (string $folder): string => "{$root}/{$folder}", (array) $folders))->name($pattern) as $file) {
        $files[str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1))] = $file->getContents();
    }

    return $files;
}

/**
 * @param  array<string, string>  $sources
 * @return list<string>
 */
function longerThan(array $sources, int $limit): array
{
    $lines = array_map(fn (string $content): int => substr_count($content, "\n"), $sources);

    return array_keys(array_filter($lines, fn (int $count): bool => $count > $limit));
}

/**
 * @param  array<string, string>  $sources
 * @return list<string>
 */
function matching(array $sources, string $pattern): array
{
    return array_keys(preg_grep($pattern, $sources) ?: []);
}

/**
 * @param  array<string, string>  $sources
 * @param  list<string>  $prefixes
 * @return array<string, string>
 */
function outside(array $sources, array $prefixes): array
{
    return array_filter(
        $sources,
        fn (string $path): bool => array_filter($prefixes, fn (string $prefix): bool => str_starts_with($path, $prefix)) === [],
        ARRAY_FILTER_USE_KEY,
    );
}

/**
 * @return list<string>
 */
function longMethods(string $path, string $code): array
{
    $tokens = PhpToken::tokenize($code);
    $found = [];
    $name = null;
    $start = $depth = 0;

    foreach ($tokens as $index => $token) {
        if ($token->is(T_FUNCTION) && $name === null && ($tokens[$index + 2] ?? null)?->is(T_STRING)) {
            [$name, $start, $depth] = [$tokens[$index + 2]->text, $token->line, 0];
        } elseif ($name !== null && $token->text === ';' && $depth === 0) {
            $name = null;
        } elseif ($name !== null && in_array($token->text, ['{', '${'], true)) {
            $depth++;
        } elseif ($name !== null && $token->text === '}' && --$depth === 0) {
            if ($token->line - $start > MAX_METHOD_LINES) {
                $found[] = "{$path}::{$name}";
            }
            $name = null;
        }
    }

    return $found;
}

it('has no giant controllers, classes or methods', function (): void {
    $classes = sources('app', '*.php');

    expect(longerThan(sources('app', '*Controller.php'), MAX_CONTROLLER_LINES))->toBe([])
        ->and(longerThan($classes, MAX_CLASS_LINES))->toBe([])
        ->and(array_merge(...array_values(array_map(longMethods(...), array_keys($classes), $classes))))->toBe([]);
});

it('has no giant pages or components', function (): void {
    expect(longerThan(sources('resources/js/pages', '*.vue'), MAX_PAGE_LINES))->toBe([])
        ->and(longerThan(sources(['resources/js/components', 'resources/js/modules'], '*.vue'), MAX_COMPONENT_LINES))->toBe([]);
});

it('draws every table with DataTable', function (): void {
    $views = outside(sources('resources/js', '*.vue'), ['resources/js/components/data/', 'resources/js/components/ui/']);

    expect(matching($views, '/<table[\s>]/'))->toBe([]);
});

it('writes every module form with FormModal and useProtectedForm', function (): void {
    $views = outside(sources(['resources/js/pages', 'resources/js/modules'], '*.vue'), [
        'resources/js/pages/auth/',
        'resources/js/pages/settings/',
    ]);

    expect(matching($views, '/<form[\s>]|<Form[\s>]|\buseForm\b|components\/ui\/(dialog|input|select)/'))->toBe([]);
});

it('uses the shared components instead of raw controls', function (): void {
    $views = sources(['resources/js/pages', 'resources/js/modules'], '*.vue');

    expect(matching($views, '/<(button|input|select|textarea)[\s>]/'))->toBe([]);
});

it('lets modules use each other only through actions, models and enums', function (): void {
    $offenders = [];

    foreach (sources('app/Modules', '*.php') as $path => $code) {
        $own = explode('/', $path)[2];
        preg_match_all('/App\\\\Modules\\\\(\w+)\\\\(\w+)/', $code, $uses, PREG_SET_ORDER);

        foreach ($uses as [, $module, $layer]) {
            if ($module !== $own && ! in_array($layer, ['Actions', 'Data', 'Enums', 'Models'], true)) {
                $offenders[] = "{$path} -> {$module}\\{$layer}";
            }
        }
    }

    expect($offenders)->toBe([]);
});

it('only contains invented people', function (): void {
    $data = [
        ...sources(['app', 'database', 'tests', 'stubs', 'resources'], '/\.(php|vue|ts|stub)$/'),
    ];
    foreach (['README.md', 'README.es.md', 'CLAUDE.md'] as $document) {
        $data[$document] = (string) file_get_contents(dirname(__DIR__, 2)."/{$document}");
    }

    $offenders = [];

    foreach ($data as $path => $content) {
        preg_match_all('/[\w.+-]+@([\w-]+(?:\.[\w-]+)+)/', $content, $emails, PREG_SET_ORDER);

        foreach ($emails as [$email, $domain]) {
            if (preg_match('/^(example\.(com|org|net)|[\w.-]+\.test)$/i', $domain) !== 1) {
                $offenders[] = "{$path}: {$email}";
            }
        }
    }

    expect($offenders)->toBe([]);
});
