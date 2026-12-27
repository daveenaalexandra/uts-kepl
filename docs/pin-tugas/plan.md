# Plan: Pin Tugas

Setiap langkah = satu commit dengan awalan pesan `Langkah N:`.
Rujukan kriteria: AC1 sampai AC6 di PRD.md.

## Langkah 1: migrasi dan model task_pins
- Isi: migrasi tabel `task_pins` (FK user_id, FK task_id UNIQUE, cascade),
  model `TaskPin`, relasi `User::pins()` dan `Task::pin()`.
- Selesai bila: `php artisan migrate:fresh` sukses dan `php artisan db:table task_pins`
  menampilkan kolom `user_id`, `task_id`, foreign key, dan index unik pada `task_id`.
  `composer test` tetap hijau (tidak ada tes lama yang rusak).

## Langkah 2: tes merah untuk AC1 (pin ke-4 ditolak 422)
- Isi: HANYA file `tests/Feature/TaskPinTest.php` berisi `test_pin_ke_4_ditolak_422`.
- Selesai bila: `php artisan test --filter=test_pin_ke_4_ditolak_422` GAGAL dengan pesan
  "Expected response status code [422] but received 404." (endpoint belum ada).
  Gagal karena alasan lain (class tidak ditemukan, error sintaks) = langkah belum selesai.

## Langkah 3: endpoint pin dan unpin dengan batas 3 (AC1)
- Isi: `TaskPinController` (store, destroy), route `POST` dan `DELETE /api/tasks/{id}/pin`.
- Selesai bila: tes Langkah 2 HIJAU tanpa diubah sedikit pun, dan `composer test`
  seluruhnya hijau.

## Langkah 4: tugas selesai, pin ulang, dan tugas orang lain (AC2, AC3, AC4)
- Isi: tiga tes baru di `TaskPinTest`, lalu aturan di `TaskPinController@store`.
- Selesai bila: tes `test_tugas_selesai_tidak_bisa_dipin`, `test_pin_ulang_tidak_memakai_slot_baru`,
  dan `test_tidak_bisa_pin_tugas_milik_orang_lain` hijau; `composer test` hijau.

## Langkah 5: daftar tugas memuat pin; menyelesaikan tugas melepas pin (AC5)
- Isi: dua tes baru, `GET /api/tasks` memuat relasi `pin`, `TaskController@update`
  menghapus pin saat status menjadi `done`.
- Selesai bila: tes `test_menyelesaikan_tugas_melepas_pin` dan `test_daftar_tugas_memuat_pin`
  hijau; `composer test` hijau.

## Langkah 6: tombol pin di frontend (AC6)
- Isi: `frontend/src/App.vue` (tombol Pin atau Lepas pin, label, urutan tersemat di atas,
  pesan error 422 tampil).
- Selesai bila: `npm run build` di `frontend/` sukses, dan lewat `docker compose`
  di http://localhost:28080 (port lokal terpisah) skenario AC1, AC2, AC5, dan AC6 terlihat bekerja.
