<?php

namespace Webklex\PDFMerger\Test;

use Illuminate\Filesystem\Filesystem;
use Orchestra\Testbench\TestCase as Orchestra;
use Webklex\PDFMerger\Providers\PDFMergerServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * Directory for the fixtures and results of the current test.
     *
     * @var string
     */
    protected $workDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->workDir = sys_get_temp_dir() . '/pdfmerger-tests-' . bin2hex(random_bytes(6));
        mkdir($this->workDir, 0777, true);
    }

    protected function tearDown(): void
    {
        (new Filesystem())->deleteDirectory($this->workDir);

        parent::tearDown();
    }

    protected function getPackageProviders($app)
    {
        return [PDFMergerServiceProvider::class];
    }

    /**
     * Write a fixture into the work directory and return its path.
     */
    protected function fixture(string $name, string $content): string
    {
        $path = $this->workDir . '/' . $name;
        file_put_contents($path, $content);

        return $path;
    }
}
