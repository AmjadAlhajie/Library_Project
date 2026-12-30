<?php

namespace Tests\Feature;

use App\Mail\EmailOtpMail;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthenticationOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_schema_and_current_user_response_do_not_expose_role_or_location(): void
    {
        $this->assertFalse(Schema::hasColumn('users', 'role'));
        $this->assertFalse(Schema::hasColumn('users', 'location'));
        $this->assertFalse(Schema::hasColumn('orders', 'location'));

        $user = User::create([
            'name' => 'Schema Customer',
            'phone' => '0999000015',
            'email' => 'schema@example.com',
            'email_verified_at' => now(),
            'password' => 'secret123',
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonMissingPath('role')
            ->assertJsonMissingPath('location');
    }

    public function test_registration_returns_201_and_login_is_blocked_before_verification(): void
    {
        Mail::fake();

        $response = $this->postJson('/api/register', [
            'name' => 'New Customer',
            'phone' => '0999000010',
            'email' => 'new.customer@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertCreated()
            ->assertJson([
                'status' => 'otp_sent',
                'email' => 'new.customer@example.com',
            ])
            ->assertJsonMissing(['token']);

        $this->assertDatabaseHas('users', [
            'phone' => '0999000010',
            'email' => 'new.customer@example.com',
        ]);

        $this->assertDatabaseCount('profiles', 1);
        $this->assertDatabaseCount('carts', 1);
        $this->assertDatabaseCount('wallets', 1);

        $login = $this->postJson('/api/login', [
            'phone' => '0999000010',
            'password' => 'secret123',
        ]);

        $login->assertStatus(403)
            ->assertJson([
                'status' => 'email_not_verified',
                'email' => 'new.customer@example.com',
            ])
            ->assertJsonMissing(['token']);
    }

    public function test_duplicate_phone_and_email_are_rejected(): void
    {
        User::create([
            'name' => 'Existing',
            'phone' => '0999000011',
            'email' => 'existing@example.com',
            'email_verified_at' => now(),
            'password' => 'secret123',
        ]);

        $this->postJson('/api/register', [
            'name' => 'Duplicate',
            'phone' => '0999000011',
            'email' => 'existing@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['phone', 'email']);
    }

    public function test_verified_customer_can_login(): void
    {
        $customer = User::create([
            'name' => 'Verified Customer',
            'phone' => '0999000012',
            'email' => 'verified@example.com',
            'email_verified_at' => now(),
            'password' => 'secret123',
        ]);

        $customerLogin = $this->postJson('/api/login', [
            'phone' => '0999000012',
            'password' => 'secret123',
        ]);

        $customerLogin->assertOk()
            ->assertJsonStructure(['message', 'token']);
    }

    public function test_admin_can_login_without_otp_and_access_admin_apis(): void
    {
        $admin = Admin::create([
            'name' => 'admin',
            'phone' => '123456789',
            'password' => '12341234',
        ]);

        $adminLogin = $this->postJson('/api/admin/login', [
            'phone' => '123456789',
            'password' => '12341234',
        ]);
        $adminLogin->assertOk()
            ->assertJsonStructure(['message', 'token']);

        $this->withToken($adminLogin->json('token'))
            ->getJson('/api/admin/orders')
            ->assertOk();

        $this->post('/admin/login', [
            'phone' => '123456789',
            'password' => '12341234',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_customer_token_cannot_access_admin_apis(): void
    {
        $customer = User::create([
            'name' => 'Verified Customer',
            'phone' => '0999000016',
            'email' => 'verified-admin-denied@example.com',
            'email_verified_at' => now(),
            'password' => 'secret123',
        ]);
        $token = $customer->createToken('auth_token')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/admin/orders')
            ->assertForbidden();
    }

    public function test_profile_email_change_requires_new_verification(): void
    {
        Mail::fake();

        $customer = User::create([
            'name' => 'Profile Customer',
            'phone' => '0999000013',
            'email' => 'old@example.com',
            'email_verified_at' => now(),
            'password' => 'secret123',
        ]);
        $profile = $customer->profile()->create(['email' => 'old@example.com']);
        $customer->cart()->create();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/profile', [
                'email' => 'new@example.com',
            ])
            ->assertOk()
            ->assertJsonPath('verification.status', 'otp_sent')
            ->assertJsonPath('profile.email', 'new@example.com');

        $this->assertNull($customer->fresh()->email_verified_at);
        $this->assertSame('new@example.com', $customer->fresh()->email);
        $this->assertSame('new@example.com', $profile->fresh()->email);

        Mail::assertSent(EmailOtpMail::class);
    }

    public function test_logout_deletes_current_token(): void
    {
        $customer = User::create([
            'name' => 'Logout Customer',
            'phone' => '0999000014',
            'email' => 'logout@example.com',
            'email_verified_at' => now(),
            'password' => 'secret123',
        ]);

        $first = $customer->createToken('first')->plainTextToken;
        $second = $customer->createToken('second')->plainTextToken;

        $this->withToken($second)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJson(['message' => 'Logout Successful']);

        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($first)
            ->getJson('/api/user')
            ->assertOk();
    }
}
