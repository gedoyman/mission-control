<?php
/**
 * KONFIGURASI MISSION CONTROL
 * ---------------------------------------------------------------
 * Ubah bagian ini sesuai VPS Anda. Hanya file ini yang perlu diedit.
 */

// Folder utama Hermes. Default: /home/<user>/.hermes
// Kalau kosong, otomatis pakai $HOME/.hermes dari user yang menjalankan PHP.
$HERMES_ROOT = getenv('HERMES_ROOT') ?: ((getenv('HOME') ?: '/root') . '/.hermes');

return [
    // Password sederhana untuk membuka dashboard. Kosongkan ('') untuk mematikan.
    // GANTI sebelum dipakai!
    'password' => 'ganti-password-ini',

    // Mode demo: true = pakai data palsu (untuk mencoba tanpa Hermes).
    // Otomatis aktif juga untuk profile yang state.db-nya tidak ditemukan.
    'demo' => false,

    // Aturan status (dalam detik)
    'working_window' => 600,   // aktivitas belum selesai & < 10 menit lalu  => KERJA
    'done_window'    => 1800,  // balasan akhir agent < 30 menit lalu        => SELESAI
                               // selain itu                                => IDLE

    // Daftar agent (profile Hermes). Urutan = urutan meja di kantor.
    'agents' => [
        'orchestrator' => [
            'label' => 'Orchestrator',
            'role'  => 'Memecah brief jadi tugas riset & penulisan, lalu mengecek hasil akhir.',
            'color' => '#7c5cff',
            'db'    => $HERMES_ROOT . '/profiles/orchestrator/state.db',
        ],
        'researcher' => [
            'label' => 'Researcher',
            'role'  => 'Mencari & merangkum bahan dari sumber yang bisa diperiksa, lengkap dengan tautan.',
            'color' => '#16b3a6',
            'db'    => $HERMES_ROOT . '/profiles/researcher/state.db',
        ],
        'creator' => [
            'label' => 'Creator',
            'role'  => 'Mengubah bahan riset menjadi draft konten sesuai format.',
            'color' => '#ff8a3d',
            'db'    => $HERMES_ROOT . '/profiles/creator/state.db',
        ],
    ],
];
