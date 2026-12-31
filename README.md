<div align="center">

  <img src="public/images/logo.svg" width="100" alt="Logo Kompresin">

  # Kompresin

  **Aplikasi Desktop Kompresi Gambar Lokal**

  Kompres gambar dengan cepat, praktis, dan aman — langsung di komputer, dengan privasi tetap terjaga.

  <p>
    <a href="https://github.com/Syafwan000/kompresin/releases/latest">
      <img src="https://img.shields.io/github/v/release/Syafwan000/kompresin?include_prereleases&display_name=tag&label=versi&color=0f766e" alt="Versi terbaru">
    </a>
    <img src="https://img.shields.io/badge/platform-Windows%20x64-0078D6?logo=windows&logoColor=white" alt="Platform Windows">
  </p>

  <p>
    <a href="https://github.com/Syafwan000/kompresin/releases/latest">
      <img src="https://img.shields.io/badge/Download%20untuk-Windows-0078D6?style=for-the-badge&logo=windows&logoColor=white" alt="Download untuk Windows">
    </a>
  </p>

</div>

---

## Tentang Kompresin

**Kompresin** adalah aplikasi desktop untuk membantu pekerjaan pengolahan gambar sehari-hari, terutama memperkecil ukuran file gambar. Banyak gambar dapat dipilih sekaligus untuk diproses dalam satu kali jalan. Seluruh proses berjalan **secara lokal di komputer pengguna** — privasi gambar tetap terjaga karena tidak diunggah ke mana pun, dan **file asli tidak pernah ditimpa**.

Aplikasi ini dibangun dengan **NativePHP + Laravel** sehingga tampil dan berjalan seperti aplikasi desktop Windows biasa, tanpa perlu pengguna menginstal PHP, Composer, atau Node.js secara terpisah.

## Fitur Utama

- **Kompresi banyak gambar sekaligus** — proses hingga **50 gambar** dalam satu kali jalan.
- **Mendukung format populer** — input/output **JPG, PNG, dan WebP**.
- **Kontrol kualitas** — atur kualitas output untuk **JPG/WebP** (PNG tetap *lossless*).
- **Batas file jelas** — maksimal **50 MB per file** (hingga resolusi 50 megapiksel).
- **Folder output bisa dipilih** — hasil kompresi dapat disimpan ke folder mana saja sesuai kebutuhan.
- **File asli aman** — hasil kompresi disimpan sebagai file baru, file sumber tidak ditimpa.
- **100% lokal & privat** — tidak butuh koneksi internet untuk proses kompresi.
- **Auto-update** — aplikasi dapat memeriksa dan memasang pembaruan dari GitHub Releases.

## Screenshot

<p align="center">
  <img src="docs/images/screenshot-compress.png" width="800" alt="Tampilan Kompresin - Kompres Gambar">
</p>
<p align="center">
  <img src="docs/images/screenshot-result.png" width="800" alt="Tampilan Kompresin - Hasil Kompresi">
</p>
<p align="center">
  <img src="docs/images/screenshot-settings.png" width="800" alt="Tampilan Kompresin - Pengaturan">
</p>

## Download

<p>
  <a href="https://github.com/Syafwan000/kompresin/releases/latest">
    <img src="https://img.shields.io/badge/Download%20Installer-Windows%20x64-0078D6?style=for-the-badge&logo=windows&logoColor=white" alt="Download Installer Windows x64">
  </a>
</p>

| Platform | Arsitektur | Format | Tautan |
| --- | --- | --- | --- |
| <img src="https://img.shields.io/badge/-Windows-0078D6?style=flat-square&logo=windows&logoColor=white" alt="Windows"> Windows | x64 | `.exe` (NSIS installer) | [Download versi terbaru](https://github.com/Syafwan000/kompresin/releases/latest) |

> **Catatan:** installer saat ini belum ditandatangani digital (*unsigned*). Jika Windows SmartScreen muncul, klik **More info** → **Run anyway**. Rilis *pre-release* (alpha/beta) juga tersedia di [halaman Releases](https://github.com/Syafwan000/kompresin/releases).

## Cara Instalasi

1. Buka halaman [**Releases**](https://github.com/Syafwan000/kompresin/releases/latest).
2. Unduh file installer Windows (`Kompresin-<versi>-setup.exe`).
3. Jalankan installer dan ikuti proses pemasangan.
4. Buka **Kompresin** dari Start Menu atau shortcut Desktop.

## Cara Penggunaan

1. Buka aplikasi **Kompresin**.
2. Pilih gambar (bisa banyak sekaligus, maks. 50 file, masing-masing maks. 50 MB).
3. Pilih **format output** (JPG / PNG / WebP) dan atur **kualitas** (untuk JPG/WebP).
4. Tentukan folder output penyimpanan hasil, lalu klik proses kompres.
5. Buka folder hasil untuk melihat gambar yang sudah dikompresi.

## Persyaratan Sistem

| Kebutuhan | Keterangan |
| --- | --- |
| Sistem Operasi | Windows (x64) |
| Koneksi Internet | Tidak wajib untuk kompresi (hanya untuk cek/pasang pembaruan otomatis) |
| Dependensi tambahan | Tidak perlu. PHP, Composer, dan Node.js **tidak perlu** diinstal oleh pengguna. |

## Tech Stack

| Teknologi | Versi |
| --- | --- |
| [NativePHP Desktop](https://nativephp.com/) | 2.5 |
| [Laravel](https://laravel.com/) | 13 |
| [Livewire](https://livewire.laravel.com/) | 4 |
| [Tailwind CSS](https://tailwindcss.com/) | 4 |
| [Intervention Image](https://image.intervention.io/) | 4 (GD driver) |
| PHP (dibundel dalam aplikasi) | 8.3 |

## Informasi Proyek

| Informasi | Detail |
| --- | --- |
| Nama Proyek | Kompresin |
| Jenis | Aplikasi Desktop |
| Perusahaan | PT. Desain Tiga Selaras |
| Konteks | Proyek Kerja Praktek |
| Repository | [Syafwan000/kompresin](https://github.com/Syafwan000/kompresin) |

---

<div align="center">
  <sub><b>Kompresin</b> — dikembangkan sebagai bagian dari proyek Kerja Praktek di PT. Desain Tiga Selaras.</sub>
</div>
