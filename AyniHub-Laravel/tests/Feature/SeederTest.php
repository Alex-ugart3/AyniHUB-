<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Datos de demostración: verduras nuevas con galería de fotos y ubicación en el mapa. */
class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_vegetables_have_prices_photos_and_map_point(): void
    {
        $this->seed();

        $esperado = ['Camote' => [2.50, 2], 'Choclo cusqueño' => [2.00, 3], 'Lechuga' => [1.50, 2], 'Arvejas' => [6.00, 1]];
        foreach ($esperado as $nombre => [$precio, $fotos]) {
            $p = Product::where('name', $nombre)->firstOrFail();
            $this->assertEquals($precio, $p->price, $nombre);
            $this->assertCount($fotos, $p->images, "fotos de $nombre");
            $this->assertNotNull($p->latitude, "mapa de $nombre");
            foreach ($p->images as $img) {
                $this->assertFileExists(public_path($img->path));
            }
            $this->assertSame($p->images->first()->path, $p->image); // portada = primera foto
        }
    }

    public function test_seeding_twice_does_not_duplicate_anything(): void
    {
        $this->seed();
        $productos = Product::count();
        $usuarios = User::count();

        $this->seed();

        $this->assertSame($productos, Product::count());
        $this->assertSame($usuarios, User::count());
        $this->assertDatabaseCount('product_images', \App\Models\ProductImage::count());
    }

    public function test_demo_data_has_one_admin_and_verified_producers(): void
    {
        $this->seed();

        $this->assertSame(1, User::where('role', 'gestor')->count());
        $this->assertNotNull(User::where('contact', 'productor@aynihub.pe')->value('verified_at'));
        $this->assertNull(User::where('contact', 'huaman@aynihub.pe')->value('verified_at'));
    }
}
