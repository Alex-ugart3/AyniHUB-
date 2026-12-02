<?php

namespace App\Http\Controllers;

use App\Http\Requests\YapeRequest;
use App\Models\Product;
use App\Models\User;
use App\Services\YapeQrService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Cobro por Yape: el productor registra su QR y el comprador lo ve al pagar un pedido. */
class YapeController extends Controller
{
    public function __construct(private YapeQrService $qr)
    {
    }

    /** Comprador: datos de cobro del productor dueño del producto (no van en el catálogo público). */
    public function show(Product $product): JsonResponse
    {
        $producer = $product->user;

        return response()->json([
            'producer' => $producer?->name ?? $product->producer_name,
            'qr'       => $producer?->yape_qr,
            'phone'    => $producer?->yape_phone,
        ]);
    }

    /** Productor: sube o reemplaza su QR y/o guarda su número. */
    public function update(YapeRequest $request): JsonResponse
    {
        $user = $request->user();
        $changes = [];

        if ($file = $request->file('qr')) {
            $old = $user->yape_qr;
            $changes['yape_qr'] = $this->qr->store($file);
            $this->qr->delete($old);
        }

        if ($request->has('phone')) {
            $changes['yape_phone'] = $request->validated()['phone'] ?? null;
        }

        $user->update($changes);

        return response()->json($this->payload($user->fresh()));
    }

    /** Productor: quita su QR y su número. */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();

        $this->qr->delete($user->yape_qr);
        $user->update(['yape_qr' => null, 'yape_phone' => null]);

        return response()->json($this->payload($user->fresh()));
    }

    private function payload(User $user): array
    {
        return ['yape_qr' => $user->yape_qr, 'yape_phone' => $user->yape_phone];
    }
}
