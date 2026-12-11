<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\MemberDocument;
use App\Services\MemberDocumentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

/**
 * Dokumen keanggotaan di sisi member:
 *  - Halaman tanda tangan surat pernyataan (sekali saja)
 *  - Daftar lampiran per transaksi
 *  - Download PDF (digenerate on-the-fly, tidak disimpan)
 */
class DocumentController extends Controller
{
    public function __construct(private readonly MemberDocumentService $documents) {}

    /**
     * Halaman dokumen: status kelengkapan + daftar lampiran.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $documents = MemberDocument::query()
            ->where('user_id', $user->id)
            ->orderByDesc('sequence')
            ->get();

        return view('member.documents', [
            'user' => $user,
            'documents' => $documents,
            'hasSignature' => $user->hasSignature(),
            'hasPhoto' => $user->hasMemberPhoto(),
            'missing' => $user->missingDocuments(),
        ]);
    }

    /**
     * Halaman tanda tangan digital.
     */
    public function signature(Request $request): View
    {
        $user = $request->user();

        return view('member.signature', [
            'user' => $user,
            'hasSignature' => $user->hasSignature(),
            'signedAt' => $user->signature_signed_at,
        ]);
    }

    /**
     * Simpan tanda tangan (data URL PNG dari canvas).
     */
    public function storeSignature(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'signature' => ['required', 'string'],
        ], [
            'signature.required' => 'Tanda tangan wajib diisi.',
        ]);

        $raw = (string) $data['signature'];

        if (! preg_match('/^data:image\/(png|jpeg);base64,/', $raw, $m)) {
            return back()->with('error', 'Format tanda tangan tidak dikenali.');
        }

        $binary = base64_decode(substr($raw, strlen($m[0])), true);

        if ($binary === false || strlen($binary) < 500) {
            return back()->with('error', 'Tanda tangan kosong. Silakan coret di area yang disediakan.');
        }

        $dir = 'signatures';
        $filename = $dir.'/user-'.$user->id.'-'.now('Asia/Jakarta')->format('YmdHis').'.png';

        Storage::disk('public')->put($filename, $binary);

        // Hapus tanda tangan lama kalau ada.
        if ($user->signature_path && Storage::disk('public')->exists($user->signature_path)) {
            Storage::disk('public')->delete($user->signature_path);
        }

        $user->update([
            'signature_path' => $filename,
            'signature_url' => url('storage/'.$filename),
            'signature_signed_at' => now('Asia/Jakarta'),
        ]);

        $this->syncCompletion($user);

        return redirect()
            ->route('member.documents')
            ->with('status', 'Tanda tangan tersimpan. Kamu tidak perlu tanda tangan lagi untuk transaksi berikutnya.');
    }

    /**
     * Download PDF dokumen (surat pernyataan + lampiran transaksi).
     */
    public function download(Request $request, MemberDocument $document): Response
    {
        abort_unless((int) $document->user_id === (int) $request->user()->id, 403);

        $user = $request->user();

        abort_unless($user->hasSignature(), 403, 'Tanda tangan surat pernyataan belum lengkap.');

        $pdf = $this->documents->pdf($user, $document);

        $filename = 'surat-pernyataan-aqwa-'
            .preg_replace('/[^A-Za-z0-9]/', '', (string) $document->member_code_label)
            .'-'.$document->document_number.'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Pratinjau PDF di browser (inline).
     */
    public function preview(Request $request, MemberDocument $document): Response
    {
        abort_unless((int) $document->user_id === (int) $request->user()->id, 403);

        $user = $request->user();

        abort_unless($user->hasSignature(), 403, 'Tanda tangan surat pernyataan belum lengkap.');

        $pdf = $this->documents->pdf($user, $document);

        return $pdf->stream('surat-pernyataan-aqwa.pdf');
    }

    /**
     * Tandai dokumen lengkap kalau tanda tangan + foto sudah ada.
     */
    protected function syncCompletion(\App\Models\User $user): void
    {
        if ($user->hasCompleteDocuments() && $user->documents_completed_at === null) {
            $user->update(['documents_completed_at' => now('Asia/Jakarta')]);
        }
    }
}
