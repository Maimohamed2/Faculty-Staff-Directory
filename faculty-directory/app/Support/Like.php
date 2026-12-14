<?php

namespace App\Support;

/* Escapes % and _ typed by a visitor so they are matched as plain characters.
   Use with:  ->whereRaw("column LIKE ? ESCAPE '!'", [Like::contains($text)])  */
class Like
{
    public static function contains(string $text): string
    {
        return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $text) . '%';
    }
}
