<?php

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public $email = '';
    public $password = '';
    public $errorMessage = '';

    public function login()
    {
        $this->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // Attempt authentication using the dedicated 'admin' guard
        if (Auth::guard('admin')->attempt(['email' => $this->email, 'password' => $this->password])) {
            session()->regenerate();
            return redirect()->to('/admindashboard');
        }

        $this->errorMessage = 'Invalid administrator email or password.';
    }
};
?>

<div class="min-h-[80vh] flex items-center justify-center px-4">
    <div class="max-w-md w-full bg-slate-900 border border-slate-800 rounded-3xl p-8 shadow-2xl relative overflow-hidden">
        
        <!-- Background Glow -->
        <div class="absolute -top-24 -right-24 w-48 h-48 bg-indigo-600/20 rounded-full blur-2xl pointer-events-none"></div>

        <div class="relative z-10 space-y-6">
            
            <!-- Header -->
            <div class="text-center space-y-2">
                <span class="bg-indigo-500/10 border border-indigo-500/30 text-indigo-400 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider">
                    🔐 Admin Portal
                </span>
                <h2 class="text-2xl font-black text-white tracking-tight">Administrator Login</h2>
                <p class="text-slate-400 text-xs">Enter your administrative credentials to manage the platform.</p>
            </div>

            <!-- Error Banner -->
            @if($errorMessage)
                <div class="bg-rose-500/10 border border-rose-500/30 text-rose-400 text-xs font-semibold p-3.5 rounded-xl text-center">
                    {{ $errorMessage }}
                </div>
            @endif

            <!-- Login Form -->
            <form wire:submit.prevent="login" class="space-y-4">
                
                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Email Address</label>
                    <input type="email" wire:model="email" placeholder="admin@safezone.com" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-sm text-white placeholder-slate-600 focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition-all">
                    @error('email') <span class="text-rose-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-400 uppercase tracking-wider mb-1.5">Password</label>
                    <input type="password" wire:model="password" placeholder="••••••••" class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-sm text-white placeholder-slate-600 focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none transition-all">
                    @error('password') <span class="text-rose-500 text-[10px] font-bold mt-1 block">{{ $message }}</span> @enderror
                </div>

                <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-3.5 rounded-xl text-sm shadow-lg shadow-indigo-600/20 transition-all flex items-center justify-center space-x-2 mt-2">
                    <span wire:loading.remove wire:target="login">Sign In to Dashboard</span>
                    <span wire:loading wire:target="login">Authenticating...</span>
                </button>

            </form>

            <div class="text-center pt-2 border-t border-slate-800/80">
                <a href="/loginroutes" class="text-xs text-slate-500 hover:text-slate-300 transition-colors">← Back to Role Selection</a>
            </div>

        </div>

    </div>
</div>

<style>
    .animate-fade-in-up { animation: fadeInUp 0.4s ease-out forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
</style>