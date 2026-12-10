<?php

namespace App\Support;

/**
 * French label of an order's acquisition channel (OrderResource `attribution_channel`, the
 * web's AttributionChannel enum values); null means the order's origin was not tracked.
 */
class AttributionChannel
{
    /** @var array<string, string> */
    private const LABELS = [
        'google_ads' => 'Google Ads',
        'meta_ads' => 'Meta Ads',
        'microsoft_ads' => 'Microsoft Ads',
        'tiktok_ads' => 'TikTok Ads',
        'pinterest_ads' => 'Pinterest Ads',
        'snapchat_ads' => 'Snapchat Ads',
        'affiliate' => 'Affiliation',
        'other_paid' => 'Autre payant',
        'email' => 'E-mail',
        'organic_search' => 'Recherche organique',
        'organic_social' => 'Social organique',
        'ai' => 'Assistants IA',
        'referral' => 'Sites référents',
        'direct' => 'Direct',
    ];

    public static function label(?string $channel): string
    {
        return $channel === null ? 'Non suivi' : (self::LABELS[$channel] ?? $channel);
    }
}
