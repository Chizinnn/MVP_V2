<?php
/**
 * Pure PHP A4 PDF Receipt Generator.
 * Generates a valid PDF 1.4 A4 document (595.28 x 841.89 pt) without external libraries.
 *
 * [US-19 AC3/AC4] Generates an A4 PDF receipt with itemized pricing, 15% online discount,
 * VAT, and payment details.
 */

function pdfEncodeWinAnsi($text)
{
    $text = (string)$text;
    $text = str_replace(
        ['→', '•', '—', '–', '’', '‘', '“', '”'],
        ['->', '*', '-', '-', "'", "'", '"', '"'],
        $text
    );
    $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
    if ($converted === false) {
        $converted = preg_replace('/[^\x20-\x7E]/', ' ', $text);
    }
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $converted);
}

function pdfWrapText($text, $maxChars = 58)
{
    $text = trim((string)$text);
    if ($text === '') {
        return ['-'];
    }
    $wrapped = wordwrap($text, $maxChars, "\n", true);
    return explode("\n", $wrapped);
}

function generateReceiptPdfA4(array $data)
{
    $pageW = 595.28; // A4 width in pt (210mm)
    $pageH = 841.89; // A4 height in pt (297mm)
    $marginL = 44.0;
    $marginR = 551.28;
    $contentW = $marginR - $marginL;

    $ops = [];
    $y = 795.0;

    $addText = function ($x, $yPos, $size, $text, $font = 'F1', $rgb = '0.06 0.09 0.07') use (&$ops) {
        $escaped = pdfEncodeWinAnsi($text);
        $ops[] = sprintf("BT /%s %.2F Tf %s rg %.2F %.2F Td (%s) Tj ET", $font, $size, $rgb, $x, $yPos, $escaped);
    };

    $addRightText = function ($rightX, $yPos, $size, $text, $font = 'F1', $rgb = '0.06 0.09 0.07') use (&$ops) {
        $escaped = pdfEncodeWinAnsi($text);
        $charW = $size * (strpos($font, 'F3') === 0 || strpos($font, 'F4') === 0 ? 0.60 : 0.50);
        $estW = strlen($escaped) * $charW;
        // Compensate escaped backslashes slightly
        $x = max(44.0, $rightX - $estW);
        $ops[] = sprintf("BT /%s %.2F Tf %s rg %.2F %.2F Td (%s) Tj ET", $font, $size, $rgb, $x, $yPos, $escaped);
    };

    $addLine = function ($x1, $y1, $x2, $y2, $width = 0.75, $rgb = '0.85 0.87 0.89') use (&$ops) {
        $ops[] = sprintf("%.2F w %s RG %.2F %.2F m %.2F %.2F l S", $width, $rgb, $x1, $y1, $x2, $y2);
    };

    $addRect = function ($x, $yBottom, $w, $h, $fillRgb, $strokeRgb = null) use (&$ops) {
        $ops[] = sprintf("%s rg", $fillRgb);
        if ($strokeRgb !== null) {
            $ops[] = sprintf("0.75 w %s RG %.2F %.2F %.2F %.2F re B", $strokeRgb, $x, $yBottom, $w, $h);
        } else {
            $ops[] = sprintf("%.2F %.2F %.2F %.2F re f", $x, $yBottom, $w, $h);
        }
    };

    // Header Banner
    $addRect($marginL, $y - 46, $contentW, 56, '0.04 0.05 0.06');
    $addText($marginL + 16, $y - 12, 14, 'ECAR EXECUTIVE', 'F2', '1 1 1');
    $addText($marginL + 16, $y - 28, 9, 'OFFICIAL ONLINE RECEIPT (A4)', 'F3', '0.65 0.95 0.81');
    $addRightText($marginR - 16, $y - 12, 10, 'Receipt ID: ' . ($data['receiptId'] ?? ''), 'F4', '1 1 1');
    $addRightText($marginR - 16, $y - 28, 9, 'Booking REF: ' . ($data['ref'] ?? ''), 'F3', '0.85 0.88 0.90');
    $y -= 66;

    // Status & Issued bar
    $addText($marginL, $y, 9, 'Issued At: ' . ($data['createdAt'] ?? ''), 'F1', '0.35 0.40 0.45');
    $addRightText($marginR, $y, 9, 'Status: PAID & CONFIRMED', 'F2', '0.02 0.47 0.34');
    $y -= 12;
    $addLine($marginL, $y, $marginR, $y, 1.0, '0.80 0.83 0.86');
    $y -= 20;

    // Section 1: Customer Details
    $addText($marginL, $y, 10, 'CUSTOMER DETAILS', 'F2', '0.02 0.47 0.34');
    $y -= 16;
    $customerRows = [
        ['Customer Name', $data['customerName'] ?? '-'],
        ['Email Address', $data['customerEmail'] ?? '-'],
        ['Phone Number', $data['customerPhone'] ?: 'Not provided'],
    ];
    foreach ($customerRows as $row) {
        $addText($marginL, $y, 9.5, $row[0], 'F1', '0.35 0.40 0.45');
        $addText($marginL + 145, $y, 9.5, $row[1], 'F2', '0.06 0.09 0.07');
        $y -= 15;
    }
    $y -= 6;
    $addLine($marginL, $y, $marginR, $y, 0.75);
    $y -= 20;

    // Section 2: Journey & Vehicle Details
    $addText($marginL, $y, 10, 'JOURNEY & VEHICLE DETAILS', 'F2', '0.02 0.47 0.34');
    $y -= 16;
    $journeyRows = [
        ['Service & Vehicle', $data['serviceTitle'] ?? '-'],
        ['Pick-up Location', $data['pickup'] ?? '-'],
        ['Drop-off / Return', $data['dropoff'] ?? '-'],
        ['Schedule', $data['schedule'] ?? '-'],
        ['Duration', $data['durationLabel'] ?: 'Standard Rental'],
        ['Driver / Allocation', $data['driverName'] ?? '-'],
        ['Payment Method', $data['paymentMethod'] ?: 'Card'],
    ];
    foreach ($journeyRows as $row) {
        $addText($marginL, $y, 9.5, $row[0], 'F1', '0.35 0.40 0.45');
        $lines = pdfWrapText($row[1], 56);
        foreach ($lines as $idx => $line) {
            $addText($marginL + 145, $y, 9.5, $line, $idx === 0 ? 'F2' : 'F1', '0.06 0.09 0.07');
            $y -= 14;
        }
        $y -= 2;
    }
    $y -= 6;
    $addLine($marginL, $y, $marginR, $y, 0.75);
    $y -= 20;

    // Section 3: Itemized Fare & Selected Add-ons
    $addText($marginL, $y, 10, 'ITEMIZED FARE & SELECTED ADD-ONS', 'F2', '0.02 0.47 0.34');
    $y -= 16;

    $addText($marginL, $y, 9.5, 'Vehicle Base Rate', 'F1', '0.06 0.09 0.07');
    $addRightText($marginR, $y, 9.5, '£' . number_format((float)($data['baseFare'] ?? 0), 2), 'F3', '0.06 0.09 0.07');
    $y -= 15;

    $addons = is_array($data['addons'] ?? null) ? $data['addons'] : [];
    if (!empty($addons)) {
        foreach ($addons as $addonItem) {
            $qty = max(1, (int)($addonItem['qty'] ?? 1));
            $unitPrice = (float)($addonItem['unit_price'] ?? 0);
            $lineTotal = (float)($addonItem['total_price'] ?? 0);
            $label = ($addonItem['label'] ?? 'Add-on') . ' x ' . $qty;
            if ($qty > 1 && $unitPrice > 0) {
                $label .= ' (£' . number_format($unitPrice, 2) . ' each)';
            }
            if (!empty($addonItem['meta'])) {
                $label .= ' - ' . $addonItem['meta'];
            }
            $wrappedLabel = pdfWrapText($label, 58);
            foreach ($wrappedLabel as $idx => $line) {
                $addText($marginL + 10, $y, 9, ($idx === 0 ? '+ ' : '  ') . $line, 'F1', '0.25 0.30 0.35');
                if ($idx === 0) {
                    $addRightText($marginR, $y, 9.5, '£' . number_format($lineTotal, 2), 'F3', '0.06 0.09 0.07');
                }
                $y -= 14;
            }
        }
    } else {
        $addText($marginL + 10, $y, 9, '+ Selected Add-ons: None', 'F1', '0.45 0.50 0.55');
        $addRightText($marginR, $y, 9, '£0.00', 'F3', '0.45 0.50 0.55');
        $y -= 14;
    }

    $y -= 4;
    $addLine($marginL, $y, $marginR, $y, 0.75);
    $y -= 16;

    $addText($marginL, $y, 9.5, 'Subtotal', 'F1', '0.25 0.30 0.35');
    $addRightText($marginR, $y, 9.5, '£' . number_format((float)($data['subtotal'] ?? 0), 2), 'F3', '0.06 0.09 0.07');
    $y -= 15;

    $discount = (float)($data['discount'] ?? 0);
    if ($discount > 0) {
        $addText($marginL, $y, 9.5, '15% Online Discount', 'F1', '0.02 0.47 0.34');
        $addRightText($marginR, $y, 9.5, '-£' . number_format($discount, 2), 'F3', '0.02 0.47 0.34');
    } else {
        $discountLabel = !empty($data['isOnline']) ? 'Discount' : 'Discount (Standard Gross Tariff - Call Centre)';
        $addText($marginL, $y, 9.5, $discountLabel, 'F1', '0.57 0.25 0.05');
        $addRightText($marginR, $y, 9.5, '£0.00', 'F3', '0.57 0.25 0.05');
    }
    $y -= 15;

    $addText($marginL, $y, 9.5, 'VAT (20%)', 'F1', '0.25 0.30 0.35');
    $addRightText($marginR, $y, 9.5, '£' . number_format((float)($data['vat'] ?? 0), 2), 'F3', '0.06 0.09 0.07');
    $y -= 14;

    $addRect($marginL, $y - 24, $contentW, 28, '0.96 0.95 0.92', '0.82 0.80 0.76');
    $addText($marginL + 12, $y - 14, 11, 'TOTAL PAID (INCL. VAT)', 'F2', '0.06 0.09 0.07');
    $addRightText($marginR - 12, $y - 14, 13, '£' . number_format((float)($data['totalPaid'] ?? 0), 2), 'F4', '0.02 0.47 0.34');

    // Footer
    $addText($marginL, 38.0, 8, 'ECAR Executive Ltd · Canary Wharf, London · support@ecar.co.uk · +44 20 7946 0990', 'F1', '0.45 0.50 0.55');

    $stream = implode("\n", $ops);

    $objects = [];
    $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
    $objects[2] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
    $objects[3] = sprintf(
        "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 4 0 R /F2 5 0 R /F3 6 0 R /F4 7 0 R >> >> /Contents 8 0 R >>",
        $pageW,
        $pageH
    );
    $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";
    $objects[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";
    $objects[6] = "<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>";
    $objects[7] = "<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding /WinAnsiEncoding >>";
    $objects[8] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";

    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $num => $body) {
        $offsets[$num] = strlen($pdf);
        $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
    }
    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
    $pdf .= "0000000000 65535 f \n";
    foreach ($objects as $num => $_) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$num]);
    }
    $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF";

    return $pdf;
}
