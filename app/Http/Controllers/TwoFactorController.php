<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class TwoFactorController extends Controller
{
    /**
     * 2FA設定画面
     */
    public function show()
    {
        $user = Auth::user();
        $qrUrl = null;

        if ($user->two_factor_secret && !$user->two_factor_enabled) {
            $qrUrl = $this->generateQrUrl($user->two_factor_secret, $user->email);
        }

        return view('profile.two-factor', compact('user', 'qrUrl'));
    }

    /**
     * 2FA有効化開始（秘密鍵生成）
     */
    public function enable(Request $request)
    {
        $user = Auth::user();

        if (!$user->two_factor_secret) {
            $secret = $this->generateSecret();
            $user->update([
                'two_factor_secret' => $secret,
            ]);
        }

        $qrUrl = $this->generateQrUrl($user->two_factor_secret, $user->email);

        return view('profile.two-factor', compact('user', 'qrUrl'));
    }

    /**
     * TOTPコード確認して有効化確定
     */
    public function confirm(Request $request)
    {
        $request->validate(['code' => 'required|digits:6']);

        $user = Auth::user();

        if (!$user->two_factor_secret) {
            return back()->with('error', '2FAの設定が開始されていません');
        }

        if (!$this->verifyTotp($user->two_factor_secret, $request->code)) {
            return back()->withErrors(['code' => 'コードが正しくありません']);
        }

        $recoveryCodes = $this->generateRecoveryCodes();
        $user->update([
            'two_factor_enabled'       => true,
            'two_factor_recovery_codes' => json_encode($recoveryCodes),
        ]);

        return view('profile.two-factor-recovery', compact('recoveryCodes'));
    }

    /**
     * 2FA無効化
     */
    public function disable(Request $request)
    {
        $request->validate(['password' => 'required']);

        if (!Hash::check($request->password, Auth::user()->password)) {
            return back()->withErrors(['password' => 'パスワードが正しくありません']);
        }

        Auth::user()->update([
            'two_factor_secret'         => null,
            'two_factor_enabled'        => false,
            'two_factor_recovery_codes' => null,
        ]);

        return redirect()->route('profile.edit')->with('success', '2段階認証を無効にしました');
    }

    // ─── ヘルパー ───────────────────────────────────────────────

    private function generateSecret(): string
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        for ($i = 0; $i < 32; $i++) {
            $secret .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $secret;
    }

    private function generateQrUrl(string $secret, string $email): string
    {
        $issuer  = urlencode(config('app.name', 'フリマアプリ'));
        $account = urlencode($email);
        $otpauth = "otpauth://totp/{$issuer}:{$account}?secret={$secret}&issuer={$issuer}";
        return 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . urlencode($otpauth);
    }

    private function verifyTotp(string $secret, string $code): bool
    {
        // Base32デコード
        $base32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $decoded = '';
        $buffer = 0;
        $bitsLeft = 0;

        foreach (str_split(strtoupper($secret)) as $char) {
            $pos = strpos($base32, $char);
            if ($pos === false) continue;
            $buffer = ($buffer << 5) | $pos;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $decoded .= chr(($buffer >> ($bitsLeft - 8)) & 0xFF);
                $bitsLeft -= 8;
            }
        }

        // ±1ステップ（30秒）の範囲で検証
        $time = (int) floor(time() / 30);
        for ($i = -1; $i <= 1; $i++) {
            $t = pack('N*', 0) . pack('N*', $time + $i);
            $hash = hash_hmac('sha1', $t, $decoded, true);
            $offset = ord($hash[19]) & 0xF;
            $otp = (
                ((ord($hash[$offset]) & 0x7F) << 24) |
                ((ord($hash[$offset + 1]) & 0xFF) << 16) |
                ((ord($hash[$offset + 2]) & 0xFF) << 8) |
                (ord($hash[$offset + 3]) & 0xFF)
            ) % 1000000;

            if (str_pad((string) $otp, 6, '0', STR_PAD_LEFT) === $request->code ?? $code) {
                return true;
            }
        }
        return false;
    }

    private function generateRecoveryCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = bin2hex(random_bytes(5)) . '-' . bin2hex(random_bytes(5));
        }
        return $codes;
    }
}
