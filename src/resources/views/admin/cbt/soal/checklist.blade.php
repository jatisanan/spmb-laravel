@extends('layouts.admin')

@section('title', 'Kelola Soal Checklist — ' . $paket->judul)
@section('page-title', $paket->judul)
@section('page-subtitle', 'Jenjang ' . $paket->jenjang->nama . ' • Tipe Soal: Checklist (Rekap & Grafik)')

@section('content')
<div x-data="{
    jumlahItem: 3,
    items: ['', '', ''],
    modalEditSoal: false,
    editUrl: '',
    editId: null,
    editPertanyaan: '',
    editJumlahItem: 3,
    editItems: ['', '', ''],
    editGambar: null,
    syncItems(targetArr, count) {
        const n = Math.max(1, Math.min(20, parseInt(count || 1, 10)));
        while (targetArr.length < n) targetArr.push('');
        if (targetArr.length > n) targetArr.splice(n);
    },
    bukaEditSoal(soal, url) {
        this.editId = soal.id;
        this.editPertanyaan = soal.pertanyaan || '';
        this.editGambar = soal.gambar || null;
        let parsed = soal.items_json || [];
        if (typeof parsed === 'string') {
            try { parsed = JSON.parse(parsed); } catch (e) { parsed = []; }
        }
        const labels = Array.isArray(parsed)
            ? parsed.map(i => (typeof i === 'object' && i !== null) ? (i.label || '') : String(i || ''))
            : [];
        this.editJumlahItem = Math.max(1, labels.length || 2);
        this.editItems = labels.length > 0 ? [...labels] : ['', ''];
        this.syncItems(this.editItems, this.editJumlahItem);
        this.editUrl = url;
        this.modalEditSoal = true;
    }
}" class="space-y-6">

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.cbt.index') }}"
           class="inline-flex items-center gap-2 rounded-xl border border-[#d6dccf] bg-white px-4 py-2 text-xs font-bold text-[#0d4a36] hover:bg-[#f4f8ee]">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke Daftar Paket
        </a>
        <span class="rounded-xl bg-[#0d4a36] px-3.5 py-2 text-xs font-bold text-white">
            Total Soal Checklist: <span class="text-[#d8ae45]">{{ $paket->soals->count() }}</span>
        </span>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-300 bg-rose-50 px-4 py-3 text-xs text-rose-800 space-y-1">
            @foreach ($errors->all() as $err)
                <p>• {{ $err }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- FORM TAMBAH --}}
        <div class="lg:col-span-5 rounded-2xl border border-[#dce6d3] bg-white p-5 shadow-sm lg:sticky lg:top-24">
            <div class="border-b border-[#edf0e9] pb-3 mb-4 flex items-center justify-between">
                <h2 class="display-font text-base font-bold text-[#0d4a36]">Tambah Butir Checklist</h2>
                <span class="rounded-full bg-teal-100 px-2.5 py-0.5 text-[11px] font-bold text-teal-800">Tanpa Skor</span>
            </div>

            <form method="POST" action="{{ route('admin.cbt.soal.checklist.store', $paket) }}" enctype="multipart/form-data" class="space-y-3.5">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-[#315440] mb-1">Pernyataan / Instruksi *</label>
                    <textarea name="pertanyaan" rows="3" required placeholder="Contoh: Pilih fasilitas atau kegiatan yang Anda minati..." class="field-control text-sm">{{ old('pertanyaan') }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#315440] mb-1">Jumlah Item Ceklis Ditampilkan *</label>
                    <select name="jumlah_item" x-model="jumlahItem" @change="syncItems(items, jumlahItem)" class="field-control text-sm font-bold">
                        @for ($i = 1; $i <= 10; $i++)
                            <option value="{{ $i }}">{{ $i }} Item Ceklis</option>
                        @endfor
                    </select>
                </div>

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-[#315440]">Teks Item Ceklis *</label>
                    <template x-for="(val, idx) in items" :key="idx">
                        <div class="flex items-center gap-2">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#0d4a36] text-xs font-bold text-white" x-text="idx + 1"></span>
                            <input type="text"
                                   :name="'items[' + idx + ']'"
                                   x-model="items[idx]"
                                   :placeholder="'Item ceklis ke-' + (idx + 1)"
                                   required
                                   class="field-control text-sm py-1.5">
                        </div>
                    </template>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#315440] mb-1">Gambar Pendukung (Opsional, Maks 2MB)</label>
                    <input type="file" name="gambar" accept="image/*" class="block w-full text-xs text-[#365143]">
                </div>

                <button type="submit" class="w-full rounded-xl bg-[#0d4a36] py-2.5 text-sm font-bold text-white hover:bg-[#073528] transition flex items-center justify-center gap-2">
                    <i data-lucide="plus" class="h-4 w-4 text-[#d8ae45]"></i> Simpan Butir Checklist
                </button>
            </form>
        </div>

        {{-- DAFTAR SOAL --}}
        <div class="lg:col-span-7 space-y-4">
            @forelse ($paket->soals as $idx => $soal)
                @php
                    $listItem = is_array($soal->items_json) ? $soal->items_json : (json_decode($soal->items_json, true) ?? []);
                @endphp
                <div class="rounded-2xl border border-[#dce6d3] bg-white p-5 shadow-sm space-y-3">
                    <div class="flex items-start justify-between gap-3 border-b border-[#edf0e9] pb-3">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-[#0d4a36] text-xs font-bold text-white">{{ $idx + 1 }}</span>
                            <span class="rounded-full bg-teal-100 px-2.5 py-0.5 text-[11px] font-bold text-teal-800">
                                {{ count($listItem) }} Item Ceklis
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button"
                                    @click='bukaEditSoal(@json($soal), "{{ route('admin.cbt.soal.checklist.update', $soal) }}")'
                                    class="rounded-lg border border-[#d6dccf] px-2.5 py-1 text-xs font-semibold text-[#365143] hover:bg-[#f4f8ee]">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('admin.cbt.soal.checklist.destroy', $soal) }}" onsubmit="return confirm('Hapus butir checklist ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded-lg border border-[#f2c1ae] px-2.5 py-1 text-xs font-semibold text-[#963d21] hover:bg-[#fff0ea]">Hapus</button>
                            </form>
                        </div>
                    </div>

                    <div class="text-sm text-[#193128] whitespace-pre-line leading-relaxed">{{ $soal->pertanyaan }}</div>

                    @if ($soal->gambar)
                        <div>
                            <img src="{{ asset('storage/' . $soal->gambar) }}" alt="Gambar Checklist" class="max-h-48 rounded-xl border border-[#dce6d3]">
                        </div>
                    @endif

                    <ul class="space-y-1.5 pt-1">
                        @foreach ($listItem as $iKe => $it)
                            <li class="flex items-center gap-2.5 rounded-lg border border-[#edf0e9] bg-[#fbfdf9] px-3 py-2 text-xs text-[#193128]">
                                <span class="h-4 w-4 rounded border border-[#9fb09c] bg-white inline-block shrink-0"></span>
                                <span class="font-bold text-[#0d4a36]">{{ $iKe + 1 }}.</span>
                                <span>{{ is_array($it) ? ($it['label'] ?? '') : $it }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-[#c5d4b8] bg-white p-10 text-center">
                    <p class="font-bold text-[#0d4a36]">Belum ada butir checklist di paket ini</p>
                    <p class="text-xs text-[#617064] mt-1">Gunakan form di sebelah kiri untuk menambahkan butir soal.</p>
                </div>
            @endforelse
        </div>
    </div>

    {{-- MODAL EDIT --}}
    <template x-teleport="body">
        <div x-show="modalEditSoal" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 backdrop-blur-[1px] p-4 overflow-y-auto">
            <div @click.away="modalEditSoal = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl border border-[#dce6d3] my-8 max-h-[90vh] overflow-y-auto">
                <div class="flex items-center justify-between border-b border-[#edf0e9] pb-3 mb-4">
                    <h3 class="display-font text-lg font-bold text-[#0d4a36]">Edit Butir Checklist</h3>
                    <button type="button" @click="modalEditSoal = false" class="p-1 text-gray-400 hover:text-gray-700"><i data-lucide="x" class="h-5 w-5"></i></button>
                </div>

                <form method="POST" :action="editUrl" enctype="multipart/form-data" class="space-y-3.5">
                    @csrf
                    @method('PATCH')

                    <div>
                        <label class="block text-xs font-bold text-[#315440] mb-1">Pernyataan / Instruksi *</label>
                        <textarea name="pertanyaan" rows="3" x-model="editPertanyaan" required class="field-control text-sm"></textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#315440] mb-1">Jumlah Item Ceklis *</label>
                        <select name="jumlah_item" x-model="editJumlahItem" @change="syncItems(editItems, editJumlahItem)" class="field-control text-sm font-bold">
                            @for ($i = 1; $i <= 10; $i++)
                                <option value="{{ $i }}">{{ $i }} Item Ceklis</option>
                            @endfor
                        </select>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-bold text-[#315440]">Teks Item Ceklis *</label>
                        <template x-for="(val, idx) in editItems" :key="idx">
                            <div class="flex items-center gap-2">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-[#0d4a36] text-xs font-bold text-white" x-text="idx + 1"></span>
                                <input type="text"
                                       :name="'items[' + idx + ']'"
                                       x-model="editItems[idx]"
                                       required
                                       class="field-control text-sm py-1.5">
                            </div>
                        </template>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-[#315440] mb-1">Ganti Gambar (Opsional)</label>
                        <input type="file" name="gambar" accept="image/*" class="block w-full text-xs text-[#365143]">
                        <template x-if="editGambar">
                            <label class="mt-1.5 inline-flex items-center gap-2 text-xs text-[#963d21] cursor-pointer">
                                <input type="checkbox" name="hapus_gambar" value="1">
                                Hapus gambar saat ini
                            </label>
                        </template>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-[#edf0e9]">
                        <button type="button" @click="modalEditSoal = false" class="rounded-lg border border-[#d6dccf] px-4 py-2 text-xs font-bold text-[#365143]">Batal</button>
                        <button type="submit" class="rounded-lg bg-[#0d4a36] px-4 py-2 text-xs font-bold text-white hover:bg-[#073528]">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
@endsection