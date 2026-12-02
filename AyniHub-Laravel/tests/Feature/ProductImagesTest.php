<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\FakesPhotos;
use Tests\TestCase;

/** Subida de fotos al crear/editar productos, ubicación en el mapa y seguridad de los archivos. */
class ProductImagesTest extends TestCase
{
    use RefreshDatabase, FakesPhotos;

    private function datos(array $extra = []): array
    {
        return array_merge(['name' => 'Camote', 'price' => 2.5, 'unit' => 'kilo', 'location' => 'Feria dominical'], $extra);
    }

    public function test_productor_creates_product_with_photos_and_map_point(): void
    {
        $productor = User::factory()->productor()->create();

        $r = $this->actingAs($productor)->postJson('/productos', $this->datos([
            'images' => [$this->foto('a.png'), $this->foto('b.png')], 'latitude' => -13.3941, 'longitude' => -72.0467,
        ]))->assertCreated()->assertJsonCount(2, 'images');

        $this->assertCount(2, $this->uploadedFiles());
        $this->assertStringStartsWith('uploads/products/', $r->json('image'));       // portada = 1.ª foto
        $this->assertSame($r->json('images.0.path'), $r->json('image'));
        $this->assertDatabaseHas('products', ['id' => $r->json('id'), 'latitude' => -13.3941, 'longitude' => -72.0467]);
        $this->assertDatabaseCount('product_images', 2);
    }

    public function test_photo_is_required_when_creating(): void
    {
        $this->actingAs(User::factory()->productor()->create())->postJson('/productos', $this->datos())
            ->assertStatus(422)->assertJsonValidationErrors(['images']);
    }

    public function test_more_than_four_photos_are_rejected(): void
    {
        $fotos = array_map(fn ($i) => $this->foto("f$i.png"), range(1, 5));

        $this->actingAs(User::factory()->productor()->create())->postJson('/productos', $this->datos(['images' => $fotos]))
            ->assertStatus(422)->assertJsonValidationErrors(['images']);
        $this->assertSame([], $this->uploadedFiles());
    }

    public function test_non_image_files_are_rejected(): void
    {
        $productor = User::factory()->productor()->create();

        foreach (['documento.pdf', 'script.php', 'archivo.exe', 'imagen.svg'] as $nombre) {
            $this->actingAs($productor)->postJson('/productos', $this->datos(['images' => [UploadedFile::fake()->create($nombre, 10)]]))
                ->assertStatus(422)->assertJsonValidationErrors(['images.0']);
        }
        $this->assertSame([], $this->uploadedFiles());
    }

    /** Un script PHP renombrado a .jpg se detecta por su CONTENIDO y no se guarda. */
    public function test_php_script_disguised_as_jpg_is_rejected(): void
    {
        $tmp = tempnam(sys_get_temp_dir(), 'ayni');
        file_put_contents($tmp, '<?php echo "hack"; ?>');
        $falso = new UploadedFile($tmp, 'foto.jpg', 'image/jpeg', null, true);

        $this->actingAs(User::factory()->productor()->create())->postJson('/productos', $this->datos(['images' => [$falso]]))
            ->assertStatus(422)->assertJsonValidationErrors(['images.0']);
        $this->assertSame([], $this->uploadedFiles());
        @unlink($tmp);
    }

    public function test_oversized_photo_is_rejected(): void
    {
        $grande = UploadedFile::fake()->createWithContent('grande.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
        $grande->sizeToReport = 3 * 1024 * 1024;

        $this->actingAs(User::factory()->productor()->create())->postJson('/productos', $this->datos(['images' => [$grande]]))
            ->assertStatus(422)->assertJsonValidationErrors(['images.0']);
    }

    public function test_map_point_is_validated(): void
    {
        $productor = User::factory()->productor()->create();
        $base = $this->datos(['images' => [$this->foto()]]);

        $this->actingAs($productor)->postJson('/productos', $base + ['latitude' => 95, 'longitude' => 10])->assertStatus(422)->assertJsonValidationErrors(['latitude']);
        // Fuera de Chinchero (Lima) no se acepta.
        $this->actingAs($productor)->postJson('/productos', $base + ['latitude' => -12.0464, 'longitude' => -77.0428])->assertStatus(422)->assertJsonValidationErrors(['latitude', 'longitude']);
        $this->actingAs($productor)->postJson('/productos', $base + ['latitude' => -13.5319, 'longitude' => -71.9675])->assertStatus(422); // ciudad del Cusco
        $this->actingAs($productor)->postJson('/productos', $base + ['latitude' => -13.4])->assertStatus(422)->assertJsonValidationErrors(['longitude']);
        $this->actingAs($productor)->postJson('/productos', $base + ['latitude' => 'abc', 'longitude' => 'x'])->assertStatus(422);
    }

    public function test_update_adds_photos_but_respects_the_limit(): void
    {
        $productor = User::factory()->productor()->create();
        $p = $this->actingAs($productor)->postJson('/productos', $this->datos(['images' => [$this->foto(), $this->foto(), $this->foto()]]))->json('id');

        $this->actingAs($productor)->postJson("/productos/$p", $this->datos(['images' => [$this->foto(), $this->foto()]]))->assertStatus(422);
        $this->actingAs($productor)->postJson("/productos/$p", $this->datos(['name' => 'Camote morado', 'images' => [$this->foto()]]))
            ->assertOk()->assertJsonCount(4, 'images')->assertJsonPath('name', 'Camote morado');
    }

    public function test_remove_single_photo_deletes_file_and_keeps_at_least_one(): void
    {
        $productor = User::factory()->productor()->create();
        $r = $this->actingAs($productor)->postJson('/productos', $this->datos(['images' => [$this->foto(), $this->foto()]]));
        $id = $r->json('id');
        [$primera, $segunda] = $r->json('images');

        $this->actingAs($productor)->deleteJson("/productos/$id/imagenes/{$primera['id']}")->assertOk()
            ->assertJsonCount(1, 'images')->assertJsonPath('image', $segunda['path']); // la portada pasa a la siguiente
        $this->assertCount(1, $this->uploadedFiles());

        $this->actingAs($productor)->deleteJson("/productos/$id/imagenes/{$segunda['id']}")->assertStatus(422); // última foto
    }

    public function test_only_the_owner_can_remove_photos(): void
    {
        $dueno = User::factory()->productor()->create();
        $r = $this->actingAs($dueno)->postJson('/productos', $this->datos(['images' => [$this->foto(), $this->foto()]]));
        $img = $r->json('images.0.id');

        $this->actingAs(User::factory()->productor()->create())->deleteJson("/productos/{$r->json('id')}/imagenes/$img")->assertForbidden();
        $this->actingAs(User::factory()->gestor()->create())->deleteJson("/productos/{$r->json('id')}/imagenes/$img")->assertForbidden();
    }

    public function test_photo_of_another_product_cannot_be_removed_through_mine(): void
    {
        $productor = User::factory()->productor()->create();
        $mio = $this->actingAs($productor)->postJson('/productos', $this->datos(['images' => [$this->foto(), $this->foto()]]))->json('id');
        $ajena = $this->actingAs($productor)->postJson('/productos', $this->datos(['name' => 'Otro', 'images' => [$this->foto(), $this->foto()]]))->json('images.0.id');

        $this->actingAs($productor)->deleteJson("/productos/$mio/imagenes/$ajena")->assertNotFound();
    }

    public function test_deleting_product_removes_its_files_but_never_system_images(): void
    {
        $productor = User::factory()->productor()->create();
        $id = $this->actingAs($productor)->postJson('/productos', $this->datos(['images' => [$this->foto(), $this->foto()]]))->json('id');
        ProductImage::create(['product_id' => $id, 'path' => 'images/papa1.jpg', 'position' => 9]);

        $this->actingAs($productor)->deleteJson("/productos/$id")->assertOk();

        $this->assertSame([], $this->uploadedFiles());
        $this->assertDatabaseCount('product_images', 0);
        $this->assertFileExists(public_path('images/papa1.jpg')); // las fotos del sistema no se tocan
    }

    public function test_product_detail_returns_gallery_and_verification(): void
    {
        $productor = User::factory()->productor()->create(['verified_at' => now()]);
        $id = $this->actingAs($productor)->postJson('/productos', $this->datos(['images' => [$this->foto()], 'latitude' => -13.39, 'longitude' => -72.04]))->json('id');

        $this->getJson("/productos/$id")->assertOk()->assertJsonCount(1, 'images')
            ->assertJsonPath('latitude', -13.39)->assertJsonPath('user.id', $productor->id);
        $this->assertNotNull($this->getJson("/productos/$id")->json('user.verified_at'));
    }

    /** El listado trae el sello de verificado con una sola consulta extra (sin N+1). */
    public function test_catalog_list_has_no_n_plus_one(): void
    {
        $contar = function (): int {
            \DB::flushQueryLog();
            \DB::enableQueryLog();
            $this->getJson('/productos')->assertOk();
            $n = count(\DB::getQueryLog());
            \DB::disableQueryLog();

            return $n;
        };

        Product::factory()->count(2)->create();
        $con2 = $contar();
        Product::factory()->count(15)->create();

        $this->assertSame($con2, $contar());
    }
}
