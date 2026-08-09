<?php

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public $email = '';
    public $password = '';
    public $remember = false;

    public function login()
    {
        // 1. Validate the input
        $this->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        // 2. Attempt authentication using the 'teacher' guard
        $credentials = [
            'email' => $this->email,
            'password' => $this->password,
        ];

        if (Auth::guard('teacher')->attempt($credentials, $this->remember)) {
            // Authentication passed, regenerate session to prevent fixation attacks
            session()->regenerate();

            // Redirect to the teacher dashboard
            return redirect()->intended('/teacherhome');
        }

        // 3. If authentication fails, add an error to the email field
        $this->addError('email', 'The provided credentials do not match our records.');
        $this->password = ''; // Clear the password field for safety
    }
};
?>

<div class="min-h-screen bg-slate-50 flex flex-col justify-center py-12 sm:px-6 lg:px-8">
    
    <!-- Branding Header -->
    <div class="sm:mx-auto sm:w-full sm:max-w-md text-center">
        <div class="flex justify-center items-center mb-4">
            <span class="text-4xl mr-2">🛡️</span>
            <span class="text-slate-900 font-extrabold text-3xl tracking-tight">Safe<span class="text-indigo-600">Campus</span></span>
        </div>
        <h2 class="mt-2 text-center text-2xl font-bold text-slate-800 tracking-tight">
            Faculty & Mentor Portal
        </h2>
        <p class="mt-2 text-center text-sm text-slate-500">
            Sign in to manage your mentees and student chats.
        </p>
    </div>

    <!-- Login Card -->
    <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md animate-fade-in-up">
        <div class="bg-white py-8 px-4 shadow-xl shadow-slate-200/50 sm:rounded-2xl sm:px-10 border border-slate-100">
            
            <form wire:submit.prevent="login" class="space-y-6">
                
                <!-- Email Field -->
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700">
                        Institutional Email Address
                    </label>
                    <div class="mt-2 relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-slate-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z" />
                                <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z" />
                            </svg>
                        </div>
                        <input wire:model="email" id="email" name="email" type="email" autocomplete="email" required 
                               class="block w-full pl-10 border-slate-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm py-3 transition-colors {{ $errors->has('email') ? 'border-rose-300 text-rose-900 focus:ring-rose-500 focus:border-rose-500' : '' }}" 
                               placeholder="e.g., prof.name@college.edu">
                    </div>
                    @error('email') 
                        <p class="mt-2 text-sm text-rose-500 font-medium">{{ $message }}</p> 
                    @enderror
                </div>

                <!-- Password Field -->
                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700">
                        Password
                    </label>
                    <div class="mt-2 relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <svg class="h-5 w-5 text-slate-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <input wire:model="password" id="password" name="password" type="password" autocomplete="current-password" required 
                               class="block w-full pl-10 border-slate-300 rounded-xl focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm py-3 transition-colors" 
                               placeholder="••••••••">
                    </div>
                    @error('password') 
                        <p class="mt-2 text-sm text-rose-500 font-medium">{{ $message }}</p> 
                    @enderror
                </div>

                <!-- Remember Me & Forgot Password -->
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <input wire:model="remember" id="remember-me" name="remember-me" type="checkbox" 
                               class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-slate-300 rounded transition-colors">
                        <label for="remember-me" class="ml-2 block text-sm text-slate-600">
                            Remember me
                        </label>
                    </div>

                    <div class="text-sm">
                        <a href="#" class="font-semibold text-indigo-600 hover:text-indigo-500 transition-colors">
                            Forgot your password?
                        </a>
                    </div>
                </div>

                <!-- Submit Button -->
                <div>
                    <button type="submit" 
                            class="w-full flex justify-center items-center py-3 px-4 border border-transparent rounded-xl shadow-sm text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-all disabled:opacity-50 disabled:cursor-not-allowed"
                            wire:loading.attr="disabled"
                            wire:target="login">
                        
                        <span wire:loading.remove wire:target="login">Sign in to Portal</span>
                        
                        <!-- Loading State -->
                        <span wire:loading wire:target="login" class="flex items-center">
                            <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Authenticating...
                        </span>
                    </button>
                </div>
            </form>
            
        </div>
        
        <!-- Footer Info -->
        <p class="mt-8 text-center text-xs text-slate-400">
            Secure login provided by SafeCampus. <br>
            If you do not have an account, please contact the IT Administration.
        </p>
    </div>
</div>

<style>
    .animate-fade-in-up {
        animation: fadeInUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>