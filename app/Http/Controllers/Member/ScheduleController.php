<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\GymClosure;
use App\Services\OperatingHoursService;
use App\Services\ScheduleCalendarService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Kalender jadwal latihan member.
 *
 * Menampilkan hari mana saja yang boleh dipakai latihan selama masa
 * membership berjalan, sesuai jadwal ganjil/genap per gender, plus
 * tanggal gym tutup (libur / maintenance).
 */
class ScheduleController extends Controller
{
    public function __construct(
        protected ScheduleCalendarService $calendar,
        protected OperatingHoursService $hours,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $month = (string) $request->query('bulan', '');

        if ($month !== '' && ! preg_match('/^\d{4}-\d{2}$/', $month)) {
            $month = '';
        }

        $calendar = $this->calendar->month($user, $month ?: null);

        // Jam operasional per hari (0 = Senin ... 6 = Minggu) untuk keterangan.
        $hoursByDay = [];

        for ($i = 0; $i < 7; $i++) {
            $date = now('Asia/Jakarta')->startOfWeek(\Carbon\Carbon::MONDAY)->addDays($i);
            $info = $this->hours->forDate($date);

            $hoursByDay[] = [
                'day' => $i,
                'label' => $date->copy()->locale('id')->translatedFormat('l'),
                'open' => $info['open']?->format('H:i'),
                'close' => $info['close']?->format('H:i'),
            ];
        }

        // Penutupan terdekat (hari ini dan seterusnya) untuk daftar ringkas.
        $upcomingClosures = GymClosure::query()
            ->active()
            ->whereDate('end_date', '>=', now('Asia/Jakarta')->toDateString())
            ->orderBy('start_date')
            ->orderBy('start_time')
            ->limit(5)
            ->get();

        return view('member.schedule', [
            'calendar' => $calendar,
            'hoursByDay' => $hoursByDay,
            'upcomingClosures' => $upcomingClosures,
            'user' => $user,
        ]);
    }
}
