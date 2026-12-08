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

    <title>Ruang Ujian CBT — {{ $pendaftaran->nama_lengkap ?? 'Peserta' }}</title>

    {{-- Google Fonts & Tailwind --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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
    $paket = $paket ?? null;
    $isPreview = $isPreview ?? false;

    $isSma = str_contains(strtolower($pendaftaran->jenjang->nama ?? ($paket?->jenjang?->nama ?? '')), 'sma');
    $defaultOpsi = $isSma ? ['A', 'B', 'C', 'D', 'E'] : ['A', 'B', 'C', 'D'];

    $bsCollection = collect($paket?->soalsBenarSalah ?? [])->values();
    $bsById = $bsCollection->keyBy('id');
    $bsCursor = 0;

    $soalList = $jawabans->map(function ($jwb, $loopIdx) use ($defaultOpsi, $bsCollection, $bsById, &$bsCursor) {
        $snapshot = $jwb->snapshot_soal ?? [];
        $jenisSoal = $snapshot['jenis'] ?? 'pilihan_ganda';
        $soalModel = $jwb->soal;

        $bsModel = null;
        if ($jenisSoal === 'benar_salah') {
            if (!empty($snapshot['soal_id']) && $bsById->has($snapshot['soal_id'])) {
                $bsModel = $bsById->get($snapshot['soal_id']);
            } elseif ($soalModel && isset($soalModel->pernyataan)) {
                $bsModel = $soalModel;
            } elseif ($bsCollection->has($bsCursor)) {
                $bsModel = $bsCollection->get($bsCursor);
            }
            $bsCursor++;
        }

        $gambarSoalPath = $snapshot['gambar'] ?? ($bsModel->gambar ?? ($soalModel->gambar ?? null));
        $dataOpsiTampil = [];

        // 1. Pilihan Ganda Standar
        if ($jenisSoal === 'pilihan_ganda') {
            $opsiTexts = [
                'A' => $snapshot['opsi_a'] ?? ($soalModel->opsi_a ?? null),
                'B' => $snapshot['opsi_b'] ?? ($soalModel->opsi_b ?? null),
                'C' => $snapshot['opsi_c'] ?? ($soalModel->opsi_c ?? null),
                'D' => $snapshot['opsi_d'] ?? ($soalModel->opsi_d ?? null),
                'E' => $snapshot['opsi_e'] ?? ($soalModel->opsi_e ?? null),
            ];
            foreach ($defaultOpsi as $huruf) {
                if (!empty($opsiTexts[$huruf])) {
                    $dataOpsiTampil[] = [
                        'label_tampil' => $huruf,
                        'kode_asli'    => $huruf,
                        'teks'         => $opsiTexts[$huruf],
                    ];
                }
            }
        }

        // 2. Pilihan Ganda Kompleks / Opsi kustom dari snapshot
        elseif ($jenisSoal === 'pg_kompleks') {
            $rawOpsiKompleks = $snapshot['opsi'] ?? ($soalModel->opsi_json ?? ($soalModel->opsi ?? []));
            while (is_string($rawOpsiKompleks)) {
                $rawOpsiKompleks = json_decode($rawOpsiKompleks, true);
            }
            $opsiKompleks = is_array($rawOpsiKompleks) ? $rawOpsiKompleks : [];

            $normalizedOpsi = [];
            foreach ($opsiKompleks as $k => $v) {
                if (is_array($v) && isset($v['kode']) && !is_string($k)) {
                    $kodeHuruf = strtoupper((string) $v['kode']);
                    $normalizedOpsi[$kodeHuruf] = $v;
                } elseif (is_string($k)) {
                    $kodeHuruf = strtoupper(trim($k));
                    $normalizedOpsi[$kodeHuruf] = $v;
                }
            }

            foreach ($defaultOpsi as $huruf) {
                if (!isset($normalizedOpsi[$huruf])) {
                    continue;
                }
                $detail = $normalizedOpsi[$huruf];
                $teksOpt = is_array($detail) ? ($detail['teks'] ?? '') : (string) $detail;
                $gbrOpt  = is_array($detail) && !empty($detail['gambar'])
                    ? asset('storage/' . $detail['gambar'])
                    : null;

                if (trim($teksOpt) !== '' || $gbrOpt !== null) {
                    $dataOpsiTampil[] = [
                        'label_tampil' => $huruf,
                        'kode_asli'    => $huruf,
                        'teks'         => $teksOpt,
                        'gambar'       => $gbrOpt,
                    ];
                }
            }
        }

        $teksUtama = $snapshot['pertanyaan']
            ?? ($snapshot['pernyataan'] ?? ($bsModel->pernyataan ?? ($soalModel->pernyataan ?? ($soalModel->pertanyaan ?? ''))));

        $pernyataanItems = [];
        if ($jenisSoal === 'benar_salah') {
            $rawPernyataan = $snapshot['pernyataan_list'] ?? [];
            foreach ((is_array($rawPernyataan) ? $rawPernyataan : [$rawPernyataan]) as $itemP) {
                if (is_array($itemP)) {
                    $teksItem = (string) ($itemP['teks'] ?? $itemP['pernyataan'] ?? '');
                } elseif (is_object($itemP)) {
                    $teksItem = (string) ($itemP->teks ?? $itemP->pernyataan ?? '');
                } else {
                    $teksItem = (string) ($itemP ?? '');
                }
                if (trim($teksItem) !== '') {
                    $pernyataanItems[] = ['teks' => $teksItem];
                }
            }
            if (empty($pernyataanItems) && trim((string) $teksUtama) !== '') {
                $pernyataanItems[] = ['teks' => (string) $teksUtama];
            }
        }

        $jawabanDipilih = $jwb->jawaban_dipilih;
        // ✅ CHECKLIST: sertakan 'checklist' agar jawaban_dipilih otomatis jadi array []
        if ($jenisSoal === 'pg_kompleks' || $jenisSoal === 'benar_salah' || $jenisSoal === 'checklist') {
            if (is_string($jawabanDipilih) && str_starts_with($jawabanDipilih, '[')) {
                $jawabanDipilih = json_decode($jawabanDipilih, true) ?? [];
            } elseif (!is_array($jawabanDipilih)) {
                $jawabanDipilih = $jawabanDipilih ? [$jawabanDipilih] : [];
            }
        }

        // ================================================================
        // LABEL SKALA LIKERT UNTUK ANGKET
        // ================================================================
        $sifatAngket = $snapshot['sifat'] ?? ($soalModel->sifat ?? 'positif');
        $skalaAngket = (int) ($snapshot['skala'] ?? ($soalModel->bobot_nilai ?? 4));

        $labelSkala = [];
        if ($jenisSoal === 'angket') {
            if ($skalaAngket === 5) {
                $labelSkala = ($sifatAngket === 'negatif')
                    ? [
                        1 => 'Sangat Setuju',
                        2 => 'Setuju',
                        3 => 'Netral',
                        4 => 'Tidak Setuju',
                        5 => 'Sangat Tidak Setuju',
                    ]
                    : [
                        1 => 'Sangat Tidak Setuju',
                        2 => 'Tidak Setuju',
                        3 => 'Netral',
                        4 => 'Setuju',
                        5 => 'Sangat Setuju',
                    ];
            } else {
                // skala 4
                $labelSkala = ($sifatAngket === 'negatif')
                    ? [
                        1 => 'Sangat Setuju',
                        2 => 'Setuju',
                        3 => 'Tidak Setuju',
                        4 => 'Sangat Tidak Setuju',
                    ]
                    : [
                        1 => 'Sangat Tidak Setuju',
                        2 => 'Tidak Setuju',
                        3 => 'Setuju',
                        4 => 'Sangat Setuju',
                    ];
            }
        }

        return [
            'jawaban_id'      => $jwb->id,
            'nomor'           => $jwb->nomor_urut ?? ($loopIdx + 1),
            'jenis'           => $jenisSoal,
            'pertanyaan'      => (string) $teksUtama,
            'gambar_soal'     => $gambarSoalPath ? asset('storage/' . $gambarSoalPath) : null,
            'opsi'            => $dataOpsiTampil,
            'pernyataan'      => $pernyataanItems,
            'skala'           => $skalaAngket,
            'label_skala'     => $labelSkala,
            'sifat'           => $sifatAngket,
            // ✅ CHECKLIST
            'checklist_items' => is_array($snapshot['items'] ?? null) ? $snapshot['items'] : [],
            'jawaban_dipilih' => $jawabanDipilih,
            'jawaban_teks'    => $jwb->jawaban_teks ?? '',
            'ragu_ragu'       => (bool) $jwb->ragu_ragu,
        ];
    })->values();
@endphp

<div x-data="cbtApp()" x-init="init()" class="flex-1 flex flex-col">
    {{-- TOP HEADER --}}
    <header class="sticky top-0 z-30 bg-[#0d4a36] text-white shadow-lg border-b border-[#176346]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3.5 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="hidden sm:flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#d8ae45] text-[#073528] font-bold">
                    <i data-lucide="book-open-check" class="h-5 w-5"></i>
                </div>
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[.16em] text-[#e9d28b]">
                        {{ $pendaftaran->jenjang->nama ?? ($paket?->jenjang?->nama ?? 'Ujian') }} • {{ $paket?->judul ?? 'Preview Paket' }}
                    </p>
                    <h1 class="display-font text-base sm:text-lg font-bold">{{ $pendaftaran->nama_lengkap ?? 'Peserta' }}</h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <div class="text-xs px-3 py-1.5 rounded-lg bg-white/10">
                    <span x-text="isPreview ? 'Mode Preview Admin' : (statusSimpan === 'saved' ? '✓ Tersimpan' : (statusSimpan === 'saving' ? 'Menyimpan...' : 'Gagal simpan (draf lokal aman)'))"
                          :class="isPreview || statusSimpan === 'saved' ? 'text-emerald-300' : 'text-amber-300'"></span>
                </div>

                <div class="flex items-center gap-2 rounded-xl px-4 py-2 font-mono text-sm sm:text-base font-extrabold bg-[#073528] text-[#e9d28b] border border-[#d8ae45]/40"
                     :class="!isPreview && sisaDetik <= 300 ? 'bg-red-600 text-white animate-pulse' : ''">
                    <i data-lucide="clock" class="h-4 w-4"></i>
                    <span x-text="formatWaktu(sisaDetik)">00:00:00</span>
                </div>
            </div>
        </div>
    </header>

    {{-- MAIN CONTENT --}}
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 grid gap-6 lg:grid-cols-12 items-start">

        {{-- ===== KOLOM KIRI (SOAL + JAWABAN + NAV) ===== --}}
        <div class="lg:col-span-8 space-y-4">

            {{-- ===== CARD 1: SOAL ===== --}}
            <div class="rounded-2xl bg-white border border-[#dce6d3] shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-[#0d4a36] text-white flex items-center justify-between">
                    <span class="inline-flex items-center gap-2 text-xs font-extrabold uppercase tracking-wider">
                        <i data-lucide="file-text" class="h-4 w-4 text-[#e9d28b]"></i>
                        Soal No. <span class="text-[#e9d28b]" x-text="soalAktif ? soalAktif.nomor : 1"></span>
                    </span>
                    <span class="text-[10px] font-bold px-2.5 py-1 rounded-full bg-white/15 text-[#e9d28b] uppercase" x-text="soalAktif ? soalAktif.jenis.replace('_', ' ') : ''"></span>
                </div>

                <div class="p-6 sm:p-8 space-y-5">
                    {{-- Gambar Soal --}}
                    <template x-if="soalAktif && soalAktif.gambar_soal">
                        <div class="p-2 rounded-xl border border-[#dce6d3] bg-[#f8faf5] inline-block">
                            <img :src="soalAktif.gambar_soal" class="max-h-64 rounded-lg object-contain">
                        </div>
                    </template>

                    {{-- Teks Soal (selain benar_salah karena BS punya pernyataan sendiri) --}}
                    <template x-if="soalAktif && soalAktif.pertanyaan && soalAktif.jenis !== 'benar_salah'">
                        <div class="text-base sm:text-lg text-[#193128] font-medium leading-relaxed whitespace-pre-line" x-text="soalAktif.pertanyaan"></div>
                    </template>

                    {{-- Info tambahan per jenis --}}
                    <template x-if="soalAktif && soalAktif.jenis === 'benar_salah'">
                        <p class="text-xs font-semibold text-[#617064] italic">Tentukan Benar/Salah untuk setiap pernyataan di bawah ini:</p>
                    </template>

                    <template x-if="soalAktif && soalAktif.jenis === 'pg_kompleks'">
                        <p class="text-xs font-semibold text-[#617064] italic">Pilih maksimal 2 jawaban yang benar:</p>
                    </template>

                    {{-- KETERANGAN ANGKET Disederhanakan (Tanpa Info Negatif/Positif) --}}
                    <template x-if="soalAktif && soalAktif.jenis === 'angket'">
                        <p class="text-xs font-semibold text-[#617064] italic">Pilih tingkat kesetujuan Anda yang paling sesuai dengan pernyataan di atas:</p>
                    </template>

                    <template x-if="soalAktif && soalAktif.jenis === 'uraian'">
                        <p class="text-xs font-semibold text-[#617064] italic">Tulis jawaban Anda pada kotak di bawah ini:</p>
                    </template>
                </div>
            </div>

            {{-- ===== CARD 2: JAWABAN ===== --}}
            <div class="rounded-2xl bg-white border border-[#dce6d3] shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-[#f4f8ee] border-b border-[#dce6d3] flex items-center gap-2">
                    <i data-lucide="pencil-line" class="h-4 w-4 text-[#0d4a36]"></i>
                    <span class="text-xs font-extrabold text-[#0d4a36] uppercase tracking-wider">Lembar Jawaban</span>
                </div>

                <div class="p-6 sm:p-8">

                    {{-- 1. PILIHAN GANDA STANDAR --}}
                    <template x-if="soalAktif && soalAktif.jenis === 'pilihan_ganda'">
                        <div class="space-y-3">
                            <template x-for="opsi in soalAktif.opsi" :key="opsi.kode_asli">
                                <button type="button" @click="pilihPg(opsi.kode_asli)"
                                        class="w-full text-left flex items-start gap-3.5 rounded-xl border-2 p-4 transition"
                                        :class="soalAktif.jawaban_dipilih === opsi.kode_asli ? 'border-[#0d4a36] bg-[#e8f4df]' : 'border-[#e1e9da] bg-white hover:bg-[#f8faf5]'">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-sm font-bold bg-[#edf1ec] text-[#244535]"
                                        :class="soalAktif.jawaban_dipilih === opsi.kode_asli ? 'bg-[#0d4a36] text-[#e9d28b]' : ''"
                                        x-text="opsi.label_tampil"></span>
                                    <span class="text-base font-medium pt-1" x-text="opsi.teks"></span>
                                </button>
                            </template>
                        </div>
                    </template>

                    {{-- 2. PILIHAN GANDA KOMPLEKS --}}
                    <template x-if="soalAktif && soalAktif.jenis === 'pg_kompleks'">
                        <div class="space-y-3">
                            <template x-for="opsi in soalAktif.opsi" :key="opsi.kode_asli">
                                <button type="button" @click="pilihPgKompleks(opsi.kode_asli)"
                                        class="w-full text-left flex items-start gap-3.5 rounded-xl border-2 p-4 transition"
                                        :class="Array.isArray(soalAktif.jawaban_dipilih) && soalAktif.jawaban_dipilih.includes(opsi.kode_asli) ? 'border-[#0d4a36] bg-[#e8f4df]' : 'border-[#e1e9da] bg-white hover:bg-[#f8faf5]'">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-sm font-bold bg-[#edf1ec] text-[#244535]"
                                        :class="Array.isArray(soalAktif.jawaban_dipilih) && soalAktif.jawaban_dipilih.includes(opsi.kode_asli) ? 'bg-[#0d4a36] text-[#e9d28b]' : ''"
                                        x-text="opsi.label_tampil"></span>
                                    <div class="space-y-2 pt-0.5 min-w-0">
                                        <span class="block text-base font-medium" x-text="opsi.teks"></span>
                                        <template x-if="opsi.gambar">
                                            <img :src="opsi.gambar" class="max-h-32 rounded-lg border border-[#dce6d3] bg-white object-contain">
                                        </template>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </template>

                    {{-- 3. BENAR / SALAH --}}
                    <template x-if="soalAktif && soalAktif.jenis === 'benar_salah'">
                        <div class="space-y-4">
                            <template x-if="soalAktif.pernyataan && soalAktif.pernyataan.length > 0">
                                <div class="space-y-3">
                                    <template x-for="(pernyataan, pIdx) in soalAktif.pernyataan" :key="pIdx">
                                        <div class="p-4 rounded-xl border border-[#dce6d3] bg-[#f8faf5] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                            <span class="text-sm sm:text-base font-medium text-[#193128] whitespace-pre-line"
                                                x-text="(typeof pernyataan === 'object' && pernyataan !== null) ? (pernyataan.teks || soalAktif.pertanyaan || '') : String(pernyataan || soalAktif.pertanyaan || '')"></span>
                                            <div class="flex gap-2 shrink-0">
                                                <button type="button" @click="pilihBenarSalah(pIdx, 'BENAR')"
                                                        class="px-4 py-2 rounded-lg text-xs font-bold border-2 transition"
                                                        :class="soalAktif.jawaban_dipilih && soalAktif.jawaban_dipilih[pIdx] === 'BENAR' ? 'bg-[#0d4a36] text-white border-[#0d4a36]' : 'bg-white border-[#d6dccf]'">BENAR</button>
                                                <button type="button" @click="pilihBenarSalah(pIdx, 'SALAH')"
                                                        class="px-4 py-2 rounded-lg text-xs font-bold border-2 transition"
                                                        :class="soalAktif.jawaban_dipilih && soalAktif.jawaban_dipilih[pIdx] === 'SALAH' ? 'bg-[#963d21] text-white border-[#963d21]' : 'bg-white border-[#d6dccf]'">SALAH</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </template>

                            <template x-if="!soalAktif.pernyataan || soalAktif.pernyataan.length === 0">
                                <div class="p-4 rounded-xl border border-[#dce6d3] bg-[#f8faf5] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <span class="text-sm sm:text-base font-medium text-[#193128] whitespace-pre-line" x-text="soalAktif.pertanyaan || ''"></span>
                                    <div class="flex gap-2 shrink-0">
                                        <button type="button" @click="pilihBenarSalah(0, 'BENAR')"
                                                class="px-4 py-2 rounded-lg text-xs font-bold border-2 transition"
                                                :class="soalAktif.jawaban_dipilih && soalAktif.jawaban_dipilih[0] === 'BENAR' ? 'bg-[#0d4a36] text-white border-[#0d4a36]' : 'bg-white border-[#d6dccf]'">BENAR</button>
                                        <button type="button" @click="pilihBenarSalah(0, 'SALAH')"
                                                class="px-4 py-2 rounded-lg text-xs font-bold border-2 transition"
                                                :class="soalAktif.jawaban_dipilih && soalAktif.jawaban_dipilih[0] === 'SALAH' ? 'bg-[#963d21] text-white border-[#963d21]' : 'bg-white border-[#d6dccf]'">SALAH</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- 4. ANGKET — SKALA LIKERT DENGAN LABEL PREDIKAT (TANPA BOBOT SKOR) --}}
                    <template x-if="soalAktif && soalAktif.jenis === 'angket'">
                        <div class="space-y-3">
                            <template x-for="n in Number(soalAktif.skala)" :key="n">
                                <button type="button" @click="pilihAngket(n)"
                                        class="w-full text-left flex items-center gap-3.5 rounded-xl border-2 p-4 transition"
                                        :class="Number(soalAktif.jawaban_dipilih) === n ? 'border-[#0d4a36] bg-[#e8f4df]' : 'border-[#e1e9da] bg-white hover:bg-[#f8faf5]'">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-sm font-bold bg-[#edf1ec] text-[#244535]"
                                          :class="Number(soalAktif.jawaban_dipilih) === n ? 'bg-[#0d4a36] text-[#e9d28b]' : ''"
                                          x-text="n"></span>
                                    <div class="min-w-0">
                                        <span class="block text-base font-semibold text-[#193128]"
                                              x-text="(soalAktif.label_skala && soalAktif.label_skala[n]) ? soalAktif.label_skala[n] : ('Pilihan ' + n)"></span>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </template>

                    {{-- 5. URAIAN --}}
                    <template x-if="soalAktif && soalAktif.jenis === 'uraian'">
                        <div class="space-y-2">
                            <textarea x-model="soalAktif.jawaban_teks"
                                      @input="onUraianInput(soalAktif)"
                                      @blur="simpanUraianLangsung(soalAktif.jawaban_id, soalAktif.jawaban_teks)"
                                      rows="6"
                                      class="w-full rounded-xl border border-[#d6dccf] p-4 text-sm text-[#193128] select-text focus:ring-2 focus:ring-[#0d4a36] focus:outline-none"
                                      placeholder="Tulis jawaban uraian di sini..."></textarea>
                            <p class="text-[11px] text-[#617064]">
                                Jawaban uraian tersimpan otomatis ke server dan dicadangkan di browser agar tetap aman saat halaman di-refresh.
                            </p>
                        </div>
                    </template>

                    {{-- 6. CHECKLIST (TANPA SKOR, REKAP & GRAFIK) --}}
                    <template x-if="soalAktif && soalAktif.jenis === 'checklist'">
                        <div class="space-y-3">
                            <template x-for="(chkItem, cIdx) in (soalAktif.checklist_items || [])" :key="chkItem.kode || cIdx">
                                <button type="button"
                                        @click="toggleChecklist(chkItem.kode || ('item_' + (cIdx + 1)))"
                                        class="w-full text-left flex items-center gap-3.5 rounded-xl border-2 p-4 transition"
                                        :class="Array.isArray(soalAktif.jawaban_dipilih) && soalAktif.jawaban_dipilih.includes(chkItem.kode || ('item_' + (cIdx + 1))) ? 'border-[#0d4a36] bg-[#e8f4df]' : 'border-[#e1e9da] bg-white hover:bg-[#f8faf5]'">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md border-2 text-xs font-extrabold"
                                          :class="Array.isArray(soalAktif.jawaban_dipilih) && soalAktif.jawaban_dipilih.includes(chkItem.kode || ('item_' + (cIdx + 1))) ? 'bg-[#0d4a36] border-[#0d4a36] text-[#e9d28b]' : 'border-[#9fb09c] bg-white text-transparent'">
                                        ✓
                                    </span>
                                    <span class="text-sm sm:text-base font-medium text-[#193128]" x-text="chkItem.label"></span>
                                </button>
                            </template>
                        </div>
                    </template>


                </div>
            </div>

            {{-- ===== NAVIGASI BAWAH ===== --}}
            <div class="rounded-2xl bg-[#f8faf5] border border-[#e1e9da] px-6 py-4 flex items-center justify-between">
                <button type="button" @click="activeIndex--" :disabled="activeIndex === 0"
                        class="px-4 py-2 rounded-xl border bg-white font-bold text-xs disabled:opacity-40">Sebelumnya</button>

                <label class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#fff8dd] border border-[#f0e0a8] font-bold text-xs cursor-pointer">
                    <input type="checkbox" :checked="soalAktif && soalAktif.ragu_ragu" @change="toggleRagu()" class="accent-amber-600"> Ragu-ragu
                </label>

                <button type="button" x-show="activeIndex < soals.length - 1" @click="activeIndex++"
                        class="px-5 py-2 rounded-xl bg-[#0d4a36] text-white font-bold text-xs">Selanjutnya</button>
                <button type="button" x-show="activeIndex === soals.length - 1" @click="modalKonfirmasi = true"
                        class="px-5 py-2 rounded-xl bg-[#5d9f3f] text-white font-bold text-xs">Selesai Ujian</button>
            </div>

        </div>

        {{-- ===== NAVIGASI NOMOR (KANAN) ===== --}}
        <div class="lg:col-span-4 rounded-2xl bg-white border border-[#dce6d3] p-5 shadow-sm sticky top-24">
            <h3 class="font-bold text-[#0d4a36] mb-4 pb-2 border-b">Navigasi Soal</h3>
            <div class="grid grid-cols-5 gap-2 mb-6">
                <template x-for="(item, idx) in soals" :key="item.jawaban_id">
                    <button type="button" @click="activeIndex = idx"
                            class="h-10 rounded-xl text-xs font-bold border-2 flex items-center justify-center transition"
                            :class="[
                                activeIndex === idx ? 'ring-2 ring-[#d8ae45]' : '',
                                item.ragu_ragu ? 'bg-amber-400 border-amber-500 text-amber-950' : (isDijawab(item) ? 'bg-[#0d4a36] text-white border-[#0d4a36]' : 'bg-white')
                            ]" x-text="item.nomor"></button>
                </template>
            </div>

            <div class="text-[11px] text-[#617064] space-y-1.5 mb-4 pb-4 border-b border-[#edf0e9]">
                <div class="flex items-center gap-2"><span class="h-3 w-3 rounded bg-[#0d4a36]"></span> Sudah dijawab</div>
                <div class="flex items-center gap-2"><span class="h-3 w-3 rounded bg-amber-400"></span> Ragu-ragu</div>
                <div class="flex items-center gap-2"><span class="h-3 w-3 rounded bg-white border border-[#d6dccf]"></span> Belum dijawab</div>
            </div>

            <button type="button" @click="modalKonfirmasi = true"
                    class="w-full rounded-xl bg-[#963d21] py-3 text-sm font-bold text-white shadow">Kumpulkan Ujian</button>
        </div>
    </main>

    {{-- MODAL KONFIRMASI --}}
    <div x-show="modalKonfirmasi" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4">
        <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl space-y-4">
            <h3 class="text-lg font-bold text-[#0d4a36] text-center">Kumpulkan Ujian Sekarang?</h3>
            <p class="text-xs text-center text-[#617064]">Pastikan semua jawaban sudah terisi dengan benar.</p>
            <div class="flex gap-2 pt-2">
                <button type="button" @click="modalKonfirmasi = false" class="flex-1 rounded-xl border py-2.5 text-xs font-bold">Cek Lagi</button>
                <button type="button" @click="submitFinal()" class="flex-1 rounded-xl bg-[#0d4a36] text-white py-2.5 text-xs font-bold">Ya, Kumpulkan</button>
            </div>
        </div>
    </div>
</div>

<script>
function cbtApp() {
    const sesiId = {{ $sesi->id ?? 0 }};
    const isPreview = {{ $isPreview ? 'true' : 'false' }};
    const indexStorageKey = `cbt_active_index_${sesiId}`;
    const savedIndex = !isPreview ? localStorage.getItem(indexStorageKey) : null;

    function uraianDraftKey(jawabanId) {
        return `cbt_uraian_draft_${sesiId}_${jawabanId}`;
    }

    return {
        soals: @json($soalList),
        activeIndex: savedIndex !== null ? parseInt(savedIndex, 10) : 0,
        sisaDetik: {{ (int) ($sisaDetik ?? 3600) }},
        statusSimpan: 'saved',
        modalKonfirmasi: false,
        timerInterval: null,
        uraianTimeouts: {},

        get soalAktif() { return this.soals[this.activeIndex] || this.soals[0] || null; },

        isDijawab(item) {
            if (!item) return false;
            if (item.jenis === 'uraian') return typeof item.jawaban_teks === 'string' && item.jawaban_teks.trim() !== '';
            // ✅ CHECKLIST: dianggap terjawab bila ada item tercentang
            if (item.jenis === 'pg_kompleks' || item.jenis === 'benar_salah' || item.jenis === 'checklist') {
                return Array.isArray(item.jawaban_dipilih) && item.jawaban_dipilih.length > 0;
            }
            return item.jawaban_dipilih !== null && item.jawaban_dipilih !== '';
        },

        init() {
            if (this.activeIndex < 0 || this.activeIndex >= this.soals.length) {
                this.activeIndex = 0;
            }

            if (!isPreview) {
                this.soals.forEach((item) => {
                    if (item.jenis === 'uraian') {
                        const draft = localStorage.getItem(uraianDraftKey(item.jawaban_id));
                        if ((!item.jawaban_teks || item.jawaban_teks.trim() === '') && draft !== null && draft.trim() !== '') {
                            item.jawaban_teks = draft;
                            this.simpan({ jawaban_id: item.jawaban_id, jawaban_teks: draft });
                        } else if (item.jawaban_teks) {
                            localStorage.setItem(uraianDraftKey(item.jawaban_id), item.jawaban_teks);
                        }
                    }
                });
            }

            if (window.lucide) lucide.createIcons();

            this.$watch('activeIndex', (newVal, oldVal) => {
                if (isPreview) return;
                const oldSoal = this.soals[oldVal];
                if (oldSoal && oldSoal.jenis === 'uraian') {
                    this.simpanUraianLangsung(oldSoal.jawaban_id, oldSoal.jawaban_teks);
                }
                localStorage.setItem(indexStorageKey, newVal);
            });

            if (!isPreview) {
                window.addEventListener('beforeunload', () => {
                    this.soals.forEach((item) => {
                        if (item.jenis === 'uraian') {
                            localStorage.setItem(uraianDraftKey(item.jawaban_id), item.jawaban_teks ?? '');
                        }
                    });

                    if (this.soalAktif && this.soalAktif.jenis === 'uraian') {
                        const dataKirim = JSON.stringify({
                            sesi_id: sesiId,
                            jawaban_id: this.soalAktif.jawaban_id,
                            jawaban_teks: this.soalAktif.jawaban_teks ?? ''
                        });
                        fetch('{{ route("student.cbt.simpan-jawaban") }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                            },
                            body: dataKirim,
                            keepalive: true
                        }).catch(() => {});
                    }
                });

                this.timerInterval = setInterval(() => {
                    if (this.sisaDetik > 0) this.sisaDetik--;
                    else {
                        clearInterval(this.timerInterval);
                        this.submitFinal(true);
                    }
                }, 1000);
            }
        },

        formatWaktu(detik) {
            const h = Math.floor(detik / 3600);
            const m = Math.floor((detik % 3600) / 60);
            const s = detik % 60;
            return [h, m, s].map(v => String(v).padStart(2, '0')).join(':');
        },

        async pilihPg(val) {
            if (!this.soalAktif) return;
            this.soalAktif.jawaban_dipilih = val;
            await this.simpan({ jawaban_id: this.soalAktif.jawaban_id, jawaban_dipilih: val });
        },

        async pilihPgKompleks(val) {
            if (!this.soalAktif) return;
            if (!Array.isArray(this.soalAktif.jawaban_dipilih)) {
                this.soalAktif.jawaban_dipilih = [];
            }
            const idx = this.soalAktif.jawaban_dipilih.indexOf(val);
            if (idx > -1) {
                this.soalAktif.jawaban_dipilih.splice(idx, 1);
            } else {
                if (this.soalAktif.jawaban_dipilih.length >= 2) {
                    return;
                }
                this.soalAktif.jawaban_dipilih.push(val);
            }
            await this.simpan({
                jawaban_id: this.soalAktif.jawaban_id,
                jawaban_dipilih: JSON.stringify(this.soalAktif.jawaban_dipilih)
            });
        },

        async pilihBenarSalah(pIdx, val) {
            if (!this.soalAktif) return;
            if (!Array.isArray(this.soalAktif.jawaban_dipilih) && typeof this.soalAktif.jawaban_dipilih !== 'object') {
                this.soalAktif.jawaban_dipilih = {};
            }
            this.soalAktif.jawaban_dipilih[pIdx] = val;
            await this.simpan({
                jawaban_id: this.soalAktif.jawaban_id,
                jawaban_dipilih: JSON.stringify(this.soalAktif.jawaban_dipilih)
            });
        },

        async pilihAngket(val) {
            if (!this.soalAktif) return;
            this.soalAktif.jawaban_dipilih = val;
            await this.simpan({ jawaban_id: this.soalAktif.jawaban_id, jawaban_dipilih: String(val) });
        },

        // ✅ CHECKLIST
        async toggleChecklist(kode) {
            if (!this.soalAktif) return;
            if (!Array.isArray(this.soalAktif.jawaban_dipilih)) {
                this.soalAktif.jawaban_dipilih = [];
            }
            const idx = this.soalAktif.jawaban_dipilih.indexOf(kode);
            if (idx > -1) {
                this.soalAktif.jawaban_dipilih.splice(idx, 1);
            } else {
                this.soalAktif.jawaban_dipilih.push(kode);
            }
            await this.simpan({
                jawaban_id: this.soalAktif.jawaban_id,
                jawaban_dipilih: JSON.stringify(this.soalAktif.jawaban_dipilih)
            });
        },

        onUraianInput(item) {
            const teks = item.jawaban_teks ?? '';
            if (!isPreview) {
                localStorage.setItem(uraianDraftKey(item.jawaban_id), teks);
            }
            this.queueSaveUraian(item.jawaban_id, teks);
        },

        queueSaveUraian(jawabanId, teks) {
            if (isPreview) {
                this.statusSimpan = 'saved';
                return;
            }
            this.statusSimpan = 'saving';
            clearTimeout(this.uraianTimeouts[jawabanId]);
            this.uraianTimeouts[jawabanId] = setTimeout(() => {
                this.simpan({ jawaban_id: jawabanId, jawaban_teks: teks ?? '' });
            }, 500);
        },

        simpanUraianLangsung(jawabanId, teks) {
            clearTimeout(this.uraianTimeouts[jawabanId]);
            if (jawabanId) {
                if (!isPreview) {
                    localStorage.setItem(uraianDraftKey(jawabanId), teks ?? '');
                }
                this.simpan({ jawaban_id: jawabanId, jawaban_teks: teks ?? '' });
            }
        },

        async toggleRagu() {
            if (!this.soalAktif) return;
            this.soalAktif.ragu_ragu = !this.soalAktif.ragu_ragu;
            await this.simpan({ jawaban_id: this.soalAktif.jawaban_id, ragu_ragu: this.soalAktif.ragu_ragu ? 1 : 0 });
        },

        async simpan(payload) {
            if (isPreview) {
                this.statusSimpan = 'saved';
                return;
            }
            this.statusSimpan = 'saving';
            const dataKirim = {
                sesi_id: sesiId,
                ...payload
            };

            try {
                const res = await fetch('{{ route("student.cbt.simpan-jawaban") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify(dataKirim),
                    keepalive: true
                });
                const data = await res.json();
                this.statusSimpan = (res.ok && data.success) ? 'saved' : 'error';
            } catch (e) {
                this.statusSimpan = 'error';
            }
        },

        clearLocalStorageSesi() {
            localStorage.removeItem(indexStorageKey);
            Object.keys(localStorage).forEach((key) => {
                if (key.startsWith(`cbt_uraian_draft_${sesiId}_`)) {
                    localStorage.removeItem(key);
                }
            });
        },

        async submitFinal(isAuto = false) {
            if (isPreview) {
                this.modalKonfirmasi = false;
                return;
            }

            if (this.soalAktif && this.soalAktif.jenis === 'uraian') {
                await this.simpan({
                    jawaban_id: this.soalAktif.jawaban_id,
                    jawaban_teks: this.soalAktif.jawaban_teks ?? ''
                });
            }

            try {
                const res = await fetch('{{ route("student.cbt.selesai") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ sesi_id: sesiId })
                });
                const data = await res.json();

                this.clearLocalStorageSesi();
                window.location.href = data.redirect || '{{ route("student.dashboard") }}';
            } catch (e) {
                if (isAuto) window.location.reload();
            }
        }
    };
}
</script>
</body>
</html>