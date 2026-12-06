@extends('layouts.student')

@section('title', 'Kartu Ujian')

@section('content')

{{-- Tombol Kembali --}}
<div class="mb-5">
    <a href="{{ route('student.dashboard') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#0d4a36] hover:underline">
        <i data-lucide="arrow-left" class="h-4 w-4"></i>
        Kembali ke Dashboard
    </a>
</div>

<div class="max-w-3xl mx-auto">
    
    {{-- Kartu Preview --}}
    <div class="bg-white rounded-2xl border-2 border-[#0d4a36] overflow-hidden shadow-lg">
        
        {{-- Header Kop Surat --}}
        <div class="bg-[#0d4a36] text-white p-4 sm:p-5 border-b-4 border-[#d8ae45] flex items-center gap-3 sm:gap-4">
            <img src="{{ $info['header_logo_url'] }}" alt="Logo" class="h-12 w-12 sm:h-14 sm:w-14 object-contain bg-white rounded p-1 shrink-0">
            <div class="min-w-0">
                <p class="text-[10px] sm:text-xs font-bold uppercase tracking-widest text-[#e9d28b]">{{ $info['yayasan_nama'] }}</p>
                <h1 class="text-sm sm:text-lg font-bold leading-tight">{{ strtoupper($info['header_name']) }}</h1>
                <p class="text-[9px] sm:text-xs text-[#d6e3d0]">Penerimaan Santri Baru — T.A. {{ $info['yayasan_tahun_ajaran'] }}</p>
            </div>
        </div>

        {{-- Judul --}}
        <div class="bg-[#f4f8ee] text-center py-3 border-b border-[#dce6d3]">
            <h2 class="font-bold text-[#0d4a36] tracking-wide text-sm sm:text-base">KARTU PESERTA UJIAN</h2>
            <p class="text-[10px] sm:text-xs text-[#617064] mt-0.5">Simpan kartu ini dan bawa saat mengikuti ujian seleksi</p>
        </div>

        {{-- Body --}}
        <div class="p-4 sm:p-6">
            
            {{-- Nomor Pendaftaran --}}
            <div class="bg-[#f4f8ee] border border-dashed border-[#5d9f3f] rounded-lg p-3 text-center mb-5">
                <p class="text-[9px] sm:text-[10px] font-bold uppercase tracking-widest text-[#699944]">Nomor Pendaftaran</p>
                <p class="text-lg sm:text-2xl font-bold font-mono text-[#0d4a36] mt-0.5">{{ $pendaftaran->nomor_pendaftaran }}</p>
            </div>

            {{-- Data Peserta (Full Width) --}}
            <div class="space-y-2 mb-5">
                <div class="grid grid-cols-3 gap-1 text-xs sm:text-sm border-b border-gray-100 pb-1">
                    <span class="text-gray-500 col-span-1">Nama Lengkap</span>
                    <span class="font-bold text-[#244535] col-span-2">: {{ $pendaftaran->nama_lengkap }}</span>
                </div>
                <div class="grid grid-cols-3 gap-1 text-xs sm:text-sm border-b border-gray-100 pb-1">
                    <span class="text-gray-500 col-span-1">NISN</span>
                    <span class="font-bold text-[#244535] col-span-2">: {{ $pendaftaran->nisn }}</span>
                </div>
                <div class="grid grid-cols-3 gap-1 text-xs sm:text-sm border-b border-gray-100 pb-1">
                    <span class="text-gray-500 col-span-1">Jenis Kelamin</span>
                    <span class="font-bold text-[#244535] col-span-2">: {{ $pendaftaran->jenis_kelamin }}</span>
                </div>
                <div class="grid grid-cols-3 gap-1 text-xs sm:text-sm border-b border-gray-100 pb-1">
                    <span class="text-gray-500 col-span-1">TTL</span>
                    <span class="font-bold text-[#244535] col-span-2">: {{ $pendaftaran->tempat_lahir }}, {{ $pendaftaran->tanggal_lahir?->isoFormat('D MMMM Y') }}</span>
                </div>
                <div class="grid grid-cols-3 gap-1 text-xs sm:text-sm border-b border-gray-100 pb-1">
                    <span class="text-gray-500 col-span-1">Asal Sekolah</span>
                    <span class="font-bold text-[#244535] col-span-2">: {{ $pendaftaran->asal_sekolah }}</span>
                </div>
                <div class="grid grid-cols-3 gap-1 text-xs sm:text-sm border-b border-gray-100 pb-1">
                    <span class="text-gray-500 col-span-1">Jenjang</span>
                    <span class="font-bold text-[#244535] col-span-2">: {{ $pendaftaran->jenjang->nama }}</span>
                </div>
                <div class="grid grid-cols-3 gap-1 text-xs sm:text-sm border-b border-gray-100 pb-1">
                    <span class="text-gray-500 col-span-1">Gelombang</span>
                    <span class="font-bold text-[#244535] col-span-2">: {{ $pendaftaran->gelombang->nama }}</span>
                </div>
                <div class="grid grid-cols-3 gap-1 text-xs sm:text-sm border-b border-gray-100 pb-1">
                    <span class="text-gray-500 col-span-1">No. WhatsApp</span>
                    <span class="font-bold text-[#244535] col-span-2">: {{ $pendaftaran->no_whatsapp }}</span>
                </div>
            </div>

            {{-- ============================================ --}}
            {{-- AKUN LOGIN SISWA (Email & Password) --}}
            {{-- ============================================ --}}
            @php
                // Generate password default dari tanggal lahir: DDMMYYYY
                $passwordDefault = $pendaftaran->tanggal_lahir
                    ? $pendaftaran->tanggal_lahir->format('dmY')
                    : null;
            @endphp

            <div class="bg-[#eef6ff] border border-[#9dc4e8] rounded-lg p-3 sm:p-4 mb-5">
                <p class="text-[10px] font-bold uppercase tracking-widest text-[#1e4d7b] mb-2 flex items-center gap-1.5">
                    <i data-lucide="key-round" class="h-3.5 w-3.5"></i> Akun Login Siswa
                </p>
                <div class="space-y-2 text-xs sm:text-sm">
                    <div class="grid grid-cols-3 gap-1">
                        <span class="text-[#1e4d7b]">Email</span>
                        <span class="font-bold text-[#0d3a5c] col-span-2 break-all">: {{ $user->email }}</span>
                    </div>
                    <div class="grid grid-cols-3 gap-1 items-center">
                        <span class="text-[#1e4d7b]">Password</span>
                        <span class="col-span-2 font-bold text-[#0d3a5c]">
                            :
                            @if($passwordDefault)
                                <span id="pw-display" class="font-mono tracking-wider">••••••••</span>
                                <button type="button" onclick="togglePw()" 
                                        class="ml-1 text-[10px] underline text-[#1e4d7b] hover:text-[#0d3a5c]">
                                    <span id="pw-toggle-label">Tampilkan</span>
                                </button>
                            @else
                                <span class="text-red-500">Tanggal lahir belum diisi</span>
                            @endif
                        </span>
                    </div>
                </div>
                <p class="text-[9px] sm:text-[10px] text-[#1e4d7b]/80 mt-2 leading-relaxed">
                    Password default = tanggal lahir format <strong>DDMMYYYY</strong>. 
                    <strong>Wajib ganti password</strong> setelah login pertama.
                </p>
            </div>

            {{-- Jadwal Ujian --}}
            <div class="bg-[#fff8dd] border border-[#d8ae45] rounded-lg p-3 sm:p-4 mb-5">
                <p class="text-[10px] font-bold uppercase tracking-widest text-[#805500] mb-2 flex items-center gap-1.5">
                    <i data-lucide="calendar" class="h-3.5 w-3.5"></i> Jadwal Ujian
                </p>
                <div class="grid grid-cols-3 gap-2 text-xs sm:text-sm">
                    <span class="text-[#805500]">Tanggal Ujian</span>
                    <span class="font-bold text-[#76530d] col-span-2">
                        : {{ $pendaftaran->tanggal_ujian ? $pendaftaran->tanggal_ujian->isoFormat('dddd, D MMMM Y') : 'Belum dijadwalkan' }}
                    </span>
                    <span class="text-[#805500]">Status</span>
                    <span class="font-bold text-[#76530d] col-span-2">: {{ $pendaftaran->status_ujian }}</span>
                </div>
            </div>

            {{-- Catatan Penting --}}
            <div class="bg-[#fff0ea] border border-[#f2c1ae] rounded-lg p-3 text-xs text-[#963d21] leading-relaxed mb-6">
                <strong>Catatan Penting:</strong>
                <ul class="list-disc list-inside mt-1 ml-1 space-y-0.5">
                    <li>Kartu ini wajib dibawa saat mengikuti ujian seleksi.</li>
                    <li>Hadir 30 menit sebelum ujian dimulai.</li>
                    <li>Membawa alat tulis sendiri (pensil 2B, pena hitam, penghapus).</li>
                    <li>Berpakaian rapi dan sopan.</li>
                </ul>
            </div>

            {{-- ============================================ --}}
            {{-- AREA BAWAH: FOTO (KIRI) & TANDA TANGAN (KANAN) --}}
            {{-- ============================================ --}}
            <div class="flex flex-col sm:flex-row items-center sm:items-stretch justify-between gap-6 mt-6 pt-6 border-t border-gray-200">
                
                {{-- Foto Siswa (Diperbesar menjadi rasio 3x4 besar) --}}
                <div class="shrink-0 mx-auto sm:mx-0">
                    <div class="w-48 sm:w-56 h-64 sm:h-72 border-2 border-[#0d4a36] bg-[#f8faf5] rounded-md overflow-hidden p-1.5 shadow-sm flex items-center justify-center">
                        @if($fotoUrl)
                            <img src="{{ $fotoUrl }}" alt="Foto" class="w-full h-full object-contain">
                        @else
                            <div class="flex h-full w-full items-center justify-center text-xs text-gray-400">Tanpa Foto</div>
                        @endif
                    </div>
                </div>

                {{-- Tanda Tangan (Jarak atas-bawah diperlebar mengikuti tinggi foto) --}}
                <div class="flex flex-col justify-between w-full sm:w-auto min-h-[16rem] sm:min-h-[18rem] text-center text-xs sm:text-sm text-[#244535] sm:pr-4 py-1">
                    
                    {{-- Panitia (Atas) --}}
                    <div>
                        <p class="mb-14 sm:mb-16">Panitia SPMB,</p>
                        <p class="font-bold pt-1.5 px-3 sm:px-4 inline-block">
                            (<span class="text-[#244535]/10 select-none">...........................................................................</span>)
                        </p>
                    </div>

                    {{-- Peserta (Bawah) --}}
                    <div class="mt-6 sm:mt-0">
                        <p class="mb-14 sm:mb-16">Peserta,</p>
                        <p class="font-bold pt-1.5 px-6 sm:px-8 inline-block">{{ $pendaftaran->nama_lengkap }}</p>
                    </div>

                </div>
            </div>

        </div>
    </div>

    {{-- Tombol Aksi Download --}}
    <div class="mt-6 flex flex-col sm:flex-row gap-3 justify-center">
        <a href="{{ route('student.kartu.download') }}" 
           class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#0d4a36] px-6 py-3.5 text-sm font-bold text-white shadow-lg hover:bg-[#176346] transition w-full sm:w-auto">
            <i data-lucide="download" class="h-5 w-5"></i>
            Download Kartu Ujian (PDF)
        </a>
    </div>
    <p class="text-center text-xs text-gray-500 mt-3">
        <i data-lucide="info" class="inline h-3.5 w-3.5"></i>
        Jika tombol download tidak merespon dalam 5 detik, pastikan koneksi internet stabil.
    </p>

</div>

{{-- Script Toggle Password --}}
<script>
    const pwPlain = @json($passwordDefault);
    let pwVisible = false;
    function togglePw() {
        if (!pwPlain) return;
        pwVisible = !pwVisible;
        document.getElementById('pw-display').textContent = pwVisible ? pwPlain : '••••••••';
        document.getElementById('pw-toggle-label').textContent = pwVisible ? 'Sembunyikan' : 'Tampilkan';
    }
</script>

@endsection