@extends('layouts.admin')

@section('title', 'Kelola Soal Uraian - ' . $paket->judul)
@section('page-title', 'Kelola Soal Uraian')
@section('page-subtitle', 'Paket: ' . $paket->judul)

@section('content')
<div x-data="{
    modalEdit: false,
    editPertanyaan: '',
    editPedoman: '',
    editBobot: 10,
    editAction: '',
    bukaEdit(soal, updateUrl) {
        this.editPertanyaan = soal.pertanyaan;
        this.editPedoman = soal.pedoman_penskoran || '';
        this.editBobot = soal.bobot || 10;
        this.editAction = updateUrl;
        this.modalEdit = true;
    }
}" class="space-y-6">

    <div class="flex items-center justify-between">
        <a href="{{ route('admin.cbt.index') }}" class="inline-flex items-center gap-2 rounded-lg border border-[#d6dccf] bg-white px-4 py-2 text-sm font-semibold text-[#244535] hover:bg-[#f4f8ee]">
            <i data-lucide="arrow-left" class="h-4 w-4"></i> Kembali ke Daftar Paket
        </a>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <!-- Form Tambah Soal -->
        <div class="lg:col-span-1">
            <div class="rounded-2xl border border-[#e1e9da] bg-white p-5 shadow-sm sticky top-5">
                <h3 class="display-font text-base font-bold text-[#0d4a36] mb-4">Tambah Soal Uraian Baru</h3>
                <form action="{{ route('admin.cbt.soal.uraian.store', $paket) }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#244535]">Pertanyaan <span class="text-red-600">*</span></label>
                        <textarea name="pertanyaan" rows="4" required class="field-control" placeholder="Tuliskan teks pertanyaan uraian...">{{ old('pertanyaan') }}</textarea>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#244535]">Pedoman Penskoran / Kunci (Opsional)</label>
                        <textarea name="pedoman_penskoran" rows="3" class="field-control" placeholder="Panduan koreksi bagi penguji...">{{ old('pedoman_penskoran') }}</textarea>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#244535]">Bobot Nilai</label>
                        <input type="number" name="bobot" value="{{ old('bobot', 10) }}" min="1" required class="field-control">
                    </div>
                    <button type="submit" class="w-full rounded-lg bg-[#0d4a36] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#176346]">Simpan Soal</button>
                </form>
            </div>
        </div>

        <!-- Daftar Soal -->
        <div class="lg:col-span-2">
            <div class="rounded-2xl border border-[#e1e9da] bg-white p-5 shadow-sm">
                <h3 class="display-font text-base font-bold text-[#0d4a36] mb-4">Daftar Soal Uraian ({{ $paket->soalUraians->count() }})</h3>
                <div class="space-y-4">
                    @forelse ($paket->soalUraians as $index => $soal)
                        <div class="rounded-xl border border-[#e1e9da] bg-[#f8faf5] p-4 relative">
                            <div class="flex items-start justify-between gap-3 mb-2">
                                <span class="inline-flex items-center rounded-full bg-[#0d4a36] text-white px-2.5 py-0.5 text-xs font-bold">Soal No. {{ $index + 1 }}</span>
                                <span class="text-xs font-semibold text-[#617064]">Bobot: {{ $soal->bobot }}</span>
                            </div>
                            <div class="text-sm font-medium text-[#244535] mb-2">{!! nl2br(e($soal->pertanyaan)) !!}</div>
                            @if($soal->pedoman_penskoran)
                                <div class="rounded-lg bg-white border border-[#d6dccf] p-2.5 text-xs text-[#617064] mb-3">
                                    <strong class="text-[#0d4a36]">Pedoman Koreksi:</strong> {!! nl2br(e($soal->pedoman_penskoran)) !!}
                                </div>
                            @endif
                            <div class="flex justify-end gap-2 pt-2 border-t border-[#e1e9da]">
                                <button type="button"
                                        @click='bukaEdit(@json($soal), "{{ route('admin.cbt.soal.uraian.update', [$paket, $soal]) }}")'
                                        class="inline-flex items-center gap-1 rounded-lg border border-[#d6dccf] bg-white px-3 py-1.5 text-xs font-bold text-[#0d4a36] hover:bg-[#f4f8ee]">
                                    <i data-lucide="pencil" class="h-3.5 w-3.5"></i> Edit
                                </button>
                                <form action="{{ route('admin.cbt.soal.uraian.destroy', [$paket, $soal]) }}" method="POST" onsubmit="return confirm('Hapus soal ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-[#f2c1ae] bg-[#fff0ea] px-3 py-1.5 text-xs font-bold text-[#963d21] hover:bg-[#ffe0d1]">
                                        <i data-lucide="trash-2" class="h-3.5 w-3.5"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-8 text-sm text-[#617064]">Belum ada soal uraian dalam paket ini.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL EDIT SOAL URAIAN --}}
    <template x-teleport="body">
        <div x-show="modalEdit" x-cloak class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60 backdrop-blur-[1px] p-4">
            <div @click.away="modalEdit = false" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl border border-[#dce6d3]">
                <div class="flex items-center justify-between border-b border-[#edf0e9] pb-3 mb-4">
                    <h3 class="display-font text-lg font-bold text-[#0d4a36]">Edit Soal Uraian</h3>
                    <button type="button" @click="modalEdit = false" class="p-1 text-gray-400 hover:text-gray-700"><i data-lucide="x" class="h-5 w-5"></i></button>
                </div>

                <form method="POST" :action="editAction" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#244535]">Pertanyaan <span class="text-red-600">*</span></label>
                        <textarea name="pertanyaan" x-model="editPertanyaan" rows="4" required class="field-control"></textarea>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#244535]">Pedoman Penskoran / Kunci (Opsional)</label>
                        <textarea name="pedoman_penskoran" x-model="editPedoman" rows="3" class="field-control"></textarea>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-bold text-[#244535]">Bobot Nilai</label>
                        <input type="number" name="bobot" x-model="editBobot" min="1" required class="field-control">
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-[#edf0e9]">
                        <button type="button" @click="modalEdit = false" class="rounded-lg border border-[#d6dccf] px-4 py-2 text-xs font-bold text-[#365143]">Batal</button>
                        <button type="submit" class="rounded-lg bg-[#0d4a36] px-4 py-2 text-xs font-bold text-white hover:bg-[#073528]">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
@endsection