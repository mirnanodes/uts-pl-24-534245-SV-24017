# Rencana Pengerjaan: Reservasi Alat

Satu langkah = satu commit.

1. **Dokumen**: PRD.md, erd.md, openapi.yaml, plan.md. Belum ada kode.
2. **Tes**: ReservationTest.php berisi keenam acceptance criteria. Hasilnya harus merah.
3. **Database**: migrasi tabel reservations (foreign key ke gears, kolom wajib tidak boleh kosong), dua kolom pembersihan di gears, dan model Reservation.
4. **API**: daftar, buat, dan batalkan pesanan; catat pembersihan; tolak hapus alat yang punya pesanan. Tes jadi hijau tanpa diubah.
5. **Halaman Vue**: form dan daftar pesanan, tombol batal, isian pembersihan di form alat, plus menu "Reservasi".
