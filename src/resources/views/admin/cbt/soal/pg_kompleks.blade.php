@extends('layouts.admin')

@section('title', 'Kelola Soal PG Kompleks — ' . $paket->judul)
@section('page-title', $paket->judul)
@section('page-subtitle', 'Jenjang ' . $paket->jenjang->nama . ' • Tipe Soal: Pilihan Ganda Kompleks (Multi-Jawaban)')

@section('content')
<div x-data="{
    modalEditSoal: false,
    editUrl: '',
    editSoal: {},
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
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Kembali ke Daftar Paket
        </a>
        <span class="rounded-xl bg-[#0d4a36] px-3.5 py-2 text-xs font-bold text-white">
            Total Soal: <span class="text-[#d8ae45]">{{ $paket->soals->count() }}</span>
        </span>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs text-rose-800 space-y-1">
            @foreach ($errors->all() as $err)
                <p>• {{ $err }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- KOLOM KIRI: FORM TAMBAH PG KOMPLEKS --}}
        <div class="lg:col-span-5 rounded-2xl border border-[#dce6d3] bg-white p-5 shadow-sm lg:sticky lg:top-24">
            <div class="border-b border-[#edf0e9] pb-3 mb-4 flex items-center justify-between">
                <h2 class="display-font text-base font-bold text-[#0d4a36]">Tambah Soal PG Kompleks</h2>
                <span class="rounded-full bg-blue-100 px-2.5 py-0.5 text-[11px] font-bold text-blue-800">
                    Opsi {{ $isSma ? 'A - E' : 'A - D' }} (Multi-Jawaban)
                </span>
            </div>

            <form method="POST" action="{{ route('admin.cbt.soal.pg-kompleks.store', $paket) }}" enctype="multipart/form-data" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-[#315440] mb-1">Pertanyaan Soal *</label>
                    <textarea name="pertanyaan" rows="3" required placeholder="Tulis pertanyaan soal..." class="field-control text-sm">{{ old('pertanyaan') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#315440] mb-1">Gambar Pendukung (Opsional, Maks 2MB)</label>
                    <input type="file" name="gambar" accept="image/*" class="block w-full text-xs text-[#365143] file:mr-3 file:rounded-lg file:border-0 file:bg-[#eef5e9] file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-[#0d4a36] hover:file:bg-[#dce6d3]">
                </div>

                <div class="space-y-3">
                    <p class="text-[11px] font-semibold text-[#617064]">Opsi Jawaban & Centang Semua Kunci yang Benar:</p>
                    @foreach ($opsiList as $huruf)
                        @php
                            $lower = strtolower($huruf);
                            $field = 'opsi_' . $lower;
                            $fieldGambar = 'gambar_opsi_' . $lower;
                        @endphp
                        <div class="rounded-xl border border-[#e6ede0] bg-[#fafcf8] p-2.5 space-y-2">
                            <div class="flex items-start gap-2">
                                <span class="mt-1.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#0d4a36] text-xs font-extrabold text-white">
                                    {{ $huruf }}
                                </span>
                                <input type="text" name="{{ $field }}" value="{{ old($field) }}" placeholder="Teks pilihan {{ $huruf }}" class="field-control text-sm py-1.5 bg-white">
                            </div>
                            <div class="pl-9 space-y-1.5">
                                <input type="file" name="{{ $fieldGambar }}" accept="image/*" class="block w-full text-[11px] text-[#365143]">
                                <label class="inline-flex items-center gap-2 text-xs font-semibold text-[#0d4a36] cursor-pointer">
                                    <input type="checkbox" name="kunci_jawaban[]" value="{{ $huruf }}" class="rounded text-[#0d4a36]">
                                    Jadikan Kunci Jawaban Benar
                                </label>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#315440] mb-1">Bobot Nilai</label>
                    <input type="number" name="bobot_nilai" value="{{ old('bobot_nilai', 1) }}" min="1" max="100" class="field-control text-sm">
                </div>

                <button type="submit" class="w-full rounded-xl bg-[#0d4a36] py-2.5 text-sm font-bold text-white hover:bg-[#073528] transition flex items-center justify-center gap-2">
                    <i data-lucide="plus" class="h-4 w-4 text-[#d8ae45]"></i> Simpan Soal Kompleks
                </button>
            </form>
        </div>

        {{-- KOLOM KANAN: DAFTAR SOAL --}}
        <div class="lg:col-span-7 space-y-4">
            @if ($paket->soals->isEmpty())
                <div class="rounded-2xl border border-dashed border-[#c5d4b8] bg-white p-10 text-center">
                    <i data-lucide="check-square" class="mx-auto h-10 w-10 text-[#8fa389] mb-2"></i>
                    <p class="font-bold text-[#0d4a36]">Belum ada soal PG Kompleks di paket ini</p>
                    <p class="text-xs text-[#617064] mt-1">Gunakan formulir di sebelah kiri untuk menambahkan soal multi-jawaban.</p>
                </div>
            @else
                @foreach ($paket->soals as $idx => $soal)
                    <div class="rounded-2xl border border-[#dce6d3] bg-white p-5 shadow-sm space-y-3">
                        <div class="flex items-start justify-between gap-3 border-b border-[#edf0e9] pb-3">
                            <div class="flex items-center gap-2">
                                <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#0d4a36] text-xs font-bold text-white">{{ $idx + 1 }}</span>
                                <span class="rounded-full bg-blue-100 px-2.5 py-0.5 text-[11px] font-bold text-blue-800">
                                    Kunci: {{ is_array($soal->kunci_jawaban) ? implode(', ', $soal->kunci_jawaban) : $soal->kunci_jawaban }}
                                </span>
                                <span class="text-[11px] text-[#617064]">• Bobot: {{ $soal->bobot_nilai }}</span>
                            </div>
                            <form method="POST" action="{{ route('admin.cbt.soal.destroy', $soal) }}" onsubmit="return confirm('Hapus soal ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded-lg border border-[#f2c1ae] px-2.5 py-1 text-xs font-semibold text-[#963d21] hover:bg-[#fff0ea]">Hapus</button>
                            </form>
                        </div>
                        <div class="text-sm text-[#193128] whitespace-pre-line leading-relaxed">{{ $soal->pertanyaan }}</div>

                        @if ($soal->gambar)
                            <div>
                                <img src="{{ asset('storage/' . $soal->gambar) }}" alt="Gambar Soal" class="max-h-52 rounded-xl border border-[#dce6d3]">
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs pt-2">
                            @foreach ($opsiList as $huruf)
                                @php
                                    $lower = strtolower($huruf);
                                    $field = 'opsi_' . $lower;
                                    $fieldGambar = 'gambar_opsi_' . $lower;
                                    $kunciArr = is_array($soal->kunci_jawaban) ? $soal->kunci_jawaban : explode(',', $soal->kunci_jawaban ?? '');
                                    $isKunci = in_array($huruf, $kunciArr);
                                @endphp
                                <div class="flex items-start gap-2 rounded-lg border p-2.5 {{ $isKunci ? 'border-blue-500 bg-blue-50/70 font-bold text-blue-900' : 'border-[#edf0e9] bg-[#fbfdf9] text-[#365143]' }}">
                                    <span class="font-extrabold shrink-0">{{ $huruf }}.</span>
                                    <div class="space-y-1.5 min-w-0">
                                        @if ($soal->$field)
                                            <p class="break-words">{{ $soal->$field }}</p>
                                        @endif
                                        @if ($soal->$fieldGambar)
                                            <img src="{{ asset('storage/' . $soal->$fieldGambar) }}" alt="Opsi {{ $huruf }}" class="max-h-24 rounded-lg border border-[#dce6d3] bg-white object-contain">
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>
@endsection