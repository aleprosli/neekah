<?php

namespace App\Enums\Lindung;

use Illuminate\Support\Str;

/**
 * Where an enquiry came from, worked out from the UTM tags and the referrer
 * that the visitor arrived with. Never typed in by the visitor.
 */
enum LeadSource: string
{
    case Website = 'website';
    case OrganicSearch = 'organic_search';
    case Facebook = 'facebook';
    case TikTok = 'tiktok';
    case Instagram = 'instagram';
    case Threads = 'threads';
    case WhatsApp = 'whatsapp';
    case Campaign = 'campaign';
    case Referral = 'referral';

    /**
     * Tagged links win over the referrer, because a campaign link shared on
     * Facebook still says which campaign it was.
     */
    public static function fromAttribution(?string $utmSource, ?string $utmMedium, ?string $referrer): self
    {
        $source = Str::lower((string) $utmSource);
        $medium = Str::lower((string) $utmMedium);

        if ($source !== '') {
            return match (true) {
                str_contains($source, 'facebook') || $source === 'fb' => self::Facebook,
                str_contains($source, 'tiktok') => self::TikTok,
                str_contains($source, 'instagram') || $source === 'ig' => self::Instagram,
                str_contains($source, 'threads') => self::Threads,
                str_contains($source, 'whatsapp') || $source === 'wa' => self::WhatsApp,
                str_contains($source, 'referral') || $medium === 'referral' => self::Referral,
                default => self::Campaign,
            };
        }

        $host = Str::lower((string) parse_url((string) $referrer, PHP_URL_HOST));

        return match (true) {
            $host === '' => self::Website,
            (bool) preg_match('/(^|\.)(google|bing|yahoo|duckduckgo)\./', $host) => self::OrganicSearch,
            str_contains($host, 'facebook.') || $host === 'fb.com' || $host === 'l.facebook.com' => self::Facebook,
            str_contains($host, 'tiktok.') => self::TikTok,
            str_contains($host, 'instagram.') => self::Instagram,
            str_contains($host, 'threads.') => self::Threads,
            str_contains($host, 'whatsapp.') || $host === 'wa.me' => self::WhatsApp,
            default => self::Referral,
        };
    }

    public function label(): string
    {
        return __('lindung.enums.lead_source.'.$this->value);
    }
}
