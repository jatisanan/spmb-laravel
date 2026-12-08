@extends('layouts.admin')

@section('title', 'Rincian Hasil — ' . ($pendaftaran->nama_lengkap ?? ''))
@section('page-title', 'Rincian & Penilaian Hasil Ujian')
@section('page-subtitle', ($pendaftaran->nama_lengkap ?? '') . ' • ' . ($pendaftaran->nomor_pendaftaran ?? ''))

@section('content')
@php
    $isEksternal = ($pendaftaran->metode_ujian ?? 'link_eksternal') === 'link_eksternal';
@endphp

<div x-data="{
        tabAktif: {{ $pendaftaran->ujianSesis->first()->id ?? 0 }},
        modalReset: false,
        resetAction: ''
    }"
    class="space-y-6">

    {{-- Top Actions --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.cbt.hasil.index') }}"
           class="inline-flex items-center gap-2 rounded-xl border border-[#d6dccf] bg-white px-4 py-2 text-xs font-bold text-[#0d4a36] hover:bg-[#f4f8ee]">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Kembali ke Hasil Ujian
        </a>

        <div class="flex items-center gap-2">
            @if ($pendaftaran)
                <a href="{{ route('admin.pendaftaran.show', $pendaftaran) }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-[#0d4a36] bg-white px-4 py-2 text-xs font-bold text-[#0d4a36] hover:bg-[#f4f8ee]">
                    <i data-lucide="user" class="h-4 w-4"></i> Profil Pendaftar
                </a>
            @endif
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-xs font-semibold text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs text-rose-800 space-y-1">
            @foreach ($errors->all() as $err)
                <p>• {{ $err }}</p>
            @endforeach
        </div>
    @endif

    @if ($isEksternal)
        {{-- PENILAIAN MANUAL UNTUK LINK EKSTERNAL --}}
        <div class="rounded-2xl border border-[#dce6d3] bg-white p-5 sm:p-6 shadow-sm space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#edf0e9]">
                <div class="space-y-1">
                    <div class="flex items-center gap-2">
                        <span class="inline-block rounded-full bg-amber-100 px-3 py-0.5 text-[11px] font-bold text-amber-800">
                            Metode: Link Eksternal
                        </span>
                        <span class="inline-block rounded-full bg-[#e8f4df] px-3 py-0.5 text-[11px] font-bold text-[#175b31]">
                            {{ $pendaftaran->jenjang?->nama ?? '-' }}
                        </span>
                    </div>
                    <h2 class="display-font text-xl font-bold text-[#0d4a36]">{{ $pendaftaran->nama_lengkap }}</h2>
                    <p class="text-xs text-[#617064]">
                        Tanggal Ujian: <strong>{{ $pendaftaran->tanggal_ujian?->isoFormat('D MMMM Y') ?? '—' }}</strong>
                        • Status Saat Ini: <strong>{{ $pendaftaran->status_ujian }}</strong>
                    </p>
                </div>

                @if ($pendaftaran->link_ujian)
                    <a href="{{ $pendaftaran->link_ujian }}" target="_blank" rel="noopener"
                       class="inline-flex items-center gap-1.5 rounded-xl border border-sky-300 bg-sky-50 px-4 py-2 text-xs font-bold text-[#1e4d75] hover:bg-sky-100">
                        <i data-lucide="external-link" class="h-4 w-4"></i> Buka Tautan Ujian
                    </a>
                @endif
            </div>

            <div class="rounded-xl border border-[#dce6d3] bg-[#f8faf5] p-4 text-xs space-y-1">
                <p class="font-bold text-[#244535]">Tautan Ujian Eksternal</p>
                @if ($pendaftaran->link_ujian)
                    <a href="{{ $pendaftaran->link_ujian }}" target="_blank" rel="noopener" class="font-mono text-[#1e4d75] underline break-all">
                        {{ $pendaftaran->link_ujian }}
                    </a>
                @else
                    <p class="text-[#617064] italic">Belum ada link ujian yang diatur.</p>
                @endif
            </div>

            <form method="POST" action="{{ route('admin.cbt.hasil.simpan-nilai-eksternal', $pendaftaran) }}" class="space-y-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="nilai_ujian" class="mb-1.5 block text-xs font-bold text-[#244535]">
                            Nilai Ujian (Manual)
                        </label>
                        <input id="nilai_ujian"
                               type="text"
                               name="nilai_ujian"
                               value="{{ old('nilai_ujian', $pendaftaran->nilai_ujian) }}"
                               placeholder="Contoh: 88 atau 85.5"
                               class="field-control text-sm">
                        <p class="mt-1 text-[11px] text-[#617064]">Kosongkan jika belum ada nilai yang diinput.</p>
                    </div>

                    <div>
                        <label for="status_ujian" class="mb-1.5 block text-xs font-bold text-[#244535]">
                            Status Pelaksanaan Ujian
                        </label>
                        <select id="status_ujian" name="status_ujian" class="field-control text-sm">
                            <option value="Ujian Dibuka" @selected(old('status_ujian', $pendaftaran->status_ujian) === 'Ujian Dibuka')>Ujian Dibuka</option>
                            <option value="Sudah Ujian" @selected(old('status_ujian', $pendaftaran->status_ujian) === 'Sudah Ujian')>Sudah Ujian</option>
                        </select>
                        <p class="mt-1 text-[11px] text-[#617064]">Ubah ke <strong>Sudah Ujian</strong> agar peserta dapat diproses ke tahap kelulusan.</p>
                    </div>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-[#0d4a36] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#176346] shadow-sm transition">
                        <i data-lucide="save" class="h-4 w-4 text-[#e9d28b]"></i>
                        Simpan Nilai Ujian
                    </button>
                </div>
            </form>
        </div>
    @elseif ($pendaftaran->ujianSesis->isEmpty())
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-6 text-center text-amber-800 font-bold">
            Siswa ini belum memiliki riwayat pengerjaan ujian CBT.
        </div>
    @else
        {{-- TAB NAVIGASI PAKET --}}
        <div class="flex overflow-x-auto gap-1.5 border-b border-[#d6e0cc] pb-px">
            @foreach ($pendaftaran->ujianSesis as $sesi)
                <button type="button"
                        @click="tabAktif = {{ $sesi->id }}"
                        :class="tabAktif === {{ $sesi->id }}
                            ? 'bg-white border-[#0d4a36] text-[#0d4a36] border-t-2 border-x font-bold shadow-sm'
                            : 'bg-[#e9f0e2] text-[#244535] border border-[#cdd9c3] font-semibold hover:bg-[#dfe9d4]'"
                        class="whitespace-nowrap rounded-t-xl px-4 py-3 text-xs transition flex items-center gap-2 border-b-0">
                    {{ $sesi->paket?->judul ?? 'Paket Soal' }}

                    {{-- Sembunyikan skor jika paketnya adalah checklist --}}
                    @if ($sesi->status === 'selesai' && $sesi->paket?->kategori_ujian !== 'checklist')
                        <span class="rounded-full bg-[#0d4a36] px-2 py-0.5 text-[10px] text-[#e9d28b]">{{ $sesi->skor_akhir }}</span>
                    @endif
                </button>
            @endforeach
        </div>

        {{-- KONTEN PER PAKET --}}
        @foreach ($pendaftaran->ujianSesis as $sesi)
            @php
                $paket = $sesi->paket;
                $isSma = str_contains(strtolower($pendaftaran?->jenjang?->nama ?? ''), 'sma');
                $opsiList = $isSma ? ['A', 'B', 'C', 'D', 'E'] : ['A', 'B', 'C', 'D'];
                $skorTampil = fmod((float)$sesi->skor_akhir, 1) == 0
                    ? (int) $sesi->skor_akhir
                    : number_format((float)$sesi->skor_akhir, 2);

                $adaUraian = $sesi->jawabans->contains(fn ($item) => (($item->snapshot_soal['jenis'] ?? 'pilihan_ganda') === 'uraian'));
            @endphp

            <div x-show="tabAktif === {{ $sesi->id }}" x-cloak class="space-y-5">

                {{-- KARTU RINGKASAN SKOR PAKET INI --}}
                <div class="rounded-2xl border border-[#dce6d3] bg-white p-5 sm:p-6 shadow-sm">
                    <div class="grid gap-5 lg:grid-cols-12 items-center">
                        <div class="lg:col-span-6 space-y-1.5">
                            <span class="inline-block rounded-full bg-[#e8f4df] px-3 py-0.5 text-[11px] font-bold text-[#175b31]">
                                {{ $pendaftaran?->jenjang?->nama }} • {{ $paket?->judul ?? $sesi->judul_paket_snapshot ?? '—' }}
                            </span>
                            <h2 class="display-font text-xl font-bold text-[#0d4a36]">{{ $pendaftaran?->nama_lengkap }}</h2>
                            <p class="text-xs text-[#617064]">
                                Mulai: <strong>{{ $sesi->waktu_mulai?->isoFormat('D MMM Y, HH:mm:ss') }}</strong>
                                @if ($sesi->waktu_submit)
                                    • Selesai: <strong>{{ $sesi->waktu_submit->isoFormat('HH:mm:ss') }}</strong>
                                @endif
                            </p>
                        </div>

                        <div class="lg:col-span-6 grid grid-cols-4 gap-2.5 text-center">
                            <div class="rounded-xl bg-[#0d4a36] p-3 text-white">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-[#e9d28b]">
                                    {{ $paket?->kategori_ujian === 'checklist' ? 'Skor' : 'Skor Akhir' }}
                                </p>
                                <p class="display-font text-2xl font-bold mt-0.5">
                                    @if ($paket?->kategori_ujian === 'checklist')
                                        —
                                    @else
                                        {{ $sesi->status === 'selesai' ? $skorTampil : '—' }}
                                    @endif
                                </p>
                            </div>
                            <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Benar</p>
                                <p class="text-xl font-extrabold text-emerald-800 mt-0.5">{{ $sesi->jumlah_benar }}</p>
                            </div>
                            <div class="rounded-xl bg-rose-50 border border-rose-200 p-3">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-rose-700">Salah</p>
                                <p class="text-xl font-extrabold text-rose-800 mt-0.5">{{ $sesi->jumlah_salah }}</p>
                            </div>
                            <div class="rounded-xl bg-gray-50 border border-gray-200 p-3">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-gray-600">Kosong</p>
                                <p class="text-xl font-extrabold text-gray-800 mt-0.5">{{ $sesi->jumlah_kosong }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- DAFTAR LEMBAR JAWABAN --}}
                @if ($adaUraian)
                    <form method="POST" action="{{ route('admin.cbt.hasil.simpan-nilai-uraian', $sesi) }}" class="space-y-4">
                        @csrf
                @else
                    <div class="space-y-3.5">
                @endif

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="display-font text-lg font-bold text-[#0d4a36]">Rincian Jawaban Per Nomor Soal</h3>
                        @if ($adaUraian)
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#0d4a36] px-4 py-2 text-xs font-bold text-white hover:bg-[#176346] shadow-sm transition">
                                <i data-lucide="save" class="h-4 w-4 text-[#e9d28b]"></i>
                                Simpan Nilai Uraian
                            </button>
                        @endif
                    </div>

                    @foreach ($sesi->jawabans as $jwb)
                        @php
                            $soal = $jwb->soal;
                            $snap = is_array($jwb->snapshot_soal) ? $jwb->snapshot_soal : [];
                            $jenis = $snap['jenis'] ?? 'pilihan_ganda';
                            $pertanyaanText = $soal?->pertanyaan ?? ($soal?->pernyataan ?? ($snap['pertanyaan'] ?? ($snap['pernyataan'] ?? '(Pertanyaan telah dihapus)')));
                            $dipilih = $jwb->jawaban_dipilih;
                        @endphp

                        {{-- 1. SOAL URAIAN (KOREKSI / INPUT NILAI MANUAL) --}}
                        @if ($jenis === 'uraian')
                            @php
                                $maxBobot = max(1, (float) ($snap['bobot_nilai'] ?? 1));
                                $nilaiManual = $snap['nilai_manual'] ?? '';
                                $sudahDinilai = $nilaiManual !== '' && $nilaiManual !== null;
                            @endphp
                            <div class="rounded-2xl border {{ $sudahDinilai ? 'border-emerald-300' : 'border-amber-300' }} bg-white p-5 shadow-sm space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#edf0e9]">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#0d4a36] text-xs font-bold text-white">
                                            {{ $jwb->nomor_urut }}
                                        </span>
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">
                                            Uraian • Koreksi Manual (Maks. {{ $maxBobot }})
                                        </span>
                                        @if ($sudahDinilai)
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">
                                                ✓ Dinilai: {{ $nilaiManual }}
                                            </span>
                                        @else
                                            <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-bold text-gray-600">
                                                Menunggu Penilaian
                                            </span>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <label for="nilai_uraian_{{ $jwb->id }}" class="text-xs font-bold text-[#244535]">
                                            Input Nilai (0 - {{ $maxBobot }}):
                                        </label>
                                        <input id="nilai_uraian_{{ $jwb->id }}"
                                               type="number"
                                               step="any"
                                               min="0"
                                               max="{{ $maxBobot }}"
                                               name="nilai[{{ $jwb->id }}]"
                                               value="{{ old('nilai.' . $jwb->id, $nilaiManual) }}"
                                               placeholder="0"
                                               class="w-24 rounded-lg border border-[#c8d4bf] bg-[#fafcf8] px-2.5 py-1.5 text-xs font-bold text-[#0d4a36] focus:border-[#0d4a36] focus:outline-none">
                                    </div>
                                </div>

                                <p class="text-sm text-[#193128] whitespace-pre-line leading-relaxed">{{ $pertanyaanText }}</p>

                                <div class="rounded-xl border border-[#dce6d3] bg-[#f8faf5] p-3.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#617064] mb-1">Jawaban Santri</p>
                                    @if (filled(trim((string) $jwb->jawaban_teks)))
                                        <p class="text-sm text-[#193128] whitespace-pre-line leading-relaxed">{{ $jwb->jawaban_teks }}</p>
                                    @else
                                        <p class="text-xs italic text-[#617064]">Tidak ada jawaban teks yang diketik.</p>
                                    @endif
                                </div>
                            </div>

                        {{-- 2. SOAL ANGKET --}}
                        @elseif ($jenis === 'angket')
                            @php
                                $skala = in_array((int) ($snap['skala'] ?? $snap['bobot_nilai'] ?? 5), [4, 5], true)
                                    ? (int) ($snap['skala'] ?? $snap['bobot_nilai'] ?? 5)
                                    : 5;
                                $sifat = ($snap['sifat'] ?? 'positif') === 'negatif' ? 'negatif' : 'positif';
                                $valAngket = ($dipilih !== null && trim((string) $dipilih) !== '') ? (int) trim((string) $dipilih) : null;
                                $skorAngket = $valAngket !== null
                                    ? ($sifat === 'negatif' ? (($skala + 1) - $valAngket) : $valAngket)
                                    : 0;
                            @endphp
                            <div class="rounded-2xl border border-[#dce6d3] bg-white p-5 shadow-sm space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#edf0e9]">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#0d4a36] text-xs font-bold text-white">
                                            {{ $jwb->nomor_urut }}
                                        </span>
                                        <span class="rounded-full bg-purple-100 px-2.5 py-0.5 text-[11px] font-bold text-purple-800">
                                            Angket (Skala 1–{{ $skala }} • {{ ucfirst($sifat) }})
                                        </span>
                                    </div>
                                    <div class="text-xs">
                                        <span class="text-[#617064]">Pilihan:</span>
                                        <strong class="font-mono text-[#0d4a36]">{{ $valAngket ?? '—' }}</strong>
                                        <span class="mx-1.5 text-gray-300">|</span>
                                        <span class="text-[#617064]">Poin:</span>
                                        <strong class="font-mono text-[#0d4a36]">{{ $skorAngket }}</strong>
                                    </div>
                                </div>
                                <p class="text-sm text-[#193128] whitespace-pre-line leading-relaxed">{{ $pertanyaanText }}</p>
                            </div>

                        {{-- 3. SOAL PG KOMPLEKS --}}
                        @elseif ($jenis === 'pg_kompleks')
                            @php
                                $rawJwb = $dipilih;
                                $dipilihArr = is_array($rawJwb)
                                    ? $rawJwb
                                    : ((is_string($rawJwb) && str_starts_with(trim($rawJwb), '['))
                                        ? (json_decode($rawJwb, true) ?? [])
                                        : array_filter(array_map('trim', explode(',', (string) $rawJwb))));
                                $dipilihNorm = collect($dipilihArr)->map(fn ($v) => strtoupper(trim((string) $v)))->filter()->unique()->values()->all();

                                $kunciRaw = $snap['kunci_jawaban'] ?? [];
                                $kunciArr = is_array($kunciRaw)
                                    ? $kunciRaw
                                    : ((is_string($kunciRaw) && str_starts_with(trim($kunciRaw), '['))
                                        ? (json_decode($kunciRaw, true) ?? [])
                                        : array_filter(array_map('trim', explode(',', (string) $kunciRaw))));
                                $kunciNorm = collect($kunciArr)->map(fn ($v) => strtoupper(trim((string) $v)))->filter()->unique()->values()->all();

                                $cocok = count(array_intersect($dipilihNorm, $kunciNorm));
                                $isKosong = empty($dipilihNorm);
                            @endphp
                            <div class="rounded-2xl border {{ $isKosong ? 'border-gray-300' : ($cocok > 0 ? 'border-emerald-300' : 'border-rose-300') }} bg-white p-5 shadow-sm space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#edf0e9]">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#0d4a36] text-xs font-bold text-white">
                                            {{ $jwb->nomor_urut }}
                                        </span>
                                        <span class="rounded-full bg-blue-100 px-2.5 py-0.5 text-[11px] font-bold text-blue-800">
                                            PG Kompleks • Poin: {{ $cocok }}
                                        </span>
                                    </div>
                                    <div class="text-xs">
                                        <span class="text-[#617064]">Dipilih:</span>
                                        <strong class="font-mono text-[#0d4a36]">{{ !empty($dipilihNorm) ? implode(', ', $dipilihNorm) : '—' }}</strong>
                                        <span class="mx-1.5 text-gray-300">|</span>
                                        <span class="text-[#617064]">Kunci:</span>
                                        <strong class="font-mono text-[#0d4a36]">{{ !empty($kunciNorm) ? implode(', ', $kunciNorm) : '—' }}</strong>
                                    </div>
                                </div>
                                <p class="text-sm text-[#193128] whitespace-pre-line leading-relaxed">{{ $pertanyaanText }}</p>
                            </div>

                        {{-- 4. SOAL BENAR / SALAH --}}
                        @elseif ($jenis === 'benar_salah')
                            @php
                                if (is_array($dipilih)) {
                                    $firstVal = reset($dipilih);
                                } elseif (is_string($dipilih) && trim($dipilih) !== '' && (str_starts_with(trim($dipilih), '[') || str_starts_with(trim($dipilih), '{'))) {
                                    $dec = json_decode($dipilih, true);
                                    $firstVal = is_array($dec) ? reset($dec) : $dipilih;
                                } else {
                                    $firstVal = $dipilih;
                                }
                                $normBs = function ($v) {
                                    if ($v === null || is_array($v) || is_object($v)) return null;
                                    $s = strtoupper(trim((string) $v));
                                    if (in_array($s, ['B', 'BENAR', 'TRUE', '1'], true)) return 'BENAR';
                                    if (in_array($s, ['S', 'SALAH', 'FALSE', '0'], true)) return 'SALAH';
                                    return $s !== '' ? $s : null;
                                };
                                $dipBs = $normBs($firstVal);
                                $kunBs = $normBs($snap['kunci_jawaban'] ?? ($soal?->kunci_jawaban ?? null));
                                $isKosong = $dipBs === null;
                                $isBenar = !$isKosong && $kunBs !== null && $dipBs === $kunBs;
                            @endphp
                            <div class="rounded-2xl border {{ $isKosong ? 'border-gray-300' : ($isBenar ? 'border-emerald-300' : 'border-rose-300') }} bg-white p-5 shadow-sm space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#edf0e9]">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#0d4a36] text-xs font-bold text-white">
                                            {{ $jwb->nomor_urut }}
                                        </span>
                                        @if ($isKosong)
                                            <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-bold text-gray-600">Tidak Dijawab</span>
                                        @elseif ($isBenar)
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">✓ Benar</span>
                                        @else
                                            <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-800">✕ Salah</span>
                                        @endif
                                    </div>
                                    <div class="text-xs">
                                        <span class="text-[#617064]">Jawaban Santri:</span>
                                        <strong class="font-mono {{ $isKosong ? 'text-gray-500' : ($isBenar ? 'text-emerald-700' : 'text-rose-700') }}">{{ $dipBs ?? '—' }}</strong>
                                        <span class="mx-1.5 text-gray-300">|</span>
                                        <span class="text-[#617064]">Kunci:</span>
                                        <strong class="font-mono text-[#0d4a36]">{{ $kunBs ?? '—' }}</strong>
                                    </div>
                                </div>
                                <p class="text-sm text-[#193128] whitespace-pre-line leading-relaxed">{{ $pertanyaanText }}</p>
                            </div>

                        {{-- 5. SOAL CHECKLIST (HASIL JAWABAN SANTRI, TANPA SKOR) --}}
                        @elseif ($jenis === 'checklist')
                            @php
                                $rawDip = $jwb->jawaban_dipilih;
                                $dipChecklist = is_array($rawDip)
                                    ? $rawDip
                                    : ((is_string($rawDip) && str_starts_with(trim($rawDip), '['))
                                        ? (json_decode($rawDip, true) ?? [])
                                        : array_filter(array_map('trim', explode(',', (string) $rawDip))));
                                $dipSet = collect($dipChecklist)->map(fn ($v) => (string) $v)->flip();

                                $itemsChk = is_array($snap['items'] ?? null) ? $snap['items'] : [];
                                $daftarChecklist = [];
                                $labelTerpilih = [];

                                foreach ($itemsChk as $cIdx => $it) {
                                    $kodeItem = is_array($it) ? (string) ($it['kode'] ?? ('item_' . ($cIdx + 1))) : ('item_' . ($cIdx + 1));
                                    $labelItem = is_array($it) ? (string) ($it['label'] ?? $kodeItem) : (string) $it;
                                    $isCentang = $dipSet->has($kodeItem);

                                    $daftarChecklist[] = [
                                        'no'        => $cIdx + 1,
                                        'kode'      => $kodeItem,
                                        'label'     => $labelItem,
                                        'centang'   => $isCentang,
                                    ];

                                    if ($isCentang) {
                                        $labelTerpilih[] = $labelItem;
                                    }
                                }
                            @endphp
                            <div class="rounded-2xl border border-teal-200 bg-white p-5 shadow-sm space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#edf0e9]">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#0d4a36] text-xs font-bold text-white">
                                            {{ $jwb->nomor_urut }}
                                        </span>
                                        <span class="rounded-full bg-teal-100 px-2.5 py-0.5 text-[11px] font-bold text-teal-800">
                                            Checklist • {{ count($labelTerpilih) }}/{{ count($daftarChecklist) }} Dipilih
                                        </span>
                                    </div>
                                    <div class="text-xs text-[#617064]">
                                        Status: <strong class="text-[#0d4a36]">{{ count($labelTerpilih) > 0 ? 'Sudah Diisi' : 'Belum Dicentang' }}</strong>
                                    </div>
                                </div>

                                <p class="text-sm text-[#193128] whitespace-pre-line leading-relaxed">{{ $pertanyaanText }}</p>

                                <div class="space-y-2">
                                    @foreach ($daftarChecklist as $itemChk)
                                        <div class="flex items-center justify-between gap-3 rounded-xl border px-3.5 py-2.5 text-xs {{ $itemChk['centang'] ? 'border-emerald-400 bg-emerald-50/80 text-emerald-950 font-semibold' : 'border-[#e6ede0] bg-[#fafcf8] text-[#617064]' }}">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded border text-[11px] font-extrabold {{ $itemChk['centang'] ? 'border-[#0d4a36] bg-[#0d4a36] text-[#e9d28b]' : 'border-[#b9c6b2] bg-white text-transparent' }}">
                                                    ✓
                                                </span>
                                                <span class="break-words">{{ $itemChk['no'] }}. {{ $itemChk['label'] }}</span>
                                            </div>
                                            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $itemChk['centang'] ? 'bg-emerald-700 text-white' : 'bg-gray-100 text-gray-500' }}">
                                                {{ $itemChk['centang'] ? 'Dipilih' : 'Tidak Dipilih' }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="rounded-xl border border-[#dce6d3] bg-[#f8faf5] p-3 text-xs">
                                    <span class="font-bold text-[#244535]">Ringkasan Jawaban Santri:</span>
                                    @if (count($labelTerpilih) > 0)
                                        <span class="text-[#193128]">{{ implode('; ', $labelTerpilih) }}</span>
                                    @else
                                        <span class="italic text-[#617064]">Tidak ada item yang dicentang.</span>
                                    @endif
                                </div>
                            </div>
                            
                        {{-- 6. PILIHAN GANDA STANDAR --}}
                        @else
                            @php
                                $kunci = $soal?->kunci_jawaban ?? ($snap['kunci_jawaban'] ?? '-');
                                $isKosong = empty($dipilih);
                                $isBenar = !$isKosong && strtoupper((string) $dipilih) === strtoupper((string) $kunci);
                            @endphp
                            <div class="rounded-2xl border {{ $isKosong ? 'border-gray-300 bg-white' : ($isBenar ? 'border-emerald-300 bg-white' : 'border-rose-300 bg-white') }} p-5 shadow-sm">
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-3 border-b border-[#edf0e9]">
                                    <div class="flex items-center gap-2">
                                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#0d4a36] text-xs font-bold text-white">
                                            {{ $jwb->nomor_urut }}
                                        </span>
                                        @if ($isKosong)
                                            <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-bold text-gray-600">Tidak Dijawab</span>
                                        @elseif ($isBenar)
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">✓ Benar</span>
                                        @else
                                            <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-800">✕ Salah</span>
                                        @endif
                                    </div>

                                    <div class="text-xs">
                                        <span class="text-[#617064]">Jawaban Santri:</span>
                                        <strong class="font-mono {{ $isKosong ? 'text-gray-500' : ($isBenar ? 'text-emerald-700' : 'text-rose-700') }}">
                                            {{ $dipilih ?: '—' }}
                                        </strong>
                                        <span class="mx-1.5 text-gray-300">|</span>
                                        <span class="text-[#617064]">Kunci:</span>
                                        <strong class="font-mono text-[#0d4a36]">{{ $kunci }}</strong>
                                    </div>
                                </div>

                                <p class="text-sm text-[#193128] whitespace-pre-line leading-relaxed mb-3">{{ $pertanyaanText }}</p>

                                @if ($soal?->gambar)
                                    <div class="mb-3">
                                        <img src="{{ asset('storage/' . $soal->gambar) }}" alt="Gambar Soal" class="max-h-44 rounded-lg border border-[#dce6d3]">
                                    </div>
                                @endif

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                                    @foreach ($opsiList as $huruf)
                                        @php
                                            $lower = strtolower($huruf);
                                            $field = 'opsi_' . $lower;
                                            $fieldGambar = 'gambar_opsi_' . $lower;
                                            $teksOpsi = $soal?->$field ?? ($snap[$field] ?? null);
                                            $isKunciOpsi = strtoupper((string) $kunci) === $huruf;
                                            $isPilihanSantri = strtoupper((string) $dipilih) === $huruf;

                                            $boxClass = 'border-[#edf0e9] bg-[#fbfdf9] text-[#365143]';
                                            if ($isKunciOpsi) {
                                                $boxClass = 'border-emerald-500 bg-emerald-50 font-bold text-emerald-900';
                                            } elseif ($isPilihanSantri && !$isBenar) {
                                                $boxClass = 'border-rose-400 bg-rose-50 font-bold text-rose-900';
                                            }
                                        @endphp
                                        @if ($teksOpsi || $soal?->$fieldGambar)
                                            <div class="flex items-start justify-between gap-2 rounded-lg border p-2.5 {{ $boxClass }}">
                                                <div class="flex items-start gap-2 min-w-0">
                                                    <span class="font-extrabold shrink-0">{{ $huruf }}.</span>
                                                    <div class="space-y-1.5 min-w-0">
                                                        @if ($teksOpsi)
                                                            <p class="break-words">{{ $teksOpsi }}</p>
                                                        @endif
                                                        @if ($soal?->$fieldGambar)
                                                            <img src="{{ asset('storage/' . $soal->$fieldGambar) }}"
                                                                 alt="Gambar Opsi {{ $huruf }}"
                                                                 class="max-h-24 rounded border border-[#dce6d3] bg-white object-contain">
                                                        @endif
                                                    </div>
                                                </div>
                                                @if ($isKunciOpsi)
                                                    <span class="shrink-0 text-[10px] uppercase tracking-wider text-emerald-700">Kunci</span>
                                                @elseif ($isPilihanSantri)
                                                    <span class="shrink-0 text-[10px] uppercase tracking-wider text-rose-700">Dipilih</span>
                                                @endif
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endforeach

                    @if ($adaUraian)
                        <div class="flex justify-end pt-2">
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#0d4a36] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#176346] shadow-sm transition">
                                <i data-lucide="save" class="h-4 w-4 text-[#e9d28b]"></i>
                                Simpan Nilai Uraian
                            </button>
                        </div>
                    </form>
                    @else
                    </div>
                    @endif
            </div>
        @endforeach
    @endif
</div>
@endsection