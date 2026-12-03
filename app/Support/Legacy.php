<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Konstanta domain dan helper normalisasi data CoastAlert.
 */
final class Legacy
{
    public const JENIS = ['rob', 'abrasi'];

    public const JENIS_ANCAMAN = [
        'rob' => 'Banjir Rob',
        'abrasi' => 'Abrasi dan Gelombang Ekstrim',
    ];

    public const KATEGORI = ['Rendah', 'Sedang', 'Tinggi'];

    public const STATUS_KOORDINAT = ['perkiraan', 'referensi_lokasi', 'terverifikasi'];

    public const STATUS_LAPORAN = ['pending', 'diverifikasi', 'ditolak'];

    public const POLA_TANGGAL = '/^\d{4}-\d{2}-\d{2}(?: s\.d\. \d{4}-\d{2}-\d{2})?$/';

    /**
     * Konversi nilai numerik; nilai kosong menjadi null, angka 0 tetap 0.
     */
    public static function angka(mixed $nilai): int|float|null
    {
        if ($nilai === null) {
            return null;
        }

        if (is_string($nilai) && trim($nilai) === '') {
            return null;
        }

        if (is_string($nilai)) {
            $nilai = str_replace(',', '.', $nilai);
        }

        if (! is_numeric($nilai)) {
            return null;
        }

        $angka = (float) $nilai;

        return floor($angka) === $angka && $angka <= PHP_INT_MAX && $angka >= PHP_INT_MIN
            ? (int) $angka
            : $angka;
    }

    public static function boolean(mixed $nilai, bool $bawaan = false): bool
    {
        if ($nilai === null || $nilai === '') {
            return $bawaan;
        }

        return $nilai === true || $nilai === 1 || $nilai === '1' || $nilai === 'true';
    }

    public static function teks(mixed $nilai): string
    {
        return trim((string) ($nilai ?? ''));
    }

    /**
     * Samakan label ancaman agar varian lama seperti "Abrasi" tidak terpisah di grafik dan filter.
     */
    public static function jenisAncaman(string $jenis, mixed $nilai = null): string
    {
        $teks = self::teks($nilai);
        $baku = self::JENIS_ANCAMAN[$jenis] ?? '';

        if ($teks === '') {
            return $baku;
        }

        if ($jenis === 'abrasi' && (strcasecmp($teks, 'Abrasi') === 0 || strcasecmp($teks, self::JENIS_ANCAMAN['abrasi']) === 0)) {
            return self::JENIS_ANCAMAN['abrasi'];
        }

        if ($jenis === 'rob' && (strcasecmp($teks, 'rob') === 0 || strcasecmp($teks, self::JENIS_ANCAMAN['rob']) === 0)) {
            return self::JENIS_ANCAMAN['rob'];
        }

        return $teks;
    }

    public static function newId(string $prefix = 'id'): string
    {
        return $prefix.'_'.base_convert((string) (int) floor(microtime(true) * 1000), 10, 36)
            .Str::lower(Str::random(6));
    }

    /**
     * ID titik hasil verifikasi laporan dibuat deterministik agar tidak duplikat.
     */
    public static function idTitikLaporan(string $idLaporan): string
    {
        $idAman = preg_replace('/[^a-zA-Z0-9._-]/', '_', $idLaporan);
        $dasar = 'lpr_'.$idAman;

        if (strlen($dasar) <= 40) {
            return $dasar;
        }

        return 'lpr_'.substr(hash('sha256', $idLaporan), 0, 36);
    }
}
