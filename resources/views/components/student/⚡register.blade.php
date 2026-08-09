<?php

use Livewire\Component;
use App\Models\Student;
use App\Models\Batch;
use Illuminate\Support\Facades\Hash;

new class extends Component
{
    // Form fields
    public $full_name = '';
    public $email = '';
    public $enrollment_no = '';
    public $batch_id = '';
    public $password = '';
    public $password_confirmation = '';

    // Data for dropdowns
    public $batches = [];

    public function mount()
    {
        // Load batches with their associated courses to show in the dropdown
        $this->batches = Batch::with('course')->orderBy('start_year', 'desc')->get();
    }

    public function register()
    {
        // 1. Validate the input
        $this->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:students,email',
            'enrollment_no' => 'required|string|max:50|unique:students,enrollment_no',
            'batch_id' => 'required|exists:batches,id',
            'password' => 'required|string|min:8|confirmed', // requires a password_confirmation field
        ]);

        // 2. Create the student record
        Student::create([
            'full_name' => $this->full_name,
            'email' => $this->email,
            'enrollment_no' => $this->enrollment_no,
            'batch_id' => $this->batch_id,
            'password' => Hash::make($this->password), // Hash the password securely!
        ]);

        // 3. Flash a success message to the session
        session()->flash('success', 'Registration successful! Please log in.');

        // 4. Redirect to the login view 
        // (Change '/student/login' to your actual login route, e.g., route('student.login'))
        return redirect('/studentlogin');
    }
};
?>

<div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-md w-full bg-white p-8 rounded-xl shadow-lg border border-gray-100">
        
        <!-- Header -->
        <div class="text-center mb-8">
            <h2 class="text-3xl font-bold text-indigo-950">🛡️ SafeCampus</h2>
            <p class="mt-2 text-sm text-gray-600">Student Registration Portal</p>
        </div>

        <!-- Registration Form -->
        <form wire:submit.prevent="register" class="space-y-5">
            
            <!-- Full Name -->
            <div>
                <label class="block text-sm font-medium text-gray-700">Full Name</label>
                <input 
                    type="text" 
                    wire:model="full_name" 
                    class="mt-1 w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
                    placeholder="e.g., Rahul Kumar"
                >
                @error('full_name') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
            </div>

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

            <!-- Enrollment Number -->
            <div>
                <label class="block text-sm font-medium text-gray-700">Enrollment / Register Number</label>
                <input 
                    type="text" 
                    wire:model="enrollment_no" 
                    class="mt-1 w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
                    placeholder="e.g., CS2024001"
                >
                @error('enrollment_no') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
            </div>

            <!-- Batch Dropdown -->
            <div>
                <label class="block text-sm font-medium text-gray-700">Select Batch</label>
                <select 
                    wire:model="batch_id" 
                    class="mt-1 w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
                >
                    <option value="">-- Choose your Batch & Course --</option>
                    @foreach($batches as $batch)
                        <option value="{{ $batch->id }}">
                            {{ $batch->course->name ?? 'Unknown Course' }} ({{ $batch->start_year }} - {{ $batch->end_year }})
                        </option>
                    @endforeach
                </select>
                @error('batch_id') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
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

            <!-- Confirm Password -->
            <div>
                <label class="block text-sm font-medium text-gray-700">Confirm Password</label>
                <input 
                    type="password" 
                    wire:model="password_confirmation" 
                    class="mt-1 w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500"
                    placeholder="••••••••"
                >
            </div>

            <!-- Submit Button -->
            <div class="pt-2">
                <button 
                    type="submit" 
                    class="w-full flex justify-center py-2.5 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition"
                >
                    Create Account
                </button>
            </div>
        </form>

        <!-- Redirect to Login Link -->
        <div class="mt-6 text-center">
            <p class="text-sm text-gray-600">
                Already have an account? 
                <!-- Adjust the href below to match your actual login URL -->
                <a href="/studentlogin" class="font-semibold text-indigo-600 hover:text-indigo-500 transition">
                    Login here
                </a>
            </p>
        </div>

    </div>
</div>