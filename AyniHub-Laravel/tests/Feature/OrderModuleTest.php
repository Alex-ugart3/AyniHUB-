<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Módulo para especificar el pedido: cantidad, entrega, fecha y pago. */
class OrderModuleTest extends TestCase
{
    use RefreshDatabase;

    private function pedido(Product $p, array $extra = []): array
    {
        return array_merge(['product_id' => $p->id, 'quantity' => 3, 'delivery_method' => 'recojo', 'payment_method' => 'yape'], $extra);
    }

    public function test_pickup_order_saves_delivery_and_payment_and_computes_total(): void
    {
        $p = Product::factory()->create(['price' => 16]);
        $fecha = now()->addDays(3)->toDateString();

        $this->actingAs(User::factory()->create())->postJson('/pedidos', $this->pedido($p, ['delivery_date' => $fecha, 'note' => 'Llego a las 9', 'total' => 1]))
            ->assertCreated()->assertJsonPath('total', '48.00')->assertJsonPath('delivery_method', 'recojo')
            ->assertJsonPath('payment_method', 'yape')->assertJsonPath('delivery_date', $fecha);
    }

    public function test_home_delivery_requires_an_address(): void
    {
        $p = Product::factory()->create();

        $this->actingAs(User::factory()->create())->postJson('/pedidos', $this->pedido($p, ['delivery_method' => 'envio']))
            ->assertStatus(422)->assertJsonValidationErrors(['delivery_address']);
        $this->actingAs(User::factory()->create())->postJson('/pedidos', $this->pedido($p, ['delivery_method' => 'envio', 'delivery_address' => 'Av. Sol 123, Cusco']))
            ->assertCreated()->assertJsonPath('delivery_address', 'Av. Sol 123, Cusco');
    }

    /** Dato innecesario: si recoge en feria no se guarda la dirección aunque la envíen. */
    public function test_pickup_does_not_store_an_address(): void
    {
        $p = Product::factory()->create();

        $this->actingAs(User::factory()->create())->postJson('/pedidos', $this->pedido($p, ['delivery_address' => 'Calle falsa 123']))
            ->assertCreated()->assertJsonPath('delivery_address', null);
    }

    public function test_dates_methods_and_payments_are_validated(): void
    {
        $p = Product::factory()->create();
        $ana = User::factory()->create();

        $this->actingAs($ana)->postJson('/pedidos', $this->pedido($p, ['delivery_date' => now()->subDay()->toDateString()]))->assertStatus(422)->assertJsonValidationErrors(['delivery_date']);
        $this->actingAs($ana)->postJson('/pedidos', $this->pedido($p, ['delivery_date' => now()->addDays(90)->toDateString()]))->assertStatus(422)->assertJsonValidationErrors(['delivery_date']);
        $this->actingAs($ana)->postJson('/pedidos', $this->pedido($p, ['payment_method' => 'bitcoin']))->assertStatus(422)->assertJsonValidationErrors(['payment_method']);
        $this->actingAs($ana)->postJson('/pedidos', $this->pedido($p, ['delivery_method' => 'dron']))->assertStatus(422)->assertJsonValidationErrors(['delivery_method']);
        $this->actingAs($ana)->postJson('/pedidos', $this->pedido($p, ['product_id' => 99999]))->assertStatus(422)->assertJsonValidationErrors(['product_id']);
    }

    public function test_delivery_data_is_visible_to_producer_and_buyer_only(): void
    {
        $p = Product::factory()->create();
        $ana = User::factory()->create();
        $this->actingAs($ana)->postJson('/pedidos', $this->pedido($p, ['delivery_method' => 'envio', 'delivery_address' => 'Av. Sol 123', 'payment_method' => 'plin']))->assertCreated();

        $this->actingAs($ana)->getJson('/pedidos')->assertJsonPath('0.payment_method', 'plin')->assertJsonPath('0.delivery_address', 'Av. Sol 123');
        $this->actingAs($p->user)->getJson('/pedidos')->assertJsonPath('0.delivery_method', 'envio');
        $this->actingAs(User::factory()->create())->getJson('/pedidos')->assertJsonCount(0);
    }
}
