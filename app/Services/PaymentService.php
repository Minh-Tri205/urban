<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Support\Str;

/**
 * Cổng thanh toán GIẢ LẬP.
 *
 * Dự án chưa tích hợp cổng thanh toán thật (VNPay, MoMo...). Với phương thức trực tuyến
 * (chuyển khoản, ví điện tử) hệ thống coi như giao dịch luôn thành công: ghi trạng thái
 * Đã thanh toán, thời điểm thanh toán và sinh mã giao dịch. Khi tích hợp cổng thật chỉ cần
 * thay phần thân của pay() bằng lời gọi API của cổng thanh toán.
 */
class PaymentService
{
    /** Thanh toán cho đơn hàng. Trả về true nếu đơn đã được thanh toán. */
    public function pay(Order $order): bool
    {
        $method = PaymentMethod::tryFrom((string) $order->PaymentMethod);

        // COD: khách trả tiền khi nhận hàng, đơn được ghi nhận thanh toán khi hoàn thành
        if ($method === null || ! $method->isOnline()) {
            return false;
        }

        $this->markPaid($order);

        return true;
    }

    public function markPaid(Order $order): void
    {
        if ($order->PaymentStatus === PaymentStatus::Paid->value) {
            return;
        }

        $order->forceFill([
            'PaymentStatus' => PaymentStatus::Paid->value,
            'PaidAt' => now(),
            'TransactionCode' => $order->TransactionCode ?: $this->newTransactionCode($order),
        ])->save();
    }

    /** Ví dụ: SIM20261202-000015-7K3QZP */
    private function newTransactionCode(Order $order): string
    {
        return sprintf('SIM%s-%06d-%s', now()->format('Ymd'), $order->OrderID, Str::upper(Str::random(6)));
    }
}
