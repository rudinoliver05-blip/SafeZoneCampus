<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

new class extends Component
{
    public function getStatsProperty()
    {
        $psyId = Auth::guard('psychologist')->id();

        return [
            // Count active chat sessions
            'active_chats' => DB::table('chat_sessions')
                ->where('psychologist_id', $psyId)
                ->count(),

            // Count pending slot booking requests
            'pending_requests' => DB::table('counseling_requests')
                ->where('psychologist_id', $psyId)
                ->where('status', 'Pending')
                ->count(),

            // Count upcoming booked slots
            'upcoming_sessions' => DB::table('counselor_slots')
                ->where('psychologist_id', $psyId)
                ->where('is_booked', 1)
                ->where('slot_date', '>=', now()->toDateString())
                ->count(),
        ];
    }

    public function getUpcomingAppointmentsProperty()
    {
        $psyId = Auth::guard('psychologist')->id();

        // Fetch upcoming booked slots paired with requests/students if available
        return DB::table('counselor_slots')
            ->leftJoin('counseling_requests', 'counselor_slots.id', '=', 'counseling_requests.slot_id')
            ->leftJoin('students', 'counseling_requests.student_id', '=', 'students.id')
            ->where('counselor_slots.psychologist_id', $psyId)
            ->where('counselor_slots.is_booked', 1)
            ->where('counselor_slots.slot_date', '>=', now()->toDateString())
            ->select(
                'counselor_slots.*',
                'counseling_requests.is_anonymous',
                'counseling_requests.anonymous_alias',
                'counseling_requests.callback_phone',
                'students.full_name as student_name',
                'students.enrollment_no'
            )
            ->orderBy('counselor_slots.slot_date', 'asc')
            ->orderBy('counselor_slots.start_time', 'asc')
            ->limit(5)
            ->get();
    }
};
?>

<div class="space-y-8 animate-fade-in-up pb-12">
    
    <!-- Welcome Header -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-8 text-white shadow-xl flex flex-col md:flex-row justify-between items-center border border-indigo-500/20">
        <div>
            <span class="bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 px-3 py-1 rounded-full text-xs font-semibold">👨‍⚕️ Counselor Portal</span>
            <h1 class="text-3xl font-extrabold tracking-tight mt-2">Welcome back, Dr. {{ Auth::guard('psychologist')->user()->full_name ?? 'Counselor' }}</h1>
            <p class="text-slate-400 text-sm mt-1">Here is an overview of your student mental health support metrics and upcoming schedule.</p>
        </div>
        <div class="mt-4 md:mt-0 flex space-x-3">
            <a href="{{ route('psychologist.chats') }}" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-5 py-3 rounded-2xl text-sm shadow-lg transition-all flex items-center space-x-2">
                <span>💬 View Messages</span>
            </a>
        </div>
    </div>

    <!-- Statistics Cards Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6" wire:poll.10s>
        
        <!-- Active Chats Card -->
        <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-200 flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Active Chat Rooms</p>
                <h3 class="text-3xl font-black text-slate-900 mt-1">{{ $this->stats['active_chats'] }}</h3>
                <a href="{{ route('psychologist.chats') }}" class="text-xs font-bold text-indigo-600 hover:underline mt-2 inline-block">Manage chats →</a>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl border border-indigo-100">
                💬
            </div>
        </div>

        <!-- Pending Requests Card -->
        <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-200 flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Pending Requests</p>
                <h3 class="text-3xl font-black text-slate-900 mt-1">{{ $this->stats['pending_requests'] }}</h3>
                <span class="text-xs font-medium text-slate-400 mt-2 block">Awaiting confirmation</span>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-2xl border border-amber-100">
                ⏳
            </div>
        </div>

        <!-- Upcoming Sessions Card -->
        <div class="bg-white rounded-3xl p-6 shadow-sm border border-slate-200 flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Upcoming Sessions</p>
                <h3 class="text-3xl font-black text-slate-900 mt-1">{{ $this->stats['upcoming_sessions'] }}</h3>
                <span class="text-xs font-medium text-slate-400 mt-2 block">Booked time slots</span>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl border border-emerald-100">
                📅
            </div>
        </div>
    </div>

    <!-- Upcoming Booked Appointments Section -->
    <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-lg font-bold text-slate-900">Upcoming Booked Sessions</h2>
            <span class="text-xs text-slate-400 font-medium">Next scheduled appointments</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-slate-100 text-xs font-bold text-slate-400 uppercase">
                        <th class="pb-3 px-4">Student / Alias</th>
                        <th class="pb-3 px-4">Date</th>
                        <th class="pb-3 px-4">Time Slot</th>
                        <th class="pb-3 px-4">Type</th>
                        <th class="pb-3 px-4">Contact / Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($this->upcomingAppointments as $apt)
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="py-4 px-4 font-bold text-slate-800">
                                @if($apt->is_anonymous)
                                    <span class="inline-flex items-center space-x-1 text-slate-900">
                                        <span>🕵️</span>
                                        <span>{{ $apt->anonymous_alias }}</span>
                                    </span>
                                @else
                                    {{ $apt->student_name }} <span class="text-xs text-slate-400 font-normal">({{ $apt->enrollment_no }})</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 font-medium text-slate-600">
                                {{ \Carbon\Carbon::parse($apt->slot_date)->format('M d, Y') }}
                            </td>
                            <td class="py-4 px-4 font-semibold text-indigo-600">
                                {{ \Carbon\Carbon::parse($apt->start_time)->format('h:i A') }}
                            </td>
                            <td class="py-4 px-4">
                                @if($apt->is_anonymous)
                                    <span class="bg-slate-100 text-slate-700 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase">Anonymous</span>
                                @else
                                    <span class="bg-indigo-50 text-indigo-700 text-[10px] font-bold px-2.5 py-1 rounded-full uppercase">Standard</span>
                                @endif
                            </td>
                            <td class="py-4 px-4 text-slate-500 text-xs font-medium">
                                @if($apt->callback_phone)
                                    📞 Phone: {{ $apt->callback_phone }}
                                @else
                                    Standard Platform Booking
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">
                                No upcoming appointments scheduled.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<style>
    .animate-fade-in-up { animation: fadeInUp 0.3s ease-out forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
</style>