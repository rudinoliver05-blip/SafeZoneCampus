<?php

use Livewire\Component;
use App\Models\ChatSession;
use App\Models\ChatMessage;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

new class extends Component
{
    public $sessionId;
    public $chatSession;
    public $newMessage = '';
    
    public function mount($sessionId)
    {
        $this->sessionId = $sessionId;
        
        // Fetch the session ensuring it's an anonymous chat session
        $this->chatSession = ChatSession::where('is_anonymous', true)->findOrFail($sessionId);
    }

    // Computed property to fetch, mark student messages as read, and group messages
    public function getMessagesProperty()
    {
        if (!$this->chatSession) return [];

        // 1. Fetch all messages in order
        $messages = ChatMessage::where('chat_session_id', $this->chatSession->id)
            ->orderBy('created_at', 'asc')
            ->get();

        // 2. Mark the Student's messages as "Seen" because the teacher is viewing them
        $unreadStudentMessageIds = $messages->where('sender_type', 'Student')->where('is_read', false)->pluck('id');
        
        if ($unreadStudentMessageIds->isNotEmpty()) {
            ChatMessage::whereIn('id', $unreadStudentMessageIds)->update(['is_read' => true]);
            
            $messages->whereIn('id', $unreadStudentMessageIds)->each(function($msg) {
                $msg->is_read = true;
            });
        }

        // 3. Group messages by Date for the UI dividers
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
            'sender_type' => 'Teacher',
            'sender_id' => Auth::guard('teacher')->id(),
            'message' => $this->newMessage,
            'is_read' => false,
        ]);

        $this->newMessage = '';
        $this->dispatch('message-sent');
    }
};
?>

<!-- Chat Container -->
<div class="max-w-5xl mx-auto h-[calc(100vh-6rem)] flex flex-col bg-slate-900 text-slate-100 rounded-2xl shadow-xl border border-teal-500/30 overflow-hidden" 
     x-data="{ scrollToBottom() { this.$refs.chatContainer.scrollTop = this.$refs.chatContainer.scrollHeight; } }"
     x-init="scrollToBottom()"
     @message-sent.window="setTimeout(() => scrollToBottom(), 50)">
    
    <!-- Chat Header -->
    <div class="bg-slate-950 border-b border-teal-500/20 px-6 py-4 flex items-center justify-between shadow-md z-10 relative">
        <div class="flex items-center space-x-4">
            <!-- Back Button -->
            <a href="/teacher/dashboard" class="text-slate-400 hover:text-teal-400 transition-colors p-2 -ml-2 rounded-lg hover:bg-slate-900">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
            </a>
            
            <!-- Anonymous Mask Avatar -->
            <div class="relative">
                <div class="w-10 h-10 rounded-full bg-teal-500/20 text-teal-400 flex items-center justify-center text-xl border border-teal-500/30 shadow-inner">
                    🎭
                </div>
                <div class="absolute bottom-0 right-0 w-3 h-3 bg-teal-400 border-2 border-slate-950 rounded-full animate-pulse"></div>
            </div>
            
            <!-- Anonymous Alias Info -->
            <div>
                <h2 class="text-base font-bold text-white tracking-wide flex items-center">
                    {{ $chatSession->anonymous_alias ?? 'Anonymous Student' }}
                </h2>
                <p class="text-xs font-medium text-teal-400">Protected Identity Session</p>
            </div>
        </div>

        <div class="hidden sm:flex items-center space-x-2">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-teal-500/10 text-teal-300 border border-teal-500/20">
                🕵️ Zero-Knowledge Anonymous Chat
            </span>
        </div>
    </div>

    <!-- Messages Area -->
    <div wire:poll.3s 
         x-ref="chatContainer"
         class="flex-1 overflow-y-auto p-6 bg-slate-900/50 space-y-6 scroll-smooth">
        
        @forelse($this->messages as $date => $dayMessages)
            
            <!-- DATE DIVIDER -->
            <div class="flex justify-center my-6">
                <span class="text-xs font-medium text-slate-400 bg-slate-800/80 px-4 py-1.5 rounded-full shadow-sm border border-slate-700/50 backdrop-blur-sm">
                    {{ $date }}
                </span>
            </div>

            @foreach($dayMessages as $msg)
                @if($msg->sender_type === 'Teacher')
                    
                    <!-- TEACHER MESSAGE (Right Aligned) -->
                    <div class="flex flex-col items-end mb-4">
                        <div class="flex items-end max-w-[85%] sm:max-w-[60%]">
                            <div class="bg-teal-600 text-white p-4 rounded-2xl rounded-br-sm shadow-md relative border border-teal-500/30">
                                <p class="text-sm leading-relaxed">{{ $msg->message }}</p>
                            </div>
                        </div>
                        
                        <!-- Read Receipt & Time -->
                        <div class="flex items-center mt-1 mr-1 space-x-1 text-slate-400">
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

                    <!-- ANONYMOUS STUDENT MESSAGE (Left Aligned) -->
                    <div class="flex flex-col items-start mb-4">
                        <div class="flex items-end max-w-[85%] sm:max-w-[60%]">
                            <div class="w-8 h-8 rounded-full bg-slate-800 text-teal-400 border border-teal-500/20 flex items-center justify-center font-bold shadow-inner mr-2 flex-shrink-0 text-sm">
                                🎭
                            </div>
                            <div class="bg-slate-800 text-slate-100 border border-slate-700/60 p-4 rounded-2xl rounded-bl-sm shadow-md">
                                <p class="text-sm leading-relaxed">{{ $msg->message }}</p>
                            </div>
                        </div>
                        
                        <span class="text-[10px] font-medium text-slate-400 mt-1 ml-10">
                            {{ \Carbon\Carbon::parse($msg->created_at)->format('h:i A') }}
                        </span>
                    </div>

                @endif
            @endforeach

        @empty
            <div class="flex flex-col items-center justify-center h-full text-center px-4">
                <div class="w-16 h-16 bg-slate-800 rounded-full flex items-center justify-center text-3xl mb-3 shadow-sm border border-slate-700">🕵️</div>
                <h3 class="text-white font-semibold mb-1">Anonymous Dialogue Open</h3>
                <p class="text-slate-400 text-sm max-w-sm">
                    Provide safe, confidential support to this student while keeping their identity completely secure.
                </p>
            </div>
        @endforelse
    </div>

    <!-- Chat Input Area -->
    <div class="bg-slate-950 border-t border-teal-500/20 p-4 relative z-10">
        <form wire:submit.prevent="sendMessage" class="flex items-end space-x-3 max-w-5xl mx-auto">
            
            <div class="flex-1 bg-slate-900 border border-slate-700/80 rounded-2xl flex items-end focus-within:ring-2 focus-within:ring-teal-500 focus-within:border-teal-500 transition-shadow overflow-hidden">
                <textarea 
                    wire:model="newMessage" 
                    placeholder="Type an anonymous reply..." 
                    class="w-full bg-transparent border-0 focus:ring-0 resize-none py-3 px-4 text-sm text-white placeholder-slate-500 min-h-[50px] max-h-[150px] overflow-y-auto"
                    rows="1"
                    x-data
                    x-init="$el.addEventListener('input', function() { this.style.height = 'auto'; this.style.height = (this.scrollHeight) + 'px'; })"
                    @keydown.enter.prevent="$wire.sendMessage(); $el.style.height = 'auto'"
                ></textarea>
            </div>

            <!-- Send Button -->
            <button 
                type="submit" 
                class="bg-teal-600 text-white rounded-full p-3 shadow-md hover:bg-teal-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500 transition-all flex-shrink-0 disabled:opacity-50"
                wire:loading.attr="disabled"
                wire:target="sendMessage"
            >
                <svg wire:loading.remove wire:target="sendMessage" class="w-5 h-5 transform rotate-90" fill="currentColor" viewBox="0 0 20 20"><path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z"></path></svg>
                <svg wire:loading wire:target="sendMessage" class="w-5 h-5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
            </button>
        </form>
        <div class="text-center mt-2">
             <span class="text-[10px] text-teal-400/80">Press <strong>Enter</strong> to send. Student identity is hidden for maximum confidentiality.</span>
        </div>
    </div>
</div>