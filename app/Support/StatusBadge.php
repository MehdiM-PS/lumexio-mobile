<?php

namespace App\Support;

/**
 * Badge colours of a supplier order status. The API sends a colour name (SupplierOrder
 * `status_color`: gray, blue, amber, indigo, green, red), not a hex value, so it is mapped
 * here onto the Bento palette.
 */
class StatusBadge
{
    /** @var array<string, string> */
    private const SUPPLIER_ORDER_CLASSES = [
        'gray' => 'bg-[#E8E3D6] text-[#3D3B33]',
        'blue' => 'bg-[#DCEBF5] text-[#14577A]',
        'amber' => 'bg-[#FBEBC4] text-[#6B4A06]',
        'indigo' => 'bg-[#E6E0F7] text-[#4A3596]',
        'green' => 'bg-[#D4F25C] text-[#17170F]',
        'red' => 'bg-[#FFE1D8] text-[#A8321A]',
    ];

    public static function supplierOrder(?string $color): string
    {
        return self::SUPPLIER_ORDER_CLASSES[$color ?? 'gray'] ?? self::SUPPLIER_ORDER_CLASSES['gray'];
    }
}
