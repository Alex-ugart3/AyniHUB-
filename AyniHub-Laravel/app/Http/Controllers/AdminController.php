<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;


class AdminController extends Controller
{
    
    public function setActive(Request $request, User $user): JsonResponse
    {
        $this->authorize('moderate', $user);
        $data = $request->validate(['active' => ['required', 'boolean']]);

        $user->update(['is_active' => (bool) $data['active']]);

        return response()->json($this->summary($user));
    }

   
    public function setVerified(Request $request, User $user): JsonResponse
    {
        $this->authorize('verify', $user);
        $data = $request->validate(['verified' => ['required', 'boolean']]);

        $user->update(['verified_at' => $data['verified'] ? now() : null]);

        return response()->json($this->summary($user));
    }

    
    public function ordersReport(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'from'   => ['nullable', 'date'],
            'to'     => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', 'in:'.implode(',', Order::STATUSES)],
        ]);

        $query = Order::query()
            ->with(['user:id,name,contact', 'producer:id,name'])
            ->select(['id', 'user_id', 'producer_id', 'product_name', 'unit', 'unit_price', 'quantity', 'total', 'status', 'delivery_method', 'payment_method', 'created_at'])
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s));

        $name = 'reporte-pedidos-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel lea bien las tildes
            fputcsv($out, ['ID', 'Fecha', 'Comprador', 'Productor', 'Producto', 'Cantidad', 'Unidad', 'Precio unitario', 'Total', 'Estado', 'Entrega', 'Pago']);

            $query->chunkById(500, function ($orders) use ($out) {
                foreach ($orders as $o) {
                    fputcsv($out, array_map([$this, 'safeCell'], [
                        $o->id, $o->created_at->format('Y-m-d H:i'), $o->user?->name, $o->producer?->name,
                        $o->product_name, $o->quantity, $o->unit, $o->unit_price, $o->total,
                        $o->status, $o->delivery_method, $o->payment_method,
                    ]));
                }
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    
    private function safeCell(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private function summary(User $user): array
    {
        return $user->only(['id', 'name', 'contact', 'role', 'location', 'is_active', 'verified_at']);
    }
}
