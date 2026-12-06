@extends('layouts.admin')

@section('title', 'Kelola Angket — ' . $paket->judul)
@section('page-title', $paket->judul)
@section('page-subtitle', 'Jenjang ' . $paket->jenjang->nama . ' • Tipe Soal: Angket / Kuesioner Sikap')

@section('content')
<div x-data="{
    modalEditSoal: false,
    editUrl: '',
    editSoal: {},
    globalSkala: '{{ $paket->skala_angket ?? 4 }}',
    bukaEditSoal(soal, url) {
        this.editSoal = Object.assign({}, soal);
        this.editUrl = url;
        this.modalEditSoal = true;
    }
}" class="space-y-6">

    {{-- Top Navigation Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.cbt.index') }}"
           class="inline-flex items-center gap-2 rounded-xl border border-[#d6dccf] bg-white px-4 py-2 text-xs font-bold text-[#0d4a36] hover:bg-[#f4f8ee]">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke Daftar Paket
        </a>
        <span class="rounded-xl bg-[#0d4a36] px-3.5 py-2 text-xs font-bold text-white">
            Total Pertanyaan: <span class="text-[#d8ae45]">{{ $paket->soals->count() }}</span>
        </span>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs text-rose-800 space-y-1">
            @foreach ($errors->all() as $err)
                <p>• {{ $err }}</p>
            @endforeach
        </div>
    @endif

    {{-- CARD INFORMASI & DROPDOWN SKALA GLOBAL PAKET --}}
    <div class="rounded-2xl border border-purple-200 bg-purple-50/60 p-4 flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-0.5">
            <h3 class="text-xs font-bold text-purple-900 uppercase tracking-wider">Model Skala Penilaian Paket Ini</h3>
            <p class="text-xs text-purple-700">Pilih skala standar, lalu klik tombol terapkan agar seluruh butir soal langsung menyesuaikan.</p>
        </div>
        
        <form method="POST" action="{{ route('admin.cbt.soal.angket.skala-global', $paket) }}" class="flex items-center gap-2">
            @csrf
            <select name="bobot_nilai" x-model="globalSkala" class="rounded-xl border border-purple-300 bg-white px-3 py-1.5 text-xs font-bold text-purple-900 focus:ring-2 focus:ring-purple-400">
                <option value="4" {{ ($paket->skala_angket ?? 4) == 4 ? 'selected' : '' }}>Skala Likert (1 - 4)</option>
                <option value="5" {{ ($paket->skala_angket ?? 4) == 5 ? 'selected' : '' }}>Skala Likert (1 - 5)</option>
            </select>
            <button type="submit" class="rounded-xl bg-purple-700 px-3.5 py-1.5 text-xs font-bold text-white hover:bg-purple-800 transition">
                Terapkan ke Semua Soal
            </button>
        </form>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- FORM TAMBAH ANGKET --}}
        <div class="lg:col-span-5 rounded-2xl border border-[#dce6d3] bg-white p-5 shadow-sm lg:sticky lg:top-24" x-data="{ formSifat: 'positif' }">
            <div class="border-b border-[#edf0e9] pb-3 mb-4 flex items-center justify-between">
                <h2 class="display-font text-base font-bold text-[#0d4a36]">Tambah Pernyataan Angket</h2>
                <span class="rounded-full bg-purple-100 px-2.5 py-0.5 text-[11px] font-bold text-purple-800">Skala Otomatis Seragam</span>
            </div>

            <form method="POST" action="{{ route('admin.cbt.soal.angket.store', $paket) }}" enctype="multipart/form-data" class="space-y-3.5">
                @csrf
                <input type="hidden" name="bobot_nilai" x-model="globalSkala">

                <div>
                    <label class="block text-xs font-bold text-[#315440] mb-1">Pernyataan / Indikator Sikap *</label>
                    <textarea name="pertanyaan" rows="3" required placeholder="Contoh: Saya memiliki motivasi tinggi untuk belajar..." class="field-control text-sm">{{ old('pertanyaan') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#315440] mb-1">Sifat Pernyataan *</label>
                    <select name="sifat" x-model="formSifat" class="field-control text-sm font-bold">
                        <option value="positif">Positif (Favorable)</option>
                        <option value="negatif">Negatif (Unfavorable / Dibalik)</option>
                    </select>

                    {{-- Catatan / Penjelasan Dinamis & Sangat Lengkap --}}
                    <div class="mt-2 rounded-xl border border-[#e6ede0] bg-[#fafcf8] p-2.5 text-[11px] space-y-1.5 text-[#365143]">
                        {{-- Keterangan untuk Positif --}}
                        <div x-show="formSifat === 'positif'" class="space-y-1">
                            <p class="font-bold text-emerald-800 flex items-center gap-1">
                                <i data-lucide="check-circle-2" class="h-3.5 w-3.5"></i> Mode Positif (Searah)
                            </p>
                            <p class="text-[#617064]">Skor diberikan secara langsung sesuai pilihan responden:</p>
                            <p class="font-semibold text-[#0d4a36]" x-show="globalSkala == '4'">
                                Sangat Setuju = 4 • Setuju = 3 • Tidak Setuju = 2 • Sangat Tidak Setuju = 1
                            </p>
                            <p class="font-semibold text-[#0d4a36]" x-show="globalSkala == '5'" x-cloak>
                                Sangat Setuju = 5 • Setuju = 4 • Netral = 3 • Tidak Setuju = 2 • Sangat Tidak Setuju = 1
                            </p>
                        </div>

                        {{-- Keterangan untuk Negatif --}}
                        <div x-show="formSifat === 'negatif'" class="space-y-1" x-cloak>
                            <p class="font-bold text-amber-800 flex items-center gap-1">
                                <i data-lucide="alert-circle" class="h-3.5 w-3.5"></i> Mode Negatif (Dibalik / Unfavorable)
                            </p>
                            <p class="text-[#617064]">Bobot skor dibalik otomatis oleh sistem (mendukung sikap kontra):</p>
                            <p class="font-semibold text-amber-900" x-show="globalSkala == '4'">
                                Sangat Setuju = 1 • Setuju = 2 • Tidak Setuju = 3 • Sangat Tidak Setuju = 4
                            </p>
                            <p class="font-semibold text-amber-900" x-show="globalSkala == '5'" x-cloak>
                                Sangat Setuju = 1 • Setuju = 2 • Netral = 3 • Tidak Setuju = 4 • Sangat Tidak Setuju = 5
                            </p>
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#315440] mb-1">Gambar Pendukung (Opsional, Maks 2MB)</label>
                    <input type="file" name="gambar" accept="image/*" class="block w-full text-xs text-[#365143] file:mr-3 file:rounded-lg file:border-0 file:bg-[#eef5e9] file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-[#0d4a36] hover:file:bg-[#dce6d3]">
                </div>

                <button type="submit" class="w-full rounded-xl bg-[#0d4a36] py-2.5 text-sm font-bold text-white hover:bg-[#073528] transition flex items-center justify-center gap-2">
                    <i data-lucide="plus" class="h-4 w-4 text-[#d8ae45]"></i> Simpan Pernyataan
                </button>
            </form>
        </div>

        {{-- DAFTAR ANGKET --}}
        <div class="lg:col-span-7 space-y-4">
            @if ($paket->soals->isEmpty())
                <div class="rounded-2xl border border-dashed border-[#c5d4b8] bg-white p-10 text-center">
                    <i data-lucide="list-tree" class="mx-auto h-10 w-10 text-[#8fa389] mb-2"></i>
                    <p class="font-bold text-[#0d4a36]">Belum ada pernyataan angket di paket ini</p>
                    <p class="text-xs text-[#617064] mt-1">Gunakan formulir di sebelah kiri untuk menambahkan indikator kuesioner.</p>
                </div>
            @else
                @foreach ($paket->soals as $idx => $soal)
                    <div class="rounded-2xl border border-[#dce6d3] bg-white p-5 shadow-sm space-y-3">
                        <div class="flex items-start justify-between gap-3 border-b border-[#edf0e9] pb-3">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#0d4a36] text-xs font-bold text-white">{{ $idx + 1 }}</span>
                                <span class="rounded-full bg-purple-100 px-2.5 py-0.5 text-[11px] font-bold text-purple-800">
                                    Skala Likert (1 - {{ $soal->bobot_nilai ?? $paket->skala_angket ?? 4 }})
                                </span>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ ($soal->sifat ?? 'positif') === 'positif' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ ($soal->sifat ?? 'positif') === 'positif' ? 'Positif (Favorable)' : 'Negatif (Unfavorable)' }}
                                </span>
                            </div>

                            <div class="flex items-center gap-1.5">
                                <button type="button"
                                        @click='bukaEditSoal(@json($soal), "{{ route('admin.cbt.soal.angket.update', $soal) }}")'
                                        class="rounded-lg border border-[#d6dccf] px-2.5 py-1 text-xs font-semibold text-[#365143] hover:bg-[#f4f8ee]">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('admin.cbt.soal.angket.destroy', $soal) }}" onsubmit="return confirm('Hapus pernyataan ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-[#f2c1ae] px-2.5 py-1 text-xs font-semibold text-[#963d21] hover:bg-[#fff0ea]">Hapus</button>
                                </form>
                            </div>
                        </div>

                        <div class="text-sm text-[#193128] whitespace-pre-line leading-relaxed">{{ $soal->pertanyaan }}</div>

                        @if ($soal->gambar)
                            <div>
                                <img src="{{ asset('storage/' . $soal->gambar) }}" alt="Gambar Angket" class="max-h-52 rounded-xl border border-[#dce6d3]">
                            </div>
                        @endif

                            @php $skalaSoal = $soal->bobot_nilai ?? $paket->skala_angket ?? 4; @endphp
                            <div class="grid grid-cols-2 {{ $skalaSoal == 5 ? 'sm:grid-cols-5' : 'sm:grid-cols-4' }} gap-2 text-xs pt-1">
                                @if($skalaSoal == 5)
                                <div class="rounded-lg border border-[#edf0e9] bg-[#fbfdf9] p-2 text-center text-[#365143]"><span class="block font-bold text-[#0d4a36]">Skor 1</span> Sangat Tidak Setuju</div>
                                <div class="rounded-lg border border-[#edf0e9] bg-[#fbfdf9] p-2 text-center text-[#365143]"><span class="block font-bold text-[#0d4a36]">Skor 2</span> Tidak Setuju</div>
                                <div class="rounded-lg border border-[#edf0e9] bg-[#fbfdf9] p-2 text-center text-[#365143]"><span class="block font-bold text-[#0d4a36]">Skor 3</span> Netral</div>
                                <div class="rounded-lg border border-[#edf0e9] bg-[#fbfdf9] p-2 text-center text-[#365143]"><span class="block font-bold text-[#0d4a36]">Skor 4</span> Setuju</div>
                                <div class="rounded-lg border border-[#edf0e9] bg-[#fbfdf9] p-2 text-center text-[#365143]"><span class="block font-bold text-[#0d4a36]">Skor 5</span> Sangat Setuju</div>
                            @else
                                <div class="rounded-lg border border-[#edf0e9] bg-[#fbfdf9] p-2 text-center text-[#365143]"><span class="block font-bold text-[#0d4a36]">Skor 1</span> Sangat Tidak Setuju</div>
                                <div class="rounded-lg border border-[#edf0e9] bg-[#fbfdf9] p-2 text-center text-[#365143]"><span class="block font-bold text-[#0d4a36]">Skor 2</span> Tidak Setuju</div>
                                <div class="rounded-lg border border-[#edf0e9] bg-[#fbfdf9] p-2 text-center text-[#365143]"><span class="block font-bold text-[#0d4a36]">Skor 3</span> Setuju</div>
                                <div class="rounded-lg border border-[#edf0e9] bg-[#fbfdf9] p-2 text-center text-[#365143]"><span class="block font-bold text-[#0d4a36]">Skor 4</span> Sangat Setuju</div>
                            @endif
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>

    {{-- MODAL EDIT SOAL ANGKET --}}
    <template x-teleport="body">
        <div x-show="modalEditSoal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 backdrop-blur-[1px] p-4 overflow-y-auto">
            <div @click.away="modalEditSoal = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl border border-[#dce6d3] my-8">
                <div class="flex items-center justify-between border-b border-[#edf0e9] pb-3 mb-4">
                    <h3 class="display-font text-lg font-bold text-[#0d4a36]">Edit Pernyataan Angket</h3>
                    <button type="button" @click="modalEditSoal = false" class="p-1 text-gray-400 hover:text-gray-700"><i data-lucide="x" class="h-5 w-5"></i></button>
                </div>

                <form method="POST" :action="editUrl" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="block text-xs font-bold text-[#315440] mb-1">Pernyataan / Indikator Sikap *</label>
                        <textarea name="pertanyaan" rows="3" x-model="editSoal.pertanyaan" required class="field-control text-sm"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#315440] mb-1">Sifat Pernyataan *</label>
                        <select name="sifat" x-model="editSoal.sifat" class="field-control text-sm font-bold">
                            <option value="positif">Positif (Favorable)</option>
                            <option value="negatif">Negatif (Unfavorable / Dibalik)</option>
                        </select>
                        <p class="text-[11px] text-[#617064] mt-1">Pernyataan negatif secara otomatis akan membalik bobot skor penilaian peserta.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#315440] mb-1">Ganti Gambar Pendukung (Opsional)</label>
                        <input type="file" name="gambar" accept="image/*" class="block w-full text-xs text-[#365143]">
                        <template x-if="editSoal.gambar">
                            <label class="mt-1.5 inline-flex items-center gap-2 text-xs text-[#963d21] cursor-pointer">
                                <input type="checkbox" name="hapus_gambar" value="1">
                                Hapus gambar yang terpasang saat ini
                            </label>
                        </template>
                    </div>

                    <input type="hidden" name="bobot_nilai" x-model="globalSkala">

                    <div class="flex justify-end gap-2 pt-3 border-t border-[#edf0e9]">
                        <button type="button" @click="modalEditSoal = false" class="rounded-lg border border-[#d6dccf] px-4 py-2 text-xs font-bold text-[#365143]">Batal</button>
                        <button type="submit" class="rounded-lg bg-[#0d4a36] px-4 py-2 text-xs font-bold text-white hover:bg-[#073528]">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </template>

</div>
@endsection