<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WalletController extends Controller
{
    public function customerBalance(Request $request)
    {
        $wallet = $request->user()->wallet()->firstOrCreate(
            [],
            ['balance' => 0]
        );

        return response()->json([
            'balance' => (float) $wallet->balance,
        ], 200);
    }

    public function customerTransactions(Request $request)
    {
        $wallet = $request->user()->wallet()->first();
        $transactions = $wallet
            ? $wallet->transactions()->latest()->paginate(20)
            : collect();

        return response()->json([
            'transactions' => $transactions,
        ], 200);
    }
    public function index()
    {
        $users = User::with('wallet')
            ->orderBy('name')
            ->get();

        $totalUsers = $users->count();
        $totalBalance = $users->sum(fn (User $user) => (float) ($user->wallet?->balance ?? 0));

        return view('admin.wallets', compact('users', 'totalUsers', 'totalBalance'));
    }

    public function deposit(Request $request, int $user_id)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:1',
        ]);

        $user = User::findOrFail($user_id);

        DB::transaction(function () use ($user, $validated) {
            $wallet = $user->wallet()->firstOrCreate([], [
                'balance'    => 0,
            ]);

            $lockedWallet = $user->wallet()->lockForUpdate()->first();
            $lockedWallet->increment('balance', $validated['amount']);
            $lockedWallet->refresh();
            $lockedWallet->transactions()->create([
                'type' => 'deposit',
                'amount' => $validated['amount'],
                'balance_after' => $lockedWallet->balance,
            ]);
        });

        return redirect()
            ->route('admin.wallets')
            ->with('success', "Deposited $" . number_format((float) $validated['amount'], 2) . " to {$user->name}'s wallet.");
    }
}
