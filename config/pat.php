<?php

/**
 * Nilai bawaan saat Periode PAT baru dibuat pertama kali.
 * Periode berikutnya menyalin dari periode sebelumnya (snapshot).
 */
return [
    'bobot_hrd' => 30,
    'bobot_atasan' => 70,
    'persen_kuota' => 15,

    'criteria' => [
        'Orientasi Pelayanan & Inisiatif',
        'Integritas & Kejujuran',
        'Komitmen & Tanggung Jawab Kerja',
        'Disiplin',
        'Kerjasama & Team Work',
        'Kualitas Kerja',
    ],

    // batas bawah, tanpa celah antar grade
    'grades' => [
        ['grade' => 'A+', 'min_score' => 100, 'kenaikan_persen' => 9, 'keterangan' => 'Istimewa - Kenaikan Gaji 9%'],
        ['grade' => 'A', 'min_score' => 90, 'kenaikan_persen' => 8, 'keterangan' => 'Sangat Baik - Kenaikan Gaji 8%'],
        ['grade' => 'B', 'min_score' => 80, 'kenaikan_persen' => 7, 'keterangan' => 'Baik - Kenaikan Gaji 7%'],
        ['grade' => 'C', 'min_score' => 70, 'kenaikan_persen' => 5, 'keterangan' => 'Cukup - Kenaikan Gaji 5% & Pembinaan Melalui Training'],
        ['grade' => 'D', 'min_score' => 0, 'kenaikan_persen' => 0, 'keterangan' => 'Kurang - Tidak ada kenaikan Gaji & Pembinaan Melalui Training'],
    ],

    // kategori 'abnormal' dijumlah langsung; kategori 'sanksi' dijumlah lalu dikali 100
    'hrd_rules' => [
        ['rule_key' => 'pulang_cepat', 'label' => 'Pulang Cepat', 'kategori' => 'abnormal', 'bobot' => -0.1],
        ['rule_key' => 'izin_sakit', 'label' => 'Izin Sakit (Tanpa Surat Sakit)', 'kategori' => 'abnormal', 'bobot' => -0.1],
        ['rule_key' => 'datang_lambat', 'label' => 'Datang Lambat', 'kategori' => 'abnormal', 'bobot' => -0.25],
        ['rule_key' => 'no_work_no_pay', 'label' => 'No Work No Pay', 'kategori' => 'abnormal', 'bobot' => -0.25],
        ['rule_key' => 'alpa', 'label' => 'Alpa/Mangkir', 'kategori' => 'abnormal', 'bobot' => -0.3],
        ['rule_key' => 'surat_perhatian', 'label' => 'Surat Perhatian', 'kategori' => 'sanksi', 'bobot' => -0.1],
        ['rule_key' => 'sp1', 'label' => 'Surat Peringatan 1', 'kategori' => 'sanksi', 'bobot' => -0.5],
        ['rule_key' => 'sp2', 'label' => 'Surat Peringatan II', 'kategori' => 'sanksi', 'bobot' => -0.75],
        ['rule_key' => 'sp3', 'label' => 'Surat Peringatan III', 'kategori' => 'sanksi', 'bobot' => -1],
    ],
];
