<?php

namespace App\Services;

use App\Models\Order;

class InvoicePdfService
{
    public function make(Order $order): string
    {
        $order->loadMissing(['address', 'items']);

        $lines = [
            'Aaranya Fashion Studio',
            'Premium Indian Fashion',
            'Email: support@aaranya.test',
            '',
            'INVOICE',
            'Invoice No: INV-' . $order->order_number,
            'Order No: ' . $order->order_number,
            'Order Date: ' . $order->created_at->format('d M Y, h:i A'),
            '',
            'Bill To:',
            $order->customer_name,
            $order->customer_email,
            $order->customer_phone,
        ];

        if ($order->address) {
            $lines = array_merge($lines, [
                $order->address->address_line_1,
                $order->address->address_line_2 ?: null,
                trim($order->address->city . ', ' . $order->address->state . ' ' . $order->address->postal_code),
                $order->address->country,
            ]);
        }

        $lines[] = '';
        $lines[] = 'Items';
        $lines[] = str_repeat('-', 82);
        $lines[] = str_pad('Product', 38) . str_pad('Variant', 18) . str_pad('Qty', 6) . str_pad('Unit', 10) . 'Total';
        $lines[] = str_repeat('-', 82);

        foreach ($order->items as $item) {
            $variant = trim(collect([$item->color_snapshot, $item->size_snapshot])->filter()->implode(' / '));
            $lines[] = str_pad($this->limit($item->product_name_snapshot, 36), 38)
                . str_pad($this->limit($variant ?: '-', 16), 18)
                . str_pad((string) $item->quantity, 6)
                . str_pad('INR ' . number_format((float) $item->unit_price, 2), 10)
                . 'INR ' . number_format((float) $item->line_total, 2);
        }

        $lines = array_merge($lines, [
            str_repeat('-', 82),
            'Subtotal: INR ' . number_format((float) $order->subtotal, 2),
            'Discount: INR ' . number_format((float) $order->discount_amount, 2),
            'Coupon: ' . ($order->coupon_code ?: '-'),
            'Shipping: INR ' . number_format((float) $order->shipping_amount, 2),
            'Tax: INR ' . number_format((float) $order->tax_amount, 2),
            'Grand Total: INR ' . number_format((float) $order->total_amount, 2),
            '',
            'Thank you for shopping with Aaranya.',
        ]);

        return $this->renderPdf(collect($lines)->filter(fn ($line) => $line !== null)->values()->all());
    }

    private function renderPdf(array $lines): string
    {
        $content = "BT\n/F1 10 Tf\n50 790 Td\n14 TL\n";

        foreach ($lines as $line) {
            $content .= '(' . $this->escapePdfText((string) $line) . ") Tj\nT*\n";
        }

        $content .= "ET\n";

        $objects = [
            '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj',
            '2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj',
            '3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >> endobj',
            '4 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj',
            '5 0 obj << /Length ' . strlen($content) . " >> stream\n" . $content . "endstream\nendobj",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object . "\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= str_pad((string) $offsets[$i], 10, '0', STR_PAD_LEFT) . " 00000 n \n";
        }

        $pdf .= "trailer << /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF";

        return $pdf;
    }

    private function escapePdfText(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private function limit(string $text, int $length): string
    {
        return strlen($text) > $length ? substr($text, 0, $length - 3) . '...' : $text;
    }
}
