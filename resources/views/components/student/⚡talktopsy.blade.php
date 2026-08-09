<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Carbon\Carbon;

new class extends Component
{
    // Search & Filters
    public $search = '';
    public $affiliationFilter = '';

    // Info Modal
    public $showInfoModal = false;
    public $selectedPsyInfo = null;

    // Booking Modal
    public $showBookModal = false;
    public $selectedPsyId = null;
    public $selectedPsyName = '';
    public $availableDates = [];
    public $selectedDate = null;
    public $availableSlots = [];
    public $bookingType = 'Standard';
    public $callbackPhone = '';
    public $generatedTrackingCode = null;

    // Chat Modal
    public $showChatModal = false;
    public $chatType = 'Standard'; // 'Standard' or 'Anonymous'

    // Fetch Psychologists dynamically
    public function getPsychologistsProperty()
    {
        $query = DB::table('psychologists')->where('is_active', 1);

        if (!empty($this->search)) {
            $searchTerm = '%' . $this->search . '%';
            $query->where(function($q) use ($searchTerm) {
                $q->where('full_name', 'like', $searchTerm)
                  ->orWhere('specialization', 'like', $searchTerm);
            });
        }

        if (!empty($this->affiliationFilter)) {
            $query->where('affiliation_type', $this->affiliationFilter);
        }

        return $query->get();
    }

    public function viewMore($psyId)
    {
        $this->selectedPsyInfo = DB::table('psychologists')->where('id', $psyId)->first();
        if ($this->selectedPsyInfo) {
            $this->showInfoModal = true;
        }
    }

    // --- BOOKING LOGIC ---
    public function openBookModal($psyId)
    {
        $psy = DB::table('psychologists')->where('id', $psyId)->first();
        if ($psy) {
            $this->selectedPsyId = $psy->id;
            $this->selectedPsyName = $psy->full_name;
            
            $this->availableDates = DB::table('counselor_slots')
                ->where('psychologist_id', $psyId)
                ->where('is_booked', 0)
                ->where('slot_date', '>=', now()->toDateString())
                ->select('slot_date')->distinct()->orderBy('slot_date', 'asc')
                ->pluck('slot_date')->toArray();

            $this->selectedDate = null;
            $this->availableSlots = [];
            $this->generatedTrackingCode = null;
            $this->callbackPhone = '';
            $this->bookingType = 'Standard';
            
            $this->showBookModal = true;
        }
    }

    public function selectDate($date)
    {
        $this->selectedDate = $date;
        $this->availableSlots = DB::table('counselor_slots')
            ->where('psychologist_id', $this->selectedPsyId)
            ->where('slot_date', $date)
            ->where('is_booked', 0)
            ->orderBy('start_time', 'asc')->get();
    }

    public function bookSlot($slotId)
    {
        if ($this->bookingType === 'Anonymous') {
            $this->validate(['callbackPhone' => 'required|string|min:10|max:20']);
        }

        $slot = DB::table('counselor_slots')->where('id', $slotId)->where('is_booked', 0)->first();
        if (!$slot) {
            session()->flash('error', 'Sorry, this slot was just booked by someone else.');
            $this->selectDate($this->selectedDate);
            return;
        }

        $trackingCode = null;
        $studentId = null;
        $isAnonymous = 0;
        $alias = null;

        if ($this->bookingType === 'Anonymous') {
            $trackingCode = 'REQ-' . strtoupper(Str::random(4) . '-' . Str::random(4));
            $isAnonymous = 1;
            $alias = 'Anonymous-' . rand(1000, 9999);
        } else {
            $studentId = Auth::guard('student')->id() ?? Auth::id(); 
        }

        DB::table('counseling_requests')->insert([
            'student_id' => $studentId,
            'psychologist_id' => $this->selectedPsyId,
            'slot_id' => $slotId,
            'request_type' => 'Slot Booking',
            'is_anonymous' => $isAnonymous,
            'anonymous_alias' => $alias,
            'tracking_code' => $trackingCode,
            'callback_phone' => $this->bookingType === 'Anonymous' ? $this->callbackPhone : null,
            'status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('counselor_slots')->where('id', $slotId)->update(['is_booked' => 1]);

        if ($this->bookingType === 'Anonymous') {
            $this->generatedTrackingCode = $trackingCode;
        } else {
            session()->flash('success', 'Your session has been successfully booked!');
            $this->closeBookModal();
        }
    }

    // --- INSTANT CHAT LOGIC ---
    public function openChatModal($psyId)
    {
        $psy = DB::table('psychologists')->where('id', $psyId)->first();
        if ($psy) {
            $this->selectedPsyId = $psy->id;
            $this->selectedPsyName = $psy->full_name;
            $this->chatType = 'Standard';
            $this->showChatModal = true;
        }
    }

   public function initiateChat()
    {
        // Get the currently logged-in student
        $studentId = Auth::guard('student')->id() ?? Auth::id();

        if (!$studentId) {
            session()->flash('error', 'You must be logged in to chat.');
            return;
        }

        if ($this->chatType === 'Anonymous') {
            
            // 1. Generate the secure, one-way hash token using the Student ID + Psychologist ID
            $secureToken = hash_hmac('sha256', 'student_' . $studentId . '_psy_' . $this->selectedPsyId, config('app.key'));

            // 2. Find the existing anonymous session for this token, or create it
            $existingSession = DB::table('chat_sessions')
                ->where('anonymous_token', $secureToken)
                ->where('psychologist_id', $this->selectedPsyId)
                ->first();

            if ($existingSession) {
                $sessionId = $existingSession->id;
            } else {
                $sessionId = DB::table('chat_sessions')->insertGetId([
                    'student_id' => null, // 🔒 STRICTLY NULL to protect identity
                    'psychologist_id' => $this->selectedPsyId,
                    'teacher_id' => null,
                    'is_anonymous' => 1,
                    'anonymous_alias' => 'Student #' . rand(1000, 9999),
                    'anonymous_token' => $secureToken, // Store the hash here
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return redirect()->to('/psyanonymouschat/' . $sessionId);

        } else {
            
            // Standard Chat Logic (Identified)
            $existingSession = DB::table('chat_sessions')
                ->where('student_id', $studentId)
                ->where('psychologist_id', $this->selectedPsyId)
                ->first();

            if ($existingSession) {
                $sessionId = $existingSession->id;
            } else {
                $sessionId = DB::table('chat_sessions')->insertGetId([
                    'student_id' => $studentId,
                    'psychologist_id' => $this->selectedPsyId,
                    'teacher_id' => null,
                    'is_anonymous' => 0,
                    'anonymous_alias' => null,
                    'anonymous_token' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            return redirect()->to('/psystandardchat/' . $sessionId);
        }
    }

    public function closeModals()
    {
        $this->showInfoModal = false;
        $this->showBookModal = false;
        $this->showChatModal = false;
        $this->selectedPsyId = null;
        $this->generatedTrackingCode = null;
    }
};
?>

<div class="space-y-8 animate-fade-in-up pb-12 relative">
    
    <!-- Page Header -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-8 text-white shadow-xl relative overflow-hidden flex flex-col md:flex-row justify-between items-center border border-indigo-500/20">
        <div>
            <span class="bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 px-3 py-1 rounded-full text-xs font-semibold">🧠 Mental Health Support</span>
            <h1 class="text-3xl font-extrabold tracking-tight mt-2">Talk to a Psychologist</h1>
            <p class="text-slate-400 text-sm mt-1">Book a secure session or start an instant private chat with our trusted counselors.</p>
        </div>
        <div class="mt-4 md:mt-0 text-4xl bg-indigo-500/20 p-4 rounded-2xl border border-indigo-500/30">
            🛋️
        </div>
    </div>

    <!-- Search & Filter Toolbar -->
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="md:col-span-2 relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-400">🔍</span>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by name or specialization (e.g., Trauma, Stress)..." class="w-full bg-slate-50 border border-slate-300 rounded-xl pl-11 pr-4 py-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
            <select wire:model.live="affiliationFilter" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-indigo-500">
                <option value="">All Affiliations</option>
                <option value="In-House">Campus In-House</option>
                <option value="External">External Specialists</option>
            </select>
        </div>
    </div>

    <!-- Psychologists Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
        @forelse($this->psychologists as $psy)
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6 flex flex-col h-full hover:shadow-md transition-shadow relative overflow-hidden">
                
                <!-- Badge -->
                <div class="absolute top-4 right-4">
                    @if($psy->affiliation_type == 'In-House')
                        <span class="bg-emerald-100 text-emerald-700 text-[10px] font-bold px-2.5 py-1 rounded-full border border-emerald-200 uppercase tracking-wide">In-House</span>
                    @else
                        <span class="bg-blue-100 text-blue-700 text-[10px] font-bold px-2.5 py-1 rounded-full border border-blue-200 uppercase tracking-wide">External</span>
                    @endif
                </div>

                <!-- Avatar & Details -->
                <div class="flex items-center space-x-4 mb-4">
                    <div class="w-16 h-16 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl font-bold border border-indigo-100 flex-shrink-0">
                        {{ substr($psy->full_name, 0, 1) }}
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-900 leading-tight">{{ $psy->full_name }}</h3>
                        <p class="text-sm font-medium text-indigo-600 mt-0.5 whitespace-nowrap overflow-hidden text-ellipsis max-w-[180px]" title="{{ $psy->specialization }}">
                            {{ $psy->specialization ?? 'General Counseling' }}
                        </p>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="mt-auto pt-5 border-t border-slate-100 space-y-2">
                    <div class="grid grid-cols-2 gap-2">
                        <button wire:click="viewMore({{ $psy->id }})" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2 rounded-xl text-xs transition-colors w-full">
                            View Details
                        </button>
                        <button wire:click="openBookModal({{ $psy->id }})" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 font-bold py-2 rounded-xl text-xs transition-colors w-full">
                            📅 Book Slot
                        </button>
                    </div>
                    <button wire:click="openChatModal({{ $psy->id }})" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-2.5 rounded-xl text-xs shadow-md shadow-indigo-600/20 transition-colors w-full flex justify-center items-center">
                        💬 Start Instant Chat
                    </button>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-slate-50 border border-slate-200 rounded-3xl py-12 text-center text-slate-500">
                <span class="text-3xl block mb-2">🕵️‍♂️</span>
                No psychologists found matching your search criteria.
            </div>
        @endforelse
    </div>

    <!-- INFO MODAL -->
    @if($showInfoModal && $selectedPsyInfo)
        <div class="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
            <!-- (Info Modal Content remains identical) -->
            <div class="bg-white rounded-3xl shadow-2xl max-w-sm w-full overflow-hidden animate-scale-up">
                <div class="bg-slate-900 text-white px-6 py-5 flex items-center justify-between">
                    <h3 class="text-lg font-bold">Psychologist Details</h3>
                    <button wire:click="closeModals" class="text-slate-400 hover:text-white transition-colors">✕</button>
                </div>
                <div class="p-6 space-y-4">
                    <div class="text-center mb-6">
                        <div class="w-20 h-20 mx-auto rounded-3xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-3xl font-bold border border-indigo-100 mb-3">
                            {{ substr($selectedPsyInfo->full_name, 0, 1) }}
                        </div>
                        <h2 class="text-xl font-bold text-slate-900">{{ $selectedPsyInfo->full_name }}</h2>
                        <p class="text-sm text-indigo-600 font-semibold">{{ $selectedPsyInfo->specialization ?? 'General Counseling' }}</p>
                    </div>
                    <div class="bg-slate-50 rounded-2xl p-4 space-y-3 text-sm border border-slate-100">
                        <div class="flex justify-between items-center border-b border-slate-200 pb-2">
                            <span class="text-slate-500 font-semibold text-xs uppercase">Affiliation</span>
                            <span class="font-bold text-slate-800">{{ $selectedPsyInfo->affiliation_type }}</span>
                        </div>
                        <div class="flex justify-between items-center border-b border-slate-200 pb-2">
                            <span class="text-slate-500 font-semibold text-xs uppercase">Email</span>
                            <a href="mailto:{{ $selectedPsyInfo->email }}" class="font-bold text-indigo-600 hover:underline">{{ $selectedPsyInfo->email }}</a>
                        </div>
                        <div class="flex justify-between items-center">
                            <span class="text-slate-500 font-semibold text-xs uppercase">Phone</span>
                            <span class="font-bold text-slate-800">{{ $selectedPsyInfo->phone_number ?? 'Not provided' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- CHAT TYPE MODAL -->
    @if($showChatModal)
        <div class="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl shadow-2xl max-w-md w-full overflow-hidden animate-scale-up">
                
                <div class="bg-slate-900 text-white px-6 py-5 flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider">Start Chat</span>
                        <h3 class="text-xl font-bold mt-0.5">Dr. {{ $selectedPsyName }}</h3>
                    </div>
                    <button wire:click="closeModals" class="text-slate-400 hover:text-white transition-colors">✕</button>
                </div>

                <div class="p-6">
                    <h4 class="text-sm font-bold text-slate-800 uppercase tracking-wide mb-4">Choose Chat Privacy</h4>
                    
                    <div class="grid grid-cols-2 gap-3 mb-6">
                        <!-- Standard Option -->
                        <button wire:click="$set('chatType', 'Standard')" class="border-2 rounded-2xl p-4 text-center transition-all {{ $chatType === 'Standard' ? 'border-indigo-600 bg-indigo-50' : 'border-slate-200 hover:border-indigo-300 bg-white' }}">
                            <span class="text-3xl block mb-2">👤</span>
                            <span class="block font-bold text-sm text-slate-900">Standard</span>
                            <span class="block text-[10px] text-slate-500 mt-1">Counselor sees your name</span>
                        </button>
                        
                        <!-- Anonymous Option -->
                        <button wire:click="$set('chatType', 'Anonymous')" class="border-2 rounded-2xl p-4 text-center transition-all {{ $chatType === 'Anonymous' ? 'border-slate-800 bg-slate-900 text-white' : 'border-slate-200 hover:border-slate-400 bg-white' }}">
                            <span class="text-3xl block mb-2">🕵️</span>
                            <span class="block font-bold text-sm {{ $chatType === 'Anonymous' ? 'text-white' : 'text-slate-900' }}">Anonymous</span>
                            <span class="block text-[10px] {{ $chatType === 'Anonymous' ? 'text-slate-300' : 'text-slate-500' }} mt-1">Identity completely hidden</span>
                        </button>
                    </div>

                    @if($chatType === 'Anonymous')
                        <div class="bg-slate-100 text-slate-600 p-4 rounded-xl mb-6 text-xs leading-relaxed border border-slate-200">
                            <strong>Note:</strong> In Anonymous mode, you will be assigned a random alias (e.g. Student #4829). The system uses secure hashing to ensure your real identity is never exposed to the counselor or database admins.
                        </div>
                    @endif

                    <button wire:click="initiateChat" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-3.5 rounded-xl text-sm shadow-md transition-colors flex items-center justify-center">
                        <span wire:loading.remove wire:target="initiateChat">Enter Chat Room →</span>
                        <span wire:loading wire:target="initiateChat">Connecting...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <!-- BOOKING MODAL -->
    @if($showBookModal)
        <div class="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl shadow-2xl max-w-2xl w-full overflow-hidden animate-scale-up flex flex-col max-h-[90vh]">
                <!-- (Booking Modal content remains identical to previous version) -->
                <div class="bg-slate-900 text-white px-6 py-5 flex items-center justify-between shrink-0">
                    <div>
                        <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider">Book Session</span>
                        <h3 class="text-xl font-bold mt-0.5">Dr. {{ $selectedPsyName }}</h3>
                    </div>
                    <button wire:click="closeModals" class="text-slate-400 hover:text-white p-2 rounded-xl hover:bg-slate-800 transition-colors">✕</button>
                </div>

                <div class="overflow-y-auto p-6 flex-1">
                    @if(session()->has('error'))
                        <div class="bg-rose-50 border border-rose-200 text-rose-800 text-sm font-semibold p-4 rounded-xl mb-4">{{ session('error') }}</div>
                    @endif

                    @if($generatedTrackingCode)
                        <div class="text-center py-8">
                            <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center text-3xl mx-auto mb-4">✅</div>
                            <h2 class="text-2xl font-black text-slate-900 mb-2">Request Submitted</h2>
                            <p class="text-sm text-slate-600 mb-6 max-w-md mx-auto">Your anonymous booking is confirmed. Please save the tracking code below immediately. <strong class="text-rose-600">This is the only way to check your appointment status.</strong></p>
                            <div class="bg-slate-900 rounded-2xl p-6 border border-slate-800 inline-block">
                                <span class="text-xs text-slate-400 uppercase tracking-wider font-bold block mb-1">Your Secret Tracking Code</span>
                                <span class="text-3xl font-mono font-black text-emerald-400 tracking-widest">{{ $generatedTrackingCode }}</span>
                            </div>
                            <div class="mt-8">
                                <button wire:click="closeModals" class="bg-slate-200 hover:bg-slate-300 text-slate-800 font-bold px-6 py-3 rounded-xl transition-colors">I have saved my code</button>
                            </div>
                        </div>
                    @else
                        <div class="flex bg-slate-100 p-1 rounded-xl mb-6">
                            <button wire:click="$set('bookingType', 'Standard')" class="flex-1 py-2 text-sm font-bold rounded-lg transition-colors {{ $bookingType === 'Standard' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">Standard Booking</button>
                            <button wire:click="$set('bookingType', 'Anonymous')" class="flex-1 py-2 text-sm font-bold rounded-lg transition-colors flex items-center justify-center {{ $bookingType === 'Anonymous' ? 'bg-slate-800 text-white shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">🕵️ Anonymous (Method 1)</button>
                        </div>

                        @if($bookingType === 'Anonymous')
                            <div class="bg-slate-900 text-white p-4 rounded-xl mb-6 text-xs leading-relaxed border border-slate-700">
                                <strong class="text-amber-400">Privacy Notice:</strong> Using Anonymous Booking means your identity will be hidden from the counselor and admins. You will receive a <strong class="text-white">Secure Tracking Code</strong> to check your status later.
                            </div>
                        @endif

                        <div class="mb-6">
                            <h4 class="text-sm font-bold text-slate-800 uppercase tracking-wide mb-3">1. Select Available Date</h4>
                            @if(count($availableDates) > 0)
                                <div class="flex overflow-x-auto space-x-3 pb-2 scrollbar-hide">
                                    @foreach($availableDates as $date)
                                        @php $isSel = $selectedDate === $date; @endphp
                                        <button wire:click="selectDate('{{ $date }}')" class="shrink-0 relative border-2 px-4 py-3 rounded-2xl text-left transition-all {{ $isSel ? 'border-indigo-600 bg-indigo-50' : 'border-slate-200 bg-white hover:border-indigo-300' }}">
                                            <span class="absolute top-2 right-2 w-2.5 h-2.5 bg-emerald-500 rounded-full shadow-sm shadow-emerald-500/50"></span>
                                            <span class="block text-xs font-bold {{ $isSel ? 'text-indigo-800' : 'text-slate-500' }} uppercase">{{ \Carbon\Carbon::parse($date)->format('M') }}</span>
                                            <span class="block text-2xl font-black {{ $isSel ? 'text-indigo-600' : 'text-slate-900' }}">{{ \Carbon\Carbon::parse($date)->format('d') }}</span>
                                            <span class="block text-[10px] font-bold {{ $isSel ? 'text-indigo-800' : 'text-slate-400' }}">{{ \Carbon\Carbon::parse($date)->format('l') }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @else
                                <div class="bg-amber-50 border border-amber-200 text-amber-800 p-4 rounded-xl text-sm font-medium">This psychologist currently has no available time slots.</div>
                            @endif
                        </div>

                        @if($selectedDate)
                            <div class="border-t border-slate-100 pt-6 animate-fade-in-up">
                                <h4 class="text-sm font-bold text-slate-800 uppercase tracking-wide mb-3">2. Choose a Time Slot</h4>
                                @if($bookingType === 'Anonymous')
                                    <div class="mb-5">
                                        <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Callback Phone Number (Required) *</label>
                                        <input type="text" wire:model="callbackPhone" placeholder="Enter phone for safe contact..." class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-indigo-500">
                                        @error('callbackPhone') <span class="text-xs text-rose-500 font-bold mt-1 block">{{ $message }}</span> @enderror
                                    </div>
                                @endif

                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                                    @foreach($availableSlots as $slot)
                                        <button wire:click="bookSlot({{ $slot->id }})" class="group bg-white border border-slate-200 hover:border-emerald-500 hover:bg-emerald-50 rounded-xl p-3 text-center transition-all">
                                            <span class="block text-sm font-bold text-slate-800 group-hover:text-emerald-700">{{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }}</span>
                                            <span class="block text-xs text-slate-500 mt-0.5 group-hover:text-emerald-600">Confirm & Book →</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    @endif
</div>

<style>
    .animate-fade-in-up { animation: fadeInUp 0.3s ease-out forwards; }
    .animate-scale-up { animation: scaleUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes scaleUp { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
    .scrollbar-hide::-webkit-scrollbar { display: none; }
    .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
</style>