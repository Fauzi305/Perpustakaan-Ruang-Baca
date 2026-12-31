<?php

namespace Config;

class Paths
{
    public string $systemDirectory = __DIR__ . '/../../vendor/codeigniter4/framework/system';
    public string $appDirectory = __DIR__ . '/..';
    public string $writableDirectory = __DIR__ . '/../../writable';
    public string $testsDirectory = __DIR__ . '/../../tests';
    public string $viewDirectory = __DIR__ . '/../Views';
    public string $envDirectory = __DIR__ . '/../../';

    public function __construct()
    {
        $defaultWritable = realpath($this->writableDirectory) ?: $this->writableDirectory;

        if (! is_dir($defaultWritable . '/logs') || ! is_writable($defaultWritable) || ! is_writable($defaultWritable . '/logs')) {
            $tmpWritable = '/tmp/ruang-baca-writable';
            foreach (['', '/cache', '/logs', '/session', '/debugbar', '/rate-limits', '/uploads/pdf'] as $sub) {
                if (! is_dir($tmpWritable . $sub)) {
                    @mkdir($tmpWritable . $sub, 0777, true);
                }
            }

            $srcPdf = $defaultWritable . '/uploads/pdf';
            if (is_dir($srcPdf)) {
                foreach (glob($srcPdf . '/*.pdf') ?: [] as $pdf) {
                    $dest = $tmpWritable . '/uploads/pdf/' . basename($pdf);
                    if (! is_file($dest)) {
                        @copy($pdf, $dest);
                    }
                }
            }

            $this->writableDirectory = $tmpWritable;
        }
    }
}
