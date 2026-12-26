# ERD: Reservasi Alat

```mermaid
erDiagram
    gears ||--o{ reservations : "dipesan lewat"

    gears {
        bigint id PK
        string name
        int stock "jumlah yang dimiliki"
        string condition "hanya good yang bisa dipesan"
        string cleaning_level "baru, boleh kosong: light, medium, heavy"
        datetime cleaning_done_at "baru, boleh kosong: perkiraan selesai dibersihkan"
    }

    reservations {
        bigint id PK
        bigint gear_id FK "wajib, menunjuk ke gears.id"
        string renter_name "wajib"
        int quantity "wajib, tidak bisa negatif"
        datetime pickup_at "wajib"
        datetime return_at "wajib"
        datetime cancelled_at "kosong = masih aktif"
    }
```

## Aturan yang dijaga database
- `gear_id` adalah foreign key dengan `restrict on delete`: pesanan tidak bisa menunjuk alat yang tidak ada, dan alat yang punya pesanan tidak bisa dihapus.
- Semua kolom pesanan selain `cancelled_at` tidak boleh kosong.
- `quantity` bertipe unsigned.

## Keputusan
- Pesanan yang batal tidak dihapus, hanya diisi `cancelled_at`, supaya riwayatnya masih ada.
- "Siap disewa" tidak disimpan sebagai kolom. Sistem menghitungnya dari `cleaning_done_at` + 1 jam, jadi alat siap otomatis tanpa owner menekan apa pun.
- Semua waktu disimpan dalam UTC.
