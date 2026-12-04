@extends('layouts.admin')

@section('title', 'Rincian Hasil CBT — ' . ($sesi->pendaftaran?->nama_lengkap ?? ''))
@section('page-title', 'Lembar Jawaban Ujian CBT')
@section('page-subtitle', ($sesi->pendaftaran?->nama_lengkap ?? '') . ' • ' . ($sesi->pendaftaran?->nomor_pendaftaran ?? ''))

@section('content')
@php
    $p = $sesi->pendaftaran;
    $paket = $sesi->paket;
    $isSma = str_contains(strtolower($p?->jenjang?->nama ?? ''), 'sma');
    $opsiList = $isSma ? ['A', 'B', 'C', 'D', 'E'] : ['A', 'B', 'C', 'D'];
    $skorTampil = fmod((float)$sesi->skor_akhir, 1) == 0
        ? (int) $sesi->skor_akhir
        : number_format((float)$sesi->skor_akhir, 2);
@endphp

<div x-data="{ modalReset: false }" class="space-y-6">
    {{-- Top Actions --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.cbt.hasil.index') }}"
           class="inline-flex items-center gap-2 rounded-xl border border-[#d6dccf] bg-white px-4 py-2 text-xs font-bold text-[#0d4a36] hover:bg-[#f4f8ee]">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Kembali ke Hasil Ujian CBT
        </a>

        <div class="flex items-center gap-2">
            @if ($p)
                <a href="{{ route('admin.pendaftaran.show', $p) }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-[#0d4a36] bg-white px-4 py-2 text-xs font-bold text-[#0d4a36] hover:bg-[#f4f8ee]">
                    <i data-lucide="user" class="h-4 w-4"></i> Profil Pendaftar
                </a>
            @endif

            @if (auth()->user()->role === 'super_admin')
                <button type="button"
                        @click="modalReset = true"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-[#963d21] px-4 py-2 text-xs font-bold text-white hover:bg-[#7a2f19] transition">
                    <i data-lucide="trash-2" class="h-4 w-4"></i> Hapus Hasil & Reset Ujian
                </button>
            @endif
        </div>
    </div>

    {{-- KARTU RINGKASAN SKOR --}}
    <div class="rounded-2xl border border-[#dce6d3] bg-white p-5 sm:p-6 shadow-sm">
        <div class="grid gap-5 lg:grid-cols-12 items-center">
            <div class="lg:col-span-6 space-y-1.5">
                <span class="inline-block rounded-full bg-[#e8f4df] px-3 py-0.5 text-[11px] font-bold text-[#175b31]">
                    {{ $p?->jenjang?->nama }} • {{ $paket?->judul ?? $sesi->judul_paket_snapshot ?? '—' }}
                </span>
                <h2 class="display-font text-xl font-bold text-[#0d4a36]">{{ $p?->nama_lengkap }}</h2>
                <p class="text-xs text-[#617064]">
                    Mulai: <strong>{{ $sesi->waktu_mulai?->isoFormat('D MMM Y, HH:mm:ss') }}</strong>
                    @if ($sesi->waktu_submit)
                        • Selesai: <strong>{{ $sesi->waktu_submit->isoFormat('HH:mm:ss') }}</strong>
                    @endif
                </p>
            </div>

            <div class="lg:col-span-6 grid grid-cols-4 gap-2.5 text-center">
                <div class="rounded-xl bg-[#0d4a36] p-3 text-white">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-[#e9d28b]">Skor Akhir</p>
                    <p class="display-font text-2xl font-bold mt-0.5">{{ $sesi->status === 'selesai' ? $skorTampil : '—' }}</p>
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

    {{-- DAFTAR LEMBAR JAWABAN PER NOMOR --}}
    <div class="space-y-3.5">
        <h3 class="display-font text-lg font-bold text-[#0d4a36]">Rincian Jawaban Per Nomor Soal</h3>

        @foreach ($sesi->jawabans as $jwb)
            @php
                $soal = $jwb->soal;
                $snap = $jwb->snapshot_soal ?? [];
                $pertanyaanText = $soal?->pertanyaan ?? ($snap['pertanyaan'] ?? '(Pertanyaan telah dihapus)');
                $kunci = $soal?->kunci_jawaban ?? ($snap['kunci_jawaban'] ?? '-');
                $dipilih = $jwb->jawaban_dipilih;
                $isKosong = empty($dipilih);
                $isBenar = !$isKosong && strtoupper($dipilih) === strtoupper($kunci);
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
                            $isKunciOpsi = strtoupper($kunci) === $huruf;
                            $isPilihanSantri = strtoupper((string)$dipilih) === $huruf;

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
        @endforeach
    </div>

    {{-- MODAL KONFIRMASI HAPUS HASIL & RESET UJIAN (KHUSUS SUPER ADMIN) --}}
    @if (auth()->user()->role === 'super_admin')
        <template x-teleport="body">
            <div x-show="modalReset"
                 x-cloak
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 backdrop-blur-[1px] p-4">
                <div @click.away="modalReset = false"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     class="w-full max-w-md rounded-2xl bg-white shadow-2xl border border-[#f2c1ae] overflow-hidden">

                    <div class="bg-[#963d21] px-6 py-5 text-white text-center">
                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white/15 border border-white/25 mb-2.5">
                            <i data-lucide="alert-triangle" class="h-6 w-6 text-[#ffd89b]"></i>
                        </div>
                        <span class="inline-block rounded-full bg-black/25 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-widest text-[#ffd89b] mb-1">
                            Otoritas Super Admin
                        </span>
                        <h3 class="display-font text-lg font-bold">Hapus Hasil & Reset Ujian?</h3>
                    </div>

                    <div class="p-6 space-y-4">
                        <div class="rounded-xl bg-[#fff8f5] border border-[#f2c1ae] p-3.5 text-center">
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#963d21]">Peserta Ujian</p>
                            <p class="text-base font-bold text-[#193128] mt-0.5">{{ $p?->nama_lengkap ?? 'Peserta' }}</p>
                            <p class="font-mono text-xs text-[#617064]">{{ $p?->nomor_pendaftaran ?? '-' }}</p>
                        </div>

                        <ul class="space-y-1.5 text-xs text-[#536057] list-disc pl-5 leading-5">
                            <li>Seluruh <strong>rekaman jawaban dan skor akhir</strong> santri ini akan dihapus permanen.</li>
                            <li>Status ujian akan dikembalikan ke <strong>Ujian Dibuka</strong> sehingga santri dapat mengerjakan ulang dari awal.</li>
                        </ul>

                        <form method="POST" action="{{ route('admin.cbt.hasil.reset', $sesi) }}" class="flex gap-2.5 pt-2 border-t border-[#edf0e9]">
                            @csrf
                            @method('DELETE')
                            <button type="button"
                                    @click="modalReset = false"
                                    class="flex-1 rounded-xl border border-[#d6dccf] px-4 py-2.5 text-xs font-bold text-[#365143] hover:bg-[#f4f8ee] transition">
                                Batal
                            </button>
                            <button type="submit"
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#963d21] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#7a2f19] transition shadow-md">
                                <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                Ya, Hapus & Reset
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </template>
    @endif
</div>
@endsection