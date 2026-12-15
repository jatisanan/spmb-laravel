{{-- ============================================ --}}
{{-- PARTIAL: Section Ujian (Kartu + Portal) --}}
{{-- Di-include dari dashboard & di-refresh via AJAX --}}
{{-- ============================================ --}}

@php
    $ujianDibuka = $pendaftaran->status_ujian === 'Ujian Dibuka';
    $ujianSelesai = $pendaftaran->status_ujian === 'Sudah Ujian';

    $isCbt = ($pendaftaran->metode_ujian ?? 'cbt_internal') === 'cbt_internal';

    // Ambil SEMUA sesi yang sedang berjalan
    $sesiAktifList = $isCbt
        ? $pendaftaran->ujianSesis->where('status', 'sedang_ujian')
        : collect();
    $sesiAktif = $sesiAktifList->first();
    $jumlahSesiAktif = $sesiAktifList->count();
    $sedangMengerjakanCbt = $isCbt && $jumlahSesiAktif > 0;

    $linkEksternalValid = !$isCbt && filled($pendaftaran->link_ujian);
    $portalSiap = $isCbt || $linkEksternalValid;

    // Opsi A: 1 sesi → langsung ke ruang; >1 atau 0 → ke lobby
    $targetUjianUrl = $isCbt
        ? ($jumlahSesiAktif === 1
            ? route('student.cbt.ruang', ['sesi' => $sesiAktif->id])
            : route('student.cbt.lobby'))
        : ($pendaftaran->link_ujian ?? '#');
@endphp

{{-- ============================================ --}}
{{-- Card Cetak Kartu Ujian --}}
{{-- ============================================ --}}
@php
    $cekFoto = $pendaftaran->relationLoaded('berkas')
        ? $pendaftaran->berkas->firstWhere('jenis', 'foto')
        : $pendaftaran->berkas()->where('jenis', 'foto')->first();
    $bolehCetakKartu = (bool) $cekFoto;
@endphp

<div class="rounded-2xl border border-[#d8ae45] bg-[#fff8dd] p-5 sm:p-6 mb-5">
    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#d8ae45]">
            <i data-lucide="file-text" class="h-6 w-6 text-[#073528]"></i>
        </div>
        <div class="flex-1 min-w-0">
            <p class="display-font text-lg font-bold text-[#0d4a36]">Kartu Ujian Tersedia</p>
            <p class="mt-1 text-sm text-[#617064] leading-6">
                @if($pendaftaran->tanggal_ujian)
                    Jadwal ujian Anda: <strong>{{ $pendaftaran->tanggal_ujian->isoFormat('dddd, D MMMM Y') }}</strong>.
                @endif
                Silakan lihat pratinjau dan download kartu ujian Anda.
            </p>
        </div>

        @if($bolehCetakKartu)
            <a href="{{ route('student.kartu.index') }}"
               class="inline-flex w-full sm:w-auto justify-center items-center gap-2 rounded-lg bg-[#0d4a36] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#176346] transition shrink-0 shadow-md">
                <i data-lucide="printer" class="h-4 w-4"></i>
                Lihat & Cetak Kartu Ujian
            </a>
        @else
            <a href="#upload-foto"
               @click.prevent="setTimeout(() => document.getElementById('upload-foto')?.scrollIntoView({behavior: 'smooth'}), 100)"
               class="inline-flex w-full sm:w-auto justify-center items-center gap-2 rounded-lg bg-[#94a3b8] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#64748b] transition shrink-0 cursor-not-allowed"
               title="Upload foto siswa terlebih dahulu">
                <i data-lucide="lock" class="h-4 w-4"></i>
                Cetak Kartu Ujian
            </a>
        @endif
    </div>

    {{-- Banner Peringatan Tambahan (Hanya muncul jika foto belum ada) --}}
    @if(!$bolehCetakKartu)
        <div class="mt-4 pt-4 border-t border-[#e8d48b]">
            <div class="flex items-start sm:items-center gap-2.5 rounded-xl bg-amber-50 border border-amber-300 px-4 py-3">
                <i data-lucide="alert-triangle" class="h-4 w-4 text-amber-600 shrink-0 mt-0.5 sm:mt-0"></i>
                <p class="text-xs sm:text-sm text-amber-800 leading-5">
                    <strong>Kartu ujian belum dapat dicetak.</strong> Anda harus <strong>mengupload foto siswa</strong> terlebih dahulu. 
                    <a href="#upload-foto" 
                       @click.prevent="setTimeout(() => document.getElementById('upload-foto')?.scrollIntoView({behavior: 'smooth'}), 100)"
                       class="underline font-bold hover:text-amber-950">
                        Upload sekarang
                    </a>
                </p>
            </div>
        </div>
    @endif
</div>

{{-- ============================================ --}}
{{-- Card Portal Mulai Ujian --}}
{{-- ============================================ --}}
<div class="rounded-2xl border-2 {{ $ujianDibuka ? 'border-[#5d9f3f] bg-[#f4f9f0]' : ($ujianSelesai ? 'border-[#b9dca8] bg-[#e8f4df]' : 'border-[#cbd5e1] bg-[#f8fafc]') }} p-5 sm:p-6 mb-5"
     data-status="{{ $pendaftaran->status_ujian }}">
    <div class="flex flex-col gap-4">
        <div class="flex flex-col sm:flex-row sm:items-center gap-4">

            {{-- Icon --}}
            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full {{ $ujianDibuka ? 'bg-[#0d4a36] text-[#d8ae45]' : ($ujianSelesai ? 'bg-green-600 text-white' : 'bg-[#cbd5e1] text-[#64748b]') }}">
                <i data-lucide="{{ $ujianDibuka ? ($isCbt ? 'play-circle' : 'external-link') : ($ujianSelesai ? 'check-circle-2' : 'clock') }}" class="h-6 w-6"></i>
            </div>

            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="display-font text-lg font-bold text-[#0d4a36]">Ujian Penerimaan Masuk</p>
                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $isCbt ? 'bg-[#0d4a36]/10 text-[#0d4a36]' : 'bg-amber-100 text-amber-800' }}">
                        {{ $isCbt ? 'CBT Bertahap' : 'Link Eksternal' }}
                    </span>
                    @if($ujianDibuka)
                        <span class="inline-flex items-center rounded-full bg-green-600 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white animate-pulse">
                            {{ $sedangMengerjakanCbt ? 'Sedang Dikerjakan' : 'Sedang Berlangsung' }}
                        </span>
                    @elseif($ujianSelesai)
                        <span class="inline-flex items-center rounded-full bg-green-700 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">
                            Selesai Dikerjakan
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-[#e2e8f0] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-[#475569]">
                            Belum Dibuka Admin
                        </span>
                    @endif
                </div>

                <p class="mt-1 text-sm text-[#617064] leading-6">
                    @if($ujianDibuka)
                        @if($isCbt)
                            Portal Ujian CBT sudah dibuka. Klik tombol di samping untuk {{ $sedangMengerjakanCbt ? 'melanjutkan' : 'memulai' }} ujian bertahap.
                        @else
                            Portal ujian link eksternal sudah dibuka! Klik <strong>Buka Link Ujian</strong> untuk mengerjakan soal di tautan luar, lalu klik <strong>Tandai Selesai Ujian</strong> setelah selesai. Penilaian dilakukan manual oleh panitia.
                        @endif
                    @elseif($ujianSelesai)
                        @if(!$isCbt && filled($pendaftaran->nilai_ujian))
                            Ujian Anda telah selesai. Nilai yang tercatat: <strong>{{ $pendaftaran->nilai_ujian }}</strong>. Silakan tunggu pengumuman kelulusan.
                        @elseif(!$isCbt)
                            Anda telah menandai ujian link eksternal selesai. Nilai akan diinputkan secara manual oleh panitia.
                        @else
                            Anda telah menyelesaikan ujian penerimaan. Silakan tunggu pengumuman kelulusan dari panitia.
                        @endif
                    @else
                        Tombol mulai ujian akan otomatis aktif pada jadwal ujian setelah panitia membuka sesi ujian.
                    @endif
                </p>
            </div>

            @if($ujianDibuka)
                @if($portalSiap)
                    <div class="flex flex-col sm:flex-row gap-2 shrink-0">
                        <a href="{{ $targetUjianUrl }}"
                           @if(!$isCbt) target="_blank" rel="noopener noreferrer" @endif
                           class="inline-flex w-full sm:w-auto justify-center items-center gap-2 rounded-lg bg-[#0d4a36] px-6 py-3 text-sm font-bold text-white hover:bg-[#176346] transition shadow-lg">
                            <i data-lucide="{{ $isCbt ? 'monitor-play' : 'external-link' }}" class="h-4 w-4"></i>
                            @if($isCbt)
                                @if($jumlahSesiAktif === 1)
                                    Lanjutkan Ujian CBT
                                @elseif($jumlahSesiAktif > 1)
                                    Pilih & Lanjutkan Tahap Ujian
                                @else
                                    Buka Lobby Ujian CBT
                                @endif
                            @else
                                Buka Link Ujian
                            @endif
                        </a>

                        @if(!$isCbt)
                            <form method="POST" action="{{ route('student.ujian-eksternal.selesai') }}"
                                  onsubmit="return confirm('Apakah Anda yakin sudah selesai mengerjakan ujian melalui link eksternal?');">
                                @csrf
                                <button type="submit"
                                        class="inline-flex w-full sm:w-auto justify-center items-center gap-2 rounded-lg border border-[#0d4a36] bg-white px-4 py-3 text-sm font-bold text-[#0d4a36] hover:bg-[#e8f4df] transition">
                                    <i data-lucide="check" class="h-4 w-4"></i>
                                    Tandai Selesai Ujian
                                </button>
                            </form>
                        @endif
                    </div>
                @else
                    <span class="inline-flex w-full sm:w-auto justify-center items-center gap-2 rounded-lg bg-[#cbd5e1] px-5 py-2.5 text-xs font-bold text-[#475569] cursor-not-allowed shrink-0">
                        {{ $isCbt ? 'Paket Soal CBT Belum Dipilih Admin' : 'Link Ujian Belum Diisi Admin' }}
                    </span>
                @endif
            @elseif(!$ujianSelesai)
                <button type="button" disabled
                        class="inline-flex w-full sm:w-auto justify-center items-center gap-2 rounded-lg bg-[#e2e8f0] border border-[#cbd5e1] px-5 py-2.5 text-sm font-bold text-[#94a3b8] cursor-not-allowed shrink-0">
                    <i data-lucide="lock" class="h-4 w-4"></i>
                    Ujian Belum Dibuka
                </button>
            @endif
        </div>
    </div>
</div>