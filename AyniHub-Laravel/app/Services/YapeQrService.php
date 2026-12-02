<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/** Guarda y elimina la imagen del QR de Yape de un productor (nombre aleatorio, solo imágenes). */
class YapeQrService
{
    private const PREFIX = 'uploads/yape/';

    /** Guarda el archivo y devuelve la ruta relativa a /public (ej. uploads/yape/xxxx.png). */
    public function store(UploadedFile $file): string
    {
        $dir = config('aynihub.yape_uploads_path');
        File::ensureDirectoryExists($dir);

        $name = Str::uuid()->toString().'.'.$file->extension();
        $file->move($dir, $name);

        return self::PREFIX.$name;
    }

    public function delete(?string $path): void
    {
        if (! $path || ! str_starts_with($path, self::PREFIX)) {
            return;
        }

        $full = rtrim(config('aynihub.yape_uploads_path'), '/\\').DIRECTORY_SEPARATOR.basename($path);
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
