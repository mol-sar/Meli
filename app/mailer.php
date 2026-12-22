<?php
declare(strict_types=1);

function sendOrderConfirmationEmail(
    string $toEmail,
    string $customerName,
    string $orderNumber,
    float $totalAmount,
    array $items = []
): bool {
    $subject = "Meli Order Confirmation - {$orderNumber}";

    $itemLines = '';
    foreach ($items as $item) {
        $name = $item['name'] ?? $item['product_name'] ?? 'Item';
        $qty = (int) ($item['quantity'] ?? $item['qty'] ?? 1);
        $price = number_format((float) ($item['price'] ?? $item['unit_price'] ?? 0), 2);
        $itemLines .= "- {$name} x{$qty} (RM {$price})\n";
    }

    $formattedTotal = number_format($totalAmount, 2);

    $body = <<<TEXT
Hi {$customerName},

Thank you for shopping with Meli! Your order has been placed successfully.

Order Number: {$orderNumber}
Total Amount: RM {$formattedTotal}

Items:
{$itemLines}
You can view or print your receipt anytime in your My Orders page.

Warm regards,
Meli Team
TEXT;

    $headers = [
        'From: no-reply@meli.local',
        'Reply-To: support@meli.local',
        'Content-Type: text/plain; charset=UTF-8',
    ];

    // 1. Always log locally so you can verify emails on XAMPP without SMTP
    $logDir = __DIR__ . '/../storage';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }
    $logEntry = sprintf(
        "[%s] TO: %s | SUBJECT: %s\n%s\n%s\n",
        date('Y-m-d H:i:s'),
        $toEmail,
        $subject,
        $body,
        str_repeat('-', 50)
    );
    file_put_contents($logDir . '/mail.log', $logEntry, FILE_APPEND);

    // 2. Attempt native mail() without crashing checkout if XAMPP SMTP isn't set up
    return @mail($toEmail, $subject, $body, implode("\r\n", $headers));
}