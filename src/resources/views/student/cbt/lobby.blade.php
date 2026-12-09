@extends('layouts.student')

@section('title', 'Lobby Ujian CBT Bertahap')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="mb-4">
        <a href="{{ route('student.dashboard') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-[#0d4a36] hover:underline">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke Dashboard
        </a>
    </div>

    <div class="rounded-2xl bg-white border border-[#dce6d3] shadow-lg overflow-hidden">
        {{-- Header --}}
        <div class="bg-[#0d4a36] px-6 py-6 text-white">
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#d8ae45] text-[#073528]">
                    <i data-lucide="layers" class="h-6 w-6"></i>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[.14em] text-[#e9d28b]">Ujian Seleksi Masuk (CBT Multi-Tahap)</p>
                    <h1 class="display-font text-xl sm:text-2xl font-bold">Gelombang: {{ $gelombang->nama ?? 'Mandiri' }}</h1>
                </div>
            </div>
        </div>

        {{-- Detail Peserta & Tata Tertib --}}
        <div class="p-6 space-y-5">
            @if (session('error'))
                <div class="rounded-xl bg-red-50 border border-red-300 px-4 py-3 text-sm text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            @if (session('success'))
                <div class="rounded-xl bg-green-50 border border-green-300 px-4 py-3 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            {{-- ✨ WARNING MULTI-SESI (BARU) --}}
            @php
                $jumlahSedangUjian = collect($daftarTahap)->where('status', 'sedang_ujian')->count();
            @endphp

            @if ($jumlahSedangUjian > 1)
                <div class="rounded-xl bg-amber-50 border-2 border-amber-400 px-4 py-3 text-sm text-amber-900">
                    <div class="flex items-start gap-2">
                        <i data-lucide="alert-triangle" class="h-5 w-5 shrink-0 mt-0.5 text-amber-600"></i>
                        <div>
                            <p class="font-bold">Perhatian: Ada {{ $jumlahSedangUjian }} Tahap Sedang Berjalan</p>
                            <p class="mt-1 text-xs leading-5">
                                Anda memiliki lebih dari satu tahap ujian yang statusnya sedang dikerjakan.
                                Selesaikan satu per satu secara berurutan. Jika salah satu terasa macet,
                                hubungi panitia agar sesi tersebut bisa direset.
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            <div class="grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl bg-[#f8faf5] border border-[#e1e9da] p-3.5">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#617064]">Nama Peserta</p>
                    <p class="text-sm font-bold text-[#0d4a36] mt-0.5">{{ $pendaftaran->nama_lengkap }}</p>
                    <p class="font-mono text-xs text-[#617064]">{{ $pendaftaran->nomor_pendaftaran }}</p>
                </div>

                <div class="rounded-xl bg-[#f8faf5] border border-[#e1e9da] p-3.5">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#617064]">Jenjang & Metode</p>
                    <p class="text-sm font-bold text-[#0d4a36] mt-0.5">{{ $pendaftaran->jenjang->nama ?? '-' }}</p>
                    <p class="text-xs text-[#617064]">CBT Bertahap • Selesaikan berurutan.</p>
                </div>
            </div>

            {{-- Tata Tertib --}}
            <div class="rounded-xl bg-[#fff8dd] border border-[#f0e0a8] p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-[#805500] mb-2 flex items-center gap-1.5">
                    <i data-lucide="alert-triangle" class="h-4 w-4"></i> Tata Tertib Ujian Bertahap
                </p>
                <ul class="space-y-1.5 text-xs sm:text-sm text-[#5c4818] list-disc pl-5 leading-5">
                    <li>Ujian dibagi menjadi beberapa <strong>Tahap</strong>. Anda harus menyelesaikan Tahap 1 terlebih dahulu sebelum Tahap berikutnya terbuka.</li>
                    <li>Waktu pengerjaan berjalan otomatis segera setelah tombol <strong>Mulai Tahap</strong> diklik.</li>
                    <li>Setiap jawaban yang Anda pilih akan tersimpan otomatis.</li>
                    <li>Jika waktu habis pada suatu tahap, sistem akan otomatis mengumpulkan jawaban dan mengembalikan Anda ke lobby ini.</li>
                </ul>
            </div>

            {{-- Daftar Tahap Paket Ujian --}}
            <div class="space-y-3 pt-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#0d4a36]">Daftar Paket Ujian Tahapan Anda:</h3>

                <div class="space-y-3">
                    @forelse ($daftarTahap as $item)
                        @php
                            $tahapKe = $item['tahap_ke'];
                            $paket = $item['paket'];
                            $sesi = $item['sesi'];
                            $status = $item['status'];

                            $totalSoal = ($paket->soals?->count() ?? 0)
                                       + ($paket->soalsPgKompleks?->count() ?? 0)
                                       + ($paket->soalsBenarSalah?->count() ?? 0)
                                       + ($paket->soalsAngket?->count() ?? 0)
                                       + ($paket->soalUraians?->count() ?? 0);
                        @endphp

                        <div class="rounded-xl border p-4 transition
                            @if($status === 'selesai') bg-green-50/50 border-green-200
                            @elseif($status === 'sedang_ujian') bg-amber-50/60 border-amber-300 shadow-sm
                            @elseif($status === 'tersedia') bg-white border-[#0d4a36] shadow-sm
                            @else bg-gray-50 border-gray-200 opacity-75 @endif">

                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider
                                            @if($status === 'selesai') bg-green-100 text-green-800
                                            @elseif($status === 'sedang_ujian') bg-amber-100 text-amber-800
                                            @elseif($status === 'tersedia') bg-[#0d4a36] text-white
                                            @else bg-gray-200 text-gray-700 @endif">
                                            Tahap {{ $tahapKe }}
                                        </span>
                                        <h4 class="text-base font-bold text-[#0d4a36]">{{ $paket->judul }}</h4>
                                    </div>
                                    <p class="text-xs text-[#617064] mt-1">
                                        {{ $totalSoal }} Soal • Durasi {{ $paket->durasi_menit }} Menit
                                        @if($paket->deskripsi)
                                            - <span class="italic">{{ Str::limit($paket->deskripsi, 60) }}</span>
                                        @endif
                                    </p>
                                </div>

                                <div>
                                    @if($status === 'selesai')
                                        <span class="inline-flex items-center gap-1 text-xs font-bold text-green-700 bg-green-100 px-3 py-1.5 rounded-lg">
                                            <i data-lucide="check-circle-2" class="h-4 w-4"></i> Selesai
                                        </span>
                                    @elseif($status === 'sedang_ujian')
                                        <form method="POST" action="{{ route('student.cbt.mulai') }}">
                                            @csrf
                                            <input type="hidden" name="ujian_paket_id" value="{{ $paket->id }}">
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-amber-600 px-4 py-2 text-xs font-bold text-white hover:bg-amber-700 transition shadow">
                                                <i data-lucide="play-circle" class="h-4 w-4"></i> Lanjutkan Ujian
                                            </button>
                                        </form>
                                    @elseif($status === 'tersedia')
                                        <form method="POST" action="{{ route('student.cbt.mulai') }}">
                                            @csrf
                                            <input type="hidden" name="ujian_paket_id" value="{{ $paket->id }}">
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#0d4a36] px-4 py-2 text-xs font-bold text-white hover:bg-[#176346] transition shadow">
                                                <i data-lucide="play" class="h-4 w-4 text-[#d8ae45]"></i> Mulai Tahap {{ $tahapKe }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-xs font-bold text-gray-500 bg-gray-200 px-3 py-1.5 rounded-lg">
                                            <i data-lucide="lock" class="h-4 w-4"></i> Terkunci
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        {{-- ✨ EMPTY STATE (BARU) --}}
                        <div class="rounded-xl border-2 border-dashed border-[#d6dccf] bg-[#f8faf5] p-8 text-center">
                            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-[#fff2ca] mb-3">
                                <i data-lucide="layers" class="h-7 w-7 text-[#805500]"></i>
                            </div>
                            <p class="display-font text-base font-bold text-[#0d4a36]">Belum Ada Paket Ujian</p>
                            <p class="mt-1 text-sm text-[#617064] max-w-sm mx-auto">
                                Panitia belum menetapkan paket ujian untuk gelombang Anda.
                                Silakan cek kembali nanti atau hubungi panitia.
                            </p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection