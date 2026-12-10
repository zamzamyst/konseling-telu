<?php

namespace App\Support;

// Laporan Looker Studio yang disematkan di halaman Analisis Lanjutan admin (LOOKER_EMBED_URL)
final class Looker
{
    /**
     * URL embed yang bersih, atau null bila belum diatur atau bentuknya tidak dikenal.
     * Nilai boleh URL saja atau seluruh kode <iframe> dari Looker Studio; hanya host Google dan jalur /embed/reporting/ yang diterima.
     */
    public static function urlEmbed(): ?string
    {
        $nilai = (string) config('services.looker.url', '');
        if (! preg_match('#https://(?:lookerstudio|datastudio)\.google\.com:?/embed/reporting/([0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12})/page/([A-Za-z0-9_-]{1,40})#i', $nilai, $m)) {
            return null;
        }

        return "https://lookerstudio.google.com/embed/reporting/$m[1]/page/$m[2]";
    }

    // Tautan untuk membuka laporan di tab baru (bukan versi embed)
    public static function urlBuka(): ?string
    {
        $embed = self::urlEmbed();

        return $embed ? str_replace('/embed/reporting/', '/reporting/', $embed) : null;
    }
}
