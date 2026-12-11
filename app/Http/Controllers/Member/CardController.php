<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CardArtworkService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CardController extends Controller
{
    public function __construct(private readonly CardArtworkService $artwork) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $membership = $user->activeMembership()->with('plan')->first();
        $latest = $membership ?: $user->latestMembership();

        $visitPasses = Order::query()
            ->where('user_id', $user->id)
            ->where('status', 'paid')
            ->whereNotNull('visit_date')
            ->whereHas('plan', fn ($q) => $q->where('type', 'visit'))
            ->orderByDesc('visit_date')
            ->limit(5)
            ->get();

        return view('member.card', [
            'user' => $user,
            'membership' => $membership,
            'latestMembership' => $latest,
            'visitPasses' => $visitPasses,
        ]);
    }

    /**
     * Unduh kartu member sebagai PNG — hasilnya sama persis dengan
     * kartu yang tampil di layar (artwork asli + QR + nomor member).
     */
    public function download(Request $request): Response
    {
        $membership = $this->membershipFor($request);

        $png = $this->artwork->frontPng($membership);

        return $this->pngResponse($png, 'kartu-aqwa-'.$this->slug($membership->member_code).'.png');
    }

    /**
     * Unduh sisi belakang kartu.
     */
    public function downloadBack(Request $request): Response
    {
        $membership = $this->membershipFor($request);

        return $this->pngResponse(
            $this->artwork->backPng(),
            'kartu-aqwa-'.$this->slug($membership->member_code).'-belakang.png'
        );
    }

    /**
     * Cetak kartu: PDF satu halaman berisi sisi depan dan belakang.
     */
    public function print(Request $request): Response
    {
        $membership = $this->membershipFor($request);

        $pdf = $this->artwork->cardPdf($membership);

        return $this->pdfResponse($pdf, 'kartu-aqwa-'.$this->slug($membership->member_code).'.pdf');
    }

    /**
     * Unduh tiket visit sebagai PNG.
     */
    public function downloadVisit(Request $request, Order $order): Response
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        abort_unless($order->plan?->is_visit, 404);

        $png = $this->artwork->visitPng($order, $request->user()->name);

        return $this->pngResponse($png, 'tiket-visit-'.$this->slug($order->reference).'.png');
    }

    /**
     * Cetak tiket visit sebagai PDF.
     */
    public function printVisit(Request $request, Order $order): Response
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        abort_unless($order->plan?->is_visit, 404);

        $pdf = $this->artwork->visitPdf($order, $request->user()->name);

        return $this->pdfResponse($pdf, 'tiket-visit-'.$this->slug($order->reference).'.pdf');
    }

    protected function membershipFor(Request $request)
    {
        $user = $request->user();
        $membership = $user->activeMembership()->with('plan')->first()
            ?? $user->latestMembership();

        abort_unless($membership, 404, 'Belum ada kartu member untuk diunduh.');

        return $membership;
    }

    protected function pngResponse(string $png, string $filename): Response
    {
        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    protected function pdfResponse(string $pdf, string $filename): Response
    {
        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    protected function slug(string $value): string
    {
        return preg_replace('/[^A-Za-z0-9]/', '', $value) ?: 'aqwa';
    }
}
