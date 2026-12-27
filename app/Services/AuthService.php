<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthService
{
    public function sendOtp(User $user, string $purpose): array
    {
        $result = DB::transaction(function () use ($user, $purpose) {

            $user = User::where('id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($purpose === 'email_verification' && $user->email_verified_at) {
                return ['already_verified' => true];
            }

            $lastOtp = $user->emailOtps()
                ->where('purpose', $purpose)
                ->latest()
                ->first();

            if ($lastOtp && $lastOtp->created_at->gt(now()->subSeconds(60))) {
                return ['too_soon' => true];
            }

            $otp = random_int(100000, 999999);

            $user->emailOtps()
                ->where('purpose', $purpose)
                ->delete();

            $emailOtp = $user->emailOtps()->create([
                'email' => $user->email,
                'otp_hash' => Hash::make($otp),
                'purpose' => $purpose,
                'expires_at' => now()->addMinutes(5),
                'attempts' => 0,
            ]);

            return [
                'otp' => $otp,
                'email' => $user->email,
                'otp_id' => $emailOtp->id,
                'subject' => $purpose === 'email_verification'
                    ? 'Email Verification Code'
                    : 'Password Reset Code',
            ];
        });

        if (isset($result['already_verified']) || isset($result['too_soon'])) {
            return $result;
        }

        $messageText = $purpose === 'email_verification'
            ? "Your email verification code is: {$result['otp']}. This code expires in 5 minutes."
            : "Your password reset code is: {$result['otp']}. This code expires in 5 minutes.";

        try {
            Mail::raw($messageText, function ($message) use ($result) {
                $message->to($result['email'])
                    ->subject($result['subject']);
            });
        } catch (\Throwable $e) {
            $user->emailOtps()
                ->where('id', $result['otp_id'])
                ->delete();

            return ['mail_failed' => true];
        }

        return ['sent' => true];
    }

    public function verifyOtp(User $user, string $otp, string $purpose): array
    {
        return DB::transaction(function () use ($user, $otp, $purpose) {

            $user = User::where('id', $user->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($purpose === 'email_verification' && $user->email_verified_at) {
                return ['already_verified' => true];
            }

            $emailOtp = $user->emailOtps()
                ->where('purpose', $purpose)
                ->whereNull('used_at')
                ->latest()
                ->lockForUpdate()
                ->first();

            if (!$emailOtp || $emailOtp->expires_at->isPast()) {
                return ['invalid_or_expired' => true];
            }

            if ($emailOtp->attempts >= 5) {
                return ['too_many_attempts' => true];
            }

            if (!Hash::check($otp, $emailOtp->otp_hash)) {
                $emailOtp->increment('attempts');

                return ['invalid_otp' => true];
            }

            
            if ($purpose === 'email_verification') {
                $emailOtp->update(['used_at' => now()]);
                $user->update(['email_verified_at' => now()]);
            }

            return ['verified' => true];
        });
    }

    public function resetPassword(User $user, string $otp, string $password): array
    {
        return DB::transaction(function () use ($user, $otp, $password) {
            
            $emailOtp = $user->emailOtps()
                ->where('purpose', 'password_reset')
                ->whereNull('used_at')
                ->latest()
                ->lockForUpdate()
                ->first();

            if (!$emailOtp || $emailOtp->expires_at->isPast()) {
                return ['invalid_or_expired' => true];
            }

            if ($emailOtp->attempts >= 5) {
                return ['too_many_attempts' => true];
            }

            if (!Hash::check($otp, $emailOtp->otp_hash)) {
                $emailOtp->increment('attempts');

                return ['invalid_otp' => true];
            }

            $user->update([
                'password' => Hash::make($password)
            ]);

            $emailOtp->update([
                'used_at' => now()
            ]);

            return ['success' => true];
        });
    }
}