<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Unpaid = 'Unpaid';
    case Paid = 'Paid';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Chưa thanh toán',
            self::Paid => 'Đã thanh toán',
        };
    }

    public function color(): string
    {
        return $this === self::Paid ? 'success' : 'secondary';
    }

    public static function labelOf(?string $value): string
    {
        return self::tryFrom((string) $value)?->label() ?? 'Chưa thanh toán';
    }
}
