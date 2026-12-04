@extends('layouts.student')

@section('title', 'Konfirmasi Ujian CBT')

@section('content')
<div class="max-w-2xl mx-auto">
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
                    <i data-lucide="monitor-play" class="h-6 w-6"></i>
                </div>
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[.14em] text-[#e9d28b]">Ujian Seleksi Masuk (CBT)</p>
                    <h1 class="display-font text-xl sm:text-2xl font-bold">{{ $paket->judul }}</h1>
                </div>
            </div>
        </div>

        {{-- Detail Peserta & Paket --}}
        <div class="p-6 space-y-5">
            @if (session('error'))
                <div class="rounded-xl bg-red-50 border border-red-300 px-4 py-3 text-sm text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            <div class="grid gap-3 sm:grid-cols-2">
                <div class="rounded-xl bg-[#f8faf5] border border-[#e1e9da] p-3.5">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#617064]">Nama Peserta</p>
                    <p class="text-sm font-bold text-[#0d4a36] mt-0.5">{{ $pendaftaran->nama_lengkap }}</p>
                    <p class="font-mono text-xs text-[#617064]">{{ $pendaftaran->nomor_pendaftaran }}</p>
                </div>

                <div class="rounded-xl bg-[#f8faf5] border border-[#e1e9da] p-3.5">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#617064]">Jenjang & Ketentuan</p>
                    <p class="text-sm font-bold text-[#0d4a36] mt-0.5">{{ $pendaftaran->jenjang->nama }}</p>
                    <p class="text-xs text-[#617064]">{{ $paket->soals->count() }} Soal • Durasi {{ $paket->durasi_menit }} Menit</p>
                </div>
            </div>

            @if ($paket->deskripsi)
                <div class="rounded-xl bg-[#f4f8ee] border border-[#dce6d3] p-4 text-sm text-[#244535] leading-6">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#0d4a36] mb-1">Instruksi Khusus:</p>
                    <p class="whitespace-pre-line">{{ $paket->deskripsi }}</p>
                </div>
            @endif

            {{-- Tata Tertib --}}
            <div class="rounded-xl bg-[#fff8dd] border border-[#f0e0a8] p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-[#805500] mb-2 flex items-center gap-1.5">
                    <i data-lucide="alert-triangle" class="h-4 w-4"></i> Tata Tertib Ujian
                </p>
                <ul class="space-y-1.5 text-xs sm:text-sm text-[#5c4818] list-disc pl-5 leading-5">
                    <li>Waktu pengerjaan selama <strong>{{ $paket->durasi_menit }} menit</strong> berjalan otomatis segera setelah tombol <strong>Mulai Kerjakan Ujian</strong> diklik.</li>
                    <li>Setiap jawaban yang Anda pilih akan <strong>tersimpan otomatis</strong> ke server.</li>
                    <li>Apabila halaman tertutup atau koneksi terputus sementara, buka kembali halaman ini untuk melanjutkan selama sisa waktu masih ada.</li>
                    <li>Jika waktu habis, sistem akan otomatis mengumpulkan seluruh jawaban Anda.</li>
                    <li>Ujian hanya dapat dikerjakan <strong>1 (satu) kali</strong>. Berdoalah sebelum memulai.</li>
                </ul>
            </div>

            <form method="POST" action="{{ route('student.cbt.mulai') }}" class="pt-2">
                @csrf
                <button type="submit"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-[#0d4a36] px-6 py-3.5 text-sm sm:text-base font-bold text-white hover:bg-[#176346] transition shadow-lg">
                    <i data-lucide="play" class="h-5 w-5 text-[#d8ae45]"></i>
                    Mulai Kerjakan Ujian Sekarang
                </button>
            </form>
        </div>
    </div>
</div>
@endsection