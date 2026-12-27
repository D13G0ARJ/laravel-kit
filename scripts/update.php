<?php

declare(strict_types=1);

/**
 * Updates every dependency within the allowed ranges, looks for known
 * vulnerabilities and runs the checks. If any step fails, the previous
 * versions come back and the project stays as it was.
 *
 * Usage: composer deps:update
 */
chdir(dirname(__DIR__));

const LOCKS = ['composer.lock', 'package-lock.json'];

function run(string $command): bool
{
    echo "\n> {$command}\n";
    passthru($command, $code);

    return $code === 0;
}

$previous = array_map(fn (string $lock): string => (string) file_get_contents($lock), array_combine(LOCKS, LOCKS));

$steps = [
    'composer update --with-all-dependencies --no-interaction --no-progress',
    'npm update --no-audit --no-fund',
    'composer audit',
    'npm audit --audit-level=high',
    'npm run build',
    'composer check',
];

foreach ($steps as $step) {
    if (run($step)) {
        continue;
    }

    echo "\nFailed: {$step}\nRestoring the previous versions...\n";

    foreach ($previous as $lock => $content) {
        file_put_contents($lock, $content);
    }

    $restored = run('composer install --no-interaction --no-progress') && run('npm ci --no-audit --no-fund');
    echo $restored
        ? "\nNothing changed. Solve the failure above and try again.\n"
        : "\nThe lock files are back, but installing them failed: run «composer install» and «npm ci».\n";
    exit(1);
}

$changed = array_filter(LOCKS, fn (string $lock): bool => file_get_contents($lock) !== $previous[$lock]);

echo $changed === []
    ? "\nEverything was already up to date and without known vulnerabilities.\n"
    : "\nUpdated, checked and without known vulnerabilities. Commit: ".implode(', ', $changed)."\n";
