<?php

namespace App\Support;

/**
 * Label and badge colours of a done recommendation's `actioned_status`, worded as on the web.
 * Price drops (`price_opportunity`) are judged on sales 30 days after being marked done:
 * observing, effective, no_effect or price_unchanged; other types are resolved (the signal
 * went away) or still monitoring.
 */
class RecommendationOutcome
{
    /** @var array<string, array{label: string, classes: string}> */
    private const OUTCOMES = [
        'resolved' => ['label' => 'Résolue — le signal a disparu', 'classes' => 'bg-[#D4F25C] text-[#17170F]'],
        'observing' => ['label' => 'En observation — effet mesuré à 30 jours', 'classes' => 'bg-[#FFE1D8] text-[#A8321A]'],
        'effective' => ['label' => 'A fait vendre', 'classes' => 'bg-[#D4F25C] text-[#17170F]'],
        'no_effect' => ['label' => 'Sans effet sur les ventes', 'classes' => 'bg-[#E8E3D6] text-[#3D3B33]'],
        'price_unchanged' => ['label' => 'Prix inchangé', 'classes' => 'bg-[#E8E3D6] text-[#3D3B33]'],
        'monitoring' => ['label' => 'Encore détectée — à ajuster', 'classes' => 'bg-[#FBEBC4] text-[#6B4A06]'],
    ];

    /**
     * @return array{label: string, classes: string}
     */
    public static function for(?string $status): array
    {
        return self::OUTCOMES[$status ?? 'monitoring'] ?? self::OUTCOMES['monitoring'];
    }
}
