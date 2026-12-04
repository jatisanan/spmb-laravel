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
        $soal = $jwb->soal;
        $opsiTexts = [
            'A' => $soal->opsi_a,
            'B' => $soal->opsi_b,
            'C' => $soal->opsi_c,
            'D' => $soal->opsi_d,
            'E' => $soal->opsi_e,
        ];
        $opsiImages = [
            'A' => $soal->gambar_opsi_a ? asset('storage/' . $soal->gambar_opsi_a) : null,
            'B' => $soal->gambar_opsi_b ? asset('storage/' . $soal->gambar_opsi_b) : null,
            'C' => $soal->gambar_opsi_c ? asset('storage/' . $soal->gambar_opsi_c) : null,
            'D' => $soal->gambar_opsi_d ? asset('storage/' . $soal->gambar_opsi_d) : null,
            'E' => $soal->gambar_opsi_e ? asset('storage/' . $soal->gambar_opsi_e) : null,
        ];

        $urutanOpsi = is_array($jwb->urutan_opsi) && !empty($jwb->urutan_opsi)
            ? $jwb->urutan_opsi
            : $defaultOpsi;

        $opsiTampil = [];
        $hurufLabels = ['A', 'B', 'C', 'D', 'E'];
        foreach ($urutanOpsi as $idx => $kodeAsli) {
            if (!empty($opsiTexts[$kodeAsli]) || !empty($opsiImages[$kodeAsli])) {
                $opsiTampil[] = [
                    'label_tampil' => $hurufLabels[$idx] ?? $kodeAsli,
                    'kode_asli'    => $kodeAsli,
                    'teks'         => $opsiTexts[$kodeAsli],
                    'gambar'       => $opsiImages[$kodeAsli],
                ];
            }
        }

        $gambarSoalPath = $soal->gambar ?? $soal->gambar_soal ?? null;

        return [
            'jawaban_id'      => $jwb->id,
            'nomor'           => $jwb->nomor_urut ?? ($loopIdx + 1),
            'pertanyaan'      => $soal->pertanyaan,
            'gambar_soal'     => $gambarSoalPath ? asset('storage/' . $gambarSoalPath) : null,
            'opsi'            => $opsiTampil,
            'jawaban_dipilih' => $jwb->jawaban_dipilih,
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
                        <span class="text-rose-300 font-semibold">! Gagal simpan, klik ulang jawaban</span>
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
                    <span class="text-xs font-medium text-[#617064]">dari <strong class="text-[#0d4a36]" x-text="soals.length"></strong> soal</span>
                </div>

                <span class="sm:hidden text-[11px] font-bold"
                      :class="statusSimpan === 'saving' ? 'text-amber-600' : (statusSimpan === 'error' ? 'text-red-600' : 'text-emerald-700')"
                      x-text="statusSimpan === 'saving' ? 'Menyimpan...' : (statusSimpan === 'error' ? 'Gagal simpan' : '✓ Tersimpan')">
                </span>
            </div>

            {{-- Isi Pertanyaan --}}
            <div class="p-5 sm:p-8">
                <template x-if="soalAktif.gambar_soal">
                    <div class="mb-5 p-2 rounded-xl border border-[#dce6d3] bg-[#f8faf5] inline-block">
                        <img :src="soalAktif.gambar_soal" alt="Gambar Soal" class="max-h-72 rounded-lg object-contain">
                    </div>
                </template>

                <div class="text-base sm:text-[17px] text-[#193128] leading-relaxed whitespace-pre-line font-medium mb-7"
                     x-text="soalAktif.pertanyaan">
                </div>

                {{-- Pilihan Jawaban --}}
                <div class="space-y-3">
                    <template x-for="opsi in soalAktif.opsi" :key="opsi.kode_asli">
                        <button type="button"
                                @click="pilihJawaban(opsi.kode_asli)"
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
                            <div class="pt-1 space-y-2 flex-1 min-w-0">
                                <template x-if="opsi.teks">
                                    <span class="block text-sm sm:text-base text-[#193128] leading-6 whitespace-pre-line font-medium" x-text="opsi.teks"></span>
                                </template>
                                <template x-if="opsi.gambar">
                                    <img :src="opsi.gambar" alt="Gambar Pilihan" class="max-h-44 rounded-lg border border-[#dce6d3] bg-white p-1 object-contain">
                                </template>
                            </div>
                        </button>
                    </template>
                </div>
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
                                    : (item.jawaban_dipilih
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
                    <div class="flex justify-between" x-show="jumlahRagu > 0">
                        <span class="text-[#617064]">Masih Ragu-ragu</span>
                        <span class="font-bold text-amber-700" x-text="jumlahRagu + ' Soal'"></span>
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
            return this.soals.filter(s => s.jawaban_dipilih !== null && s.jawaban_dipilih !== '').length;
        },
        get jumlahRagu() {
            return this.soals.filter(s => s.ragu_ragu).length;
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

        async pilihJawaban(kodeAsli) {
            const current = this.soalAktif;
            current.jawaban_dipilih = kodeAsli;
            await this.kirimKeServer({
                jawaban_id: current.jawaban_id,
                jawaban_dipilih: kodeAsli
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