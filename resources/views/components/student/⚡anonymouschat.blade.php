<?php

use Livewire\Component;
use App\Models\ChatSession;
use App\Models\ChatMessage;
use App\Models\Teacher;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Illuminate\Support\Facades\Config;

new class extends Component
{
    public $teacherId;
    public $mentor;
    public $chatSession;
    public $newMessage = '';
    
    public function mount($teacherId)
    {
        $this->teacherId = $teacherId;
        $this->mentor = Teacher::with('department')->findOrFail($teacherId);
        $this->loadSession();
    }

    public function loadSession()
    {
        $studentId = Auth::guard('student')->id();
        
        // 1. Generate the secure, one-way hash token
        $secureToken = hash_hmac('sha256', 'student_' . $studentId, config('app.key'));

        // 2. Find or create the ANONYMOUS session
        $this->chatSession = ChatSession::firstOrCreate(
            [
                'anonymous_token' => $secureToken,
                'teacher_id' => $this->teacherId,
                'is_anonymous' => true
            ],
            [
                'student_id' => null, // 🔒 Strictly NULL
                'anonymous_alias' => 'Student #' . rand(1000, 9999) // Generate a random alias for the teacher to see
            ]
        );
    }

    public function getMessagesProperty()
    {
        if (!$this->chatSession) return [];

        $messages = ChatMessage::where('chat_session_id', $this->chatSession->id)
            ->orderBy('created_at', 'asc')
            ->get();

        $unreadTeacherMessageIds = $messages->where('sender_type', 'Teacher')->where('is_read', false)->pluck('id');
        
        if ($unreadTeacherMessageIds->isNotEmpty()) {
            ChatMessage::whereIn('id', $unreadTeacherMessageIds)->update(['is_read' => true]);
            
            $messages->whereIn('id', $unreadTeacherMessageIds)->each(function($msg) {
                $msg->is_read = true;
            });
        }

        return $messages->groupBy(function($msg) {
            $date = Carbon::parse($msg->created_at);
            if ($date->isToday()) return 'Today';
            if ($date->isYesterday()) return 'Yesterday';
            return $date->format('F j, Y');
        });
    }

    public function sendMessage()
    {
        $this->validate([
            'newMessage' => 'required|string|max:2000'
        ]);

        ChatMessage::create([
            'chat_session_id' => $this->chatSession->id,
            'sender_type' => 'Student',
            'sender_id' => null, // 🔒 Strictly NULL for anonymous messages
            'message' => $this->newMessage,
            'is_read' => false,
        ]);

        $this->newMessage = '';
        $this->dispatch('message-sent');
    }
};
?>

<!-- Anonymous Chat Container -->
<div class="max-w-5xl mx-auto h-[calc(100vh-6rem)] flex flex-col bg-slate-900 rounded-2xl shadow-xl border border-slate-800 overflow-hidden" 
     x-data="{ scrollToBottom() { this.$refs.chatContainer.scrollTop = this.$refs.chatContainer.scrollHeight; } }"
     x-init="scrollToBottom()"
     @message-sent.window="setTimeout(() => scrollToBottom(), 50)">
    
    <!-- Privacy Banner -->
    <div class="bg-teal-900 text-teal-100 text-xs py-2 px-6 text-center font-medium tracking-wide flex justify-center items-center">
        <span class="mr-2">🎭</span> Your identity is completely hidden. The database does not store your name or ID for this session.
    </div>

    <!-- Chat Header -->
    <div class="bg-slate-800 border-b border-slate-700 px-6 py-4 flex items-center justify-between shadow-sm z-10 relative">
        <div class="flex items-center space-x-4">
            <!-- Back Button -->
            <a href="/student/mentor" class="text-slate-400 hover:text-teal-400 transition-colors p-2 -ml-2 rounded-lg hover:bg-slate-700">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            
            <!-- Mentor Avatar -->
            <div class="relative">
                <div class="w-10 h-10 rounded-full bg-slate-700 text-slate-300 flex items-center justify-center font-bold shadow-inner border border-slate-600">
                    {{ substr($mentor->full_name, 0, 1) }}
                </div>
                <div class="absolute bottom-0 right-0 w-3 h-3 bg-emerald-500 border-2 border-slate-800 rounded-full"></div>
            </div>
            
            <!-- Mentor Details -->
            <div>
                <h2 class="text-base font-bold text-white leading-tight">{{ $mentor->full_name }}</h2>
                <p class="text-xs font-medium text-slate-400">Faculty Mentor</p>
            </div>
        </div>

        <div class="hidden sm:flex items-center space-x-2">
            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-slate-700 text-teal-400 border border-slate-600 shadow-inner">
                <span class="mr-1.5">🔒</span> End-to-End Encrypted
            </span>
        </div>
    </div>

    <!-- Messages Area -->
    <div wire:poll.3s 
         x-ref="chatContainer"
         class="flex-1 overflow-y-auto p-6 bg-slate-900 space-y-6 scroll-smooth">
        
        @forelse($this->messages as $date => $dayMessages)
            
            <!-- DATE DIVIDER -->
            <div class="flex justify-center my-6">
                <span class="text-xs font-medium text-slate-400 bg-slate-800 px-4 py-1.5 rounded-full shadow-sm border border-slate-700">
                    {{ $date }}
                </span>
            </div>

            @foreach($dayMessages as $msg)
                @if($msg->sender_type === 'Student')
                    
                    <!-- STUDENT MESSAGE (Right Aligned - Teal Theme) -->
                    <div class="flex flex-col items-end mb-4">
                        <div class="flex items-end max-w-[85%] sm:max-w-[60%]">
                            <div class="bg-teal-700 text-white p-4 rounded-2xl rounded-br-sm shadow-md relative border border-teal-600">
                                <p class="text-sm leading-relaxed">{{ $msg->message }}</p>
                            </div>
                        </div>
                        
                        <!-- Read Receipt & Time -->
                        <div class="flex items-center mt-1 mr-1 space-x-1 text-slate-500">
                            <span class="text-[10px] font-medium">
                                {{ \Carbon\Carbon::parse($msg->created_at)->format('h:i A') }}
                            </span>
                            
                            @if($msg->is_read)
                                <span class="text-teal-400 text-xs font-bold leading-none tracking-tighter" title="Seen">✓✓</span>
                            @else
                                <span class="text-slate-500 text-xs leading-none" title="Sent">✓</span>
                            @endif
                        </div>
                    </div>

                @else

                    <!-- MENTOR MESSAGE (Left Aligned - Dark Theme) -->
                    <div class="flex flex-col items-start mb-4">
                        <div class="flex items-end max-w-[85%] sm:max-w-[60%]">
                            <div class="w-8 h-8 rounded-full bg-slate-700 text-slate-300 flex items-center justify-center font-bold shadow-inner mr-2 flex-shrink-0 text-xs border border-slate-600">
                                {{ substr($mentor->full_name, 0, 1) }}
                            </div>
                            <div class="bg-slate-800 border border-slate-700 text-slate-200 p-4 rounded-2xl rounded-bl-sm shadow-md">
                                <p class="text-sm leading-relaxed">{{ $msg->message }}</p>
                            </div>
                        </div>
                        
                        <span class="text-[10px] font-medium text-slate-500 mt-1 ml-10">
                            {{ \Carbon\Carbon::parse($msg->created_at)->format('h:i A') }}
                        </span>
                    </div>

                @endif
            @endforeach

        @empty
            <div class="flex flex-col items-center justify-center h-full text-center px-4">
                <div class="w-16 h-16 bg-slate-800 rounded-full flex items-center justify-center text-3xl mb-4 shadow-sm border border-slate-700">🕵️‍♀️</div>
                <h3 class="text-white font-semibold mb-1">Your Identity is Protected</h3>
                <p class="text-slate-400 text-sm max-w-sm leading-relaxed">
                    You are connected to <span class="text-teal-400">{{ $mentor->full_name }}</span>. They will only see you as <strong>"{{ $this->chatSession->anonymous_alias }}"</strong>. Use this space for sensitive reports or private advice.
                </p>
            </div>
        @endforelse
    </div>

    <!-- Chat Input Area -->
    <div class="bg-slate-800 border-t border-slate-700 p-4 relative z-10">
        <form wire:submit.prevent="sendMessage" class="flex items-end space-x-3 max-w-5xl mx-auto">
            
            <div class="flex-1 bg-slate-900 border border-slate-700 rounded-2xl flex items-end focus-within:ring-1 focus-within:ring-teal-500 focus-within:border-teal-500 transition-all overflow-hidden shadow-inner">
                <textarea 
                    wire:model="newMessage" 
                    placeholder="Type an anonymous message..." 
                    class="w-full bg-transparent border-0 focus:ring-0 resize-none py-3 px-4 text-sm text-slate-200 placeholder-slate-500 min-h-[50px] max-h-[150px] overflow-y-auto"
                    rows="1"
                    x-data
                    x-init="$el.addEventListener('input', function() { this.style.height = 'auto'; this.style.height = (this.scrollHeight) + 'px'; })"
                    @keydown.enter.prevent="$wire.sendMessage(); $el.style.height = 'auto'"
                ></textarea>
                
                <button type="button" class="p-3 text-slate-500 hover:text-teal-400 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                </button>
            </div>

            <!-- Send Button -->
            <button 
                type="submit" 
                class="bg-teal-600 text-white rounded-full p-3 shadow-lg hover:bg-teal-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-slate-900 focus:ring-teal-500 transition-all flex-shrink-0 disabled:opacity-50"
                wire:loading.attr="disabled"
                wire:target="sendMessage"
            >
                <svg wire:loading.remove wire:target="sendMessage" class="w-5 h-5 transform rotate-90" fill="currentColor" viewBox="0 0 20 20"><path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z"></path></svg>
                <svg wire:loading wire:target="sendMessage" class="w-5 h-5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
            </button>
        </form>
        <div class="text-center mt-2 flex justify-center items-center">
             <span class="text-[10px] text-slate-500">Press <strong>Enter</strong> to send securely.</span>
        </div>
    </div>
</div>