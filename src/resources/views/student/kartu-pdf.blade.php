<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kartu Ujian - {{ $pendaftaran->nomor_pendaftaran }}</title>
    <style>
        /* 1. Biarkan @page 0, margin visual kita atur di body */
        @page {
            margin: 0; 
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        /* 2. PADDING KIRI-KANAN DIBUAT SETENGAH (4px) */
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 10px;
            color: #193128;
            background-color: #ffffff;
            line-height: 1.3;
            padding: 8px 4px; /* ⬅️ Atas-Bawah 8px, Kiri-Kanan 4px (lebih tipis) */
        }

        /* 3. LEBAR WRAPPER DILEBARKAN SEDIKIT */
        .wrapper { 
            width: 100%; 
            max-width: 580px; /* ⬅️ Dari 540px jadi 580px agar lebih lebar */
            margin: 0 auto; 
        }

        .card {
            border: 2px solid #0d4a36;
            border-radius: 8px;
            width: 100%;
            overflow: hidden;
            page-break-inside: avoid;
        }

        /* ============================ */
        /* KOP SURAT                    */
        /* ============================ */
        .header {
            background-color: #0d4a36;
            color: #ffffff;
            padding: 8px 14px;
            border-bottom: 3px solid #d8ae45;
        }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-logo { width: 50px; vertical-align: middle; }
        .logo-box {
            width: 42px;
            height: 42px;
            background-color: #ffffff;
            border-radius: 5px;
            padding: 3px;
            text-align: center;
        }
        .logo-box img {
            max-width: 36px;
            max-height: 36px;
            width: auto;
            height: auto;
        }
        .header-text { vertical-align: middle; padding-left: 10px; }
        .header-subtitle {
            font-size: 8px;
            color: #e9d28b;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            font-weight: bold;
            margin-bottom: 1px;
        }
        .header-title { font-size: 13px; font-weight: bold; letter-spacing: 0.4px; }
        .header-desc { font-size: 8px; color: #d6e3d0; margin-top: 2px; }

        /* ============================ */
        /* JUDUL                        */
        /* ============================ */
        .card-title {
            text-align: center;
            padding: 6px 10px;
            background-color: #f4f8ee;
            border-bottom: 1px solid #dce6d3;
        }
        .card-title h2 { font-size: 12px; color: #0d4a36; font-weight: bold; letter-spacing: 0.8px; }
        .card-title p { font-size: 8px; color: #617064; margin-top: 1px; }

        .body { padding: 10px 14px 12px 14px; }

        /* ============================ */
        /* NOMOR PENDAFTARAN            */
        /* ============================ */
        .nomor-box {
            background-color: #f4f8ee;
            border: 1px dashed #5d9f3f;
            border-radius: 5px;
            padding: 6px;
            text-align: center;
            margin-bottom: 8px;
            page-break-inside: avoid;
        }
        .nomor-label {
            font-size: 8px;
            color: #699944;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            font-weight: bold;
        }
        .nomor-value {
            font-family: DejaVu Sans Mono, monospace;
            font-size: 14px;
            font-weight: bold;
            color: #0d4a36;
            letter-spacing: 0.8px;
            margin-top: 2px;
        }

        /* ============================ */
        /* DATA PESERTA                 */
        /* ============================ */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            page-break-inside: avoid;
        }
        .info-table td {
            padding: 2px 0;
            vertical-align: top;
            font-size: 10px;
            border-bottom: 1px solid #f3f4f6;
        }
        .info-table tr:last-child td { border-bottom: none; }
        .info-table .label { width: 33%; color: #6b7280; }
        .info-table .colon { width: 3%; text-align: center; font-weight: bold; color: #244535; }
        .info-table .value { font-weight: bold; color: #244535; }

        /* ============================ */
        /* BOX AKUN LOGIN               */
        /* ============================ */
        .akun-box {
            background-color: #eef6ff;
            border: 1px solid #9dc4e8;
            border-radius: 5px;
            padding: 7px 12px;
            margin-bottom: 8px;
            page-break-inside: avoid;
        }
        .akun-title {
            font-size: 8px;
            color: #1e4d7b;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .akun-table { width: 100%; border-collapse: collapse; }
        .akun-table td { padding: 2px 0; font-size: 10px; }
        .akun-table .label { width: 33%; color: #1e4d7b; }
        .akun-table .colon { width: 3%; text-align: center; font-weight: bold; color: #0d3a5c; }
        .akun-table .value { font-weight: bold; color: #0d3a5c; }
        .akun-table .value-mono {
            font-family: DejaVu Sans Mono, monospace;
            letter-spacing: 1px;
        }
        .akun-note {
            font-size: 8px;
            color: #1e4d7b;
            margin-top: 4px;
            line-height: 1.4;
            border-top: 1px dashed #9dc4e8;
            padding-top: 4px;
        }

        /* ============================ */
        /* JADWAL UJIAN                 */
        /* ============================ */
        .jadwal-box {
            background-color: #fff8dd;
            border: 1px solid #d8ae45;
            border-radius: 5px;
            padding: 7px 12px;
            margin-bottom: 8px;
            page-break-inside: avoid;
        }
        .jadwal-title {
            font-size: 8px;
            color: #805500;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            font-weight: bold;
            margin-bottom: 4px;
        }
        .jadwal-table { width: 100%; border-collapse: collapse; }
        .jadwal-table td { padding: 1px 0; font-size: 10px; }
        .jadwal-table .label { width: 33%; color: #805500; }
        .jadwal-table .colon { width: 3%; text-align: center; font-weight: bold; color: #76530d; }
        .jadwal-table .value { font-weight: bold; color: #76530d; }

        /* ============================ */
        /* CATATAN PENTING              */
        /* ============================ */
        .catatan {
            background-color: #fff0ea;
            border: 1px solid #f2c1ae;
            border-radius: 5px;
            padding: 7px 12px;
            font-size: 9px;
            line-height: 1.45;
            color: #963d21;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }
        .catatan strong { color: #7a2f19; }
        .catatan ul { margin-left: 14px; margin-top: 2px; }
        .catatan li { margin-bottom: 0; }

        /* ============================ */
        /* AREA BAWAH: FOTO & TTD       */
        /* ============================ */
        .bottom-area {
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
            width: 100%;
            border-collapse: collapse;
            page-break-inside: avoid;
        }
        .foto-col {
            width: 130px;
            vertical-align: middle;
        }
        .foto-box {
            width: 110px;
            height: 148px;
            border: 2px solid #0d4a36;
            border-radius: 5px;
            padding: 3px;
            background-color: #f8faf5;
            text-align: center;
            vertical-align: middle;
        }
        .foto-box img {
            max-width: 102px;
            max-height: 140px;
            width: auto;
            height: auto;
            display: inline-block;
        }
        .foto-fallback {
            width: 100%;
            height: 140px;
            line-height: 140px;
            color: #9ca3af;
            font-size: 9px;
            text-align: center;
        }

        .ttd-col {
            vertical-align: middle;
            text-align: right;
            padding-right: 18px;
        }
        .ttd-wrapper {
            display: inline-block;
            text-align: center;
            width: 200px;
            font-size: 9px;
            color: #244535;
        }
        .ttd-block-top { margin-bottom: 16px; }
        .ttd-role { margin-bottom: 36px; }
        .ttd-name {
            padding-top: 3px;
            font-weight: bold;
            width: 190px;
            margin: 0 auto;
        }

        /* ============================ */
        /* FOOTER                       */
        /* ============================ */
        .footer {
            border-top: 1px solid #dce6d3;
            margin-top: 10px;
            padding-top: 5px;
            font-size: 8px;
            color: #617064;
            text-align: center;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>

@php
    // Password default = tanggal lahir (DDMMYYYY)
    $passwordDefault = $pendaftaran->tanggal_lahir
        ? $pendaftaran->tanggal_lahir->format('dmY')
        : null;
@endphp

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
            </table>

            {{-- BOX AKUN LOGIN SISWA --}}
            <div class="akun-box">
                <div class="akun-title">Akun Login Siswa</div>
                <table class="akun-table">
                    <tr>
                        <td class="label">Email</td>
                        <td class="colon">:</td>
                        <td class="value">{{ $user->email }}</td>
                    </tr>
                    <tr>
                        <td class="label">Password</td>
                        <td class="colon">:</td>
                        <td class="value value-mono">
                            @if($passwordDefault)
                                {{ $passwordDefault }}
                            @else
                                <span style="color: #b91c1c; font-weight: normal;">Tanggal lahir belum diisi</span>
                            @endif
                        </td>
                    </tr>
                </table>
                <div class="akun-note">
                    <strong>Catatan:</strong> Password default = tanggal lahir format <strong>DDMMYYYY</strong>.
                    Wajib ganti password setelah login pertama.
                </div>
            </div>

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

            {{-- AREA BAWAH: FOTO & TTD --}}
            <table class="bottom-area">
                <tr>
                    <td class="foto-col">
                        <div class="foto-box">
                            @if(!empty($foto_base64))
                                <img src="{{ $foto_base64 }}" alt="Foto Peserta">
                            @else
                                <div class="foto-fallback">Tanpa Foto</div>
                            @endif
                        </div>
                    </td>

                    <td class="ttd-col">
                        <div class="ttd-wrapper">
                            {{-- Panitia (Atas) --}}
                            <div class="ttd-block-top">
                                <div class="ttd-role">Panitia SPMB,</div>
                                <table style="width: 190px; margin: 0 auto; border-collapse: collapse;">
                                    <tr>
                                        <td style="text-align: left; font-weight: bold; padding-top: 3px; color: #244535;">(</td>
                                        <td style="text-align: center; font-weight: bold; padding-top: 3px; color: #d1d5db; letter-spacing: 0.8px;">.....................................</td>
                                        <td style="text-align: right; font-weight: bold; padding-top: 3px; color: #244535;">)</td>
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