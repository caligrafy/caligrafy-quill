<?php

use PHPUnit\Framework\TestCase;

/**
 * Every PHP file of the framework compiles without a warning on the PHP that runs the tests: a new PHP version that
 * deprecates something the framework does fails here first (2.38.0, PHP 8.6)
 */
class CompileTest extends TestCase
{
    public function testEveryFileCompilesWithoutAWarning()
    {
        $root = dirname(__DIR__, 2);
        $files = array($root . '/caligrafer.php');
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/framework', FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
        $this->assertGreaterThan(50, count($files));
        $found = array();
        foreach (array_chunk($files, 40) as $some) {
            $command = escapeshellarg(PHP_BINARY) . ' -d display_errors=1 -d log_errors=0 -d error_reporting=-1 -l';
            exec($command . ' ' . implode(' ', array_map('escapeshellarg', $some)) . ' 2>&1', $lines);
            $found = array_merge($found, preg_grep('/deprecated|warning|error/i', preg_grep('/^No syntax errors/', $lines, PREG_GREP_INVERT)));
        }
        $this->assertSame(array(), $found);
    }
}
