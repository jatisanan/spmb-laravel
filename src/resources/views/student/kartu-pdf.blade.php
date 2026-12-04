<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Ujian - {{ $pendaftaran->nomor_pendaftaran }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            color: #193128;
            padding: 16px;
            background-color: #ffffff;
        }

        .wrapper { width: 100%; max-width: 700px; margin: 0 auto; }
        
        .card {
            border: 2px solid #0d4a36;
            border-radius: 8px;
            width: 100%;
            overflow: hidden;
        }

        /* Kop Surat */
        .header {
            background-color: #0d4a36;
            color: #ffffff;
            padding: 14px 20px;
            border-bottom: 4px solid #d8ae45;
        }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-logo { width: 62px; vertical-align: middle; }
        .logo-box {
            width: 54px;
            height: 54px;
            background-color: #ffffff;
            border-radius: 6px;
            padding: 4px;
            text-align: center;
        }
        .logo-box img {
            max-width: 46px;
            max-height: 46px;
            width: auto;
            height: auto;
        }
        .header-text { vertical-align: middle; padding-left: 12px; }
        .header-subtitle { font-size: 9px; color: #e9d28b; text-transform: uppercase; letter-spacing: 1px; font-weight: bold; margin-bottom: 2px; }
        .header-title { font-size: 15px; font-weight: bold; letter-spacing: 0.5px; }
        .header-desc { font-size: 9px; color: #d6e3d0; margin-top: 3px; }

        /* Judul Kartu */
        .card-title {
            text-align: center;
            padding: 10px 12px;
            background-color: #f4f8ee;
            border-bottom: 1px solid #dce6d3;
        }
        .card-title h2 { font-size: 14px; color: #0d4a36; font-weight: bold; letter-spacing: 1px; }
        .card-title p { font-size: 9px; color: #617064; margin-top: 2px; }

        .body { padding: 16px 20px; }

        /* Nomor Pendaftaran */
        .nomor-box {
            background-color: #f4f8ee;
            border: 1px dashed #5d9f3f;
            border-radius: 6px;
            padding: 10px;
            text-align: center;
            margin-bottom: 14px;
        }
        .nomor-label { font-size: 9px; color: #699944; text-transform: uppercase; letter-spacing: 1px; font-weight: bold; }
        .nomor-value { font-family: DejaVu Sans Mono, monospace; font-size: 18px; font-weight: bold; color: #0d4a36; letter-spacing: 1px; margin-top: 3px; }

        /* Data Peserta (Full Width) */
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .info-table td {
            padding: 4px 0;
            vertical-align: top;
            font-size: 11px;
            border-bottom: 1px solid #f3f4f6;
        }
        .info-table tr:last-child td { border-bottom: none; }
        .info-table .label { width: 33%; color: #6b7280; }
        .info-table .colon { width: 3%; text-align: center; font-weight: bold; color: #244535; }
        .info-table .value { font-weight: bold; color: #244535; }

        /* Jadwal Ujian */
        .jadwal-box {
            background-color: #fff8dd;
            border: 1px solid #d8ae45;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 14px;
        }
        .jadwal-title { font-size: 9px; color: #805500; text-transform: uppercase; letter-spacing: 1px; font-weight: bold; margin-bottom: 6px; }
        .jadwal-table { width: 100%; border-collapse: collapse; }
        .jadwal-table td { padding: 2px 0; font-size: 11px; }
        .jadwal-table .label { width: 33%; color: #805500; }
        .jadwal-table .colon { width: 3%; text-align: center; font-weight: bold; color: #76530d; }
        .jadwal-table .value { font-weight: bold; color: #76530d; }

        /* Catatan Penting */
        .catatan {
            background-color: #fff0ea;
            border: 1px solid #f2c1ae;
            border-radius: 6px;
            padding: 10px 14px;
            font-size: 10px;
            line-height: 1.5;
            color: #963d21;
            margin-bottom: 16px;
        }
        .catatan strong { color: #7a2f19; }
        .catatan ul { margin-left: 16px; margin-top: 4px; }

        /* Area Bawah: Foto & TTD Vertikal */
        .bottom-area {
            border-top: 1px solid #e5e7eb;
            padding-top: 16px;
            width: 100%;
            border-collapse: collapse;
        }
        .foto-col {
            width: 170px;
            vertical-align: middle;
        }
        .foto-box {
            width: 150px;
            height: 200px;
            border: 2px solid #0d4a36;
            border-radius: 6px;
            padding: 4px;
            background-color: #f8faf5;
            text-align: center;
            vertical-align: middle;
        }
        .foto-box img {
            max-width: 140px;
            max-height: 190px;
            width: auto;
            height: auto;
            display: inline-block;
        }
        .foto-fallback {
            width: 100%;
            height: 190px;
            line-height: 190px;
            color: #9ca3af;
            font-size: 10px;
            text-align: center;
        }

        /* Kolom TTD Vertikal */
        .ttd-col {
            vertical-align: middle;
            text-align: right;
            padding-right: 25px;
        }
        .ttd-wrapper {
            display: inline-block;
            text-align: center;
            width: 230px;
            font-size: 10px;
            color: #244535;
        }
        .ttd-block-top {
            margin-bottom: 24px;
        }
        .ttd-role {
            margin-bottom: 52px;
        }
        .ttd-name {
            padding-top: 4px;
            font-weight: bold;
            width: 210px;
            margin: 0 auto;
        }

        /* Footer */
        .footer {
            border-top: 1px solid #dce6d3;
            margin-top: 16px;
            padding-top: 8px;
            font-size: 8.5px;
            color: #617064;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="wrapper">
    <div class="card">
        
        {{-- KOP SURAT --}}
        <div class="header">
            <table class="header-table">
                <tr>
                    <td class="header-logo">
                        @if(!empty($info['logo_base64']))
                            <div class="logo-box">
                                <img src="{{ $info['logo_base64'] }}" alt="Logo">
                            </div>
                        @endif
                    </td>
                    <td class="header-text">
                        <div class="header-subtitle">{{ $info['yayasan_nama'] }}</div>
                        <div class="header-title">{{ strtoupper($info['header_name']) }}</div>
                        <div class="header-desc">
                            Penerimaan Santri Baru — T.A. {{ $info['yayasan_tahun_ajaran'] }}
                        </div>
                    </td>
                </tr>
            </table>
        </div>

        {{-- JUDUL --}}
        <div class="card-title">
            <h2>KARTU PESERTA UJIAN</h2>
            <p>Simpan kartu ini dan bawa saat mengikuti ujian seleksi</p>
        </div>

        <div class="body">
            
            {{-- NOMOR PENDAFTARAN --}}
            <div class="nomor-box">
                <div class="nomor-label">Nomor Pendaftaran</div>
                <div class="nomor-value">{{ $pendaftaran->nomor_pendaftaran }}</div>
            </div>

            {{-- DATA PESERTA --}}
            <table class="info-table">
                <tr>
                    <td class="label">Nama Lengkap</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $pendaftaran->nama_lengkap }}</td>
                </tr>
                <tr>
                    <td class="label">NISN</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $pendaftaran->nisn }}</td>
                </tr>
                <tr>
                    <td class="label">Jenis Kelamin</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $pendaftaran->jenis_kelamin }}</td>
                </tr>
                <tr>
                    <td class="label">TTL</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $pendaftaran->tempat_lahir }}, {{ $pendaftaran->tanggal_lahir?->isoFormat('D MMMM Y') }}</td>
                </tr>
                <tr>
                    <td class="label">Asal Sekolah</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $pendaftaran->asal_sekolah }}</td>
                </tr>
                <tr>
                    <td class="label">Jenjang</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $pendaftaran->jenjang->nama }}</td>
                </tr>
                <tr>
                    <td class="label">Gelombang</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $pendaftaran->gelombang->nama }}</td>
                </tr>
                <tr>
                    <td class="label">No. WhatsApp</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $pendaftaran->no_whatsapp }}</td>
                </tr>
                <tr>
                    <td class="label">Email Akun</td>
                    <td class="colon">:</td>
                    <td class="value">{{ $user->email }}</td>
                </tr>
            </table>

            {{-- JADWAL UJIAN --}}
            <div class="jadwal-box">
                <div class="jadwal-title">Jadwal Ujian</div>
                <table class="jadwal-table">
                    <tr>
                        <td class="label">Tanggal Ujian</td>
                        <td class="colon">:</td>
                        <td class="value">
                            {{ $pendaftaran->tanggal_ujian ? $pendaftaran->tanggal_ujian->isoFormat('dddd, D MMMM Y') : 'Belum dijadwalkan' }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label">Status</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $pendaftaran->status_ujian }}</td>
                    </tr>
                </table>
            </div>

            {{-- CATATAN PENTING --}}
            <div class="catatan">
                <strong>Catatan Penting:</strong>
                <ul>
                    <li>Kartu ini wajib dibawa saat mengikuti ujian seleksi.</li>
                    <li>Hadir 30 menit sebelum ujian dimulai.</li>
                    <li>Membawa alat tulis sendiri (pensil 2B, pena hitam, penghapus).</li>
                    <li>Berpakaian rapi dan sopan.</li>
                </ul>
            </div>

            {{-- AREA BAWAH: FOTO (KIRI) & TANDA TANGAN VERTIKAL (KANAN) --}}
            <table class="bottom-area">
                <tr>
                    {{-- Foto Siswa --}}
                    <td class="foto-col">
                        <div class="foto-box">
                            @if(!empty($foto_base64))
                                <img src="{{ $foto_base64 }}" alt="Foto Peserta">
                            @else
                                <div class="foto-fallback">Tanpa Foto</div>
                            @endif
                        </div>
                    </td>

                    {{-- Tanda Tangan Vertikal (Atas-Bawah) --}}
                    <td class="ttd-col">
                        <div class="ttd-wrapper">
                            {{-- Panitia (Atas) --}}
                            <div class="ttd-block-top">
                                <div class="ttd-role">Panitia SPMB,</div>
                                <table style="width: 210px; margin: 0 auto; border-collapse: collapse;">
                                    <tr>
                                        <td style="text-align: left; font-weight: bold; padding-top: 4px; color: #244535;">(</td>
                                        <td style="text-align: center; font-weight: bold; padding-top: 4px; color: #d1d5db; letter-spacing: 1px;">...........................................</td>
                                        <td style="text-align: right; font-weight: bold; padding-top: 4px; color: #244535;">)</td>
                                    </tr>
                                </table>
                            </div>

                            {{-- Peserta (Bawah) --}}
                            <div>
                                <div class="ttd-role">Peserta,</div>
                                <div class="ttd-name">
                                    {{ $pendaftaran->nama_lengkap }}
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
            </table>

            {{-- FOOTER --}}
            <div class="footer">
                Dicetak pada: {{ $tanggalCetak }} · {{ $info['yayasan_nama'] }}
                @if(!empty($info['yayasan_alamat']))
                    · {{ $info['yayasan_alamat'] }}
                    @if(!empty($info['yayasan_kota'])), {{ $info['yayasan_kota'] }} @endif
                @endif
            </div>

        </div>
    </div>
</div>

</body>
</html>