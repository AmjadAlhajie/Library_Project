<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WalletBalanceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_wallet_endpoint_returns_existing_nonzero_balance_without_creating_another_wallet(): void
    {
        $user = User::create([
            'name' => 'Wallet Customer',
            'phone' => '0912345678',
            'email' => 'wallet@example.com',
            'password' => 'password123',
        ]);
        $user->wallet()->create(['balance' => 45.75]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/wallet')
            ->assertOk()
            ->assertJson(['balance' => 45.75]);

        $this->assertDatabaseCount('wallets', 1);
    }
}
