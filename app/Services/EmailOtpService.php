<?php

namespace App\Services;

use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class EmailOtpService
{
    public const EXPIRATION_SECONDS = 600;
    public const RESEND_COOLDOWN_SECONDS = 60;
    public const MAX_ATTEMPTS = 5;

    public function issue(User $user): array
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $now = now();

        EmailOtp::updateOrCreate(
            ['user_id' => $user->id],
            [
                'otp_hash' => Hash::make($otp),
                'expires_at' => $now->copy()->addSeconds(self::EXPIRATION_SECONDS),
                'resend_available_at' => $now->copy()->addSeconds(self::RESEND_COOLDOWN_SECONDS),
                'attempts' => 0,
                'used_at' => null,
            ],
        );

        return [
            'otp' => $otp,
            'expires_in_seconds' => self::EXPIRATION_SECONDS,
            'resend_available_in_seconds' => self::RESEND_COOLDOWN_SECONDS,
        ];
    }

    public function resendAvailable(EmailOtp $otp): int
    {
        return max(0, now()->diffInSeconds($otp->resend_available_at, false));
    }

    public function verify(User $user, string $otp): array
    {
        $record = EmailOtp::where('user_id', $user->id)
            ->whereNull('used_at')
            ->first();

        if (!$record) {
            return [
                'status' => 'otp_expired',
                'message' => 'Verification code has expired.',
                'http_status' => 422,
            ];
        }

        if ($record->expires_at->isPast()) {
            return [
                'status' => 'otp_expired',
                'message' => 'Verification code has expired.',
                'http_status' => 422,
            ];
        }

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            return [
                'status' => 'too_many_attempts',
                'message' => 'Too many verification attempts.',
                'http_status' => 429,
                'retry_after_seconds' => max(1, now()->diffInSeconds($record->expires_at, false)),
            ];
        }

        if (!Hash::check($otp, $record->otp_hash)) {
            $record->increment('attempts');
            $attemptsRemaining = max(0, self::MAX_ATTEMPTS - $record->attempts);

            return [
                'status' => 'invalid_otp',
                'message' => 'Invalid verification code.',
                'http_status' => 422,
                'attempts_remaining' => $attemptsRemaining,
            ];
        }

        $record->update(['used_at' => now()]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return [
            'status' => 'verified',
            'message' => 'Email verified successfully.',
            'http_status' => 200,
        ];
    }
}
