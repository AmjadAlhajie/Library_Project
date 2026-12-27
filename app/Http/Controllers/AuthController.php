<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\PersonalAccessToken;

use function Illuminate\Support\now;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $user=User::create([
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'location' => $request->location
        ]);

        $user->profile()->create();
        $user->cart()->create();
        $user->wallet()->create([
            'balance'    => 0,
        ]);

        $token=$user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Account Registered Successfully',
            'token' => $token
        ], 200);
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
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json([
            'message' => 'Logout Successful'
        ], 200);
    }

    public function sendOtp(Request $request, AuthService $authService)
    {
        $validated_data = $request->validate([
            'purpose' => 'required|in:email_verification,password_reset'
        ]);

        /** @var User $user */
        $user = Auth::user();

        $result = $authService->sendOtp(
            $user,
            $validated_data['purpose']
        );

        if (isset($result['already_verified'])) {
            return response()->json([
                'message' => 'The email has already verified!'
            ], 200);
        }

        if (isset($result['too_soon'])) {
            return response()->json([
                'message' => 'Please wait 60 seconds before requesting another OTP.'
            ], 429);
        }

        if (isset($result['mail_failed'])) {
            return response()->json([
                'message' => 'Failed to send OTP email.'
            ], 500);
        }

        return response()->json([
            'message' => 'OTP sent successfully.'
        ], 200);
    }

    public function verifyOtp(Request $request, AuthService $authService)
    {
        $validated_data = $request->validate([
            'otp' => 'required|string|size:6|regex:/^[0-9]{6}$/',
            'purpose' => 'required|in:email_verification'
        ]);

        /** @var User $user */
        $user = Auth::user();

        $result = $authService->verifyOtp(
            $user,
            $validated_data['otp'],
            'email_verification'
        );

        if (isset($result['already_verified'])) {
            return response()->json([
                'message' => 'The email has already verified!'
            ], 200);
        }

        if (isset($result['invalid_or_expired'])) {
            return response()->json([
                'message' => 'OTP is invalid or expired.'
            ], 422);
        }

        if (isset($result['too_many_attempts'])) {
            return response()->json([
                'message' => 'Too many attempts. Please request a new OTP.'
            ], 429);
        }

        if (isset($result['invalid_otp'])) {
            return response()->json([
                'message' => 'Invalid OTP.'
            ], 422);
        }

        return response()->json([
            'message' => 'Email verified successfully.'
        ], 200);
    }

    public function forgotPassword(Request $request, AuthService $authService)
    {
        $validated_data = $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $user = User::where('email', $validated_data['email'])->firstOrFail();

        $result = $authService->sendOtp($user, 'password_reset');

        if (isset($result['too_soon'])) {
            return response()->json([
                'message' => 'Please wait 60 seconds before requesting another OTP.'
            ], 429);
        }

        if (isset($result['mail_failed'])) {
            return response()->json([
                'message' => 'Failed to send OTP email.'
            ], 500);
        }

        return response()->json([
            'message' => 'Password reset OTP sent successfully.'
        ], 200);
    }

    public function verifyResetOtp(Request $request, AuthService $authService)
    {
        $validated_data = $request->validate([
            'email' => 'required|email|exists:users,email',
            'otp' => 'required|string|size:6|regex:/^[0-9]{6}$/',
        ]);

        $user = User::where('email', $validated_data['email'])->firstOrFail();

        $result = $authService->verifyOtp(
            $user,
            $validated_data['otp'],
            'password_reset'
        );

        if (isset($result['invalid_or_expired'])) {
            return response()->json([
                'message' => 'OTP is invalid or expired.'
            ], 422);
        }

        if (isset($result['too_many_attempts'])) {
            return response()->json([
                'message' => 'Too many attempts. Please request a new OTP.'
            ], 429);
        }

        if (isset($result['invalid_otp'])) {
            return response()->json([
                'message' => 'Invalid OTP.'
            ], 422);
        }

        return response()->json([
            'message' => 'OTP verified successfully.'
        ], 200);
    }

    public function resetPassword(Request $request, AuthService $authService)
    {
        $validated_data = $request->validate([
            'email' => 'required|email|exists:users,email',
            'otp' => 'required|string|size:6|regex:/^[0-9]{6}$/',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = User::where('email', $validated_data['email'])->firstOrFail();

        $result = $authService->resetPassword(
            $user,
            $validated_data['otp'],
            $validated_data['password']
        );

        if (isset($result['invalid_or_expired'])) {
            return response()->json([
                'message' => 'OTP is invalid or expired.'
            ], 422);
        }

        if (isset($result['too_many_attempts'])) {
            return response()->json([
                'message' => 'Too many attempts. Please request a new OTP.'
            ], 429);
        }

        if (isset($result['invalid_otp'])) {
            return response()->json([
                'message' => 'Invalid OTP.'
            ], 422);
        }

        return response()->json([
            'message' => 'Password reset successfully.'
        ], 200);
    }


}