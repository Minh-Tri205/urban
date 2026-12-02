<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case COD = 'COD';
    case BankTransfer = 'BankTransfer';
    case EWallet = 'EWallet';

    public function label(): string
    {
        return match ($this) {
            self::COD => 'Thanh toán khi nhận hàng (COD)',
            self::BankTransfer => 'Chuyển khoản ngân hàng',
            self::EWallet => 'Ví điện tử',
        };
    }

    /** Thanh toán trực tuyến: hiện giả lập, hệ thống coi như thanh toán thành công ngay khi đặt hàng. */
    public function isOnline(): bool
    {
        return $this !== self::COD;
    }

    public static function labelOf(?string $value): string
    {
        return self::tryFrom((string) $value)?->label() ?? ($value ?: 'Không xác định');
    }
}
