<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Mail\EmailOtpMail;
use App\Models\User;
use App\Services\EmailOtpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    public function __construct(private readonly EmailOtpService $otpService)
    {
    }

    public function register(RegisterRequest $request)
    {
        $email = strtolower(trim($request->email));

        $user = DB::transaction(function () use ($request, $email) {
            $user = User::create([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $email,
                'email_verified_at' => null,
                'password' => Hash::make($request->password),
            ]);

            $user->profile()->create([
                'email' => $email,
            ]);
            $user->cart()->create();
            $user->wallet()->create([
                'balance' => 0,
            ]);

            return $user;
        });

        $issued = $this->otpService->issue($user);

        try {
            Mail::to($email)->send(new EmailOtpMail($issued['otp']));
        } catch (\Throwable) {
            return response()->json([
                'message' => 'Account created, but the verification email could not be sent.',
                'status' => 'email_delivery_failed',
                'email' => $email,
                'resend_available' => true,
            ], 201);
        }

        return response()->json([
            'message' => 'Registration successful. Verification OTP sent.',
            'status' => 'otp_sent',
            'email' => $email,
            'expires_in_seconds' => $issued['expires_in_seconds'],
            'resend_available_in_seconds' => $issued['resend_available_in_seconds'],
        ], 201);
    }

    public function login(LoginRequest $request)
    {
        if(!Auth::attempt($request->only('phone','password')))
        {
            return response()->json([
                'message' => 'Invalid phone number or password!'
            ], 401);
        }

        $user=User::where('phone',$request->phone)->firstOrFail();

        if ($user->email_verified_at === null) {
            Auth::logout();

            return response()->json([
                'message' => 'Email verification is required.',
                'status' => 'email_not_verified',
                'email' => $user->email ?? $user->profile?->email,
            ], 403);
        }

        $token=$user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login Successful',
            'token' => $token
        ], 200);
    }

    public function logout(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $user->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logout Successful'
        ], 200);
    }
}