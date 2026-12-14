<?php

// Kontrak manifest MS60 Refactor Navigasi (Handoff Global):
// setiap halaman wajib punya image_key "p01".."p60" dan hanya 9 halaman ini yang memiliki objek ar.
// Tabel ini harus sama dengan AR_PLACEMENTS pada tests/Postman/extract_refactor.py.
const MANIFEST_AR_PLACEMENTS = [
    5 => ['ar_p05_an01', 'AN01', 'observation', 'Vuforia/Tubes_AR.xml', 'halaman5b'],
    11 => ['ar_p11_an02', 'AN02', 'observation', 'Vuforia/Tubes_AR.xml', 'halaman11a'],
    7 => ['ar_p07_an03', 'AN03', 'pra_ulasan', null, null],
    9 => ['ar_p09_an04', 'AN04', 'pra_ulasan', null, null],
    19 => ['ar_p19_an05', 'AN05', 'pra_ulasan', null, null],
    21 => ['ar_p21_an06', 'AN06', 'pra_ulasan', null, null],
    25 => ['ar_p25_netral', 'AN07', 'neutral', null, null],
    37 => ['ar_p37_pembentukan', 'AN07', 'material', null, null],
    39 => ['ar_p39_an08', 'AN08', 'material', null, null],
];

/**
 * Tolak manifest yang belum memuat image_key seluruh halaman atau penempatan AR yang tidak sesuai.
 * Melempar RuntimeException berisi halaman pertama yang tidak sesuai.
 */
function assert_manifest_contract(array $source): void
{
    foreach ($source['cases'] as $key => $draft) {
        $numbers = [];
        foreach ($draft['pages'] as $page) {
            $number = $page['number'];
            $numbers[] = $number;
            $expectedKey = sprintf('p%02d', $number);
            if (($page['image_key'] ?? null) !== $expectedKey) {
                throw new RuntimeException("image_key halaman {$number} pada {$key} harus {$expectedKey}.");
            }
            $expected = MANIFEST_AR_PLACEMENTS[$number] ?? null;
            $ar = $page['ar'] ?? null;
            $actual = $ar === null ? null : [$ar['placement_id'] ?? null, $ar['asset_id'] ?? null, $ar['mode'] ?? null,
                $ar['vuforia_db'] ?? null, $ar['vuforia_target'] ?? null];
            if ($actual !== $expected) {
                throw new RuntimeException("Penempatan AR halaman {$number} pada {$key} tidak sesuai Handoff Global.");
            }
        }
        if (count($numbers) !== count(array_unique($numbers)) || count($numbers) !== 58
            || array_diff(array_keys(MANIFEST_AR_PLACEMENTS), $numbers)) {
            throw new RuntimeException("Manifest {$key} harus memuat 58 halaman dan 9 penempatan AR lengkap.");
        }
        echo "Periksa {$key}: 58 halaman ber-image_key, 9 penempatan AR sesuai.\n";
    }
}
