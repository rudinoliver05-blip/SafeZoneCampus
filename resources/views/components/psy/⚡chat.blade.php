<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public function getChatSessionsProperty()
    {
        $psyId = Auth::guard('psychologist')->id();

        $sessions = DB::table('chat_sessions')
            ->leftJoin('students', 'chat_sessions.student_id', '=', 'students.id')
            ->where('chat_sessions.psychologist_id', $psyId)
            ->select(
                'chat_sessions.*',
                'students.full_name as student_name',
                'students.enrollment_no'
            )
            ->orderBy('chat_sessions.updated_at', 'desc')
            ->get();

        foreach ($sessions as $session) {
            $session->unread_count = DB::table('chat_messages')
                ->where('chat_session_id', $session->id)
                ->where('sender_type', 'Student')
                ->where('is_read', 0)
                ->count();
        }

        return $sessions;
    }
};
?>

<div class="space-y-6 animate-fade-in-up pb-12">
    <!-- Header -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-8 text-white shadow-xl flex flex-col md:flex-row justify-between items-center border border-indigo-500/20">
        <div>
            <span class="bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 px-3 py-1 rounded-full text-xs font-semibold">💬 Messages</span>
            <h1 class="text-3xl font-extrabold tracking-tight mt-2">Active Chat Sessions</h1>
            <p class="text-slate-400 text-sm mt-1">Manage standard and anonymous conversations with students.</p>
        </div>
    </div>

    <!-- Chat Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" wire:poll.5s>
        @forelse($this->chatSessions as $session)
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6 flex flex-col h-full hover:shadow-md transition-shadow relative">
                
                @if($session->unread_count > 0)
                    <div class="absolute -top-3 -right-3 w-8 h-8 bg-rose-500 text-white rounded-full flex items-center justify-center font-black text-sm shadow-lg animate-bounce">
                        {{ $session->unread_count }}
                    </div>
                @endif

                <div class="flex items-center space-x-4 mb-4">
                    @if($session->is_anonymous)
                        <div class="w-14 h-14 rounded-2xl bg-slate-900 text-white flex items-center justify-center text-2xl shadow-inner flex-shrink-0">
                            🕵️
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">{{ $session->anonymous_alias }}</h3>
                            <span class="bg-slate-100 text-slate-600 text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wide">Anonymous</span>
                        </div>
                    @else
                        <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl font-black border border-indigo-100 flex-shrink-0">
                            {{ substr($session->student_name, 0, 1) }}
                        </div>
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">{{ $session->student_name }}</h3>
                            <span class="bg-indigo-50 text-indigo-600 text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wide">Standard • {{ $session->enrollment_no }}</span>
                        </div>
                    @endif
                </div>

                <div class="mt-auto pt-4 border-t border-slate-100">
                    <p class="text-xs text-slate-400 font-medium mb-3">Last Active: {{ \Carbon\Carbon::parse($session->updated_at)->diffForHumans() }}</p>
                    <a href="{{ route('psychologist.chat.room', $session->id) }}" class="block text-center bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-3 rounded-xl text-sm shadow-md transition-colors w-full">
                        Open Chat Room
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-slate-50 border border-slate-200 rounded-3xl py-16 text-center text-slate-500">
                <span class="text-4xl block mb-3">📭</span>
                <h3 class="text-lg font-bold text-slate-700">No active chats</h3>
                <p class="text-sm">When students initiate a chat, they will appear here.</p>
            </div>
        @endforelse
    </div>
</div>

<style>
    .animate-fade-in-up { animation: fadeInUp 0.3s ease-out forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
</style>