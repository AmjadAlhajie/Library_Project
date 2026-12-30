<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use App\Mail\EmailOtpMail;
use App\Services\EmailOtpService;

class ProfileController extends Controller
{
    public function __construct(private readonly EmailOtpService $otpService)
    {
    }

    public function showMyProfile()
    {
        $user = Auth::user();
        $profile = $user->profile;

        return response()->json([
            'name' => $user->name,
            'phone' => $user->phone,
            'image' => $profile?->image,
            'email' => $user->email ?? $profile?->email
        ], 200);
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        $profile = $user->profile;
        $validated_data = $request->validate([
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'email' => 'nullable|email|max:255|unique:users,email,' . $user->id
        ]);

        $emailChanged = false;
        $newEmail = null;

        DB::transaction(function () use ($request, $user, $profile, $validated_data, &$emailChanged, &$newEmail) {
            if($request->hasFile('image'))
            {
                $validated_data['image'] = $request->file('image')->store('profiles_photos','public');

                if($profile->image)
                {
                    Storage::disk('public')->delete($profile->image);
                }

                $profile->image = $validated_data['image'];
            }

            if (array_key_exists('email', $validated_data) && $validated_data['email'] !== null) {
                $newEmail = strtolower(trim($validated_data['email']));
                $oldEmail = $user->email ?? $profile->email;
                $emailChanged = $newEmail !== strtolower((string) $oldEmail);

                if ($emailChanged) {
                    $user->email = $newEmail;
                    $user->email_verified_at = null;
                    $user->save();
                    $profile->email = $newEmail;
                }
            }

            $profile->fill(array_diff_key($validated_data, ['email' => true]));
            $profile->save();
        });

        $verification = null;

        if ($emailChanged) {
            $issued = $this->otpService->issue($user);

            try {
                Mail::to($newEmail)->send(new EmailOtpMail($issued['otp']));
                $verification = [
                    'required' => true,
                    'status' => 'otp_sent',
                    'email' => $newEmail,
                    'expires_in_seconds' => $issued['expires_in_seconds'],
                    'resend_available_in_seconds' => $issued['resend_available_in_seconds'],
                ];
            } catch (\Throwable) {
                $verification = [
                    'required' => true,
                    'status' => 'email_delivery_failed',
                    'email' => $newEmail,
                    'resend_available' => true,
                ];
            }
        }

        $response = [
            'message' => 'Profile updated successfully.',
            'profile' => $profile->fresh(),
        ];

        if ($verification !== null) {
            $response['verification'] = $verification;
        }

        return response()->json($response, 200);
    }
}
