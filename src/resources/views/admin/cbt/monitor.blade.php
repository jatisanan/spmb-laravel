@extends('layouts.admin')

@section('title', 'Live Monitor Ujian CBT')
@section('page-title', 'Live Monitor & Kontrol Ujian')
@section('page-subtitle', 'Pantau peserta ujian (CBT Internal & Link Eksternal) secara ringkas, padat, dan real-time')

@section('content')
{{-- TOAST CONTAINER --}}
<div id="toast-container" class="fixed bottom-5 right-5 z-[9999] flex flex-col gap-2 items-end pointer-events-none"></div>

<div x-data="cbtMonitorTable()" x-init="init()" class="space-y-4">

    {{-- HEADER --}}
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
                        Total: <span x-text="totalPeserta">0</span>
                    </span>
                </div>
                <p class="text-[11px] text-[#617064]">
                    Auto-refresh 5 detik • <span class="font-mono text-[#0d4a36]" x-text="lastUpdate">--:--:--</span>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="openMassalPaketModal()" class="inline-flex items-center gap-1.5 rounded-xl bg-[#5d9f3f] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#4c8632] transition shadow-sm">
                <i data-lucide="zap" class="h-3 w-3 text-[#e9d28b]"></i> Buka Ujian Serentak
            </button>

            <button type="button" @click="openTerpilihPaketModal()" :disabled="selectedCount === 0" class="inline-flex items-center gap-1.5 rounded-xl bg-[#0d4a36] px-3 py-1.5 text-xs font-bold text-white hover:bg-[#176346] disabled:opacity-40 disabled:cursor-not-allowed transition shadow-sm">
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

    {{-- FILTER --}}
    <div class="rounded-2xl border border-[#e1e9da] bg-white p-3.5 shadow-sm">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="mb-1 block text-[11px] font-bold text-[#244535]">Cari Nama / No. Pendaftaran</label>
                <input type="search" x-model.debounce.400ms="filterQ" @input="fetchData()" placeholder="Ketik nama..." class="field-control text-xs py-1.5">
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
            <div>
                <label class="mb-1 block text-[11px] font-bold text-[#244535]">Filter Status</label>
                <select x-model="filterStatus" @change="fetchData()" class="field-control text-xs py-1.5">
                    <option value="" x-text="'Semua (' + totalPeserta + ')'"></option>
                    <option value="Terjadwal" x-text="'Terjadwal (' + countTerjadwal + ')'"></option>
                    <option value="Ujian Dibuka" x-text="'Ujian Dibuka (' + countDibuka + ')'"></option>
                </select>
            </div>
            <div class="flex items-end">
                <label class="flex items-center gap-2 cursor-pointer text-xs font-bold text-[#244535] pb-1.5">
                    <input type="checkbox" :checked="allEligibleSelected" @change="toggleSelectAll()" :disabled="eligibleIds.length === 0" class="h-4 w-4 rounded border-[#d6dccf] text-[#0d4a36] cursor-pointer">
                    Pilih Semua (<span x-text="eligibleIds.length"></span>)
                </label>
            </div>
        </div>
    </div>

    {{-- CARD LIST --}}
    <div class="w-full space-y-2.5">
        <template x-if="pesertas.length === 0 && !loading">
            <div class="rounded-xl border border-dashed border-[#d6dccf] bg-white p-6 text-center">
                <i data-lucide="users" class="mx-auto h-7 w-7 text-[#d6dccf] mb-1"></i>
                <p class="text-xs font-semibold text-[#617064]">Tidak ada peserta.</p>
            </div>
        </template>

        <template x-for="item in pesertas" :key="item.id">
            <div class="rounded-xl border border-[#dce6d3] bg-white shadow-2xs overflow-hidden flex flex-col sm:flex-row items-center justify-between p-3 gap-3 w-full"
                 :class="selectedIds.includes(String(item.id)) ? 'ring-2 ring-[#5d9f3f]' : ''">

                <div class="flex items-center justify-center px-1 shrink-0">
                    <template x-if="item.status_ujian === 'Terjadwal'">
                        <input type="checkbox" :value="item.id" :checked="selectedIds.includes(String(item.id))" @change="toggleSelect(item.id)" class="h-4 w-4 rounded border-[#d6dccf] text-[#0d4a36] cursor-pointer">
                    </template>
                    <template x-if="item.status_ujian !== 'Terjadwal'">
                        <span class="h-4 w-4 block"></span>
                    </template>
                </div>

                <div class="sm:w-72 border-b sm:border-b-0 sm:border-r border-[#f0f4ec] flex flex-col justify-between w-full pb-2 sm:pb-0 sm:pr-3">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <div class="flex items-center gap-1">
                            <span class="inline-block rounded bg-[#eef5e9] px-2 py-0.5 text-[9px] font-bold uppercase text-[#0d4a36]" x-text="item.jenjang"></span>
                            <span class="inline-block rounded px-1.5 py-0.5 text-[9px] font-bold uppercase"
                                :class="item.metode_ujian === 'cbt_internal' ? 'bg-indigo-50 text-indigo-700' : 'bg-amber-50 text-amber-800'"
                                x-text="item.metode_ujian === 'cbt_internal' ? 'CBT' : 'Link Eksternal'"></span>
                        </div>
                        <span class="status-chip px-2 py-0.5 text-[10px] font-extrabold rounded-md shrink-0" :class="item.badge_class" x-text="item.status_ujian"></span>
                    </div>
                    <h3 class="font-bold text-[#0d4a36] text-xs leading-tight truncate" x-text="item.nama"></h3>
                    <p class="font-mono text-[10px] text-[#617064]" x-text="item.nomor_pendaftaran"></p>
                    <div class="mt-1.5 pt-1.5 border-t border-[#edf1ec] flex items-center justify-between text-[10px] text-[#617064]">
                        <span>Terjawab:</span>
                        <strong class="font-mono text-[#0d4a36]" x-text="item.metode_ujian === 'cbt_internal' ? (item.terjawab + '/' + item.total_soal) : '—'"></strong>
                    </div>
                </div>

                <div class="sm:flex-1 w-full flex items-center gap-2 overflow-x-auto py-0.5 sm:px-2">
                    <template x-if="item.metode_ujian === 'link_eksternal'">
                        <div class="rounded-lg border border-sky-200 bg-sky-50/60 px-3 py-2 w-full flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <p class="font-bold text-[#1e4d75] text-[11px]">Ujian Menggunakan Link Eksternal</p>
                                <p class="text-[10px] text-[#617064] truncate max-w-md" x-text="item.link_ujian || 'Link belum diisi'"></p>
                            </div>
                            <template x-if="item.link_ujian">
                                <a :href="item.link_ujian" target="_blank" rel="noopener" class="rounded-md bg-white border border-sky-300 px-2 py-1 text-[10px] font-bold text-[#1e4d75] hover:bg-sky-100 shrink-0">
                                    Buka Link
                                </a>
                            </template>
                        </div>
                    </template>

                    <template x-if="item.metode_ujian === 'cbt_internal'">
                        <div class="flex flex-wrap items-center gap-2 w-full">
                            <template x-for="tahap in item.tahap_list" :key="tahap.judul_paket">
                                <div class="rounded-lg border px-2.5 py-1.5 flex items-center justify-between gap-3 text-xs shadow-2xs min-w-[170px] flex-1"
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
                                        <span class="rounded px-1.5 py-0.5 text-[9px] font-bold block"
                                            :class="{
                                                'bg-emerald-600 text-white': tahap.status === 'selesai',
                                                'bg-purple-600 text-white animate-pulse': tahap.status === 'sedang_ujian',
                                                'bg-amber-400 text-amber-950': tahap.status === 'belum_mulai'
                                            }"
                                            x-text="tahap.status === 'selesai' ? ('Skor: ' + (tahap.skor ?? 0)) : (tahap.status === 'sedang_ujian' ? 'Sedang' : 'Belum Mulai')">
                                        </span>
                                    </div>
                                </div>
                            </template>
                            <template x-if="item.tahap_list.length === 0">
                                <p class="text-[10px] text-amber-700 italic bg-amber-50 border border-amber-200 rounded-lg p-2 w-full">Belum ada paket soal CBT.</p>
                            </template>
                        </div>
                    </template>
                </div>

                <div class="bg-white border-t sm:border-t-0 sm:border-l border-[#f0f4ec] flex sm:flex-col items-center justify-center gap-1.5 w-full sm:w-auto shrink-0 pt-2 sm:pt-0 sm:pl-3">
                    <template x-if="item.status_ujian !== 'Ujian Dibuka' && item.status_ujian !== 'Sudah Ujian'">
                        <button type="button" @click="openBukaUjianModal(item)" class="inline-flex items-center justify-center rounded-lg bg-[#5d9f3f] px-3 py-1 text-[11px] font-bold text-white hover:bg-[#4c8632] transition">
                            Buka Ujian
                        </button>
                    </template>
                    <a :href="item.url_detail" class="w-full inline-flex items-center justify-center rounded-lg border border-[#d6dccf] bg-white px-3 py-1 text-[11px] font-bold text-[#0d4a36] hover:bg-[#f4f8ee] transition">
                        Rincian Nilai
                    </a>
                </div>
            </div>
        </template>
    </div>

    {{-- MODAL BUKA SATUAN --}}
    <template x-teleport="body">
        <div x-show="modalBukaUjian" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 p-4">
            <div @click.away="modalBukaUjian = false" class="w-full max-w-md rounded-2xl bg-white shadow-2xl overflow-hidden">
                <div class="bg-[#0d4a36] px-6 py-5 text-white text-center">
                    <h3 class="display-font text-lg font-bold" x-text="bukaUjianData?.metode_ujian === 'cbt_internal' ? 'Pilih Paket Soal' : 'Buka Ujian Link Eksternal'"></h3>
                    <p class="text-xs text-[#e9d28b] mt-1" x-text="'Peserta: ' + (bukaUjianData?.nama || '')"></p>
                </div>
                <form :action="bukaUjianData?.url_buka_satuan" method="POST" class="p-6 space-y-4">
                    @csrf
                    <template x-if="bukaUjianData?.metode_ujian === 'cbt_internal'">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-[#244535]">
                                Paket Soal CBT (<span x-text="bukaUjianData?.jenjang"></span>) <span class="text-red-600">*</span>
                            </label>
                            <div class="max-h-48 overflow-y-auto space-y-2 rounded-xl border border-[#d6dccf] bg-[#f8faf5] p-3">
                                <template x-for="paket in paketList" :key="paket.id">
                                    <label class="flex items-center gap-2 text-xs font-medium text-[#244535] cursor-pointer p-1.5 rounded hover:bg-[#eef5e9]">
                                        <input type="checkbox" name="ujian_paket_ids[]" :value="paket.id" :checked="selectedPaketIds.includes(String(paket.id))" class="rounded border-[#d6dccf] text-[#0d4a36]">
                                        <span>
                                            <span x-text="paket.judul"></span>
                                            <span class="text-[10px] text-[#617064]" x-text="'(' + paket.soals_count + ' soal • ' + paket.durasi_menit + ' mnt)'"></span>
                                        </span>
                                    </label>
                                </template>
                                <template x-if="paketList.length === 0">
                                    <p class="text-xs text-[#963d21] font-semibold">Belum ada paket soal untuk jenjang ini.</p>
                                </template>
                            </div>
                        </div>
                    </template>

                    <template x-if="bukaUjianData?.metode_ujian !== 'cbt_internal'">
                        <div class="rounded-xl border border-[#d6dccf] bg-[#f8faf5] p-3.5 text-xs text-[#244535] space-y-1">
                            <p class="font-bold">Peserta memakai metode Link Eksternal.</p>
                            <p class="text-[11px] text-[#617064] break-all" x-text="'Link: ' + (bukaUjianData?.link_ujian || '-')"></p>
                        </div>
                    </template>

                    <div class="flex gap-2.5 pt-1">
                        <button type="button" @click="modalBukaUjian = false" class="flex-1 rounded-xl border border-[#d6dccf] px-4 py-2.5 text-xs font-bold text-[#365143]">Batal</button>
                        <button type="submit"
                            class="flex-1 rounded-xl bg-[#5d9f3f] px-4 py-2.5 text-xs font-bold text-white disabled:opacity-40"
                            :disabled="bukaUjianData?.metode_ujian === 'cbt_internal' && paketList.length === 0">
                            Simpan & Buka
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- MODAL MASSAL --}}
    <template x-teleport="body">
        <div x-show="modalMassalPaket" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 p-4">
            <div @click.away="modalMassalPaket = false" class="w-full max-w-md rounded-2xl bg-white shadow-2xl overflow-hidden">
                <div class="bg-[#0d4a36] px-6 py-5 text-white text-center">
                    <h3 class="display-font text-lg font-bold">Buka Ujian Serentak</h3>
                    <p class="text-xs text-[#e9d28b] mt-1">Jenjang: <span x-text="massalJenjangNama"></span></p>
                </div>
                <form method="POST" action="{{ route('admin.cbt.monitor.buka-massal') }}" class="p-6 space-y-4">
                    @csrf
                    <input type="hidden" name="jenjang_id" :value="massalJenjangId">

                    <template x-if="massalHasCbt">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-[#244535]">Paket Soal CBT <span class="text-red-600">*</span></label>
                            <div class="max-h-48 overflow-y-auto space-y-2 rounded-xl border border-[#d6dccf] bg-[#f8faf5] p-3">
                                <template x-for="paket in massalPaketList" :key="paket.id">
                                    <label class="flex items-center gap-2 text-xs font-medium text-[#244535] cursor-pointer p-1.5 rounded hover:bg-[#eef5e9]">
                                        <input type="checkbox"
                                               name="ujian_paket_ids[]"
                                               :value="paket.id"
                                               :checked="massalSelectedPaketIds.includes(String(paket.id))"
                                               class="rounded border-[#d6dccf] text-[#0d4a36]">
                                        <span>
                                            <span x-text="paket.judul"></span>
                                            <span class="text-[10px] text-[#617064]" x-text="'(' + paket.soals_count + ' soal • ' + paket.durasi_menit + ' mnt)'"></span>
                                        </span>
                                    </label>
                                </template>
                                <template x-if="massalPaketList.length === 0">
                                    <p class="text-xs text-[#963d21] font-semibold">Belum ada paket soal untuk jenjang ini.</p>
                                </template>
                            </div>
                            <p class="mt-1 text-[10px] text-[#617064] italic">
                                Paket yang sudah dipilih peserta lain di jenjang ini akan otomatis terceklis.
                            </p>
                        </div>
                    </template>

                    <p class="text-xs text-[#365143]">Semua peserta berstatus <em>Terjadwal</em> di jenjang ini (baik CBT Internal maupun Link Eksternal) akan dibuka ujiannya.</p>
                    <div class="flex gap-2.5 pt-1">
                        <button type="button" @click="modalMassalPaket = false" class="flex-1 rounded-xl border border-[#d6dccf] px-4 py-2.5 text-xs font-bold text-[#365143]">Batal</button>
                        <button type="submit"
                            class="flex-1 rounded-xl bg-[#5d9f3f] px-4 py-2.5 text-xs font-bold text-white disabled:opacity-40"
                            :disabled="massalHasCbt && massalPaketList.length === 0">
                            Ya, Buka Massal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- MODAL TERPILIH --}}
    <template x-teleport="body">
        <div x-show="modalTerpilihPaket" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 p-4">
            <div @click.away="modalTerpilihPaket = false" class="w-full max-w-md rounded-2xl bg-white shadow-2xl overflow-hidden">
                <div class="bg-[#0d4a36] px-6 py-5 text-white text-center">
                    <h3 class="display-font text-lg font-bold">Mulai Ujian Terpilih</h3>
                    <p class="text-xs text-[#e9d28b] mt-1"><span x-text="selectedCount"></span> Peserta Dipilih</p>
                </div>
                <form method="POST" action="{{ route('admin.cbt.monitor.buka-terpilih') }}" class="p-6 space-y-4">
                    @csrf
                    <template x-for="id in selectedIds" :key="id">
                        <input type="hidden" name="pendaftaran_ids[]" :value="id">
                    </template>

                    <template x-if="terpilihHasCbt">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold text-[#244535]">Paket Soal CBT <span class="text-red-600">*</span></label>
                            <div class="max-h-48 overflow-y-auto space-y-2 rounded-xl border border-[#d6dccf] bg-[#f8faf5] p-3">
                                <template x-for="paket in terpilihPaketList" :key="paket.id">
                                    <label class="flex items-center gap-2 text-xs font-medium text-[#244535] cursor-pointer p-1.5 rounded hover:bg-[#eef5e9]">
                                        <input type="checkbox"
                                               name="ujian_paket_ids[]"
                                               :value="paket.id"
                                               :checked="terpilihSelectedPaketIds.includes(String(paket.id))"
                                               class="rounded border-[#d6dccf] text-[#0d4a36]">
                                        <span>
                                            <span x-text="paket.judul"></span>
                                            <span class="text-[10px] text-[#617064]" x-text="'(' + paket.soals_count + ' soal • ' + paket.durasi_menit + ' mnt)'"></span>
                                        </span>
                                    </label>
                                </template>
                                <template x-if="terpilihPaketList.length === 0">
                                    <p class="text-xs text-[#963d21] font-semibold">Belum ada paket soal untuk jenjang ini.</p>
                                </template>
                            </div>
                            <p class="mt-1 text-[10px] text-[#617064] italic">
                                Paket yang sudah dipilih oleh peserta terpilih pertama akan otomatis terceklis.
                            </p>
                        </div>
                    </template>

                    <div class="flex gap-2.5 pt-1">
                        <button type="button" @click="modalTerpilihPaket = false" class="flex-1 rounded-xl border border-[#d6dccf] px-4 py-2.5 text-xs font-bold text-[#365143]">Batal</button>
                        <button type="submit"
                            class="flex-1 rounded-xl bg-[#0d4a36] px-4 py-2.5 text-xs font-bold text-white disabled:opacity-40"
                            :disabled="terpilihHasCbt && terpilihPaketList.length === 0">
                            Ya, Mulai (<span x-text="selectedCount"></span>)
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

</div>

<script>
function showToast(message, type = 'warning') {
    const container = document.getElementById('toast-container');
    if (!container) return;
    const colors = {
        success: { bg: '#e8f4df', border: '#b9dca8', text: '#175b31', icon: 'check-circle' },
        error:   { bg: '#fff0ea', border: '#f2c1ae', text: '#963d21', icon: 'alert-circle' },
        warning: { bg: '#fff2ca', border: '#f0e0a8', text: '#805500', icon: 'alert-triangle' },
        info:    { bg: '#eef6ff', border: '#9dc4e8', text: '#1e4d7b', icon: 'info' },
    };
    const c = colors[type] || colors.warning;
    const toast = document.createElement('div');
    toast.className = 'pointer-events-auto rounded-xl shadow-lg px-4 py-3 flex items-start gap-3 max-w-sm transition-all duration-300';
    toast.style.background = c.bg;
    toast.style.border = `1px solid ${c.border}`;
    toast.style.color = c.text;
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(100%)';
    toast.innerHTML = `<i data-lucide="${c.icon}" class="h-5 w-5 mt-0.5 shrink-0"></i><div class="text-xs font-semibold leading-relaxed">${message}</div>`;
    container.appendChild(toast);
    if (window.lucide) lucide.createIcons();
    requestAnimationFrame(() => { toast.style.opacity = '1'; toast.style.transform = 'translateX(0)'; });
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

document.addEventListener('DOMContentLoaded', () => {
    @if(session('success'))
        showToast(@json(session('success')), 'success');
    @endif
    @if(session('error'))
        showToast(@json(session('error')), 'error');
    @endif
});

function cbtMonitorTable() {
    return {
        pesertas: [],
        totalPeserta: 0,
        countGlobalTerjadwal: 0,
        countGlobalDibuka: 0,
        lastUpdate: '--:--:--',
        loading: false,
        autoRefresh: true,
        filterQ: '',
        filterJenjang: '',
        filterStatus: '',
        selectedIds: [],

        // State modal satuan
        modalBukaUjian: false,
        bukaUjianData: null,
        paketList: [],
        selectedPaketIds: [],

        // State modal massal
        modalMassalPaket: false,
        massalHasCbt: false,
        massalPaketList: [],
        massalSelectedPaketIds: [],
        massalJenjangId: '',
        massalJenjangNama: '',

        // State modal terpilih
        modalTerpilihPaket: false,
        terpilihHasCbt: false,
        terpilihPaketList: [],
        terpilihSelectedPaketIds: [],

        paketUjianByJenjang: @json($paketUjianByJenjang ?? []),

        get selectedCount() { return this.selectedIds.length; },
        get countTerjadwal() { return this.countGlobalTerjadwal; },
        get countDibuka() { return this.countGlobalDibuka; },
        get eligibleIds() {
            return this.pesertas.filter(p => p.status_ujian === 'Terjadwal').map(p => String(p.id));
        },
        get allEligibleSelected() {
            if (this.eligibleIds.length === 0) return false;
            return this.eligibleIds.every(id => this.selectedIds.includes(id));
        },

        toggleSelectAll() {
            if (this.allEligibleSelected) this.selectedIds = [];
            else this.selectedIds = [...this.eligibleIds];
        },
        toggleSelect(id) {
            id = String(id);
            const idx = this.selectedIds.indexOf(id);
            if (idx > -1) this.selectedIds.splice(idx, 1);
            else this.selectedIds.push(id);
        },

        openBukaUjianModal(item) {
            this.bukaUjianData = item;
            this.paketList = this.paketUjianByJenjang[item.jenjang_id] || [];
            this.selectedPaketIds = (item.ujian_paket_ids || []).map(String);
            this.modalBukaUjian = true;
        },

        openMassalPaketModal() {
            if (!this.filterJenjang) {
                showToast('Pilih filter jenjang dulu sebelum membuka ujian massal.', 'warning');
                return;
            }
            this.massalJenjangId = this.filterJenjang;
            this.massalJenjangNama = document.querySelector(`select[x-model="filterJenjang"] option[value="${this.filterJenjang}"]`)?.textContent || '';
            this.massalPaketList = this.paketUjianByJenjang[this.filterJenjang] || [];

            const pesertasJenjang = this.pesertas.filter(p =>
                String(p.jenjang_id) === String(this.filterJenjang) && p.status_ujian === 'Terjadwal'
            );

            this.massalHasCbt = pesertasJenjang.some(p => (p.metode_ujian || 'link_eksternal') === 'cbt_internal');

            const paketSet = new Set();
            pesertasJenjang.forEach(p => {
                (p.ujian_paket_ids || []).forEach(id => paketSet.add(String(id)));
            });
            this.massalSelectedPaketIds = Array.from(paketSet);

            this.modalMassalPaket = true;
        },

        openTerpilihPaketModal() {
            if (this.selectedCount === 0) return;
            const terpilihList = this.pesertas.filter(p => this.selectedIds.includes(String(p.id)));
            const jenjangIds = [...new Set(terpilihList.map(p => p.jenjang_id))];
            if (jenjangIds.length > 1) {
                showToast('Peserta terpilih harus dari jenjang yang sama. Sesuaikan pilihan Anda.', 'warning');
                return;
            }

            this.terpilihHasCbt = terpilihList.some(p => (p.metode_ujian || 'link_eksternal') === 'cbt_internal');
            this.terpilihPaketList = this.paketUjianByJenjang[jenjangIds[0]] || [];

            const firstId = this.selectedIds[0];
            const firstPeserta = this.pesertas.find(p => String(p.id) === firstId);
            this.terpilihSelectedPaketIds = firstPeserta ? (firstPeserta.ujian_paket_ids || []).map(String) : [];

            this.modalTerpilihPaket = true;
        },

        init() {
            this.fetchData();
            setInterval(() => {
                if (this.autoRefresh && !this.modalBukaUjian && !this.modalMassalPaket && !this.modalTerpilihPaket) {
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
                this.totalPeserta = json.global_total || 0;
                this.countGlobalTerjadwal = json.global_terjadwal || 0;
                this.countGlobalDibuka = json.global_dibuka || 0;
                this.lastUpdate = json.timestamp || '--:--:--';
                const eligible = this.eligibleIds;
                this.selectedIds = this.selectedIds.filter(id => eligible.includes(id));
                if (window.lucide) setTimeout(() => lucide.createIcons(), 50);
            } catch (e) {
                console.error(e);
            } finally {
                this.loading = false;
            }
        }
    };
}
</script>
@endsection