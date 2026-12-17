<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

final class EpisodeHtml
{
    public static function sanitize(string $html): string
    {
        $html = trim($html);

        if ($html === '') {
            return '';
        }

        return trim(self::constrainImages(self::purifier()->purify($html)));
    }

    public static function render(string $html): string
    {
        $clean = self::sanitize($html);

        if ($clean === '') {
            return '';
        }

        if (! self::containsMarkup($html)) {
            return nl2br(e($html), false);
        }

        return $clean;
    }

    public static function plainText(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\u{00A0}", ' ', $text);

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    public static function containsMarkup(string $html): bool
    {
        return $html !== strip_tags($html);
    }

    private static function purifier(): HTMLPurifier
    {
        $cache = storage_path('app/htmlpurifier');

        if (! is_dir($cache) && ! mkdir($cache, 0755, true) && ! is_dir($cache)) {
            $cache = sys_get_temp_dir();
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.SerializerPath', $cache);
        $config->set('HTML.Allowed', 'p[style],br,strong,b,em,i,u,s,h2,h3,h4,ul,ol,li,blockquote,hr,a[href|title|rel|target],img[src|alt|width|height|style],div[style],span[style]');
        $config->set('CSS.AllowedProperties', 'text-align,float,margin,margin-left,margin-right,width,height,max-width');
        $config->set('URI.AllowedSchemes', [
            'https' => true,
            'http' => true,
        ]);
        $config->set('HTML.Nofollow', true);
        $config->set('HTML.TargetBlank', true);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('Attr.AllowedRel', ['noopener', 'noreferrer', 'nofollow']);
        $config->set('AutoFormat.RemoveEmpty', true);

        return new HTMLPurifier($config);
    }

    private static function constrainImages(string $html): string
    {
        if (! str_contains(strtolower($html), '<img')) {
            return $html;
        }

        $filtered = preg_replace_callback('/<img\b[^>]*>/i', function (array $match): string {
            if (preg_match('/\bsrc\s*=\s*(["\'])(.*?)\1/i', $match[0], $src) !== 1) {
                return '';
            }

            $url = html_entity_decode($src[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');

            return self::isAllowedImageUrl($url) ? $match[0] : '';
        }, $html);

        return is_string($filtered) ? $filtered : '';
    }

    private static function isAllowedImageUrl(string $url): bool
    {
        $url = trim(rawurldecode($url));

        if ($url === '' || str_contains($url, "\0") || str_contains($url, '..')) {
            return false;
        }

        if (preg_match('#^/episode-images/[A-Za-z0-9._-]+$#', $url) === 1) {
            return true;
        }

        $parts = parse_url($url);

        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }

        return in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true);
    }
}
