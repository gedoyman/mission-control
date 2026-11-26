# Mission Control: Kantor Virtual 3D untuk Hermes Agent

Prototipe PHP untuk memantau 3 profile Hermes (orchestrator, researcher, creator).
Statusnya: **IDLE**, **KERJA**, atau **SELESAI**.

## Isi folder
| File | Fungsi |
|---|---|
| `config.php` | Satu-satunya file yang perlu diedit: password, daftar agent, aturan waktu |
| `auth.php`   | Login sederhana |
| `api.php`    | Membaca `state.db` tiap profile (read-only) dan mengirim status dalam bentuk JSON |
| `index.php`  | Kantor 3D (Three.js) dan panel status |

## Cara menjalankan di VPS
```bash
# 1. Pastikan PHP dan driver SQLite terpasang
sudo apt install -y php-cli php-sqlite3

# 2. Upload folder ini, misalnya ke ~/mission-control, lalu ganti password di config.php
nano ~/mission-control/config.php

# 3. Jalankan dengan user YANG SAMA dengan yang menjalankan Hermes
cd ~/mission-control
php -S 127.0.0.1:8080

# 4. Dari laptop, buat terowongan SSH, lalu buka http://localhost:8080
ssh -L 8080:127.0.0.1:8080 user@IP-VPS
```

Supaya tetap berjalan setelah SSH ditutup: `nohup php -S 127.0.0.1:8080 > mc.log 2>&1 &`

## Aturan status
- **KERJA**: pesan terakhir belum berupa jawaban akhir (agent baru menerima tugas, sedang memanggil tool, atau memproses hasil tool) dan terjadi kurang dari 10 menit lalu.
- **SELESAI**: pesan terakhir adalah jawaban akhir agent, kurang dari 30 menit lalu.
- **IDLE**: selain dua kondisi di atas.

Angka 10 dan 30 menit bisa diubah di `config.php`.

Kalau `state.db` sebuah profile tidak ditemukan, kartunya otomatis memakai **data DEMO** (ditandai label DEMO).
