<?php

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

new class extends Component
{
    // Form fields
    public $email = '';
    public $password = '';
    public $remember = false;

    public function login()
    {
        // 1. Validate inputs
        $this->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        // 2. Attempt authentication
        // Note: This uses a 'student' guard. See the setup instructions below.
        if (Auth::guard('student')->attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            
            // Prevent session fixation attacks
            session()->regenerate(); 

            // Redirect to the student dashboard
            return redirect()->intended('/home');
        }

        // 3. Handle failure
        throw ValidationException::withMessages([
            'email' => 'The provided credentials do not match our records.',
        ]);
    }
};
?>

<div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full bg-white p-8 rounded-xl shadow-lg border border-gray-100">
        
        <!-- Header -->
        <div class="text-center mb-8">
            <h2 class="text-3xl font-bold text-indigo-950">🛡️ SafeCampus</h2>
            <p class="mt-2 text-sm text-gray-600">Student Portal Login</p>
        </div>

        <!-- Flash Message (from Registration) -->
        @if (session()->has('success'))
            <div class="mb-6 p-4 bg-green-50 border-l-4 border-green-500 text-green-700 rounded-r-md text-sm">
                {{ session('success') }}
            </div>
        @endif

        <!-- Login Form -->
        <form wire:submit.prevent="login" class="space-y-6">
            
            <!-- Email -->
            <div>
                <label class="block text-sm font-medium text-gray-700">College Email</label>
                <input 
                    type="email" 
                    wire:model="email" 
                    class="mt-1 w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
                    placeholder="rahul@college.edu"
                >
                @error('email') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
            </div>

            <!-- Password -->
            <div>
                <label class="block text-sm font-medium text-gray-700">Password</label>
                <input 
                    type="password" 
                    wire:model="password" 
                    class="mt-1 w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
                    placeholder="••••••••"
                >
                @error('password') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
            </div>

            <!-- Remember Me & Forgot Password -->
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <input 
                        type="checkbox" 
                        wire:model="remember" 
                        class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded"
                    >
                    <label class="ml-2 block text-sm text-gray-900">
                        Remember me
                    </label>
                </div>

                <div class="text-sm">
                    <a href="#" class="font-medium text-indigo-600 hover:text-indigo-500 transition">
                        Forgot your password?
                    </a>
                </div>
            </div>

            <!-- Submit Button -->
            <div>
                <button 
                    type="submit" 
                    class="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition"
                >
                    Sign In
                </button>
            </div>
        </form>

        <!-- Redirect to Registration Link -->
        <div class="mt-6 text-center">
            <p class="text-sm text-gray-600">
                Don't have an account? 
                <!-- Adjust the href below to match your actual registration URL -->
                <a href="/register" class="font-semibold text-indigo-600 hover:text-indigo-500 transition">
                    Register here
                </a>
            </p>
        </div>

    </div>
</div>