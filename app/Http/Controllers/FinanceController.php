<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Notifications\BankAccountChangedNotification;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Opsional jika ingin ditarik ke laporan detail kelak

class FinanceController extends Controller
{
    /** Hours a payout stays blocked after an existing bank account is replaced. */
    public const BANK_CHANGE_HOLD_HOURS = 24;

    /**
     * Menampilkan Halaman Utama Keuangan Tenant
     */
    public function index()
    {
        $tenantId = Auth::user()->tenant_id;

        // 1. Ambil data dompet/wallet tenant saat ini
        $wallet = DB::table('tenant_wallets')
            ->where('tenant_id', $tenantId)
            ->first();

        // 2. Jika tenant baru pertama kali buka menu ini dan dompet belum terdaftar di DB, buatkan otomatis
        if (! $wallet) {
            DB::table('tenant_wallets')->insertOrIgnore([
                'tenant_id' => $tenantId,
                'balance' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $wallet = DB::table('tenant_wallets')->where('tenant_id', $tenantId)->first();
        }

        // 3. Ambil riwayat pengajuan penarikan dana dari yang terbaru
        $withdrawals = DB::table('withdrawal_requests')
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'desc')
            ->get();

        return view('finance.index', compact('wallet', 'withdrawals'));
    }

    /**
     * Memproses Pengajuan Penarikan Dana (Withdrawal Request) via AJAX
     */
    public function withdraw(Request $request)
    {
        $data = $request->validate([
            'idempotency_key' => 'required|uuid',
            'amount' => 'required|integer|min:10000|max:999999999999',
        ]);

        $tenantId = Auth::user()->tenant_id;
        $amountToWithdraw = (int) $request->amount;

        try {
            return DB::transaction(function () use ($tenantId, $amountToWithdraw, $data) {

                $wallet = DB::table('tenant_wallets')
                    ->where('tenant_id', $tenantId)
                    ->lockForUpdate()
                    ->first();

                if (! $wallet) {
                    return response()->json(['success' => false, 'message' => 'Dompet toko tidak ditemukan.'], 404);
                }

                $existing = DB::table('withdrawal_requests')->where('tenant_id', $tenantId)->where('idempotency_key', $data['idempotency_key'])->first();
                if ($existing) {
                    abort_unless((int) $existing->amount === $amountToWithdraw, 409, 'Referensi pengajuan sudah digunakan untuk nominal berbeda.');

                    return response()->json(['success' => true, 'reference_number' => $existing->reference_number, 'message' => 'Pengajuan ini sudah tercatat.']);
                }

                if (empty($wallet->account_number)) {
                    return response()->json(['success' => false, 'message' => 'Informasi rekening bank tujuan belum dilengkapi.'], 422);
                }

                if ($wallet->bank_account_changed_at && now()->lt(Carbon::parse($wallet->bank_account_changed_at)->addHours(self::BANK_CHANGE_HOLD_HOURS))) {
                    return response()->json(['success' => false, 'message' => 'Rekening pencairan baru saja diubah. Demi keamanan, penarikan dapat diajukan '.self::BANK_CHANGE_HOLD_HOURS.' jam setelah perubahan.'], 423);
                }

                if ($wallet->balance < $amountToWithdraw) {
                    return response()->json(['success' => false, 'message' => 'Saldo Anda tidak mencukupi untuk melakukan penarikan ini.'], 422);
                }

                $referenceNumber = 'WDR-'.Str::ulid();

                DB::table('tenant_wallets')
                    ->where('tenant_id', $tenantId)
                    ->decrement('balance', $amountToWithdraw);

                // insert() melempar QueryException kalau reference_number bentrok
                // (sangat jarang, tapi karena kolomnya unique(), harus ditangani -
                // supaya kalau gagal, seluruh transaction di-rollback termasuk
                // decrement saldo di atas, bukan saldo kepotong tanpa record).
                DB::table('withdrawal_requests')->insert([
                    'tenant_id' => $tenantId,
                    'reference_number' => $referenceNumber,
                    'idempotency_key' => $data['idempotency_key'],
                    'bank_name' => $wallet->bank_name,
                    'account_number' => $wallet->account_number,
                    'account_name' => $wallet->account_name,
                    'amount' => $amountToWithdraw,
                    'platform_fee' => 0,
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Pengajuan penarikan berhasil didaftarkan.',
                    'reference_number' => $referenceNumber,
                ]);
            });
        } catch (QueryException $e) {
            // Transaction otomatis rollback oleh Laravel saat exception dilempar
            // di dalam DB::transaction(), jadi saldo TIDAK jadi terpotong.
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kendala sistem saat memproses pengajuan. Silakan coba lagi.',
            ], 500);
        }
    }

    /**
     * Menyimpan atau Memperbarui Pengaturan Rekening Bank Tenant
     */
    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'bank_name' => 'required|string|max:50',
            'account_number' => ['required', 'string', 'max:30', 'regex:/^[0-9]{5,30}$/'],
            'account_name' => 'required|string|max:100',
            'current_password' => ['required', 'string', 'current_password:web'],
        ], [
            'account_number.regex' => 'Nomor rekening hanya berisi angka, tanpa spasi atau strip.',
            'current_password.required' => 'Masukkan password akun Anda untuk mengubah rekening.',
            'current_password.current_password' => 'Password tidak sesuai. Akun yang masuk lewat Google dapat membuat password melalui menu Lupa password.',
        ]);

        $user = $request->user();
        $tenant = $user->tenant;

        try {
            $result = DB::transaction(function () use ($tenant, $data) {
                DB::table('tenant_wallets')->insertOrIgnore(['tenant_id' => $tenant->id, 'balance' => 0, 'created_at' => now(), 'updated_at' => now()]);
                $wallet = DB::table('tenant_wallets')->where('tenant_id', $tenant->id)->lockForUpdate()->first();
                $hadAccount = filled($wallet->account_number);
                $changed = $wallet->bank_name !== $data['bank_name']
                    || $wallet->account_number !== $data['account_number']
                    || $wallet->account_name !== $data['account_name'];
                if (! $changed) {
                    return ['changed' => false, 'first' => ! $hadAccount];
                }

                DB::table('tenant_wallets')->where('tenant_id', $tenant->id)->update([
                    'bank_name' => $data['bank_name'],
                    'account_number' => $data['account_number'],
                    'account_name' => $data['account_name'],
                    // The very first account is not a takeover risk; replacing one is.
                    'bank_account_changed_at' => $hadAccount ? now() : $wallet->bank_account_changed_at,
                    'updated_at' => now(),
                ]);

                return ['changed' => true, 'first' => ! $hadAccount];
            }, 3);
        } catch (QueryException $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Pengaturan rekening belum dapat disimpan. Silakan coba lagi.',
            ], 500);
        }

        if (! $result['changed']) {
            return response()->json(['success' => true, 'message' => 'Rekening tidak berubah.']);
        }

        $masked = str_repeat('•', max(0, strlen($data['account_number']) - 4)).substr($data['account_number'], -4);
        ActivityLog::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'action' => $result['first'] ? 'finance.bank_account.added' : 'finance.bank_account.changed',
            'description' => 'Rekening pencairan '.($result['first'] ? 'ditambahkan' : 'diubah').' ke '.$data['bank_name'].' '.$masked.' a.n. '.$data['account_name'],
        ]);

        $owner = $tenant->owner;
        if ($owner) {
            try {
                $owner->notify(new BankAccountChangedNotification(
                    $tenant->name, $data['bank_name'], $masked, $data['account_name'],
                    $user->name, $result['first'], self::BANK_CHANGE_HOLD_HOURS, (string) $request->ip(),
                ));
            } catch (\Throwable $e) {
                // The change is committed and logged; a mail outage must not hide that from the owner's screen.
                report($e);
            }
        }

        return response()->json([
            'success' => true,
            'message' => $result['first']
                ? 'Rekening pencairan berhasil disimpan.'
                : 'Rekening berhasil diubah. Penarikan dapat diajukan '.self::BANK_CHANGE_HOLD_HOURS.' jam lagi demi keamanan.',
        ]);
    }
}
