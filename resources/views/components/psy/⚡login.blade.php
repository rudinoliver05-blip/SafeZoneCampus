<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public $email = '';
    public $password = '';
    public $remember = false;

    public function login()
    {
        $this->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);

        // Find psychologist in database
        $psychologist = DB::table('psychologists')->where('email', $this->email)->first();

        if (!$psychologist || !Hash::check($this->password, $psychologist->password)) {
            $this->addError('email', 'These credentials do not match our records.');
            return;
        }

        // Check if account is active
        if (isset($psychologist->is_active) && !$psychologist->is_active) {
            $this->addError('email', 'Your account has been deactivated. Please contact the administrator.');
            return;
        }

        // Log in using Laravel session manually or via custom guard
        Auth::guard('psychologist')->loginUsingId($psychologist->id, $this->remember);

        return redirect()->intended('/psydashboard');
    }
};
?>

<div class="min-h-screen flex items-center justify-center bg-slate-900 px-4 py-12">
    <div class="max-w-md w-full bg-slate-950 border border-purple-500/30 rounded-3xl p-8 shadow-2xl space-y-8">
        
        <!-- Header Logo -->
        <div class="text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-purple-500/10 border border-purple-500/30 text-3xl mb-4 shadow-inner">
                🩺
            </div>
            <h2 class="text-2xl font-bold text-white tracking-tight">Counselor Portal</h2>
            <p class="text-xs text-purple-400 mt-1 uppercase tracking-wider font-semibold">SafeCampus Mental Health & Support</p>
        </div>

        <form wire:submit.prevent="login" class="space-y-6">
            
            @error('email')
                <div class="bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs font-semibold p-3.5 rounded-xl text-center">
                    {{ $message }}
                </div>
            @enderror

            <!-- Email Address -->
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Email Address</label>
                <input type="email" wire:model="email" placeholder="counselor@safezone.edu" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm font-medium text-white placeholder-slate-600 focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
            </div>

            <!-- Password -->
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-2">Password</label>
                <input type="password" wire:model="password" placeholder="••••••••" required class="w-full bg-slate-900 border border-slate-700 rounded-xl px-4 py-3 text-sm font-medium text-white placeholder-slate-600 focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
            </div>

            <!-- Remember Me -->
            <div class="flex items-center justify-between text-xs">
                <label class="flex items-center text-slate-400 cursor-pointer">
                    <input type="checkbox" wire:model="remember" class="w-4 h-4 text-purple-600 bg-slate-900 border-slate-700 rounded focus:ring-purple-500">
                    <span class="ml-2">Remember me</span>
                </label>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="w-full bg-purple-600 hover:bg-purple-500 text-white font-bold py-3.5 px-4 rounded-xl text-sm shadow-lg shadow-purple-600/20 transition-all flex items-center justify-center">
                <span wire:loading.remove wire:target="login">Sign In to Dashboard</span>
                <span wire:loading wire:target="login">Authenticating...</span>
            </button>

        </form>

        <div class="text-center pt-4 border-t border-slate-900">
            <a href="/" class="text-xs text-slate-500 hover:text-slate-400 transition-colors">← Back to Main Home</a>
        </div>

    </div>
</div>