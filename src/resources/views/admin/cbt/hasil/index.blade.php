@extends('layouts.admin')

@section('title', 'Hasil Ujian CBT')
@section('page-title', 'Hasil Ujian CBT')
@section('page-subtitle', 'Rekapitulasi nilai dan analisis pengerjaan ujian CBT santri multi-paket')

@section('content')
<div x-data="{
    modalReset: false,
    resetAction: '',
    resetNama: '',
    resetNomor: '',
    bukaReset(actionUrl, nama, nomor) {
        this.resetAction = actionUrl;
        this.resetNama = nama;
        this.resetNomor = nomor;
        this.modalReset = true;
    }
}" class="space-y-5">

    {{-- KARTU RINGKASAN STATISTIK --}}
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-xl border border-[#e1e9da] bg-white p-4 shadow-sm flex items-center gap-3.5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#edf1ec] text-[#0d4a36]">
                <i data-lucide="users" class="h-5 w-5"></i>
            </div>
            <div>
                <p class="text-xs text-[#617064]">Total Peserta CBT</p>
                <p class="text-xl font-bold text-[#0d4a36]">{{ $stats['total_peserta'] }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-[#e1e9da] bg-white p-4 shadow-sm flex items-center gap-3.5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#fff2ca] text-[#805500]">
                <i data-lucide="clock" class="h-5 w-5"></i>
            </div>
            <div>
                <p class="text-xs text-[#617064]">Sedang Mengerjakan</p>
                <p class="text-xl font-bold text-[#805500]">{{ $stats['sedang_ujian'] }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-[#e1e9da] bg-white p-4 shadow-sm flex items-center gap-3.5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#e8f4df] text-[#175b31]">
                <i data-lucide="check-circle-2" class="h-5 w-5"></i>
            </div>
            <div>
                <p class="text-xs text-[#617064]">Selesai Ujian</p>
                <p class="text-xl font-bold text-[#175b31]">{{ $stats['selesai'] }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-[#e1e9da] bg-white p-4 shadow-sm flex items-center gap-3.5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#0d4a36] text-[#d8ae45]">
                <i data-lucide="award" class="h-5 w-5"></i>
            </div>
            <div>
                <p class="text-xs text-[#617064]">Rata-Rata Skor</p>
                <p class="text-xl font-bold text-[#0d4a36]">{{ $stats['rata_rata'] }}</p>
            </div>
        </div>
    </div>

    {{-- FILTER PENCARIAN --}}
    <form method="GET" action="{{ route('admin.cbt.hasil.index') }}" class="rounded-2xl border border-[#e1e9da] bg-white p-4 sm:p-5 shadow-sm">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-xs font-bold text-[#244535]">Cari Santri</label>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Nama, nomor pendaftaran, NISN..." class="field-control text-sm">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold text-[#244535]">Jenjang</label>
                <select name="jenjang_id" class="field-control text-sm">
                    <option value="">Semua Jenjang</option>
                    @foreach ($jenjangs as $j)
                        <option value="{{ $j->id }}" @selected(request('jenjang_id') == $j->id)>{{ $j->nama }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold text-[#244535]">Paket Soal</label>
                <select name="ujian_paket_id" class="field-control text-sm">
                    <option value="">Semua Paket</option>
                    @foreach ($pakets as $pkt)
                        <option value="{{ $pkt->id }}" @selected(request('ujian_paket_id') == $pkt->id)>
                            [{{ $pkt->jenjang?->kode }}] {{ $pkt->judul }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold text-[#244535]">Status Ujian</label>
                <select name="status" class="field-control text-sm">
                    <option value="" @selected(request('status') === '')>Semua Status</option>
                    <option value="selesai" @selected(request('status', 'selesai') === 'selesai')>Selesai</option>
                    <option value="sedang_ujian" @selected(request('status') === 'sedang_ujian')>Sedang Mengerjakan</option>
                </select>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-[#0d4a36] px-4 py-2 text-xs font-bold text-white hover:bg-[#176346]">
                <i data-lucide="search" class="h-4 w-4"></i> Filter Hasil
            </button>
            @if (request()->hasAny(['q', 'jenjang_id', 'ujian_paket_id', 'status']))
                <a href="{{ route('admin.cbt.hasil.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-[#d6dccf] px-3.5 py-2 text-xs font-semibold text-[#244535] hover:bg-[#f4f8ee]">
                    <i data-lucide="x" class="h-3.5 w-3.5"></i> Reset
                </a>
            @endif
            <a href="{{ route('admin.cbt.hasil.export', request()->query()) }}" class="inline-flex items-center gap-2 rounded-lg border border-[#0d4a36] px-4 py-2 text-xs font-bold text-[#0d4a36] hover:bg-[#f4f8ee] sm:ml-auto">
                <i data-lucide="download" class="h-4 w-4"></i> Export Rekap CSV
            </a>
        </div>
    </form>

    {{-- TABEL REKAPITULASI HASIL UJIAN CBT (MULTI-PAKET) --}}
    <div class="rounded-2xl border border-[#dce6d3] bg-white shadow-sm overflow-hidden">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="w-12 text-center">No</th>
                        <th>Santri</th>
                        <th>Jenjang</th>
                        <th>Progres Paket & Rincian Nilai (Multi-Paket)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pendaftars as $index => $p)
                        <tr>
                            <td class="text-center font-mono text-xs text-[#617064]">{{ $pendaftars->firstItem() + $index }}</td>
                            <td>
                                <p class="font-bold text-[#0d4a36]">{{ $p->nama_lengkap ?? '—' }}</p>
                                <p class="font-mono text-xs text-[#617064]">{{ $p->nomor_pendaftaran }}</p>
                            </td>
                            <td>
                                <span class="inline-block rounded bg-[#eef5e9] px-2 py-0.5 text-[10px] font-bold uppercase text-[#0d4a36]">
                                    {{ $p->jenjang?->nama ?? '-' }}
                                </span>
                            </td>
                            <td>
                                <div class="space-y-2 py-1">
                                    @forelse ($p->ujianSesis as $sesi)
                                        @php
                                            $selesai = $sesi->status === 'selesai';
                                            $skorTampil = fmod((float)$sesi->skor_akhir, 1) == 0
                                                ? (int) $sesi->skor_akhir
                                                : number_format((float)$sesi->skor_akhir, 2);
                                            $jenisSesi = $sesi->jawabans->first()?->snapshot_soal['jenis'] ?? null;
                                        @endphp
                                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#e1e9da] bg-[#fafcf8] p-2.5 text-xs">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-2">
                                                    <span class="font-bold text-[#0d4a36]">{{ $sesi->paket?->judul ?? $sesi->judul_paket_snapshot ?? 'Paket Soal' }}</span>
                                                    @if ($selesai)
                                                        <span class="status-chip status-success text-[10px]">Selesai</span>
                                                    @else
                                                        <span class="status-chip status-pending text-[10px]">Sedang Mengerjakan</span>
                                                    @endif
                                                </div>
                                                <p class="text-[11px] text-[#617064] mt-0.5">
                                                    Mulai: <strong>{{ $sesi->waktu_mulai?->format('d/m/Y H:i') }}</strong>
                                                    @if ($sesi->waktu_submit)
                                                        | Selesai: <strong>{{ $sesi->waktu_submit->format('H:i') }}</strong>
                                                    @endif
                                                </p>
                                            </div>

                                            <div class="flex items-center gap-3">
                                                @if ($selesai)
                                                    @if ($jenisSesi === 'uraian')
                                                        <span class="hidden md:inline-flex rounded bg-amber-100 text-amber-800 px-2 py-0.5 text-[10px] font-bold">
                                                            {{ $sesi->jumlah_kosong }} Kosong • Koreksi Manual
                                                        </span>
                                                    @elseif ($jenisSesi === 'angket')
                                                        @php
                                                            $totalButirAngket = $sesi->jawabans->count();
                                                            $terjawabAngket = max(0, $totalButirAngket - (int) $sesi->jumlah_kosong);
                                                        @endphp
                                                        <span class="hidden md:inline-flex rounded bg-purple-100 text-purple-800 px-2 py-0.5 text-[10px] font-bold">
                                                            Terjawab {{ $terjawabAngket }}/{{ $totalButirAngket }} Butir
                                                            @if ($sesi->jumlah_kosong > 0)
                                                                ({{ $sesi->jumlah_kosong }} Kosong)
                                                            @endif
                                                        </span>
                                                    @else
                                                        <div class="hidden md:flex items-center gap-1 font-bold">
                                                            <span class="rounded bg-emerald-100 text-emerald-800 px-1.5 py-0.5 text-[10px]" title="Benar">{{ $sesi->jumlah_benar }}B</span>
                                                            <span class="rounded bg-rose-100 text-rose-800 px-1.5 py-0.5 text-[10px]" title="Salah">{{ $sesi->jumlah_salah }}S</span>
                                                            <span class="rounded bg-gray-100 text-gray-700 px-1.5 py-0.5 text-[10px]" title="Kosong">{{ $sesi->jumlah_kosong }}K</span>
                                                        </div>
                                                    @endif

                                                    <span class="inline-flex items-center justify-center rounded-lg bg-[#0d4a36] px-2.5 py-1 text-xs font-extrabold text-[#e9d28b]">
                                                        Skor: {{ $skorTampil }}
                                                    </span>
                                                @else
                                                    <span class="text-[11px] text-[#617064] italic">Belum disubmit</span>
                                                @endif

                                                <div class="flex items-center gap-1">
                                                    <a href="{{ route('admin.cbt.hasil.show', $sesi) }}"
                                                       class="inline-flex items-center gap-1 rounded-lg bg-[#5d9f3f] px-2.5 py-1 text-[11px] font-bold text-white hover:bg-[#4c8632]" title="Lihat Rincian Jawaban">
                                                        <i data-lucide="eye" class="h-3 w-3"></i> Rincian
                                                    </a>

                                                    @if (auth()->user()->role === 'super_admin')
                                                        <button type="button"
                                                                @click="bukaReset('{{ route('admin.cbt.hasil.reset', $sesi) }}', @js($p->nama_lengkap ?? 'Peserta'), @js($p->nomor_pendaftaran ?? '-'))"
                                                                class="rounded-lg border border-[#f2c1ae] p-1 text-[#963d21] hover:bg-[#fff0ea] transition"
                                                                title="Hapus Hasil & Reset Ujian Paket Ini">
                                                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @empty
                                        <p class="text-xs text-amber-700 italic bg-amber-50 border border-amber-200 rounded-lg p-2">Belum ada sesi pengerjaan paket ujian untuk peserta ini.</p>
                                    @endforelse
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 text-center text-sm text-[#617064]">
                                Belum ada data pengerjaan ujian CBT santri.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pendaftars->hasPages())
            <div class="px-5 py-3 border-t border-[#e1e9da] bg-[#fafcf8]">
                {{ $pendaftars->links() }}
            </div>
        @endif
    </div>

    {{-- MODAL KONFIRMASI HAPUS HASIL & RESET UJIAN (KHUSUS SUPER ADMIN) --}}
    <template x-teleport="body">
        <div x-show="modalReset"
             x-cloak
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 backdrop-blur-[1px] p-4">
            <div @click.away="modalReset = false"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 class="w-full max-w-md rounded-2xl bg-white shadow-2xl border border-[#f2c1ae] overflow-hidden">

                {{-- Header Peringatan --}}
                <div class="bg-[#963d21] px-6 py-5 text-white text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white/15 border border-white/25 mb-2.5">
                        <i data-lucide="alert-triangle" class="h-6 w-6 text-[#ffd89b]"></i>
                    </div>
                    <span class="inline-block rounded-full bg-black/25 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-widest text-[#ffd89b] mb-1">
                        Otoritas Super Admin
                    </span>
                    <h3 class="display-font text-lg font-bold">Hapus Hasil & Reset Ujian?</h3>
                </div>

                {{-- Konten Detail Peserta --}}
                <div class="p-6 space-y-4">
                    <div class="rounded-xl bg-[#fff8f5] border border-[#f2c1ae] p-3.5 text-center">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#963d21]">Peserta Ujian</p>
                        <p class="text-base font-bold text-[#193128] mt-0.5" x-text="resetNama"></p>
                        <p class="font-mono text-xs text-[#617064]" x-text="resetNomor"></p>
                    </div>

                    <ul class="space-y-1.5 text-xs text-[#536057] list-disc pl-5 leading-5">
                        <li>Seluruh <strong>rekaman jawaban dan skor akhir sesi paket</strong> ini akan dihapus permanen.</li>
                        <li>Status ujian peserta akan dikembalikan ke <strong>Ujian Dibuka</strong> untuk paket terkait.</li>
                    </ul>

                    <form method="POST" :action="resetAction" class="flex gap-2.5 pt-2 border-t border-[#edf0e9]">
                        @csrf
                        @method('DELETE')
                        <button type="button"
                                @click="modalReset = false"
                                class="flex-1 rounded-xl border border-[#d6dccf] px-4 py-2.5 text-xs font-bold text-[#365143] hover:bg-[#f4f8ee] transition">
                            Batal
                        </button>
                        <button type="submit"
                                class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#963d21] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#7a2f19] transition shadow-md">
                            <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                            Ya, Hapus & Reset
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection