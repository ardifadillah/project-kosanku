<?php

namespace App\Support;

/**
 * Helper untuk membuat tautan WhatsApp (wa.me) tanpa gateway/API key.
 */
class Whatsapp
{
    /**
     * Normalisasi nomor Indonesia menjadi format internasional (628...).
     */
    public static function nomor(string $noWa): string
    {
        $digits = preg_replace('/\D+/', '', $noWa) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    /**
     * Buat tautan wa.me untuk dibuka di tab baru.
     * Browser akan menampilkan tombol "Continue to Chat" yang membuka
     * WhatsApp Web / aplikasi WhatsApp.
     * Mengembalikan string kosong bila nomor tidak valid.
     */
    public static function link(string $noWa, string $pesan): string
    {
        $nomor = self::nomor($noWa);

        if ($nomor === '') {
            return '';
        }

        return 'https://wa.me/'.$nomor.'?text='.rawurlencode($pesan);
    }
}
