<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Asistente virtual: respuestas, datos reales de la BD, idiomas y seguridad. */
class ChatbotTest extends TestCase
{
    use RefreshDatabase;

    public function test_greets_in_spanish(): void
    {
        $this->postJson('/chatbot', ['message' => 'Hola', 'lang' => 'es'])
            ->assertOk()->assertJsonPath('reply', config('chatbot.intents.saludo.es'));
    }

    public function test_answers_in_quechua(): void
    {
        $this->postJson('/chatbot', ['message' => 'rimaykullayki', 'lang' => 'qu'])
            ->assertOk()->assertJsonPath('reply', config('chatbot.intents.saludo.qu'));
    }

    public function test_quinoa_price_comes_from_database(): void
    {
        Product::factory()->create(['name' => 'Quinua 1 kg', 'price' => 16, 'unit' => 'kilo']);
        Product::factory()->create(['name' => 'Quinua 5 kilos', 'price' => 52, 'unit' => 'unidad']);
        Product::factory()->create(['name' => 'Papa nativa', 'price' => 1.8]);

        $r = $this->postJson('/chatbot', ['message' => '¿Cuánto cuesta la quinua?'])->assertOk()
            ->assertJsonCount(2, 'products');

        $this->assertSame(['16.00', '52.00'], $r->json('products.*.price'));
    }

    public function test_how_to_buy_and_fallback(): void
    {
        $this->postJson('/chatbot', ['message' => 'como compro'])->assertOk()
            ->assertJsonPath('reply', config('chatbot.intents.comprar.es'));
        $this->postJson('/chatbot', ['message' => 'xyzqwerty'])->assertOk()
            ->assertJsonPath('reply', config('chatbot.fallback.es'));
    }

    public function test_message_is_validated(): void
    {
        $this->postJson('/chatbot', [])->assertStatus(422);
        $this->postJson('/chatbot', ['message' => str_repeat('a', 201)])->assertStatus(422);
        $this->postJson('/chatbot', ['message' => 'hola', 'lang' => 'xx'])->assertStatus(422);
    }

    /** SQL injection y comodines LIKE no alteran la consulta. */
    public function test_search_is_safe_against_sql_and_like_wildcards(): void
    {
        Product::factory()->create(['name' => 'Quinua 1 kg']);

        $this->postJson('/chatbot', ['message' => "quinua'; DROP TABLE products;--"])->assertOk();
        $this->assertDatabaseCount('products', 1);

        $this->postJson('/chatbot', ['message' => '%%%%'])->assertOk()->assertJsonCount(0, 'products');
        $this->postJson('/chatbot', ['message' => '____'])->assertOk()->assertJsonCount(0, 'products');
    }

    /** El nombre de un producto con HTML se devuelve como texto; el navegador lo muestra con textContent. */
    public function test_reply_is_plain_json_text(): void
    {
        Product::factory()->create(['name' => 'Quinua <script>alert(1)</script>']);

        $this->postJson('/chatbot', ['message' => 'precio quinua'])->assertOk()
            ->assertHeader('Content-Type', 'application/json');
    }

    public function test_chatbot_is_rate_limited(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->postJson('/chatbot', ['message' => 'hola'])->assertOk();
        }
        $this->postJson('/chatbot', ['message' => 'hola'])->assertStatus(429);
    }
}
