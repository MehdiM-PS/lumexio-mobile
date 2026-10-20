<?php

namespace App\Support;

/**
 * Display rules for supplier-order statuses (API values are the French
 * slugs from SupplierOrder::ALL_STATUSES), shared by the list and detail.
 */
class SupplierOrderPresenter
{
    /** @var array<string, array{label: string, soft: string, fg: string, dot: string, step: float}> */
    public const STATUSES = [
        'brouillon' => ['label' => 'Brouillon', 'soft' => 'surface-variant', 'fg' => 'ink-muted', 'dot' => 'line-strong', 'step' => 0],
        'commandee' => ['label' => 'Commandée', 'soft' => 'info-soft', 'fg' => 'info-fg', 'dot' => 'info', 'step' => 1],
        'en_cours' => ['label' => 'En cours', 'soft' => 'violet-soft', 'fg' => 'violet-fg', 'dot' => 'violet', 'step' => 2],
        'recue_partielle' => ['label' => 'Reçue partiellement', 'soft' => 'warning-soft', 'fg' => 'warning-fg', 'dot' => 'warning', 'step' => 2.5],
        'recue' => ['label' => 'Reçue', 'soft' => 'success-soft', 'fg' => 'success-fg', 'dot' => 'success', 'step' => 3],
        'annulee' => ['label' => 'Annulée', 'soft' => 'danger-soft', 'fg' => 'danger-fg', 'dot' => 'destructive', 'step' => -1],
    ];

    public const PENDING = ['commandee', 'en_cours', 'recue_partielle'];

    /** @return array{label: string, soft: string, fg: string, dot: string, step: float} */
    public static function status(?string $status): array
    {
        return self::STATUSES[$status] ?? self::STATUSES['brouillon'];
    }

    /**
     * The list card's 4 progress segments: a theme token per segment,
     * half-filled steps counting as reached.
     *
     * @return list<string>
     */
    public static function segments(?string $status): array
    {
        $tone = self::status($status);

        return array_map(
            fn (int $segment) => $tone['step'] >= 0 && $segment <= $tone['step'] + 1 ? $tone['dot'] : 'outline',
            [0, 1, 2, 3],
        );
    }
}
