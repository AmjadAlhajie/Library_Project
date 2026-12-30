<?php

namespace Tests\Feature;

use App\Mail\EmailOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_verify_and_resend_contracts(): void
    {
        Mail::fake();

        $user = User::create([
            'name' => 'OTP Customer',
            'phone' => '0999000001',
            'email' => 'otp@example.com',
            'email_verified_at' => null,
            'password' => 'password123',
        ]);
        $user->profile()->create(['email' => 'otp@example.com']);

        $resend = $this->postJson('/api/resend-email-otp', [
            'email' => 'otp@example.com',
        ]);

        $resend->assertOk()
            ->assertJson([
                'status' => 'otp_sent',
            ]);

        Mail::assertSent(EmailOtpMail::class);
        $knownOtp = Mail::sent(EmailOtpMail::class)->first()->otp;

        $verify = $this->postJson('/api/verify-email-otp', [
            'email' => 'otp@example.com',
            'otp' => $knownOtp,
        ]);

        $verify->assertOk()
            ->assertJson([
                'status' => 'verified',
                'verified' => true,
            ]);

        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->postJson('/api/login', [
            'phone' => '0999000001',
            'password' => 'password123',
        ])->assertOk()
            ->assertJsonStructure(['message', 'token']);

        $this->postJson('/api/resend-email-otp', [
            'email' => 'otp@example.com',
        ])->assertStatus(409)
            ->assertJsonPath('status', 'already_verified');
    }

    public function test_invalid_otp_returns_attempts_remaining(): void
    {
        $user = User::create([
            'name' => 'OTP Customer',
            'phone' => '0999000002',
            'email' => 'invalid@example.com',
            'email_verified_at' => null,
            'password' => 'password123',
        ]);

        $issued = app(\App\Services\EmailOtpService::class)->issue($user);
        $wrongOtp = $issued['otp'] === '000000' ? '000001' : '000000';

        $this->postJson('/api/verify-email-otp', [
            'email' => 'invalid@example.com',
            'otp' => $wrongOtp,
        ])
            ->assertStatus(422)
            ->assertJson([
                'status' => 'invalid_otp',
            ])
            ->assertJsonPath('attempts_remaining', 4);
    }

    public function test_otp_is_hashed_and_limited_to_five_attempts(): void
    {
        $user = User::create([
            'name' => 'Attempt Limit Customer',
            'phone' => '0999000003',
            'email' => 'attempts@example.com',
            'password' => 'password123',
        ]);

        $issued = app(\App\Services\EmailOtpService::class)->issue($user);
        $storedHash = $user->emailOtp()->firstOrFail()->otp_hash;
        $wrongOtp = $issued['otp'] === '000000' ? '000001' : '000000';
        $this->assertNotSame($issued['otp'], $storedHash);
        $this->assertTrue(Hash::check($issued['otp'], $storedHash));

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/verify-email-otp', [
                'email' => 'attempts@example.com',
                'otp' => $wrongOtp,
            ])->assertStatus(422)
                ->assertJsonPath('status', 'invalid_otp');
        }

        $this->postJson('/api/verify-email-otp', [
            'email' => 'attempts@example.com',
            'otp' => $wrongOtp,
        ])->assertStatus(429)
            ->assertJsonPath('status', 'too_many_attempts');
    }

    public function test_resend_obeys_the_sixty_second_cooldown(): void
    {
        $user = User::create([
            'name' => 'Cooldown Customer',
            'phone' => '0999000004',
            'email' => 'cooldown@example.com',
            'password' => 'password123',
        ]);
        app(\App\Services\EmailOtpService::class)->issue($user);

        $this->postJson('/api/resend-email-otp', [
            'email' => 'cooldown@example.com',
        ])->assertStatus(429)
            ->assertJsonPath('status', 'resend_cooldown')
            ->assertJsonStructure(['retry_after_seconds']);
    }
}
