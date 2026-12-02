@php
    use App\Enums\PaymentMethod;
    use App\Enums\PaymentStatus;
    $paid = $order->isPaid();
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hóa đơn #{{ $order->OrderID }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f4f4;font-family:Arial,Helvetica,sans-serif;color:#222;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f4;padding:24px 0;">
    <tr>
        <td align="center">
            <table width="640" cellpadding="0" cellspacing="0" style="max-width:640px;width:100%;background:#ffffff;border-radius:6px;overflow:hidden;">
                <tr>
                    <td style="background:#111;color:#fff;padding:20px 28px;">
                        <div style="font-size:24px;font-weight:bold;letter-spacing:3px;">{{ config('app.name', 'URBAN') }}</div>
                        <div style="font-size:13px;opacity:.8;">HÓA ĐƠN BÁN HÀNG</div>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px 28px 8px;">
                        <p style="margin:0 0 12px;">Xin chào <strong>{{ $order->FullName }}</strong>,</p>
                        <p style="margin:0 0 12px;">
                            Cảm ơn bạn đã mua sắm tại {{ config('app.name', 'URBAN') }}.
                            @if ($paid)
                                Đơn hàng <strong>#{{ $order->OrderID }}</strong> đã được <strong style="color:#198754;">thanh toán thành công</strong>.
                            @else
                                Đơn hàng <strong>#{{ $order->OrderID }}</strong> đã được ghi nhận, bạn sẽ thanh toán khi nhận hàng.
                            @endif
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:0 28px;">
                        <table width="100%" cellpadding="6" cellspacing="0" style="font-size:14px;background:#fafafa;border:1px solid #eee;">
                            <tr><td style="color:#666;width:42%;">Mã đơn hàng</td><td><strong>#{{ $order->OrderID }}</strong></td></tr>
                            <tr><td style="color:#666;">Ngày đặt</td><td>{{ $order->OrderDate?->format('d/m/Y H:i') }}</td></tr>
                            <tr><td style="color:#666;">Người nhận</td><td>{{ $order->FullName }} - {{ $order->PhoneNumber }}</td></tr>
                            <tr><td style="color:#666;">Địa chỉ giao hàng</td><td>{{ $order->ShippingAddress }}</td></tr>
                            <tr><td style="color:#666;">Phương thức thanh toán</td><td>{{ PaymentMethod::labelOf($order->PaymentMethod) }}</td></tr>
                            <tr>
                                <td style="color:#666;">Trạng thái thanh toán</td>
                                <td><strong style="color:{{ $paid ? '#198754' : '#6c757d' }};">{{ PaymentStatus::labelOf($order->PaymentStatus) }}</strong></td>
                            </tr>
                            @if ($paid)
                                <tr><td style="color:#666;">Mã giao dịch</td><td>{{ $order->TransactionCode }}</td></tr>
                                <tr><td style="color:#666;">Thời gian thanh toán</td><td>{{ $order->PaidAt?->format('d/m/Y H:i') }}</td></tr>
                            @endif
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:20px 28px 0;">
                        <table width="100%" cellpadding="8" cellspacing="0" style="font-size:14px;border-collapse:collapse;">
                            <thead>
                            <tr style="background:#111;color:#fff;">
                                <th align="left">Sản phẩm</th>
                                <th align="center">SL</th>
                                <th align="right">Đơn giá</th>
                                <th align="right">Thành tiền</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach ($lines as $line)
                                <tr style="border-bottom:1px solid #eee;">
                                    <td>
                                        {{ $line['name'] }}
                                        @if ($line['color'] || $line['size'])
                                            <div style="font-size:12px;color:#777;">Màu: {{ $line['color'] ?? 'N/A' }} | Size: {{ $line['size'] ?? 'N/A' }}</div>
                                        @endif
                                        @if ($line['discount'] > 0)
                                            <div style="font-size:12px;color:#dc3545;">Giảm {{ n0($line['discount']) }}% (giá gốc {{ vnd($line['price']) }})</div>
                                        @endif
                                    </td>
                                    <td align="center">{{ $line['quantity'] }}</td>
                                    <td align="right">{{ vnd($line['unitPrice']) }}</td>
                                    <td align="right">{{ vnd($line['lineTotal']) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:12px 28px 0;">
                        <table width="100%" cellpadding="4" cellspacing="0" style="font-size:14px;">
                            <tr><td align="right" style="color:#666;">Tạm tính:</td><td align="right" width="140">{{ vnd($subTotal) }}</td></tr>
                            @if ($discountTotal > 0)
                                <tr><td align="right" style="color:#666;">Giảm giá:</td><td align="right" style="color:#198754;">-{{ vnd($discountTotal) }}</td></tr>
                            @endif
                            <tr><td align="right" style="color:#666;">Phí vận chuyển:</td><td align="right">{{ vnd($shippingFee) }}</td></tr>
                            <tr>
                                <td align="right" style="font-size:16px;"><strong>Tổng cộng:</strong></td>
                                <td align="right" style="font-size:18px;color:#dc3545;"><strong>{{ vnd($total) }}</strong></td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:20px 28px 24px;font-size:12px;color:#888;">
                        @if ($paid)
                            <p style="margin:0 0 6px;">* Thanh toán được giả lập (hệ thống chưa tích hợp cổng thanh toán thật).</p>
                        @endif
                        <p style="margin:0;">Bạn có thể theo dõi đơn hàng tại mục "Đơn hàng của tôi" trên website. Đây là email tự động, vui lòng không trả lời.</p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
