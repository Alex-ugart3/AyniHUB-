<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;

abstract class TestCase extends BaseTestCase
{
    private string $uploadsDir = '';

    /** Las fotos subidas en las pruebas van a una carpeta temporal (no ensucian public/uploads). */
    protected function setUp(): void
    {
        parent::setUp();
        $this->uploadsDir = storage_path('framework/testing/uploads/'.uniqid('t', true));
        config(['aynihub.uploads_path' => $this->uploadsDir]);
    }

    protected function tearDown(): void
    {
        if ($this->uploadsDir !== '' && is_dir($this->uploadsDir)) {
            File::deleteDirectory($this->uploadsDir);
        }
        parent::tearDown();
    }

    /** Archivos que quedaron guardados en la carpeta temporal de subidas. */
    protected function uploadedFiles(): array
    {
        return is_dir($this->uploadsDir) ? array_values(array_diff(scandir($this->uploadsDir), ['.', '..'])) : [];
    }
}
