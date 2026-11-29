<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Service\DashboardService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    /** home dashboard */
    public function index()
    {
        $customers = Customer::whereYear('tanggal_registrasi', date('Y'))->get();
        $bulan = [
            'January',
            'February',
            'March',
            'April',
            'May',
            'June',
            'July',
            'August',
            'September',
            'October',
            'November',
            'December'
        ];

        $dataCustomers = $customers->groupBy(function ($item) {
            return Carbon::parse($item->tanggal_registrasi)->format('F');
        })->map->count();
        $nilaiCustomer = collect($bulan)->map(fn($b) => $dataCustomers[$b] ?? 0)->values();
        $daftarTahun = DashboardService::daftarTahun();

        return view('dashboard.home', compact('bulan', 'customers', 'nilaiCustomer', 'daftarTahun'));
    }

    /** data chart transaksi selesai per hari (filter per bulan / per tahun) */
    public function chartTransaksi(Request $request)
    {
        $validated = $request->validate([
            'mode'  => ['required', Rule::in(['bulan', 'tahun'])],
            'tahun' => ['required', 'integer', 'between:2000,2100'],
            'bulan' => ['required_if:mode,bulan', 'nullable', 'integer', 'between:1,12'],
        ]);

        $tahun = (int) $validated['tahun'];

        if ($validated['mode'] === 'bulan') {
            $start = Carbon::create($tahun, (int) $validated['bulan'], 1)->startOfDay();
            $end   = $start->copy()->endOfMonth();
        } else {
            $start = Carbon::create($tahun, 1, 1)->startOfDay();
            $end   = $start->copy()->endOfYear();
        }

        return response()->json(DashboardService::transaksiSelesaiHarian($start, $end));
    }
    /** profile user */
    public function userProfile()
    {
        return view('dashboard.profile');
    }

    /** teacher dashboard */
    public function teacherDashboardIndex()
    {
        return view('dashboard.teacher_dashboard');
    }

    /** student dashboard */
    public function studentDashboardIndex()
    {
        return view('dashboard.student_dashboard');
    }
}
