<?php

use Livewire\Component;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\ChatSession;

new class extends Component
{
    public $teacher;
    public $menteeCount = 0;
    public $unreadChatsCount = 0;
    public $recentChats = [];
    public $myMentees = [];

    public function mount()
    {
        $this->teacher = Auth::guard('teacher')->user();
        
        $this->loadDashboardData();
    }

    public function loadDashboardData()
    {
        // 1. Get total active mentees
        $this->menteeCount = DB::table('mentorships')
            ->where('teacher_id', $this->teacher->id)
            ->where('still_assigned', 1)
            ->count();

        // 2. Get unread messages count intended for this teacher
        $this->unreadChatsCount = DB::table('chat_messages')
            ->join('chat_sessions', 'chat_messages.chat_session_id', '=', 'chat_sessions.id')
            ->where('chat_sessions.teacher_id', $this->teacher->id)
            ->where('chat_messages.sender_type', 'Student')
            ->where('chat_messages.is_read', 0)
            ->count();

        // 3. Fetch Recent Mentees (Limit to 5 for the dashboard widget)
        $this->myMentees = DB::table('students')
            ->join('mentorships', 'students.id', '=', 'mentorships.student_id')
            ->where('mentorships.teacher_id', $this->teacher->id)
            ->where('mentorships.still_assigned', 1)
            ->select('students.id', 'students.full_name', 'students.enrollment_no')
            ->orderBy('mentorships.assigned_date', 'desc')
            ->take(5)
            ->get();

        // 4. Fetch Recent Chat Sessions with their latest message
        $this->recentChats = ChatSession::with(['student', 'messages' => function($query) {
                $query->orderBy('created_at', 'desc')->take(1); // Only get the last message for preview
            }])
            ->where('teacher_id', $this->teacher->id)
            ->orderBy('updated_at', 'desc')
            ->take(5)
            ->get();
    }
};
?>

<div class="animate-fade-in-up">
    
    <!-- Welcome Header -->
    <div class="bg-indigo-900 rounded-3xl p-8 mb-8 text-white shadow-lg relative overflow-hidden flex flex-col md:flex-row justify-between items-center">
        <!-- Background Decoration -->
        <div class="absolute top-0 right-0 -mt-16 -mr-16 opacity-10 pointer-events-none">
            <svg class="w-64 h-64" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8z"/></svg>
        </div>
        
        <div class="relative z-10 text-center md:text-left mb-6 md:mb-0">
            <h1 class="text-3xl font-bold mb-2">Welcome back, {{ explode(' ', $teacher->full_name)[0] }}! 👋</h1>
            <p class="text-indigo-200">
                You are making a difference. Here is what is happening in your portal today.
            </p>
        </div>
        
        <div class="relative z-10 flex space-x-3">
            @if($teacher->is_mentor)
                <span class="bg-indigo-800 text-indigo-100 text-sm font-semibold px-4 py-2 rounded-xl border border-indigo-700 shadow-sm flex items-center">
                    <span class="mr-2">🎓</span> Official Mentor
                </span>
            @endif
        </div>
    </div>

    <!-- Metrics Grid -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        
        <!-- Mentee Stats Card -->
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 flex items-center">
            <div class="w-14 h-14 rounded-full bg-blue-50 text-blue-600 flex items-center justify-center text-2xl mr-4">
                👥
            </div>
            <div>
                <p class="text-sm font-semibold text-slate-500 uppercase tracking-wider">Active Mentees</p>
                <h3 class="text-3xl font-bold text-slate-800">{{ $menteeCount }}</h3>
            </div>
        </div>

        <!-- Unread Messages Card -->
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 flex items-center">
            <div class="w-14 h-14 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center text-2xl mr-4">
                💬
            </div>
            <div>
                <p class="text-sm font-semibold text-slate-500 uppercase tracking-wider">Unread Messages</p>
                <h3 class="text-3xl font-bold text-slate-800">{{ $unreadChatsCount }}</h3>
            </div>
        </div>

        <!-- System Alerts / Status (Static Placeholder for scaling) -->
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 flex items-center">
            <div class="w-14 h-14 rounded-full bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl mr-4">
                🛡️
            </div>
            <div>
                <p class="text-sm font-semibold text-slate-500 uppercase tracking-wider">System Status</p>
                <h3 class="text-lg font-bold text-emerald-600">All Secure</h3>
            </div>
        </div>
        
    </div>

    <!-- Main Content Split -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        
        <!-- Recent Chats Column -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
            <div class="px-6 py-5 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                <h2 class="text-lg font-bold text-slate-800">Recent Chats</h2>
                <a href="/teacher/messages" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">View All</a>
            </div>
            
            <div class="p-0 flex-1 overflow-y-auto">
                <ul class="divide-y divide-slate-100">
                    @forelse($recentChats as $chat)
                        @php
                            $lastMessage = $chat->messages->first();
                            $hasUnread = $lastMessage && $lastMessage->sender_type === 'Student' && !$lastMessage->is_read;
                        @endphp
                        <li>
                            <!-- Link to the chat interface (you will build this next!) -->
<!-- Link dynamically based on is_anonymous status -->
<a href="{{ $chat->is_anonymous ? '/teacheranonymouschat/' . $chat->id : '/teacherstandardchat/' . $chat->id }}" class="block px-6 py-4 hover:bg-slate-50 transition-colors {{ $hasUnread ? 'bg-indigo-50/30' : '' }}">                                <div class="flex items-center justify-between">
                                    <div class="flex items-center truncate">
                                        
                                        <!-- Avatar based on anonymous status -->
                                        @if($chat->is_anonymous)
                                            <div class="w-10 h-10 rounded-full bg-teal-100 text-teal-700 flex items-center justify-center font-bold mr-4 flex-shrink-0">
                                                🎭
                                            </div>
                                        @else
                                            <div class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center font-bold mr-4 flex-shrink-0">
                                                {{ substr($chat->student->full_name ?? 'S', 0, 1) }}
                                            </div>
                                        @endif
                                        
                                        <div class="truncate">
                                            <p class="text-sm font-semibold text-slate-800 truncate">
                                                {{ $chat->is_anonymous ? $chat->anonymous_alias : ($chat->student->full_name ?? 'Unknown Student') }}
                                            </p>
                                            <p class="text-xs text-slate-500 truncate {{ $hasUnread ? 'font-semibold text-slate-700' : '' }}">
                                                @if($lastMessage)
                                                    {{ $lastMessage->sender_type === 'Teacher' ? 'You: ' : '' }} {{ Str::limit($lastMessage->message, 40) }}
                                                @else
                                                    No messages yet.
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                    
                                    <div class="flex flex-col items-end ml-4 flex-shrink-0">
                                        <span class="text-[10px] font-medium text-slate-400">
                                            {{ $chat->updated_at->diffForHumans() }}
                                        </span>
                                        @if($hasUnread)
                                            <span class="mt-1 inline-flex items-center justify-center w-2.5 h-2.5 bg-rose-500 rounded-full"></span>
                                        @endif
                                    </div>
                                </div>
                            </a>
                        </li>
                    @empty
                        <li class="px-6 py-8 text-center text-slate-500">
                            <div class="text-3xl mb-2">📬</div>
                            <p class="text-sm">No active chat sessions.</p>
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

        <!-- My Mentees Column -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden flex flex-col">
            <div class="px-6 py-5 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                <h2 class="text-lg font-bold text-slate-800">My Mentees</h2>
                <a href="/teacher/mentees" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">View All</a>
            </div>
            
            <div class="p-0 flex-1 overflow-y-auto">
                @if($teacher->is_mentor)
                    <ul class="divide-y divide-slate-100">
                        @forelse($myMentees as $mentee)
                            <li class="px-6 py-4 flex items-center justify-between hover:bg-slate-50 transition-colors">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 rounded-full bg-slate-100 text-slate-600 border border-slate-200 flex items-center justify-center font-bold mr-4 flex-shrink-0">
                                        {{ substr($mentee->full_name, 0, 1) }}
                                    </div>
                                    <div>
                                        <p class="text-sm font-semibold text-slate-800">{{ $mentee->full_name }}</p>
                                        <p class="text-xs text-slate-500">ID: {{ $mentee->enrollment_no }}</p>
                                    </div>
                                </div>
                                <button class="text-slate-400 hover:text-indigo-600 transition-colors" title="View Profile">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                </button>
                            </li>
                        @empty
                            <li class="px-6 py-8 text-center text-slate-500">
                                <div class="text-3xl mb-2">🌱</div>
                                <p class="text-sm">You have no students assigned to you yet.</p>
                            </li>
                        @endforelse
                    </ul>
                @else
                    <div class="px-6 py-12 text-center text-slate-500 h-full flex flex-col justify-center items-center">
                        <div class="text-4xl mb-3">🔒</div>
                        <h3 class="text-slate-800 font-semibold mb-1">Mentor Access Required</h3>
                        <p class="text-sm max-w-xs">You are not currently flagged as an official student mentor by the administration.</p>
                    </div>
                @endif
            </div>
        </div>

    </div>
</div>

<style>
    .animate-fade-in-up {
        animation: fadeInUp 0.5s ease-out forwards;
    }
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(15px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>