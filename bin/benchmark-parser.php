<?php

declare(strict_types=1);

namespace IgliHoxha\DoctrineDynamicFinder\Bench;

use IgliHoxha\DoctrineDynamicFinder\Parser\FinderMethodParser;

/*
 * Micro-benchmark for FinderMethodParser::parse().
 *
 * This backs the "parsing is not worth memoizing" claim with a number you can re-run.
 * It is a dev tool, not a test: run it by hand (composer bench) or in CI as an FYI, but
 * do not gate the build on wall-clock timings, which are noisy across machines.
 *
 * Usage:
 *     php bin/benchmark-parser.php [iterations]   # default 1_000_000
 */

$autoload = __DIR__.'/../vendor/autoload.php';

if (!is_file($autoload)) {
    fwrite(\STDERR, "Run 'composer install' first: {$autoload} is missing.\n");

    exit(1);
}

require $autoload;

$iterations = isset($argv[1]) ? max(1, (int) $argv[1]) : 1_000_000;

// One representative name per grammar branch, plus two non-finders that fall through.
$methods = [
    'findByStatus',                     // single field, collection
    'findOneByEmail',                   // single field, one result
    'findByStatusAndTypeAndName',       // multi field
    'findOneByIdWithAuthorAndComments', // field + relations
    'findByGrandTotal',                 // word-boundary-safe field
    'save',                             // non-finder, returns null
    'getSomething',                     // non-finder, returns null
];

$parser = new FinderMethodParser();

// Warm up the opcache/JIT and the regex engine so the timed loop is steady-state.
for ($i = 0; $i < 10_000; ++$i) {
    foreach ($methods as $method) {
        $parser->parse($method);
    }
}

$calls = $iterations * \count($methods);

$start = hrtime(true);
for ($i = 0; $i < $iterations; ++$i) {
    foreach ($methods as $method) {
        $parser->parse($method);
    }
}
$elapsedNs = hrtime(true) - $start;

$nsPerCall = $elapsedNs / $calls;
$callsPerSecond = 1_000_000_000 / $nsPerCall;

printf("FinderMethodParser::parse() benchmark\n");
printf("  PHP:            %s\n", \PHP_VERSION);
printf("  distinct names: %d\n", \count($methods));
printf("  total calls:    %s\n", number_format($calls));
printf("  elapsed:        %.3f ms\n", $elapsedNs / 1_000_000);
printf("  per call:       %.1f ns\n", $nsPerCall);
printf("  throughput:     %s calls/sec\n", number_format($callsPerSecond));
