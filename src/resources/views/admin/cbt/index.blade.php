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
    editAcakSoal: true,
    editAcakOpsi: false,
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
        this.editAcakSoal = !!paket.acak_soal;
        this.editAcakOpsi = !!paket.acak_opsi;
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
                <div class="px-5 py-4 bg-[#f4f8ee] border-b border-[#dce6d3] flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#0d4a36] text-[#e9d28b] font-bold text-sm uppercase">
                            {{ $jenjang->kode }}
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h2 class="display-font text-lg font-bold text-[#0d4a36]">{{ $jenjang->nama }}</h2>
                                <span class="rounded-full bg-[#e8f4df] border border-[#b9dca8] px-2.5 py-0.5 text-[11px] font-bold text-[#175b31]">
                                    {{ $isSma ? 'Pilihan Ganda A–E (5 Opsi)' : 'Pilihan Ganda A–D (4 Opsi)' }}
                                </span>
                            </div>
                            <p class="text-xs text-[#617064]">Total {{ $jenjang->ujianPakets->count() }} paket soal tersedia</p>
                        </div>
                    </div>

                    <button type="button"
                            @click="bukaTambah('{{ $jenjang->id }}', '{{ $jenjang->nama }}')"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#0d4a36] px-4 py-2 text-xs font-bold text-white hover:bg-[#073528] transition uppercase">
                        <i data-lucide="plus-circle" class="h-4 w-4 text-[#d8ae45]"></i>
                        Buat Paket Soal {{ $jenjang->kode }}
                    </button>
                </div>

                {{-- Tabel Paket Ujian di Jenjang Ini --}}
                @if ($jenjang->ujianPakets->isEmpty())
                    <div class="p-8 text-center text-sm text-[#617064]">
                        Belum ada paket soal CBT untuk jenjang <strong>{{ $jenjang->nama }}</strong>. Klik tombol di kanan atas untuk membuat paket pertama.
                    </div>
                @else
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th class="!text-left" style="text-align: center;">Nama Paket Ujian</th>
                                    <th class="!text-left" style="text-align: center;">Info Paket</th>
                                    <th class="!text-left" style="text-align: center;">Pengaturan Acak</th>
                                    <th class="!text-center" style="text-align: center;">Status</th>
                                    <th class="!text-center" style="text-align: center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($jenjang->ujianPakets as $paket)
                                    @php
                                        $tipeLabel = $kategoriLabels[$paket->kategori_ujian] ?? ucwords(str_replace('_', ' ', $paket->kategori_ujian ?? 'Pilihan Ganda'));
                                    @endphp
                                    <tr class="align-middle">
                                        <td class="max-w-md">
                                            <p class="font-bold text-[#0d4a36] leading-snug">{{ $paket->judul }}</p>
                                            @if ($paket->deskripsi)
                                                <p class="text-xs text-[#617064] mt-0.5 line-clamp-1">{{ $paket->deskripsi }}</p>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="inline-grid grid-cols-[minmax(126px,auto)_74px_56px] gap-1.5 items-center">
                                                {{-- Card 1: Tipe Soal --}}
                                                <div class="inline-flex items-center gap-1.5 rounded-md border border-[#cde0c2] bg-[#eef5ea] px-2 py-1 text-[11px] font-bold text-[#175b31] whitespace-nowrap" title="Tipe Soal">
                                                    <i data-lucide="tag" class="h-3 w-3 shrink-0 text-[#4e7a43]"></i>
                                                    <span>{{ $tipeLabel }}</span>
                                                </div>

                                                {{-- Card 2: Jumlah Soal --}}
                                                <div class="inline-flex items-center justify-center gap-1 rounded-md border border-[#dce6d3] bg-[#f6f8f3] px-2 py-1 text-[11px] font-bold text-[#0d4a36] whitespace-nowrap" title="Jumlah Soal">
                                                    <i data-lucide="list-checks" class="h-3 w-3 shrink-0 text-[#5d9f3f]"></i>
                                                    <span>{{ $paket->soals_count }} Soal</span>
                                                </div>

                                                {{-- Card 3: Durasi --}}
                                                <div class="inline-flex items-center justify-center gap-1 rounded-md border border-[#dce6d3] bg-[#f6f8f3] px-2 py-1 text-[11px] font-bold text-[#0d4a36] whitespace-nowrap" title="Durasi Pengerjaan">
                                                    <i data-lucide="clock" class="h-3 w-3 shrink-0 text-[#617064]"></i>
                                                    <span>{{ $paket->durasi_menit }}m</span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="flex flex-col gap-1 w-fit">
                                                <span class="rounded px-2 py-0.5 text-[11px] font-semibold whitespace-nowrap {{ $paket->acak_soal ? 'bg-[#e8f4df] text-[#175b31]' : 'bg-gray-100 text-gray-500' }}">
                                                    {{ $paket->acak_soal ? 'Acak Soal' : 'Soal Urut' }}
                                                </span>
                                                <span class="rounded px-2 py-0.5 text-[11px] font-semibold whitespace-nowrap {{ $paket->acak_opsi ? 'bg-[#e8f4df] text-[#175b31]' : 'bg-gray-100 text-gray-500' }}">
                                                    {{ $paket->acak_opsi ? 'Acak Opsi' : 'Opsi Urut' }}
                                                </span>
                                            </div>
                                        </td>
                                        <td>
                                            <form method="POST" action="{{ route('admin.cbt.paket.toggle', $paket) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="status-chip whitespace-nowrap {{ $paket->aktif ? 'status-success' : 'status-neutral' }}" title="Klik untuk ubah status">
                                                    {{ $paket->aktif ? 'Aktif' : 'Nonaktif' }}
                                                </button>
                                            </form>
                                        </td>
                                        <td>
                                            <div class="flex items-center justify-center gap-1.5 shrink-0">
                                                {{-- Tombol Preview (Pratinjau Tampilan Ujian Siswa) --}}
                                                <a href="{{ route('admin.cbt.paket.preview', $paket) }}"
                                                   target="_blank"
                                                   class="inline-flex items-center gap-1 rounded-lg border border-[#d6dccf] bg-white px-2.5 py-1.5 text-xs font-bold text-[#0d4a36] hover:bg-[#f4f8ee] whitespace-nowrap shrink-0"
                                                   title="Pratinjau Tampilan Ujian Siswa">
                                                    <i data-lucide="eye" class="h-3.5 w-3.5 shrink-0"></i>
                                                    <span>Preview</span>
                                                </a>

                                                <a href="{{ route('admin.cbt.soal.index', $paket) }}"
                                                   class="inline-flex items-center gap-1.5 rounded-lg bg-[#5d9f3f] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#4c8632] whitespace-nowrap shrink-0">
                                                    <i data-lucide="file-edit" class="h-3.5 w-3.5 shrink-0"></i>
                                                    <span>Kelola Soal</span>
                                                </a>
                                                <button type="button"
                                                        @click='bukaEdit(@json($paket), "{{ route('admin.cbt.paket.update', $paket) }}")'
                                                        class="rounded-lg border border-[#d6dccf] p-1.5 text-[#365143] hover:bg-[#f4f8ee] shrink-0"
                                                        title="Edit Pengaturan Paket">
                                                    <i data-lucide="settings" class="h-4 w-4"></i>
                                                </button>
                                                @if (auth()->user()->role === 'super_admin')
                                                    <form method="POST" action="{{ route('admin.cbt.paket.destroy', $paket) }}"
                                                          class="shrink-0"
                                                          onsubmit="return confirm('Hapus paket {{ $paket->judul }} beserta seluruh soal di dalamnya?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="rounded-lg border border-[#f2c1ae] p-1.5 text-[#963d21] hover:bg-[#fff0ea]" title="Hapus Paket">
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
            <div @click.away="modalTambah = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border border-[#dce6d3]">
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

                    {{-- PILIHAN TIPE SOAL / KATEGORI UJIAN --}}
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

                    <div class="flex items-center gap-6 pt-1">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#193128] cursor-pointer">
                            <input type="checkbox" name="acak_soal" value="1" checked class="rounded text-[#0d4a36]">
                            Acak Urutan Soal
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#193128] cursor-pointer">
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

    {{-- MODAL EDIT PAKET --}}
    <template x-teleport="body">
        <div x-show="modalEdit" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 backdrop-blur-[1px] p-4">
            <div @click.away="modalEdit = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border border-[#dce6d3]">
                <div class="flex items-center justify-between border-b border-[#edf0e9] pb-3 mb-4">
                    <h3 class="display-font text-lg font-bold text-[#0d4a36]">Edit Pengaturan Paket</h3>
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

                    <div class="flex items-center gap-6 pt-1">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#193128] cursor-pointer">
                            <input type="checkbox" name="acak_soal" value="1" x-model="editAcakSoal" class="rounded text-[#0d4a36]">
                            Acak Urutan Soal
                        </label>
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#193128] cursor-pointer">
                            <input type="checkbox" name="acak_opsi" value="1" x-model="editAcakOpsi" class="rounded text-[#0d4a36]">
                            Acak Pilihan Jawaban
                        </label>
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