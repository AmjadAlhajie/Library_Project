<?php

namespace App\Http\Controllers;

use App\Mail\EmailOtpMail;
use App\Models\User;
use App\Services\EmailOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class EmailOtpController extends Controller
{
    public function __construct(private readonly EmailOtpService $otpService)
    {
    }

    public function verify(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
            'otp' => 'required|string|regex:/^\d{6}$/',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)
            ->orWhereHas('profile', fn ($query) => $query->where('email', $email))
            ->first();

        if (!$user) {
            return response()->json([
                'message' => 'Unverified customer account not found.',
                'status' => 'account_not_found',
            ], 404);
        }

        if ($user->email_verified_at !== null) {
            return response()->json([
                'message' => 'Email is already verified.',
                'status' => 'already_verified',
            ], 409);
        }

        $result = $this->otpService->verify($user, $validated['otp']);

        $response = [
            'message' => $result['message'],
            'status' => $result['status'],
        ];

        if (isset($result['attempts_remaining'])) {
            $response['attempts_remaining'] = $result['attempts_remaining'];
        }

        if (isset($result['retry_after_seconds'])) {
            $response['retry_after_seconds'] = $result['retry_after_seconds'];
        }

        if ($result['status'] === 'verified') {
            $response['verified'] = true;
        }

        return response()->json($response, $result['http_status']);
    }

    public function resend(Request $request)
    {
        $validated = $request->validate([
            'email' => 'required|email|max:255',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)
            ->orWhereHas('profile', fn ($query) => $query->where('email', $email))
            ->first();

        if (!$user) {
            return response()->json([
                'message' => 'Unverified customer account not found.',
                'status' => 'account_not_found',
            ], 404);
        }

        if ($user->email_verified_at !== null) {
            return response()->json([
                'message' => 'Email is already verified.',
                'status' => 'already_verified',
            ], 409);
        }

        $existing = $user->emailOtp;
        if ($existing) {
            $retryAfter = $this->otpService->resendAvailable($existing);
            if ($retryAfter > 0) {
                return response()->json([
                    'message' => 'Please wait before requesting another OTP.',
                    'status' => 'resend_cooldown',
                    'retry_after_seconds' => $retryAfter,
                ], 429);
            }
        }

        $issued = $this->otpService->issue($user);

        try {
            Mail::to($email)->send(new EmailOtpMail($issued['otp']));
        } catch (\Throwable) {
            return response()->json([
                'message' => 'Verification email could not be sent.',
                'status' => 'email_delivery_failed',
            ], 503);
        }

        return response()->json([
            'message' => 'A new verification OTP has been sent.',
            'status' => 'otp_sent',
            'expires_in_seconds' => $issued['expires_in_seconds'],
            'resend_available_in_seconds' => $issued['resend_available_in_seconds'],
        ], 200);
    }
}
