<?php

namespace App\Services;

use App\Models\MemberDocument;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

/**
 * Generate dokumen keanggotaan AQWA (PDF) secara on-the-fly.
 *
 * Tidak ada file PDF yang disimpan — hanya data di aq_member_documents.
 * Setiap permintaan download akan digenerate ulang dari data tersebut.
 *
 * Struktur dokumen:
 *   Halaman 1..n : Surat Pernyataan Keanggotaan, Tata Tertib, dan Kesadaran Risiko
 *                  (ditandatangani sekali, dipakai selamanya)
 *   Halaman akhir: Lampiran per transaksi (paket, periode, nominal, titimangsa)
 */
class MemberDocumentService
{
    public function now(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    /**
     * Generate PDF dokumen keanggotaan untuk satu transaksi.
     */
    public function pdf(User $user, MemberDocument $document): \Barryvdh\DomPDF\PDF
    {
        $data = $this->viewData($user, $document);

        $pdf = Pdf::loadView('documents.member-statement', $data)
            ->setPaper('a4', 'portrait')
            ->setOption('isRemoteEnabled', true)
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('defaultFont', 'Cambria')
            ->setOption('chroot', public_path());

        // Daftarkan font Cambria supaya hasilnya sama dengan dokumen asli.
        // dompdf menyimpan cache font di storage/fonts, jadi file font
        // harus berada di direktori yang sama.
        $fontDir = storage_path('fonts');

        if (! is_dir($fontDir)) {
            @mkdir($fontDir, 0755, true);
        }

        $sourceDir = public_path('assets/fonts');

        $fonts = [
            ['style' => 'normal', 'weight' => 'normal', 'file' => 'cambria-regular.ttf'],
            ['style' => 'normal', 'weight' => 'bold', 'file' => 'cambria-bold.ttf'],
            ['style' => 'italic', 'weight' => 'normal', 'file' => 'cambria-italic.ttf'],
        ];

        foreach ($fonts as $font) {
            $target = $fontDir.'/'.$font['file'];

            if (! is_file($target) && is_file($sourceDir.'/'.$font['file'])) {
                @copy($sourceDir.'/'.$font['file'], $target);
            }

            if (! is_file($target)) {
                continue;
            }

            $pdf->getDomPDF()->getFontMetrics()->registerFont(
                [
                    'family' => 'Cambria',
                    'style' => $font['style'],
                    'weight' => $font['weight'],
                    'file' => $target,
                ],
                $fontDir
            );
        }

        return $pdf;
    }

    /**
     * Data untuk view dokumen.
     *
     * @return array<string, mixed>
     */
    public function viewData(User $user, MemberDocument $document): array
    {
        $signatureDataUri = $this->imageDataUri($user->signature_path, $user->signature_url);
        $photoDataUri = $this->imageDataUri($user->member_photo_path, $user->member_photo_url);
        $letterhead = $this->imageDataUri('assets/img/letterhead-aqwa.jpg')
            ?? $this->imageDataUri('assets/img/letterhead-aqwa.png');
        $letterheadLampiran = $this->imageDataUri('assets/img/letterhead-lampiran.jpg')
            ?? $this->imageDataUri('assets/img/letterhead-lampiran.png');

        return [
            'user' => $user,
            'document' => $document,
            'memberCode' => $document->member_code_label,
            'signature' => $signatureDataUri,
            'photo' => $photoDataUri,
            'letterhead' => $letterhead,
            'letterheadLampiran' => $letterheadLampiran,
            'issuedDate' => $document->issued_date ?? $this->now(),
            'issuedDateLabel' => ($document->issued_date ?? $this->now())->locale('id')->translatedFormat('j F Y'),
            'documentNumber' => $document->document_number,
            'isVisit' => $document->is_visit,
            'periodLabel' => $document->period_label,
            'planName' => $document->plan_name,
            'amount' => $document->amount,
            'amountLabel' => $document->amount !== null
                ? 'Rp '.number_format((int) $document->amount, 0, ',', '.')
                : '—',
            'emergencyLabel' => trim(
                ($user->emergency_name ?? '—')
                .($user->emergency_relation ? ' ('.$user->emergency_relation.')' : '')
            ),
            'generatedAt' => $this->now(),
            'fontRegular' => $this->fontDataUri('cambria-regular.ttf'),
            'fontBold' => $this->fontDataUri('cambria-bold.ttf'),
            'fontItalic' => $this->fontDataUri('cambria-italic.ttf'),
        ];
    }

    /**
     * Data URI untuk file font di public/assets/fonts.
     */
    protected function fontDataUri(string $file): string
    {
        $path = public_path('assets/fonts/'.$file);

        if (! is_file($path)) {
            return '';
        }

        return 'data:font/truetype;base64,'.base64_encode((string) file_get_contents($path));
    }

    /**
     * Ubah file gambar menjadi data URI supaya bisa ditanam di PDF.
     *
     * Memakai SharedImage: cari file lokal dulu, lalu URL tersimpan,
     * lalu URL publik project lain.
     */
    public function imageDataUri(?string $path, ?string $url = null): ?string
    {
        if (! $path && ! $url) {
            return null;
        }

        return \App\Support\SharedImage::dataUri(
            $path,
            $url,
            (string) config('aqwa.public_url')
        );
    }

    /**
     * Buat arsip lampiran untuk sebuah order yang sudah lunas.
     *
     * Dipanggil saat admin memverifikasi pembayaran.
     */
    public function recordForOrder(\App\Models\Order $order, ?\Carbon\Carbon $issuedDate = null): MemberDocument
    {
        $user = $order->user;
        $plan = $order->plan;
        $issuedDate = ($issuedDate ?? $this->now())->copy()->startOfDay();

        // Satu order hanya boleh punya satu dokumen. Tanpa ini, verifikasi
        // ulang (mis. setelah pembayaran bertahap) membuat dokumen ganda.
        $existing = MemberDocument::query()->where('order_id', $order->id)->first();

        if ($existing) {
            return $existing;
        }

        $membership = \App\Models\Membership::query()
            ->where('order_id', $order->id)
            ->first();

        $isVisit = (bool) $plan?->is_visit;

        // Nomor member: permanen dari user, atau "NON MEMBERSHIP" untuk visit pertama.
        $memberCode = $user?->permanentMemberCode();

        if ($isVisit && ! $memberCode) {
            $memberCode = null;
        }

        // Urutan dokumen per user.
        $sequence = (int) MemberDocument::query()
            ->where('user_id', $order->user_id)
            ->max('sequence') + 1;

        return MemberDocument::create([
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'membership_id' => $membership?->id,
            'type' => $isVisit ? 'visit' : 'membership',
            'member_code_snapshot' => $memberCode,
            'plan_name' => $plan?->name,
            'period_start' => $isVisit ? $order->visit_date : $membership?->starts_at,
            'period_end' => $isVisit ? $order->visit_date : $membership?->ends_at,
            'amount' => (int) ($order->paid_amount ?? $order->total),
            'issued_date' => $issuedDate->toDateString(),
            'sequence' => $sequence,
        ]);
    }
}
