<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

new class extends Component
{
    public $slot_date;
    public $start_time;
    public $end_time;
    
    public $editingSlotId = null;
    
    // Explicit array to hold the slots
    public $slotsList = []; 

    public function mount()
    {
        $this->resetFormDefaults();
        $this->loadSlots(); // Load slots when the page loads
    }

    // Function to explicitly load/refresh the slots
    public function loadSlots()
    {
        $psychologistId = Auth::guard('psychologist')->id();

        if ($psychologistId) {
            $this->slotsList = DB::table('counselor_slots')
                ->where('psychologist_id', $psychologistId)
                ->orderBy('slot_date', 'asc')
                ->orderBy('start_time', 'asc')
                ->get();
        }
    }

    public function resetFormDefaults()
    {
        $this->slot_date = Carbon::today()->format('Y-m-d');
        $this->start_time = '09:00';
        $this->end_time = '10:00';
        $this->editingSlotId = null;
    }

    public function saveSlot()
    {
        $this->validate([
            'slot_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required',
            'end_time' => 'required|after:start_time',
        ]);

        $psychologistId = Auth::guard('psychologist')->id();

        if ($this->editingSlotId) {
            // Update Existing Slot
            DB::table('counselor_slots')
                ->where('id', $this->editingSlotId)
                ->where('psychologist_id', $psychologistId)
                ->update([
                    'slot_date' => $this->slot_date,
                    'start_time' => $this->start_time,
                    'end_time' => $this->end_time,
                ]);

            session()->flash('success', 'Availability slot updated successfully!');
            $this->resetFormDefaults();

        } else {
            // Add New Slot
            DB::table('counselor_slots')->insert([
                'psychologist_id' => $psychologistId,
                'slot_date' => $this->slot_date,
                'start_time' => $this->start_time,
                'end_time' => $this->end_time,
                'is_booked' => 0,
                'created_at' => now(),
            ]);

            session()->flash('success', 'Availability slot added successfully!');
            
            $this->start_time = '';
            $this->end_time = '';
        }

        // Refresh the table data!
        $this->loadSlots(); 
    }

    public function editSlot($slotId)
    {
        $psychologistId = Auth::guard('psychologist')->id();

        $slot = DB::table('counselor_slots')
            ->where('id', $slotId)
            ->where('psychologist_id', $psychologistId)
            ->first();

        if ($slot) {
            if ($slot->is_booked) {
                session()->flash('error', 'Cannot edit a slot that has already been booked by a student.');
                return;
            }

            $this->editingSlotId = $slot->id;
            $this->slot_date = $slot->slot_date;
            $this->start_time = Carbon::parse($slot->start_time)->format('H:i');
            $this->end_time = Carbon::parse($slot->end_time)->format('H:i');
        }
    }

    public function cancelEdit()
    {
        $this->resetFormDefaults();
    }

    public function deleteSlot($slotId)
    {
        $psychologistId = Auth::guard('psychologist')->id();

        $slot = DB::table('counselor_slots')
            ->where('id', $slotId)
            ->where('psychologist_id', $psychologistId)
            ->first();

        if ($slot) {
            if ($slot->is_booked) {
                session()->flash('error', 'Cannot delete a slot that has already been booked by a student.');
                return;
            }

            DB::table('counselor_slots')->where('id', $slotId)->delete();
            
            if ($this->editingSlotId == $slotId) {
                $this->resetFormDefaults();
            }

            session()->flash('success', 'Slot removed successfully.');
            
            // Refresh the table data!
            $this->loadSlots();
        }
    }
};
?>

<div class="space-y-8 animate-fade-in-up pb-12">
    
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-purple-950 to-slate-900 rounded-3xl p-8 text-white shadow-xl flex flex-col md:flex-row justify-between items-center border border-purple-500/25">
        <div>
            <span class="bg-purple-500/20 border border-purple-400/30 text-purple-300 px-3 py-1 rounded-full text-xs font-semibold">⏰ Availability Management</span>
            <h1 class="text-3xl font-extrabold tracking-tight mt-2">Manage Consultation Slots</h1>
            <p class="text-slate-400 text-sm mt-1">Set your available counseling hours for student booking requests.</p>
        </div>
        <div class="mt-4 md:mt-0 text-4xl bg-purple-500/20 p-4 rounded-2xl border border-purple-500/30">
            📅
        </div>
    </div>

    @if(session()->has('success'))
        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold p-4 rounded-2xl flex items-center shadow-sm">
            <span class="text-lg mr-2">✅</span> {{ session('success') }}
        </div>
    @endif

    @if(session()->has('error'))
        <div class="bg-rose-50 border border-rose-200 text-rose-800 text-sm font-semibold p-4 rounded-2xl flex items-center shadow-sm">
            <span class="text-lg mr-2">⚠️</span> {{ session('error') }}
        </div>
    @endif

    <!-- ADD / EDIT SLOT FORM CARD -->
    <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden p-6 lg:p-8 relative">
        @if($editingSlotId)
            <div class="absolute top-0 left-0 w-full h-1 bg-amber-400"></div>
        @endif

        <h2 class="text-base font-bold text-slate-800 mb-4">
            {{ $editingSlotId ? '✏️ Edit Time Slot' : '➕ Add New Available Time Slot' }}
        </h2>
        
        <form wire:submit.prevent="saveSlot" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-5 items-end">
            
            <!-- Date -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Date *</label>
                <input type="date" wire:model="slot_date" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-purple-500">
                @error('slot_date') <span class="text-xs text-rose-500 mt-1 font-medium block">{{ $message }}</span> @enderror
            </div>

            <!-- Start Time -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Start Time *</label>
                <input type="time" wire:model="start_time" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-purple-500">
                @error('start_time') <span class="text-xs text-rose-500 mt-1 font-medium block">{{ $message }}</span> @enderror
            </div>

            <!-- End Time -->
            <div>
                <label class="block text-xs font-bold text-slate-700 uppercase mb-2">End Time *</label>
                <input type="time" wire:model="end_time" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-sm font-medium text-slate-800 focus:ring-2 focus:ring-purple-500">
                @error('end_time') <span class="text-xs text-rose-500 mt-1 font-medium block">{{ $message }}</span> @enderror
            </div>

            <!-- Submit Buttons -->
            <div class="lg:col-span-2 flex items-center space-x-3">
                <button type="submit" class="flex-1 {{ $editingSlotId ? 'bg-amber-500 hover:bg-amber-400' : 'bg-purple-600 hover:bg-purple-500' }} text-white font-bold px-6 py-3.5 rounded-xl text-sm shadow-md transition-all flex items-center justify-center">
                    <span wire:loading.remove wire:target="saveSlot">
                        {{ $editingSlotId ? 'Update Slot' : '+ Add Slot' }}
                    </span>
                    <span wire:loading wire:target="saveSlot">Saving...</span>
                </button>
                
                @if($editingSlotId)
                    <button type="button" wire:click="cancelEdit" class="bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold px-6 py-3.5 rounded-xl text-sm shadow-sm transition-all flex-shrink-0">
                        Cancel
                    </button>
                @endif
            </div>

        </form>
    </div>

    <!-- EXISTING SLOTS LIST -->
    <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 bg-slate-50/50">
            <h2 class="text-base font-bold text-slate-800">Your Created Time Slots</h2>
            <p class="text-xs text-slate-500">Review your scheduled availability windows.</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-[11px] font-bold uppercase tracking-wider border-b border-slate-200">
                        <th class="py-3.5 px-6">Date</th>
                        <th class="py-3.5 px-6">Time Window</th>
                        <th class="py-3.5 px-6">Booking Status</th>
                        <th class="py-3.5 px-6 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($slotsList as $slot)
                        <tr class="hover:bg-slate-50/80 transition-colors {{ $editingSlotId == $slot->id ? 'bg-amber-50/30' : '' }}">
                            <td class="py-4 px-6 font-bold text-slate-800">
                                {{ \Carbon\Carbon::parse($slot->slot_date)->format('F j, Y') }}
                            </td>
                            <td class="py-4 px-6 font-medium text-slate-700">
                                {{ \Carbon\Carbon::parse($slot->start_time)->format('h:i A') }} - {{ \Carbon\Carbon::parse($slot->end_time)->format('h:i A') }}
                            </td>
                            <td class="py-4 px-6">
                                @if($slot->is_booked)
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold border bg-emerald-100 text-emerald-700 border-emerald-200">
                                        🔒 Booked by Student
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-xs font-semibold border bg-blue-100 text-blue-700 border-blue-200">
                                        🟢 Available
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-right">
                                @if(!$slot->is_booked)
                                    <div class="flex items-center justify-end space-x-2">
                                        <button wire:click="editSlot({{ $slot->id }})" class="text-amber-600 hover:text-amber-900 font-semibold text-xs bg-amber-50 px-3 py-1.5 rounded-lg border border-amber-100 transition-colors">
                                            Edit
                                        </button>
                                        <button wire:click="deleteSlot({{ $slot->id }})" class="text-rose-600 hover:text-rose-900 font-semibold text-xs bg-rose-50 px-3 py-1.5 rounded-lg border border-rose-100 transition-colors">
                                            Delete
                                        </button>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400 font-medium italic">Locked</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-12 text-center text-slate-500">
                                No slots added yet. Use the form above to add your available consultation hours.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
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