@extends('layouts.admin')

@section('title', 'Live Monitor Ujian CBT')
@section('page-title', 'Live Monitor & Kontrol Ujian CBT')
@section('page-subtitle', 'Pantau seluruh peserta ujian dalam bentuk tabel ringkas dan kelola akses secara massal atau satuan')

@section('content')
<div x-data="cbtMonitorTable()" x-init="init()" class="space-y-5">

    {{-- HEADER KONTROL & AKSI MASSAL --}}
    <div class="rounded-2xl border border-[#dce6d3] bg-white p-4 sm:p-5 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3.5">
            <div class="relative flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#0d4a36] text-[#d8ae45]">
                <i data-lucide="monitor" class="h-5 w-5"></i>
                <span x-show="autoRefresh" class="absolute -top-1 -right-1 flex h-3 w-3">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-3 w-3 bg-emerald-500"></span>
                </span>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="display-font text-base sm:text-lg font-bold text-[#0d4a36]">Monitoring Peserta Ujian</h2>
                    <span class="rounded-full bg-[#e8f4df] px-2.5 py-0.5 text-xs font-extrabold text-[#175b31]">
                        Total: <span x-text="totalPeserta">0</span> Siswa
                    </span>
                </div>
                <p class="text-xs text-[#617064] mt-0.5">
                    Sinkronisasi otomatis aktif setiap 10 detik • Terakhir diperbarui: <span class="font-mono text-[#0d4a36]" x-text="lastUpdate">--:--:--</span>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            {{-- TOMBOL BUKA UJIAN SERENTAK (MASSAL) --}}
            <button type="button" @click="modalMassal = true" class="inline-flex items-center gap-1.5 rounded-xl bg-[#5d9f3f] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#4c8632] transition shadow-sm" title="Buka akses ujian massal">
                <i data-lucide="zap" class="h-3.5 w-3.5 text-[#e9d28b]"></i> Buka Ujian Serentak (Massal)
            </button>

            <button type="button"
                    @click="autoRefresh = !autoRefresh"
                    class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-2 text-xs font-bold transition"
                    :class="autoRefresh ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-[#d6dccf] bg-white text-[#617064]'">
                <span class="h-2 w-2 rounded-full" :class="autoRefresh ? 'bg-emerald-600' : 'bg-gray-400'"></span>
                <span x-text="autoRefresh ? 'Auto: ON' : 'Auto: OFF'"></span>
            </button>

            <button type="button"
                    @click="fetchData()"
                    :disabled="loading"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#0d4a36] px-3.5 py-2 text-xs font-bold text-white hover:bg-[#176346] disabled:opacity-50 transition">
                <i data-lucide="refresh-cw" class="h-3.5 w-3.5" :class="loading ? 'animate-spin' : ''"></i>
                <span x-text="loading ? 'Memuat...' : 'Refresh'"></span>
            </button>
        </div>
    </div>

    {{-- FILTER TABEL --}}
    <div class="rounded-2xl border border-[#e1e9da] bg-white p-4 shadow-sm">
        <div class="grid gap-3 sm:grid-cols-3">
            <div>
                <label class="mb-1 block text-xs font-bold text-[#244535]">Cari Nama / No. Pendaftaran</label>
                <input type="search" x-model.debounce.400ms="filterQ" @input="fetchData()" placeholder="Ketik nama santri..." class="field-control text-sm py-2">
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-[#244535]">Filter Jenjang</label>
                <select x-model="filterJenjang" @change="fetchData()" class="field-control text-sm py-2">
                    <option value="">Semua Jenjang</option>
                    @foreach ($jenjangs as $j)
                        <option value="{{ $j->id }}">{{ $j->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-bold text-[#244535]">Status Ujian</label>
                <select x-model="filterStatus" @change="fetchData()" class="field-control text-sm py-2">
                    <option value="">Semua Status</option>
                    <option value="Ujian Dibuka">Ujian Dibuka (Hijau)</option>
                    <option value="Terjadwal">Terjadwal</option>
                    <option value="Sudah Ujian">Sudah Ujian (Selesai)</option>
                </select>
            </div>
        </div>
    </div>

    {{-- TABEL RINGKAS PESERTA --}}
    <div class="rounded-2xl border border-[#dce6d3] bg-white shadow-sm overflow-hidden">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="w-12 text-center">No</th>
                        <th>Santri</th>
                        <th>Jenjang</th>
                        <th>Status Ujian</th>
                        <th class="text-center">Terjawab</th>
                        <th class="text-center">Benar</th>
                        <th class="text-center">Salah</th>
                        <th class="text-center">Kosong</th>
                        <th class="text-center">Skor Akhir</th>
                        <th class="text-right">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-if="pesertas.length === 0 && !loading">
                        <tr>
                            <td colspan="10" class="py-10 text-center text-sm text-[#617064]">
                                Tidak ada data peserta ujian yang aktif atau terjadwal.
                            </td>
                        </tr>
                    </template>

                    <template x-for="(item, index) in pesertas" :key="item.id">
                        <tr :class="item.status_ujian === 'Ujian Dibuka' ? 'bg-[#f4f8ee]/60' : ''">
                            <td class="text-center font-mono text-xs text-[#617064]" x-text="index + 1"></td>
                            <td>
                                <p class="font-bold text-[#0d4a36]" x-text="item.nama"></p>
                                <p class="font-mono text-xs text-[#617064]" x-text="item.nomor_pendaftaran"></p>
                            </td>
                            <td>
                                <span class="inline-block rounded bg-[#eef5e9] px-2 py-0.5 text-[10px] font-bold uppercase text-[#0d4a36]" x-text="item.jenjang"></span>
                            </td>
                            <td>
                                <span class="status-chip mb-1 inline-block" :class="item.status_ujian === 'Ujian Dibuka' ? 'bg-emerald-100 text-emerald-800 font-extrabold ring-1 ring-emerald-300' : item.badge_class" x-text="item.status_ujian"></span>
                                
                                {{-- Badge Tahapan Paket yang Sedang/Sudah Dikerjakan --}}
                                <div class="flex flex-wrap gap-1 mt-1">
                                    <template x-for="s in item.sesis">
                                        <span class="inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-[10px] font-semibold border"
                                            :class="s.status === 'selesai' ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : 'bg-amber-50 border-amber-200 text-amber-700'">
                                            <span x-text="s.paket"></span>: 
                                            <span class="font-bold" x-text="s.status === 'selesai' ? (s.skor + '%') : 'Sedang Ujian'"></span>
                                        </span>
                                    </template>
                                </div>
                            </td>
                            <td class="text-center font-mono text-xs font-bold text-[#0d4a36]">
                                <span x-text="item.terjawab"></span>/<span x-text="item.total_soal"></span>
                            </td>
                            <td class="text-center font-mono text-xs font-bold text-emerald-700">
                                <span x-text="item.total_soal > 0 ? item.benar : '—'"></span>
                            </td>
                            <td class="text-center font-mono text-xs font-bold text-rose-700">
                                <span x-text="item.total_soal > 0 ? item.salah : '—'"></span>
                            </td>
                            <td class="text-center font-mono text-xs font-bold text-gray-500">
                                <span x-text="item.total_soal > 0 ? item.kosong : '—'"></span>
                            </td>
                            <td class="text-center font-bold text-[#0d4a36]" x-text="item.skor"></td>
                            <td class="text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <template x-if="item.status_ujian !== 'Ujian Dibuka' && item.status_ujian !== 'Sudah Ujian'">
                                        <form method="POST" :action="item.url_buka_satuan">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-[#5d9f3f] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#4c8632]">
                                                Buka Ujian
                                            </button>
                                        </form>
                                    </template>

                                    <template x-if="item.url_detail">
                                        <a :href="item.url_detail" class="inline-flex items-center gap-1 rounded-lg border border-[#d6dccf] bg-white px-3 py-1.5 text-xs font-bold text-[#0d4a36] hover:bg-[#f4f8ee]">
                                            Rincian
                                        </a>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- MODAL KONFIRMASI BUKA UJIAN MASSAL --}}
    <template x-teleport="body">
        <div x-show="modalMassal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 backdrop-blur-[1px] p-4">
            <div @click.away="modalMassal = false" class="w-full max-w-md rounded-2xl bg-white shadow-2xl border border-[#dce6d3] overflow-hidden">
                <div class="bg-[#0d4a36] px-6 py-5 text-white text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-white/15 border border-white/25 mb-2.5">
                        <i data-lucide="zap" class="h-6 w-6 text-[#ffd89b]"></i>
                    </div>
                    <span class="inline-block rounded-full bg-black/25 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-widest text-[#ffd89b] mb-1">
                        Kontrol Pengawas
                    </span>
                    <h3 class="display-font text-lg font-bold">Buka Ujian Serentak (Massal)?</h3>
                </div>
                <div class="p-6 space-y-4">
                    <form method="POST" action="{{ route('admin.cbt.monitor.buka-massal') }}" class="flex flex-col gap-3 pt-2">
                        @csrf
                        <input type="hidden" name="jenjang_id" x-model="filterJenjang">

                        <p class="text-xs text-[#365143] leading-5">
                            Sistem akan mengubah status ujian seluruh peserta berstatus <strong>Terjadwal</strong><span x-show="filterJenjang"> pada jenjang yang dipilih</span> menjadi <strong>Ujian Dibuka</strong>.
                        </p>

                        <div class="flex gap-2.5 pt-1">
                            <button type="button" @click="modalMassal = false" class="flex-1 rounded-xl border border-[#d6dccf] px-4 py-2.5 text-xs font-bold text-[#365143] hover:bg-[#f4f8ee] transition">
                                Batal
                            </button>
                            <button type="submit" class="flex-1 inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#5d9f3f] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#4c8632] transition shadow-md">
                                <i data-lucide="zap" class="h-3.5 w-3.5"></i>
                                Ya, Buka Sekarang
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </template>
</div>

<script>
function cbtMonitorTable() {
    return {
        pesertas: [],
        totalPeserta: 0,
        lastUpdate: '--:--:--',
        loading: false,
        autoRefresh: true,
        filterQ: '',
        filterJenjang: '',
        filterStatus: '',
        modalMassal: false,

        init() {
            this.fetchData();
            setInterval(() => {
                if (this.autoRefresh && !this.modalMassal) {
                    this.fetchData();
                }
            }, 5000); // Diubah menjadi 5000 ms (5 detik)
        },

        async fetchData() {
            this.loading = true;
            try {
                const params = new URLSearchParams({
                    q: this.filterQ,
                    jenjang_id: this.filterJenjang,
                    status_ujian: this.filterStatus,
                });
                const res = await fetch(`{{ route('admin.cbt.monitor.list-data') }}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                const json = await res.json();
                this.pesertas = json.data || [];
                this.totalPeserta = json.total || 0;
                this.lastUpdate = json.timestamp || '--:--:--';
                
                if (window.lucide) {
                    setTimeout(() => lucide.createIcons(), 50);
                }
            } catch (e) {
                console.error('Gagal memuat monitor tabel:', e);
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endsection