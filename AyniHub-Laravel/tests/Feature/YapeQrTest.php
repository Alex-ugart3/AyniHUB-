<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Concerns\FakesPhotos;
use Tests\TestCase;

/** QR de Yape: el productor lo sube y el comprador lo ve al pagar un pedido. */
class YapeQrTest extends TestCase
{
    use FakesPhotos, RefreshDatabase;

    private string $yapeDir = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->yapeDir = storage_path('framework/testing/yape/'.uniqid('y', true));
        config(['aynihub.yape_uploads_path' => $this->yapeDir]);
    }

    protected function tearDown(): void
    {
        if ($this->yapeDir !== '' && is_dir($this->yapeDir)) {
            File::deleteDirectory($this->yapeDir);
        }
        parent::tearDown();
    }

    private function productor(array $extra = []): User
    {
        return User::factory()->create(array_merge(['role' => 'productor'], $extra));
    }

    public function test_producer_uploads_qr_and_phone(): void
    {
        $p = $this->productor();

        $res = $this->actingAs($p)->post('/perfil/yape', ['qr' => $this->foto('qr.png'), 'phone' => '987 654 321'], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('yape_phone', '987654321');

        $this->assertStringStartsWith('uploads/yape/', $res->json('yape_qr'));
        $this->assertFileExists($this->yapeDir.DIRECTORY_SEPARATOR.basename($res->json('yape_qr')));
        $this->assertSame($res->json('yape_qr'), $p->fresh()->yape_qr);
    }

    public function test_replacing_the_qr_deletes_the_previous_file(): void
    {
        $p = $this->productor();
        $h = ['Accept' => 'application/json'];

        $first = $this->actingAs($p)->post('/perfil/yape', ['qr' => $this->foto()], $h)->json('yape_qr');
        $second = $this->actingAs($p)->post('/perfil/yape', ['qr' => $this->foto('otro.png')], $h)->json('yape_qr');

        $this->assertNotSame($first, $second);
        $this->assertFileDoesNotExist($this->yapeDir.DIRECTORY_SEPARATOR.basename($first));
        $this->assertFileExists($this->yapeDir.DIRECTORY_SEPARATOR.basename($second));
    }

    public function test_qr_is_required_the_first_time_and_files_are_validated(): void
    {
        $p = $this->productor();
        $h = ['Accept' => 'application/json'];

        $this->actingAs($p)->post('/perfil/yape', [], $h)->assertStatus(422)->assertJsonValidationErrors(['qr']);
        $this->actingAs($p)->post('/perfil/yape', ['qr' => \Illuminate\Http\UploadedFile::fake()->create('qr.pdf', 10, 'application/pdf')], $h)
            ->assertStatus(422)->assertJsonValidationErrors(['qr']);
        $this->actingAs($p)->post('/perfil/yape', ['qr' => $this->foto(), 'phone' => '12345'], $h)
            ->assertStatus(422)->assertJsonValidationErrors(['phone']);
        $this->assertNull($p->fresh()->yape_qr);
    }

    public function test_only_producers_can_manage_the_qr(): void
    {
        $h = ['Accept' => 'application/json'];

        $this->actingAs(User::factory()->create())->post('/perfil/yape', ['qr' => $this->foto()], $h)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'gestor']))->post('/perfil/yape', ['qr' => $this->foto()], $h)->assertForbidden();
        $this->post('/perfil/yape', ['qr' => $this->foto()], $h)->assertUnauthorized();
    }

    public function test_buyer_sees_the_producers_yape_data_but_not_the_public_catalog(): void
    {
        $p = $this->productor(['yape_qr' => 'uploads/yape/abc.png', 'yape_phone' => '987654321']);
        $product = Product::factory()->create(['user_id' => $p->id]);

        $this->actingAs(User::factory()->create())->getJson("/productos/{$product->id}/yape")
            ->assertOk()->assertJsonPath('qr', 'uploads/yape/abc.png')->assertJsonPath('phone', '987654321')
            ->assertJsonPath('producer', $p->name);

        // El catálogo público no debe filtrar el celular del productor
        $this->assertStringNotContainsString('987654321', $this->getJson('/productos')->getContent());
    }

    public function test_only_buyers_can_read_yape_data(): void
    {
        $p = $this->productor(['yape_qr' => 'uploads/yape/abc.png']);
        $product = Product::factory()->create(['user_id' => $p->id]);

        $this->getJson("/productos/{$product->id}/yape")->assertUnauthorized();
        $this->actingAs($p)->getJson("/productos/{$product->id}/yape")->assertForbidden();
    }

    public function test_producer_can_remove_the_qr(): void
    {
        $p = $this->productor();
        $path = $this->actingAs($p)->post('/perfil/yape', ['qr' => $this->foto(), 'phone' => '987654321'], ['Accept' => 'application/json'])->json('yape_qr');

        $this->actingAs($p)->deleteJson('/perfil/yape')->assertOk()->assertJsonPath('yape_qr', null)->assertJsonPath('yape_phone', null);
        $this->assertFileDoesNotExist($this->yapeDir.DIRECTORY_SEPARATOR.basename($path));
    }
}
