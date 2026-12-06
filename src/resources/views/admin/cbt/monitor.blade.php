@extends('layouts.admin')

@section('title', 'Live Monitor Ujian CBT')
@section('page-title', 'Live Monitor & Kontrol Ujian CBT')
@section('page-subtitle', 'Pantau peserta ujian secara ringkas, padat, dan real-time')

@section('content')
<div x-data="cbtMonitorTable()" x-init="init()" class="space-y-4">

    {{-- HEADER KONTROL & AKSI MASSAL --}}
    <div class="rounded-2xl border border-[#dce6d3] bg-white p-4 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#0d4a36] text-[#d8ae45]">
                <i data-lucide="monitor" class="h-4 w-4"></i>
                <span x-show="autoRefresh" class="absolute -top-1 -right-1 flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                </span>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="display-font text-sm sm:text-base font-bold text-[#0d4a36]">Monitoring Live Peserta Ujian</h2>
                    <span class="rounded-full bg-[#e8f4df] px-2 py-0.5 text-[11px] font-extrabold text-[#175b31]">
                        Total: <span x-text="totalPeserta">0</span> Siswa
                    </span>
                </div>
                <p class="text-[11px] text-[#617064]">
                    Sinkronisasi otomatis setiap 5 detik • Terakhir diperbarui: <span class="font-mono text-[#0d4a36]" x-text="lastUpdate">--:--:--</span>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="modalMassal = true" class="inline-flex items-center gap-1.5 rounded-xl bg-[#5d9f3f] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#4c8632] transition shadow-sm">
                <i data-lucide="zap" class="h-3 w-3 text-[#e9d28b]"></i> Buka Ujian Serentak (Massal)
            </button>

            <button type="button"
                    @click="openModalTerpilih()"
                    :disabled="selectedCount === 0"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#0d4a36] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#176346] disabled:opacity-40 disabled:cursor-not-allowed transition shadow-sm">
                <i data-lucide="play" class="h-3 w-3 text-[#e9d28b]"></i>
                Mulai Terpilih <span x-show="selectedCount > 0" x-text="'(' + selectedCount + ')'"></span>
            </button>

            <button type="button" @click="autoRefresh = !autoRefresh" class="inline-flex items-center gap-1.5 rounded-xl border px-2.5 py-1.5 text-xs font-bold transition" :class="autoRefresh ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-[#d6dccf] bg-white text-[#617064]'">
                <span class="h-2 w-2 rounded-full" :class="autoRefresh ? 'bg-emerald-600' : 'bg-gray-400'"></span>
                <span x-text="autoRefresh ? 'Auto: ON' : 'Auto: OFF'"></span>
            </button>

            <button type="button" @click="fetchData()" :disabled="loading" class="inline-flex items-center gap-1.5 rounded-xl bg-[#0d4a36] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#176346] disabled:opacity-50 transition">
                <i data-lucide="refresh-cw" class="h-3 w-3" :class="loading ? 'animate-spin' : ''"></i>
                <span x-text="loading ? 'Memuat...' : 'Refresh'"></span>
            </button>
        </div>
    </div>

    {{-- FILTER PENCARIAN & JENJANG --}}
    <div class="rounded-2xl border border-[#e1e9da] bg-white p-3.5 shadow-sm">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="mb-1 block text-[11px] font-bold text-[#244535]">Cari Nama / No. Pendaftaran</label>
                <input type="search" x-model.debounce.400ms="filterQ" @input="fetchData()" placeholder="Ketik nama santri..." class="field-control text-xs py-1.5">
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-bold text-[#244535]">Filter Jenjang</label>
                <select x-model="filterJenjang" @change="fetchData()" class="field-control text-xs py-1.5">
                    <option value="">Semua Jenjang</option>
                    @foreach ($jenjangs as $j)
                        <option value="{{ $j->id }}">{{ $j->nama }}</option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Status Ujian (Dilengkapi Badge Count dengan x-text) --}}
            <div>
                <label class="mb-1 block text-[11px] font-bold text-[#244535]">Filter Status Ujian</label>
                <select x-model="filterStatus" @change="fetchData()" class="field-control text-xs py-1.5">
                    <option value="" x-text="'Semua Status (' + totalPeserta + ')'"></option>
                    <option value="Terjadwal" x-text="'Terjadwal (' + countTerjadwal + ')'"></option>
                    <option value="Ujian Dibuka" x-text="'Ujian Dibuka (' + countDibuka + ')'"></option>
                </select>
            </div>

            {{-- Pilih Semua --}}
            <div class="flex items-end">
                <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-[#244535] pb-1.5">
                    <input type="checkbox"
                        :checked="allEligibleSelected"
                        @change="toggleSelectAll()"
                        :disabled="eligibleIds.length === 0"
                        class="h-4 w-4 rounded border-[#d6dccf] text-[#0d4a36] focus:ring-[#0d4a36] disabled:opacity-40 cursor-pointer">
                    Pilih Semua (<span x-text="eligibleIds.length"></span>)
                </label>
            </div>
        </div>
    </div>

    {{-- CONTAINER CARD FULL-WIDTH & SLIM REAL-TIME --}}
    <div class="w-full space-y-2.5">
        {{-- Jika Kosong --}}
        <template x-if="pesertas.length === 0 && !loading">
            <div class="rounded-xl border border-dashed border-[#d6dccf] bg-white p-6 text-center">
                <i data-lucide="users" class="mx-auto h-7 w-7 text-[#d6dccf] mb-1"></i>
                <p class="text-xs font-semibold text-[#617064]">Tidak ada peserta dengan status Terjadwal atau Ujian Dibuka.</p>
            </div>
        </template>

        {{-- Daftar Card Slim Full-Width yang Auto-Update --}}
        <template x-for="item in pesertas" :key="item.id">
            <div class="rounded-xl border border-[#dce6d3] bg-white shadow-2xs overflow-hidden transition hover:shadow-xs flex flex-col sm:flex-row items-center justify-between p-3 gap-3 w-full"
                 :class="selectedIds.includes(String(item.id)) ? 'ring-2 ring-[#5d9f3f] bg-[#f4f8ee]/30' : ''">

                {{-- CHECKBOX --}}
                <div class="flex items-center justify-center px-1 shrink-0">
                    <template x-if="item.status_ujian === 'Terjadwal'">
                        <input type="checkbox"
                               :value="item.id"
                               :checked="selectedIds.includes(String(item.id))"
                               @change="toggleSelect(item.id)"
                               class="h-4 w-4 rounded border-[#d6dccf] text-[#0d4a36] focus:ring-[#0d4a36] cursor-pointer">
                    </template>
                    <template x-if="item.status_ujian !== 'Terjadwal'">
                        <span class="h-4 w-4 block"></span>
                    </template>
                </div>

                {{-- Bagian Kiri: Identitas & Status --}}
                <div class="sm:w-72 border-b sm:border-b-0 sm:border-r border-[#f0f4ec] flex flex-col justify-between w-full pb-2 sm:pb-0 sm:pr-3" :class="item.status_ujian === 'Ujian Dibuka' ? 'bg-[#f4f8ee]/40' : 'bg-white'">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <span class="inline-block rounded bg-[#eef5e9] px-2 py-0.5 text-[9px] font-bold uppercase tracking-wide text-[#0d4a36]" x-text="item.jenjang"></span>
                        <span class="status-chip px-2 py-0.5 text-[10px] font-extrabold rounded-md shrink-0" :class="item.badge_class" x-text="item.status_ujian"></span>
                    </div>
                    <h3 class="font-bold text-[#0d4a36] text-xs leading-tight truncate" x-text="item.nama"></h3>
                    <p class="font-mono text-[10px] text-[#617064]" x-text="item.nomor_pendaftaran"></p>

                    <div class="mt-1.5 pt-1.5 border-t border-[#edf1ec] flex items-center justify-between text-[10px] text-[#617064]">
                        <span>Terjawab:</span>
                        <strong class="font-mono text-[#0d4a36]" x-text="item.terjawab + '/' + item.total_soal"></strong>
                    </div>
                </div>

                {{-- Bagian Tengah: Kolom Paket Soal Real-Time --}}
                <div class="sm:flex-1 w-full flex items-center gap-2 overflow-x-auto py-0.5 px-0 sm:px-2">
                    <div class="flex flex-wrap items-center gap-2 w-full">
                        <template x-for="tahap in item.tahap_list" :key="tahap.judul_paket">
                            <div class="rounded-lg border px-2.5 py-1.5 flex items-center justify-between gap-3 text-xs shadow-2xs min-w-[170px] flex-1 transition-all"
                                :class="{
                                    'border-emerald-300 bg-emerald-50/40': tahap.status === 'selesai',
                                    'border-purple-300 bg-purple-50/40': tahap.status === 'sedang_ujian',
                                    'border-amber-300 bg-amber-50/40': tahap.status === 'belum_mulai'
                                }">
                                <div class="min-w-0">
                                    <p class="font-bold text-[#0d4a36] text-[11px] truncate" x-text="tahap.judul_paket"></p>
                                    <p class="text-[9px] text-[#617064]" x-text="tahap.tipe_soal"></p>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="rounded px-1.5 py-0.5 text-[9px] font-bold block shadow-2xs"
                                        :class="{
                                            'bg-emerald-600 text-white': tahap.status === 'selesai',
                                            'bg-purple-600 text-white animate-pulse': tahap.status === 'sedang_ujian',
                                            'bg-amber-400 text-amber-950': tahap.status === 'belum_mulai'
                                        }"
                                        x-text="tahap.status === 'selesai' ? ('Skor: ' + (tahap.skor ?? 0)) : (tahap.status === 'sedang_ujian' ? 'Sedang Dikerjakan' : 'Belum Mulai')">
                                    </span>
                                </div>
                            </div>
                        </template>

                        <template x-if="item.tahap_list.length === 0">
                            <p class="text-[10px] text-amber-700 italic bg-amber-50 border border-amber-200 rounded-lg p-2 w-full">Belum ada paket soal yang ditugaskan.</p>
                        </template>
                    </div>
                </div>

                {{-- Bagian Kanan: Aksi Cepat --}}
                <div class="bg-white border-t sm:border-t-0 sm:border-l border-[#f0f4ec] flex sm:flex-col items-center justify-center gap-1.5 w-full sm:w-auto shrink-0 pt-2 sm:pt-0 sm:pl-3">
                    <template x-if="item.status_ujian !== 'Ujian Dibuka' && item.status_ujian !== 'Sudah Ujian'">
                        <a :href="item.url_buka_satuan" class="inline-flex items-center justify-center rounded-lg bg-[#5d9f3f] px-3 py-1 text-[11px] font-bold text-white hover:bg-[#4c8632] transition">
                            Buka Ujian
                        </a>
                    </template>

                    <a :href="item.url_detail" class="w-full inline-flex items-center justify-center rounded-lg border border-[#d6dccf] bg-white px-3 py-1 text-[11px] font-bold text-[#0d4a36] hover:bg-[#f4f8ee] transition">
                        Rincian Nilai
                    </a>
                </div>

            </div>
        </template>
    </div>

    {{-- MODAL MASSAL --}}
    <template x-teleport="body">
        <div x-show="modalMassal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 backdrop-blur-[1px] p-4">
            <div @click.away="modalMassal = false" class="w-full max-w-md rounded-2xl bg-white shadow-2xl border border-[#dce6d3] overflow-hidden">
                <div class="bg-[#0d4a36] px-6 py-5 text-white text-center">
                    <h3 class="display-font text-lg font-bold">Buka Ujian Serentak (Massal)?</h3>
                </div>
                <div class="p-6 space-y-4">
                    <form method="POST" action="{{ route('admin.cbt.monitor.buka-massal') }}" class="flex flex-col gap-3 pt-2">
                        @csrf
                        <input type="hidden" name="jenjang_id" x-model="filterJenjang">
                        <p class="text-xs text-[#365143]">Mengubah seluruh peserta berstatus Terjadwal menjadi Ujian Dibuka.</p>
                        <div class="flex gap-2.5 pt-1">
                            <button type="button" @click="modalMassal = false" class="flex-1 rounded-xl border border-[#d6dccf] px-4 py-2.5 text-xs font-bold text-[#365143]">Batal</button>
                            <button type="submit" class="flex-1 rounded-xl bg-[#5d9f3f] px-4 py-2.5 text-xs font-bold text-white">Ya, Buka</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </template>

    {{-- MODAL MULAI TERPILIH --}}
    <template x-teleport="body">
        <div x-show="modalTerpilih" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 backdrop-blur-[1px] p-4">
            <div @click.away="modalTerpilih = false" class="w-full max-w-md rounded-2xl bg-white shadow-2xl border border-[#dce6d3] overflow-hidden">
                <div class="bg-[#0d4a36] px-6 py-5 text-white text-center">
                    <h3 class="display-font text-lg font-bold">Mulai Ujian untuk Peserta Terpilih?</h3>
                </div>
                <div class="p-6 space-y-4">
                    <form method="POST" action="{{ route('admin.cbt.monitor.buka-terpilih') }}" class="flex flex-col gap-3 pt-2">
                        @csrf
                        <template x-for="id in selectedIds" :key="id">
                            <input type="hidden" name="pendaftaran_ids[]" :value="id">
                        </template>

                        <p class="text-xs text-[#365143]">
                            Akan membuka ujian untuk
                            <strong class="text-[#0d4a36]" x-text="selectedCount"></strong>
                            peserta terpilih (status <em>Terjadwal</em> → <em>Ujian Dibuka</em>).
                        </p>
                        <p class="text-[11px] text-[#963d21] bg-[#fff0ea] border border-[#f2c1ae] rounded-lg p-2">
                            Peserta yang sudah <em>Ujian Dibuka</em> atau <em>Sudah Ujian</em> tidak akan terpengaruh. Peserta yang belum terverifikasi / pembayaran belum OK juga akan dilewati otomatis.
                        </p>

                        <div class="flex gap-2.5 pt-1">
                            <button type="button" @click="modalTerpilih = false" class="flex-1 rounded-xl border border-[#d6dccf] px-4 py-2.5 text-xs font-bold text-[#365143]">Batal</button>
                            <button type="submit" class="flex-1 rounded-xl bg-[#0d4a36] px-4 py-2.5 text-xs font-bold text-white hover:bg-[#176346]">
                                Ya, Mulai (<span x-text="selectedCount"></span>)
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
        
        // State baru untuk count global dari backend
        countGlobalTerjadwal: 0,
        countGlobalDibuka: 0,

        lastUpdate: '--:--:--',
        loading: false,
        autoRefresh: true,
        filterQ: '',
        filterJenjang: '',
        filterStatus: '', 
        modalMassal: false,
        selectedIds: [],
        modalTerpilih: false,

        get selectedCount() {
            return this.selectedIds.length;
        },
        
        // Gunakan variabel global untuk dropdown
        get countTerjadwal() {
            return this.countGlobalTerjadwal;
        },
        get countDibuka() {
            return this.countGlobalDibuka;
        },

        get eligibleIds() {
            return this.pesertas
                .filter(p => p.status_ujian === 'Terjadwal')
                .map(p => String(p.id));
        },
        get allEligibleSelected() {
            if (this.eligibleIds.length === 0) return false;
            return this.eligibleIds.every(id => this.selectedIds.includes(id));
        },

        toggleSelectAll() {
            if (this.allEligibleSelected) {
                this.selectedIds = [];
            } else {
                this.selectedIds = [...this.eligibleIds];
            }
        },
        toggleSelect(id) {
            id = String(id);
            const idx = this.selectedIds.indexOf(id);
            if (idx > -1) {
                this.selectedIds.splice(idx, 1);
            } else {
                this.selectedIds.push(id);
            }
        },
        openModalTerpilih() {
            if (this.selectedCount === 0) return;
            this.modalTerpilih = true;
        },
        init() {
            this.fetchData();
            setInterval(() => {
                if (this.autoRefresh && !this.modalMassal && !this.modalTerpilih) {
                    this.fetchData();
                }
            }, 5000);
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
                this.totalPeserta = json.global_total || 0; // Total keseluruhan global
                
                // Simpan count global ke state Alpine
                this.countGlobalTerjadwal = json.global_terjadwal || 0;
                this.countGlobalDibuka = json.global_dibuka || 0;

                this.lastUpdate = json.timestamp || '--:--:--';

                const eligible = this.eligibleIds;
                this.selectedIds = this.selectedIds.filter(id => eligible.includes(id));

                if (window.lucide) {
                    setTimeout(() => lucide.createIcons(), 50);
                }
            } catch (e) {
                console.error('Gagal memuat monitor:', e);
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endsection