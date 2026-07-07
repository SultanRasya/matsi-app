# Matsi App — Metode Simpleks & Grafik

Aplikasi PHP sederhana untuk menghitung **Tabel Simpleks (Big-M)** dan **Metode Grafik** untuk mata kuliah Matematika/Riset Operasi (Program Linear).

---

## 🚀 Cara Menjalankan (Paling Mudah — Tanpa Apache)

Aplikasi ini **tidak butuh database**, jadi tidak perlu menyalakan Apache/MySQL di XAMPP. Cukup pakai server bawaan PHP:

1. **Extract** file `matsi-app.zip` ke folder mana saja, misalnya `C:\matsi-app`.
2. Buka **Command Prompt**:
   - Cara cepat: buka folder `matsi-app` di File Explorer → klik di address bar (kolom lokasi folder di atas) → hapus tulisannya → ketik `cmd` → Enter. CMD akan langsung terbuka di folder tersebut.
3. Jalankan server PHP:
   ```
   C:\xampp\php\php.exe -S localhost:8000
   ```
   *(sesuaikan path `php.exe` dengan lokasi instalasi XAMPP kamu)*
4. Buka browser, akses:
   ```
   http://localhost:8000/index.php
   ```
5. Selesai — aplikasi siap dipakai.

### Menghentikan Server
Di jendela CMD yang sama, tekan **`Ctrl + C`**. Kalau muncul `Terminate batch job (Y/N)?`, ketik `Y` lalu Enter.

---

## 🖥️ Cara Alternatif — Pakai Apache XAMPP

Kalau XAMPP Apache error "Port 443 in use" (biasanya karena bentrok dengan VMware), perbaiki dulu:
1. Di XAMPP Control Panel, klik **Config** di baris Apache → pilih `httpd-ssl.conf`
2. Cari `Listen 443` dan `<VirtualHost _default_:443>`, ganti `443` jadi angka lain, misal `4433`
3. Simpan, lalu **Start** Apache lagi

Setelah Apache jalan:
1. Taruh folder `matsi-app` di `C:\xampp\htdocs\matsi-app`
2. Buka browser ke `http://localhost/matsi-app/index.php`

---

## ✏️ Cara Edit Kode (VS Code)

1. Buka VS Code → **File → Open Folder...** → pilih folder `matsi-app`
   (atau lewat CMD di dalam folder tersebut, ketik `code .`)
2. Edit file yang diinginkan, simpan dengan **Ctrl + S**
3. Jalankan server (lihat langkah di atas), lalu refresh browser tiap habis save — tidak perlu compile ulang.

**Mengecilkan/membesarkan tampilan editor VS Code:** `Ctrl` + `-` (kecilkan) atau `Ctrl` + `+` (besarkan), atau atur lewat `Ctrl + ,` → cari `Font Size`.

**Mengubah ukuran font di aplikasi (bukan VS Code):** edit file `includes/header.php`, cari bagian:
```css
body{ ... }
```
lalu tambahkan baris `font-size: 17px;` di dalamnya (default browser ±16px). Untuk font tabel, cari baris `table{ ... font-size:13px; }` dan ubah angkanya.

---

## 📁 Struktur File

```
matsi-app/
├── index.php              → halaman utama / menu
├── simpleks.php            → kalkulator metode simpleks (Big-M)
├── grafik.php               → kalkulator metode grafik
└── includes/
    ├── header.php           → tampilan/CSS + navbar (atas)
    └── footer.php           → penutup halaman + copyright
```

---

## 📊 Fitur

**Metode Simpleks**
- Jumlah variabel & kendala bebas ditentukan sendiri
- Mendukung kendala ≤, ≥, dan = (metode Big-M)
- Bisa maksimum atau minimum
- Menampilkan tabel setiap iterasi sampai optimal, sel pivot ditandai kuning
- Pilihan tampilan angka: **Pecahan** (mis. `3/2`) atau **Desimal** (mis. `1.5`)
- Deteksi otomatis kasus infeasible / unbounded

**Metode Grafik**
- Untuk 2 variabel (X1, X2), jumlah kendala bebas
- Mencari semua titik pojok daerah feasible → tabel iterasi + nilai Z
- Menggambar grafik: garis tiap kendala, daerah feasible diarsir, titik optimal ditandai hijau

---

## ❓ Troubleshooting Singkat

| Masalah | Solusi |
|---|---|
| `'php' is not recognized` | Pakai path lengkap: `C:\xampp\php\php.exe` |
| Apache error port 443 | Lihat bagian "Cara Alternatif — Pakai Apache XAMPP" di atas |
| Halaman putih / blank | Cek CMD, biasanya ada pesan error PHP di situ |
| Mau keluar dari folder di CMD | Ketik `cd ..` (naik satu folder) atau `cd \` (ke root drive) |
