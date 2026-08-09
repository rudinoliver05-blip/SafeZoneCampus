<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\On;

new class extends Component
{
    // Filters
    public $search = '';
    public $statusFilter = '';
    public $typeFilter = ''; // 'standard' or 'anonymous'

    // Security Modal State
    public $showPasswordModal = false;
    public $passwordInput = '';
    public $targetRequestId = null;
    
    // Revealed Code State
    public $revealedRequestId = null;
    public $revealedCode = null;

    // Student Details Modal State
    public $showStudentModal = false;
    public $selectedStudent = null;

    // Fetch Bookings Dynamically
    public function getBookingsProperty()
    {
        $psyId = Auth::guard('psychologist')->id();

        $query = DB::table('counseling_requests')
            ->leftJoin('counselor_slots', 'counseling_requests.slot_id', '=', 'counselor_slots.id')
            ->leftJoin('students', 'counseling_requests.student_id', '=', 'students.id')
            ->where('counseling_requests.psychologist_id', $psyId)
            ->select(
                'counseling_requests.*',
                'counselor_slots.slot_date',
                'counselor_slots.start_time',
                'counselor_slots.end_time',
                'students.full_name as student_name',
                'students.enrollment_no'
            );

        // Filter by Search (Alias or Student Name)
        if (!empty($this->search)) {
            $searchTerm = '%' . $this->search . '%';
            $query->where(function($q) use ($searchTerm) {
                $q->where('students.full_name', 'like', $searchTerm)
                  ->orWhere('counseling_requests.anonymous_alias', 'like', $searchTerm)
                  ->orWhere('students.enrollment_no', 'like', $searchTerm);
            });
        }

        // Filter by Status
        if (!empty($this->statusFilter)) {
            $query->where('counseling_requests.status', $this->statusFilter);
        }

        // Filter by Type
        if ($this->typeFilter === 'anonymous') {
            $query->where('counseling_requests.is_anonymous', 1);
        } elseif ($this->typeFilter === 'standard') {
            $query->where('counseling_requests.is_anonymous', 0);
        }

        // Order by upcoming slots first, then unresolved ones
        return $query->orderByRaw('ISNULL(counselor_slots.slot_date) ASC, counselor_slots.slot_date DESC')
                     ->get();
    }

    // --- STUDENT DETAILS LOGIC ---
   // --- STUDENT DETAILS LOGIC ---
    public function viewStudent($studentId = null)
    {
        if (!$studentId) {
            session()->flash('error', 'Student ID is missing for this record.');
            return;
        }

        $this->selectedStudent = DB::table('students')->where('id', $studentId)->first();
        
        if ($this->selectedStudent) {
            $this->showStudentModal = true;
        }
    }

    public function closeStudentModal()
    {
        $this->showStudentModal = false;
        $this->selectedStudent = null;
    }

    // --- ANONYMOUS TRACKING CODE LOGIC ---
    
    // 1. Prompt for Password
    public function promptForPassword($requestId)
    {
        $this->targetRequestId = $requestId;
        $this->passwordInput = '';
        $this->showPasswordModal = true;
    }

    // 2. Verify Password & Reveal
    public function verifyPassword()
    {
        $this->validate([
            'passwordInput' => 'required',
        ]);

        $psychologist = Auth::guard('psychologist')->user();

        if (Hash::check($this->passwordInput, $psychologist->password)) {
            // Password correct! Fetch the real code
            $request = DB::table('counseling_requests')->where('id', $this->targetRequestId)->first();
            
            if ($request && $request->is_anonymous) {
                $this->revealedRequestId = $request->id;
                $this->revealedCode = $request->tracking_code;
                $this->showPasswordModal = false;
                
                // Dispatch event to Alpine.js to start the 15-second countdown
                $this->dispatch('code-revealed');
            }
        } else {
            $this->addError('passwordInput', 'Incorrect password. Access denied.');
        }
    }

    // 3. Hide Code manually or after 15 seconds
    #[On('hide-code')]
    public function hideCode()
    {
        $this->revealedRequestId = null;
        $this->revealedCode = null;
        $this->targetRequestId = null;
    }

    // Quick Update Status
    public function updateStatus($id, $status)
    {
        DB::table('counseling_requests')->where('id', $id)->update([
            'status' => $status,
            'updated_at' => now(),
        ]);
        session()->flash('success', 'Booking status updated to ' . $status);
    }
};
?>

<div class="space-y-6 animate-fade-in-up pb-12 relative" 
     x-data="{ timer: 0, interval: null }"
     @code-revealed.window="
        timer = 15;
        clearInterval(interval);
        interval = setInterval(() => {
            timer--;
            if (timer <= 0) {
                clearInterval(interval);
                $wire.dispatch('hide-code');
            }
        }, 1000);
     ">
    
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-8 text-white shadow-xl flex flex-col md:flex-row justify-between items-center border border-indigo-500/20">
        <div>
            <span class="bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 px-3 py-1 rounded-full text-xs font-semibold">📅 Session Management</span>
            <h1 class="text-3xl font-extrabold tracking-tight mt-2">Student Bookings & Requests</h1>
            <p class="text-slate-400 text-sm mt-1">Manage your appointments, callbacks, and anonymous cases securely.</p>
        </div>
        <div class="mt-4 md:mt-0 text-4xl bg-indigo-500/20 p-4 rounded-2xl border border-indigo-500/30">
            🛋️
        </div>
    </div>

    @if(session()->has('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold p-4 rounded-2xl flex items-center shadow-sm">
            <span class="text-lg mr-2">✅</span> {{ session('success') }}
        </div>
    @endif

    <!-- FILTER & SEARCH TOOLBAR -->
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- Live Search -->
        <div class="lg:col-span-2 relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">🔍</span>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search student name, ID, or alias..." class="w-full bg-slate-50 border border-slate-300 rounded-xl pl-11 pr-4 py-2.5 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-indigo-500">
        </div>

        <!-- Privacy Filter -->
        <div>
            <select wire:model.live="typeFilter" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-indigo-500">
                <option value="">All Types</option>
                <option value="standard">Standard (Identified)</option>
                <option value="anonymous">Anonymous (Hidden Identity)</option>
            </select>
        </div>

        <!-- Status Filter -->
        <div>
            <select wire:model.live="statusFilter" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-indigo-500">
                <option value="">All Statuses</option>
                <option value="Pending">Pending</option>
                <option value="Confirmed">Confirmed</option>
                <option value="Completed">Completed</option>
                <option value="Cancelled">Cancelled</option>
            </select>
        </div>

    </div>

    <!-- BOOKINGS TABLE -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-[11px] font-bold uppercase tracking-wider border-b border-slate-200">
                        <th class="py-3.5 px-6">Date & Time</th>
                        <th class="py-3.5 px-6">Student / Requester</th>
                        <th class="py-3.5 px-6">Request Type</th>
                        <th class="py-3.5 px-6">Status</th>
                        <th class="py-3.5 px-6">Secure Tracking Code</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($this->bookings as $booking)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            
                            <!-- Date & Time -->
                            <td class="py-4 px-6">
                                @if($booking->slot_date)
                                    <span class="block font-bold text-slate-800">{{ \Carbon\Carbon::parse($booking->slot_date)->format('M j, Y') }}</span>
                                    <span class="block text-xs font-semibold text-indigo-600 mt-0.5">
                                        {{ \Carbon\Carbon::parse($booking->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($booking->end_time)->format('h:i A') }}
                                    </span>
                                @else
                                    <span class="px-2 py-1 bg-amber-50 text-amber-700 text-xs font-bold rounded-lg border border-amber-200">Callback Request</span>
                                @endif
                            </td>

                            <!-- Student Info & Tags -->
                            <td class="py-4 px-6">
                                @if($booking->is_anonymous)
                                    <div class="flex items-center space-x-2">
                                        <span class="text-xl">🕵️</span>
                                        <div>
                                            <span class="block font-bold text-slate-900">{{ $booking->anonymous_alias }}</span>
                                            <span class="inline-block mt-1 bg-slate-800 text-white text-[10px] font-bold px-2 py-0.5 rounded-full tracking-wide">ANONYMOUS</span>
                                        </div>
                                    </div>
                                @else
                                    <div class="flex items-start space-x-3">
                                        <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold text-xs shrink-0 mt-1">
                                            {{ substr($booking->student_name, 0, 1) }}
                                        </div>
                                        <div>
                                            <span class="block font-bold text-slate-900">{{ $booking->student_name }}</span>
                                            <div class="flex items-center space-x-2 mt-1">
                                                <span class="bg-indigo-100 text-indigo-700 text-[10px] font-bold px-2 py-0.5 rounded-full border border-indigo-200">STANDARD</span>
                                                <!-- View Details Button -->
                                               <!-- View Details Button -->
<button wire:click="viewStudent({{ $booking->student_id ?? 'null' }})" class="text-[10px] font-bold text-indigo-600 hover:text-indigo-800 hover:underline">
    View Details →
</button>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </td>

                            <!-- Request Type Details -->
                            <td class="py-4 px-6">
                                <span class="font-semibold text-slate-700">{{ $booking->request_type }}</span>
                                @if($booking->callback_phone)
                                    <span class="block text-xs text-slate-500 mt-1 font-mono bg-slate-100 px-2 py-1 rounded inline-block">📞 {{ $booking->callback_phone }}</span>
                                @endif
                            </td>

                            <!-- Status Dropdown (Quick Update) -->
                            <td class="py-4 px-6">
                                <select wire:change="updateStatus({{ $booking->id }}, $event.target.value)" 
                                        class="text-xs font-bold rounded-lg px-2 py-1 border focus:ring-2 focus:ring-indigo-500
                                        {{ $booking->status === 'Pending' ? 'bg-amber-50 text-amber-700 border-amber-200' : '' }}
                                        {{ $booking->status === 'Confirmed' ? 'bg-blue-50 text-blue-700 border-blue-200' : '' }}
                                        {{ $booking->status === 'Completed' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : '' }}
                                        {{ $booking->status === 'Cancelled' ? 'bg-rose-50 text-rose-700 border-rose-200' : '' }}
                                        ">
                                    <option value="Pending" {{ $booking->status === 'Pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="Confirmed" {{ $booking->status === 'Confirmed' ? 'selected' : '' }}>Confirmed</option>
                                    <option value="Completed" {{ $booking->status === 'Completed' ? 'selected' : '' }}>Completed</option>
                                    <option value="Cancelled" {{ $booking->status === 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                                </select>
                            </td>

                            <!-- Secure Tracking Code Column -->
                            <td class="py-4 px-6">
                                @if($booking->is_anonymous && $booking->tracking_code)
                                    
                                    @if($revealedRequestId === $booking->id)
                                        <!-- Code Revealed State -->
                                        <div class="relative group">
                                            <div class="bg-emerald-50 border border-emerald-500 rounded-lg px-3 py-2 text-center animate-pulse-border">
                                                <span class="block font-mono font-black text-emerald-700 text-sm tracking-widest">{{ $revealedCode }}</span>
                                                <span class="block text-[10px] text-emerald-600 font-bold mt-1" x-text="'Hiding in ' + timer + 's'"></span>
                                            </div>
                                        </div>
                                    @else
                                        <!-- Code Hidden/Scratched State -->
                                        <button wire:click="promptForPassword({{ $booking->id }})" 
                                                class="w-full relative overflow-hidden bg-slate-200 hover:bg-slate-300 border border-slate-300 rounded-lg px-3 py-2 text-center cursor-pointer transition-colors group">
                                            
                                            <!-- "Scratched" Texture Pattern -->
                                            <div class="absolute inset-0 opacity-40 mix-blend-multiply" style="background-image: repeating-linear-gradient(45deg, #cbd5e1 25%, transparent 25%, transparent 75%, #cbd5e1 75%, #cbd5e1), repeating-linear-gradient(45deg, #cbd5e1 25%, transparent 25%, transparent 75%, #cbd5e1 75%, #cbd5e1); background-size: 8px 8px; background-position: 0 0, 4px 4px;"></div>
                                            
                                            <span class="relative z-10 font-mono font-black text-slate-500 text-sm tracking-widest blur-[3px] select-none group-hover:blur-[2px] transition-all">XXXX-XXXX</span>
                                            
                                            <div class="absolute inset-0 flex items-center justify-center bg-slate-900/10 opacity-0 group-hover:opacity-100 transition-opacity z-20">
                                                <span class="bg-slate-900 text-white text-[10px] font-bold px-2 py-1 rounded shadow-lg">Click to Reveal 👁️</span>
                                            </div>
                                        </button>
                                    @endif

                                @else
                                    <span class="text-xs text-slate-400 font-medium italic">N/A (Standard)</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-500">
                                <span class="text-3xl block mb-2">📭</span>
                                No bookings found matching your criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- SECURITY PASSWORD MODAL -->
    @if($showPasswordModal)
        <div class="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl shadow-2xl max-w-sm w-full overflow-hidden animate-scale-up">
                
                <div class="bg-rose-600 text-white px-6 py-5 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="text-xl">🔐</span>
                        <h3 class="text-lg font-bold">Security Verification</h3>
                    </div>
                    <button wire:click="$set('showPasswordModal', false)" class="text-rose-200 hover:text-white transition-colors">✕</button>
                </div>
                
                <form wire:submit.prevent="verifyPassword" class="p-6">
                    <p class="text-xs font-semibold text-slate-500 mb-4 leading-relaxed">
                        To view this student's secure tracking code, you must re-enter your psychologist password. The code will only be visible for <strong class="text-rose-600">15 seconds</strong>.
                    </p>

                    <div class="mb-5">
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Your Password</label>
                        <input type="password" wire:model="passwordInput" placeholder="••••••••" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-medium text-slate-900 focus:ring-2 focus:ring-rose-500">
                        @error('passwordInput') <span class="text-xs text-rose-500 font-bold mt-1 block">{{ $message }}</span> @enderror
                    </div>

                    <div class="flex items-center space-x-3">
                        <button type="button" wire:click="$set('showPasswordModal', false)" class="flex-1 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 rounded-xl text-sm transition-colors">Cancel</button>
                        <button type="submit" class="flex-1 bg-rose-600 hover:bg-rose-500 text-white font-bold py-3 rounded-xl text-sm shadow-md transition-colors flex justify-center items-center">
                            <span wire:loading.remove wire:target="verifyPassword">Verify & Reveal</span>
                            <span wire:loading wire:target="verifyPassword">Checking...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- STUDENT DETAILS MODAL -->
    @if($showStudentModal && $selectedStudent)
        <div class="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl shadow-2xl max-w-sm w-full overflow-hidden animate-scale-up">
                <div class="bg-indigo-600 text-white px-6 py-5 flex items-center justify-between">
                    <div class="flex items-center space-x-2">
                        <span class="text-xl">🎓</span>
                        <h3 class="text-lg font-bold">Student Profile</h3>
                    </div>
                    <button wire:click="closeStudentModal" class="text-indigo-200 hover:text-white transition-colors">✕</button>
                </div>
                
                <div class="p-6">
                    <div class="text-center mb-6">
                        <div class="w-16 h-16 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-2xl font-bold mx-auto mb-3">
                            {{ substr($selectedStudent->full_name, 0, 1) }}
                        </div>
                        <h2 class="text-xl font-extrabold text-slate-900">{{ $selectedStudent->full_name }}</h2>
                        <p class="text-sm font-bold text-indigo-600 mt-1">{{ $selectedStudent->enrollment_no }}</p>
                    </div>

                    <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 space-y-3 text-sm">
                        <div class="flex justify-between items-center border-b border-slate-200 pb-2">
                            <span class="text-slate-500 font-semibold text-xs uppercase">Email</span>
                            <a href="mailto:{{ $selectedStudent->email }}" class="font-bold text-slate-800 hover:text-indigo-600 transition-colors">{{ $selectedStudent->email }}</a>
                        </div>
                        <div class="flex justify-between items-center">
    <span class="text-slate-500 font-semibold text-xs uppercase">Batch ID</span>
    <span class="font-bold text-slate-800">{{ $selectedStudent->batch_id ?? 'Not Assigned' }}</span>
</div>
                    </div>

                    <div class="mt-6 text-center">
                        <button wire:click="closeStudentModal" class="w-full bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 rounded-xl text-sm transition-colors">
                            Close Profile
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

</div>

<style>
    .animate-fade-in-up { animation: fadeInUp 0.4s ease-out forwards; }
    .animate-scale-up { animation: scaleUp 0.2s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
    .animate-pulse-border { animation: pulseBorder 1.5s infinite; }
    
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes scaleUp { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
    @keyframes pulseBorder {
        0% { border-color: rgb(16 185 129 / 1); box-shadow: 0 0 0 0px rgba(16, 185, 129, 0.4); }
        50% { border-color: rgb(52 211 153 / 1); box-shadow: 0 0 0 4px rgba(16, 185, 129, 0); }
        100% { border-color: rgb(16 185 129 / 1); box-shadow: 0 0 0 0px rgba(16, 185, 129, 0); }
    }
</style>