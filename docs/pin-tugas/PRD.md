# PRD: Pin Tugas

## Masalah
Daftar tugas diurutkan dari yang terbaru. Setelah tugas bertambah banyak, tugas penting
yang dibuat lebih awal tenggelam di bawah dan mudah terlupa. Pengguna butuh cara menandai
beberapa tugas agar selalu tampil paling atas.

## Penggunanya siapa
Mahasiswa yang mencatat tugas kuliah pribadinya di aplikasi ini lewat browser.
Satu akun dipakai satu orang; tidak ada tim atau berbagi tugas.

## Out of scope
- Mengatur urutan di antara tugas tersemat (drag and drop). Urutannya mengikuti urutan
  bawaan daftar (terbaru dulu).
- Mengubah batas jumlah pin. Batasnya tetap 3 untuk semua pengguna.
- Menyematkan tugas milik pengguna lain atau pin bersama.
- Notifikasi atau pengingat untuk tugas tersemat.
- Riwayat kapan tugas disematkan atau dilepas.

## Acceptance criteria
Semua permintaan memakai token pengguna yang sudah login.

1. **Batas 3 pin.** Jika pengguna sudah punya 3 tugas tersemat, permintaan menyematkan
   tugas ke-4 ditolak **422** dengan pesan "Maksimal 3 tugas dapat disematkan.",
   dan jumlah pin pengguna tetap 3.
2. **Tugas selesai tidak bisa disematkan.** Menyematkan tugas berstatus `done` ditolak
   **422** dan tidak ada pin yang dibuat.
3. **Pin ulang tidak memakai slot.** Menyematkan tugas yang sudah tersemat membalas
   **200** (bukan 201) dan jumlah pin tidak bertambah.
4. **Tugas orang lain.** Menyematkan tugas milik pengguna lain membalas **404**
   dan tidak ada pin yang dibuat.
5. **Menyelesaikan tugas melepas pin.** Jika tugas tersemat diubah statusnya menjadi
   `done`, pin-nya otomatis dihapus sehingga slot kembali tersedia.
6. **Tampilan.** Di frontend, tugas tersemat tampil di atas semua tugas yang tidak
   tersemat, diberi label "📌 Tersemat", dan tombolnya bertuliskan "Lepas pin".
   Tugas lain bertombol "Pin".

Aturan bisnis yang tidak dapat ditebak dari nama tabel: kriteria 1 (angka 3),
2 (larangan untuk tugas selesai), dan 5 (pelepasan otomatis).
