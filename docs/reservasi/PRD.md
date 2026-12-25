# PRD: Reservasi Alat

## Masalah
Pesanan sewa SummitGear masih dicatat di buku. Stok di aplikasi hanya menunjukkan jumlah alat yang dimiliki, bukan yang benar-benar siap disewa di tanggal tertentu. Akibatnya satu tenda bisa dijanjikan ke dua penyewa, atau dijanjikan padahal masih dicuci.

## Penggunanya siapa
Owner rental yang sudah login. Penyewa tidak memakai aplikasi ini langsung.

## Aturan bisnis
1. **Pembersihan dicatat owner, bukan jeda tetap.** Owner menandai alat yang sedang dibersihkan: seberapa kotor (ringan, sedang, berat) dan perkiraan tanggal dan jam selesai. Satu jam setelah waktu itu alat otomatis siap disewa lagi, owner tidak perlu menekan apa pun.
2. **Alat "perlu perbaikan" tidak bisa dipesan** sampai owner mengubah kondisinya lagi.
3. **Pesanan tidak bisa dibatalkan kalau sudah kurang dari 12 jam sebelum waktu ambil**, dan tidak ada pengembalian dana. Tepat 12 jam sebelumnya masih boleh.

## Acceptance criteria
1. Pesanan dengan stok cukup tersimpan (201) dan muncul di daftar.
2. Stok 3, sudah dipesan 2 di waktu yang sama: pesan 2 lagi ditolak (422) dan menyebut sisa 1; pesan 1 diterima.
3. Alat diperkirakan selesai dibersihkan jam 10.00: ambil jam 10.59 ditolak (422), ambil jam 11.00 diterima tanpa owner mengubah apa pun.
4. Alat "perlu perbaikan" ditolak (422); setelah kondisinya diubah ke "baik", pesanan yang sama diterima.
5. Batal 13 jam sebelum ambil berhasil dan stoknya kosong lagi; batal 11 jam sebelumnya ditolak (409).
6. Alat yang punya pesanan tidak bisa dihapus (409), bukan error 500.

## Out of scope
Pembayaran dan pengembalian dana otomatis (hanya keterangan di halaman), denda telat, mengubah pesanan, akun untuk penyewa, pembersihan per unit (satu catatan berlaku untuk seluruh stok alat itu).
