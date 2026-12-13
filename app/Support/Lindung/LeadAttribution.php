<?php

namespace App\Support\Lindung;

use Illuminate\Http\Request;

/**
 * Where a visitor first arrived from, kept in the session from the first
 * Lindung page they open until they submit the form. First touch wins: moving
 * between Lindung pages must not overwrite the campaign that brought them.
 *
 * Only the tags and two addresses are kept, each trimmed, and the landing page
 * loses its query string so nothing a link happened to carry is stored.
 */
class LeadAttribution
{
    private const SESSION_KEY = 'lindung.attribution';

    private const UTM_KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content'];

    public static function capture(Request $request): void
    {
        if ($request->session()->has(self::SESSION_KEY)) {
            return;
        }

        $referrer = (string) $request->headers->get('referer');
        $external = $referrer !== '' && parse_url($referrer, PHP_URL_HOST) !== $request->getHost();

        $request->session()->put(self::SESSION_KEY, [
            ...collect(self::UTM_KEYS)->mapWithKeys(fn (string $key): array => [
                $key => self::trim($request->query($key), 100),
            ])->all(),
            'landing_page' => self::trim($request->url(), 250),
            'referrer_url' => $external ? self::trim(strtok($referrer, '?') ?: null, 250) : null,
        ]);
    }

    /**
     * @return array{utm_source: string|null, utm_medium: string|null, utm_campaign: string|null, utm_content: string|null, landing_page: string|null, referrer_url: string|null}
     */
    public static function pull(Request $request): array
    {
        $stored = (array) $request->session()->pull(self::SESSION_KEY, []);

        return [
            ...collect(self::UTM_KEYS)->mapWithKeys(fn (string $key): array => [$key => $stored[$key] ?? null])->all(),
            'landing_page' => $stored['landing_page'] ?? null,
            'referrer_url' => $stored['referrer_url'] ?? null,
        ];
    }

    private static function trim(mixed $value, int $length): ?string
    {
        return is_string($value) && trim($value) !== '' ? mb_substr(trim($value), 0, $length) : null;
    }
}
