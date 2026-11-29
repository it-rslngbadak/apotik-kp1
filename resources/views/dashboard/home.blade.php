@extends('layouts.master')
@section('content')
    {{-- message --}}
    {!! Toastr::message() !!}
    <style>
        .trx-filter {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 12px;
            margin-bottom: 16px;
        }

        .trx-filter .trx-filter-title {
            margin: 0 auto 0 0;
        }

        .trx-filter label {
            display: block;
            font-size: 13px;
            color: #6c757d;
            margin-bottom: 4px;
        }

        .trx-filter .form-select {
            min-width: 150px;
            height: 40px;
        }

        .trx-section {
            transition: opacity .2s ease;
        }

        .trx-section.is-loading {
            opacity: .5;
            pointer-events: none;
        }

        .trx-stat-label {
            font-size: 14px;
            color: #6c757d;
            margin-bottom: 6px;
        }

        .trx-stat-value {
            font-size: 24px;
            font-weight: 600;
            color: #212529;
            margin-bottom: 2px;
        }

        .trx-stat-sub {
            font-size: 13px;
            color: #6c757d;
            min-height: 20px;
        }

        .trx-tooltip {
            padding: 8px 12px;
            font-size: 13px;
            line-height: 1.5;
        }

        .trx-tooltip-tanggal {
            color: #6c757d;
        }

        .trx-tooltip-utama {
            font-weight: 600;
            color: #212529;
            font-size: 14px;
        }

        .trx-tooltip-kedua {
            color: #6c757d;
        }

        .trx-key {
            display: inline-block;
            width: 12px;
            height: 2px;
            background: #3d5ee1;
            vertical-align: middle;
            margin-right: 6px;
        }

        .trx-tabel {
            max-height: 320px;
            overflow-y: auto;
        }

        .trx-tabel td,
        .trx-tabel th {
            font-variant-numeric: tabular-nums;
        }
    </style>
    <div class="page-wrapper">
        <div class="content container-fluid">
            <div class="page-header">
                <div class="row">
                    <div class="col-sm-12">
                        <div class="page-sub-header">
                            <h3 class="page-title">Welcome {{ Session::get('name') }}!</h3>
                            <ul class="breadcrumb">
                                <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                                <li class="breadcrumb-item active">{{ Session::get('name') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-xl-3 col-sm-6 col-12 d-flex">
                    <div class="card bg-comman w-100">
                        <div class="card-body">
                            <div class="db-widgets d-flex justify-content-between align-items-center">
                                <div class="db-info">
                                    <h6>Customer</h6>
                                    <h3>{{ $customers->count() }}</h3>
                                </div>
                                <div class="db-icon">
                                    <img src="{{ URL::to('assets/img/icons/student-icon-01.svg') }}" alt="Dashboard Icon">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ================= TRANSAKSI SELESAI PER HARI ================= --}}
            <div class="trx-filter">
                <h4 class="trx-filter-title">Transaksi Selesai per Hari</h4>
                <div>
                    <label for="trx-mode">Periode</label>
                    <select id="trx-mode" class="form-select">
                        <option value="bulan" selected>Per bulan</option>
                        <option value="tahun">Per tahun</option>
                    </select>
                </div>
                <div id="trx-bulan-wrap">
                    <label for="trx-bulan">Bulan</label>
                    <select id="trx-bulan" class="form-select">
                        @foreach (range(1, 12) as $b)
                            <option value="{{ $b }}" @selected($b === (int) date('n'))>
                                {{ \Carbon\Carbon::create(null, $b, 1)->translatedFormat('F') }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="trx-tahun">Tahun</label>
                    <select id="trx-tahun" class="form-select">
                        @foreach ($daftarTahun as $t)
                            <option value="{{ $t }}" @selected($t === (int) date('Y'))>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="trx-metrik">Tampilkan</label>
                    <select id="trx-metrik" class="form-select">
                        <option value="jumlah" selected>Jumlah transaksi</option>
                        <option value="total">Total pendapatan (Rp)</option>
                    </select>
                </div>
            </div>

            <div id="trx-section" class="trx-section">
                <div class="row">
                    <div class="col-xl-4 col-sm-6 col-12 d-flex">
                        <div class="card bg-comman w-100">
                            <div class="card-body">
                                <div class="trx-stat-label">Transaksi selesai</div>
                                <div class="trx-stat-value" id="trx-jumlah">-</div>
                                <div class="trx-stat-sub" id="trx-periode-1"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4 col-sm-6 col-12 d-flex">
                        <div class="card bg-comman w-100">
                            <div class="card-body">
                                <div class="trx-stat-label">Total pendapatan</div>
                                <div class="trx-stat-value" id="trx-total">-</div>
                                <div class="trx-stat-sub" id="trx-periode-2"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-4 col-sm-12 col-12 d-flex">
                        <div class="card bg-comman w-100">
                            <div class="card-body">
                                <div class="trx-stat-label">Hari tersibuk</div>
                                <div class="trx-stat-value" id="trx-puncak">-</div>
                                <div class="trx-stat-sub" id="trx-puncak-tgl"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <div class="card card-chart">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="card-title mb-0" id="trx-judul">Transaksi selesai</h5>
                                    <small class="text-muted" id="trx-periode-label"></small>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="trx-toggle-tabel"
                                    aria-expanded="false" aria-controls="trx-tabel-wrap">
                                    Lihat tabel
                                </button>
                            </div>
                            <div class="card-body">
                                <div id="chart-transaksi" role="img" aria-label="Grafik transaksi selesai per hari">
                                </div>
                                <div id="trx-tabel-wrap" class="trx-tabel mt-3" hidden>
                                    <table class="table table-sm table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>Tanggal</th>
                                                <th class="text-end">Jumlah transaksi</th>
                                                <th class="text-end">Total pendapatan</th>
                                            </tr>
                                        </thead>
                                        <tbody id="trx-tabel-body"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
@section('script')
    <script>
        var customer = {
            chart: {
                type: 'bar',
                height: 350
            },
            series: [{
                name: 'Customer',
                data: @json($nilaiCustomer) // [0, 0, 5, 10, ...] per bulan
            }, ],
            xaxis: {
                categories: @json($bulan) // ['January', 'February', ...]
            },
            colors: ['#0dcaf0', '#0d6efd'], // biru info & biru primary
            plotOptions: {
                bar: {
                    borderRadius: 4,
                    columnWidth: '60%',
                }
            },
            dataLabels: {
                enabled: false
            },
            legend: {
                position: 'top'
            }
        }
    </script>

    {{-- chart transaksi selesai per hari --}}
    <script>
        (function() {
            const URL_DATA = "{{ route('home.chart-transaksi') }}";
            const WARNA = '#3d5ee1';
            const LEBAR_BAR_MAKS = 24; // px

            const fmtAngka = new Intl.NumberFormat('id-ID');
            const fmtRupiah = new Intl.NumberFormat('id-ID', {
                style: 'currency',
                currency: 'IDR',
                maximumFractionDigits: 0
            });
            const fmtRingkas = new Intl.NumberFormat('id-ID', {
                notation: 'compact',
                maximumFractionDigits: 1
            });
            const fmtTanggal = new Intl.DateTimeFormat('id-ID', {
                weekday: 'long',
                day: 'numeric',
                month: 'short',
                year: 'numeric'
            });
            const fmtBulan = new Intl.DateTimeFormat('id-ID', {
                month: 'long',
                year: 'numeric'
            });

            const LOCALE_ID = {
                name: 'id',
                options: {
                    months: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September',
                        'Oktober', 'November', 'Desember'
                    ],
                    shortMonths: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov',
                        'Des'],
                    days: ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'],
                    shortDays: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
                    toolbar: {
                        selectionZoom: 'Perbesar area',
                        zoomIn: 'Perbesar',
                        zoomOut: 'Perkecil',
                        pan: 'Geser',
                        reset: 'Atur ulang'
                    }
                }
            };

            let chart = null;
            let hasil = null;

            // 'YYYY-MM-DD' -> Date lokal (tanpa geser zona waktu)
            function keTanggal(s) {
                const [y, m, d] = s.split('-').map(Number);
                return new Date(y, m - 1, d);
            }

            function keUtc(s) {
                const [y, m, d] = s.split('-').map(Number);
                return Date.UTC(y, m - 1, d);
            }

            function labelPeriode(mode, tahun, bulan) {
                if (mode === 'bulan') {
                    const teks = fmtBulan.format(new Date(tahun, bulan - 1, 1));
                    return teks.charAt(0).toUpperCase() + teks.slice(1);
                }
                return 'Tahun ' + tahun;
            }

            function isiTooltip(d, metrik) {
                if (!d) return '';
                const jumlah = fmtAngka.format(d.jumlah) + ' transaksi';
                const total = fmtRupiah.format(d.total);
                const utama = metrik === 'total' ? total : jumlah;
                const kedua = metrik === 'total' ? jumlah : total;

                return '<div class="trx-tooltip">' +
                    '<div class="trx-tooltip-tanggal">' + fmtTanggal.format(keTanggal(d.tanggal)) + '</div>' +
                    '<div class="trx-tooltip-utama"><span class="trx-key"></span>' + utama + '</div>' +
                    '<div class="trx-tooltip-kedua">' + kedua + '</div>' +
                    '</div>';
            }

            function buatOpsi(mode, metrik, data) {
                const nilai = data.map(d => metrik === 'total' ? d.total : d.jumlah);
                const maks = Math.max(0, ...nilai);
                const namaSeri = metrik === 'total' ? 'Total pendapatan' : 'Transaksi selesai';

                const yaxis = {
                    min: 0,
                    forceNiceScale: true,
                    labels: {
                        formatter: v => metrik === 'total' ?
                            'Rp ' + fmtRingkas.format(v) : fmtAngka.format(Math.round(v))
                    }
                };
                // hindari tick desimal / dobel untuk jumlah kecil
                if (maks === 0) {
                    yaxis.max = metrik === 'total' ? 100000 : 5;
                    yaxis.tickAmount = 5;
                } else if (metrik === 'jumlah' && maks < 5) {
                    yaxis.max = maks;
                    yaxis.tickAmount = maks;
                }

                const opsi = {
                    chart: {
                        height: 350,
                        fontFamily: 'inherit',
                        animations: {
                            enabled: false
                        },
                        locales: [LOCALE_ID],
                        defaultLocale: 'id',
                        toolbar: {
                            show: mode === 'tahun',
                            tools: {
                                download: false,
                                selection: false,
                                zoom: true,
                                zoomin: true,
                                zoomout: true,
                                pan: false,
                                reset: true
                            }
                        },
                        zoom: {
                            enabled: mode === 'tahun'
                        }
                    },
                    colors: [WARNA],
                    dataLabels: {
                        enabled: false
                    },
                    legend: {
                        show: false
                    },
                    grid: {
                        borderColor: '#e9ecef',
                        strokeDashArray: 0,
                        xaxis: {
                            lines: {
                                show: false
                            }
                        }
                    },
                    yaxis: yaxis,
                    tooltip: {
                        custom: ({
                            dataPointIndex
                        }) => isiTooltip(data[dataPointIndex], metrik)
                    }
                };

                if (mode === 'bulan') {
                    // batasi tebal bar maks 24px sesuai lebar kontainer
                    const lebarArea = Math.max(document.querySelector('#chart-transaksi').clientWidth - 80, 200);
                    const persen = Math.min(60, Math.floor(LEBAR_BAR_MAKS / (lebarArea / data.length) * 100));

                    opsi.chart.type = 'bar';
                    opsi.series = [{
                        name: namaSeri,
                        data: nilai
                    }];
                    opsi.xaxis = {
                        categories: data.map(d => String(Number(d.tanggal.slice(8)))),
                        title: {
                            text: 'Tanggal'
                        },
                        axisTicks: {
                            show: false
                        },
                        tooltip: {
                            enabled: false
                        }
                    };
                    opsi.plotOptions = {
                        bar: {
                            columnWidth: persen + '%',
                            endingShape: 'rounded',
                            borderRadius: 4
                        }
                    };
                } else {
                    opsi.chart.type = 'area';
                    opsi.series = [{
                        name: namaSeri,
                        data: data.map((d, i) => [keUtc(d.tanggal), nilai[i]])
                    }];
                    opsi.xaxis = {
                        type: 'datetime',
                        labels: {
                            datetimeUTC: true,
                            format: 'MMM'
                        },
                        tooltip: {
                            enabled: false
                        }
                    };
                    opsi.stroke = {
                        width: 2,
                        curve: 'straight',
                        lineCap: 'round'
                    };
                    opsi.fill = {
                        type: 'solid',
                        opacity: 0.1
                    };
                    opsi.markers = {
                        size: 0,
                        strokeColors: '#fff',
                        strokeWidth: 2,
                        hover: {
                            size: 5
                        }
                    };
                }

                return opsi;
            }

            function isiRingkasan(r, periode) {
                $('#trx-jumlah').text(fmtAngka.format(r.jumlah));
                $('#trx-total').text(fmtRupiah.format(r.total));
                $('#trx-periode-1, #trx-periode-2').text(periode);

                if (r.puncak) {
                    $('#trx-puncak').text(fmtAngka.format(r.puncak.jumlah) + ' transaksi');
                    $('#trx-puncak-tgl').text(fmtTanggal.format(keTanggal(r.puncak.tanggal)));
                } else {
                    $('#trx-puncak').text('-');
                    $('#trx-puncak-tgl').text('Belum ada transaksi');
                }
            }

            function isiTabel(data) {
                const tbody = document.getElementById('trx-tabel-body');
                tbody.replaceChildren();

                const baris = data.filter(d => d.jumlah > 0);
                if (!baris.length) {
                    const tr = tbody.insertRow();
                    const td = tr.insertCell();
                    td.colSpan = 3;
                    td.className = 'text-center text-muted';
                    td.textContent = 'Belum ada transaksi selesai pada periode ini.';
                    return;
                }

                baris.forEach(d => {
                    const tr = tbody.insertRow();
                    tr.insertCell().textContent = fmtTanggal.format(keTanggal(d.tanggal));
                    const c2 = tr.insertCell();
                    c2.className = 'text-end';
                    c2.textContent = fmtAngka.format(d.jumlah);
                    const c3 = tr.insertCell();
                    c3.className = 'text-end';
                    c3.textContent = fmtRupiah.format(d.total);
                });
            }

            function gambar() {
                if (!hasil) return;
                const metrik = $('#trx-metrik').val();

                $('#trx-judul').text(metrik === 'total' ? 'Total pendapatan' : 'Transaksi selesai');
                $('#trx-periode-label').text(hasil.periode + ' · status SELESAI');
                isiRingkasan(hasil.ringkasan, hasil.periode);
                isiTabel(hasil.data);

                if (chart) chart.destroy();
                chart = new ApexCharts(document.querySelector('#chart-transaksi'), buatOpsi(hasil.mode, metrik,
                    hasil.data));
                chart.render();
            }

            function muat() {
                const mode = $('#trx-mode').val();
                const tahun = Number($('#trx-tahun').val());
                const bulan = Number($('#trx-bulan').val());
                const params = {
                    mode: mode,
                    tahun: tahun
                };
                if (mode === 'bulan') params.bulan = bulan;

                $('#trx-section').addClass('is-loading');
                $.getJSON(URL_DATA, params)
                    .done(function(res) {
                        hasil = Object.assign({
                            mode: mode,
                            periode: labelPeriode(mode, tahun, bulan)
                        }, res);
                        gambar();
                    })
                    .fail(function(xhr) {
                        const pesan = (xhr.responseJSON && xhr.responseJSON.message) ||
                            'Gagal memuat data transaksi.';
                        if (window.toastr) toastr.error(pesan);
                    })
                    .always(function() {
                        $('#trx-section').removeClass('is-loading');
                    });
            }

            $(function() {
                $('#trx-mode').on('change', function() {
                    $('#trx-bulan-wrap').toggle(this.value === 'bulan');
                    muat();
                });
                $('#trx-bulan, #trx-tahun').on('change', muat);
                $('#trx-metrik').on('change', gambar);

                $('#trx-toggle-tabel').on('click', function() {
                    const wrap = document.getElementById('trx-tabel-wrap');
                    wrap.hidden = !wrap.hidden;
                    this.setAttribute('aria-expanded', String(!wrap.hidden));
                    this.textContent = wrap.hidden ? 'Lihat tabel' : 'Sembunyikan tabel';
                });

                muat();
            });
        })();
    </script>
@endsection
