@extends('layouts.admin')

@section('title', 'Hasil Ujian')
@section('page-title', 'Hasil Ujian Santri')
@section('page-subtitle', 'Rekapitulasi nilai ujian CBT Internal dan penilaian manual Link Eksternal')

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
                <p class="text-xs text-[#617064]">Total Peserta Ujian</p>
                <p class="text-xl font-bold text-[#0d4a36]">{{ $stats['total_peserta'] }}</p>
            </div>
        </div>

        <div class="rounded-xl border border-[#e1e9da] bg-white p-4 shadow-sm flex items-center gap-3.5">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#fff2ca] text-[#805500]">
                <i data-lucide="clock" class="h-5 w-5"></i>
            </div>
            <div>
                <p class="text-xs text-[#617064]">Sedang / Dibuka</p>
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
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <div class="sm:col-span-2">
                <label class="mb-1.5 block text-xs font-bold text-[#244535]">Cari Santri</label>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Nama, nomor pendaftaran, NISN..." class="field-control text-sm">
            </div>

            <div>
                <label class="mb-1.5 block text-xs font-bold text-[#244535]">Metode Ujian</label>
                <select name="metode_ujian" class="field-control text-sm">
                    <option value="">Semua Metode</option>
                    <option value="cbt_internal" @selected(request('metode_ujian') === 'cbt_internal')>CBT Internal</option>
                    <option value="link_eksternal" @selected(request('metode_ujian') === 'link_eksternal')>Link Eksternal</option>
                </select>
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
                <label class="mb-1.5 block text-xs font-bold text-[#244535]">Paket Soal CBT</label>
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
                        <option value="selesai" @selected(request('status') === 'selesai')>Selesai</option>
                        <option value="sedang_ujian" @selected(request('status') === 'sedang_ujian')>Sedang / Dibuka</option>
                    </select>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-[#0d4a36] px-4 py-2 text-xs font-bold text-white hover:bg-[#176346]">
                <i data-lucide="search" class="h-4 w-4"></i> Filter Hasil
            </button>
            @if (request()->hasAny(['q', 'metode_ujian', 'jenjang_id', 'ujian_paket_id', 'status']))
                <a href="{{ route('admin.cbt.hasil.index') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-[#d6dccf] px-3.5 py-2 text-xs font-semibold text-[#244535] hover:bg-[#f4f8ee]">
                    <i data-lucide="x" class="h-3.5 w-3.5"></i> Reset
                </a>
            @endif
            <a href="{{ route('admin.cbt.hasil.export', request()->query()) }}" class="inline-flex items-center gap-2 rounded-lg border border-[#0d4a36] px-4 py-2 text-xs font-bold text-[#0d4a36] hover:bg-[#f4f8ee] sm:ml-auto">
                <i data-lucide="download" class="h-4 w-4"></i> Export Rekap CSV
            </a>
        </div>
    </form>

    {{-- TABEL REKAPITULASI HASIL UJIAN --}}
    <div class="rounded-2xl border border-[#dce6d3] bg-white shadow-sm overflow-hidden">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="w-12 text-center">No</th>
                        <th>Santri</th>
                        <th>Jenjang & Metode</th>
                        <th>Rincian Paket / Nilai Manual</th>
                        <th class="w-36 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pendaftars as $index => $p)
                        @php
                            $isEksternal = ($p->metode_ujian ?? 'link_eksternal') === 'link_eksternal';
                        @endphp
                        <tr>
                            <td class="text-center font-mono text-xs text-[#617064]">{{ $pendaftars->firstItem() + $index }}</td>
                            <td>
                                <p class="font-bold text-[#0d4a36]">{{ $p->nama_lengkap ?? '—' }}</p>
                                <p class="font-mono text-xs text-[#617064]">{{ $p->nomor_pendaftaran }}</p>
                            </td>
                            <td class="space-y-1">
                                <span class="inline-block rounded bg-[#eef5e9] px-2 py-0.5 text-[10px] font-bold uppercase text-[#0d4a36]">
                                    {{ $p->jenjang?->nama ?? '-' }}
                                </span>
                                <div>
                                    @if ($isEksternal)
                                        <span class="inline-block rounded bg-amber-100 px-2 py-0.5 text-[10px] font-bold text-amber-800">
                                            Link Eksternal
                                        </span>
                                    @else
                                        <span class="inline-block rounded bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-700">
                                            CBT Internal
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($isEksternal)
                                    <div class="flex flex-wrap items-center gap-2 py-1 text-xs">
                                        <span class="rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 font-semibold text-[#1e4d75]">
                                            Nilai Manual:
                                            <strong class="font-mono text-[#0d4a36]">{{ filled($p->nilai_ujian) ? $p->nilai_ujian : 'Belum diinput' }}</strong>
                                        </span>
                                        <span class="rounded-lg border border-[#e1e9da] bg-[#fafcf8] px-2.5 py-1 text-[11px] font-semibold text-[#617064]">
                                            Status: {{ $p->status_ujian }}
                                        </span>
                                        @if ($p->link_ujian)
                                            <a href="{{ $p->link_ujian }}" target="_blank" rel="noopener" class="rounded-lg border border-[#d6dccf] bg-white px-2.5 py-1 text-[11px] font-bold text-[#0d4a36] hover:bg-[#f4f8ee]">
                                                Buka Link
                                            </a>
                                        @endif
                                    </div>
                                @else
                                    <div class="flex flex-wrap gap-2 py-1">
                                        @forelse ($p->ujianSesis as $sesi)
                                            @php
                                                $isChecklistSesi = ($sesi->paket?->kategori_ujian ?? '') === 'checklist'
                                                    || $sesi->jawabans->contains(fn ($j) => (($j->snapshot_soal['jenis'] ?? '') === 'checklist'));

                                                $jumlahDipilihChecklist = 0;
                                                if ($isChecklistSesi) {
                                                    foreach ($sesi->jawabans as $jChk) {
                                                        if ((($jChk->snapshot_soal['jenis'] ?? '') === 'checklist')) {
                                                            $rawC = $jChk->jawaban_dipilih;
                                                            $arrC = is_array($rawC)
                                                                ? $rawC
                                                                : ((is_string($rawC) && str_starts_with(trim($rawC), '['))
                                                                    ? (json_decode($rawC, true) ?? [])
                                                                    : array_filter(array_map('trim', explode(',', (string) $rawC))));
                                                            $jumlahDipilihChecklist += count($arrC);
                                                        }
                                                    }
                                                }

                                                $skorTampil = fmod((float)$sesi->skor_akhir, 1) == 0 ? (int)$sesi->skor_akhir : number_format((float)$sesi->skor_akhir, 2);
                                            @endphp
                                            <div class="flex items-center gap-2 rounded-lg border border-[#e1e9da] bg-[#fafcf8] px-2.5 py-1.5 text-xs">
                                                <span class="font-bold text-[#0d4a36] truncate max-w-[150px]" title="{{ $sesi->paket?->judul ?? 'Paket' }}">
                                                    {{ $sesi->paket?->judul ?? 'Paket' }}
                                                </span>
                                                @if ($isChecklistSesi)
                                                    @if ($sesi->status === 'selesai')
                                                        <span class="rounded bg-teal-100 px-1.5 py-0.5 text-[10px] font-bold text-teal-800">
                                                            Checklist ({{ $jumlahDipilihChecklist }} dipilih)
                                                        </span>
                                                    @else
                                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-amber-800">Mengerjakan</span>
                                                    @endif
                                                @else
                                                    @if ($sesi->status === 'selesai')
                                                        <span class="rounded bg-[#0d4a36] px-1.5 text-[10px] font-bold text-[#e9d28b]">{{ $skorTampil }}</span>
                                                    @else
                                                        <span class="rounded bg-amber-100 px-1.5 text-[10px] font-bold text-amber-800">Mengerjakan</span>
                                                    @endif
                                                @endif
                                            </div>
                                        @empty
                                            <p class="text-xs text-amber-700 italic">Belum ada sesi paket CBT.</p>
                                        @endforelse
                                    </div>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="flex flex-col gap-1.5">
                                    <a href="{{ route('admin.cbt.hasil.show', $p) }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-[#5d9f3f] px-3 py-2 text-xs font-bold text-white hover:bg-[#4c8632] transition shadow-sm w-full justify-center">
                                        <i data-lucide="{{ $isEksternal ? 'edit-3' : 'eye' }}" class="h-3.5 w-3.5"></i>
                                        {{ $isEksternal ? 'Input Nilai' : 'Detail Nilai' }}
                                    </a>

                                    {{-- ✅ Tombol Hapus/Reset: Super admin, baik CBT maupun Eksternal --}}
                                    @if (in_array(strtolower(auth()->user()->role), ['super_admin', 'superadmin', 'super admin']))
                                        @php
                                            $sesiTerakhir = $p->ujianSesis->sortByDesc('created_at')->first();
                                            $resetRoute = $isEksternal 
                                                ? route('admin.cbt.hasil.reset-eksternal', $p) 
                                                : ($sesiTerakhir ? route('admin.cbt.hasil.reset', $sesiTerakhir) : null);
                                        @endphp
                                        
                                        @if ($resetRoute)
                                            <button type="button"
                                                    @click="bukaReset(
                                                        '{{ $resetRoute }}',
                                                        '{{ addslashes($p->nama_lengkap ?? '—') }}',
                                                        '{{ $p->nomor_pendaftaran }}'
                                                    )"
                                                    class="inline-flex items-center gap-1.5 rounded-lg border border-[#f2c1ae] bg-[#fff8f5] px-3 py-2 text-xs font-bold text-[#963d21] hover:bg-[#fdeee7] transition w-full justify-center">
                                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                                Hapus / Reset
                                            </button>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-sm text-[#617064]">Belum ada data hasil ujian santri.</td>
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

                <div class="bg-[#963d21] px-6 py-5 text-white text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white/15 border border-white/25 mb-2.5">
                        <i data-lucide="alert-triangle" class="h-6 w-6 text-[#ffd89b]"></i>
                    </div>
                    <span class="inline-block rounded-full bg-black/25 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-widest text-[#ffd89b] mb-1">
                        Otoritas Super Admin
                    </span>
                    <h3 class="display-font text-lg font-bold">Hapus Hasil & Reset Ujian?</h3>
                </div>

                <div class="p-6 space-y-4">
                    <div class="rounded-xl bg-[#fff8f5] border border-[#f2c1ae] p-3.5 text-center">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#963d21]">Peserta Ujian</p>
                        <p class="text-base font-bold text-[#193128] mt-0.5" x-text="resetNama"></p>
                        <p class="font-mono text-xs text-[#617064]" x-text="resetNomor"></p>
                    </div>

                    <ul class="space-y-1.5 text-xs text-[#536057] list-disc pl-5 leading-5">
                        <li>Seluruh rekaman jawaban dan <strong>nilai/skor akhir</strong> peserta ini akan dihapus.</li>
                        <li>Status ujian peserta akan dikembalikan ke <strong>Ujian Dibuka</strong>.</li>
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