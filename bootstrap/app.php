<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'tripay/callback',
        ]);

        // Gerbang kelengkapan data member: dipakai di grup route member.
        $middleware->alias([
            'member.complete' => \App\Http\Middleware\EnsureMemberProfileComplete::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Jaring pengaman: jangan pernah tampilkan halaman debug Laravel ke
        // pengguna. Semua kegagalan database, data hilang, atau pelanggaran
        // unique index dikembalikan sebagai pesan yang bisa dibaca.
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            // Validasi & autentikasi sudah punya penanganan sendiri.
            if ($e instanceof \Illuminate\Validation\ValidationException
                || $e instanceof \Illuminate\Auth\AuthenticationException
                || $e instanceof \Illuminate\Auth\Access\AuthorizationException
                || $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                return null;
            }

            $message = match (true) {
                $e instanceof \Illuminate\Database\QueryException => (function () use ($e): string {
                    $sqlState = $e->errorInfo[0] ?? null;
                    $driverCode = $e->errorInfo[1] ?? null;

                    // 23000 / 1062 = pelanggaran unique index.
                    if ($sqlState === '23000' || $driverCode === 1062) {
                        return 'Data ini sudah terdaftar. Gunakan data lain atau masuk dengan akun yang sudah ada.';
                    }

                    // 22001 = nilai terlalu panjang untuk kolom.
                    if ($sqlState === '22001' || $driverCode === 1406) {
                        return 'Ada isian yang terlalu panjang. Mohon dipersingkat.';
                    }

                    // 23000 / 1452 = foreign key tidak ditemukan.
                    if ($driverCode === 1452) {
                        return 'Data terkait tidak ditemukan. Muat ulang halaman lalu coba lagi.';
                    }

                    return 'Terjadi kesalahan saat menyimpan data. Silakan coba lagi.';
                })(),
                $e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException => 'Data yang kamu cari tidak ditemukan.',
                default => null,
            };

            if ($message === null) {
                return null;
            }

            report($e);

            return back()->withInput()->with('error', $message);
        });
    })->create();
