<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- Favicon: otomatis pakai header_logo --}}
    @php
        $faviconPath = \App\Models\PengaturanSitus::get('header_logo', 'images/logo.png');
        $faviconUrl  = str_starts_with($faviconPath, 'http')
            ? $faviconPath
            : (file_exists(storage_path('app/public/' . $faviconPath))
                ? asset('storage/' . $faviconPath)
                : asset($faviconPath));
    @endphp
    <link rel="icon" type="image/png" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">

    <title>Ruang Ujian CBT — {{ $pendaftaran->nama_lengkap }}</title>

    {{-- Google Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    {{-- Tailwind CSS & Alpine.js CDN --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest"></script>

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .display-font { font-family: 'Fraunces', serif; }
        [x-cloak] { display: none !important; }
    </style>
</head>
<body class="bg-[#f4f7f2] text-[#193128] antialiased min-h-screen flex flex-col select-none">

@php
    $isSma = str_contains(strtolower($pendaftaran->jenjang->nama), 'sma');
    $defaultOpsi = $isSma ? ['A', 'B', 'C', 'D', 'E'] : ['A', 'B', 'C', 'D'];

    $soalList = $jawabans->map(function ($jwb, $loopIdx) use ($defaultOpsi) {
        $snapshot = $jwb->snapshot_soal ?? [];
        $jenisSoal = $snapshot['jenis'] ?? 'pilihan_ganda';
        $soalModel = $jwb->soal;

        $gambarSoalPath = $snapshot['gambar'] ?? ($soalModel->gambar ?? $soalModel->gambar_soal ?? null);

        $dataOpsiTampil = [];

        if ($jenisSoal === 'pilihan_ganda') {
            $opsiTexts = [
                'A' => $snapshot['opsi_a'] ?? ($soalModel->opsi_a ?? null),
                'B' => $snapshot['opsi_b'] ?? ($soalModel->opsi_b ?? null),
                'C' => $snapshot['opsi_c'] ?? ($soalModel->opsi_c ?? null),
                'D' => $snapshot['opsi_d'] ?? ($soalModel->opsi_d ?? null),
                'E' => $snapshot['opsi_e'] ?? ($soalModel->opsi_e ?? null),
            ];
            $urutanOpsi = is_array($jwb->urutan_opsi) && !empty($jwb->urutan_opsi)
                ? $jwb->urutan_opsi
                : $defaultOpsi;

            $hurufLabels = ['A', 'B', 'C', 'D', 'E'];
            foreach ($urutanOpsi as $idx => $kodeAsli) {
                if (!empty($opsiTexts[$kodeAsli])) {
                    $dataOpsiTampil[] = [
                        'label_tampil' => $hurufLabels[$idx] ?? $kodeAsli,
                        'kode_asli'    => $kodeAsli,
                        'teks'         => $opsiTexts[$kodeAsli],
                    ];
                }
            }
        }

        // Parse jawaban terpilih jika multi-select (PG Kompleks / Checkbox)
        $jawabanDipilih = $jwb->jawaban_dipilih;
        if ($jenisSoal === 'pg_kompleks' || $jenisSoal === 'benar_salah') {
            if (is_string($jawabanDipilih) && str_starts_with($jawabanDipilih, '[')) {
                $jawabanDipilih = json_decode($jawabanDipilih, true) ?? [];
            } elseif (!is_array($jawabanDipilih)) {
                $jawabanDipilih = $jawabanDipilih ? [$jawabanDipilih] : [];
            }
        }

        return [
            'jawaban_id'      => $jwb->id,
            'nomor'           => $jwb->nomor_urut ?? ($loopIdx + 1),
            'jenis'           => $jenisSoal,
            'pertanyaan'      => $snapshot['pertanyaan'] ?? ($soalModel->pertanyaan ?? ''),
            'gambar_soal'     => $gambarSoalPath ? asset('storage/' . $gambarSoalPath) : null,
            'opsi'            => $dataOpsiTampil,
            'pernyataan'      => $snapshot['pernyataan'] ?? [], // Untuk Benar/Salah atau Angket
            'skala'           => $snapshot['skala'] ?? 5,       // Untuk Angket
            'jawaban_dipilih' => $jawabanDipilih,
            'jawaban_teks'    => $jwb->jawaban_teks ?? '',     // Untuk Uraian
            'ragu_ragu'       => (bool) $jwb->ragu_ragu,
        ];
    })->values();
@endphp

<div x-data="cbtApp()" x-init="init()" class="flex-1 flex flex-col">
    {{-- TOP HEADER BAR --}}
    <header class="sticky top-0 z-30 bg-[#0d4a36] text-white shadow-lg border-b border-[#176346]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div class="hidden sm:flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#d8ae45] text-[#073528] font-bold">
                    <i data-lucide="book-open-check" class="h-5 w-5"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-[.16em] text-[#e9d28b]">
                        {{ $pendaftaran->jenjang->nama }} • {{ $pendaftaran->nomor_pendaftaran }}
                    </p>
                    <h1 class="display-font text-base sm:text-lg font-bold truncate">{{ $pendaftaran->nama_lengkap }}</h1>
                </div>
            </div>

            {{-- Indikator Status Simpan + Countdown Timer --}}
            <div class="flex items-center gap-3">
                <div class="hidden sm:flex items-center gap-1.5 text-xs px-3 py-1.5 rounded-lg bg-white/10 border border-white/10">
                    <template x-if="statusSimpan === 'saving'">
                        <span class="text-[#e9d28b] font-semibold flex items-center gap-1.5">
                            <span class="h-2 w-2 rounded-full bg-[#e9d28b] animate-ping"></span> Menyimpan...
                        </span>
                    </template>
                    <template x-if="statusSimpan === 'saved'">
                        <span class="text-emerald-300 font-semibold">✓ Tersimpan otomatis</span>
                    </template>
                    <template x-if="statusSimpan === 'error'">
                        <span class="text-rose-300 font-semibold">! Gagal simpan</span>
                    </template>
                </div>

                <div class="flex items-center gap-2 rounded-xl px-4 py-2 font-mono text-sm sm:text-base font-extrabold shadow-inner transition"
                     :class="sisaDetik <= 300 ? 'bg-red-600 text-white animate-pulse' : 'bg-[#073528] text-[#e9d28b] border border-[#d8ae45]/40'">
                    <i data-lucide="clock" class="h-4 w-4 shrink-0"></i>
                    <span x-text="formatWaktu(sisaDetik)">00:00:00</span>
                </div>
            </div>
        </div>
    </header>

    {{-- MAIN WORKSPACE --}}
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 grid gap-6 lg:grid-cols-12 items-start">

        {{-- KOLOM KIRI: AREA SOAL (8 Kolom) --}}
        <div class="lg:col-span-8 rounded-2xl bg-white border border-[#dce6d3] shadow-sm overflow-hidden">
            {{-- Header Nomor Soal --}}
            <div class="px-5 sm:px-6 py-4 bg-[#f4f8ee] border-b border-[#dce6d3] flex items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex items-center justify-center rounded-lg bg-[#0d4a36] px-3.5 py-1.5 text-xs font-extrabold uppercase tracking-wide text-white shadow-sm">
                        Soal No. <span class="ml-1 text-[#e9d28b]" x-text="soalAktif.nomor"></span>
                    </span>
                    <span class="text-xs font-semibold text-[#617064] uppercase tracking-wider" x-text="formatJenisSoal(soalAktif.jenis)"></span>
                </div>
            </div>

            {{-- Isi Pertanyaan & Pilihan Berdasarkan Tipe Soal --}}
            <div class="p-5 sm:p-8">
                <template x-if="soalAktif.gambar_soal">
                    <div class="mb-5 p-2 rounded-xl border border-[#dce6d3] bg-[#f8faf5] inline-block">
                        <img :src="soalAktif.gambar_soal" alt="Gambar Soal" class="max-h-72 rounded-lg object-contain">
                    </div>
                </template>

                <div class="text-base sm:text-[17px] text-[#193128] leading-relaxed whitespace-pre-line font-medium mb-7"
                     x-text="soalAktif.pertanyaan">
                </div>

                {{-- 1. PILIHAN GANDA STANDAR --}}
                <template x-if="soalAktif.jenis === 'pilihan_ganda'">
                    <div class="space-y-3">
                        <template x-for="opsi in soalAktif.opsi" :key="opsi.kode_asli">
                            <button type="button"
                                    @click="pilihPg(opsi.kode_asli)"
                                    class="w-full text-left flex items-start gap-3.5 rounded-xl border-2 p-3.5 sm:p-4 transition-all group"
                                    :class="soalAktif.jawaban_dipilih === opsi.kode_asli
                                        ? 'border-[#0d4a36] bg-[#e8f4df] shadow-sm'
                                        : 'border-[#e1e9da] bg-white hover:border-[#5d9f3f] hover:bg-[#f8faf5]'">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-sm font-extrabold transition"
                                      :class="soalAktif.jawaban_dipilih === opsi.kode_asli
                                          ? 'bg-[#0d4a36] text-[#e9d28b] shadow-sm'
                                          : 'bg-[#edf1ec] text-[#244535] group-hover:bg-[#dce6d3]'"
                                      x-text="opsi.label_tampil">
                                </span>
                                <div class="pt-1 flex-1 min-w-0">
                                    <span class="block text-sm sm:text-base text-[#193128] leading-6 whitespace-pre-line font-medium" x-text="opsi.teks"></span>
                                </div>
                            </button>
                        </template>
                    </div>
                </template>

                {{-- 2. PG KOMPLEKS (Multi-Select Checkbox) --}}
                <template x-if="soalAktif.jenis === 'pg_kompleks'">
                    <div class="space-y-3">
                        <p class="text-xs font-semibold text-[#617064] italic mb-2">* Pilih lebih dari satu jawaban yang benar.</p>
                        <template x-for="opsi in soalAktif.opsi" :key="opsi.kode_asli">
                            <label class="w-full text-left flex items-start gap-3.5 rounded-xl border-2 p-3.5 sm:p-4 transition-all cursor-pointer"
                                   :class="Array.isArray(soalAktif.jawaban_dipilih) && soalAktif.jawaban_dipilih.includes(opsi.kode_asli)
                                       ? 'border-[#0d4a36] bg-[#e8f4df] shadow-sm'
                                       : 'border-[#e1e9da] bg-white hover:border-[#5d9f3f] hover:bg-[#f8faf5]'">
                                <input type="checkbox"
                                       :value="opsi.kode_asli"
                                       :checked="Array.isArray(soalAktif.jawaban_dipilih) && soalAktif.jawaban_dipilih.includes(opsi.kode_asli)"
                                       @change="togglePgKompleks(opsi.kode_asli)"
                                       class="mt-1 h-4 w-4 rounded accent-[#0d4a36]">
                                <div class="flex-1 min-w-0">
                                    <span class="font-bold text-sm text-[#0d4a36] mr-2" x-text="opsi.label_tampil + '.'"></span>
                                    <span class="text-sm sm:text-base text-[#193128] font-medium" x-text="opsi.teks"></span>
                                </div>
                            </label>
                        </template>
                    </div>
                </template>

                {{-- 3. BENAR / SALAH --}}
                <template x-if="soalAktif.jenis === 'benar_salah'">
                    <div class="space-y-4">
                        <template x-for="(pernyataan, pIdx) in soalAktif.pernyataan" :key="pIdx">
                            <div class="p-4 rounded-xl border border-[#dce6d3] bg-[#f8faf5] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="text-sm font-medium text-[#193128] flex-1">
                                    <span class="font-bold text-[#0d4a36] mr-2" x-text="(pIdx + 1) + '.'"></span>
                                    <span x-text="pernyataan.teks || pernyataan"></span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button type="button" @click="pilihBenarSalah(pIdx, 'B')"
                                            class="px-4 py-2 rounded-lg text-xs font-bold border-2 transition"
                                            :class="soalAktif.jawaban_dipilih && soalAktif.jawaban_dipilih[pIdx] === 'B' ? 'bg-[#0d4a36] border-[#0d4a36] text-white' : 'bg-white border-[#d6dccf] text-[#244535] hover:bg-[#f4f8ee]'">
                                        BENAR
                                    </button>
                                    <button type="button" @click="pilihBenarSalah(pIdx, 'S')"
                                            class="px-4 py-2 rounded-lg text-xs font-bold border-2 transition"
                                            :class="soalAktif.jawaban_dipilih && soalAktif.jawaban_dipilih[pIdx] === 'S' ? 'bg-[#963d21] border-[#963d21] text-white' : 'bg-white border-[#d6dccf] text-[#244535] hover:bg-[#f4f8ee]'">
                                        SALAH
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- 4. URAIAN --}}
                <template x-if="soalAktif.jenis === 'uraian'">
                    <div>
                        <textarea x-model="soalAktif.jawaban_teks"
                                  @input.debounce.750ms="simpanUraian()"
                                  rows="6"
                                  class="w-full rounded-xl border border-[#d6dccf] bg-white p-4 text-sm text-[#193128] focus:border-[#0d4a36] focus:ring-1 focus:ring-[#0d4a36]"
                                  placeholder="Tuliskan jawaban uraian Anda di sini..."></textarea>
                    </div>
                </template>

                {{-- 5. ANGKET / SKALA LIKERT --}}
                <template x-if="soalAktif.jenis === 'angket'">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-center gap-3 py-4">
                            <template x-for="n in Number(soalAktif.skala || 5)">
                                <button type="button"
                                        @click="pilihAngket(n)"
                                        class="h-12 w-12 rounded-xl font-bold text-sm border-2 transition flex items-center justify-center shadow-sm"
                                        :class="Number(soalAktif.jawaban_dipilih) === n ? 'bg-[#0d4a36] border-[#0d4a36] text-[#e9d28b] scale-105' : 'bg-white border-[#d6dccf] text-[#244535] hover:bg-[#f4f8ee]'"
                                        x-text="n">
                                </button>
                            </template>
                        </div>
                        <p class="text-center text-xs text-[#617064]">Pilih skala dari 1 hingga <span x-text="soalAktif.skala || 5"></span> sesuai dengan penilaian Anda.</p>
                    </div>
                </template>
            </div>

            {{-- Footer Navigasi Sebelumnya / Ragu-Ragu / Selanjutnya --}}
            <div class="px-5 sm:px-6 py-4 bg-[#f8faf5] border-t border-[#e1e9da] flex flex-wrap items-center justify-between gap-3">
                <button type="button"
                        @click="prevSoal()"
                        :disabled="activeIndex === 0"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-[#d6dccf] bg-white px-4 py-2.5 text-xs sm:text-sm font-bold text-[#244535] hover:bg-[#f4f8ee] disabled:opacity-40 disabled:cursor-not-allowed transition">
                    <i data-lucide="chevron-left" class="h-4 w-4"></i> Sebelumnya
                </button>

                <label class="inline-flex items-center gap-2 rounded-xl border-2 border-[#f0e0a8] bg-[#fff8dd] hover:bg-[#fff2ca] px-4 py-2 text-xs sm:text-sm font-bold text-[#805500] cursor-pointer transition">
                    <input type="checkbox"
                           :checked="soalAktif.ragu_ragu"
                           @change="toggleRagu()"
                           class="h-4 w-4 rounded accent-amber-600">
                    Ragu-ragu
                </label>

                <template x-if="activeIndex < soals.length - 1">
                    <button type="button"
                            @click="nextSoal()"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-[#0d4a36] px-5 py-2.5 text-xs sm:text-sm font-bold text-white hover:bg-[#176346] transition shadow-sm">
                        Selanjutnya <i data-lucide="chevron-right" class="h-4 w-4"></i>
                    </button>
                </template>

                <template x-if="activeIndex === soals.length - 1">
                    <button type="button"
                            @click="modalKonfirmasi = true"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-[#5d9f3f] px-5 py-2.5 text-xs sm:text-sm font-bold text-white hover:bg-[#4c8632] transition shadow-md">
                        <i data-lucide="check-circle" class="h-4 w-4"></i> Selesai Ujian
                    </button>
                </template>
            </div>
        </div>

        {{-- KOLOM KANAN: NAVIGASI NOMOR SOAL (4 Kolom) --}}
        <div class="lg:col-span-4 rounded-2xl bg-white border border-[#dce6d3] p-5 sm:p-6 shadow-sm sticky top-24">
            <div class="flex items-center justify-between pb-3.5 mb-4 border-b border-[#e1e9da]">
                <h2 class="display-font text-base font-bold text-[#0d4a36]">Navigasi Nomor Soal</h2>
                <span class="rounded-full bg-[#e8f4df] px-2.5 py-0.5 text-xs font-bold text-[#175b31]">
                    <span x-text="jumlahDijawab"></span>/<span x-text="soals.length"></span> Dijawab
                </span>
            </div>

            {{-- Grid Nomor --}}
            <div class="grid grid-cols-5 sm:grid-cols-8 lg:grid-cols-5 gap-2 mb-5">
                <template x-for="(item, idx) in soals" :key="item.jawaban_id">
                    <button type="button"
                            @click="activeIndex = idx"
                            class="h-10 rounded-xl text-xs font-extrabold border-2 transition flex items-center justify-center"
                            :class="[
                                activeIndex === idx ? 'ring-2 ring-[#d8ae45] ring-offset-2' : '',
                                item.ragu_ragu
                                    ? 'bg-amber-400 border-amber-500 text-amber-950'
                                    : (isSudahDijawab(item)
                                        ? 'bg-[#0d4a36] border-[#0d4a36] text-white'
                                        : 'bg-white border-[#d6dccf] text-[#244535] hover:bg-[#f4f8ee]')
                            ]"
                            x-text="item.nomor">
                    </button>
                </template>
            </div>

            {{-- Keterangan Warna --}}
            <div class="grid grid-cols-3 gap-2 text-[11px] text-[#617064] pb-4 mb-4 border-b border-[#e1e9da]">
                <div class="flex items-center gap-1.5">
                    <span class="h-3.5 w-3.5 shrink-0 rounded bg-[#0d4a36] inline-block"></span>
                    <span>Dijawab</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="h-3.5 w-3.5 shrink-0 rounded bg-amber-400 inline-block"></span>
                    <span>Ragu</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="h-3.5 w-3.5 shrink-0 rounded border-2 border-[#d6dccf] bg-white inline-block"></span>
                    <span>Kosong</span>
                </div>
            </div>

            {{-- Tombol Kumpulkan Ujian --}}
            <button type="button"
                    @click="modalKonfirmasi = true"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#963d21] px-4 py-3 text-sm font-bold text-white hover:bg-[#7a2f19] transition shadow-md">
                <i data-lucide="send" class="h-4 w-4"></i>
                Kumpulkan & Selesaikan Ujian
            </button>
        </div>
    </main>

    {{-- MODAL KONFIRMASI SELESAI UJIAN --}}
    <div x-show="modalKonfirmasi" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
        <div class="w-full max-w-md rounded-2xl bg-white shadow-2xl overflow-hidden border border-[#dce6d3]">
            <div class="bg-[#0d4a36] px-6 py-5 text-white text-center">
                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-[#d8ae45] text-[#073528] mb-2 shadow">
                    <i data-lucide="help-circle" class="h-6 w-6"></i>
                </div>
                <h3 class="display-font text-lg font-bold">Kumpulkan Ujian Sekarang?</h3>
            </div>

            <div class="p-6 space-y-4">
                <div class="rounded-xl bg-[#f8faf5] border border-[#e1e9da] p-4 space-y-2.5 text-sm">
                    <div class="flex justify-between">
                        <span class="text-[#617064]">Total Soal</span>
                        <span class="font-bold text-[#0d4a36]" x-text="soals.length + ' Soal'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#617064]">Sudah Dijawab</span>
                        <span class="font-bold text-emerald-700" x-text="jumlahDijawab + ' Soal'"></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-[#617064]">Belum Dijawab</span>
                        <span class="font-bold text-rose-700" x-text="(soals.length - jumlahDijawab) + ' Soal'"></span>
                    </div>
                </div>

                <p class="text-xs text-[#617064] leading-5 text-center">
                    Setelah dikumpulkan, Anda tidak dapat mengubah jawaban atau mengulang ujian ini kembali.
                </p>

                <div class="flex gap-2.5 pt-2">
                    <button type="button"
                            @click="modalKonfirmasi = false"
                            :disabled="submitting"
                            class="flex-1 rounded-xl border border-[#d6dccf] px-4 py-2.5 text-sm font-bold text-[#244535] hover:bg-[#f4f8ee] transition">
                        Cek Soal Lagi
                    </button>
                    <button type="button"
                            @click="submitFinal()"
                            :disabled="submitting"
                            class="flex-1 rounded-xl bg-[#0d4a36] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#176346] disabled:opacity-50 transition shadow">
                        <span x-text="submitting ? 'Mengirim...' : 'Ya, Kumpulkan'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function cbtApp() {
    return {
        soals: @json($soalList),
        activeIndex: 0,
        sisaDetik: {{ (int) $sisaDetik }},
        statusSimpan: 'saved',
        modalKonfirmasi: false,
        submitting: false,
        timerInterval: null,

        get soalAktif() {
            return this.soals[this.activeIndex];
        },
        get jumlahDijawab() {
            return this.soals.filter(s => this.isSudahDijawab(s)).length;
        },

        isSudahDijawab(item) {
            if (item.jenis === 'uraian') {
                return item.jawaban_teks !== null && item.jawaban_teks.trim() !== '';
            }
            if (item.jenis === 'pg_kompleks' || item.jenis === 'benar_salah') {
                return Array.isArray(item.jawaban_dipilih) && item.jawaban_dipilih.length > 0 && item.jawaban_dipilih.some(v => v !== null && v !== '');
            }
            return item.jawaban_dipilih !== null && item.jawaban_dipilih !== '';
        },

        formatJenisSoal(jenis) {
            const map = {
                'pilihan_ganda': 'Pilihan Ganda',
                'pg_kompleks': 'Pilihan Ganda Kompleks',
                'benar_salah': 'Benar / Salah',
                'uraian': 'Soal Uraian',
                'angket': 'Angket / Kuesioner'
            };
            return map[jenis] || 'Soal Ujian';
        },

        init() {
            if (window.lucide) lucide.createIcons();

            this.timerInterval = setInterval(() => {
                if (this.sisaDetik > 0) {
                    this.sisaDetik--;
                } else {
                    clearInterval(this.timerInterval);
                    this.submitFinal(true);
                }
            }, 1000);
        },

        formatWaktu(detik) {
            const h = Math.floor(detik / 3600);
            const m = Math.floor((detik % 3600) / 60);
            const s = detik % 60;
            return [h, m, s].map(v => String(v).padStart(2, '0')).join(':');
        },

        prevSoal() {
            if (this.activeIndex > 0) this.activeIndex--;
        },

        nextSoal() {
            if (this.activeIndex < this.soals.length - 1) this.activeIndex++;
        },

        async pilihPg(kodeAsli) {
            const current = this.soalAktif;
            current.jawaban_dipilih = kodeAsli;
            await this.kirimKeServer({
                jawaban_id: current.jawaban_id,
                jawaban_dipilih: kodeAsli
            });
        },

        async togglePgKompleks(kodeAsli) {
            const current = this.soalAktif;
            if (!Array.isArray(current.jawaban_dipilih)) {
                current.jawaban_dipilih = [];
            }
            const idx = current.jawaban_dipilih.indexOf(kodeAsli);
            if (idx > -1) {
                current.jawaban_dipilih.splice(idx, 1);
            } else {
                current.jawaban_dipilih.push(kodeAsli);
            }
            await this.kirimKeServer({
                jawaban_id: current.jawaban_id,
                jawaban_dipilih: JSON.stringify(current.jawaban_dipilih)
            });
        },

        async pilihBenarSalah(pIdx, val) {
            const current = this.soalAktif;
            if (!Array.isArray(current.jawaban_dipilih)) {
                current.jawaban_dipilih = {};
            }
            current.jawaban_dipilih[pIdx] = val;
            await this.kirimKeServer({
                jawaban_id: current.jawaban_id,
                jawaban_dipilih: JSON.stringify(current.jawaban_dipilih)
            });
        },

        async simpanUraian() {
            const current = this.soalAktif;
            await this.kirimKeServer({
                jawaban_id: current.jawaban_id,
                jawaban_teks: current.jawaban_teks
            });
        },

        async pilihAngket(val) {
            const current = this.soalAktif;
            current.jawaban_dipilih = val;
            await this.kirimKeServer({
                jawaban_id: current.jawaban_id,
                jawaban_dipilih: String(val)
            });
        },

        async toggleRagu() {
            const current = this.soalAktif;
            current.ragu_ragu = !current.ragu_ragu;
            await this.kirimKeServer({
                jawaban_id: current.jawaban_id,
                ragu_ragu: current.ragu_ragu ? 1 : 0
            });
        },

        async kirimKeServer(payload) {
            this.statusSimpan = 'saving';
            try {
                const res = await fetch('{{ route("student.cbt.simpan-jawaban") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.expired) {
                    window.location.href = '{{ route("student.dashboard") }}';
                    return;
                }
                this.statusSimpan = data.success ? 'saved' : 'error';
            } catch (e) {
                this.statusSimpan = 'error';
            }
        },

        async submitFinal(isAuto = false) {
            if (this.submitting) return;
            this.submitting = true;

            try {
                const res = await fetch('{{ route("student.cbt.selesai") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                const data = await res.json();
                window.location.href = data.redirect || '{{ route("student.dashboard") }}';
            } catch (e) {
                if (!isAuto) {
                    alert('Gagal mengirim jawaban. Periksa koneksi internet Anda lalu klik lagi.');
                    this.submitting = false;
                } else {
                    window.location.reload();
                }
            }
        }
    };
}
</script>
</body>
</html>