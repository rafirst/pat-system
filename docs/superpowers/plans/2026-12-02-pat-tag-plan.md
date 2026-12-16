# PAT TAG Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: superpowers:executing-plans. Dijalankan inline (native) karena user meminta langsung dikerjakan.

**Goal:** Aplikasi Laravel + Livewire + Tailwind untuk Penilaian Akhir Tahun TAG (Admin, HR, Head) sesuai spec.
**Architecture:** Satu aplikasi Laravel. Rumus murni di `App\Domain\Pat` (tanpa framework, diuji penuh). Service di `App\Services\Pat` membungkus DB. UI Livewire per peran. Snapshot kriteria/grade/aturan HRD per periode.
**Tech Stack:** Laravel terbaru, Livewire, Tailwind 4, MySQL, phpoffice/phpspreadsheet, SMTP Gmail via queue + scheduler.
**Spec:** docs/superpowers/specs/2026-12-02-pat-tag-design.md

## Global Constraints
- MySQL utf8mb4_unicode_ci; font Toyota Type; topbar logo Toyota kiri, TAG kanan; bobot 50:50; grade A>=91(8%), B>=80(6%), C>=60(4%), D<60(0%); kuota 15% bawaan mode floor_min1.
- Paket yang tidak bisa dipasang di sandbox dilewati; user memasang via Laragon (lihat SETUP.md).

## Review Focus
- Nilai tepat di batas grade (91, 80, 60) → batas bawah termasuk grade atas.
- Tim 1 bawahan → kuota minimal 1.
- Skor kriteria di luar 0–100 atau kosong → ditolak saat kirim.
- ID Atasan tidak ditemukan / ID Karyawan kembar saat impor → dilaporkan sebagai error baris.
- Head mengakses tim orang lain → 403.

## Tasks
1. Domain murni: PatCalculator, GradeResolver, QuotaCalculator + tests/Unit (angka dari Excel: HRD 18,625; atasan 45,0833; PAT 63,7083 = C).
2. Migrasi & model (users.role, employees, periods + snapshot, hrd_inputs, evaluations, scores, results, extensions).
3. Services: PeriodService (createDraft/open/close), EvaluationService (save/submit/deadline/canEdit), ResultCalculator, ReviewService (preview/return/finalizeTeam+kuota), NotificationService, importers.
4. Livewire UI per peran + layout/topbar/font + export + template unduhan.
5. Email pengingat + command `pat:remind` + jadwal harian.
6. SETUP.md, verifikasi (php -l, tes domain, build CSS), zip.
