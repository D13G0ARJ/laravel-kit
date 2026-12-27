<?php

declare(strict_types=1);

/**
 * Runs after Claude edits a file: formats it and, for the files with a size
 * limit, checks the source rules at once instead of at commit time.
 */
$root = dirname(__DIR__, 2);
$input = json_decode((string) stream_get_contents(STDIN), true);
$file = is_array($input) ? ($input['tool_input']['file_path'] ?? '') : '';

if (! is_string($file) || ! is_file($file)) {
    exit(0);
}

$run = function (string $command) use ($root): array {
    chdir($root);
    exec($command.' 2>&1', $output, $code);

    return [$code, implode("\n", $output)];
};

if (str_ends_with($file, '.php')) {
    $run('php vendor/bin/pint --quiet '.escapeshellarg($file));
}

if (preg_match('/\.(php|vue)$/', $file) === 1) {
    [$code, $output] = $run('php vendor/bin/pest tests/Architecture/SourceRulesTest.php --compact');

    if ($code !== 0) {
        // Exit code 2 sends the message back to Claude.
        fwrite(STDERR, "This edit breaks a project rule (see CLAUDE.md):\n{$output}");
        exit(2);
    }
}
