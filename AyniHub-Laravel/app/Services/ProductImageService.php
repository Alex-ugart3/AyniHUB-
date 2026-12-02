<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;


class ProductImageService
{
    private const PREFIX = 'uploads/products/';

    
    public function attach(Product $product, array $files): void
    {
        $position = (int) $product->images()->max('position') + 1;

        foreach ($files as $file) {
            $product->images()->create(['path' => $this->store($file), 'position' => $position++]);
        }

        $this->refreshCover($product);
    }

   
    public function remove(Product $product, ProductImage $image): void
    {
        $this->deleteFile($image->path);
        $image->delete();
        $this->refreshCover($product);
    }

   
    public function removeAll(Product $product): void
    {
        foreach ($product->images as $image) {
            $this->deleteFile($image->path);
        }
        $this->deleteFile($product->image);
    }

    
    private function refreshCover(Product $product): void
    {
        $cover = $product->images()->first();
        $product->update(['image' => $cover?->path]);
    }

    private function store(UploadedFile $file): string
    {
        $dir = config('aynihub.uploads_path');
        File::ensureDirectoryExists($dir);

        $name = Str::uuid()->toString().'.'.$file->extension();
        $file->move($dir, $name);

        return self::PREFIX.$name;
    }

    
    private function deleteFile(?string $path): void
    {
        if (! $path || ! str_starts_with($path, self::PREFIX)) {
            return;
        }

        $full = rtrim(config('aynihub.uploads_path'), '/\\').DIRECTORY_SEPARATOR.basename($path);
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
