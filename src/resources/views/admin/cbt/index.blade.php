@extends('layouts.admin')

@section('title', 'Ujian CBT & Bank Soal')
@section('page-title', 'Ujian CBT & Bank Soal')
@section('page-subtitle', 'Kelola paket soal ujian seleksi berdasarkan jenjang pendidikan')

@section('content')
@php
    $kategoriLabels = [
        'pilihan_ganda' => 'Pilihan Ganda',
        'pg_kompleks'   => 'PG Kompleks',
        'benar_salah'   => 'Benar / Salah',
        'angket'        => 'Angket / Kuesioner',
        'uraian'        => 'Soal Uraian',
        'checklist'     => 'Checklist',
    ];
@endphp

<div x-data="{
    modalTambah: false,
    modalEdit: false,

    formJenjangId: '',
    formJenjangNama: '',

    editAction: '',
    editJudul: '',
    editDeskripsi: '',
    editDurasi: 60,
    editAcakSoal: false,
    editAcakOpsi: false,
    editAktif: true,

    bukaTambah(jenjangId, jenjangNama) {
        this.formJenjangId = jenjangId;
        this.formJenjangNama = jenjangNama;
        this.modalTambah = true;
    },
    bukaEdit(paket, actionUrl) {
        this.editAction = actionUrl;
        this.editJudul = paket.judul;
        this.editDeskripsi = paket.deskripsi || '';
        this.editDurasi = paket.durasi_menit;
        this.editAcakSoal = Boolean(paket.acak_soal);
        this.editAcakOpsi = Boolean(paket.acak_opsi);
        this.editAktif = Boolean(paket.aktif);
        this.modalEdit = true;
    }
}">
    <div class="space-y-6">
        @foreach ($jenjangs as $jenjang)
            @php
                $isSma = str_contains(strtolower($jenjang->nama), 'sma');
            @endphp
            <div class="rounded-2xl border border-[#dce6d3] bg-white shadow-sm overflow-hidden">
                {{-- Header Card Jenjang --}}
                <div class="px-4 sm:px-5 py-4 bg-[#f4f8ee] border-b border-[#dce6d3] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#0d4a36] text-[#e9d28b] font-bold text-sm uppercase">
                            {{ $jenjang->kode }}
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="display-font text-base sm:text-lg font-bold text-[#0d4a36]">{{ $jenjang->nama }}</h2>
                                <span class="rounded-full bg-[#e8f4df] border border-[#b9dca8] px-2.5 py-0.5 text-[11px] font-bold text-[#175b31]">
                                    {{ $isSma ? 'Pilihan Ganda A–E (5 Opsi)' : 'Pilihan Ganda A–D (4 Opsi)' }}
                                </span>
                            </div>
                            <p class="text-xs text-[#617064] mt-0.5">Total {{ $jenjang->ujianPakets->count() }} paket soal tersedia</p>
                        </div>
                    </div>

                    <button type="button"
                            @click="bukaTambah('{{ $jenjang->id }}', '{{ $jenjang->nama }}')"
                            class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0d4a36] px-4 py-2.5 sm:py-2 text-xs font-bold text-white hover:bg-[#073528] transition uppercase w-full sm:w-auto">
                        <i data-lucide="plus-circle" class="h-4 w-4 text-[#d8ae45]"></i>
                        Buat Paket Soal {{ $jenjang->kode }}
                    </button>
                </div>

                @if ($jenjang->ujianPakets->isEmpty())
                    <div class="p-8 text-center text-sm text-[#617064]">
                        Belum ada paket soal CBT untuk jenjang <strong>{{ $jenjang->nama }}</strong>. Klik tombol di atas untuk membuat paket pertama.
                    </div>
                @else
                    {{-- =========================================================
                         TAMPILAN MOBILE & TABLET (< lg): CARD LIST PROPORSIONAL
                         ========================================================= --}}
                    <div class="divide-y divide-[#edf0e9] lg:hidden">
                        @foreach ($jenjang->ujianPakets as $paket)
                            @php
                                $tipeLabel = $kategoriLabels[$paket->kategori_ujian] ?? ucwords(str_replace('_', ' ', $paket->kategori_ujian ?? 'Pilihan Ganda'));
                                $isAktif = (bool) $paket->aktif;
                            @endphp
                            <div class="p-4 space-y-3 transition border-l-4 {{ $isAktif ? 'bg-white border-l-[#5d9f3f] hover:bg-[#fafcf8]' : 'bg-slate-100/80 border-l-slate-400/70' }}">
                                {{-- Baris 1: Judul & Status Cepat --}}
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <h3 class="font-bold text-sm leading-snug break-words {{ $isAktif ? 'text-[#0d4a36]' : 'text-slate-600' }}">
                                                {{ $paket->judul }}
                                            </h3>
                                            @unless ($isAktif)
                                                <span class="inline-flex items-center gap-1 rounded bg-slate-200/80 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-slate-600">
                                                    <i data-lucide="eye-off" class="h-2.5 w-2.5"></i>
                                                    Disembunyikan
                                                </span>
                                            @endunless
                                        </div>
                                        @if ($paket->deskripsi)
                                            <p class="text-xs mt-1 line-clamp-2 {{ $isAktif ? 'text-[#617064]' : 'text-slate-400' }}">{{ $paket->deskripsi }}</p>
                                        @endif
                                    </div>

                                    <form method="POST" action="{{ route('admin.cbt.paket.toggle', $paket) }}" class="shrink-0">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold whitespace-nowrap transition {{ $isAktif ? 'border-[#b9dca8] bg-[#e8f4df] text-[#175b31] hover:bg-[#dcf0ce]' : 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' }}"
                                                title="Klik untuk ubah status">
                                            <span class="h-1.5 w-1.5 rounded-full {{ $isAktif ? 'bg-[#175b31]' : 'bg-rose-600' }}"></span>
                                            {{ $isAktif ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </form>
                                </div>

                                {{-- Baris 2: Badge Info Paket & Pengaturan Acak --}}
                                <div class="flex flex-wrap items-center gap-1.5 {{ $isAktif ? '' : 'opacity-75' }}">
                                    <span class="inline-flex items-center gap-1 rounded-md border px-2 py-1 text-[11px] font-bold {{ $isAktif ? 'border-[#cde0c2] bg-[#eef5ea] text-[#175b31]' : 'border-slate-200 bg-white text-slate-600' }}">
                                        <i data-lucide="tag" class="h-3 w-3 {{ $isAktif ? 'text-[#4e7a43]' : 'text-slate-400' }}"></i>
                                        {{ $tipeLabel }}
                                    </span>

                                    <span class="inline-flex items-center gap-1 rounded-md border px-2 py-1 text-[11px] font-bold {{ $isAktif ? 'border-[#dce6d3] bg-[#f6f8f3] text-[#0d4a36]' : 'border-slate-200 bg-white text-slate-600' }}">
                                        <i data-lucide="list-checks" class="h-3 w-3 {{ $isAktif ? 'text-[#5d9f3f]' : 'text-slate-400' }}"></i>
                                        {{ $paket->soals_count }} Soal
                                    </span>

                                    <span class="inline-flex items-center gap-1 rounded-md border px-2 py-1 text-[11px] font-bold {{ $isAktif ? 'border-[#dce6d3] bg-[#f6f8f3] text-[#0d4a36]' : 'border-slate-200 bg-white text-slate-600' }}">
                                        <i data-lucide="clock" class="h-3 w-3 {{ $isAktif ? 'text-[#617064]' : 'text-slate-400' }}"></i>
                                        {{ $paket->durasi_menit }}m
                                    </span>

                                    <span class="rounded-md px-2 py-1 text-[11px] font-semibold {{ $paket->acak_soal ? ($isAktif ? 'bg-[#e8f4df] text-[#175b31]' : 'bg-slate-200 text-slate-600') : 'bg-gray-200/70 text-gray-500' }}">
                                        {{ $paket->acak_soal ? 'Acak Soal' : 'Soal Urut' }}
                                    </span>

                                    <span class="rounded-md px-2 py-1 text-[11px] font-semibold {{ $paket->acak_opsi ? ($isAktif ? 'bg-[#e8f4df] text-[#175b31]' : 'bg-slate-200 text-slate-600') : 'bg-gray-200/70 text-gray-500' }}">
                                        {{ $paket->acak_opsi ? 'Acak Opsi' : 'Opsi Urut' }}
                                    </span>
                                </div>

                                {{-- Baris 3: Tombol Aksi Proporsional --}}
                                <div class="flex items-center gap-2 pt-1">
                                    <a href="{{ route('admin.cbt.soal.index', $paket) }}"
                                       class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-xs font-bold text-white transition {{ $isAktif ? 'bg-[#5d9f3f] hover:bg-[#4c8632]' : 'bg-slate-500 hover:bg-slate-600' }}">
                                        <i data-lucide="file-edit" class="h-3.5 w-3.5"></i>
                                        <span>Kelola Soal</span>
                                    </a>

                                    <a href="{{ route('admin.cbt.paket.preview', $paket) }}"
                                       target="_blank"
                                       class="inline-flex items-center justify-center gap-1 rounded-lg border border-[#d6dccf] bg-white px-3 py-2 text-xs font-bold text-[#0d4a36] hover:bg-[#f4f8ee]"
                                       title="Pratinjau Tampilan Ujian Siswa">
                                        <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                        <span>Preview</span>
                                    </a>

                                    <button type="button"
                                            @click='bukaEdit(@json($paket), "{{ route('admin.cbt.paket.update', $paket) }}")'
                                            class="inline-flex items-center justify-center rounded-lg border border-[#d6dccf] bg-white p-2 text-[#365143] hover:bg-[#f4f8ee]"
                                            title="Pengaturan & Edit Paket">
                                        <i data-lucide="settings" class="h-4 w-4"></i>
                                    </button>

                                    @if (auth()->user()->role === 'super_admin')
                                        <form method="POST" action="{{ route('admin.cbt.paket.destroy', $paket) }}"
                                              onsubmit="return confirm('Hapus paket {{ $paket->judul }} beserta seluruh soal di dalamnya?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center justify-center rounded-lg border border-[#f2c1ae] bg-white p-2 text-[#963d21] hover:bg-[#fff0ea]" title="Hapus Paket">
                                                <i data-lucide="trash-2" class="h-4 w-4"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- =========================================================
                         TAMPILAN DESKTOP (lg+): TABEL RAPI DENGAN PENANDA NONAKTIF
                         ========================================================= --}}
                    <div class="hidden lg:block admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th class="!text-left">Nama Paket Ujian</th>
                                    <th class="!text-left">Info Paket</th>
                                    <th class="!text-left">Pengaturan Acak</th>
                                    <th class="!text-center">Status</th>
                                    <th class="!text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($jenjang->ujianPakets as $paket)
                                    @php
                                        $tipeLabel = $kategoriLabels[$paket->kategori_ujian] ?? ucwords(str_replace('_', ' ', $paket->kategori_ujian ?? 'Pilihan Ganda'));
                                        $isAktif = (bool) $paket->aktif;
                                    @endphp
                                    <tr class="align-middle transition border-l-4 {{ $isAktif ? 'bg-white border-l-[#5d9f3f] hover:bg-[#fafcf8]' : 'bg-slate-100/80 border-l-slate-400/70' }}">
                                        <td class="max-w-sm">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <p class="font-bold leading-snug {{ $isAktif ? 'text-[#0d4a36]' : 'text-slate-600' }}">{{ $paket->judul }}</p>
                                                @unless ($isAktif)
                                                    <span class="inline-flex items-center gap-1 rounded bg-slate-200/90 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-slate-600">
                                                        <i data-lucide="eye-off" class="h-2.5 w-2.5"></i>
                                                        Disembunyikan
                                                    </span>
                                                @endunless
                                            </div>
                                            @if ($paket->deskripsi)
                                                <p class="text-xs mt-0.5 line-clamp-1 {{ $isAktif ? 'text-[#617064]' : 'text-slate-400' }}">{{ $paket->deskripsi }}</p>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="inline-grid grid-cols-[minmax(126px,auto)_74px_56px] gap-1.5 items-center {{ $isAktif ? '' : 'opacity-75' }}">
                                                <div class="inline-flex items-center gap-1.5 rounded-md border px-2 py-1 text-[11px] font-bold whitespace-nowrap {{ $isAktif ? 'border-[#cde0c2] bg-[#eef5ea] text-[#175b31]' : 'border-slate-200 bg-white text-slate-600' }}" title="Tipe Soal">
                                                    <i data-lucide="tag" class="h-3 w-3 shrink-0 {{ $isAktif ? 'text-[#4e7a43]' : 'text-slate-400' }}"></i>
                                                    <span>{{ $tipeLabel }}</span>
                                                </div>

                                                <div class="inline-flex items-center justify-center gap-1 rounded-md border px-2 py-1 text-[11px] font-bold whitespace-nowrap {{ $isAktif ? 'border-[#dce6d3] bg-[#f6f8f3] text-[#0d4a36]' : 'border-slate-200 bg-white text-slate-600' }}" title="Jumlah Soal">
                                                    <i data-lucide="list-checks" class="h-3 w-3 shrink-0 {{ $isAktif ? 'text-[#5d9f3f]' : 'text-slate-400' }}"></i>
                                                    <span>{{ $paket->soals_count }} Soal</span>
                                                </div>

                                                <div class="inline-flex items-center justify-center gap-1 rounded-md border px-2 py-1 text-[11px] font-bold whitespace-nowrap {{ $isAktif ? 'border-[#dce6d3] bg-[#f6f8f3] text-[#0d4a36]' : 'border-slate-200 bg-white text-slate-600' }}" title="Durasi Pengerjaan">
                                                    <i data-lucide="clock" class="h-3 w-3 shrink-0 {{ $isAktif ? 'text-[#617064]' : 'text-slate-400' }}"></i>
                                                    <span>{{ $paket->durasi_menit }}m</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="flex flex-col gap-1 w-fit {{ $isAktif ? '' : 'opacity-75' }}">
                                                <span class="rounded px-2 py-0.5 text-[11px] font-semibold whitespace-nowrap {{ $paket->acak_soal ? ($isAktif ? 'bg-[#e8f4df] text-[#175b31]' : 'bg-slate-200 text-slate-600') : 'bg-gray-200/70 text-gray-500' }}">
                                                    {{ $paket->acak_soal ? 'Acak Soal' : 'Soal Urut' }}
                                                </span>
                                                <span class="rounded px-2 py-0.5 text-[11px] font-semibold whitespace-nowrap {{ $paket->acak_opsi ? ($isAktif ? 'bg-[#e8f4df] text-[#175b31]' : 'bg-slate-200 text-slate-600') : 'bg-gray-200/70 text-gray-500' }}">
                                                    {{ $paket->acak_opsi ? 'Acak Opsi' : 'Opsi Urut' }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <form method="POST" action="{{ route('admin.cbt.paket.toggle', $paket) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-bold whitespace-nowrap transition {{ $isAktif ? 'border-[#b9dca8] bg-[#e8f4df] text-[#175b31] hover:bg-[#dcf0ce]' : 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' }}"
                                                        title="Klik untuk ubah status cepat">
                                                    <span class="h-1.5 w-1.5 rounded-full {{ $isAktif ? 'bg-[#175b31]' : 'bg-rose-600' }}"></span>
                                                    {{ $isAktif ? 'Aktif' : 'Nonaktif' }}
                                                </button>
                                            </form>
                                        </td>
                                        <td>
                                            <div class="flex items-center justify-center gap-1.5 shrink-0">
                                                <a href="{{ route('admin.cbt.paket.preview', $paket) }}"
                                                   target="_blank"
                                                   class="inline-flex items-center gap-1 rounded-lg border border-[#d6dccf] bg-white px-2.5 py-1.5 text-xs font-bold text-[#0d4a36] hover:bg-[#f4f8ee] whitespace-nowrap shrink-0"
                                                   title="Pratinjau Tampilan Ujian Siswa">
                                                    <i data-lucide="eye" class="h-3.5 w-3.5 shrink-0"></i>
                                                    <span>Preview</span>
                                                </a>

                                                <a href="{{ route('admin.cbt.soal.index', $paket) }}"
                                                   class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-bold text-white whitespace-nowrap shrink-0 transition {{ $isAktif ? 'bg-[#5d9f3f] hover:bg-[#4c8632]' : 'bg-slate-500 hover:bg-slate-600' }}">
                                                    <i data-lucide="file-edit" class="h-3.5 w-3.5 shrink-0"></i>
                                                    <span>Kelola Soal</span>
                                                </a>

                                                <button type="button"
                                                        @click='bukaEdit(@json($paket), "{{ route('admin.cbt.paket.update', $paket) }}")'
                                                        class="rounded-lg border border-[#d6dccf] bg-white p-1.5 text-[#365143] hover:bg-[#f4f8ee] shrink-0"
                                                        title="Pengaturan & Edit Paket">
                                                    <i data-lucide="settings" class="h-4 w-4"></i>
                                                </button>

                                                @if (auth()->user()->role === 'super_admin')
                                                    <form method="POST" action="{{ route('admin.cbt.paket.destroy', $paket) }}"
                                                          class="shrink-0"
                                                          onsubmit="return confirm('Hapus paket {{ $paket->judul }} beserta seluruh soal di dalamnya?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="rounded-lg border border-[#f2c1ae] bg-white p-1.5 text-[#963d21] hover:bg-[#fff0ea]" title="Hapus Paket">
                                                            <i data-lucide="trash-2" class="h-4 w-4"></i>
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- MODAL TAMBAH PAKET --}}
    <template x-teleport="body">
        <div x-show="modalTambah" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 backdrop-blur-[1px] p-4">
            <div @click.away="modalTambah = false" class="w-full max-w-md rounded-2xl bg-white p-5 sm:p-6 shadow-2xl border border-[#dce6d3] max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-[#edf0e9] pb-3 mb-4">
                    <div>
                        <h3 class="display-font text-lg font-bold text-[#0d4a36]">Buat Paket Ujian Baru</h3>
                        <p class="text-xs text-[#617064]">Jenjang: <strong x-text="formJenjangNama"></strong></p>
                    </div>
                    <button type="button" @click="modalTambah = false" class="p-1 text-gray-400 hover:text-gray-700"><i data-lucide="x" class="h-5 w-5"></i></button>
                </div>

                <form method="POST" action="{{ route('admin.cbt.paket.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="jenjang_id" :value="formJenjangId">

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#315440] mb-1">Judul Paket Soal *</label>
                        <input type="text" name="judul" required placeholder="Contoh: Paket 1 - Tes Akademik" class="field-control text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#315440] mb-1">Tipe / Kategori Soal Paket *</label>
                        <select name="kategori_ujian" required class="field-control text-sm">
                            <option value="" disabled selected>-- Pilih Tipe Soal --</option>
                            <option value="pilihan_ganda">Pilihan Ganda Standar</option>
                            <option value="pg_kompleks">Pilihan Ganda Kompleks</option>
                            <option value="benar_salah">Benar / Salah</option>
                            <option value="angket">Angket / Kuesioner</option>
                            <option value="uraian">Soal Uraian</option>
                            <option value="checklist">Checklist</option>
                        </select>
                        <p class="text-[11px] text-[#617064] mt-1">Menentukan jenis butir soal yang akan diisi dalam paket ini.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#315440] mb-1">Durasi Pengerjaan (Menit) *</label>
                        <input type="number" name="durasi_menit" value="60" min="5" max="300" required class="field-control text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#315440] mb-1">Keterangan / Instruksi Singkat</label>
                        <textarea name="deskripsi" rows="2" placeholder="Opsional..." class="field-control text-sm"></textarea>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 sm:gap-6 pt-1">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#193128] cursor-pointer">
                            <input type="hidden" name="acak_soal" value="0">
                            <input type="checkbox" name="acak_soal" value="1" checked class="rounded text-[#0d4a36]">
                            Acak Urutan Soal
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#193128] cursor-pointer">
                            <input type="hidden" name="acak_opsi" value="0">
                            <input type="checkbox" name="acak_opsi" value="1" class="rounded text-[#0d4a36]">
                            Acak Pilihan Jawaban
                        </label>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-[#edf0e9]">
                        <button type="button" @click="modalTambah = false" class="rounded-lg border border-[#d6dccf] px-4 py-2 text-xs font-bold text-[#365143]">Batal</button>
                        <button type="submit" class="rounded-lg bg-[#0d4a36] px-4 py-2 text-xs font-bold text-white hover:bg-[#073528]">Simpan & Lanjutkan</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- MODAL EDIT & PENGATURAN PAKET (TERGABUNG DALAM 1 MODAL RINGKAS) --}}
    <template x-teleport="body">
        <div x-show="modalEdit" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 backdrop-blur-[1px] p-4">
            <div @click.away="modalEdit = false" class="w-full max-w-md rounded-2xl bg-white p-5 sm:p-6 shadow-2xl border border-[#dce6d3] max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-[#edf0e9] pb-3 mb-4">
                    <div>
                        <h3 class="display-font text-lg font-bold text-[#0d4a36]">Edit & Pengaturan Paket</h3>
                        <p class="text-xs text-[#617064]">Ubah informasi, aturan acak, dan status aktif paket</p>
                    </div>
                    <button type="button" @click="modalEdit = false" class="p-1 text-gray-400 hover:text-gray-700"><i data-lucide="x" class="h-5 w-5"></i></button>
                </div>

                <form method="POST" :action="editAction" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#315440] mb-1">Judul Paket Soal *</label>
                        <input type="text" name="judul" x-model="editJudul" required class="field-control text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#315440] mb-1">Durasi Pengerjaan (Menit) *</label>
                        <input type="number" name="durasi_menit" x-model="editDurasi" min="5" max="300" required class="field-control text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-[#315440] mb-1">Keterangan / Instruksi</label>
                        <textarea name="deskripsi" x-model="editDeskripsi" rows="2" class="field-control text-sm"></textarea>
                    </div>

                    {{-- Pengaturan Toggle Switch (Status Aktif, Acak Soal, Acak Opsi) --}}
                    <div class="space-y-2.5 pt-1">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#315440]">Opsi Pelaksanaan Ujian</p>

                        {{-- 1. Status Aktif / Nonaktif --}}
                        <div @click="editAktif = !editAktif"
                             class="flex items-center justify-between rounded-xl border p-3 cursor-pointer transition select-none"
                             :class="editAktif ? 'border-[#b9dca8] bg-[#f4f8ee]' : 'border-rose-200 bg-rose-50/70'">
                            <div class="pr-3">
                                <p class="text-xs font-bold" :class="editAktif ? 'text-[#0d4a36]' : 'text-rose-800'">Status Publikasi Paket</p>
                                <p class="text-[11px]" :class="editAktif ? 'text-[#617064]' : 'text-rose-600'"
                                   x-text="editAktif ? 'Aktif — Dapat diakses peserta ujian.' : 'Nonaktif — Disembunyikan dari peserta.'"></p>
                            </div>
                            <input type="hidden" name="aktif" :value="editAktif ? 1 : 0">
                            <button type="button"
                                    class="relative inline-flex h-5 w-10 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none"
                                    :class="editAktif ? 'bg-[#0d4a36]' : 'bg-rose-400'">
                                <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200 ease-in-out"
                                      :class="editAktif ? 'translate-x-5' : 'translate-x-0'"></span>
                            </button>
                        </div>

                        {{-- 2. Acak Urutan Soal --}}
                        <div @click="editAcakSoal = !editAcakSoal"
                             class="flex items-center justify-between rounded-xl border border-[#dce6d3] bg-white p-3 cursor-pointer hover:bg-[#fafcf8] select-none">
                            <div class="pr-3">
                                <p class="text-xs font-bold text-[#193128]">Acak Urutan Soal</p>
                                <p class="text-[11px] text-[#617064]">Urutan nomor soal diacak tiap peserta.</p>
                            </div>
                            <input type="hidden" name="acak_soal" :value="editAcakSoal ? 1 : 0">
                            <button type="button"
                                    class="relative inline-flex h-5 w-10 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none"
                                    :class="editAcakSoal ? 'bg-[#5d9f3f]' : 'bg-gray-300'">
                                <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200 ease-in-out"
                                      :class="editAcakSoal ? 'translate-x-5' : 'translate-x-0'"></span>
                            </button>
                        </div>

                        {{-- 3. Acak Pilihan Jawaban --}}
                        <div @click="editAcakOpsi = !editAcakOpsi"
                             class="flex items-center justify-between rounded-xl border border-[#dce6d3] bg-white p-3 cursor-pointer hover:bg-[#fafcf8] select-none">
                            <div class="pr-3">
                                <p class="text-xs font-bold text-[#193128]">Acak Pilihan Jawaban (Opsi)</p>
                                <p class="text-[11px] text-[#617064]">Urutan opsi A–D/E diacak pada pilihan ganda.</p>
                            </div>
                            <input type="hidden" name="acak_opsi" :value="editAcakOpsi ? 1 : 0">
                            <button type="button"
                                    class="relative inline-flex h-5 w-10 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none"
                                    :class="editAcakOpsi ? 'bg-[#5d9f3f]' : 'bg-gray-300'">
                                <span class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow transition duration-200 ease-in-out"
                                      :class="editAcakOpsi ? 'translate-x-5' : 'translate-x-0'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-[#edf0e9]">
                        <button type="button" @click="modalEdit = false" class="rounded-lg border border-[#d6dccf] px-4 py-2 text-xs font-bold text-[#365143]">Batal</button>
                        <button type="submit" class="rounded-lg bg-[#0d4a36] px-4 py-2 text-xs font-bold text-white hover:bg-[#073528]">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
@endsection