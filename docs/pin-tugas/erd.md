# ERD: Pin Tugas

```mermaid
erDiagram
    users ||--o{ tasks : "memiliki"
    users ||--o{ task_pins : "menyematkan"
    tasks ||--o| task_pins : "disematkan sebagai"

    users {
        bigint id PK
        string name
        string email UK
    }
    tasks {
        bigint id PK
        bigint user_id FK
        string title
        string status "pending | done"
    }
    task_pins {
        bigint id PK
        bigint user_id FK "NOT NULL"
        bigint task_id FK,UK "NOT NULL, UNIQUE"
        timestamp created_at
        timestamp updated_at
    }
```

## Tabel baru: `task_pins`

| Kolom | Tipe | Null? | Aturan di database |
|---|---|---|---|
| `id` | bigint | tidak | primary key, auto increment |
| `user_id` | bigint | tidak | foreign key ke `users.id`, `ON DELETE CASCADE` |
| `task_id` | bigint | tidak | foreign key ke `tasks.id`, `ON DELETE CASCADE`, **UNIQUE** |
| `created_at`, `updated_at` | timestamp | ya | waktu disematkan |

## Relasi
- `users` 1 ke banyak `task_pins`: satu pengguna boleh punya beberapa pin.
- `tasks` 1 ke 0..1 `task_pins`: satu tugas paling banyak punya satu pin (dijamin `UNIQUE(task_id)`).

## Aturan dan di mana ditegakkan

| Aturan | Ditegakkan di | Alasan |
|---|---|---|
| Satu tugas paling banyak satu pin | **Database** (`UNIQUE task_id`) | Bisa dinyatakan sebagai constraint. |
| Pin harus menunjuk tugas dan pengguna yang ada | **Database** (foreign key) | Bisa dinyatakan sebagai constraint. |
| Pin ikut terhapus jika tugas atau pengguna dihapus | **Database** (`ON DELETE CASCADE`) | Tidak ada pin yatim. |
| `user_id` dan `task_id` wajib diisi | **Database** (`NOT NULL`) | Bisa dinyatakan sebagai constraint. |
| Maksimal 3 pin per pengguna | Aplikasi (controller, di dalam transaksi dengan kunci baris pengguna) | Constraint biasa tidak bisa menghitung jumlah baris. |
| Tugas `done` tidak boleh disematkan | Aplikasi | Bergantung pada nilai kolom di tabel lain. |
| Menyelesaikan tugas melepas pin | Aplikasi (`TaskController@update`) | Reaksi terhadap perubahan status. |

## Keputusan: `user_id` disimpan di `task_pins`
`user_id` sebenarnya bisa diturunkan dari `tasks.user_id`. Kolom ini tetap disimpan agar
menghitung pin seorang pengguna cukup dengan `WHERE user_id = ?` tanpa join. Konsistensinya
dijaga aplikasi: pin hanya dibuat untuk tugas yang dicari lewat `$user->tasks()`.
