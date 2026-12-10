<?php

namespace App\Support;

/** Heading text with its last words picked out as the orange italic accent used in the hero. */
class Headline
{
    public static function html(?string $title): string
    {
        $words = preg_split('/\s+/', trim((string) $title), -1, PREG_SPLIT_NO_EMPTY);
        if (count($words) < 3) {
            return e((string) $title);
        }
        $take = count($words) >= 6 ? 2 : 1;
        $lead = e(implode(' ', array_slice($words, 0, -$take)));
        $accent = e(implode(' ', array_slice($words, -$take)));

        return $lead.' <span class="headline-accent">'.$accent.'</span>';
    }
}
