<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;

class InvoicePdfService
{
    private const PAGE_WIDTH = 595;
    private const PAGE_HEIGHT = 842;
    private const MARGIN = 34;
    private const BRAND = [0.35, 0.20, 0.12];
    private const BRAND_DARK = [0.18, 0.11, 0.07];
    private const BEIGE = [0.98, 0.95, 0.91];
    private const BEIGE_DARK = [0.92, 0.85, 0.78];
    private const BORDER = [0.84, 0.79, 0.73];
    private const INK = [0.12, 0.10, 0.09];
    private const MUTED = [0.42, 0.38, 0.34];

    private array $pages = [];
    private string $content = '';
    private float $y = 0;
    private array $company = [];
    private ?array $logoImage = null;

    public function make(Order $order): string
    {
        $order->loadMissing(['address', 'items.product', 'items.variant', 'latestPayment', 'shippingHistories', 'latestCancellation']);

        $this->pages = [];
        $this->company = $this->companyProfile();
        $this->logoImage = $this->loadJpegLogo($this->company['logo_path'] ?? null);
        $this->newPage();
        $this->drawHeader($order);
        $this->drawAddressCards($order);
        $this->drawItemsTable($order);
        $this->drawTotalsAndPayment($order);
        $this->drawFooter();
        $this->finishPage();

        return $this->renderPdf();
    }

    private function drawHeader(Order $order): void
    {
        $this->roundRect(34, 712, 527, 94, 10, self::BEIGE, self::BORDER);
        if ($this->logoImage) {
            $this->image('Logo', 48, 760, 34, 34);
        } else {
            $this->roundRect(48, 760, 34, 34, 8, self::BRAND, self::BRAND);
            $this->text(strtoupper(substr($this->company['name'], 0, 1)) ?: 'A', 60, 771, 16, 'F2', [1, 1, 1]);
        }
        $this->text($this->company['name'], 94, 781, 14.2, 'F2', self::BRAND_DARK, 230);
        $this->text($this->company['tagline'], 94, 765, 8, 'F2', self::MUTED, 230);
        $this->text($this->company['address'], 94, 752, 7, 'F1', self::MUTED, 230);
        $this->text('Phone: ' . $this->company['phone'], 94, 740, 7, 'F1', self::MUTED, 230);
        $this->text('Email: ' . $this->company['email'], 94, 728, 7, 'F1', self::MUTED, 230);
        $this->text('Currency: INR', 224, 740, 7, 'F2', self::MUTED, 146);
        $this->text('Web: ' . $this->company['website'] . $this->gstSuffix(), 224, 728, 7, 'F1', self::MUTED, 146);

        $rightColumnEdge = 532;
        $titleWidth = 130;
        $badgeWidth = 52;
        $metaWidth = 156;

        $this->text('TAX INVOICE', $rightColumnEdge - $titleWidth, 781, 16, 'F2', self::BRAND_DARK, $titleWidth, 'R');
        $this->badge($this->paymentStatusLabel($order), $rightColumnEdge - $badgeWidth, 759, $this->statusColor($this->paymentStatus($order)), $badgeWidth, 15);
        $this->metaLine('Invoice No', 'INV-' . $order->order_number, $rightColumnEdge - $metaWidth, 746);
        $this->metaLine('Order No', $order->order_number, $rightColumnEdge - $metaWidth, 735);
        $this->metaLine('Date', ist_datetime($order->created_at), $rightColumnEdge - $metaWidth, 724);
        $this->metaLine('Payment', $this->paymentMethod($order), $rightColumnEdge - $metaWidth, 714);

        $this->y = 692;
    }

    private function drawAddressCards(Order $order): void
    {
        $address = $order->address;
        $billingLines = $this->addressLines($order, true);
        $shippingLines = $this->addressLines($order, false);

        $this->addressCard('Billing Address', $billingLines, 34, $this->y - 100, 254);
        $this->addressCard('Shipping Address', $shippingLines, 307, $this->y - 100, 254);
        $this->y -= 122;

        if (! $address) {
            $this->text('No saved address record was attached to this order.', 45, $this->y + 8, 8, 'F1', self::MUTED);
        }
    }

    private function drawItemsTable(Order $order): void
    {
        $this->sectionTitle('Order Summary', 'Products, variants, pricing and tax details');
        $this->drawTableHeader();
        $row = 0;

        foreach ($order->items as $item) {
            $height = max(38, 18 + (min(2, count($this->wrap((string) $item->product_name_snapshot, 30))) * 9));

            if ($this->y - $height < 178) {
                $this->finishPage();
                $this->newPage();
                $this->miniHeader($order);
                $this->sectionTitle('Order Summary', 'Continued');
                $this->drawTableHeader();
                $row = 0;
            }

            $this->drawItemRow($order, $item, $row, $height);
            $this->y -= $height;
            $row++;
        }
    }

    private function drawTotalsAndPayment(Order $order): void
    {
        $cardHeight = 146;
        $gapAfterTable = 20;

        if ($this->y - $gapAfterTable - $cardHeight < 132) {
            $this->finishPage();
            $this->newPage();
            $this->miniHeader($order);
        }

        $cardTop = $this->y - $gapAfterTable;
        $cardY = $cardTop - $cardHeight;
        $this->roundRect(34, $cardY, 250, $cardHeight, 8, [1, 1, 1], self::BORDER);
        $this->text('Payment Information', 48, $cardTop - 24, 11, 'F2', self::BRAND_DARK);
        $payment = $order->latestPayment;
        $this->infoRow('Method', $this->paymentMethod($order), 48, $cardTop - 46, 210);
        $this->infoRow('Gateway', $payment?->provider ? strtoupper((string) $payment->provider) : strtoupper((string) ($order->payment_provider ?: 'cod')), 48, $cardTop - 62, 210);
        $this->infoRowWrapped('Transaction ID', $payment?->provider_payment_id ?: ($order->transaction_id ?: '-'), 48, $cardTop - 78, 210);
        $this->infoRow('Paid Date', $payment?->paid_at ? ist_datetime($payment->paid_at) : ($order->paid_at ? ist_datetime($order->paid_at) : '-'), 48, $cardY + 18, 210);
        $this->badge($this->paymentStatusLabel($order), 198, $cardTop - 30, $this->statusColor($this->paymentStatus($order)), 66);

        $this->roundRect(307, $cardY, 254, $cardHeight, 8, self::BEIGE, self::BORDER);
        $this->text('Pricing Summary', 321, $cardTop - 24, 11, 'F2', self::BRAND_DARK);
        $this->amountLine('Subtotal', $order->subtotal, 321, $cardTop - 46);
        $this->amountLine('Discount', $order->discount_amount, 321, $cardTop - 61, true);
        $this->amountText('Coupon', $order->coupon_code ?: '-', 321, $cardTop - 76);
        $this->amountLine('Shipping', $order->shipping_amount, 321, $cardTop - 91);
        $this->amountLine('Tax', $order->tax_amount, 321, $cardTop - 106);
        $this->roundRect(317, $cardY + 8, 234, 26, 6, self::BRAND, self::BRAND);
        $this->text('Grand Total', 329, $cardY + 18, 10.2, 'F2', [1, 1, 1]);
        $this->text($this->money($order->total_amount), 425, $cardY + 18, 11.2, 'F2', [1, 1, 1], 112, 'R');

        $this->y = $cardY - 28;
    }

    private function drawFooter(): void
    {
        if ($this->y < 136) {
            $this->finishPage();
            $this->newPage();
        }

        $footerY = max(42, min(106, $this->y - 82));

        $this->roundRect(34, $footerY, 527, 72, 8, self::BEIGE, self::BORDER);
        $this->text('Thank you for shopping with ' . $this->company['name'] . '.', 48, $footerY + 49, 12, 'F2', self::BRAND_DARK);
        $this->text('Return & Exchange: Eligible items can be returned or exchanged as per the store policy shown in your account.', 48, $footerY + 34, 7.6, 'F1', self::MUTED, 488);
        $this->text('Support: ' . $this->company['email'] . ' | ' . $this->company['phone'] . ' | ' . $this->company['website'], 48, $footerY + 20, 8, 'F2', self::BRAND);
        $this->text('This invoice is computer generated and does not require a physical signature.', 48, $footerY + 7, 7, 'F1', self::MUTED);
    }

    private function drawTableHeader(): void
    {
        $this->roundRect(34, $this->y - 24, 527, 24, 6, self::BRAND, self::BRAND);
        $headers = [
            ['Product', 45, 178, 'L'],
            ['Variant / SKU', 225, 100, 'L'],
            ['Qty', 333, 24, 'C'],
            ['Unit', 363, 52, 'R'],
            ['Discount', 421, 48, 'R'],
            ['Tax', 474, 34, 'R'],
            ['Total', 501, 50, 'R'],
        ];

        foreach ($headers as [$label, $x, $w, $align]) {
            $this->text($label, $x, $this->y - 15, 7, 'F2', [1, 1, 1], $w, $align);
        }

        $this->y -= 26;
    }

    private function drawItemRow(Order $order, $item, int $index, float $height): void
    {
        $fill = $index % 2 === 0 ? [1, 1, 1] : [0.995, 0.975, 0.955];
        $rowY = $this->y - $height;
        $this->rect(34, $rowY, 527, $height, $fill, self::BORDER);

        $productLines = $this->wrap((string) $item->product_name_snapshot, 40);
        foreach (array_slice($productLines, 0, 2) as $i => $line) {
            $this->text($line, 45, $this->y - 15 - ($i * 9), $i === 0 ? 7.7 : 7, $i === 0 ? 'F2' : 'F1', self::INK, 170);
        }

        $variant = trim(collect([$item->color_snapshot, $item->size_snapshot])->filter()->implode(' / ')) ?: '-';
        $this->text($this->limit($variant, 24), 225, $this->y - 15, 7, 'F2', self::INK, 96);
        $this->text('SKU: ' . $this->limit((string) ($item->sku_snapshot ?: '-'), 22), 225, $this->y - 26, 6.2, 'F1', self::MUTED, 96);
        $this->text((string) $item->quantity, 333, $this->y - 20, 7.4, 'F2', self::INK, 24, 'C');
        $this->text($this->money($item->unit_price), 363, $this->y - 20, 6.8, 'F1', self::INK, 52, 'R');
        $this->text($this->money($this->allocatedItemDiscount($order, $item)), 421, $this->y - 20, 6.8, 'F1', self::MUTED, 48, 'R');
        $this->text($this->money(0), 474, $this->y - 20, 6.8, 'F1', self::MUTED, 34, 'R');
        $this->text($this->money($item->line_total), 501, $this->y - 20, 7, 'F2', self::BRAND_DARK, 50, 'R');
    }

    private function addressCard(string $title, array $lines, float $x, float $y, float $w): void
    {
        $this->roundRect($x, $y, $w, 96, 8, [1, 1, 1], self::BORDER);
        $this->text($title, $x + 14, $y + 74, 10.2, 'F2', self::BRAND_DARK);
        $this->circle($x + $w - 22, $y + 78, 7, self::BEIGE_DARK);
        $this->text($title[0], $x + $w - 24, $y + 75, 8, 'F2', self::BRAND);

        $cursor = $y + 58;
        foreach ($lines as $line) {
            foreach ($this->wrap($line, 42) as $wrapped) {
                if ($cursor < $y + 10) {
                    return;
                }

                $this->text($wrapped, $x + 14, $cursor, 7.4, 'F1', self::MUTED, $w - 28);
                $cursor -= 9.5;
            }
        }
    }

    private function sectionTitle(string $title, string $subtitle): void
    {
        $this->text($title, 34, $this->y - 6, 12.2, 'F2', self::BRAND_DARK);
        $this->text($subtitle, 34, $this->y - 19, 7.2, 'F1', self::MUTED);
        $this->y -= 30;
    }

    private function miniHeader(Order $order): void
    {
        $this->text($this->company['name'], 34, 802, 12, 'F2', self::BRAND_DARK);
        $this->text('Invoice INV-' . $order->order_number, 385, 802, 9, 'F2', self::BRAND, 176, 'R');
        $this->line(34, 790, 561, 790, self::BORDER, 0.8);
        $this->y = 770;
    }

    private function newPage(): void
    {
        $this->content = '';
        $this->y = 806;
    }

    private function finishPage(): void
    {
        if ($this->content !== '') {
            $this->pages[] = $this->content;
        }
    }

    private function renderPdf(): string
    {
        $pageCount = count($this->pages);

        foreach ($this->pages as $index => &$page) {
            $this->content = $page;
            $this->text('Page ' . ($index + 1) . ' of ' . $pageCount, 500, 24, 7, 'F1', self::MUTED, 61, 'R');
            $page = $this->content;
        }
        unset($page);

        $objects = [
            '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj',
        ];

        $kids = [];
        $fontObjectNumber = 3 + ($pageCount * 2);
        $contentObjectNumber = 4 + ($pageCount * 2);

        for ($i = 0; $i < $pageCount; $i++) {
            $pageObject = 3 + ($i * 2);
            $streamObject = 4 + ($i * 2);
            $kids[] = $pageObject . ' 0 R';
            $objects[] = $pageObject . ' 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 ' . $fontObjectNumber . ' 0 R /F2 ' . $contentObjectNumber . ' 0 R >> >> /Contents ' . $streamObject . ' 0 R >> endobj';
            $stream = $this->pages[$i];
            $objects[] = $streamObject . ' 0 obj << /Length ' . strlen($stream) . " >> stream\n" . $stream . "endstream\nendobj";
        }

        array_splice($objects, 1, 0, '2 0 obj << /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $pageCount . ' >> endobj');
        $logoObjectNumber = $this->logoImage ? $contentObjectNumber + 1 : null;

        foreach ($objects as &$object) {
            if ($this->logoImage && str_contains($object, '/Resources << /Font')) {
                $object = str_replace(
                    '/Resources << /Font <<',
                    '/Resources << /XObject << /Logo ' . $logoObjectNumber . ' 0 R >> /Font <<',
                    $object
                );
            }
        }
        unset($object);

        $objects[] = $fontObjectNumber . ' 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj';
        $objects[] = $contentObjectNumber . ' 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >> endobj';

        if ($this->logoImage) {
            $objects[] = $logoObjectNumber . ' 0 obj << /Type /XObject /Subtype /Image /Width ' . $this->logoImage['width'] . ' /Height ' . $this->logoImage['height'] . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($this->logoImage['data']) . " >> stream\n" . $this->logoImage['data'] . "\nendstream\nendobj";
        }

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

    private function metaLine(string $label, string $value, float $x, float $y): void
    {
        $this->text($label, $x, $y, 7.3, 'F1', self::MUTED, 58);
        $this->text($this->limit($value, 24), $x + 62, $y, 7.5, 'F2', self::INK, 94, 'R');
    }

    private function infoRow(string $label, string $value, float $x, float $y, float $w): void
    {
        $this->text($label, $x, $y, 7.4, 'F1', self::MUTED, 78);
        $this->text($this->limit($value, 30), $x + 82, $y, 7.4, 'F2', self::INK, $w - 82, 'R');
    }

    private function infoRowWrapped(string $label, string $value, float $x, float $y, float $w): void
    {
        $this->text($label, $x, $y, 7.4, 'F1', self::MUTED, 78);
        $lines = array_slice($this->wrap($value, 24), 0, 2);

        foreach ($lines as $index => $line) {
            $this->text($line, $x + 82, $y - ($index * 9), 6.7, 'F2', self::INK, $w - 82, 'R');
        }
    }

    private function amountLine(string $label, mixed $amount, float $x, float $y, bool $negative = false): void
    {
        $prefix = $negative && (float) $amount > 0 ? '-' : '';

        $this->amountText($label, $prefix . $this->money(abs((float) $amount)), $x, $y);
    }

    private function amountText(string $label, string $value, float $x, float $y): void
    {
        $this->text($label, $x, $y, 8, 'F1', self::MUTED, 90);
        $this->text($value, $x + 94, $y, 8, 'F2', self::INK, 124, 'R');
    }

    private function companyProfile(): array
    {
        $company = app(CompanyProfileService::class)->current();

        return [
            'name' => $this->firstFilled($company->company_name, config('app.name', 'Aaranya')),
            'tagline' => $this->firstFilled($company->brand_tagline, 'Premium Indian fashion'),
            'address' => $this->firstFilled($company->formattedAddress(), ''),
            'phone' => $this->firstFilled($company->primaryPhoneNumber(), ''),
            'email' => $this->firstFilled($company->support_email, config('mail.from.address')),
            'website' => $this->firstFilled($company->websiteDisplay(), parse_url((string) config('app.url'), PHP_URL_HOST)),
            'gst' => $this->firstFilled($company->gst_number, null),
            'logo_path' => $company->logo_path,
        ];
    }

    private function addressLines(Order $order, bool $billing): array
    {
        $address = $order->address;

        return collect([
            ($billing ? $order->customer_name : ($address?->full_name ?: $order->customer_name)),
            'Phone: ' . ($billing ? $order->customer_phone : ($address?->phone ?: $order->customer_phone)),
            'Email: ' . $order->customer_email,
            $address?->address_line_1,
            $address?->address_line_2,
            trim((string) ($address?->city . ', ' . $address?->state)),
            trim((string) ($address?->country . ' - ' . $address?->postal_code), ' -'),
        ])->filter(fn ($line) => trim((string) $line) !== '')->values()->all();
    }

    private function paymentMethod(Order $order): string
    {
        return $order->latestPayment?->payment_method
            ?: strtoupper((string) ($order->payment_provider ?: 'cod'));
    }

    private function paymentStatus(Order $order): string
    {
        return (string) ($order->latestPayment?->status ?: $order->payment_status ?: Payment::STATUS_PENDING);
    }

    private function paymentStatusLabel(Order $order): string
    {
        return Payment::statuses()[$this->paymentStatus($order)] ?? ucfirst(str_replace('_', ' ', $this->paymentStatus($order)));
    }

    private function statusColor(string $status): array
    {
        return match ($status) {
            Payment::STATUS_PAID => [0.13, 0.52, 0.29],
            Payment::STATUS_FAILED, Payment::STATUS_CANCELLED, Payment::STATUS_EXPIRED => [0.70, 0.18, 0.12],
            Payment::STATUS_REFUNDED, Payment::STATUS_PARTIALLY_REFUNDED => [0.12, 0.35, 0.72],
            default => [0.82, 0.47, 0.14],
        };
    }

    private function allocatedItemDiscount(Order $order, $item): float
    {
        $subtotal = (float) $order->subtotal;
        $discount = (float) $order->discount_amount;

        if ($subtotal <= 0 || $discount <= 0) {
            return 0.0;
        }

        return round($discount * ((float) $item->line_total / $subtotal), 2);
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2);
    }

    private function gstSuffix(): string
    {
        return $this->company['gst'] ? ' | GST: ' . $this->company['gst'] : '';
    }

    private function firstFilled(mixed ...$values): string
    {
        foreach ($values as $value) {
            $value = trim((string) ($value ?? ''));

            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function text(string $text, float $x, float $y, float $size = 10, string $font = 'F1', array $color = self::INK, ?float $width = null, string $align = 'L'): void
    {
        $text = $this->clean($text);
        $textWidth = strlen($text) * $size * 0.45;

        if ($width !== null && $align === 'R') {
            $x += max(0, $width - $textWidth);
        } elseif ($width !== null && $align === 'C') {
            $x += max(0, ($width - $textWidth) / 2);
        }

        $this->content .= sprintf(
            "BT /%s %.2F Tf %.3F %.3F %.3F rg %.2F %.2F Td (%s) Tj ET\n",
            $font,
            $size,
            $color[0],
            $color[1],
            $color[2],
            $x,
            $y,
            $this->escapePdfText($text)
        );
    }

    private function rect(float $x, float $y, float $w, float $h, ?array $fill = null, ?array $stroke = null): void
    {
        $this->content .= "q\n";
        if ($fill) {
            $this->content .= sprintf("%.3F %.3F %.3F rg\n", $fill[0], $fill[1], $fill[2]);
        }
        if ($stroke) {
            $this->content .= sprintf("%.3F %.3F %.3F RG\n", $stroke[0], $stroke[1], $stroke[2]);
        }
        $operator = $fill && $stroke ? 'B' : ($fill ? 'f' : 'S');
        $this->content .= sprintf("%.2F %.2F %.2F %.2F re %s\nQ\n", $x, $y, $w, $h, $operator);
    }

    private function roundRect(float $x, float $y, float $w, float $h, float $r, ?array $fill = null, ?array $stroke = null): void
    {
        $c = $r * 0.55228475;
        $this->content .= "q\n";

        if ($fill) {
            $this->content .= sprintf("%.3F %.3F %.3F rg\n", $fill[0], $fill[1], $fill[2]);
        }

        if ($stroke) {
            $this->content .= sprintf("%.3F %.3F %.3F RG\n", $stroke[0], $stroke[1], $stroke[2]);
        }

        $operator = $fill && $stroke ? 'B' : ($fill ? 'f' : 'S');
        $this->content .= sprintf(
            "%.2F %.2F m %.2F %.2F l %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F l %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F l %.2F %.2F %.2F %.2F %.2F %.2F c %.2F %.2F l %.2F %.2F %.2F %.2F %.2F %.2F c h %s\nQ\n",
            $x + $r,
            $y,
            $x + $w - $r,
            $y,
            $x + $w - $r + $c,
            $y,
            $x + $w,
            $y + $r - $c,
            $x + $w,
            $y + $r,
            $x + $w,
            $y + $h - $r,
            $x + $w,
            $y + $h - $r + $c,
            $x + $w - $r + $c,
            $y + $h,
            $x + $w - $r,
            $y + $h,
            $x + $r,
            $y + $h,
            $x + $r - $c,
            $y + $h,
            $x,
            $y + $h - $r + $c,
            $x,
            $y + $h - $r,
            $x,
            $y + $r,
            $x,
            $y + $r - $c,
            $x + $r - $c,
            $y,
            $x + $r,
            $y,
            $operator
        );
    }

    private function line(float $x1, float $y1, float $x2, float $y2, array $color, float $width = 1): void
    {
        $this->content .= sprintf("q %.3F %.3F %.3F RG %.2F w %.2F %.2F m %.2F %.2F l S Q\n", $color[0], $color[1], $color[2], $width, $x1, $y1, $x2, $y2);
    }

    private function circle(float $x, float $y, float $r, array $fill): void
    {
        $this->content .= sprintf("q %.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f Q\n", $fill[0], $fill[1], $fill[2], $x - $r, $y - $r, $r * 2, $r * 2);
    }

    private function image(string $name, float $x, float $y, float $w, float $h): void
    {
        $this->content .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /%s Do Q\n", $w, $h, $x, $y, $name);
    }

    private function badge(string $label, float $x, float $y, array $color, float $w, float $h = 18): void
    {
        $this->roundRect($x, $y, $w, $h, 6, $color, $color);
        $this->text(strtoupper($label), $x + 5, $y + (($h - 7) / 2), 6.8, 'F2', [1, 1, 1], $w - 10, 'C');
    }

    private function wrap(string $text, int $maxChars): array
    {
        $text = $this->clean($text);
        $words = preg_split('/\s+/', $text) ?: [];
        $words = collect($words)
            ->flatMap(function (string $word) use ($maxChars): array {
                if (strlen($word) <= $maxChars) {
                    return [$word];
                }

                return str_split($word, $maxChars);
            })
            ->all();
        $lines = [];
        $line = '';

        foreach ($words as $word) {
            if (strlen($line . ' ' . $word) > $maxChars && $line !== '') {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = trim($line . ' ' . $word);
            }
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines ?: ['-'];
    }

    private function escapePdfText(string $text): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private function limit(string $text, int $length): string
    {
        $text = $this->clean($text);

        return strlen($text) > $length ? substr($text, 0, $length - 3) . '...' : $text;
    }

    private function clean(string $text): string
    {
        return trim(preg_replace('/[^\x20-\x7E]/', '', $text) ?: '');
    }

    private function loadJpegLogo(?string $path): ?array
    {
        $path = trim((string) $path);

        if ($path === '' || preg_match('/\.jpe?g$/i', $path) !== 1) {
            return null;
        }

        $absolutePath = $this->absoluteLogoPath($path);

        if (! $absolutePath || ! is_file($absolutePath)) {
            return null;
        }

        $size = @getimagesize($absolutePath);

        if (! is_array($size) || ($size[2] ?? null) !== IMAGETYPE_JPEG) {
            return null;
        }

        $data = file_get_contents($absolutePath);

        if ($data === false) {
            return null;
        }

        return [
            'data' => $data,
            'width' => (int) $size[0],
            'height' => (int) $size[1],
        ];
    }

    private function absoluteLogoPath(string $path): ?string
    {
        if (str_starts_with($path, '/storage/')) {
            return public_path(ltrim($path, '/'));
        }

        if (str_starts_with($path, 'company/')) {
            return storage_path('app/public/' . $path);
        }

        return null;
    }
}
