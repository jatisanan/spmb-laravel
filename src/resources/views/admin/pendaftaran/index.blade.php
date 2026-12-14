@extends('layouts.admin')

@section('title', 'Data Pendaftaran')
@section('page-title', 'Data Pendaftaran')
@section('page-subtitle', 'Kelola semua pendaftar SPMB Jati Sanan')

@push('styles')
<style>
    .quick-tab-btn { display: inline-flex; align-items: center; gap: .375rem; padding: .625rem 1rem; font-size: .8125rem; font-weight: 600; color: #617064; border-bottom: 2px solid transparent; white-space: nowrap; transition: color .15s, border-color .15s; }
    .foto-thumb { height: 48px; width: 38px; object-fit: cover; border-radius: 6px; border: 1px solid #dce6d3; background: #f8faf5; }
    .foto-placeholder { height: 48px; width: 38px; display: flex; align-items: center; justify-content: center; border-radius: 6px; border: 1px dashed #d6dccf; background: #f8faf5; color: #d6dccf; }

    .radio-btn-group { display: flex; flex-wrap: wrap; gap: 0.5rem; }
    .radio-btn-group input[type="radio"] { display: none; }
    .radio-btn-group label { display: inline-flex; align-items: center; justify-content: center; padding: 0.5rem 1rem; font-size: 0.8125rem; font-weight: 600; border-radius: 0.5rem; border: 2px solid #d6dccf; background-color: #ffffff; color: #617064; cursor: pointer; transition: all 0.15s ease-in-out; }
    .radio-btn-group label:hover { background-color: #f4f8ee; border-color: #a5b0a8; }
    .radio-btn-group input[type="radio"]:checked + label { background-color: #e8f4df; border-color: #5d9f3f; color: #175b31; box-shadow: 0 2px 4px rgba(93, 159, 63, 0.2); }
    .radio-btn-group input[value="Perlu Perbaikan"]:checked + label,
    .radio-btn-group input[value="Tidak Lulus"]:checked + label { background-color: #fff0ea; border-color: #f2c1ae; color: #963d21; }
    .radio-btn-group input[value="Menunggu Verifikasi"]:checked + label,
    .radio-btn-group input[value="Belum Dijadwalkan"]:checked + label,
    .radio-btn-group input[value="Menunggu Hasil"]:checked + label,
    .radio-btn-group input[value="Belum Dibuka"]:checked + label { background-color: #fff2ca; border-color: #f0e0a8; color: #805500; }
    .radio-btn-group input[value="Terjadwal"]:checked + label { background-color: #e0f2fe; border-color: #bae6fd; color: #0369a1; }
    .radio-btn-group input[value="Ujian Dibuka"]:checked + label { background-color: #f3e8ff; border-color: #d8b4fe; color: #6b21a8; }
</style>
@endpush

@section('content')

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

<div class="grid gap-3 grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 mb-5">
    @foreach ($cards as $c)
        <div class="rounded-xl border border-[#e1e9da] bg-white p-4 shadow-sm flex flex-col min-w-0">
            <div class="flex items-start gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full {{ $c['color'] }}">
                    <i data-lucide="{{ $c['icon'] }}" class="h-4 w-4"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-medium text-[#617064] leading-tight">{{ $c['label'] }}</p>
                    <p class="text-xl font-bold text-[#0d4a36] mt-0.5">{{ $c['value'] }}</p>
                </div>
            </div>

            <div class="mt-3 space-y-2 flex-1 flex flex-col justify-end">
                {{-- KOTAK SMP --}}
                <div class="rounded-lg border border-[#c5d9e8] bg-[#f4f8fc] px-3 py-2">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <span class="text-[11px] font-bold text-[#1e4d75]">SMP</span>
                        <span class="text-[11px] font-bold text-[#0d4a36]">{{ $c['smp']['total'] }} orang</span>
                    </div>
                    <div class="grid grid-cols-2 gap-1 pt-1 border-t border-[#c5d9e8]/60 text-[11px] text-[#617064]">
                        <span>L: <strong class="text-[#1e4d75]">{{ $c['smp']['laki'] }}</strong></span>
                        <span class="text-right">P: <strong class="text-[#963d21]">{{ $c['smp']['perempuan'] }}</strong></span>
                    </div>
                </div>

                {{-- KOTAK SMA --}}
                <div class="rounded-lg border border-[#d6dccf] bg-[#f7f9f4] px-3 py-2">
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <span class="text-[11px] font-bold text-[#4b5347]">SMA</span>
                        <span class="text-[11px] font-bold text-[#0d4a36]">{{ $c['sma']['total'] }} orang</span>
                    </div>
                    <div class="grid grid-cols-2 gap-1 pt-1 border-t border-[#d6dccf]/60 text-[11px] text-[#617064]">
                        <span>L: <strong class="text-[#4b5347]">{{ $c['sma']['laki'] }}</strong></span>
                        <span class="text-right">P: <strong class="text-[#963d21]">{{ $c['sma']['perempuan'] }}</strong></span>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<form method="GET" action="{{ route('admin.pendaftaran.index') }}" class="rounded-2xl border border-[#e1e9da] bg-white p-4 sm:p-5 shadow-sm mb-5">
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12">
        <div class="sm:col-span-2 lg:col-span-4">
            <label for="q" class="mb-1.5 block text-xs font-bold text-[#244535]">Cari</label>
            <input type="search" name="q" id="q" value="{{ request('q') }}" placeholder="Nama, nomor, NISN, atau WA..." class="field-control">
        </div>
        <div class="lg:col-span-2">
            <label for="jenjang_id" class="mb-1.5 block text-xs font-bold text-[#244535]">Jenjang</label>
            <select name="jenjang_id" id="jenjang_id" class="field-control">
                <option value="">Semua</option>
                @foreach ($jenjangs as $j)
                    <option value="{{ $j->id }}" @selected(request('jenjang_id') == $j->id)>{{ $j->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-3">
            <label for="status_verifikasi" class="mb-1.5 block text-xs font-bold text-[#244535]">Verifikasi</label>
            <select name="status_verifikasi" id="status_verifikasi" class="field-control">
                <option value="">Semua</option>
                @foreach (['Menunggu Verifikasi', 'Terverifikasi', 'Perlu Perbaikan'] as $s)
                    <option value="{{ $s }}" @selected(request('status_verifikasi') === $s)>{{ $s }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-3">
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
        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-[#0d4a36] px-4 py-2 text-sm font-bold text-white hover:bg-[#176346] w-full sm:w-auto">
            <i data-lucide="search" class="h-4 w-4"></i> Terapkan Filter
        </button>
        @if (request()->hasAny(['q', 'jenjang_id', 'status_verifikasi', 'status_kelulusan']))
            <a href="{{ route('admin.pendaftaran.index') }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#d6dccf] px-4 py-2 text-sm font-semibold text-[#244535] hover:bg-[#f4f8ee] w-full sm:w-auto">
                <i data-lucide="x" class="h-4 w-4"></i> Reset
            </a>
        @endif
        <a href="{{ route('admin.pendaftaran.export', request()->query()) }}" class="inline-flex items-center justify-center gap-2 rounded-lg border border-[#0d4a36] px-4 py-2 text-sm font-bold text-[#0d4a36] hover:bg-[#f4f8ee] w-full sm:w-auto sm:ml-auto">
            <i data-lucide="download" class="h-4 w-4"></i> Export CSV
        </a>
    </div>
</form>

@forelse ($paginated as $jenjangId => $group)
    @php
        $j     = $group['jenjang'];
        $items = $group['items'];
        $lower = strtolower($j->nama);

        if (str_contains($lower, 'smp')) { $bgHeader = 'bg-[#d9e9f5]'; $borderCard = 'border-[#c5d9e8]'; $chipColor = 'bg-[#1e4d75] text-white'; }
        elseif (str_contains($lower, 'sma')) { $bgHeader = 'bg-[#e3e6de]'; $borderCard = 'border-[#d6dccf]'; $chipColor = 'bg-[#4b5347] text-white'; }
        else { $bgHeader = 'bg-[#f8fbf5]'; $borderCard = 'border-[#e1e9da]'; $chipColor = 'bg-[#edf1ec] text-[#42604c]'; }

        $currentPerPage = request('per_page', 10);
        $isCustom = !in_array($currentPerPage, [10, 25, 50, 100]);
    @endphp

    <div class="rounded-2xl border {{ $borderCard }} bg-white shadow-sm overflow-hidden mb-5">
        <div class="{{ $bgHeader }} px-5 py-3 border-b {{ $borderCard }} flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <h3 class="display-font text-base font-bold text-[#0d4a36]">{{ $j->nama }}</h3>
                <span class="inline-flex items-center rounded-full {{ $chipColor }} px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide">
                    {{ $items->total() }} pendaftar
                </span>
            </div>
            <form method="GET" action="{{ route('admin.pendaftaran.index') }}" class="flex items-center gap-2">
                @foreach(request()->except('per_page', 'page_' . $jenjangId) as $key => $value)
                    @if(is_array($value))
                        @foreach($value as $k => $v) <input type="hidden" name="{{ $key }}[{{ $k }}]" value="{{ $v }}"> @endforeach
                    @else
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label class="text-[10px] font-bold text-[#244535] whitespace-nowrap">Tampilkan:</label>
                <select name="per_page" id="per_page_select_{{ $jenjangId }}" class="rounded border border-[#d6dccf] px-2 py-1 text-[11px]" onchange="toggleCustomInput_{{ $jenjangId }}(this)">
                    @foreach([10, 25, 50, 100] as $num)
                        <option value="{{ $num }}" {{ $currentPerPage == $num ? 'selected' : '' }}>{{ $num }}</option>
                    @endforeach
                    <option value="custom" {{ $isCustom ? 'selected' : '' }}>Custom</option>
                </select>
                <div id="custom_input_wrapper_{{ $jenjangId }}" class="{{ $isCustom ? 'flex' : 'hidden' }} items-center gap-1">
                    <input type="number" id="per_page_custom_{{ $jenjangId }}" value="{{ $isCustom ? $currentPerPage : '' }}" placeholder="Angka..." min="1" max="500" class="w-16 rounded border border-[#d6dccf] px-2 py-1 text-[11px]" onkeypress="if(event.key === 'Enter') { event.preventDefault(); submitCustom_{{ $jenjangId }}(this.form); }">
                    <button type="button" onclick="submitCustom_{{ $jenjangId }}(this.form)" class="bg-[#0d4a36] text-white rounded px-2 py-1 text-[10px] font-bold hover:bg-[#176346]">Set</button>
                </div>
            </form>
        </div>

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
                                'jenjang-id' => $p->jenjang_id,
                                'jenjang-nama' => $p->jenjang?->nama ?? '',
                                'nomor' => $p->nomor_pendaftaran,
                                'nama' => $p->nama_lengkap,
                                'status-pembayaran' => $statusPembayaran,
                                'verifikasi' => $p->status_verifikasi,
                                'catatan' => $p->catatan_verifikasi ?? '',
                                'ujian' => $p->status_ujian,
                                'metode-ujian' => $p->metode_ujian ?? 'cbt_internal',
                                'ujian-paket-ids' => json_encode($p->ujianPakets ? $p->ujianPakets->map(fn($item) => (string)$item->id)->toArray() : []),
                                'tanggal-ujian' => $p->tanggal_ujian?->format('Y-m-d') ?? '',
                                'link-ujian' => $p->link_ujian ?? '',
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
                            <td class="whitespace-nowrap align-middle" data-cell="foto">
                                @if ($foto)
                                    <a href="{{ asset('storage/' . $foto->file_path) }}" target="_blank" class="inline-block group">
                                        <img src="{{ asset('storage/' . $foto->file_path) }}" class="foto-thumb group-hover:ring-2 group-hover:ring-[#5d9f3f] transition">
                                    </a>
                                @else
                                    <div class="foto-placeholder"><i data-lucide="user" class="h-4 w-4"></i></div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap align-middle">
                                <p class="text-xs font-semibold text-[#244535] leading-tight">{{ $p->created_at?->isoFormat('dddd') }}</p>
                                <p class="text-[10px] text-[#617064] leading-tight">{{ $p->created_at?->isoFormat('D MMMM Y') }}</p>
                            </td>
                            <td class="font-mono font-bold text-[#0d4a36] whitespace-nowrap align-middle">{{ $p->nomor_pendaftaran }}</td>
                            <td class="whitespace-nowrap align-middle">
                                <p class="font-semibold text-[#0d4a36]">{{ $p->nama_lengkap }}</p>
                                <p class="text-xs text-[#617064]">{{ $p->jenis_kelamin }}</p>
                            </td>
                            <td class="font-mono whitespace-nowrap align-middle">{{ $p->nisn }}</td>

                            {{-- PEMBAYARAN --}}
                            <td class="whitespace-nowrap align-middle" data-cell="pembayaran">
                                <a href="{{ route('admin.pembayaran.show', $p) }}" class="inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-sm hover:shadow-md hover:-translate-y-0.5 transition-all
                                    {{ $statusPembayaran === 'Terverifikasi' ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]' : ($statusPembayaran === 'Gagal' ? 'bg-[#fff0ea] border-[#f2c1ae] text-[#963d21]' : ($statusPembayaran === 'Menunggu Verifikasi' ? 'bg-[#fff2ca] border-[#f0e0a8] text-[#805500]' : 'bg-[#edf1ec] border-[#d6dccf] text-[#617064]')) }}">
                                    <i data-lucide="wallet" class="h-3.5 w-3.5"></i> {{ $statusPembayaran }}
                                </a>
                            </td>

                            {{-- VERIFIKASI --}}
                            <td data-cell="verifikasi" class="whitespace-nowrap align-middle">
                                @if ($bisaVerifikasi)
                                    <button type="button" class="btn-action inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all
                                        {{ $p->status_verifikasi === 'Terverifikasi' ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]' : ($p->status_verifikasi === 'Perlu Perbaikan' ? 'bg-[#fff0ea] border-[#f2c1ae] text-[#963d21]' : 'bg-[#fff2ca] border-[#f0e0a8] text-[#805500]') }}"
                                        data-target-modal="modal-verifikasi" @foreach ($commonData as $key => $val) data-{{ $key }}="{{ $val }}" @endforeach>
                                        <i data-lucide="file-check" class="h-3.5 w-3.5"></i> {{ $p->status_verifikasi }}
                                    </button>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#edf1ec] border-2 border-[#d6dccf] px-3 py-1.5 text-xs font-bold text-[#617064] cursor-not-allowed">
                                        <i data-lucide="lock" class="h-3.5 w-3.5"></i> {{ $p->status_verifikasi }}
                                    </span>
                                @endif
                            </td>

                            {{-- UJIAN --}}
                            <td data-cell="ujian" class="whitespace-nowrap align-middle">
                                @if ($bisaUjian)
                                    <button type="button" class="btn-action inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all
                                        {{ $p->status_ujian === 'Sudah Ujian' ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]' : ($p->status_ujian === 'Ujian Dibuka' ? 'bg-[#f3e8ff] border-[#d8b4fe] text-[#6b21a8]' : ($p->status_ujian === 'Terjadwal' ? 'bg-[#e0f2fe] border-[#bae6fd] text-[#0369a1]' : 'bg-[#fff2ca] border-[#f0e0a8] text-[#805500]')) }}"
                                        data-target-modal="modal-ujian" @foreach ($commonData as $key => $val) data-{{ $key }}="{{ $val }}" @endforeach>
                                        <i data-lucide="clipboard-list" class="h-3.5 w-3.5"></i>
                                        {{ $p->nilai_ujian ? 'Nilai '.$p->nilai_ujian : $p->status_ujian }}
                                    </button>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#edf1ec] border-2 border-[#d6dccf] px-3 py-1.5 text-xs font-bold text-[#617064] cursor-not-allowed">
                                        <i data-lucide="lock" class="h-3.5 w-3.5"></i> {{ $p->status_ujian }}
                                    </span>
                                @endif
                            </td>

                            {{-- KELULUSAN --}}
                            <td data-cell="kelulusan" class="whitespace-nowrap align-middle">
                                @if ($bisaLulus)
                                    <button type="button" class="btn-action inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all
                                        {{ $p->status_kelulusan === 'Lulus' ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]' : ($p->status_kelulusan === 'Tidak Lulus' ? 'bg-[#fff0ea] border-[#f2c1ae] text-[#963d21]' : 'bg-[#fff2ca] border-[#f0e0a8] text-[#805500]') }}"
                                        data-target-modal="modal-kelulusan" @foreach ($commonData as $key => $val) data-{{ $key }}="{{ $val }}" @endforeach>
                                        <i data-lucide="award" class="h-3.5 w-3.5"></i> {{ $p->status_kelulusan }}
                                    </button>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#edf1ec] border-2 border-[#d6dccf] px-3 py-1.5 text-xs font-bold text-[#617064] cursor-not-allowed">
                                        <i data-lucide="lock" class="h-3.5 w-3.5"></i> {{ $p->status_kelulusan }}
                                    </span>
                                @endif
                            </td>

                            {{-- DAFTAR ULANG --}}
                            <td data-cell="daftar-ulang" class="whitespace-nowrap align-middle">
                                @if ($bisaDaftarUlang)
                                    <button type="button" class="btn-action inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all
                                        {{ $p->status_daftar_ulang === 'Sudah Daftar Ulang' ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]' : ($p->status_daftar_ulang === 'Belum Daftar Ulang' ? 'bg-[#fff0ea] border-[#f2c1ae] text-[#963d21]' : 'bg-[#edf1ec] border-[#d6dccf] text-[#617064]') }}"
                                        data-target-modal="modal-daftar-ulang" @foreach ($commonData as $key => $val) data-{{ $key }}="{{ $val }}" @endforeach>
                                        <i data-lucide="user-check" class="h-3.5 w-3.5"></i> {{ $p->status_daftar_ulang }}
                                    </button>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-[#edf1ec] border-2 border-[#d6dccf] px-3 py-1.5 text-xs font-bold text-[#617064] cursor-not-allowed">
                                        <i data-lucide="lock" class="h-3.5 w-3.5"></i> {{ $p->status_daftar_ulang }}
                                    </span>
                                @endif
                            </td>

                            {{-- AKSI --}}
                            <td class="whitespace-nowrap align-middle">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.pendaftaran.show', $p) }}" class="inline-flex items-center gap-1 rounded-lg bg-[#0d4a36] border-2 border-[#0d4a36] px-3 py-1.5 text-xs font-bold text-white shadow-md hover:bg-[#176346]">Detail</a>

                                    {{-- ⬇️ SLOT DOWNLOAD — diisi/dikosongkan oleh JS ⬇️ --}}
                                    <span data-cell="download-kartu" class="contents">
                                        @if (in_array($p->status_ujian, ['Terjadwal', 'Ujian Dibuka', 'Sudah Ujian'], true))
                                            <a href="{{ route('admin.pendaftaran.download-kartu', $p) }}"
                                            target="_blank"
                                            title="Download Kartu Ujian"
                                            class="inline-flex items-center justify-center rounded-lg border border-[#9dc4e8] bg-[#eef6ff] p-1.5 text-[#1e4d7b] hover:bg-[#dbe9f7]">
                                                <i data-lucide="download" class="h-3.5 w-3.5"></i>
                                            </a>
                                        @endif
                                    </span>
                                    {{-- ⬆️ SELESAI SLOT DOWNLOAD ⬆️ --}}

                                    {{-- Edit --}}
                                    <a href="{{ route('admin.pendaftaran.edit', $p) }}" class="inline-flex items-center justify-center rounded-lg border border-[#d6dccf] p-1.5 text-[#0d4a36] hover:bg-[#f4f8ee]"><i data-lucide="pencil" class="h-3.5 w-3.5"></i></a>

                                    {{-- Hapus (Super Admin) --}}
                                    @if (auth()->user()->isSuperAdmin())
                                        <button type="button" class="btn-delete inline-flex items-center justify-center rounded-lg border border-[#f2c1ae] bg-[#fff0ea] p-1.5 text-[#963d21] hover:bg-[#ffe0d1]" data-id="{{ $p->id }}" data-nomor="{{ $p->nomor_pendaftaran }}" data-nama="{{ $p->nama_lengkap }}"><i data-lucide="trash-2" class="h-3.5 w-3.5"></i></button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="px-4 py-6 text-center text-sm text-[#617064]">Tidak ada pendaftar {{ $j->nama }} pada halaman ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($items->hasPages())
            <div class="px-5 py-3 border-t {{ $borderCard }} bg-[#fafcf8]">{{ $items->links() }}</div>
        @endif
        <div class="px-5 py-2 text-[10px] text-[#617064] border-t {{ $borderCard }}">Menampilkan {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} pendaftar {{ $j->nama }}</div>
    </div>
@empty
    <div class="rounded-2xl border border-dashed border-[#d6dccf] bg-white p-8 text-center"><i data-lucide="inbox" class="mx-auto h-10 w-10 text-[#d6dccf] mb-2"></i><p class="text-sm text-[#617064]">Belum ada data pendaftar.</p></div>
@endforelse

{{-- TOAST --}}
<div id="toast" class="fixed bottom-5 right-5 z-[100] hidden max-w-sm rounded-xl bg-white border border-[#e1e9da] shadow-2xl px-5 py-4">
    <div class="flex items-start gap-3">
        <div id="toast-icon" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full"><i data-lucide="check" class="h-4 w-4 text-white"></i></div>
        <div class="flex-1 min-w-0"><p id="toast-message" class="text-sm font-semibold text-[#244535]"></p></div>
        <button type="button" onclick="document.getElementById('toast').classList.add('hidden')" class="p-1 hover:bg-[#f4f8ee] rounded"><i data-lucide="x" class="h-4 w-4 text-[#617064]"></i></button>
    </div>
</div>

{{-- ============================================ --}}
{{-- MODALS --}}
{{-- ============================================ --}}

<!-- 1. Modal Verifikasi -->
<div id="modal-verifikasi" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-3 sm:p-4">
    <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden">
        <div class="bg-[#0d4a36] px-5 py-4 text-white flex items-center justify-between">
            <div><p class="text-xs font-bold uppercase tracking-[.14em] text-[#e9d28b]">Tahap 1</p><p id="judul-modal-verifikasi" class="text-sm font-bold mt-0.5 truncate">Verifikasi Berkas</p></div>
            <button type="button" class="btn-close-modal p-1.5 rounded-lg hover:bg-white/10"><i data-lucide="x" class="h-5 w-5"></i></button>
        </div>
        <form id="form-verifikasi" class="p-5 space-y-4 ajax-form">
            @csrf @method('PATCH')
            <div>
                <label class="mb-2 block text-xs font-bold text-[#244535]">Status Verifikasi</label>
                <div class="radio-btn-group">
                    @foreach (['Menunggu Verifikasi', 'Terverifikasi', 'Perlu Perbaikan'] as $s)
                        <input type="radio" name="status_verifikasi" id="verif-{{ Str::slug($s) }}" value="{{ $s }}">
                        <label for="verif-{{ Str::slug($s) }}">{{ $s }}</label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold text-[#244535]">Catatan Verifikasi (opsional)</label>
                <textarea name="catatan_verifikasi" id="input-catatan-verifikasi" rows="3" class="field-control"></textarea>
            </div>
            <button type="submit" class="btn-save w-full rounded-lg bg-[#0d4a36] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#176346]">Simpan Verifikasi</button>
        </form>
    </div>
</div>

<!-- 2. Modal Ujian -->
<div id="modal-ujian" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-3 sm:p-4">
    <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden">
        <div class="bg-[#0d4a36] px-5 py-4 text-white flex items-center justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.14em] text-[#e9d28b]">Tahap 2</p>
                <p id="judul-modal-ujian" class="text-sm font-bold mt-0.5 truncate">Jadwal & Pelaksanaan Ujian</p>
            </div>
            <button type="button" class="btn-close-modal p-1.5 rounded-lg hover:bg-white/10">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>
        <form id="form-ujian" class="p-5 space-y-4 ajax-form">
            @csrf @method('PATCH')

            {{-- Status Ujian --}}
            <div>
                <label class="mb-2 block text-xs font-bold text-[#244535]">Status Ujian</label>
                <div class="radio-btn-group">
                    @foreach (['Belum Dijadwalkan', 'Terjadwal', 'Ujian Dibuka', 'Sudah Ujian'] as $s)
                        <input type="radio" name="status_ujian" id="ujian-{{ Str::slug($s) }}" value="{{ $s }}">
                        <label for="ujian-{{ Str::slug($s) }}">{{ $s }}</label>
                    @endforeach
                </div>
            </div>

            {{-- === SECTION: JENIS UJIAN (tampil di Terjadwal, Ujian Dibuka, Sudah Ujian) === --}}
            <div id="wrap-metode-ujian" class="hidden">
                <label class="mb-2 block text-xs font-bold text-[#244535]">
                    Jenis Ujian <span class="text-red-600">*</span>
                </label>
                <div class="radio-btn-group">
                    {{-- TAMBAHKAN checked DI SINI --}}
                    <input type="radio" name="metode_ujian" id="metode-cbt" value="cbt_internal" checked>
                    <label for="metode-cbt">CBT Internal Sistem</label>

                    <input type="radio" name="metode_ujian" id="metode-link" value="link_eksternal">
                    <label for="metode-link">Link Eksternal (Google Form / Lainnya)</label>
                </div>
            </div>

            {{-- === SECTION: TANGGAL UJIAN (wajib hanya saat Terjadwal) === --}}
            <div id="wrap-tgl-ujian" class="hidden">
                <label class="mb-1.5 block text-xs font-bold text-[#244535]">
                    Tanggal Ujian <span id="tgl-required-star" class="text-red-600">*</span>
                </label>
                <input type="date" name="tanggal_ujian" id="input-tanggal-ujian" class="field-control">
                <p id="hint-tgl-ujian" class="mt-1 text-[11px] text-[#617064]">
                    Tanggal ujian wajib diisi saat penjadwalan.
                </p>
            </div>

            {{-- === SECTION: PILIHAN PAKET CBT === --}}
            <div id="wrap-paket-cbt" class="hidden">
                <label class="mb-1.5 block text-xs font-bold text-[#244535]">
                    Pilih Paket Soal Tahapan Tes (<span id="label-jenjang-cbt"></span>) <span class="text-red-600">*</span>
                </label>
                <div id="container-paket-cbt" class="max-h-48 overflow-y-auto space-y-2 rounded-xl border border-[#d6dccf] bg-[#f8faf5] p-3">
                    <!-- Dinamik via JS -->
                </div>
                <p id="hint-paket-cbt" class="mt-1 text-[11px] text-[#617064]">
                    Centang satu atau beberapa paket soal yang menjadi tahapan ujian santri ini.
                </p>
            </div>

            {{-- === SECTION: LINK UJIAN EKSTERNAL === --}}
            <div id="wrap-link-ujian" class="hidden">
                <label class="mb-1.5 block text-xs font-bold text-[#244535]">
                    Link Ujian (URL) <span class="text-red-600">*</span>
                </label>
                <input type="url" name="link_ujian" id="input-link-ujian" class="field-control" placeholder="https://forms.gle/...">
                <p class="mt-1 text-[11px] text-[#617064]">Link ini hanya bisa diklik santri saat status <strong>Ujian Dibuka</strong>.</p>
            </div>

            {{-- === SECTION: NILAI UJIAN (hanya saat Sudah Ujian) === --}}
            <div id="wrap-nilai-ujian" class="hidden">
                <label class="mb-1.5 block text-xs font-bold text-[#244535]">Nilai Ujian</label>
                <input type="text" name="nilai_ujian" id="input-nilai-ujian" class="field-control" placeholder="Contoh: 88">
            </div>

            <button type="submit" class="btn-save w-full rounded-lg bg-[#0d4a36] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#176346]">Simpan Ujian</button>
        </form>
    </div>
</div>

<!-- 3. Modal Kelulusan -->
<div id="modal-kelulusan" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-3 sm:p-4">
    <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden">
        <div class="bg-[#0d4a36] px-5 py-4 text-white flex items-center justify-between">
            <div><p class="text-xs font-bold uppercase tracking-[.14em] text-[#e9d28b]">Tahap 3</p><p id="judul-modal-kelulusan" class="text-sm font-bold mt-0.5 truncate">Status Kelulusan</p></div>
            <button type="button" class="btn-close-modal p-1.5 rounded-lg hover:bg-white/10"><i data-lucide="x" class="h-5 w-5"></i></button>
        </div>
        <form id="form-kelulusan" class="p-5 space-y-4 ajax-form">
            @csrf @method('PATCH')
            <div>
                <label class="mb-2 block text-xs font-bold text-[#244535]">Status Kelulusan</label>
                <div class="radio-btn-group">
                    @foreach (['Menunggu Hasil', 'Lulus', 'Tidak Lulus'] as $s)
                        <input type="radio" name="status_kelulusan" id="lulus-{{ Str::slug($s) }}" value="{{ $s }}">
                        <label for="lulus-{{ Str::slug($s) }}">{{ $s }}</label>
                    @endforeach
                </div>
            </div>
            <button type="submit" class="btn-save w-full rounded-lg bg-[#0d4a36] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#176346]">Simpan Kelulusan</button>
        </form>
    </div>
</div>

<!-- 4. Modal Daftar Ulang -->
<div id="modal-daftar-ulang" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-3 sm:p-4">
    <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl overflow-hidden">
        <div class="bg-[#0d4a36] px-5 py-4 text-white flex items-center justify-between">
            <div><p class="text-xs font-bold uppercase tracking-[.14em] text-[#e9d28b]">Tahap 4</p><p id="judul-modal-daftar-ulang" class="text-sm font-bold mt-0.5 truncate">Daftar Ulang</p></div>
            <button type="button" class="btn-close-modal p-1.5 rounded-lg hover:bg-white/10"><i data-lucide="x" class="h-5 w-5"></i></button>
        </div>
        <form id="form-daftar-ulang" class="p-5 space-y-4 ajax-form">
            @csrf @method('PATCH')
            <div>
                <label class="mb-2 block text-xs font-bold text-[#244535]">Status Daftar Ulang</label>
                <div class="radio-btn-group">
                    @foreach (['Belum Dibuka', 'Belum Daftar Ulang', 'Sudah Daftar Ulang'] as $s)
                        <input type="radio" name="status_daftar_ulang" id="daftar-{{ Str::slug($s) }}" value="{{ $s }}">
                        <label for="daftar-{{ Str::slug($s) }}">{{ $s }}</label>
                    @endforeach
                </div>
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold text-[#244535]">Link Form (Opsional)</label>
                <input type="url" name="link_daftar_ulang" id="input-link-daftar" class="field-control" placeholder="https://...">
            </div>
            <div>
                <label class="mb-1.5 block text-xs font-bold text-[#244535]">Tanggal Daftar Ulang (Opsional)</label>
                <input type="date" name="tanggal_daftar_ulang" id="input-tgl-daftar" class="field-control">
            </div>
            <button type="submit" class="btn-save w-full rounded-lg bg-[#0d4a36] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#176346]">Simpan Daftar Ulang</button>
        </form>
    </div>
</div>

<!-- Modal Hapus -->
<div id="delete-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl overflow-hidden">
        <div class="bg-[#fff0ea] px-6 py-5 text-center border-b border-[#f2c1ae]">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#963d21] mb-3"><i data-lucide="alert-triangle" class="h-7 w-7 text-white"></i></div>
            <h3 class="display-font text-xl font-bold text-[#963d21]">Hapus Pendaftar?</h3>
            <p class="text-sm text-[#617064] mt-1">Tindakan ini tidak bisa dibatalkan.</p>
        </div>
        <div class="px-6 py-5">
            <div class="rounded-xl bg-[#f8faf5] border border-[#e1e9da] p-4 space-y-2 text-sm">
                <div class="flex justify-between gap-3"><span class="text-[#617064]">Nomor</span><span id="del-nomor" class="font-mono font-bold text-[#0d4a36] text-right"></span></div>
                <div class="flex justify-between gap-3"><span class="text-[#617064]">Nama</span><span id="del-nama" class="font-semibold text-[#0d4a36] text-right"></span></div>
            </div>
            <form id="delete-form" method="POST" class="mt-5 flex flex-wrap gap-2 justify-end">
                @csrf @method('DELETE')
                <button type="button" class="btn-close-modal rounded-lg border border-[#d6dccf] px-4 py-2 text-sm font-semibold text-[#244535] hover:bg-[#f4f8ee]">Batal</button>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-[#963d21] px-4 py-2 text-sm font-bold text-white hover:bg-[#7a2f19]"><i data-lucide="trash-2" class="h-4 w-4"></i> Ya, Hapus</button>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    @foreach ($paginated as $jenjangId => $group)
        function toggleCustomInput_{{ $jenjangId }}(select) {
            const wrapper = document.getElementById('custom_input_wrapper_{{ $jenjangId }}');
            if (select.value === 'custom') {
                wrapper.classList.remove('hidden'); wrapper.classList.add('flex');
                document.getElementById('per_page_custom_{{ $jenjangId }}').focus();
            } else {
                wrapper.classList.add('hidden'); wrapper.classList.remove('flex');
                select.form.submit();
            }
        }
        function submitCustom_{{ $jenjangId }}(form) {
            const customVal = document.getElementById('per_page_custom_{{ $jenjangId }}').value;
            if (customVal > 0) {
                document.getElementById('per_page_select_{{ $jenjangId }}').value = customVal;
                form.submit();
            }
        }
    @endforeach
</script>

<script>
(function () {
    'use strict';

    // ==========================================
    // 1. KONFIGURASI & STATE
    // ==========================================
    const CSRF = document.querySelector('meta[name="csrf-token"]').content;
    const PAKET_BY_JENJANG = @json($paketUjianByJenjang);
    const ROUTES = {
        verifikasi: '{{ route("admin.pendaftaran.verifikasi", ":id") }}',
        ujian: '{{ route("admin.pendaftaran.ujian", ":id") }}',
        kelulusan: '{{ route("admin.pendaftaran.kelulusan", ":id") }}',
        daftarUlang: '{{ route("admin.pendaftaran.daftar-ulang", ":id") }}',
        destroy: '{{ route("admin.pendaftaran.destroy", ":id") }}',
    };

    const state = {};
    let currentPendaftaranId = null;

    document.querySelectorAll('.btn-action').forEach(btn => {
        const id = btn.dataset.id;
        let paketIds = [];
        try {
            paketIds = JSON.parse(btn.dataset.ujianPaketIds || '[]');
        } catch (e) {
            paketIds = [];
        }

        state[id] = {
            id: id,
            jenjang_id: btn.dataset.jenjangId || '',
            jenjang_nama: btn.dataset.jenjangNama || '',
            nomor: btn.dataset.nomor,
            nama: btn.dataset.nama,
            status_pembayaran: btn.dataset.statusPembayaran,
            status_verifikasi: btn.dataset.verifikasi,
            catatan_verifikasi: btn.dataset.catatan,
            status_ujian: btn.dataset.ujian,
            metode_ujian: btn.dataset.metodeUjian || 'cbt_internal',
            ujian_paket_ids: paketIds,
            tanggal_ujian: btn.dataset.tanggalUjian,
            link_ujian: btn.dataset.linkUjian || '',
            nilai_ujian: btn.dataset.nilai,
            status_kelulusan: btn.dataset.kelulusan,
            status_daftar_ulang: btn.dataset.daftarUlang,
            tanggal_daftar_ulang: btn.dataset.tanggalDaftarUlang,
            link_daftar_ulang: btn.dataset.linkDaftarUlang,
            bisa_verifikasi: btn.dataset.bisaVerifikasi,
            bisa_ujian: btn.dataset.bisaUjian,
            bisa_lulus: btn.dataset.bisaLulus,
            bisa_daftar_ulang: btn.dataset.bisaDaftarUlang,
        };
    });

    // ==========================================
    // 2. FUNGSI POPULATE PAKET CBT (Dipindah ke atas)
    // ==========================================
    function populatePaketCbtOptions(jenjangId, jenjangNama, selectedPaketIds) {
        const container = document.getElementById('container-paket-cbt');
        const labelJenjang = document.getElementById('label-jenjang-cbt');
        const hint = document.getElementById('hint-paket-cbt');

        labelJenjang.textContent = jenjangNama || '';
        container.innerHTML = '';

        const list = PAKET_BY_JENJANG[jenjangId] || [];
        if (list.length === 0) {
            hint.innerHTML = `<span class="text-[#963d21] font-semibold">Belum ada paket soal aktif untuk jenjang ${jenjangNama}. Buat dulu di menu Ujian CBT.</span>`;
        } else {
            hint.textContent = 'Centang satu atau beberapa paket soal yang menjadi tahapan ujian santri ini.';

            let selectedArray = [];
            if (Array.isArray(selectedPaketIds)) {
                selectedArray = selectedPaketIds.map(id => String(id));
            } else if (typeof selectedPaketIds === 'string') {
                try {
                    selectedArray = JSON.parse(selectedPaketIds || '[]').map(id => String(id));
                } catch(e) {
                    selectedArray = [];
                }
            }

            list.forEach(p => {
                const isChecked = selectedArray.includes(String(p.id)) ? 'checked' : '';
                const div = document.createElement('label');
                div.className = 'flex items-center gap-2 text-xs font-medium text-[#244535] cursor-pointer p-1.5 rounded hover:bg-[#eef5e9]';
                div.innerHTML = `
                    <input type="checkbox" name="ujian_paket_ids[]" value="${p.id}" ${isChecked} class="rounded border-[#d6dccf] text-[#0d4a36] focus:ring-[#0d4a36]">
                    <span>${p.judul} <span class="text-[10px] text-[#617064]">(${p.soals_count} soal • ${p.durasi_menit} mnt)</span></span>
                `;
                container.appendChild(div);
            });
        }
    }

    // ==========================================
    // 3. FUNGSI UPDATE FIELD UJIAN (Dinamis)
    // ==========================================
    const wrapMetode   = document.getElementById('wrap-metode-ujian');
    const wrapPaketCbt = document.getElementById('wrap-paket-cbt');
    const wrapLink     = document.getElementById('wrap-link-ujian');
    const wrapTgl      = document.getElementById('wrap-tgl-ujian');
    const wrapNilai    = document.getElementById('wrap-nilai-ujian');
    const hintTgl      = document.getElementById('hint-tgl-ujian');
    const starTgl      = document.getElementById('tgl-required-star');

    function updateUjianFields(forcedMetode = null) {
        const checkedStatus = document.querySelector('#form-ujian input[name="status_ujian"]:checked');
        if (!checkedStatus) return;

        const status = checkedStatus.value;
        
        // Tentukan metode (Default CBT jika kosong)
        let metode = forcedMetode;
        if (!metode) {
            const checkedMetode = document.querySelector('#form-ujian input[name="metode_ujian"]:checked');
            metode = checkedMetode ? checkedMetode.value : 'cbt_internal';
        }

        // Paksa radio method terpilih
        const radioToCheck = document.querySelector(`#form-ujian input[name="metode_ujian"][value="${metode}"]`);
        if (radioToCheck) radioToCheck.checked = true;

        // Reset display
        wrapMetode.classList.add('hidden');
        wrapPaketCbt.classList.add('hidden');
        wrapLink.classList.add('hidden');
        wrapTgl.classList.add('hidden');
        wrapNilai.classList.add('hidden');

        // Lepas atribut required secara default
        document.getElementById('input-tanggal-ujian').required = false;

        // ===== Belum Dijadwalkan =====
        if (status === 'Belum Dijadwalkan') {
            document.querySelectorAll('#container-paket-cbt input[type="checkbox"]').forEach(cb => cb.checked = false);
            document.getElementById('input-link-ujian').value = '';
            document.getElementById('input-tanggal-ujian').value = '';
            document.getElementById('input-nilai-ujian').value = '';
            return; // Langsung berhenti di sini
        }

        // ===== Terjadwal =====
        if (status === 'Terjadwal') {
            wrapMetode.classList.remove('hidden');
            wrapTgl.classList.remove('hidden');
            hintTgl.textContent = 'Tanggal ujian wajib diisi saat penjadwalan.';
            starTgl.style.display = 'inline';
            document.getElementById('input-tanggal-ujian').required = true; // Wajib HANYA saat Terjadwal
            return; 
        }
        
        // Terjadwal
        if (status === 'Terjadwal') {
            wrapMetode.classList.remove('hidden');
            wrapTgl.classList.remove('hidden');
            hintTgl.textContent = 'Tanggal ujian wajib diisi saat penjadwalan.';
            starTgl.style.display = 'inline';
            document.getElementById('input-tanggal-ujian').required = true;
            return; 
        }

        // Ujian Dibuka / Sudah Ujian
        wrapMetode.classList.remove('hidden');
        document.getElementById('input-tanggal-ujian').required = false;

        const tglVal = document.getElementById('input-tanggal-ujian').value;
        if (tglVal) {
            wrapTgl.classList.remove('hidden');
            hintTgl.textContent = 'Tanggal ujian yang sudah dijadwalkan sebelumnya.';
            starTgl.style.display = 'none';
        }

        if (metode === 'cbt_internal') {
            wrapPaketCbt.classList.remove('hidden');
        } else {
            wrapLink.classList.remove('hidden');
        }

        if (status === 'Sudah Ujian') {
            wrapNilai.classList.remove('hidden');
        } else {
            document.getElementById('input-nilai-ujian').value = '';
        }
    }

    // ==========================================
    // 4. FUNGSI RENDER ROW TABEL
    // ==========================================
    function renderRow(id) {
        const data = state[id];
        const row = document.querySelector(`tr[data-pendaftaran-id="${id}"]`);
        if (!row || !data) return;

        const renderCell = (cellName, label, targetModal, isLocked, colorClass, icon) => {
            const cell = row.querySelector(`[data-cell="${cellName}"]`);
            if (!cell) return;

            if (isLocked) {
                cell.innerHTML = `<span class="inline-flex items-center gap-1.5 rounded-lg bg-[#edf1ec] border-2 border-[#d6dccf] px-3 py-1.5 text-xs font-bold text-[#617064] cursor-not-allowed"><i data-lucide="lock" class="h-3.5 w-3.5"></i> ${label}</span>`;
            } else {
                let bgClass = 'bg-[#fff2ca] border-[#f0e0a8] text-[#805500]';
                if (colorClass) bgClass = colorClass;

                let dataAttrs = Object.entries(data).map(([k, v]) => {
                    if (k === 'ujian_paket_ids') {
                        const jsonVal = JSON.stringify(Array.isArray(v) ? v : []);
                        return `data-ujian-paket-ids='${jsonVal}'`;
                    }
                    return `data-${k.replace(/_/g, '-')}="${v}"`;
                }).join(' ');

                cell.innerHTML = `
                    <button type="button" class="btn-action inline-flex items-center gap-1.5 rounded-lg border-2 px-3 py-1.5 text-xs font-bold shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all ${bgClass}"
                        data-target-modal="${targetModal}" ${dataAttrs}>
                        <i data-lucide="${icon}" class="h-3.5 w-3.5"></i> ${label}
                    </button>`;
            }
        };

        let verifLabel = data.status_verifikasi;
        let verifColor = data.status_verifikasi === 'Terverifikasi' ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]' : (data.status_verifikasi === 'Perlu Perbaikan' ? 'bg-[#fff0ea] border-[#f2c1ae] text-[#963d21]' : null);
        renderCell('verifikasi', verifLabel, 'modal-verifikasi', data.bisa_verifikasi !== '1', verifColor, 'file-check');

        let ujianLabel = data.nilai_ujian ? `Nilai ${data.nilai_ujian}` : data.status_ujian;
        let ujianColor = data.status_ujian === 'Sudah Ujian'
            ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]'
            : (data.status_ujian === 'Ujian Dibuka'
                ? 'bg-[#f3e8ff] border-[#d8b4fe] text-[#6b21a8]'
                : (data.status_ujian === 'Terjadwal' ? 'bg-[#e0f2fe] border-[#bae6fd] text-[#0369a1]' : null));
        renderCell('ujian', ujianLabel, 'modal-ujian', data.bisa_ujian !== '1', ujianColor, 'clipboard-list');

        let lulusColor = data.status_kelulusan === 'Lulus' ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]' : (data.status_kelulusan === 'Tidak Lulus' ? 'bg-[#fff0ea] border-[#f2c1ae] text-[#963d21]' : null);
        renderCell('kelulusan', data.status_kelulusan, 'modal-kelulusan', data.bisa_lulus !== '1', lulusColor, 'award');

        let daftarColor = data.status_daftar_ulang === 'Sudah Daftar Ulang' ? 'bg-[#e8f4df] border-[#b9dca8] text-[#175b31]' : (data.status_daftar_ulang === 'Belum Daftar Ulang' ? 'bg-[#fff0ea] border-[#f2c1ae] text-[#963d21]' : null);
        renderCell('daftar-ulang', data.status_daftar_ulang, 'modal-daftar-ulang', data.bisa_daftar_ulang !== '1', daftarColor, 'user-check');

        const downloadSlot = row.querySelector('[data-cell="download-kartu"]');
        if (downloadSlot) {
            const statusUjian = data.status_ujian || '';
            const bolehDownload = ['Terjadwal', 'Ujian Dibuka', 'Sudah Ujian'].includes(statusUjian);
            if (bolehDownload) {
                const downloadUrl = '{{ route("admin.pendaftaran.download-kartu", ":id") }}'.replace(':id', id);
                downloadSlot.innerHTML = `<a href="${downloadUrl}" target="_blank" title="Download Kartu Ujian" class="inline-flex items-center justify-center rounded-lg border border-[#9dc4e8] bg-[#eef6ff] p-1.5 text-[#1e4d7b] hover:bg-[#dbe9f7]"><i data-lucide="download" class="h-3.5 w-3.5"></i></a>`;
            } else {
                downloadSlot.innerHTML = '';
            }
        }
        if (window.lucide) lucide.createIcons();
    }

    // ==========================================
    // 5. FUNGSI TOAST
    // ==========================================
    const toast = document.getElementById('toast');
    const toastIcon = document.getElementById('toast-icon');
    const toastMessage = document.getElementById('toast-message');
    let toastTimeout;
    function showToast(message, type = 'success') {
        clearTimeout(toastTimeout);
        toastIcon.className = 'flex h-8 w-8 shrink-0 items-center justify-center rounded-full ' + (type === 'success' ? 'bg-[#5d9f3f]' : 'bg-[#963d21]');
        toastIcon.innerHTML = type === 'success' ? '<i data-lucide="check" class="h-4 w-4 text-white"></i>' : '<i data-lucide="x" class="h-4 w-4 text-white"></i>';
        toastMessage.textContent = message;
        toast.classList.remove('hidden');
        if (window.lucide) lucide.createIcons();
        toastTimeout = setTimeout(() => toast.classList.add('hidden'), 3500);
    }

    // ==========================================
    // 6. EVENT LISTENER: BUKA MODAL
    // ==========================================
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-action');
        if (!btn) return;

        const id = btn.dataset.id;
        const data = state[id];
        const targetModalId = btn.dataset.targetModal;
        const modal = document.getElementById(targetModalId);

        if (!modal) return;

        currentPendaftaranId = id;
        if (modal.querySelector('form')) modal.querySelector('form').reset();

        if (targetModalId === 'modal-verifikasi') {
            document.getElementById('judul-modal-verifikasi').textContent = data.nama + ' — ' + data.nomor;
            const radio = document.querySelector(`#form-verifikasi input[value="${data.status_verifikasi}"]`);
            if (radio) radio.checked = true;
            document.getElementById('input-catatan-verifikasi').value = data.catatan_verifikasi;
            document.getElementById('form-verifikasi').action = ROUTES.verifikasi.replace(':id', id);
        }
        else if (targetModalId === 'modal-ujian') {
            document.getElementById('judul-modal-ujian').textContent = data.nama + ' — ' + data.nomor;
            
            const radioStatus = document.querySelector(`#form-ujian input[name="status_ujian"][value="${data.status_ujian}"]`);
            if (radioStatus) radioStatus.checked = true;

            populatePaketCbtOptions(data.jenjang_id, data.jenjang_nama, data.ujian_paket_ids);
            document.getElementById('input-link-ujian').value = data.link_ujian || '';
            document.getElementById('input-tanggal-ujian').value = data.tanggal_ujian || '';
            document.getElementById('input-nilai-ujian').value = data.nilai_ujian || '';
            document.getElementById('form-ujian').action = ROUTES.ujian.replace(':id', id);

            updateUjianFields('cbt_internal');
        }
        else if (targetModalId === 'modal-kelulusan') {
            document.getElementById('judul-modal-kelulusan').textContent = data.nama + ' — ' + data.nomor;
            const radio = document.querySelector(`#form-kelulusan input[value="${data.status_kelulusan}"]`);
            if (radio) radio.checked = true;
            document.getElementById('form-kelulusan').action = ROUTES.kelulusan.replace(':id', id);
        }
        else if (targetModalId === 'modal-daftar-ulang') {
            document.getElementById('judul-modal-daftar-ulang').textContent = data.nama + ' — ' + data.nomor;
            const radio = document.querySelector(`#form-daftar-ulang input[value="${data.status_daftar_ulang}"]`);
            if (radio) radio.checked = true;
            document.getElementById('input-link-daftar').value = data.link_daftar_ulang;
            document.getElementById('input-tgl-daftar').value = data.tanggal_daftar_ulang;
            document.getElementById('form-daftar-ulang').action = ROUTES.daftarUlang.replace(':id', id);
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
        if (window.lucide) lucide.createIcons();
    });

    // ==========================================
    // 7. EVENT LISTENER: TUTUP MODAL
    // ==========================================
    function closeAllModals() {
        document.querySelectorAll('.fixed.inset-0').forEach(m => {
            m.classList.add('hidden'); m.classList.remove('flex');
        });
        document.body.style.overflow = '';
        currentPendaftaranId = null;
    }
    document.querySelectorAll('.btn-close-modal').forEach(b => b.addEventListener('click', closeAllModals));
    document.querySelectorAll('.fixed.inset-0').forEach(m => {
        m.addEventListener('click', function(e) { if (e.target === this) closeAllModals(); });
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAllModals(); });

    // ==========================================
    // 8. EVENT LISTENER: RADIO BUTTON UJIAN
    // ==========================================
    document.querySelectorAll('#form-ujian input[name="status_ujian"], #form-ujian input[name="metode_ujian"]')
        .forEach(r => r.addEventListener('change', () => updateUjianFields()));

    // ==========================================
    // 9. SUBMIT AJAX
    // ==========================================
    document.querySelectorAll('.ajax-form').forEach(form => {
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            const submitBtn = form.querySelector('.btn-save');
            const originalText = submitBtn.textContent;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
                    body: new FormData(form),
                });
                const data = await res.json();

                if (data.success) {
                    state[currentPendaftaranId] = data.data;
                    renderRow(currentPendaftaranId);
                    closeAllModals();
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

    // ==========================================
    // 10. HAPUS PENDAFTAR
    // ==========================================
    const deleteModal = document.getElementById('delete-modal');
    document.addEventListener('click', function (e) {
        const delBtn = e.target.closest('.btn-delete');
        if (delBtn) {
            document.getElementById('delete-form').action = ROUTES.destroy.replace(':id', delBtn.dataset.id);
            document.getElementById('del-nomor').textContent = delBtn.dataset.nomor;
            document.getElementById('del-nama').textContent = delBtn.dataset.nama;
            deleteModal.classList.remove('hidden'); deleteModal.classList.add('flex');
            document.body.style.overflow = 'hidden';
            if (window.lucide) lucide.createIcons();
        }
    });

})();
</script>
@endpush