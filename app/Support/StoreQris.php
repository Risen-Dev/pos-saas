<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Gambar QRIS milik toko sendiri (GoPay, ShopeePay, bank, dll.).
 * Disimpan di disk privat per tenant dan hanya disajikan lewat rute yang memeriksa tenant pengguna,
 * jadi satu toko tidak pernah bisa membuka QRIS toko lain. Uangnya langsung masuk ke toko;
 * GrowPOS hanya mencatat pembayarannya.
 */
final class StoreQris
{
    public const SETTING_KEY = 'store_qris_image';

    public const DISK = 'local';

    public const MAX_KB = 2048;

    public static function path(?int $tenantId): ?string
    {
        if (! $tenantId) {
            return null;
        }
        $path = Setting::where('tenant_id', $tenantId)->where('key', self::SETTING_KEY)->value('value');

        // Hanya jalur di folder tenant ini yang dipercaya, walau nilai setting berubah tidak wajar.
        return $path && str_starts_with($path, self::folder($tenantId).'/') && Storage::disk(self::DISK)->exists($path) ? $path : null;
    }

    /** URL gambar untuk tenant yang sedang masuk, dengan versi agar gambar baru tidak tertahan cache. */
    public static function url(?int $tenantId): ?string
    {
        $path = self::path($tenantId);

        return $path ? route('store-qris.show', ['v' => substr(md5($path), 0, 10)]) : null;
    }

    /** Simpan gambar baru dan hapus gambar lama. Mengembalikan true jika menggantikan gambar sebelumnya. */
    public static function replace(int $tenantId, UploadedFile $file): bool
    {
        $old = self::path($tenantId);
        $extension = match ($file->getMimeType()) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };
        $path = $file->storeAs(self::folder($tenantId), Str::uuid().'.'.$extension, self::DISK);
        Setting::updateOrCreate(['tenant_id' => $tenantId, 'key' => self::SETTING_KEY], ['value' => $path]);
        if ($old && $old !== $path) {
            Storage::disk(self::DISK)->delete($old);
        }

        return (bool) $old;
    }

    /** Hapus gambar. Mengembalikan false jika memang belum ada gambar. */
    public static function remove(int $tenantId): bool
    {
        $old = self::path($tenantId);
        Setting::where('tenant_id', $tenantId)->where('key', self::SETTING_KEY)->delete();
        if ($old) {
            Storage::disk(self::DISK)->delete($old);
        }

        return (bool) $old;
    }

    private static function folder(int $tenantId): string
    {
        return 'tenant-qris/'.$tenantId;
    }
}
