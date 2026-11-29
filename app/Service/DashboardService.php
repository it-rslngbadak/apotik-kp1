<?php

namespace App\Service;

use App\Models\Customer;
use App\Models\TransaksiObat;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class DashboardService
{
    /**
     * Ringkasan transaksi customer berstatus SELESAI per hari dalam rentang tanggal.
     *
     * Total nominal mengikuti aturan Customer::total_biaya:
     * metode TUNAI dibulatkan ke atas per Rp 100, metode lain apa adanya.
     * Hari tanpa transaksi tetap dikembalikan dengan nilai 0.
     */
    public static function transaksiSelesaiHarian(Carbon $start, Carbon $end): array
    {
        $totalObatPerCustomer = TransaksiObat::query()
            ->selectRaw('customer_id, SUM(CAST(jumlah AS BIGINT) * harga_jual) AS total')
            ->groupBy('customer_id');

        $rows = Customer::query()
            ->leftJoinSub($totalObatPerCustomer, 't', 't.customer_id', '=', 'customers.id')
            ->where('customers.status', 'SELESAI')
            ->whereBetween('customers.tanggal_registrasi', [$start, $end])
            ->selectRaw('DATE(customers.tanggal_registrasi) AS tanggal')
            ->selectRaw('COUNT(*) AS jumlah')
            ->selectRaw("SUM(CASE WHEN customers.metode_bayar = 'TUNAI'
                THEN CEIL(COALESCE(t.total, 0) / 100.0) * 100
                ELSE COALESCE(t.total, 0) END) AS total")
            ->groupByRaw('DATE(customers.tanggal_registrasi)')
            ->toBase()
            ->get()
            ->keyBy(fn($row) => Carbon::parse($row->tanggal)->toDateString());

        $data = [];
        foreach (CarbonPeriod::create($start->copy()->startOfDay(), $end->copy()->startOfDay()) as $hari) {
            $tanggal = $hari->toDateString();
            $row = $rows->get($tanggal);

            $data[] = [
                'tanggal' => $tanggal,
                'jumlah'  => (int) ($row->jumlah ?? 0),
                'total'   => (int) round((float) ($row->total ?? 0)),
            ];
        }

        $harian = collect($data);
        $puncak = $harian->sortByDesc('jumlah')->first();

        return [
            'data'      => $data,
            'ringkasan' => [
                'jumlah' => $harian->sum('jumlah'),
                'total'  => $harian->sum('total'),
                'puncak' => ($puncak && $puncak['jumlah'] > 0) ? $puncak : null,
            ],
        ];
    }

    /**
     * Daftar tahun untuk filter: dari tahun transaksi customer pertama s/d tahun ini (terbaru dulu).
     */
    public static function daftarTahun(): array
    {
        $tahunIni = (int) date('Y');
        $pertama  = Customer::query()->toBase()->min('tanggal_registrasi');
        $tahunAwal = $pertama ? min((int) Carbon::parse($pertama)->year, $tahunIni) : $tahunIni;

        return range($tahunIni, $tahunAwal);
    }
}
