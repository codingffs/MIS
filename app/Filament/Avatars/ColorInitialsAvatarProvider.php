<?php

namespace App\Filament\Avatars;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

class ColorInitialsAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $name = trim((string) ($record->name ?? 'U'));
        $parts = preg_split('/\s+/', $name) ?: ['U'];
        $initials = strtoupper(
            mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : '')
        );

        $colors = ['#0b3b75', '#15803d', '#1d4ed8', '#0f766e', '#b45309'];
        $bg = $colors[crc32($name) % count($colors)];

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
            . '<rect width="64" height="64" rx="32" fill="' . $bg . '"/>'
            . '<text x="50%" y="52%" dominant-baseline="middle" text-anchor="middle" '
            . 'fill="#ffffff" font-family="Arial, sans-serif" font-size="24" font-weight="700">'
            . htmlspecialchars($initials, ENT_XML1)
            . '</text></svg>';

        return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
    }
}
