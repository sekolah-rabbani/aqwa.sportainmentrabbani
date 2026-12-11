<?php

namespace App\Services;

use App\Models\Membership;
use App\Models\Order;

/**
 * Menggambar kartu member di atas artwork asli (card-front-blank.webp)
 * memakai GD, lalu menyusun PDF satu halaman berisi sisi depan + belakang.
 *
 * Posisi QR dan nomor member mengikuti persentase yang sama dengan
 * resources/views/components/member-card.blade.php supaya hasil unduhan
 * benar-benar identik dengan kartu yang tampil di layar.
 */
class CardArtworkService
{
    /** Rasio asli artwork: 4017 x 2550. */
    public const RATIO = 4017 / 2550;

    /** Lebar render PNG (cukup tajam untuk cetak). */
    public const WIDTH = 1600;

    /** Posisi elemen dalam persen, samakan dengan member.css. */
    private const QR = ['left' => 59.273, 'top' => 25.059, 'width' => 23.948, 'height' => 37.765];

    private const CODE = ['left' => 52.104, 'top' => 67.294, 'width' => 38.287, 'height' => 11.882];

    public function height(): int
    {
        return (int) round(self::WIDTH / self::RATIO);
    }

    /**
     * PNG sisi depan: artwork + QR + nomor membership.
     */
    public function frontPng(Membership $membership): string
    {
        $img = $this->blankFront();

        $this->drawQr($img, (string) $membership->member_code);
        $this->drawCode($img, (string) $membership->member_code);

        return $this->toPng($this->roundCorners($img));
    }

    /**
     * PNG sisi belakang: artwork apa adanya.
     */
    public function backPng(): string
    {
        return $this->toPng($this->roundCorners($this->blankBack()));
    }

    /**
     * PNG tiket visit — mengikuti desain kartu vpass di halaman member.
     */
    public function visitPng(Order $order, string $name): string
    {
        $w = self::WIDTH;
        $h = (int) round($w / 1.6);

        $img = imagecreatetruecolor($w, $h);

        // gradasi hijau seperti .vpass
        for ($y = 0; $y < $h; $y++) {
            $t = $y / $h;
            $r = (int) round(15 + (42 - 15) * $t);
            $g = (int) round(81 + (138 - 81) * $t);
            $b = (int) round(50 + (78 - 50) * $t);
            imageline($img, 0, $y, $w, $y, imagecolorallocate($img, $r, $g, $b));
        }

        $yellow = imagecolorallocate($img, 253, 207, 10);
        $white = imagecolorallocate($img, 255, 255, 255);
        $soft = imagecolorallocate($img, 205, 225, 212);

        imagefilledrectangle($img, 0, 0, (int) ($w * 0.014), $h, $yellow);

        $font = $this->fontPath();
        $pad = (int) ($w * 0.055);

        $this->text($img, $pad, (int) ($h * 0.13), 'AQWA GYM & FITNESS CENTER', $soft, 22, $font);
        $this->text($img, $pad, (int) ($h * 0.22), 'TIKET KUNJUNGAN', $yellow, 19, $font);

        $this->text($img, $pad, (int) ($h * 0.40), $this->upper($name), $white, 46, $font);
        $this->text($img, $pad, (int) ($h * 0.50), 'Per Visit', $soft, 26, $font);

        $tanggal = $order->visit_date?->translatedFormat('l, d F Y') ?? '-';
        $this->text($img, $pad, (int) ($h * 0.60), $tanggal, $white, 24, $font);

        $this->text($img, $pad, (int) ($h * 0.80), 'KODE CHECK-IN', $soft, 18, $font);
        $this->text($img, $pad, (int) ($h * 0.90), (string) $order->checkin_code, $yellow, 38, $font);

        $qrSize = (int) ($h * 0.52);
        $qr = $this->qrResource((string) $order->checkin_code, $qrSize);

        if ($qr) {
            $boxX = $w - $qrSize - $pad;
            $boxY = (int) (($h - $qrSize) / 2);
            $padBox = (int) ($qrSize * 0.06);

            imagefilledrectangle(
                $img,
                $boxX - $padBox, $boxY - $padBox,
                $boxX + $qrSize + $padBox, $boxY + $qrSize + $padBox,
                $white
            );
            imagecopyresampled($img, $qr, $boxX, $boxY, 0, 0, $qrSize, $qrSize, imagesx($qr), imagesy($qr));
            imagedestroy($qr);
        }

        return $this->toPng($this->roundCorners($img));
    }

    /**
     * PDF satu halaman A4 berisi sisi depan dan belakang kartu.
     * Kedua sisi diletakkan bersebelahan di bagian atas halaman,
     * meniru tata letak kartu NPWP.
     */
    public function cardPdf(Membership $membership): string
    {
        $front = $this->frontPng($membership);
        $back = $this->backPng();

        return $this->twoUpPdf($front, $back, [
            'title' => 'Kartu Member AQWA',
            'caption_top' => 'SISI DEPAN',
            'caption_bottom' => 'SISI BELAKANG',
            'footer' => 'Kartu member '.$membership->member_code
                .' · berlaku sampai '.$membership->ends_at->translatedFormat('d F Y'),
        ]);
    }

    public function visitPdf(Order $order, string $name): string
    {
        $front = $this->visitPng($order, $name);

        return $this->twoUpPdf($front, null, [
            'title' => 'Tiket Kunjungan AQWA',
            'caption_top' => 'TIKET KUNJUNGAN',
            'caption_bottom' => null,
            'footer' => 'Tiket '.$order->checkin_code
                .' · '.($order->visit_date?->translatedFormat('d F Y') ?? '-'),
        ]);
    }

    // ------------------------------------------------------------------
    // Artwork
    // ------------------------------------------------------------------

    protected function blankFront(): \GdImage
    {
        return $this->loadArtwork('card-front-blank.webp');
    }

    protected function blankBack(): \GdImage
    {
        return $this->loadArtwork('card-back.webp');
    }

    protected function loadArtwork(string $file): \GdImage
    {
        $path = public_path('assets/img/card/'.$file);

        $img = imagecreatetruecolor(self::WIDTH, $this->height());
        imagealphablending($img, true);

        if (is_file($path)) {
            $src = @imagecreatefromwebp($path);

            if ($src) {
                imagecopyresampled(
                    $img, $src,
                    0, 0, 0, 0,
                    self::WIDTH, $this->height(),
                    imagesx($src), imagesy($src)
                );
                imagedestroy($src);

                return $img;
            }
        }

        // fallback: navy solid
        imagefilledrectangle($img, 0, 0, self::WIDTH, $this->height(), imagecolorallocate($img, 17, 16, 48));

        return $img;
    }

    protected function drawQr(\GdImage $img, string $content): void
    {
        $w = imagesx($img);
        $h = imagesy($img);

        $boxX = (int) round($w * self::QR['left'] / 100);
        $boxY = (int) round($h * self::QR['top'] / 100);
        $boxW = (int) round($w * self::QR['width'] / 100);
        $boxH = (int) round($h * self::QR['height'] / 100);

        $white = imagecolorallocate($img, 255, 255, 255);
        $this->roundedRect($img, $boxX, $boxY, $boxW, $boxH, (int) round($w * 0.004), $white);

        // padding 1.2% dari lebar kotak, sama seperti CSS
        $pad = (int) round($boxW * 0.012);
        $inner = min($boxW, $boxH) - $pad * 2;

        $qr = $this->qrResource($content, $inner);

        if (! $qr) {
            return;
        }

        $qrW = imagesx($qr);
        $qrH = imagesy($qr);

        imagecopyresampled(
            $img, $qr,
            $boxX + (int) (($boxW - $inner) / 2),
            $boxY + (int) (($boxH - $inner) / 2),
            0, 0,
            $inner, $inner,
            $qrW, $qrH
        );

        imagedestroy($qr);
    }

    protected function drawCode(\GdImage $img, string $code): void
    {
        $w = imagesx($img);
        $h = imagesy($img);

        $boxX = (int) round($w * self::CODE['left'] / 100);
        $boxY = (int) round($h * self::CODE['top'] / 100);
        $boxW = (int) round($w * self::CODE['width'] / 100);
        $boxH = (int) round($h * self::CODE['height'] / 100);

        $white = imagecolorallocate($img, 255, 255, 255);
        $this->roundedRect($img, $boxX, $boxY, $boxW, $boxH, (int) round($w * 0.004), $white);

        $font = $this->fontPath();
        $labelColor = imagecolorallocate($img, 110, 110, 115);
        $valueColor = imagecolorallocate($img, 17, 16, 48);

        $labelSize = (int) round($w * 0.0115);
        $valueSize = (int) round($w * 0.0245);

        $label = 'NOMOR MEMBERSHIP';

        $labelW = $this->textWidth($label, $font, $labelSize);
        $valueW = $this->textWidth($code, $font, $valueSize);

        $labelY = $boxY + (int) round($boxH * 0.42);
        $valueY = $boxY + (int) round($boxH * 0.86);

        $this->text($img, (int) (($boxX + $boxW / 2) - $labelW / 2), $labelY, $label, $labelColor, $labelSize, $font);
        $this->text($img, (int) (($boxX + $boxW / 2) - $valueW / 2), $valueY, $code, $valueColor, $valueSize, $font);
    }

    protected function roundedRect(\GdImage $img, int $x, int $y, int $w, int $h, int $r, int $color): void
    {
        $r = max(0, min($r, (int) ($h / 2), (int) ($w / 2)));

        if ($r === 0) {
            imagefilledrectangle($img, $x, $y, $x + $w, $y + $h, $color);

            return;
        }

        imagefilledrectangle($img, $x + $r, $y, $x + $w - $r, $y + $h, $color);
        imagefilledrectangle($img, $x, $y + $r, $x + $w, $y + $h - $r, $color);

        $d = $r * 2;
        imagefilledellipse($img, $x + $r, $y + $r, $d, $d, $color);
        imagefilledellipse($img, $x + $w - $r, $y + $r, $d, $d, $color);
        imagefilledellipse($img, $x + $r, $y + $h - $r, $d, $d, $color);
        imagefilledellipse($img, $x + $w - $r, $y + $h - $r, $d, $d, $color);
    }

    /**
     * Potong sudut gambar supaya membulat seperti kartu fisik.
     * Sudut yang dipotong menjadi transparan.
     */
    protected function roundCorners(\GdImage $img, ?int $radius = null): \GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);

        $radius ??= (int) round($w * 0.028);
        $radius = max(0, min($radius, (int) ($h / 2), (int) ($w / 2)));

        if ($radius === 0) {
            return $img;
        }

        $out = imagecreatetruecolor($w, $h);
        imagealphablending($out, false);
        imagesavealpha($out, true);

        $transparent = imagecolorallocatealpha($out, 0, 0, 0, 127);
        imagefilledrectangle($out, 0, 0, $w, $h, $transparent);

        imagealphablending($out, true);
        imagecopy($out, $img, 0, 0, 0, 0, $w, $h);
        imagedestroy($img);

        // Matikan blending supaya pixel transparan benar-benar menggantikan.
        imagealphablending($out, false);

        $r2 = $radius * $radius;

        // Empat sudut: buang pixel di luar seperempat lingkaran.
        $corners = [
            [0, 0, 1, 1],
            [$w - 1, 0, -1, 1],
            [0, $h - 1, 1, -1],
            [$w - 1, $h - 1, -1, -1],
        ];

        foreach ($corners as [$cx, $cy, $sx, $sy]) {
            for ($i = 0; $i < $radius; $i++) {
                for ($j = 0; $j < $radius; $j++) {
                    $dx = $radius - $i;
                    $dy = $radius - $j;

                    if ($dx * $dx + $dy * $dy > $r2) {
                        imagesetpixel($out, $cx + $sx * $i, $cy + $sy * $j, $transparent);
                    }
                }
            }
        }

        imagealphablending($out, true);

        return $out;
    }

    // ------------------------------------------------------------------
    // QR tanpa imagick
    // ------------------------------------------------------------------

    protected function qrResource(string $content, int $size): ?\GdImage
    {
        try {
            $qr = \BaconQrCode\Encoder\Encoder::encode(
                $content,
                \BaconQrCode\Common\ErrorCorrectionLevel::H()
            );

            $matrix = $qr->getMatrix();
            $dim = $matrix->getWidth();

            if ($dim <= 0 || $size <= 0) {
                return null;
            }

            $quiet = 2;
            $total = $dim + $quiet * 2;
            $scale = max(1, (int) floor($size / $total));
            $px = $total * $scale;

            $img = imagecreatetruecolor($px, $px);
            $white = imagecolorallocate($img, 255, 255, 255);
            $black = imagecolorallocate($img, 0, 0, 0);
            imagefilledrectangle($img, 0, 0, $px, $px, $white);

            for ($y = 0; $y < $dim; $y++) {
                for ($x = 0; $x < $dim; $x++) {
                    if ($matrix->get($x, $y) === 1) {
                        $x1 = ($x + $quiet) * $scale;
                        $y1 = ($y + $quiet) * $scale;
                        imagefilledrectangle($img, $x1, $y1, $x1 + $scale - 1, $y1 + $scale - 1, $black);
                    }
                }
            }

            return $img;
        } catch (\Throwable $e) {
            return null;
        }
    }

    // ------------------------------------------------------------------
    // PDF writer minimal (tanpa dependency)
    // ------------------------------------------------------------------

    /**
     * Susun PDF A4 portrait berisi 1 atau 2 gambar JPEG.
     *
     * Kalau ada dua gambar, keduanya diletakkan bersebelahan di bagian atas
     * halaman (seperti kartu NPWP), bukan ditumpuk vertikal.
     */
    protected function twoUpPdf(string $frontPng, ?string $backPng, array $meta): string
    {
        $frontJpg = $this->pngToJpeg($frontPng);
        $backJpg = $backPng !== null ? $this->pngToJpeg($backPng) : null;

        [$frontW, $frontH] = $this->jpegSize($frontJpg);
        [$backW, $backH] = $backJpg !== null ? $this->jpegSize($backJpg) : [0, 0];

        // A4 portrait dalam point
        $pageW = 595.28;
        $pageH = 841.89;

        $margin = 36.0;
        $gap = 18.0;
        $captionH = 13.0;

        $twoUp = $backJpg !== null;

        // Dua kartu bersebelahan: lebar masing-masing setengah area cetak.
        $cardW = $twoUp
            ? ($pageW - $margin * 2 - $gap) / 2
            : $pageW - $margin * 2;

        $cardH = $cardW / self::RATIO;

        // Kartu diletakkan di bagian atas halaman.
        $top = $pageH - $margin;
        $cardY = $top - $cardH;

        $frontX = $margin;
        $backX = $margin + $cardW + $gap;

        $ops = [];

        // Bingkai tipis mengikuti sudut membulat kartu.
        $radius = $cardW * 0.028;

        $ops[] = '0.80 0.80 0.84 RG 0.5 w';
        $ops[] = $this->pdfRoundRect($frontX, $cardY, $cardW, $cardH, $radius).' S';

        if ($twoUp) {
            $ops[] = $this->pdfRoundRect($backX, $cardY, $cardW, $cardH, $radius).' S';
        }

        // gambar
        $ops[] = sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /Im1 Do Q", $cardW, $cardH, $frontX, $cardY);

        if ($twoUp) {
            $ops[] = sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /Im2 Do Q", $cardW, $cardH, $backX, $cardY);
        }

        // caption di bawah masing-masing kartu
        $captionY = $cardY - 9;

        $ops[] = 'BT /F1 6.5 Tf 0.42 0.42 0.48 rg';
        $ops[] = sprintf('1 0 0 1 %.2F %.2F Tm (%s) Tj', $frontX, $captionY, $this->pdfEscape($meta['caption_top'] ?? ''));
        $ops[] = 'ET';

        if ($twoUp && ! empty($meta['caption_bottom'])) {
            $ops[] = 'BT /F1 6.5 Tf 0.42 0.42 0.48 rg';
            $ops[] = sprintf('1 0 0 1 %.2F %.2F Tm (%s) Tj', $backX, $captionY, $this->pdfEscape($meta['caption_bottom']));
            $ops[] = 'ET';
        }

        // footer
        if (! empty($meta['footer'])) {
            $ops[] = 'BT /F1 7.5 Tf 0.55 0.55 0.6 rg';
            $ops[] = sprintf('1 0 0 1 %.2F %.2F Tm (%s) Tj', $margin, $margin - 12, $this->pdfEscape($meta['footer']));
            $ops[] = 'ET';
        }

        $content = implode("\n", $ops);

        return $this->buildPdf($pageW, $pageH, $content, $frontJpg, $frontW, $frontH, $backJpg, $backW, $backH, $meta['title'] ?? 'AQWA');
    }

    protected function buildPdf(
        float $pageW,
        float $pageH,
        string $content,
        string $frontJpg,
        int $frontW,
        int $frontH,
        ?string $backJpg,
        int $backW,
        int $backH,
        string $title
    ): string {
        $objects = [];

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids [3 0 R] /Count 1 >>';

        $xobjects = '/Im1 4 0 R';
        if ($backJpg !== null) {
            $xobjects .= ' /Im2 5 0 R';
        }

        $objects[3] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '
            .sprintf('%.2F %.2F', $pageW, $pageH)
            .'] /Resources << /XObject << '.$xobjects.' >> /Font << /F1 6 0 R >> >> /Contents 7 0 R >>';

        $objects[4] = $this->imageObject($frontJpg, $frontW, $frontH);

        if ($backJpg !== null) {
            $objects[5] = $this->imageObject($backJpg, $backW, $backH);
        }

        $objects[6] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[7] = '<< /Length '.strlen($content)." >>\nstream\n".$content."\nendstream";

        $objects[8] = '<< /Title ('.$this->pdfEscape($title).') /Producer (AQWA Gym) >>';

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num." 0 obj\n".$body."\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $max = max(array_keys($objects));

        $pdf .= "xref\n0 ".($max + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= $max; $i++) {
            $pdf .= isset($offsets[$i])
                ? sprintf("%010d 00000 n \n", $offsets[$i])
                : "0000000000 65535 f \n";
        }

        $pdf .= "trailer\n<< /Size ".($max + 1)." /Root 1 0 R /Info 8 0 R >>\n";
        $pdf .= "startxref\n".$xrefPos."\n%%EOF";

        return $pdf;
    }

    protected function imageObject(string $jpeg, int $w, int $h): string
    {
        return '<< /Type /XObject /Subtype /Image /Width '.$w.' /Height '.$h
            .' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length '.strlen($jpeg)
            .">>\nstream\n".$jpeg."\nendstream";
    }

    /**
     * Path kotak bersudut membulat untuk operator PDF.
     */
    protected function pdfRoundRect(float $x, float $y, float $w, float $h, float $r): string
    {
        $r = max(0.0, min($r, $h / 2, $w / 2));

        if ($r <= 0.01) {
            return sprintf('%.2F %.2F %.2F %.2F re', $x, $y, $w, $h);
        }

        // Konstanta Bezier untuk seperempat lingkaran.
        $k = $r * 0.5523;

        $x2 = $x + $w;
        $y2 = $y + $h;

        return implode(' ', [
            sprintf('%.2F %.2F m', $x + $r, $y),
            sprintf('%.2F %.2F l', $x2 - $r, $y),
            sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', $x2 - $r + $k, $y, $x2, $y + $r - $k, $x2, $y + $r),
            sprintf('%.2F %.2F l', $x2, $y2 - $r),
            sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', $x2, $y2 - $r + $k, $x2 - $r + $k, $y2, $x2 - $r, $y2),
            sprintf('%.2F %.2F l', $x + $r, $y2),
            sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', $x + $r - $k, $y2, $x, $y2 - $r + $k, $x, $y2 - $r),
            sprintf('%.2F %.2F l', $x, $y + $r),
            sprintf('%.2F %.2F %.2F %.2F %.2F %.2F c', $x, $y + $r - $k, $x + $r - $k, $y, $x + $r, $y),
            'h',
        ]);
    }

    protected function pngToJpeg(string $png): string
    {
        $img = imagecreatefromstring($png);

        if (! $img) {
            // 1x1 putih
            $img = imagecreatetruecolor(1, 1);
            imagefilledrectangle($img, 0, 0, 1, 1, imagecolorallocate($img, 255, 255, 255));
        }

        // JPEG tidak mendukung transparansi: tempel di atas latar putih
        // supaya sudut membulat tidak menjadi hitam.
        $w = imagesx($img);
        $h = imagesy($img);

        $flat = imagecreatetruecolor($w, $h);
        imagefilledrectangle($flat, 0, 0, $w, $h, imagecolorallocate($flat, 255, 255, 255));
        imagealphablending($flat, true);
        imagecopy($flat, $img, 0, 0, 0, 0, $w, $h);
        imagedestroy($img);

        ob_start();
        imagejpeg($flat, null, 92);
        $out = ob_get_clean();
        imagedestroy($flat);

        return $out;
    }

    /**
     * @return array{0:int,1:int}
     */
    protected function jpegSize(string $jpeg): array
    {
        $info = @getimagesizefromstring($jpeg);

        return $info ? [(int) $info[0], (int) $info[1]] : [1, 1];
    }

    protected function pdfEscape(string $text): string
    {
        $text = str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $text);

        // PDF Helvetica WinAnsi tidak mendukung semua unicode; ganti yang tidak aman.
        return preg_replace('/[^\x20-\x7E]/', '-', $text) ?? '';
    }

    // ------------------------------------------------------------------
    // Util
    // ------------------------------------------------------------------

    protected function toPng(\GdImage $img): string
    {
        ob_start();
        imagepng($img, null, 6);
        $out = ob_get_clean();
        imagedestroy($img);

        return $out;
    }

    protected function fontPath(): ?string
    {
        $candidates = [
            public_path('assets/fonts/Inter-Bold.ttf'),
            public_path('assets/fonts/DejaVuSans-Bold.ttf'),
            'C:/Windows/Fonts/arialbd.ttf',
            'C:/Windows/Fonts/arial.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    protected function textWidth(string $text, ?string $font, int $size): int
    {
        if (! $font) {
            return strlen($text) * (int) imagefontwidth(5);
        }

        $box = @imagettfbbox($size, 0, $font, $text);

        if (! $box) {
            return 0;
        }

        return (int) abs($box[2] - $box[0]);
    }

    protected function text($img, int $x, int $y, string $text, int $color, int $size, ?string $font): void
    {
        if ($font) {
            imagettftext($img, $size, 0, $x, $y, $color, $font, $text);

            return;
        }

        imagestring($img, 5, $x, $y - 14, $text, $color);
    }

    protected function upper(string $text): string
    {
        return function_exists('mb_strtoupper') ? mb_strtoupper($text, 'UTF-8') : strtoupper($text);
    }
}
