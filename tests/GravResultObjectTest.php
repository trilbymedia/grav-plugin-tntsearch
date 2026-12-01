<?php
/**
 * Regression test for getgrav/grav#4434: reading past the last row must end
 * the indexer's loop quietly. Grav 2 turns PHP warnings into exceptions, so the
 * "Undefined array key" warning the read past the end raised failed every
 * page move (onAdminAfterSaveAs reindexes) with a 500.
 *
 * Run: php tests/GravResultObjectTest.php   (exit code 0 = pass)
 */
require __DIR__ . '/../classes/GravResultObject.php';

use Grav\Plugin\TNTSearch\GravResultObject;

// Same as Grav 2's error handler (Whoops): every warning becomes an exception.
set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
    throw new ErrorException($message, 0, $level, $file, $line);
});

$result = new GravResultObject([['id' => 1, 'name' => 'a'], ['id' => 2, 'name' => 'b']]);

$rows = [];
try {
    // The loop TNTIndexer::run() runs over the result.
    while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
        $rows[] = $row['id'];
    }
} catch (ErrorException $e) {
    fwrite(STDERR, "FAIL: fetch() past the last row raised: {$e->getMessage()}\n");
    exit(1);
}

if ($rows !== [1, 2]) {
    fwrite(STDERR, 'FAIL: expected rows [1, 2], got ' . json_encode($rows) . "\n");
    exit(1);
}

echo "OK\n";
