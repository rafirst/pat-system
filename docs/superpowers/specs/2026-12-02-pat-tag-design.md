# Desain: Sistem Penilaian Akhir Tahun (PAT) — PT Tunas Auto Graha

Tanggal: 2026-12-02 · Status: DRAFT menunggu persetujuan

## 1. Maksud dan alasan
Saat ini HR meminta tiap head mengisi nilai bawahan lewat Excel dan chat satu-satu; prosesnya lambat, harus diingatkan berulang, dan file Excel rapuh (278 dari 290 baris di file PAT 2025 berisi #REF!). Sistem ini menggantikan siklus itu: head login, mengisi nilai bawahan langsung, nilai masuk ke HR; HR meninjau, bisa mengembalikan untuk revisi, lalu memfinalkan. Nilai PAT, grade, dan kenaikan gaji dihitung otomatis.

## 2. Tujuan / bukan tujuan / anti-tujuan
Tujuan: mempersingkat pengumpulan nilai; pengingat otomatis; progres terlihat HR; perhitungan otomatis sesuai Excel; histori per tahun.
Bukan tujuan (tahap ini): WhatsApp, KPI berbasis target, mengubah bobot lewat UI, payroll, absensi otomatis dari mesin.
Anti-tujuan: hasil tahun lalu berubah karena kriteria diubah; head melihat/mengubah nilai bawahan atasan lain; kuota grade A terlampaui.

## 3. Batasan tetap (dari skill tag-project & user)
- Laravel terbaru (stable), Livewire, Tailwind; Blade layout.
- MySQL via phpMyAdmin, Laragon, `http://PROJECT.test`; collation utf8mb4_unicode_ci; bukan SQLite.
- Font Toyota Type; topbar: logo Toyota kiri, logo TAG kanan.
- Email pengingat lewat SMTP Gmail (App Password), config di `.env`, dikirim lewat queue; reminder terjadwal via Laravel scheduler.
- Satu aplikasi (bukan microfrontends). Mengikuti skill laravel-best-practices.
- Paket yang tidak bisa dipasang di sandbox dilewati; user memasang sendiri di terminal Laragon, lalu menyalin zip hasil Claude ke project.

## 4. Pendekatan
A (dipilih user): snapshot kriteria, bobot, dan batas grade per Periode PAT. B: kriteria global (histori bisa rusak). C: nilai dalam JSON (sulit dilaporkan). Dipilih A karena menjaga histori benar sambil HR bebas mengubah kriteria untuk tahun berikutnya.

## 5. Peran
- Administrator: kelola akun (membuat akun head), impor data karyawan (format impor ditentukan), input/impor data HRD (jumlah abnormal absensi & SP per karyawan per periode).
- HR: kelola kriteria & pengaturan periode (buka/tutup, deadline, bobot, batas grade, pembulatan kuota), pantau progres, tinjau nilai, kembalikan untuk revisi, finalkan, lihat hasil & histori, nilai karyawan paling atas (tidak punya atasan).
- Head: hanya melihat & menilai bawahan langsungnya (kolom "Nama Atasan"); head juga dinilai atasannya (hirarki bertingkat).

## 6. Alur
Admin impor karyawan & data HRD → HR menyiapkan kriteria lalu membuka Periode (snapshot) → sistem email semua head → head mengisi nilai 6 kriteria per bawahan (skala 0–100) dan mengirim → HR tinjau; jika ada ketidaksesuaian, HR kembalikan (dengan catatan) → head revisi dan kirim ulang → HR finalkan → hasil dikunci dan masuk histori.
Status per penilaian: Draft → Dikirim → Dikembalikan → Dikirim → Final. Pengingat otomatis ke head yang belum selesai sampai deadline.

## 7. Rumus (disalin dari Excel PAT 2025)
- HRD: skor_abnormal = Σ(jumlah × bobot): Pulang Cepat −0,1; Izin Sakit tanpa surat −0,1; Datang Lambat −0,25; No Work No Pay −0,25; Alpa/Mangkir −0,3. skor_sanksi = Σ(jumlah × bobot): Surat Perhatian −0,1; SP1 −0,5; SP2 −0,75; SP3 −1; lalu ×100. Nilai HRD mentah = 100 + skor_abnormal + skor_sanksi×100; Nilai HRD = mentah × 0,5. (Contoh Excel: 100 − 2,75 − 60 = 37,25 → ×0,5 = 18,625.)
- Atasan: rata-rata biasa (tanpa bobot per kriteria) dari semua kriteria aktif periode × 0,5. Enam kriteria awal: Orientasi Pelayanan & Inisiatif; Integritas & Kejujuran; Komitmen & Tanggung Jawab Kerja; Disiplin; Kerjasama & Team Work; Kualitas Kerja. Jumlah kriteria tidak ditulis mati (HR bisa menambah) (contoh: 90,1667 → 45,0833).
- Nilai PAT = Nilai HRD + Nilai Atasan. Bobot 50:50 saat ini, disimpan per periode.
- Grade tanpa celah (batas bawah): A ≥ 91 (naik 8%); B ≥ 80 (6%); C ≥ 60 (4% + training); D < 60 (0% + training). Nilai tidak dibulatkan sebelum dicek.
- Kuota A: jumlah_A_maks = 15% × jumlah bawahan atasan itu, dibulatkan ke bawah dengan minimal 1 (bawaan; mode pembulatan adalah pengaturan periode). Sistem menolak pengiriman yang melebihi kuota.

## 8. Data (garis besar tabel MySQL)
users (role), employees (nama, cabang, jabatan, divisi, atasan_id, tanggal_masuk, gaji_terakhir opsional), periods (tahun, status, bobot_hrd, bobot_atasan, deadline, persen_kuota, mode_pembulatan), period_criteria (snapshot nama & urutan kriteria; tanpa bobot per kriteria), period_grades (snapshot batas grade & % kenaikan), period_hrd_rules (snapshot bobot abnormal/sanksi), hrd_inputs (karyawan × periode: jumlah tiap jenis), evaluations (periode, karyawan, penilai, status, catatan_kembali, waktu kirim), evaluation_scores (evaluasi × kriteria periode × nilai), results (nilai HRD, atasan, PAT, grade, % kenaikan, besaran kenaikan; dikunci saat Final).

## 9. Keputusan Claude (belum dikonfirmasi user — ditandai sebagai asumsi)
- Skala tiap kriteria 0–100 seperti Excel.
- Pengiriman per head (seluruh bawahan sekaligus); pengembalian oleh HR per karyawan dengan catatan.
- Nilai HRD tidak diizinkan di bawah 0 (dibatasi 0).
- Pemeriksaan kuota memakai grade hasil hitung penuh, sehingga data HRD harus lengkap sebelum periode dibuka.
- Gaji & besaran kenaikan hanya terlihat oleh HR dan Administrator; impor karyawan tidak mengubah gaji.
- Hanya satu periode aktif pada satu waktu.
- (Hasil builder check, keputusan Claude) Akun ↔ karyawan: `employees.user_id` nullable unik; Admin membuat akun head (email diisi Admin) dan menautkannya ke record karyawan. Karyawan paling atas dinilai oleh peran HR (penilai = HR, tanpa record karyawan).
- Saat Periode dibuka, daftar penilaian (karyawan, penilai) dibekukan; perubahan atasan/karyawan baru setelah itu tidak mengubah periode berjalan kecuali Admin/HR menyesuaikan manual. Koreksi data HRD diizinkan sampai Final dan hasil dihitung ulang.
- Histori dimulai dari PAT 2026; data 2025 (mayoritas #REF!) tidak diimpor kecuali diminta kemudian.

## 10. Diserahkan ke pembangun
Nama kolom persis, desain halaman, templat email, format file impor (kolom sesuai header Excel: NO, NAMA CABANG, Nama, Jabatan, Divisi, Nama Atasan, Tanggal Masuk, dst.), urutan pengerjaan.

## 11. Keputusan user setelah builder check (disetujui 2026-12-02)
- Identitas karyawan memakai ID Karyawan dan ID Atasan (bukan pencocokan nama); cabang memakai kode PLG, LLG, PRB, POL, TME, atau THO.
- Head tidak melihat data HRD maupun grade; kuota A diperiksa saat HR memfinalkan tim. Jika melebihi, tim tidak bisa difinalkan sampai HR mengembalikan penilaian untuk direvisi.
- Setelah deadline: pengingat tetap berjalan; head tidak bisa mengirim kecuali HR memberi perpanjangan; HR boleh mengisi atas nama head (tercatat di filled_by_user_id).
- Bobot, batas grade, dan bobot HRD tidak diubah lewat UI (bukan tujuan tahap ini); hanya kriteria, deadline, persen kuota dan mode pembulatan.
