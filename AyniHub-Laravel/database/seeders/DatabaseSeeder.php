<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;


class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->user('Administrador AyniHub', 'gestor@aynihub.pe', 'gestor', 'Chinchero, Cusco');
        $quispe = $this->user('Familia Quispe', 'productor@aynihub.pe', 'productor', 'Feria dominical, puesto 4', true);
        $sara   = $this->user('Asociación Sara Ayllu', 'saraayllu@aynihub.pe', 'productor', 'Comunidad de Ayarmaca', true);
        $huaman = $this->user('Familia Huamán', 'huaman@aynihub.pe', 'productor', 'Feria dominical, puesto 12');
        $compradores = [
            $this->user('Comprador Demo', 'comprador@aynihub.pe', 'comprador'),
            $this->user('Ana Torres', 'ana@aynihub.pe', 'comprador'),
            $this->user('Luis Ccori', 'luis@aynihub.pe', 'comprador'),
        ];


        $catalogo = [
            ['Papa nativa', 2.50, 'kilo', 'Feria dominical, puesto 4', -13.39410, -72.04670, 'Papa nativa cultivada en los Andes de Cusco.', ['images/papa1.jpg'], $quispe],
            ['Yuca', 3.50, 'kilo', 'Comunidad de Ayarmaca', -13.40120, -72.03910, 'Raíz alimenticia para preparar sancochada o frita.', ['images/yuca1.jpg'], $sara],
            ['Olluco', 3.50, 'kilo', 'Feria dominical, puesto 9', -13.39440, -72.04700, 'Tubérculo andino cultivado en los pisos altos.', ['images/olluco2.jpg'], $quispe],
            ['Oca', 3.00, 'kilo', 'Ruta Chinchero - Maras, parador km 3', -13.38750, -72.03020, 'Tubérculo andino de sabor ligeramente dulce.', ['images/ocas1.jpg'], $sara],
            ['Habas', 2.50, 'kilo', 'Feria dominical, puesto 12', -13.39500, -72.04600, 'Leguminosa tradicional de la agricultura andina.', ['images/habas.jpg'], $quispe],
            ['Quinua 1 kg', 16.00, 'kilo', 'Comunidad de Ayarmaca', -13.40120, -72.03910, 'Quinua blanca de grano seleccionado, lista para cocinar. Presentación de 1 kilo.', ['images/quinua-grano.jpg', 'images/quinua-campo.jpg'], $sara],
            ['Quinua 5 kilos', 52.00, 'unidad', 'Comunidad de Ayarmaca', -13.40120, -72.03910, 'Bolsa de 5 kilos de quinua blanca. Ahorra comprando por mayor (S/ 10.40 el kilo).', ['images/quinua-bolsa.jpg'], $sara],
            ['Camote', 2.50, 'kilo', 'Feria dominical, puesto 4', -13.39430, -72.04650, 'Camote de pulpa amarilla, dulce y suave. Ideal para hornear o sancochar.', ['images/camote-raiz.jpg', 'images/camote-huerta.jpg'], $quispe],
            ['Choclo cusqueño', 2.00, 'unidad', 'Feria dominical, puesto 12', -13.39510, -72.04590, 'Choclo de grano grande y blanco, cosechado en la semana. Precio por choclo.', ['images/choclo-1.jpg', 'images/choclo-2.jpg', 'images/choclo-3.jpg'], $huaman],
            ['Lechuga', 1.50, 'unidad', 'Feria dominical, puesto 12', -13.39520, -72.04580, 'Lechuga fresca de huerta, sin químicos. Precio por unidad.', ['images/lechuga-1.jpg', 'images/lechuga-2.jpg'], $huaman],
            ['Arvejas', 6.00, 'kilo', 'Feria dominical, puesto 12', -13.39530, -72.04570, 'Arvejas verdes partidas, secas y limpias, listas para sopas y guisos.', ['images/arvejas-1.jpg'], $huaman],
        ];

        $productos = [];
        foreach ($catalogo as [$name, $price, $unit, $loc, $lat, $lng, $desc, $fotos, $owner]) {
            $p = Product::firstOrCreate(['name' => $name], [
                'category' => 'agricola', 'producer_name' => $owner->name, 'price' => $price, 'unit' => $unit,
                'location' => $loc, 'latitude' => $lat, 'longitude' => $lng, 'description' => $desc,
                'image' => $fotos[0], 'user_id' => $owner->id,
            ]);
            // Los precios de demostración se mantienen al día con docs/PRECIOS.md.
            if ((float) $p->price !== (float) $price) {
                $p->update(['price' => $price]);
            }
            // Completa datos de versiones anteriores (sin dueño, sin mapa o sin galería).
            $p->fill(array_filter(['user_id' => $p->user_id ?? $owner->id, 'latitude' => $p->latitude ?? $lat, 'longitude' => $p->longitude ?? $lng, 'image' => $p->image ?? $fotos[0]]))->save();
            if ($p->images()->count() === 0) {
                foreach ($fotos as $i => $path) {
                    $p->images()->create(['path' => $path, 'position' => $i]);
                }
            }
            $productos[] = $p;
        }

        // Pedidos de ejemplo (solo si aún no hay ninguno)
        if (Order::count() === 0) {
            $estados = ['entregado', 'entregado', 'enviado', 'confirmado', 'pendiente', 'entregado', 'cancelado', 'pendiente', 'entregado'];
            $pagos = ['yape', 'plin', 'efectivo'];
            for ($i = 0; $i < 24; $i++) {
                $p = $productos[$i % count($productos)];
                $qty = 1 + ($i * 3) % 7;
                $order = new Order([
                    'user_id'         => $compradores[$i % 3]->id,
                    'product_id'      => $p->id,
                    'producer_id'     => $p->user_id,
                    'product_name'    => $p->name,
                    'unit'            => $p->unit,
                    'unit_price'      => $p->price,
                    'quantity'        => $qty,
                    'total'           => round($p->price * $qty, 2),
                    'status'          => $estados[$i % count($estados)],
                    'delivery_method' => $i % 4 === 0 ? 'envio' : 'recojo',
                    'delivery_address' => $i % 4 === 0 ? 'Av. Sol 123, Cusco' : null,
                    'payment_method'  => $pagos[$i % 3],
                ]);
                $order->created_at = now()->subDays(13 - intdiv($i * 13, 23))->subHours($i % 9);
                $order->save();
            }
        }
    }

    private function user(string $name, string $contact, string $role, ?string $location = null, bool $verified = false): User
    {
        $u = User::firstOrCreate(['contact' => $contact], [
            'name' => $name, 'email' => $contact, 'password' => Hash::make('Ayni2026'),
            'role' => $role, 'location' => $location,
        ]);
        if ($verified && $u->verified_at === null) {
            $u->forceFill(['verified_at' => now()])->save();
        }

        return $u;
    }
}
