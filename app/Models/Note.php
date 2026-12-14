<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Note extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'content',
    ];

    /**
     * Strip unsafe tags and attributes from rich-text editor HTML while keeping formatting.
     */
    public static function sanitizeContent(?string $html): string
    {
        $clean = (string) ($html ?? '');
        $clean = preg_replace('/<(script|style|iframe|object|embed)\b[^>]*>.*?<\/\1>/is', '', $clean);
        $clean = strip_tags(
            $clean,
            '<p><br><b><strong><i><em><u><s><strike><ul><ol><li><a><h1><h2><h3><h4><h5><h6><blockquote><div><span><pre><code><hr>'
        );
        $clean = preg_replace('/\s+on\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean);
        $clean = preg_replace('/(href\s*=\s*["\']?\s*)javascript:/i', '$1#', $clean);

        return trim($clean);
    }

    public static function hasMeaningfulText(?string $html): bool
    {
        $text = html_entity_decode(strip_tags((string) ($html ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\x{00A0}/u', ' ', $text);

        return trim($text) !== '';
    }
}
