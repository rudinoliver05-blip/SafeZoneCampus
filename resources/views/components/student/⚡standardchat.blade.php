<?php

use Livewire\Component;
use App\Models\ChatSession;
use App\Models\ChatMessage;
use App\Models\Teacher;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

new class extends Component
{
    public $teacherId;
    public $mentor;
    public $chatSession;
    public $newMessage = '';
    
    public function mount($teacherId)
    {
        $this->teacherId = $teacherId;
        
        // Fetch the mentor's details
        $this->mentor = Teacher::with('department')->findOrFail($teacherId);
        
        // Find or create the open chat session
        $this->loadSession();
    }

    public function loadSession()
    {
        $studentId = Auth::guard('student')->id();

        $this->chatSession = ChatSession::firstOrCreate([
            'student_id' => $studentId,
            'teacher_id' => $this->teacherId,
            'is_anonymous' => false
        ]);
    }

    // Computed property to fetch, mark as read, and group messages
    public function getMessagesProperty()
    {
        if (!$this->chatSession) return [];

        // 1. Fetch all messages in order
        $messages = ChatMessage::where('chat_session_id', $this->chatSession->id)
            ->orderBy('created_at', 'asc')
            ->get();

        // 2. Mark the Teacher's messages as "Seen" because the student is viewing them
        $unreadTeacherMessageIds = $messages->where('sender_type', 'Teacher')->where('is_read', false)->pluck('id');
        
        if ($unreadTeacherMessageIds->isNotEmpty()) {
            // Update in database
            ChatMessage::whereIn('id', $unreadTeacherMessageIds)->update(['is_read' => true]);
            
            // Update the current collection in memory so the UI updates instantly
            $messages->whereIn('id', $unreadTeacherMessageIds)->each(function($msg) {
                $msg->is_read = true;
            });
        }

        // 3. Group messages by Date for the UI dividers
        return $messages->groupBy(function($msg) {
            $date = Carbon::parse($msg->created_at);
            if ($date->isToday()) return 'Today';
            if ($date->isYesterday()) return 'Yesterday';
            return $date->format('F j, Y'); // e.g., August 8, 2026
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
            'sender_id' => Auth::guard('student')->id(),
            'message' => $this->newMessage,
            'is_read' => false, // Defaults to false (Sent)
        ]);

        $this->newMessage = '';
        
        // Dispatch an event to trigger JavaScript to scroll to bottom
        $this->dispatch('message-sent');
    }
};
?>

<!-- Chat Container -->
<div class="max-w-5xl mx-auto h-[calc(100vh-6rem)] flex flex-col bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden" 
     x-data="{ scrollToBottom() { this.$refs.chatContainer.scrollTop = this.$refs.chatContainer.scrollHeight; } }"
     x-init="scrollToBottom()"
     @message-sent.window="setTimeout(() => scrollToBottom(), 50)">
    
    <!-- Chat Header -->
    <div class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between shadow-sm z-10 relative">
        <div class="flex items-center space-x-4">
            <!-- Back Button -->
            <a href="/student/mentor" class="text-slate-400 hover:text-indigo-600 transition-colors p-2 -ml-2 rounded-lg hover:bg-slate-50">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            
            <!-- Mentor Avatar & Status -->
            <div class="relative">
                <div class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold shadow-inner">
                    {{ substr($mentor->full_name, 0, 1) }}
                </div>
                <!-- Mock Online Indicator -->
                <div class="absolute bottom-0 right-0 w-3 h-3 bg-emerald-500 border-2 border-white rounded-full"></div>
            </div>
            
            <!-- Mentor Details -->
            <div>
                <h2 class="text-base font-bold text-slate-800 leading-tight">{{ $mentor->full_name }}</h2>
                <p class="text-xs font-medium text-slate-500">{{ $mentor->department->name ?? 'Faculty Mentor' }}</p>
            </div>
        </div>

        <div class="hidden sm:flex items-center space-x-2">
            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200">
                🔒 Encrypted Open Chat
            </span>
        </div>
    </div>

    <!-- Messages Area -->
    <div wire:poll.3s 
         x-ref="chatContainer"
         class="flex-1 overflow-y-auto p-6 bg-slate-50 space-y-6 scroll-smooth">
        
        @forelse($this->messages as $date => $dayMessages)
            
            <!-- DATE DIVIDER -->
            <div class="flex justify-center my-6">
                <span class="text-xs font-medium text-slate-500 bg-slate-200/70 px-4 py-1.5 rounded-full shadow-sm backdrop-blur-sm">
                    {{ $date }}
                </span>
            </div>

            @foreach($dayMessages as $msg)
                <!-- Render based on sender -->
                @if($msg->sender_type === 'Student')
                    
                    <!-- STUDENT MESSAGE (Right Aligned) -->
                    <div class="flex flex-col items-end group mb-4">
                        <div class="flex items-end max-w-[85%] sm:max-w-[60%]">
                            <div class="bg-indigo-600 text-white p-4 rounded-2xl rounded-br-sm shadow-sm relative">
                                <p class="text-sm leading-relaxed">{{ $msg->message }}</p>
                            </div>
                        </div>
                        
                        <!-- Read Receipt & Time -->
                        <div class="flex items-center mt-1 mr-1 space-x-1 opacity-0 group-hover:opacity-100 transition-opacity">
                            <span class="text-[10px] font-medium text-slate-400">
                                {{ \Carbon\Carbon::parse($msg->created_at)->format('h:i A') }}
                            </span>
                            
                            <!-- Sent vs Seen Ticks -->
                            @if($msg->is_read)
                                <span class="text-blue-500 text-xs font-bold leading-none tracking-tighter" title="Seen">✓✓</span>
                            @else
                                <span class="text-slate-400 text-xs leading-none" title="Sent">✓</span>
                            @endif
                        </div>
                    </div>

                @else

                    <!-- MENTOR MESSAGE (Left Aligned) -->
                    <div class="flex flex-col items-start group mb-4">
                        <div class="flex items-end max-w-[85%] sm:max-w-[60%]">
                            <div class="w-8 h-8 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold shadow-inner mr-2 flex-shrink-0 text-xs">
                                {{ substr($mentor->full_name, 0, 1) }}
                            </div>
                            <div class="bg-white border border-slate-200 text-slate-800 p-4 rounded-2xl rounded-bl-sm shadow-sm">
                                <p class="text-sm leading-relaxed">{{ $msg->message }}</p>
                            </div>
                        </div>
                        
                        <span class="text-[10px] font-medium text-slate-400 mt-1 ml-10 opacity-0 group-hover:opacity-100 transition-opacity">
                            {{ \Carbon\Carbon::parse($msg->created_at)->format('h:i A') }}
                        </span>
                    </div>

                @endif
            @endforeach

        @empty
            <div class="flex flex-col items-center justify-center h-full text-center px-4">
                <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center text-3xl mb-3 shadow-sm border border-slate-100">👋</div>
                <h3 class="text-slate-800 font-semibold mb-1">Say Hello!</h3>
                <p class="text-slate-500 text-sm max-w-sm">
                    This is your secure space to ask for guidance, discuss academics, or seek advice from your mentor.
                </p>
            </div>
        @endforelse
    </div>

    <!-- Chat Input Area -->
    <div class="bg-white border-t border-slate-200 p-4 relative z-10">
        <form wire:submit.prevent="sendMessage" class="flex items-end space-x-3 max-w-5xl mx-auto">
            
            <div class="flex-1 bg-slate-50 border border-slate-300 rounded-2xl flex items-end focus-within:ring-2 focus-within:ring-indigo-500 focus-within:border-indigo-500 transition-shadow overflow-hidden">
                <textarea 
                    wire:model="newMessage" 
                    placeholder="Type your message here..." 
                    class="w-full bg-transparent border-0 focus:ring-0 resize-none py-3 px-4 text-sm text-slate-800 min-h-[50px] max-h-[150px] overflow-y-auto"
                    rows="1"
                    x-data
                    x-init="$el.addEventListener('input', function() { this.style.height = 'auto'; this.style.height = (this.scrollHeight) + 'px'; })"
                    @keydown.enter.prevent="$wire.sendMessage(); $el.style.height = 'auto'"
                ></textarea>
                
                <!-- Attachment Button -->
                <button type="button" class="p-3 text-slate-400 hover:text-indigo-600 transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                </button>
            </div>

            <!-- Send Button -->
            <button 
                type="submit" 
                class="bg-indigo-600 text-white rounded-full p-3 shadow-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-all flex-shrink-0 disabled:opacity-50"
                wire:loading.attr="disabled"
                wire:target="sendMessage"
            >
                <svg wire:loading.remove wire:target="sendMessage" class="w-5 h-5 transform rotate-90" fill="currentColor" viewBox="0 0 20 20"><path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z"></path></svg>
                <svg wire:loading wire:target="sendMessage" class="w-5 h-5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
            </button>
        </form>
        <div class="text-center mt-2">
             <span class="text-[10px] text-slate-400">Press <strong>Enter</strong> to send. All messages are end-to-end encrypted.</span>
        </div>
    </div>
</div>   