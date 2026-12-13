<?php

use App\Enums\Lindung\LeadSource;

it('reads the source from the tags first, then the referrer', function (?string $utmSource, ?string $utmMedium, ?string $referrer, LeadSource $expected) {
    expect(LeadSource::fromAttribution($utmSource, $utmMedium, $referrer))->toBe($expected);
})->with([
    'facebook tag' => ['facebook', 'paid', null, LeadSource::Facebook],
    'ig shorthand' => ['ig', null, null, LeadSource::Instagram],
    'tiktok tag beats a google referrer' => ['tiktok', null, 'https://www.google.com/', LeadSource::TikTok],
    'any other tag is a campaign' => ['newsletter', 'email', null, LeadSource::Campaign],
    'google referrer' => [null, null, 'https://www.google.com/search', LeadSource::OrganicSearch],
    'facebook link wrapper' => [null, null, 'https://l.facebook.com/', LeadSource::Facebook],
    'another site' => [null, null, 'https://forum.example.my/thread', LeadSource::Referral],
    'typed in or bookmarked' => [null, null, null, LeadSource::Website],
]);
