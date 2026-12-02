<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/
class AdminRoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_suspend_and_reactivate_accounts(): void
    {
        $admin = User::factory()->gestor()->create();
        $ana = User::factory()->create();

        $this->actingAs($admin)->patchJson("/admin/usuarios/{$ana->id}/estado", ['active' => false])->assertOk()->assertJsonPath('is_active', false);
        $this->assertFalse($ana->fresh()->is_active);

        $this->actingAs($admin)->patchJson("/admin/usuarios/{$ana->id}/estado", ['active' => true])->assertOk();
        $this->assertTrue($ana->fresh()->is_active);
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        User::factory()->create(['contact' => 'ana@mail.com', 'is_active' => false]);

        $this->postJson('/login', ['contact' => 'ana@mail.com', 'password' => 'Clave1234', 'role' => 'comprador'])
            ->assertStatus(422)->assertJsonValidationErrors(['password']);
        $this->assertGuest();
    }

    public function test_session_of_a_suspended_user_is_closed(): void
    {
        $ana = User::factory()->create(['is_active' => false]);

        $this->actingAs($ana)->getJson('/pedidos')->assertForbidden();
        $this->assertGuest();
    }

    public function test_admin_cannot_suspend_himself_or_other_admins(): void
    {
        $admin = User::factory()->gestor()->create();
        $otro = User::factory()->gestor()->create();

        $this->actingAs($admin)->patchJson("/admin/usuarios/{$admin->id}/estado", ['active' => false])->assertForbidden();
        $this->actingAs($admin)->patchJson("/admin/usuarios/{$otro->id}/estado", ['active' => false])->assertForbidden();
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_only_admin_can_moderate(): void
    {
        $victima = User::factory()->create();

        foreach ([User::factory()->create(), User::factory()->productor()->create()] as $intruso) {
            $this->actingAs($intruso)->patchJson("/admin/usuarios/{$victima->id}/estado", ['active' => false])->assertForbidden();
            $this->actingAs($intruso)->patchJson("/admin/usuarios/{$victima->id}/verificacion", ['verified' => true])->assertForbidden();
            $this->actingAs($intruso)->getJson('/admin/reportes/pedidos.csv')->assertForbidden();
        }
        $this->assertTrue($victima->fresh()->is_active);
    }

    public function test_admin_verifies_only_producers_and_catalog_shows_the_seal(): void
    {
        $admin = User::factory()->gestor()->create();
        $productor = User::factory()->productor()->create();
        $comprador = User::factory()->create();
        Product::factory()->create(['user_id' => $productor->id]);

        $this->actingAs($admin)->patchJson("/admin/usuarios/{$productor->id}/verificacion", ['verified' => true])->assertOk();
        $this->assertNotNull($this->getJson('/productos')->json('0.user.verified_at'));

        $this->actingAs($admin)->patchJson("/admin/usuarios/{$comprador->id}/verificacion", ['verified' => true])->assertForbidden();

        $this->actingAs($admin)->patchJson("/admin/usuarios/{$productor->id}/verificacion", ['verified' => false])->assertOk();
        $this->assertNull($this->getJson('/productos')->json('0.user.verified_at'));
    }

    /** Nadie puede darse el sello ni reactivarse registrándose con esos campos. */
    public function test_registration_ignores_admin_only_fields(): void
    {
        $this->postJson('/registro', [
            'name' => 'Pedro Mamani', 'contact' => 'pedro@mail.com', 'password' => 'Clave1234', 'role' => 'productor',
            'location' => 'Chinchero', 'verified_at' => now()->toDateTimeString(), 'is_active' => 0,
        ])->assertCreated();

        $pedro = User::where('contact', 'pedro@mail.com')->first();
        $this->assertNull($pedro->verified_at);
        $this->assertTrue($pedro->is_active);
    }

    public function test_admin_sees_all_orders_but_cannot_modify_them(): void
    {
        $admin = User::factory()->gestor()->create();
        Order::factory()->count(3)->create();
        $order = Order::first();

        $this->actingAs($admin)->getJson('/pedidos')->assertOk()->assertJsonCount(3);
        $this->actingAs($admin)->patchJson("/pedidos/{$order->id}/estado", ['status' => 'enviado'])->assertForbidden();
        $this->actingAs($admin)->postJson('/pedidos', ['product_id' => $order->product_id, 'quantity' => 1, 'delivery_method' => 'recojo', 'payment_method' => 'yape'])->assertForbidden();
    }

    public function test_csv_report_downloads_orders_and_filters_by_status(): void
    {
        $admin = User::factory()->gestor()->create();
        Order::factory()->create(['product_name' => 'Papa nativa', 'status' => 'entregado']);
        Order::factory()->create(['product_name' => 'Zanahoria', 'status' => 'cancelado']);

        $r = $this->actingAs($admin)->get('/admin/reportes/pedidos.csv')->assertOk();
        $this->assertStringContainsString('text/csv', $r->headers->get('Content-Type'));
        $csv = $r->streamedContent();
        $this->assertStringContainsString('Producto', $csv);
        $this->assertStringContainsString('Papa nativa', $csv);
        $this->assertStringContainsString('Zanahoria', $csv);

        $solo = $this->actingAs($admin)->get('/admin/reportes/pedidos.csv?status=entregado')->streamedContent();
        $this->assertStringContainsString('Papa nativa', $solo);
        $this->assertStringNotContainsString('Zanahoria', $solo);
    }

    /** Un nombre como =HYPERLINK(...) no se ejecuta como fórmula al abrir el CSV en Excel. */
    public function test_csv_report_neutralizes_formula_injection(): void
    {
        Order::factory()->create(['product_name' => '=HYPERLINK("http://malo.com","clic")']);

        $csv = $this->actingAs(User::factory()->gestor()->create())->get('/admin/reportes/pedidos.csv')->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
    }

    public function test_csv_filters_are_validated(): void
    {
        $this->actingAs(User::factory()->gestor()->create())
            ->getJson('/admin/reportes/pedidos.csv?status=hackeado&from=no-es-fecha')->assertStatus(422);
    }

    public function test_user_list_includes_moderation_fields(): void
    {
        $this->actingAs(User::factory()->gestor()->create())->getJson('/panel/usuarios')->assertOk()
            ->assertJsonStructure([['id', 'name', 'role', 'is_active', 'verified_at', 'orders_count', 'products_count']]);
    }
}
