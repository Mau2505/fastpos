<?php

namespace App\Support;

use Illuminate\Support\Str;

class MenuIcon
{
    public static function for(?string $categoryName, ?string $productName = null): string
    {
        $normalize = static fn (?string $value): string => Str::lower(Str::ascii((string) $value));
        $haystack = trim($normalize($categoryName) . ' ' . $normalize($productName));

        return match (true) {
            str_contains($haystack, 'combo') || str_contains($haystack, 'promo') => '🔥',
            str_contains($haystack, 'hamburg') || str_contains($haystack, 'burger') => '🍔',
            str_contains($haystack, 'perro') || str_contains($haystack, 'hot dog') || str_contains($haystack, 'hotdog') => '🌭',
            str_contains($haystack, 'salchipapa') || str_contains($haystack, 'papa') || str_contains($haystack, 'acompanante') || str_contains($haystack, 'entrada') => '🍟',
            str_contains($haystack, 'bebida') || str_contains($haystack, 'refresco') || str_contains($haystack, 'jugo') || str_contains($haystack, 'malteada') || str_contains($haystack, 'gaseosa') || str_contains($haystack, 'agua') => '🥤',
            str_contains($haystack, 'postre') || str_contains($haystack, 'helado') || str_contains($haystack, 'brownie') || str_contains($haystack, 'torta') => '🍰',
            str_contains($haystack, 'pollo') || str_contains($haystack, 'alita') => '🍗',
            default => '🍽️',
        };
    }

    public static function forPaymentMethod(string $method): string
    {
        return match ($method) {
            'Efectivo' => '💵',
            'Nequi' => '📱',
            'Daviplata' => '📲',
            'Datáfono' => '💳',
            'Pago Mixto' => '🔀',
            default => '💰',
        };
    }
}
