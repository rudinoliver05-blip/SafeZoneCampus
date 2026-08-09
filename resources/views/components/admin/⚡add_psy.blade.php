<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

new class extends Component
{
    public $full_name = '';
    public $email = '';
    public $phone_number = '';
    public $affiliation_type = 'In-House';
    public $specialization = '';
    public $password = '';
    public $password_confirmation = '';
    public $is_active = 1;

    public function save()
    {
        $this->validate([
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:psychologists,email',
            'phone_number' => 'nullable|string|max:20',
            'affiliation_type' => 'required|in:In-House,External',
            'specialization' => 'nullable|string|max:255',
            'password' => 'required|min:6|same:password_confirmation',
        ]);

        $data = [
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone_number' => $this->phone_number,
            'affiliation_type' => $this->affiliation_type,
            'specialization' => $this->specialization,
            'is_active' => $this->is_active ? 1 : 0,
            'password' => Hash::make($this->password),
        ];

        // Safely add timestamps only if the columns exist in your table schema
        if (Schema::hasColumn('psychologists', 'created_at')) {
            $data['created_at'] = now();
        }
        if (Schema::hasColumn('psychologists', 'updated_at')) {
            $data['updated_at'] = now();
        }

        DB::table('psychologists')->insert($data);

        session()->flash('success', 'Counselor / Psychologist successfully added to the system!');

        $this->reset();
        $this->affiliation_type = 'In-House';
        $this->is_active = 1;
    }
};
?>

<div class="max-w-4xl mx-auto space-y-6 animate-fade-in-up pb-12">
    
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-purple-950 to-slate-900 rounded-3xl p-8 text-white shadow-xl relative overflow-hidden flex items-center justify-between border border-purple-500/20">
        <div>
            <a href="/admin/dashboard" class="text-xs font-semibold text-purple-400 hover:text-purple-300 flex items-center mb-2">
                ← Back to Dashboard
            </a>
            <h1 class="text-2xl font-extrabold tracking-tight">Add New Counselor / Psychologist</h1>
            <p class="text-slate-400 text-sm mt-1">Register professional mental health support personnel into the platform.</p>
        </div>
        <div class="text-4xl bg-purple-500/20 p-4 rounded-2xl border border-purple-500/30 hidden sm:block">
            🩺
        </div>
    </div>

    <!-- Form Card -->
    <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
        <form wire:submit.prevent="save" class="p-8 space-y-6">

            @if(session()->has('success'))
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold p-4 rounded-2xl flex items-center shadow-sm">
                    <span class="text-lg mr-2">✅</span> {{ session('success') }}
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                
                <!-- Full Name -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Full Name *</label>
                    <input type="text" wire:model="full_name" placeholder="Dr. Jane Doe" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                    @error('full_name') <span class="text-xs text-rose-500 mt-1 font-medium block">{{ $message }}</span> @enderror
                </div>

                <!-- Email -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Email Address *</label>
                    <input type="email" wire:model="email" placeholder="jane.doe@safezone.edu" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                    @error('email') <span class="text-xs text-rose-500 mt-1 font-medium block">{{ $message }}</span> @enderror
                </div>

                <!-- Phone Number -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Phone Number</label>
                    <input type="text" wire:model="phone_number" placeholder="+1 (555) 019-2834" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                    @error('phone_number') <span class="text-xs text-rose-500 mt-1 font-medium block">{{ $message }}</span> @enderror
                </div>

                <!-- Affiliation Type -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Affiliation Type *</label>
                    <select wire:model="affiliation_type" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                        <option value="In-House">In-House</option>
                        <option value="External">External</option>
                    </select>
                    @error('affiliation_type') <span class="text-xs text-rose-500 mt-1 font-medium block">{{ $message }}</span> @enderror
                </div>

                <!-- Specialization -->
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Specialization</label>
                    <input type="text" wire:model="specialization" placeholder="e.g., Student Counseling, Stress Management, Trauma Support" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                    @error('specialization') <span class="text-xs text-rose-500 mt-1 font-medium block">{{ $message }}</span> @enderror
                </div>

                <!-- Password -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Password *</label>
                    <input type="password" wire:model="password" placeholder="••••••••" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                    @error('password') <span class="text-xs text-rose-500 mt-1 font-medium block">{{ $message }}</span> @enderror
                </div>

                <!-- Confirm Password -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Confirm Password *</label>
                    <input type="password" wire:model="password_confirmation" placeholder="••••••••" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                </div>

                <!-- Active Status Toggle -->
                <div class="md:col-span-2 flex items-center space-x-3 pt-2">
                    <input type="checkbox" wire:model="is_active" id="is_active" class="w-5 h-5 text-purple-600 border-slate-300 rounded focus:ring-purple-500">
                    <label for="is_active" class="text-sm font-bold text-slate-800">Active Status (Available for counseling bookings)</label>
                </div>

            </div>

            <!-- Form Actions -->
            <div class="flex items-center justify-end space-x-4 pt-6 border-t border-slate-100">
                <a href="/admin/dashboard" class="px-6 py-3 rounded-xl border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-50 transition-colors">
                    Cancel
                </a>
                <button type="submit" class="bg-purple-600 hover:bg-purple-500 text-white font-bold px-8 py-3 rounded-xl text-sm shadow-md transition-all flex items-center">
                    <span wire:loading.remove wire:target="save">Register Psychologist</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </button>
            </div>

        </form>
    </div>

</div>

<style>
    .animate-fade-in-up {
        animation: fadeInUp 0.4s ease-out forwards;
    }
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(15px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>