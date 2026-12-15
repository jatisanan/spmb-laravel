@extends('layouts.admin')

@section('title', 'Detail Pendaftar')
@section('page-title', 'Detail Pendaftar')
@section('page-subtitle', $pendaftaran->nomor_pendaftaran)

@section('content')

@php
    // Ambil status pembayaran dari RELASI (single source of truth)
    $statusPembayaran = $pendaftaran->pembayaran?->status ?? 'Belum Bayar';

    // Foto siswa dari relasi berkas
    $fotoSiswa = $pendaftaran->berkas->firstWhere('jenis', 'foto');
@endphp

<div class="mb-5">
    <a href="{{ route('admin.pendaftaran.index') }}"
       class="inline-flex items-center gap-2 text-sm font-semibold text-[#0d4a36] hover:underline">
        <i data-lucide="arrow-left" class="h-4 w-4"></i>
        Kembali ke daftar
    </a>
</div>

{{-- ============================================ --}}
{{-- STATUS RINGKAS (SLIM CARDS, RESPONSIVE) --}}
{{-- ============================================ --}}
<div class="rounded-2xl bg-[#0d4a36] text-white p-4 shadow-sm mb-5">
    <p class="text-[10px] font-bold uppercase tracking-[.14em] text-[#d8ae45] mb-3">Status Ringkas</p>

    <div class="grid gap-2 grid-cols-2 sm:grid-cols-3 lg:grid-cols-6">

        {{-- Tanggal Daftar --}}
        <div class="rounded-lg bg-white/5 border border-white/10 px-3 py-2.5">
            <div class="flex items-center gap-1.5 mb-1">
                <i data-lucide="calendar-days" class="h-3 w-3 text-[#d6e3d0] shrink-0"></i>
                <p class="text-[9px] font-bold uppercase tracking-wide text-[#d6e3d0] truncate">Tanggal Daftar</p>
            </div>
            @if ($pendaftaran->created_at)
                <p class="text-xs font-bold leading-tight text-[#f0cf6f]">
                    {{ $pendaftaran->created_at->isoFormat('dddd') }}
                </p>
                <p class="text-[9px] text-[#d6e3d0] leading-tight mt-0.5">
                    {{ $pendaftaran->created_at->isoFormat('D MMMM Y') }}
                </p>
            @else
                <p class="text-xs font-bold leading-tight text-[#f0cf6f]">—</p>
            @endif
        </div>

        {{-- Pembayaran --}}
        <div class="rounded-lg bg-white/5 border border-white/10 px-3 py-2.5">
            <div class="flex items-center gap-1.5 mb-1">
                <i data-lucide="wallet" class="h-3 w-3 text-[#d6e3d0] shrink-0"></i>
                <p class="text-[9px] font-bold uppercase tracking-wide text-[#d6e3d0] truncate">Pembayaran</p>
            </div>
            <p class="text-xs font-bold leading-tight {{ $statusPembayaran === 'Terverifikasi' ? 'text-[#a3e08c]' : 'text-[#f0cf6f]' }}">
                {{ $statusPembayaran }}
            </p>
        </div>

        {{-- Verifikasi --}}
        <div class="rounded-lg bg-white/5 border border-white/10 px-3 py-2.5">
            <div class="flex items-center gap-1.5 mb-1">
                <i data-lucide="file-check" class="h-3 w-3 text-[#d6e3d0] shrink-0"></i>
                <p class="text-[9px] font-bold uppercase tracking-wide text-[#d6e3d0] truncate">Verifikasi</p>
            </div>
            <p class="text-xs font-bold leading-tight">{{ $pendaftaran->status_verifikasi }}</p>
            @if ($pendaftaran->catatan_verifikasi)
                <p class="text-[9px] text-[#f0cf6f] mt-0.5 leading-3 line-clamp-1">{{ $pendaftaran->catatan_verifikasi }}</p>
            @endif
        </div>

        {{-- Ujian --}}
        <div class="rounded-lg bg-white/5 border border-white/10 px-3 py-2.5">
            <div class="flex items-center gap-1.5 mb-1">
                <i data-lucide="clipboard-list" class="h-3 w-3 text-[#d6e3d0] shrink-0"></i>
                <p class="text-[9px] font-bold uppercase tracking-wide text-[#d6e3d0] truncate">Ujian</p>
            </div>
            <p class="text-xs font-bold leading-tight">{{ $pendaftaran->status_ujian }}</p>
            @if ($pendaftaran->tanggal_ujian)
                <p class="text-[9px] text-[#d6e3d0] mt-0.5 leading-3">
                    {{ $pendaftaran->tanggal_ujian->isoFormat('D MMM Y') }}
                </p>
            @endif
            @if ($pendaftaran->nilai_ujian)
                <p class="text-[9px] font-bold text-[#f0cf6f] mt-0.5">Nilai: {{ $pendaftaran->nilai_ujian }}</p>
            @endif
        </div>

        {{-- Kelulusan --}}
        <div class="rounded-lg bg-white/5 border border-white/10 px-3 py-2.5">
            <div class="flex items-center gap-1.5 mb-1">
                <i data-lucide="award" class="h-3 w-3 text-[#d6e3d0] shrink-0"></i>
                <p class="text-[9px] font-bold uppercase tracking-wide text-[#d6e3d0] truncate">Kelulusan</p>
            </div>
            <p class="text-xs font-bold leading-tight">{{ $pendaftaran->status_kelulusan }}</p>
        </div>

        {{-- Daftar Ulang --}}
        <div class="rounded-lg bg-white/5 border border-white/10 px-3 py-2.5">
            <div class="flex items-center gap-1.5 mb-1">
                <i data-lucide="user-check" class="h-3 w-3 text-[#d6e3d0] shrink-0"></i>
                <p class="text-[9px] font-bold uppercase tracking-wide text-[#d6e3d0] truncate">Daftar Ulang</p>
            </div>
            <p class="text-xs font-bold leading-tight">{{ $pendaftaran->status_daftar_ulang }}</p>
            @if ($pendaftaran->tanggal_daftar_ulang)
                <p class="text-[9px] text-[#d6e3d0] mt-0.5 leading-3">
                    {{ $pendaftaran->tanggal_daftar_ulang->isoFormat('D MMM Y') }}
                </p>
            @endif
        </div>
    </div>

    {{-- Link daftar ulang (kalau ada) --}}
    @if ($pendaftaran->link_daftar_ulang)
        <div class="mt-3 pt-3 border-t border-white/10">
            <a href="{{ $pendaftaran->link_daftar_ulang }}" target="_blank" rel="noopener noreferrer"
               class="text-[10px] font-bold text-[#f0cf6f] hover:underline inline-flex items-center gap-1">
                <i data-lucide="external-link" class="h-3 w-3"></i>
                Form Daftar Ulang
            </a>
        </div>
    @endif
</div>

<div class="grid gap-5 lg:grid-cols-3">

    {{-- Kolom Kiri: Data Santri --}}
    <div class="lg:col-span-2 space-y-5">

        {{-- Identitas + FOTO SISWA --}}
        <div class="rounded-2xl border border-[#e1e9da] bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <h3 class="display-font text-lg font-bold text-[#0d4a36]">Data Santri</h3>
                <span class="status-chip status-neutral">{{ $pendaftaran->jenjang->nama }}</span>
            </div>

            <div class="flex flex-col sm:flex-row gap-5">

                {{-- ============================================ --}}
                {{-- FOTO SISWA (PALING KIRI) --}}
                {{-- ============================================ --}}
                <div class="shrink-0 mx-auto sm:mx-0">
                    @if ($fotoSiswa)
                        <a href="{{ asset('storage/' . $fotoSiswa->file_path) }}"
                           target="_blank" rel="noopener noreferrer"
                           class="block group">
                            <div class="relative rounded-xl border-2 border-[#dce6d3] bg-[#f8faf5] p-1.5 group-hover:border-[#5d9f3f] group-hover:shadow-md transition">
                                <img src="{{ asset('storage/' . $fotoSiswa->file_path) }}"
                                     alt="Foto {{ $pendaftaran->nama_lengkap }}"
                                     class="h-40 w-32 sm:h-44 sm:w-36 rounded-lg object-cover">
                                <span class="absolute -bottom-2 left-1/2 -translate-x-1/2 whitespace-nowrap rounded-full px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide shadow-sm
                                    {{ $fotoSiswa->verified
                                        ? 'bg-green-600 text-white'
                                        : 'bg-[#fff2ca] text-[#805500] border border-[#f0e0a8]' }}">
                                    {{ $fotoSiswa->verified ? '✓ Terverifikasi' : 'Belum Verifikasi' }}
                                </span>
                            </div>
                        </a>
                        <p class="mt-3 text-center text-[10px] text-[#617064] truncate max-w-[144px] mx-auto"
                           title="{{ $fotoSiswa->nama_asli }}">
                            {{ Str::limit($fotoSiswa->nama_asli, 20) }}
                        </p>
                    @else
                        <div class="flex h-44 w-36 flex-col items-center justify-center rounded-xl border-2 border-dashed border-[#d6dccf] bg-[#f8faf5]">
                            <i data-lucide="user" class="h-8 w-8 text-[#d6dccf]"></i>
                            <p class="mt-1 text-[10px] text-[#94a3b8]">Belum ada foto</p>
                        </div>
                    @endif
                </div>

                {{-- ============================================ --}}
                {{-- DATA IDENTITAS (KANAN) --}}
                {{-- ============================================ --}}
                <div class="flex-1 min-w-0">
                    <dl class="grid gap-3 sm:grid-cols-2 text-sm">
                        <div>
                            <dt class="text-xs text-[#617064]">Nomor Pendaftaran</dt>
                            <dd class="font-mono font-bold text-[#0d4a36]">{{ $pendaftaran->nomor_pendaftaran }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#617064]">NISN</dt>
                            <dd class="font-mono text-[#244535]">{{ $pendaftaran->nisn }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#617064]">Nama Lengkap</dt>
                            <dd class="font-semibold text-[#244535]">{{ $pendaftaran->nama_lengkap }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#617064]">Jenis Kelamin</dt>
                            <dd class="text-[#244535]">{{ $pendaftaran->jenis_kelamin }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#617064]">Tempat, Tanggal Lahir</dt>
                            <dd class="text-[#244535]">
                                {{ $pendaftaran->tempat_lahir }},
                                {{ $pendaftaran->tanggal_lahir?->isoFormat('D MMMM Y') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#617064]">Asal Sekolah</dt>
                            <dd class="text-[#244535]">{{ $pendaftaran->asal_sekolah }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#617064]">Gelombang</dt>
                            <dd class="text-[#244535]">{{ $pendaftaran->gelombang?->nama ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#617064]">Email</dt>
                            <dd class="text-[#244535]">{{ $pendaftaran->email ?? '—' }}</dd>
                        </div>

                        {{-- No WhatsApp --}}
                        <div>
                            <dt class="text-xs text-[#617064]">No. WhatsApp</dt>
                            <dd class="text-[#244535]">
                                @if ($pendaftaran->no_whatsapp)
                                    <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $pendaftaran->no_whatsapp)) }}"
                                       target="_blank" rel="noopener noreferrer"
                                       class="text-[#0d4a36] font-semibold hover:underline inline-flex items-center gap-1">
                                        <i data-lucide="message-circle" class="h-3.5 w-3.5"></i>
                                        {{ $pendaftaran->no_whatsapp }}
                                    </a>
                                @else
                                    —
                                @endif
                            </dd>
                        </div>

                        <div class="sm:col-span-2">
                            <dt class="text-xs text-[#617064]">Alamat</dt>
                            <dd class="text-[#244535]">{{ $pendaftaran->alamat }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>

        {{-- Orang Tua --}}
        <div class="rounded-2xl border border-[#e1e9da] bg-white p-5 shadow-sm">
            <h3 class="display-font text-lg font-bold text-[#0d4a36] mb-4">Data Orang Tua / Wali</h3>
            <dl class="grid gap-3 sm:grid-cols-3 text-sm">
                <div>
                    <dt class="text-xs text-[#617064]">Nama Ayah</dt>
                    <dd class="font-semibold text-[#244535]">{{ $pendaftaran->nama_ayah ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#617064]">Nama Ibu</dt>
                    <dd class="font-semibold text-[#244535]">{{ $pendaftaran->nama_ibu ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-[#617064]">Nama Wali</dt>
                    <dd class="font-semibold text-[#244535]">{{ $pendaftaran->nama_wali ?: '—' }}</dd>
                </div>
            </dl>
        </div>

        {{-- Berkas Pendaftaran --}}
        <div class="rounded-2xl border border-[#e1e9da] bg-white p-5 shadow-sm"
            x-data="{
                editModal: false,
                tambahModal: false,
                editAction: '',
                editLabel: '',
                bukaEdit(url, label) {
                    this.editAction = url;
                    this.editLabel = label;
                    this.editModal = true;
                }
            }">
            <div class="flex items-center justify-between mb-4">
                <h3 class="display-font text-lg font-bold text-[#0d4a36]">Berkas Pendaftaran</h3>
                <button type="button" @click="tambahModal = true"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#0d4a36] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#176346]">
                    <i data-lucide="upload" class="h-3.5 w-3.5"></i>
                    Tambah Berkas
                </button>
            </div>

            @if ($pendaftaran->berkas->isEmpty())
                <div class="rounded-xl border border-dashed border-[#d6dccf] bg-[#f8faf5] p-5 text-center">
                    <i data-lucide="file-x" class="mx-auto h-7 w-7 text-[#d6dccf] mb-2"></i>
                    <p class="text-sm text-[#617064]">Belum ada berkas yang diunggah.</p>
                </div>
            @else
                <div class="space-y-2">
                    @foreach ($pendaftaran->berkas as $b)
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-lg border border-[#e1e9da] bg-[#f8faf5] px-4 py-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[#0d4a36]">
                                    <i data-lucide="file-text" class="h-5 w-5 text-white"></i>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-[#244535]">{{ $b->label }}</p>
                                    <p class="text-xs text-[#617064] truncate">{{ $b->nama_asli }}</p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                {{-- Tombol Lihat --}}
                                <a href="{{ asset('storage/' . $b->file_path) }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1 rounded-lg border border-[#d6dccf] bg-white px-3 py-1.5 text-xs font-semibold text-[#244535] hover:bg-[#f4f8ee]">
                                    <i data-lucide="eye" class="h-3.5 w-3.5"></i>
                                    Lihat
                                </a>

                                {{-- Tombol Edit / Ganti Berkas --}}
                                <button type="button"
                                        @click="bukaEdit('{{ route('admin.pendaftaran.berkas.update', [$pendaftaran, $b]) }}', '{{ addslashes($b->label) }}')"
                                        class="inline-flex items-center gap-1 rounded-lg border border-[#f0e0a8] bg-[#fff2ca] px-3 py-1.5 text-xs font-semibold text-[#805500] hover:bg-[#ffe8a3]">
                                    <i data-lucide="pencil" class="h-3.5 w-3.5"></i>
                                    Edit
                                </button>

                                {{-- Tombol Hapus (Custom Modal) --}}
                                <button type="button"
                                        @click="window.dispatchEvent(new CustomEvent('buka-hapus-modal', {
                                            detail: {
                                                action: '{{ route('admin.pendaftaran.berkas.destroy', [$pendaftaran, $b]) }}',
                                                title: 'Hapus Berkas?',
                                                message: 'Berkas {{ addslashes($b->label) }} akan dihapus secara permanen dari penyimpanan. Data yang dihapus tidak dapat dikembalikan.'
                                            }
                                        }))"
                                        class="inline-flex items-center gap-1 rounded-lg border border-[#f2c1ae] bg-[#fff0ea] px-3 py-1.5 text-xs font-semibold text-[#963d21] hover:bg-[#963d21] hover:text-white">
                                    <i data-lucide="trash-2" class="h-3.5 w-3.5"></i>
                                    Hapus
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Modal Edit / Ganti Berkas --}}
            <div x-show="editModal" x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div @click.away="editModal = false"
                    class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl border border-[#e1e9da]">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-bold text-[#0d4a36]">Ganti Berkas: <span x-text="editLabel"></span></h4>
                        <button type="button" @click="editModal = false" class="text-[#617064] hover:text-[#244535]">
                            <i data-lucide="x" class="h-4 w-4"></i>
                        </button>
                    </div>
                    <form method="POST" :action="editAction" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-[#244535]">Pilih File Baru (JPG, PNG, WEBP, atau PDF • Maks 5MB)</label>
                            <input type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.pdf" required
                                class="w-full rounded-lg border border-[#d6dccf] p-2 text-xs text-[#244535]">
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="editModal = false"
                                    class="rounded-lg border border-[#d6dccf] px-4 py-2 text-xs font-semibold text-[#617064] hover:bg-[#f8faf5]">
                                Batal
                            </button>
                            <button type="submit"
                                    class="rounded-lg bg-[#0d4a36] px-4 py-2 text-xs font-bold text-white hover:bg-[#176346]">
                                Simpan Pengganti
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal Tambah Berkas Baru --}}
            <div x-show="tambahModal" x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div @click.away="tambahModal = false"
                    class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl border border-[#e1e9da]">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-bold text-[#0d4a36]">Unggah Berkas Pendaftaran</h4>
                        <button type="button" @click="tambahModal = false" class="text-[#617064] hover:text-[#244535]">
                            <i data-lucide="x" class="h-4 w-4"></i>
                        </button>
                    </div>
                    <form method="POST" action="{{ route('admin.pendaftaran.berkas.store', $pendaftaran) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-[#244535]">Jenis Berkas</label>
                            <select name="jenis" required class="field-control">
                                <option value="foto">Foto 3x4</option>
                                <option value="akta_lahir">Akta Kelahiran</option>
                                <option value="kartu_keluarga">Kartu Keluarga</option>
                                <option value="ktp_orangtua">KTP Orang Tua</option>
                                <option value="rapor">Rapor</option>
                                <option value="ijazah">Ijazah</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-[#244535]">Pilih File (JPG, PNG, WEBP, atau PDF • Maks 5MB)</label>
                            <input type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.pdf" required
                                class="w-full rounded-lg border border-[#d6dccf] p-2 text-xs text-[#244535]">
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="tambahModal = false"
                                    class="rounded-lg border border-[#d6dccf] px-4 py-2 text-xs font-semibold text-[#617064] hover:bg-[#f8faf5]">
                                Batal
                            </button>
                            <button type="submit"
                                    class="rounded-lg bg-[#0d4a36] px-4 py-2 text-xs font-bold text-white hover:bg-[#176346]">
                                Unggah Berkas
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Form Update Verifikasi --}}
        <div class="rounded-2xl border border-[#e1e9da] bg-white p-5 shadow-sm
            {{ $statusPembayaran !== 'Terverifikasi' ? 'opacity-60' : '' }}">
            <div class="flex items-center justify-between mb-4">
                <h3 class="display-font text-lg font-bold text-[#0d4a36]">Verifikasi Berkas</h3>
                @if ($statusPembayaran !== 'Terverifikasi')
                    <span class="status-chip status-pending">
                        <i data-lucide="lock" class="inline h-3 w-3 mr-1"></i>
                        Terkunci
                    </span>
                @endif
            </div>

            @if ($statusPembayaran !== 'Terverifikasi')
                <p class="mb-3 text-xs text-[#963d21] bg-[#fff0ea] rounded-lg p-3 border border-[#f2c1ae]">
                    <i data-lucide="info" class="inline h-3 w-3"></i>
                    Pembayaran harus <strong>Terverifikasi</strong> terlebih dahulu sebelum berkas pendaftaran bisa diverifikasi.
                    Status pembayaran saat ini:
                    <a href="{{ $pendaftaran->pembayaran ? route('admin.pembayaran.show', $pendaftaran->pembayaran) : '#' }}"
                       class="font-bold underline">
                        {{ $statusPembayaran }}
                    </a>
                </p>
            @endif

            @if ($pendaftaran->catatan_verifikasi)
                <div class="mb-4 rounded-lg border border-[#dce6d3] bg-[#f4f8ee] p-3">
                    <p class="text-xs font-bold text-[#0d4a36] mb-1">Catatan Verifikasi Saat Ini:</p>
                    <p class="text-sm text-[#315440]">{{ $pendaftaran->catatan_verifikasi }}</p>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.pendaftaran.verifikasi', $pendaftaran) }}">
                @csrf
                @method('PATCH')
                <div class="space-y-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#244535]">Status Verifikasi</label>
                        <select name="status_verifikasi" class="field-control"
                            {{ $statusPembayaran !== 'Terverifikasi' ? 'disabled' : '' }}>
                            @foreach (['Menunggu Verifikasi', 'Terverifikasi', 'Perlu Perbaikan'] as $s)
                                <option value="{{ $s }}" @selected($pendaftaran->status_verifikasi === $s)>{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#244535]">Catatan (opsional)</label>
                        <textarea name="catatan_verifikasi" rows="2" class="field-control"
                            {{ $statusPembayaran !== 'Terverifikasi' ? 'disabled' : '' }}>{{ $pendaftaran->catatan_verifikasi }}</textarea>
                    </div>
                    <button type="submit"
                        class="rounded-lg bg-[#0d4a36] px-4 py-2 text-sm font-bold text-white hover:bg-[#176346] disabled:opacity-50 disabled:cursor-not-allowed"
                        {{ $statusPembayaran !== 'Terverifikasi' ? 'disabled' : '' }}>
                        Simpan Verifikasi
                    </button>
                </div>
            </form>
        </div>

        {{-- Form Update Ujian --}}
        <div class="rounded-2xl border border-[#e1e9da] bg-white p-5 shadow-sm
            {{ $pendaftaran->status_verifikasi !== 'Terverifikasi' ? 'opacity-60' : '' }}">
            <div class="flex items-center justify-between mb-4">
                <h3 class="display-font text-lg font-bold text-[#0d4a36]">Jadwal & Nilai Ujian</h3>
                @if ($pendaftaran->status_verifikasi !== 'Terverifikasi')
                    <span class="status-chip status-pending">
                        <i data-lucide="lock" class="inline h-3 w-3 mr-1"></i>
                        Terkunci
                    </span>
                @endif
            </div>

            @if ($pendaftaran->status_verifikasi !== 'Terverifikasi')
                <p class="mb-3 text-xs text-[#963d21] bg-[#fff0ea] rounded-lg p-3 border border-[#f2c1ae]">
                    <i data-lucide="info" class="inline h-3 w-3"></i>
                    Verifikasi berkas terlebih dahulu sebelum menjadwalkan ujian.
                </p>
            @endif

            <form method="POST" action="{{ route('admin.pendaftaran.ujian', $pendaftaran) }}">
                @csrf
                @method('PATCH')
                <div class="grid gap-3 sm:grid-cols-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#244535]">Status Ujian</label>
                        <select name="status_ujian" class="field-control"
                            {{ $pendaftaran->status_verifikasi !== 'Terverifikasi' ? 'disabled' : '' }}>
                            @foreach (['Belum Dijadwalkan', 'Terjadwal', 'Ujian Dibuka', 'Sudah Ujian'] as $s)
                                <option value="{{ $s }}" @selected($pendaftaran->status_ujian === $s)>{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#244535]">Tanggal Ujian</label>
                        <input type="date" name="tanggal_ujian" value="{{ $pendaftaran->tanggal_ujian?->format('Y-m-d') }}"
                            class="field-control"
                            {{ $pendaftaran->status_verifikasi !== 'Terverifikasi' ? 'disabled' : '' }}>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#244535]">Nilai Ujian</label>
                        <input type="text" name="nilai_ujian" value="{{ $pendaftaran->nilai_ujian }}" placeholder="85"
                            class="field-control"
                            {{ $pendaftaran->status_verifikasi !== 'Terverifikasi' ? 'disabled' : '' }}>
                    </div>
                </div>
                <button type="submit"
                    class="mt-3 rounded-lg bg-[#0d4a36] px-4 py-2 text-sm font-bold text-white hover:bg-[#176346] disabled:opacity-50 disabled:cursor-not-allowed"
                    {{ $pendaftaran->status_verifikasi !== 'Terverifikasi' ? 'disabled' : '' }}>
                    Simpan Ujian
                </button>
            </form>
        </div>

    </div>

    {{-- Kolom Kanan: Aksi --}}
    <div class="space-y-5">

        {{-- Pembayaran --}}
        <div class="rounded-2xl border border-[#e1e9da] bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-[#0d4a36]">Pembayaran</h3>
                <span class="status-chip {{
                    $statusPembayaran === 'Terverifikasi' ? 'status-success' :
                    ($statusPembayaran === 'Gagal' ? 'status-danger' :
                    ($statusPembayaran === 'Menunggu Verifikasi' ? 'status-pending' : 'status-neutral'))
                }}">
                    {{ $statusPembayaran }}
                </span>
            </div>

            @if ($pendaftaran->pembayaran)
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-[#617064]">Jumlah</dt>
                        <dd class="font-bold text-[#0d4a36]">Rp{{ number_format($pendaftaran->pembayaran->jumlah, 0, ',', '.') }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-[#617064]">Metode</dt>
                        <dd class="text-[#244535]">{{ $pendaftaran->pembayaran->metode_label }}</dd>
                    </div>
                </dl>

                <a href="{{ route('admin.pembayaran.show', $pendaftaran) }}"
                class="mt-3 inline-flex items-center gap-1 rounded-lg border border-[#0d4a36] px-3 py-1.5 text-xs font-bold text-[#0d4a36] hover:bg-[#f4f8ee]">
                    Lihat Detail Pembayaran
                    <i data-lucide="arrow-right" class="h-3 w-3"></i>
                </a>
            @else
                <p class="text-sm text-[#617064]">Belum ada data pembayaran.</p>
            @endif
        </div>

        {{-- Form Kelulusan --}}
        <div class="rounded-2xl border border-[#e1e9da] bg-white p-5 shadow-sm
            {{ $pendaftaran->status_ujian !== 'Sudah Ujian' ? 'opacity-60' : '' }}">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-[#0d4a36]">Kelulusan</h3>
                @if ($pendaftaran->status_ujian !== 'Sudah Ujian')
                    <span class="status-chip status-pending">
                        <i data-lucide="lock" class="inline h-3 w-3 mr-1"></i>
                        Terkunci
                    </span>
                @endif
            </div>

            @if ($pendaftaran->status_ujian !== 'Sudah Ujian')
                <p class="mb-3 text-xs text-[#963d21] bg-[#fff0ea] rounded-lg p-2.5 border border-[#f2c1ae]">
                    <i data-lucide="info" class="inline h-3 w-3"></i>
                    Pendaftar harus menyelesaikan ujian terlebih dahulu (Status Ujian: {{ $pendaftaran->status_ujian }}).
                </p>
            @endif

            <form method="POST" action="{{ route('admin.pendaftaran.kelulusan', $pendaftaran) }}">
                @csrf
                @method('PATCH')
                <select name="status_kelulusan" class="field-control"
                    {{ $pendaftaran->status_ujian !== 'Sudah Ujian' ? 'disabled' : '' }}>
                    @foreach (['Menunggu Hasil', 'Lulus', 'Tidak Lulus'] as $s)
                        <option value="{{ $s }}" @selected($pendaftaran->status_kelulusan === $s)>{{ $s }}</option>
                    @endforeach
                </select>
                <button type="submit"
                    class="mt-3 w-full rounded-lg bg-[#0d4a36] px-4 py-2 text-sm font-bold text-white hover:bg-[#176346] disabled:opacity-50 disabled:cursor-not-allowed"
                    {{ $pendaftaran->status_ujian !== 'Sudah Ujian' ? 'disabled' : '' }}>
                    Update Kelulusan
                </button>
            </form>
        </div>

        {{-- Form Daftar Ulang --}}
        <div class="rounded-2xl border border-[#e1e9da] bg-white p-5 shadow-sm
            {{ $pendaftaran->status_kelulusan !== 'Lulus' ? 'opacity-60' : '' }}"
            x-data="{ status: '{{ $pendaftaran->status_daftar_ulang }}' }">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-[#0d4a36]">Daftar Ulang</h3>
                @if ($pendaftaran->status_kelulusan !== 'Lulus')
                    <span class="status-chip status-pending">
                        <i data-lucide="lock" class="inline h-3 w-3 mr-1"></i>
                        Terkunci
                    </span>
                @endif
            </div>

            @if ($pendaftaran->status_kelulusan !== 'Lulus')
                <p class="mb-3 text-xs text-[#963d21] bg-[#fff0ea] rounded-lg p-2.5 border border-[#f2c1ae]">
                    <i data-lucide="info" class="inline h-3 w-3"></i>
                    Pendaftar harus dinyatakan LULUS terlebih dahulu.
                </p>
            @endif

            <form method="POST" action="{{ route('admin.pendaftaran.daftar-ulang', $pendaftaran) }}">
                @csrf
                @method('PATCH')

                <div class="space-y-3">
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#244535]">Status Daftar Ulang</label>
                        <select name="status_daftar_ulang" x-model="status" class="field-control"
                            {{ $pendaftaran->status_kelulusan !== 'Lulus' ? 'disabled' : '' }}>
                            @foreach (['Belum Dibuka', 'Belum Daftar Ulang', 'Sudah Daftar Ulang'] as $s)
                                <option value="{{ $s }}" @selected($pendaftaran->status_daftar_ulang === $s)>{{ $s }}</option>
                            @endforeach
                        </select>
                    </div>

                    @if ($pendaftaran->status_kelulusan === 'Lulus')
                        <template x-if="status !== 'Belum Dibuka'">
                            <div class="space-y-3">
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold text-[#244535]">Link Form Daftar Ulang</label>
                                    <input type="url" name="link_daftar_ulang" value="{{ $pendaftaran->link_daftar_ulang }}"
                                        placeholder="https://forms.gle/..." class="field-control">
                                </div>
                                <div>
                                    <label class="mb-1.5 block text-xs font-bold text-[#244535]">Tanggal Daftar Ulang</label>
                                    <input type="date" name="tanggal_daftar_ulang"
                                        value="{{ $pendaftaran->tanggal_daftar_ulang?->format('Y-m-d') }}"
                                        class="field-control">
                                </div>
                            </div>
                        </template>
                    @endif

                    <button type="submit"
                        class="w-full rounded-lg bg-[#0d4a36] px-4 py-2 text-sm font-bold text-white hover:bg-[#176346] disabled:opacity-50 disabled:cursor-not-allowed"
                        {{ $pendaftaran->status_kelulusan !== 'Lulus' ? 'disabled' : '' }}>
                        Update Daftar Ulang
                    </button>
                </div>
            </form>
        </div>

        {{-- Hapus — hanya untuk Super Admin --}}
        @if (auth()->user()->isSuperAdmin())
            <div class="rounded-2xl border border-[#f2c1ae] bg-[#fff8f5] p-5">
                <h3 class="font-bold text-[#963d21] mb-2">Zona Berbahaya</h3>
                <p class="text-xs text-[#963d21] mb-3">Hapus data pendaftaran ini secara permanen.</p>
                <button type="button"
                        @click="window.dispatchEvent(new CustomEvent('buka-hapus-modal', {
                            detail: {
                                action: '{{ route('admin.pendaftaran.destroy', $pendaftaran) }}',
                                title: 'Hapus Pendaftaran?',
                                message: 'Pendaftaran dengan nomor {{ $pendaftaran->nomor_pendaftaran }} atas nama {{ addslashes($pendaftaran->nama_lengkap) }} akan dihapus permanen beserta seluruh berkas dan data terkait.'
                            }
                        }))"
                        class="w-full rounded-lg border border-[#963d21] px-4 py-2 text-sm font-bold text-[#963d21] hover:bg-[#963d21] hover:text-white transition">
                    Hapus Pendaftaran
                </button>
            </div>
        @endif

    </div>
</div>

{{-- ============================================ --}}
{{-- MODAL KONFIRMASI HAPUS UNIVERSAL --}}
{{-- ============================================ --}}
<div x-data="{
        hapusModal: false,
        hapusAction: '',
        hapusTitle: '',
        hapusMessage: ''
    }"
    x-init="
        window.addEventListener('buka-hapus-modal', (e) => {
            hapusAction = e.detail.action;
            hapusTitle = e.detail.title;
            hapusMessage = e.detail.message;
            hapusModal = true;
        });
    "
    x-show="hapusModal"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    class="fixed inset-0 z-[100] flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">

    <div @click.away="hapusModal = false"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="scale-95 opacity-0"
         x-transition:enter-end="scale-100 opacity-100"
         class="w-full max-w-md rounded-2xl bg-white shadow-2xl overflow-hidden border border-[#e1e9da]">

        {{-- Header Merah --}}
        <div class="bg-[#fff0ea] px-6 py-5 flex items-start gap-3 border-b border-[#f2c1ae]">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#963d21]">
                <i data-lucide="trash-2" class="h-5 w-5 text-white"></i>
            </div>
            <div class="min-w-0">
                <h4 class="display-font text-lg font-bold text-[#963d21]" x-text="hapusTitle"></h4>
                <p class="mt-1 text-xs text-[#963d21]/80">Tindakan ini tidak dapat dibatalkan</p>
            </div>
        </div>

        {{-- Body --}}
        <div class="px-6 py-5">
            <p class="text-sm text-[#244535] leading-6" x-text="hapusMessage"></p>
        </div>

        {{-- Footer Tombol --}}
        <div class="px-6 py-4 bg-[#f8faf5] border-t border-[#e1e9da] flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
            <button type="button" @click="hapusModal = false"
                    class="inline-flex justify-center items-center rounded-lg border border-[#d6dccf] bg-white px-5 py-2.5 text-sm font-semibold text-[#617064] hover:bg-[#f4f8ee] transition">
                Batal
            </button>
            <form :action="hapusAction" method="POST" class="inline">
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="w-full sm:w-auto inline-flex justify-center items-center gap-2 rounded-lg bg-[#963d21] px-5 py-2.5 text-sm font-bold text-white hover:bg-[#7a2f18] transition shadow-md">
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                    Ya, Hapus Permanen
                </button>
            </form>
        </div>
    </div>
</div>

@endsection