<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChatbotRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;


class ChatbotController extends Controller
{
    public function reply(ChatbotRequest $request): JsonResponse
    {
        $lang = $request->input('lang', 'es');
        $text = $this->normalize($request->input('message'));

        $intentKey = $this->detectIntent($text);
        $matches = $this->findProducts($text);

        $products = collect();
        $reply = null;

        if ($matches->isNotEmpty() && ($intentKey === null || in_array($intentKey, ['precios', 'quinua', 'comprar'], true))) {
            $products = $matches;
            $reply = $lang === 'qu'
                ? 'Kaykunatan tarirqani:'
                : 'Esto encontré en el catálogo:';
        } elseif ($intentKey !== null) {
            $intent = config("chatbot.intents.$intentKey");
            $reply = $intent[$lang] ?? $intent['es'];
            if (! empty($intent['with_products'])) {
                $products = $intentKey === 'quinua'
                    ? $this->findProducts('quinua')
                    : Product::select('id', 'name', 'price', 'unit', 'producer_name')->orderBy('price')->limit(5)->get();
            }
        } else {
            $reply = config("chatbot.fallback.$lang", config('chatbot.fallback.es'));
        }

        return response()->json([
            'reply'       => $reply,
            'products'    => $products->map(fn ($p) => [
                'id'       => $p->id,
                'name'     => $p->name,
                'price'    => number_format((float) $p->price, 2, '.', ''),
                'unit'     => $p->unit,
                'producer' => $p->producer_name,
            ])->values(),
            'suggestions' => config("chatbot.suggestions.$lang"),
        ]);
    }

    
    private function normalize(string $text): string
    {
        $text = Str::lower(Str::ascii($text));
        $text = preg_replace("/[^a-z0-9' ]+/", ' ', $text);

        return trim(preg_replace('/\s+/', ' ', $text));
    }

    
    private function detectIntent(string $text): ?string
    {
        $best = null;
        $bestScore = 0;

        $padded = ' '.$text.' ';

        foreach (config('chatbot.intents') as $key => $intent) {
            $score = 0;
            foreach ($intent['keywords'] as $keyword) {
                // Palabra completa; las de 5+ letras admiten sufijos (comprar → comprarlo).
                $exacta = str_contains($padded, ' '.$keyword.' ');
                $prefijo = strlen($keyword) >= 5 && str_contains($padded, ' '.$keyword);
                if ($exacta || $prefijo) {
                    $score += str_word_count($keyword) > 1 ? 2 : 1; // las frases pesan más
                }
            }
            if ($score > $bestScore) {
                $best = $key;
                $bestScore = $score;
            }
        }

        return $best;
    }

    
    private function findProducts(string $text)
    {
        $stop = config('chatbot.stopwords');
        $tokens = collect(explode(' ', $text))
            ->filter(fn ($w) => mb_strlen($w) >= 4 && ! in_array($w, $stop, true))
            ->unique()
            ->take(4);

        if ($tokens->isEmpty()) {
            return collect();
        }

        return Product::query()
            ->select('id', 'name', 'price', 'unit', 'producer_name')
            ->where(function ($q) use ($tokens) {
                foreach ($tokens as $token) {
                    // Se escapan % y _ para que el usuario no pueda usarlos como comodines.
                    $safe = addcslashes($token, '%_\\');
                    $q->orWhere('name', 'like', "%{$safe}%");
                }
            })
            ->orderBy('price')
            ->limit(5)
            ->get();
    }
}
