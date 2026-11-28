@extends('layouts.admin')

@section('title', 'Data Pendaftaran')
@section('page-title', 'Data Pendaftaran')
@section('page-subtitle', 'Kelola semua pendaftar SPMB Jati Sanan')

@push('styles')
<style>
    .quick-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: .375rem;
        padding: .625rem 1rem;
        font-size: .8125rem;
        font-weight: 600;
        color: #617064;
        border-bottom: 2px solid transparent;
        white-space: nowrap;
        transition: color .15s, border-color .15s;
    }
    .quick-tab-btn:hover:not(:disabled) { color: #0d4a36; }
    .quick-tab-btn.active {
        color: #0d4a36;
        border-bottom-color: #d8ae45;
    }
    .quick-tab-btn:disabled {
        opacity: 0.4;
        cursor: not-allowed;
        color: #a5b0a8;
    }
    .quick-tab-btn:disabled:hover { color: #a5b0a8; border-bottom-color: transparent; }

    /* Thumbnail foto siswa di tabel */
    .foto-thumb {
        height: 48px;
        width: 38px;
        object-fit: cover;
        border-radius: 6px;
        border: 1px solid #dce6d3;
        background: #f8faf5;
    }
    .foto-placeholder {
        height: 48px;
        width: 38px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        border: 1px dashed #d6dccf;
        background: #f8faf5;
        color: #d6dccf;
    }

    /* ============================================
       STYLING RADIO BUTTON BERBENTUK TOMBOL
       ============================================ */
    .radio-btn-group {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    .radio-btn-group input[type="radio"] {
        display: none;
    }
    .radio-btn-group label {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.5rem 1rem;
        font-size: 0.8125rem;
        font-weight: 600;
        border-radius: 0.5rem;
        border: 2px solid #d6dccf;
        background-color: #ffffff;
        color: #617064;
        cursor: pointer;
        transition: all 0.15s ease-in-out;
    }
    .radio-btn-group label:hover {
        background-color: #f4f8ee;
        border-color: #a5b0a8;
    }
    /* Warna Default (Hijau) */
    .radio-btn-group input[type="radio"]:checked + label {
        background-color: #e8f4df;
        border-color: #5d9f3f;
        color: #175b31;
        box-shadow: 0 2px 4px rgba(93, 159, 63, 0.2);
    }
    /* Varian Warna (Merah untuk Gagal/Tidak Lulus) */
    .radio-btn-group input[value="Perlu Perbaikan"]:checked + label,
    .radio-btn-group input[value="Tidak Lulus"]:checked + label {
        background-color: #fff0ea;
        border-color: #f2c1ae;
        color: #963d21;
    }
    /* Varian Warna (Kuning untuk Menunggu) */
    .radio-btn-group input[value="Menunggu Verifikasi"]:checked + label,
    .radio-btn-group input[value="Belum Dijadwalkan"]:checked + label,
    .radio-btn-group input[value="Menunggu Hasil"]:checked + label,
    .radio-btn-group input[value="Belum Dibuka"]:checked + label {
        background-color: #fff2ca;
        border-color: #f0e0a8;
        color: #805500;
    }
</style>
@endpush

@section('content')

{{-- ============================================ --}}
{{-- STATS CARDS + BREAKDOWN DEMOGRAFI --}}
{{-- ============================================ --}}
@php
    $bd = $stats['breakdown'];

    $cards = [
        [
            'label' => 'Total Pendaftar',
            'value' => $stats['total'],
            'color' => 'bg-[#edf1ec] text-[#42604c]',
            'icon'  => 'users',
            'smp'   => $bd['total']['smp'],
            'sma'   => $bd['total']['sma'],
        ],
        [
            'label' => 'Menunggu Verifikasi',
            'value' => $stats['menunggu_verifikasi'],
            'color' => 'bg-[#fff2ca] text-[#805500]',
            'icon'  => 'clock',
            'smp'   => $bd['verifikasi_menunggu']['smp'],
            'sma'   => $bd['verifikasi_menunggu']['sma'],
        ],
        [
            'label' => 'Terverifikasi',
            'value' => $stats['terverifikasi'],
            'color' => 'bg-[#e8f4df] text-[#175b31]',
            'icon'  => 'check-circle',
            'smp'   => $bd['verifikasi_terverifikasi']['smp'],
            'sma'   => $bd['verifikasi_terverifikasi']['sma'],
        ],
        [
            'label' => 'Lulus',
            'value' => $stats['lulus'],
            'color' => 'bg-[#e8f4df] text-[#175b31]',
            'icon'  => 'award',
            'smp'   => $bd['lulus']['smp'],
            'sma'   => $bd['lulus']['sma'],
        ],
    ];
@endphp

<div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 mb-5">
    @foreach ($cards as $c)
        <div class="rounded-xl border border-[#e1e9da] bg-white p-4 shadow-sm">
            <div class="flex items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $c['color'] }}">
                    <i data-lucide="{{ $c['icon'] }}" class="h-4 w-4"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs text-[#617064]">{{ $c['label'] }}</p>
                    <p class="text-lg font-bold text-[#0d4a36]">{{ $c['value'] }}</p>

                    <div class="mt-2 space-y-2">
                        {{-- KOTAK SMP --}}
                        <div class="rounded-lg border border-[#c5d9e8] bg-[#f4f8fc] px-2.5 py-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-[#1e4d75]">SMP</span>
                                <span class="text-[11px] font-bold text-[#0d4a36]">{{ $c['smp']['total'] }} orang</span>
                            </div>
                            <div class="mt-0.5 flex flex-wrap items-center gap-x-2 text-[10px] text-[#617064]">
                                <span>Laki-laki: <strong class="text-[#1e4d75]">{{ $c['smp']['laki'] }}</strong></span>
                                <span class="text-[#a5b0a8]">·</span>
                                <span>Perempuan: <strong class="text-[#963d21]">{{ $c['smp']['perempuan'] }}</strong></span>
                            </div>
                        </div>

                        {{-- KOTAK SMA --}}
                        <div class="rounded-lg border border-[#d6dccf] bg-[#f7f9f4] px-2.5 py-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-[#4b5347]">SMA</span>
                                <span class="text-[11px] font-bold text-[#0d4a36]">{{ $c['sma']['total'] }} orang</span>
                            </div>
                            <div class="mt-0.5 flex flex-wrap items-center gap-x-2 text-[10px] text-[#617064]">
                                <span>Laki-laki: <strong class="text-[#4b5347]">{{ $c['sma']['laki'] }}</strong></span>
                                <span class="text-[#a5b0a8]">·</span>
                                <span>Perempuan: <strong class="text-[#963d21]">{{ $c['sma']['perempuan'] }}</strong></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- Filter --}}
<form method="GET" action="{{ route('admin.pendaftaran.index') }}"
      class="rounded-2xl border border-[#e1e9da] bg-white p-4 sm:p-5 shadow-sm mb-5">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        <div class="sm:col-span-2">
            <label for="q" class="mb-1.5 block text-xs font-bold text-[#244535]">Cari</label>
            <input type="search" name="q" id="q" value="{{ request('q') }}"
                   placeholder="Nama, nomor, NISN, atau WA..."
                   class="field-control">
        </div>
        <div>
            <label for="jenjang_id" class="mb-1.5 block text-xs font-bold text-[#244535]">Jenjang</label>
            <select name="jenjang_id" id="jenjang_id" class="field-control">
                <option value="">Semua</option>
                @foreach ($jenjangs as $j)
                    <option value="{{ $j->id }}" @selected(request('jenjang_id') == $j->id)>{{ $j->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status_verifikasi" class="mb-1.5 block text-xs font-bold text-[#244535]">Verifikasi</label>
            <select name="status_verifikasi" id="status_verifikasi" class="field-control">
                <option value="">Semua</option>
                @foreach (['Menunggu Verifikasi', 'Terverifikasi', 'Perlu Perbaikan'] as $s)
                    <option value="{{ $s }}" @selected(request('status_verifikasi') === $s)>{{ $s }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="status_kelulusan" class="mb-1.5 block text-xs font-bold text-[#244535]">Kelulusan</label>
            <select name="status_kelulusan" id="status_kelulusan" class="field-control">
                <option value="">Semua</option>
                @foreach (['Menunggu Hasil', 'Lulus', 'Tidak Lulus'] as $s)
                    <option value="{{ $s }}" @selected(request('status_kelulusan') === $s)>{{ $s }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <div class="mt-4 flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 sm:gap-3">
        <button type="submit"
                class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#0d4a36] px-4 py-2 text-sm font-bold text-white hover:bg-[#176346] w-full sm:w-auto">
            <i data-lucide="search" class="h-4 w-4"></i>
            Terapkan Filter
        </button>

        @if (request()->hasAny(['q', 'jenjang_id', 'status_verifikasi', 'status_kelulusan']))
            <a href="{{ route('admin.pendaftaran.index') }}"
               class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#d6dccf] px-4 py-2 text-sm font-semibold text-[#244535] hover:bg-[#f4f8ee] w-full sm:w-auto">
                <i data-lucide="x" class="h-4 w-4"></i>
                Reset
            </a>
        @endif

        <a href="{{ route('admin.pendaftaran.export', request()->query()) }}"
           class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#0d4a36] px-4 py-2 text-sm font-bold text-[#0d4a36] hover:bg-[#f4f8ee] w-full sm:w-auto sm:ml-auto">
            <i data-lucide="download" class="h-4 w-4"></i>
            Export CSV
        </a>
    </div>
</form>

{{-- ============================================ --}}
{{-- TABLE (DIPISAH PER JENJANG, PAGINATE TERPISAH) --}}
{{-- ============================================ --}}
@forelse ($paginated as $jenjangId => $group)
    @php
        $j     = $group['jenjang'];
        $items = $group['items'];
        $lower = strtolower($j->nama);

        if (str_contains($lower, 'smp')) {
            $bgHeader   = 'bg-[#d9e9f5]';
            $borderCard = 'border-[#c5d9e8]';
            $chipColor  = 'bg-[#1e4d75] text-white';
        } elseif (str_contains($lower, 'sma')) {
            $bgHeader   = 'bg-[#e3e6de]';
            $borderCard = 'border-[#d6dccf]';
            $chipColor  = 'bg-[#4b5347] text-white';
        } else {
            $bgHeader   = 'bg-[#f8fbf5]';
            $borderCard = 'border-[#e1e9da]';
            $chipColor  = 'bg-[#edf1ec] text-[#42604c]';
        }

        // Ambil nilai per_page saat ini (default 10)
        $currentPerPage = request('per_page', 10);
        // Cek apakah user memilih custom (bukan 10, 25, 50, 100)
        $isCustom = !in_array($currentPerPage, [10, 25, 50, 100]);
    @endphp

    <div class="rounded-2xl border {{ $borderCard }} bg-white shadow-sm overflow-hidden mb-5">
        {{-- Header Jenjang --}}
        <div class="{{ $bgHeader }} px-5 py-3 border-b {{ $borderCard }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <h3 class="display-font text-base font-bold text-[#0d4a36]">{{ $j->nama }}</h3>
                <span class="inline-flex items-center rounded-full {{ $chipColor }} px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide">
                    {{ $items->total() }} pendaftar
                </span>
            </div>

            {{-- Dropdown KHUSUS tabel ini + Custom Input --}}
            <form method="GET" action="{{ route('admin.pendaftaran.index') }}" class="flex items-center gap-2">
                @foreach(request()->except('per_page', 'page_' . $jenjangId) as $key => $value)
                    @if(is_array($value))
                        @foreach($value as $k => $v)
                            <input type="hidden" name="{{ $key }}[{{ $k }}]" value="{{ $v }}">
                        @endforeach
                    @else
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                
                <label class="text-[10px] font-bold text-[#244535] whitespace-nowrap">Tampilkan:</label>
                
                {{-- Select Utama --}}
                <select name="per_page" id="per_page_select_{{ $jenjangId }}" class="rounded border border-[#d6dccf] px-2 py-1 text-[11px]"
                        onchange="toggleCustomInput_{{ $jenjangId }}(this)">
                    @foreach([10, 25, 50, 100] as $num)
                        <option value="{{ $num }}" {{ $currentPerPage == $num ? 'selected' : '' }}>
                            {{ $num }}
                        </option>
                    @endforeach
                    <option value="custom" {{ $isCustom ? 'selected' : '' }}>Custom</option>
                </select>

                {{-- Input Manual (Hanya muncul jika pilih Custom) --}}
                <div id="custom_input_wrapper_{{ $jenjangId }}" class="{{ $isCustom ? 'flex' : 'hidden' }} items-center gap-1">
                    <input type="number" id="per_page_custom_{{ $jenjangId }}" 
                           value="{{ $isCustom ? $currentPerPage : '' }}" 
                           placeholder="Angka..." min="1" max="500"
                           class="w-16 rounded border border-[#d6dccf] px-2 py-1 text-[11px]"
                           onkeypress="if(event.key === 'Enter') { event.preventDefault(); submitCustom_{{ $jenjangId }}(this.form); }">
                    <button type="button" onclick="submitCustom_{{ $jenjangId }}(this.form)" 
                            class="bg-[#0d4a36] text-white rounded px-2 py-1 text-[10px] font-bold hover:bg-[#176346]">
                        Set
                    </button>
                </div>
            </form>
        </div>

        {{-- Tabel --}}
        <div class="overflow-x-auto">
            <table class="admin-table" style="min-width: 1420px;">
                <thead>
                    <tr>
                        <th class="whitespace-nowrap">Foto</th>
                        <th class="whitespace-nowrap">Tanggal</th>
                        <th class="whitespace-nowrap">Nomor</th>
                        <th class="whitespace-nowrap">Nama</th>
                        <th class="whitespace-nowrap">NISN</th>
                        <th class="whitespace-nowrap">Pembayaran</th>
                        <th class="whitespace-nowrap">Verifikasi SPMB</th>
                        <th class="whitespace-nowrap">Ujian</th>
                        <th class="whitespace-nowrap">Kelulusan</th>
                        <th class="whitespace-nowrap">Daftar Ulang</th>
                        <th class="whitespace-nowrap text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $p)
                        @php
                            $statusPembayaran = $p->pembayaran?->status ?? 'Belum Bayar';
                            $foto = $p->berkas->firstWhere('jenis', 'foto');

                            $bisaVerifikasi = $statusPembayaran === 'Terverifikasi';
                            $bisaUjian = $p->status_verifikasi === 'Terverifikasi';
                            $bisaLulus = $p->status_ujian === 'Sudah Ujian';
                            $bisaDaftarUlang = $p->status_kelulusan === 'Lulus';

                            $commonData = [
                                'id' => $p->id,
                                'nomor' => $p->nomor_pendaftaran,
                                'nama' => $p->nama_lengkap,
                                'status-pembayaran' => $statusPembayaran,
                                'verifikasi' => $p->status_verifikasi,
                                'catatan' => $p->catatan_verifikasi ?? '',
                                'ujian' => $p->status_ujian,
                                'tanggal-ujian' => $p->tanggal_ujian?->format('Y-m-d') ?? '',
                                'nilai' => $p->nilai_ujian ?? '',
                                'kelulusan' => $p->status_kelulusan,
                                'daftar-ulang' => $p->status_daftar_ulang,
                                'tanggal-daftar-ulang' => $p->tanggal_daftar_ulang?->format('Y-m-d') ?? '',
                                'link-daftar-ulang' => $p->link_daftar_ulang ?? '',
                                'bisa-verifikasi' => $bisaVerifikasi ? '1' : '0',
                                'bisa-ujian' => $bisaUjian ? '1' : '0',
                                'bisa-lulus' => $bisaLulus ? '1' : '0',
                                'bisa-daftar-ulang' => $bisaDaftarUlang ? '1' : '0',
                            ];
                        @endphp
                        <tr data-pendaftaran-id="{{ $p->id }}">
                            {{-- FOTO SISWA --}}
                            <td class="whitespace-nowrap align-middle" data-cell="foto">
                                @if ($foto)
                                    <a href="{{ asset('storage/' . $foto->file_path) }}"
                                       target="_blank" rel="noopener noreferrer"
                                       class="inline-block group"
                                       title="Lihat foto {{ $p->nama_lengkap }}">
                                        <img src="{{ asset('storage/' . $foto->file_path) }}"
                                             alt="Foto {{ $p->nama_lengkap }}"
                                             class="foto-thumb group-hover:ring-2 group-hover:ring-[#5d9f3f] transition">
                                    </a>
                                @else
                                    <div class="foto-placeholder" title="Belum ada foto">
                                        <i data-lucide="user" class="h-4 w-4"></i>
                                    </div>
                                @endif
                            </td>

                            <td class="whitespace-nowrap align-middle">
                                @if ($p->created_at)
                                    <p class="text-xs font-semibold text-[#244535] leading-tight">
                                        {{ $p->created_at->isoFormat('dddd') }}
                                    </p>
                                    <p class="text-[10px] text-[#617064] leading-tight">
                                        {{ $p->created_at->isoFormat('D MMMM Y') }}
                                    </p>
                                @else
                                    <span class="text-xs text-[#617064]">-</span>
                                @endif
                            </td>

                            <td class="font-mono font-bold text-[#0d4a36] whitespace-nowrap align-middle">
                                {{ $p->nomor_pendaftaran }}
                            </td>

                            <td class="whitespace-nowrap align-middle">
                                <p class="font-semibold text-[#0d4a36]">{{ $p->nama_lengkap }}</p>
                                <p class="text-xs text-[#617064]">{{ $p->jenis_kelamin }}</p>
                            </td>
                            <td class="font-mono whitespace-nowrap align-middle">{{ $p->nisn }}</td>

                            {{-- Pembayaran --}}
                            <td class="whitespace-nowrap align-middle" data-cell="pembayaran">
                                <a href="{{ route('admin.pembayaran.show', $p) }}"
                                   class="inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all
                                          {{
                                              $statusPembayaran === 'Terverifikasi'
                                                  ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]'
                                                  : ($statusPembayaran === 'Gagal'
                                                      ? 'bg-[#fff0ea] border-[#f2c1ae] text-[#963d21]'
                                                      : ($statusPembayaran === 'Menunggu Verifikasi'
                                                          ? 'bg-[#fff2ca] border-[#f0e0a8] text-[#805500]'
                                                          : 'bg-[#edf1ec] border-[#d6dccf] text-[#617064]'))
                                          }}"
                                   title="Lihat detail pembayaran">
                                    <i data-lucide="wallet" class="h-3.5 w-3.5"></i>
                                    {{ $statusPembayaran }}
                                </a>
                            </td>

                            {{-- Verifikasi --}}
                            <td data-cell="verifikasi" class="whitespace-nowrap align-middle">
                                @if ($bisaVerifikasi)
                                    <button type="button"
                                            class="btn-quick-action inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all
                                                   {{
                                                       $p->status_verifikasi === 'Terverifikasi'
                                                           ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]'
                                                           : ($p->status_verifikasi === 'Perlu Perbaikan'
                                                               ? 'bg-[#fff0ea] border-[#f2c1ae] text-[#963d21]'
                                                               : 'bg-[#fff2ca] border-[#f0e0a8] text-[#805500]')
                                                   }}"
                                            title="Klik untuk verifikasi"
                                            data-quick-tab-target="verifikasi"
                                            @foreach ($commonData as $key => $val) data-{{ $key }}="{{ $val }}" @endforeach>
                                        <i data-lucide="file-check" class="h-3.5 w-3.5"></i>
                                        {{ $p->status_verifikasi }}
                                    </button>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#edf1ec] border-2 border-[#d6dccf] px-3 py-1.5 text-xs font-bold text-[#617064] cursor-not-allowed"
                                          title="Pembayaran belum terverifikasi">
                                        <i data-lucide="lock" class="h-3.5 w-3.5"></i>
                                        {{ $p->status_verifikasi }}
                                    </span>
                                @endif
                            </td>

                            {{-- Ujian --}}
                            <td data-cell="ujian" class="whitespace-nowrap align-middle">
                                @if ($bisaUjian)
                                    <button type="button"
                                            class="btn-quick-action inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all
                                                   {{
                                                       $p->status_ujian === 'Sudah Ujian'
                                                           ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]'
                                                           : ($p->status_ujian === 'Terjadwal'
                                                               ? 'bg-[#e0f2fe] border-[#bae6fd] text-[#0369a1]'
                                                               : 'bg-[#fff2ca] border-[#f0e0a8] text-[#805500]')
                                                   }}"
                                            title="Klik untuk atur ujian"
                                            data-quick-tab-target="ujian"
                                            @foreach ($commonData as $key => $val) data-{{ $key }}="{{ $val }}" @endforeach>
                                        <i data-lucide="clipboard-list" class="h-3.5 w-3.5"></i>
                                        @if ($p->nilai_ujian)
                                            Nilai {{ $p->nilai_ujian }}
                                        @else
                                            {{ $p->status_ujian }}
                                        @endif
                                    </button>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#edf1ec] border-2 border-[#d6dccf] px-3 py-1.5 text-xs font-bold text-[#617064] cursor-not-allowed"
                                          title="Verifikasi berkas dulu">
                                        <i data-lucide="lock" class="h-3.5 w-3.5"></i>
                                        {{ $p->status_ujian }}
                                    </span>
                                @endif
                            </td>

                            {{-- Kelulusan --}}
                            <td data-cell="kelulusan" class="whitespace-nowrap align-middle">
                                @if ($bisaLulus)
                                    <button type="button"
                                            class="btn-quick-action inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all
                                                   {{
                                                       $p->status_kelulusan === 'Lulus'
                                                           ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]'
                                                           : ($p->status_kelulusan === 'Tidak Lulus'
                                                               ? 'bg-[#fff0ea] border-[#f2c1ae] text-[#963d21]'
                                                               : 'bg-[#fff2ca] border-[#f0e0a8] text-[#805500]')
                                                   }}"
                                            title="Klik untuk atur kelulusan"
                                            data-quick-tab-target="kelulusan"
                                            @foreach ($commonData as $key => $val) data-{{ $key }}="{{ $val }}" @endforeach>
                                        <i data-lucide="award" class="h-3.5 w-3.5"></i>
                                        {{ $p->status_kelulusan }}
                                    </button>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#edf1ec] border-2 border-[#d6dccf] px-3 py-1.5 text-xs font-bold text-[#617064] cursor-not-allowed"
                                          title="Ujian belum selesai">
                                        <i data-lucide="lock" class="h-3.5 w-3.5"></i>
                                        {{ $p->status_kelulusan }}
                                    </span>
                                @endif
                            </td>

                            {{-- Daftar Ulang --}}
                            <td data-cell="daftar-ulang" class="whitespace-nowrap align-middle">
                                @if ($bisaDaftarUlang)
                                    <button type="button"
                                            class="btn-quick-action inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all
                                                   {{
                                                       $p->status_daftar_ulang === 'Sudah Daftar Ulang'
                                                           ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]'
                                                           : ($p->status_daftar_ulang === 'Belum Daftar Ulang'
                                                               ? 'bg-[#fff0ea] border-[#f2c1ae] text-[#963d21]'
                                                               : 'bg-[#edf1ec] border-[#d6dccf] text-[#617064]')
                                                   }}"
                                            title="Klik untuk atur daftar ulang"
                                            data-quick-tab-target="daftar-ulang"
                                            @foreach ($commonData as $key => $val) data-{{ $key }}="{{ $val }}" @endforeach>
                                        <i data-lucide="user-check" class="h-3.5 w-3.5"></i>
                                        {{ $p->status_daftar_ulang }}
                                    </button>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#edf1ec] border-2 border-[#d6dccf] px-3 py-1.5 text-xs font-bold text-[#617064] cursor-not-allowed"
                                          title="Pendaftar belum lulus">
                                        <i data-lucide="lock" class="h-3.5 w-3.5"></i>
                                        {{ $p->status_daftar_ulang }}
                                    </span>
                                @endif
                            </td>

                            {{-- Aksi --}}
                            <td class="whitespace-nowrap align-middle">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.pendaftaran.show', $p) }}"
                                       class="inline-flex items-center gap-1 rounded-lg bg-[#0d4a36] border-2 border-[#0d4a36] px-3 py-1.5 text-xs font-bold text-white shadow-md hover:bg-[#176346] hover:border-[#176346] hover:shadow-lg hover:-translate-y-0.5 transition-all"
                                       title="Detail">
                                        Detail
                                    </a>

                                    <a href="{{ route('admin.pendaftaran.edit', $p) }}"
                                       class="inline-flex items-center justify-center rounded-lg border border-[#d6dccf] p-1.5 text-[#0d4a36] hover:bg-[#f4f8ee]"
                                       title="Edit">
                                        <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    </a>

                                    @if (auth()->user()->isSuperAdmin())
                                        <button type="button"
                                                class="btn-delete inline-flex items-center justify-center rounded-lg border border-[#f2c1ae] bg-[#fff0ea] p-1.5 text-[#963d21] hover:bg-[#ffe0d1]"
                                                title="Hapus"
                                                data-id="{{ $p->id }}"
                                                data-nomor="{{ $p->nomor_pendaftaran }}"
                                                data-nama="{{ $p->nama_lengkap }}">
                                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="px-4 py-6 text-center text-sm text-[#617064]">
                                Tidak ada pendaftar {{ $j->nama }} pada halaman ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination PER jenjang --}}
        @if ($items->hasPages())
            <div class="px-5 py-3 border-t {{ $borderCard }} bg-[#fafcf8]">
                {{ $items->links() }}
            </div>
        @endif

        {{-- Footer count PER jenjang --}}
        <div class="px-5 py-2 text-[10px] text-[#617064] border-t {{ $borderCard }}">
            Menampilkan {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }}
            dari {{ $items->total() }} pendaftar {{ $j->nama }}
        </div>
    </div>
@empty
    <div class="rounded-2xl border border-dashed border-[#d6dccf] bg-white p-8 text-center">
        <i data-lucide="inbox" class="mx-auto h-10 w-10 text-[#d6dccf] mb-2"></i>
        <p class="text-sm text-[#617064]">Belum ada data pendaftar.</p>
    </div>
@endforelse

{{-- Keterangan --}}
<p class="mt-3 text-[10px] text-[#617064]">
    <i data-lucide="info" class="inline h-3 w-3"></i>
    Klik tombol berwarna di kolom status untuk mengubah data. Tombol <strong>abu-abu</strong> berarti masih terkunci (menunggu tahap sebelumnya).
</p>

{{-- ============================================ --}}
{{-- TOAST --}}
{{-- ============================================ --}}
<div id="toast" class="fixed bottom-5 right-5 z-[100] hidden max-w-sm rounded-xl bg-white border border-[#e1e9da] shadow-2xl px-5 py-4">
    <div class="flex items-start gap-3">
        <div id="toast-icon" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full">
            <i data-lucide="check" class="h-4 w-4 text-white"></i>
        </div>
        <div class="flex-1 min-w-0">
            <p id="toast-message" class="text-sm font-semibold text-[#244535]"></p>
        </div>
        <button type="button" onclick="document.getElementById('toast').classList.add('hidden')" class="p-1 hover:bg-[#f4f8ee] rounded">
            <i data-lucide="x" class="h-4 w-4 text-[#617064]"></i>
        </button>
    </div>
</div>

{{-- ============================================ --}}
{{-- MODAL AKSI CEPAT --}}
{{-- ============================================ --}}
<div id="quick-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-3 sm:p-4">
    <div class="w-full max-w-2xl rounded-2xl bg-white shadow-2xl overflow-hidden max-h-[92vh] flex flex-col">

        <div class="bg-[#0d4a36] px-5 py-4 text-white flex items-center justify-between shrink-0">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-[.14em] text-[#e9d28b]">Aksi Cepat</p>
                <p id="quick-title" class="text-sm font-bold mt-0.5 truncate"></p>
            </div>
            <button type="button" data-close-quick class="p-1.5 rounded-lg hover:bg-white/10 shrink-0">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <div class="bg-[#f8faf5] border-b border-[#e1e9da] px-3 pt-3 flex gap-1 overflow-x-auto shrink-0">
            <button type="button" data-quick-tab="verifikasi" class="quick-tab-btn" id="tab-verifikasi">
                <i data-lucide="file-check" class="h-3.5 w-3.5"></i> Verifikasi
            </button>
            <button type="button" data-quick-tab="ujian" class="quick-tab-btn" id="tab-ujian">
                <i data-lucide="clipboard-list" class="h-3.5 w-3.5"></i> Ujian
            </button>
            <button type="button" data-quick-tab="kelulusan" class="quick-tab-btn" id="tab-kelulusan">
                <i data-lucide="award" class="h-3.5 w-3.5"></i> Kelulusan
            </button>
            <button type="button" data-quick-tab="daftar-ulang" class="quick-tab-btn" id="tab-daftar-ulang">
                <i data-lucide="user-check" class="h-3.5 w-3.5"></i> Daftar Ulang
            </button>
        </div>

        <div class="flex-1 overflow-y-auto p-5">

            {{-- Tab: Verifikasi --}}
            <div data-quick-content="verifikasi" class="quick-tab-content hidden">
                <div id="quick-verifikasi-warning" class="hidden mb-4 rounded-lg bg-[#fff0ea] border border-[#f2c1ae] p-3 text-xs text-[#963d21]">
                    <i data-lucide="info" class="inline h-3.5 w-3.5"></i>
                    Pembayaran harus <strong>Terverifikasi</strong> terlebih dahulu. Status saat ini:
                    <strong id="quick-verifikasi-pembayaran">—</strong>
                </div>
                <form id="quick-form-verifikasi" class="space-y-4 ajax-form">
                    @csrf @method('PATCH')
                    <div>
                        <label class="mb-2 block text-xs font-bold text-[#244535]">Status Verifikasi</label>
                        <div class="radio-btn-group">
                            @foreach (['Menunggu Verifikasi', 'Terverifikasi', 'Perlu Perbaikan'] as $s)
                                <input type="radio" name="status_verifikasi" id="quick-verif-{{ Str::slug($s) }}" value="{{ $s }}">
                                <label for="quick-verif-{{ Str::slug($s) }}">{{ $s }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#244535]">Catatan (opsional)</label>
                        <textarea name="catatan_verifikasi" id="quick-catatan" rows="3" class="field-control" placeholder="Contoh: Berkas kurang lengkap..."></textarea>
                    </div>
                    <button type="submit" class="btn-save w-full rounded-lg bg-[#0d4a36] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#176346] disabled:opacity-50 disabled:cursor-wait">
                        Simpan Verifikasi
                    </button>
                </form>
            </div>

            {{-- Tab: Ujian --}}
            <div data-quick-content="ujian" class="quick-tab-content hidden">
                <form id="quick-form-ujian" class="space-y-4 ajax-form">
                    @csrf @method('PATCH')
                    <div>
                        <label class="mb-2 block text-xs font-bold text-[#244535]">Status Ujian</label>
                        <div class="radio-btn-group">
                            @foreach (['Belum Dijadwalkan', 'Terjadwal', 'Sudah Ujian'] as $s)
                                <input type="radio" name="status_ujian" id="quick-ujian-{{ Str::slug($s) }}" value="{{ $s }}">
                                <label for="quick-ujian-{{ Str::slug($s) }}">{{ $s }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div id="wrapper-tanggal-ujian" class="hidden">
                            <label class="mb-1.5 block text-xs font-bold text-[#244535]">Tanggal Ujian</label>
                            <input type="date" name="tanggal_ujian" id="quick-tanggal-ujian" class="field-control">
                        </div>
                        <div id="wrapper-nilai-ujian" class="hidden">
                            <label class="mb-1.5 block text-xs font-bold text-[#244535]">Nilai Ujian</label>
                            <input type="text" name="nilai_ujian" id="quick-nilai" placeholder="85" class="field-control">
                        </div>
                    </div>
                    <button type="submit" class="btn-save w-full rounded-lg bg-[#0d4a36] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#176346] disabled:opacity-50 disabled:cursor-wait">
                        Simpan Ujian
                    </button>
                </form>
            </div>

            {{-- Tab: Kelulusan --}}
            <div data-quick-content="kelulusan" class="quick-tab-content hidden">
                <form id="quick-form-kelulusan" class="space-y-4 ajax-form">
                    @csrf @method('PATCH')
                    <div>
                        <label class="mb-2 block text-xs font-bold text-[#244535]">Status Kelulusan</label>
                        <div class="radio-btn-group">
                            @foreach (['Menunggu Hasil', 'Lulus', 'Tidak Lulus'] as $s)
                                <input type="radio" name="status_kelulusan" id="quick-lulus-{{ Str::slug($s) }}" value="{{ $s }}">
                                <label for="quick-lulus-{{ Str::slug($s) }}">{{ $s }}</label>
                            @endforeach
                        </div>
                    </div>
                    <button type="submit" class="btn-save w-full rounded-lg bg-[#0d4a36] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#176346] disabled:opacity-50 disabled:cursor-wait">
                        Simpan Kelulusan
                    </button>
                </form>
            </div>

            {{-- Tab: Daftar Ulang --}}
            <div data-quick-content="daftar-ulang" class="quick-tab-content hidden">
                <form id="quick-form-daftar-ulang" class="space-y-4 ajax-form">
                    @csrf @method('PATCH')
                    <div>
                        <label class="mb-2 block text-xs font-bold text-[#244535]">Status Daftar Ulang</label>
                        <div class="radio-btn-group">
                            @foreach (['Belum Dibuka', 'Belum Daftar Ulang', 'Sudah Daftar Ulang'] as $s)
                                <input type="radio" name="status_daftar_ulang" id="quick-daftar-{{ Str::slug($s) }}" value="{{ $s }}">
                                <label for="quick-daftar-{{ Str::slug($s) }}">{{ $s }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#244535]">Link Form Daftar Ulang (opsional)</label>
                        <input type="url" name="link_daftar_ulang" id="quick-link-daftar-ulang" placeholder="https://forms.gle/..." class="field-control">
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#244535]">Tanggal Daftar Ulang (opsional)</label>
                        <input type="date" name="tanggal_daftar_ulang" id="quick-tanggal-daftar-ulang" class="field-control">
                    </div>
                    <button type="submit" class="btn-save w-full rounded-lg bg-[#0d4a36] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#176346] disabled:opacity-50 disabled:cursor-wait">
                        Simpan Daftar Ulang
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- ============================================ --}}
{{-- MODAL KONFIRMASI HAPUS --}}
{{-- ============================================ --}}
<div id="delete-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl overflow-hidden">
        <div class="bg-[#fff0ea] px-6 py-5 text-center border-b border-[#f2c1ae]">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#963d21] mb-3">
                <i data-lucide="alert-triangle" class="h-7 w-7 text-white"></i>
            </div>
            <h3 class="display-font text-xl font-bold text-[#963d21]">Hapus Pendaftar?</h3>
            <p class="text-sm text-[#617064] mt-1">Tindakan ini tidak bisa dibatalkan.</p>
        </div>
        <div class="px-6 py-5">
            <div class="rounded-xl bg-[#f8faf5] border border-[#e1e9da] p-4 space-y-2 text-sm">
                <div class="flex justify-between gap-3">
                    <span class="text-[#617064]">Nomor</span>
                    <span id="del-nomor" class="font-mono font-bold text-[#0d4a36] text-right"></span>
                </div>
                <div class="flex justify-between gap-3">
                    <span class="text-[#617064]">Nama</span>
                    <span id="del-nama" class="font-semibold text-[#0d4a36] text-right"></span>
                </div>
            </div>
            <form id="delete-form" method="POST" class="mt-5 flex flex-wrap gap-2 justify-end">
                @csrf @method('DELETE')
                <button type="button" data-close-delete
                        class="rounded-lg border border-[#d6dccf] px-4 py-2 text-sm font-semibold text-[#244535] hover:bg-[#f4f8ee]">
                    Batal
                </button>
                <button type="submit"
                        class="inline-flex items-center gap-2 rounded-lg bg-[#963d21] px-4 py-2 text-sm font-bold text-white hover:bg-[#7a2f19]">
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                    Ya, Hapus
                </button>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
{{-- SCRIPT UNTUK INPUT CUSTOM PER JENJANG --}}
<script>
    @foreach ($paginated as $jenjangId => $group)
        function toggleCustomInput_{{ $jenjangId }}(select) {
            const wrapper = document.getElementById('custom_input_wrapper_{{ $jenjangId }}');
            if (select.value === 'custom') {
                wrapper.classList.remove('hidden');
                wrapper.classList.add('flex');
                document.getElementById('per_page_custom_{{ $jenjangId }}').focus();
            } else {
                wrapper.classList.add('hidden');
                wrapper.classList.remove('flex');
                select.form.submit(); // Langsung submit jika pilih opsi biasa
            }
        }

        function submitCustom_{{ $jenjangId }}(form) {
            const customVal = document.getElementById('per_page_custom_{{ $jenjangId }}').value;
            if (customVal > 0) {
                // Ubah value select menjadi angka manual agar terbaca oleh controller
                document.getElementById('per_page_select_{{ $jenjangId }}').value = customVal;
                form.submit();
            }
        }
    @endforeach
</script>

<script>
(function () {
    'use strict';

    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';

    const ROUTES = {
        verifikasi: '{{ route("admin.pendaftaran.verifikasi", ":id") }}',
        ujian: '{{ route("admin.pendaftaran.ujian", ":id") }}',
        kelulusan: '{{ route("admin.pendaftaran.kelulusan", ":id") }}',
        daftarUlang: '{{ route("admin.pendaftaran.daftar-ulang", ":id") }}',
        destroy: '{{ route("admin.pendaftaran.destroy", ":id") }}',
    };

    const toast = document.getElementById('toast');
    const toastIcon = document.getElementById('toast-icon');
    const toastMessage = document.getElementById('toast-message');
    let toastTimeout;

    function showToast(message, type = 'success') {
        clearTimeout(toastTimeout);
        toastIcon.className = 'flex h-8 w-8 shrink-0 items-center justify-center rounded-full ' +
            (type === 'success' ? 'bg-[#5d9f3f]' : 'bg-[#963d21]');
        toastIcon.innerHTML = type === 'success'
            ? '<i data-lucide="check" class="h-4 w-4 text-white"></i>'
            : '<i data-lucide="x" class="h-4 w-4 text-white"></i>';
        toastMessage.textContent = message;
        toast.classList.remove('hidden');
        if (window.lucide) lucide.createIcons();
        toastTimeout = setTimeout(() => toast.classList.add('hidden'), 3500);
    }

    function updateRow(id, data) {
        const row = document.querySelector(`tr[data-pendaftaran-id="${id}"]`);
        if (!row) return;

        // 1. UPDATE PEMBAYARAN
        if (data.status_pembayaran !== undefined) {
            const cell = row.querySelector('[data-cell="pembayaran"]');
            if (cell) {
                const a = cell.querySelector('a');
                if (a) {
                    const cls = data.status_pembayaran === 'Terverifikasi' ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]'
                              : data.status_pembayaran === 'Gagal' ? 'bg-[#fff0ea] border-[#f2c1ae] text-[#963d21]'
                              : data.status_pembayaran === 'Menunggu Verifikasi' ? 'bg-[#fff2ca] border-[#f0e0a8] text-[#805500]'
                              : 'bg-[#edf1ec] border-[#d6dccf] text-[#617064]';
                    a.className = 'inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all ' + cls;
                    a.innerHTML = `<i data-lucide="wallet" class="h-3.5 w-3.5"></i> ${data.status_pembayaran}`;
                }
            }
        }

        // 2. UPDATE VERIFIKASI
        if (data.status_verifikasi !== undefined) {
            const cell = row.querySelector('[data-cell="verifikasi"]');
            if (cell) {
                const btn = cell.querySelector('.btn-quick-action');
                if (btn) {
                    const cls = data.status_verifikasi === 'Terverifikasi' ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]'
                              : data.status_verifikasi === 'Perlu Perbaikan' ? 'bg-[#fff0ea] border-[#f2c1ae] text-[#963d21]'
                              : 'bg-[#fff2ca] border-[#f0e0a8] text-[#805500]';
                    btn.className = 'btn-quick-action inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all ' + cls;
                    btn.innerHTML = `<i data-lucide="file-check" class="h-3.5 w-3.5"></i> ${data.status_verifikasi}`;
                }
            }
        }

        // 3. UPDATE UJIAN
        if (data.status_ujian !== undefined) {
            const cell = row.querySelector('[data-cell="ujian"]');
            if (cell) {
                const bisaUjian = data.status_verifikasi === 'Terverifikasi'; 
                if (bisaUjian) {
                    const label = data.nilai_ujian ? `Nilai ${data.nilai_ujian}` : data.status_ujian;
                    const cls = data.status_ujian === 'Sudah Ujian' ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]'
                              : data.status_ujian === 'Terjadwal' ? 'bg-[#e0f2fe] border-[#bae6fd] text-[#0369a1]'
                              : 'bg-[#fff2ca] border-[#f0e0a8] text-[#805500]';
                    cell.innerHTML = `
                        <button type="button"
                                class="btn-quick-action inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all ${cls}"
                                title="Klik untuk atur ujian"
                                data-quick-tab-target="ujian"
                                data-id="${id}"
                                data-ujian="${data.status_ujian}"
                                data-nilai="${data.nilai_ujian || ''}">
                            <i data-lucide="clipboard-list" class="h-3.5 w-3.5"></i>
                            ${label}
                        </button>
                    `;
                } else {
                    cell.innerHTML = `
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#edf1ec] border-2 border-[#d6dccf] px-3 py-1.5 text-xs font-bold text-[#617064] cursor-not-allowed"
                              title="Verifikasi berkas dulu">
                            <i data-lucide="lock" class="h-3.5 w-3.5"></i>
                            ${data.status_ujian}
                        </span>
                    `;
                }
            }
        }

        // 4. UPDATE KELULUSAN
        if (data.status_kelulusan !== undefined) {
            const cell = row.querySelector('[data-cell="kelulusan"]');
            if (cell) {
                const bisaLulus = data.status_ujian === 'Sudah Ujian';
                if (bisaLulus) {
                    const cls = data.status_kelulusan === 'Lulus' ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]'
                              : data.status_kelulusan === 'Tidak Lulus' ? 'bg-[#fff0ea] border-[#f2c1ae] text-[#963d21]'
                              : 'bg-[#fff2ca] border-[#f0e0a8] text-[#805500]';
                    cell.innerHTML = `
                        <button type="button"
                                class="btn-quick-action inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all ${cls}"
                                title="Klik untuk atur kelulusan"
                                data-quick-tab-target="kelulusan"
                                data-id="${id}"
                                data-kelulusan="${data.status_kelulusan}">
                            <i data-lucide="award" class="h-3.5 w-3.5"></i>
                            ${data.status_kelulusan}
                        </button>
                    `;
                } else {
                    cell.innerHTML = `
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#edf1ec] border-2 border-[#d6dccf] px-3 py-1.5 text-xs font-bold text-[#617064] cursor-not-allowed"
                              title="Ujian belum selesai">
                            <i data-lucide="lock" class="h-3.5 w-3.5"></i>
                            ${data.status_kelulusan}
                        </span>
                    `;
                }
            }
        }

        // 5. UPDATE DAFTAR ULANG
        if (data.status_daftar_ulang !== undefined) {
            const cell = row.querySelector('[data-cell="daftar-ulang"]');
            if (cell) {
                const bisaDaftarUlang = data.status_kelulusan === 'Lulus';
                if (bisaDaftarUlang) {
                    const cls = data.status_daftar_ulang === 'Sudah Daftar Ulang' ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]'
                              : data.status_daftar_ulang === 'Belum Daftar Ulang' ? 'bg-[#fff0ea] border-[#f2c1ae] text-[#963d21]'
                              : 'bg-[#edf1ec] border-[#d6dccf] text-[#617064]';
                    cell.innerHTML = `
                        <button type="button"
                                class="btn-quick-action inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all ${cls}"
                                title="Klik untuk atur daftar ulang"
                                data-quick-tab-target="daftar-ulang"
                                data-id="${id}"
                                data-daftar-ulang="${data.status_daftar_ulang}">
                            <i data-lucide="user-check" class="h-3.5 w-3.5"></i>
                            ${data.status_daftar_ulang}
                        </button>
                    `;
                } else {
                    cell.innerHTML = `
                        <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#edf1ec] border-2 border-[#d6dccf] px-3 py-1.5 text-xs font-bold text-[#617064] cursor-not-allowed"
                              title="Pendaftar belum lulus">
                            <i data-lucide="lock" class="h-3.5 w-3.5"></i>
                            ${data.status_daftar_ulang}
                        </span>
                    `;
                }
            }
        }

        if (window.lucide) lucide.createIcons();
    }

    function updateTabStates(data) {
        const tabVerifikasi = document.getElementById('tab-verifikasi');
        const tabUjian = document.getElementById('tab-ujian');
        const tabKelulusan = document.getElementById('tab-kelulusan');
        const tabDaftarUlang = document.getElementById('tab-daftar-ulang');

        if (data.status_pembayaran !== undefined) {
            tabVerifikasi.disabled = data.status_pembayaran !== 'Terverifikasi';
            tabVerifikasi.title = tabVerifikasi.disabled
                ? 'Pembayaran harus Terverifikasi dulu (status: ' + data.status_pembayaran + ')'
                : '';

            const warning = document.getElementById('quick-verifikasi-warning');
            const warningText = document.getElementById('quick-verifikasi-pembayaran');
            if (warning && warningText) {
                if (data.status_pembayaran !== 'Terverifikasi') {
                    warningText.textContent = data.status_pembayaran;
                    warning.classList.remove('hidden');
                } else {
                    warning.classList.add('hidden');
                }
            }
        }
        if (data.status_verifikasi !== undefined) {
            tabUjian.disabled = data.status_verifikasi !== 'Terverifikasi';
            tabUjian.title = tabUjian.disabled ? 'Verifikasi harus Terverifikasi dulu' : '';
        }
        if (data.status_ujian !== undefined) {
            tabKelulusan.disabled = data.status_ujian !== 'Sudah Ujian';
            tabKelulusan.title = tabKelulusan.disabled ? 'Ujian harus Sudah Ujian dulu' : '';
        }
        if (data.status_kelulusan !== undefined) {
            tabDaftarUlang.disabled = data.status_kelulusan !== 'Lulus';
            tabDaftarUlang.title = tabDaftarUlang.disabled ? 'Kelulusan harus Lulus dulu' : '';
        }
    }

    const deleteModal = document.getElementById('delete-modal');
    const deleteForm = document.getElementById('delete-form');
    const delNomor = document.getElementById('del-nomor');
    const delNama = document.getElementById('del-nama');

    function openDeleteModal(id, nomor, nama) {
        deleteForm.action = ROUTES.destroy.replace(':id', id);
        delNomor.textContent = nomor;
        delNama.textContent = nama;
        deleteModal.classList.remove('hidden');
        deleteModal.classList.add('flex');
        document.body.style.overflow = 'hidden';
        if (window.lucide) lucide.createIcons();
    }
    function closeDeleteModal() {
        deleteModal.classList.add('hidden');
        deleteModal.classList.remove('flex');
        document.body.style.overflow = '';
    }

    const quickModal = document.getElementById('quick-modal');
    const quickTitle = document.getElementById('quick-title');
    const quickTabBtns = document.querySelectorAll('[data-quick-tab]');
    const quickTabContents = document.querySelectorAll('[data-quick-content]');
    let currentPendaftaranId = null;

    function activateQuickTab(tabKey) {
        quickTabBtns.forEach(b => b.classList.toggle('active', b.dataset.quickTab === tabKey));
        quickTabContents.forEach(c => c.classList.toggle('hidden', c.dataset.quickContent !== tabKey));
        if (window.lucide) lucide.createIcons();
    }

    function openQuickModal(data) {
        currentPendaftaranId = data.id;

        document.getElementById('quick-form-verifikasi').action = ROUTES.verifikasi.replace(':id', data.id);
        document.getElementById('quick-form-ujian').action = ROUTES.ujian.replace(':id', data.id);
        document.getElementById('quick-form-kelulusan').action = ROUTES.kelulusan.replace(':id', data.id);
        document.getElementById('quick-form-daftar-ulang').action = ROUTES.daftarUlang.replace(':id', data.id);

        quickTitle.textContent = data.nama + ' — ' + data.nomor;
        
        const setRadioValue = (name, value) => {
            const radio = document.querySelector(`input[name="${name}"][value="${value}"]`);
            if (radio) radio.checked = true;
        };

        setRadioValue('status_verifikasi', data.verifikasi);
        document.getElementById('quick-catatan').value = data.catatan || '';
        
        setRadioValue('status_ujian', data.ujian);
        document.getElementById('quick-tanggal-ujian').value = data.tanggalUjian || '';
        document.getElementById('quick-nilai').value = data.nilai || '';
        
        setRadioValue('status_kelulusan', data.kelulusan);
        setRadioValue('status_daftar_ulang', data.daftarUlang);
        document.getElementById('quick-tanggal-daftar-ulang').value = data.tanggalDaftarUlang || '';
        document.getElementById('quick-link-daftar-ulang').value = data.linkDaftarUlang || '';

        const warning = document.getElementById('quick-verifikasi-warning');
        const warningText = document.getElementById('quick-verifikasi-pembayaran');
        if (warning && warningText) {
            if (data.statusPembayaran && data.statusPembayaran !== 'Terverifikasi') {
                warningText.textContent = data.statusPembayaran;
                warning.classList.remove('hidden');
            } else {
                warning.classList.add('hidden');
            }
        }

        const tabVerifikasi = document.getElementById('tab-verifikasi');
        const tabUjian = document.getElementById('tab-ujian');
        const tabKelulusan = document.getElementById('tab-kelulusan');
        const tabDaftarUlang = document.getElementById('tab-daftar-ulang');

        tabVerifikasi.disabled = data.bisaVerifikasi !== '1';
        tabUjian.disabled = data.bisaUjian !== '1';
        tabKelulusan.disabled = data.bisaLulus !== '1';
        tabDaftarUlang.disabled = data.bisaDaftarUlang !== '1';

        tabVerifikasi.title = data.bisaVerifikasi === '1' ? '' : 'Pembayaran harus Terverifikasi dulu';
        tabUjian.title = data.bisaUjian === '1' ? '' : 'Verifikasi harus Terverifikasi dulu';
        tabKelulusan.title = data.bisaLulus === '1' ? '' : 'Ujian harus Sudah Ujian dulu';
        tabDaftarUlang.title = data.bisaDaftarUlang === '1' ? '' : 'Kelulusan harus Lulus dulu';

        quickModal.classList.remove('hidden');
        quickModal.classList.add('flex');
        document.body.style.overflow = 'hidden';

        if (data.targetTab && !document.getElementById('tab-' + data.targetTab).disabled) {
            activateQuickTab(data.targetTab);
        } else if (data.bisaVerifikasi === '1') activateQuickTab('verifikasi');
        else if (data.bisaUjian === '1') activateQuickTab('ujian');
        else if (data.bisaLulus === '1') activateQuickTab('kelulusan');
        else if (data.bisaDaftarUlang === '1') activateQuickTab('daftar-ulang');
        else activateQuickTab('verifikasi');

        updateUjianFields();

        if (window.lucide) lucide.createIcons();
    }

    function closeQuickModal() {
        quickModal.classList.add('hidden');
        quickModal.classList.remove('flex');
        document.body.style.overflow = '';
        currentPendaftaranId = null;
    }

    const tanggalUjianInput = document.getElementById('quick-tanggal-ujian');
    const nilaiUjianInput = document.getElementById('quick-nilai');
    const wrapperTanggal = document.getElementById('wrapper-tanggal-ujian');
    const wrapperNilai = document.getElementById('wrapper-nilai-ujian');

    function updateUjianFields() {
        const checkedRadio = document.querySelector('input[name="status_ujian"]:checked');
        if (!checkedRadio) return;
        
        const status = checkedRadio.value;

        if (status === 'Belum Dijadwalkan') {
            wrapperTanggal.classList.add('hidden');
            wrapperNilai.classList.add('hidden');
            tanggalUjianInput.value = '';
            nilaiUjianInput.value = '';
        } else if (status === 'Terjadwal') {
            wrapperTanggal.classList.remove('hidden');
            wrapperNilai.classList.add('hidden');
            nilaiUjianInput.value = '';
        } else if (status === 'Sudah Ujian') {
            wrapperTanggal.classList.remove('hidden');
            wrapperNilai.classList.remove('hidden');
        }
    }

    document.querySelectorAll('input[name="status_ujian"]').forEach(radio => {
        radio.addEventListener('change', updateUjianFields);
    });

    if (tanggalUjianInput) {
        tanggalUjianInput.addEventListener('change', function () {
            if (this.value !== '') {
                const radioTerjadwal = document.querySelector('input[name="status_ujian"][value="Terjadwal"]');
                if (radioTerjadwal) {
                    radioTerjadwal.checked = true;
                    updateUjianFields();
                }
            }
        });
    }

    document.querySelectorAll('.ajax-form').forEach(form => {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();

            const submitBtn = form.querySelector('.btn-save');
            const originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';

            try {
                const formData = new FormData(form);

                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': CSRF,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });

                const data = await res.json();

                if (data.success) {
                    updateRow(currentPendaftaranId, data.data);
                    updateTabStates(data.data);
                    showToast(data.message || 'Berhasil disimpan', 'success');
                } else {
                    showToast(data.message || 'Gagal menyimpan', 'error');
                }
            } catch (err) {
                console.error(err);
                showToast('Terjadi kesalahan. Coba lagi.', 'error');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText;
            }
        });
    });

    document.addEventListener('click', function (e) {
        const delBtn = e.target.closest('.btn-delete');
        if (delBtn) {
            openDeleteModal(delBtn.dataset.id, delBtn.dataset.nomor, delBtn.dataset.nama);
            return;
        }
        if (e.target.closest('[data-close-delete]')) { closeDeleteModal(); return; }
        if (e.target.id === 'delete-modal') { closeDeleteModal(); return; }

        const quickBtn = e.target.closest('.btn-quick-action');
        if (quickBtn) {
            openQuickModal({
                id: quickBtn.dataset.id,
                nomor: quickBtn.dataset.nomor,
                nama: quickBtn.dataset.nama,
                statusPembayaran: quickBtn.dataset.statusPembayaran,
                verifikasi: quickBtn.dataset.verifikasi,
                catatan: quickBtn.dataset.catatan,
                ujian: quickBtn.dataset.ujian,
                tanggalUjian: quickBtn.dataset.tanggalUjian,
                nilai: quickBtn.dataset.nilai,
                kelulusan: quickBtn.dataset.kelulusan,
                daftarUlang: quickBtn.dataset.daftarUlang,
                tanggalDaftarUlang: quickBtn.dataset.tanggalDaftarUlang,
                linkDaftarUlang: quickBtn.dataset.linkDaftarUlang,
                bisaVerifikasi: quickBtn.dataset.bisaVerifikasi,
                bisaUjian: quickBtn.dataset.bisaUjian,
                bisaLulus: quickBtn.dataset.bisaLulus,
                bisaDaftarUlang: quickBtn.dataset.bisaDaftarUlang,
                targetTab: quickBtn.dataset.quickTabTarget,
            });
            return;
        }

        const tabBtn = e.target.closest('[data-quick-tab]');
        if (tabBtn && !tabBtn.disabled) {
            activateQuickTab(tabBtn.dataset.quickTab);
            return;
        }

        if (e.target.closest('[data-close-quick]')) { closeQuickModal(); return; }
        if (e.target.id === 'quick-modal') { closeQuickModal(); }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            if (!deleteModal.classList.contains('hidden')) closeDeleteModal();
            if (!quickModal.classList.contains('hidden')) closeQuickModal();
        }
    });
})();
</script>
@endpush