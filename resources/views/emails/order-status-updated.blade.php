<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cập nhật đơn hàng #{{ $order->id }}</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 20px;">
    <div style="border: 1px solid #e5e7eb; border-radius: 10px; padding: 24px;">
        <h2 style="margin-top: 0; color: #465fff;">Cập nhật trạng thái đơn hàng #{{ $order->id }}</h2>

        <p>Xin chào <strong>{{ $order->user?->name ?? 'Quý khách' }}</strong>,</p>
        <p>
            Đơn hàng <strong>#{{ $order->id }}</strong> của bạn vừa được cập nhật trạng thái:
            <br>
            Từ <strong style="text-transform: capitalize;">{{ $oldStatus }}</strong>
            &rarr;
            <strong style="text-transform: capitalize; color: #059669;">{{ $order->status }}</strong>
        </p>

        <p>
            <strong>Tổng giá trị đơn hàng:</strong> {{ number_format($order->total_price) }} đ<br>
            <strong>Phương thức thanh toán:</strong> {{ strtoupper($order->payment_method ?? 'cod') }} ({{ $order->payment_status === 'paid' ? 'Đã thanh toán' : 'Chưa thanh toán' }})
        </p>

        @if ($order->products->isNotEmpty())
            <h4 style="margin-bottom: 8px;">Chi tiết sản phẩm:</h4>
            <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                <thead>
                    <tr style="background-color: #f9fafb; text-align: left;">
                        <th style="padding: 8px; border-bottom: 1px solid #e5e7eb;">Sản phẩm</th>
                        <th style="padding: 8px; border-bottom: 1px solid #e5e7eb; text-align: center;">SL</th>
                        <th style="padding: 8px; border-bottom: 1px solid #e5e7eb; text-align: right;">Thành tiền</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order->products as $product)
                        <tr>
                            <td style="padding: 8px; border-bottom: 1px solid #f3f4f6;">{{ $product->name }}</td>
                            <td style="padding: 8px; border-bottom: 1px solid #f3f4f6; text-align: center;">{{ $product->pivot->quantity }}</td>
                            <td style="padding: 8px; border-bottom: 1px solid #f3f4f6; text-align: right;">
                                {{ number_format($product->pivot->price * $product->pivot->quantity) }} đ
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <p style="margin-top: 20px; font-size: 13px; color: #6b7280;">
            Cảm ơn bạn đã mua sắm tại cửa hàng của chúng tôi!
        </p>
    </div>
</body>
</html>
