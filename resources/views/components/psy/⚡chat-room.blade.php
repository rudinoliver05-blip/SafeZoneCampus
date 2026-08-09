<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

new class extends Component
{
    public $sessionId;
    public $chatSession;
    public $student;
    public $messages = [];
    public $newMessage = '';
    public $errorMessage = null; 
    
    public function mount($sessionId = null)
    {
        try {
            if (!$sessionId) {
                $this->errorMessage = "No session ID provided.";
                return;
            }

            $this->sessionId = $sessionId;
            $psyId = Auth::guard('psychologist')->id();
            
            $this->chatSession = DB::table('chat_sessions')->where('id', $this->sessionId)->first();
            
            if (!$this->chatSession || $this->chatSession->psychologist_id !== $psyId) {
                $this->errorMessage = "Chat session not found or unauthorized.";
                return;
            }

            if ($this->chatSession->is_anonymous == 0) {
                $this->student = DB::table('students')->where('id', $this->chatSession->student_id)->first();
            }

            // Load messages immediately on mount
            $this->loadMessages();

        } catch (\Exception $e) {
            $this->errorMessage = "SYSTEM ERROR: " . $e->getMessage();
        }
    }

    public function loadMessages()
    {
        if ($this->errorMessage || !$this->chatSession) return;

        try {
            $rawMessages = DB::table('chat_messages')
                ->where('chat_session_id', $this->sessionId)
                ->orderBy('created_at', 'asc')
                ->get();

            // Mark unread Student messages as read since the psychologist is viewing them
            $unreadStudentIds = $rawMessages->where('sender_type', 'Student')->where('is_read', 0)->pluck('id')->toArray();
            
            if (!empty($unreadStudentIds)) {
                DB::table('chat_messages')->whereIn('id', $unreadStudentIds)->update(['is_read' => 1]);
                
                foreach ($rawMessages as $msg) {
                    if (in_array($msg->id, $unreadStudentIds)) {
                        $msg->is_read = 1;
                    }
                }
            }

            $grouped = [];
            foreach ($rawMessages as $msg) {
                $date = Carbon::parse($msg->created_at);
                if ($date->isToday()) $dateKey = 'Today';
                elseif ($date->isYesterday()) $dateKey = 'Yesterday';
                else $dateKey = $date->format('F j, Y');
                
                $msg->time_string = $date->format('h:i A');
                $grouped[$dateKey][] = $msg;
            }

            $this->messages = $grouped;
            
        } catch (\Exception $e) {
            $this->errorMessage = "MESSAGE LOAD ERROR: " . $e->getMessage();
        }
    }

    public function sendMessage()
    {
        if (trim($this->newMessage) === '') return;
        
        $psyId = Auth::guard('psychologist')->id();

        DB::table('chat_messages')->insert([
            'chat_session_id' => $this->chatSession->id,
            'sender_type' => 'Psychologist',
            'sender_id' => $psyId,
            'message' => $this->newMessage,
            'is_read' => 0,
            'created_at' => now(),
        ]);

        // Bump the session updated_at so it stays at the top of the chat list
        DB::table('chat_sessions')->where('id', $this->chatSession->id)->update(['updated_at' => now()]);

        $this->newMessage = '';
        $this->loadMessages();
        $this->dispatch('message-sent');
    }
};
?>

<div class="w-full">
    @if($errorMessage)
        <div class="max-w-4xl mx-auto mt-10 p-8 bg-rose-50 border-l-8 border-rose-600 rounded-r-2xl shadow-lg">
            <h2 class="text-2xl font-black text-rose-800 flex items-center"><span class="text-3xl mr-3">⚠️</span> Error Loading Chat</h2>
            <p class="text-rose-700 font-mono text-sm mt-4 p-4 bg-white border border-rose-200 rounded-lg shadow-inner">{{ $errorMessage }}</p>
            <a href="{{ route('psychologist.chats') }}" class="inline-block mt-6 px-6 py-2 bg-slate-900 text-white font-bold rounded-lg hover:bg-slate-800 transition">← Back to Chats</a>
        </div>
    @else
        <div class="max-w-5xl mx-auto h-[calc(100vh-6rem)] flex flex-col bg-slate-50 rounded-2xl shadow-xl border border-slate-200 overflow-hidden" 
             x-data="{ scrollToBottom() { this.$refs.chatContainer.scrollTop = this.$refs.chatContainer.scrollHeight; } }"
             x-init="scrollToBottom()"
             @message-sent.window="setTimeout(() => scrollToBottom(), 50)">
            
            <!-- Dynamic Privacy Banner -->
            @if($chatSession->is_anonymous)
                <div class="bg-slate-900 text-slate-300 text-xs py-2 px-6 text-center font-bold tracking-wide flex justify-center items-center">
                    <span class="mr-2">🕵️</span> Anonymous Session: The student's real identity is hidden from you.
                </div>
            @else
                <div class="bg-indigo-100 text-indigo-800 text-xs py-2 px-6 text-center font-bold tracking-wide flex justify-center items-center border-b border-indigo-200">
                    <span class="mr-2">👤</span> Standard Session: You are chatting with an identified student.
                </div>
            @endif

            <!-- Chat Header -->
            <div class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between shadow-sm z-10 relative">
                <div class="flex items-center space-x-4">
                    <a href="{{ route('psychologist.chats') }}" class="text-slate-400 hover:text-indigo-600 transition-colors p-2 -ml-2 rounded-lg hover:bg-slate-50">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    </a>
                    
                    @if($chatSession->is_anonymous)
                        <div class="w-10 h-10 rounded-full bg-slate-900 text-white flex items-center justify-center font-bold">🕵️</div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">{{ $chatSession->anonymous_alias }}</h2>
                            <p class="text-xs font-bold text-rose-500 uppercase tracking-wide">Hidden Identity</p>
                        </div>
                    @else
                        <div class="w-10 h-10 rounded-full bg-indigo-50 text-indigo-700 flex items-center justify-center font-bold border border-indigo-200">
                            {{ substr($student->full_name ?? 'S', 0, 1) }}
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-900">{{ $student->full_name ?? 'Student' }}</h2>
                            <p class="text-xs font-bold text-indigo-600 uppercase tracking-wide">{{ $student->enrollment_no ?? 'ID Unknown' }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Messages Area (Polling calls loadMessages properly now) -->
            <div wire:poll.3s="loadMessages" x-ref="chatContainer" class="flex-1 overflow-y-auto p-6 bg-slate-50 space-y-6 scroll-smooth">
                @forelse($messages as $date => $dayMessages)
                    <div class="flex justify-center my-6">
                        <span class="text-xs font-bold text-slate-500 bg-white px-4 py-1.5 rounded-full shadow-sm border border-slate-200">{{ $date }}</span>
                    </div>

                    @foreach($dayMessages as $msg)
                        @if($msg->sender_type === 'Psychologist')
                            <!-- PSYCHOLOGIST MESSAGE (Right Aligned) -->
                            <div class="flex flex-col items-end mb-4 animate-fade-in-up">
                                <div class="flex items-end max-w-[85%] sm:max-w-[60%]">
                                    <div class="bg-indigo-600 text-white p-4 rounded-2xl rounded-br-sm shadow-md relative">
                                        <p class="text-sm leading-relaxed">{{ $msg->message }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center mt-1 mr-1 space-x-1 text-slate-400">
                                    <span class="text-[10px] font-medium">{{ $msg->time_string }}</span>
                                    @if($msg->is_read)
                                        <span class="text-indigo-500 text-xs font-bold leading-none tracking-tighter">✓✓</span>
                                    @else
                                        <span class="text-slate-400 text-xs leading-none">✓</span>
                                    @endif
                                </div>
                            </div>
                        @else
                            <!-- STUDENT MESSAGE (Left Aligned) -->
                            <div class="flex flex-col items-start mb-4 animate-fade-in-up">
                                <div class="flex items-end max-w-[85%] sm:max-w-[60%]">
                                    @if($chatSession->is_anonymous)
                                        <div class="w-8 h-8 rounded-full bg-slate-900 text-white flex items-center justify-center font-bold shadow-sm mr-2 flex-shrink-0 text-xs">🕵️</div>
                                    @else
                                        <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center font-bold shadow-sm mr-2 flex-shrink-0 text-xs border border-slate-300">
                                            {{ substr($student->full_name ?? 'S', 0, 1) }}
                                        </div>
                                    @endif
                                    
                                    <div class="bg-white border border-slate-200 text-slate-800 p-4 rounded-2xl rounded-bl-sm shadow-sm">
                                        <p class="text-sm leading-relaxed">{{ $msg->message }}</p>
                                    </div>
                                </div>
                                <span class="text-[10px] font-medium text-slate-500 mt-1 ml-10">{{ $msg->time_string }}</span>
                            </div>
                        @endif
                    @endforeach
                @empty
                    <div class="flex flex-col items-center justify-center h-full text-center px-4">
                        <div class="w-16 h-16 bg-indigo-50 rounded-full flex items-center justify-center text-3xl mb-4 border border-indigo-100">👋</div>
                        <h3 class="text-slate-800 font-bold mb-1">Session Opened</h3>
                        <p class="text-slate-500 text-sm max-w-sm leading-relaxed">Wait for the student to send a message, or send one to greet them.</p>
                    </div>
                @endforelse
            </div>

            <!-- Chat Input Area -->
            <div class="bg-white border-t border-slate-200 p-4 relative z-10">
                <form wire:submit.prevent="sendMessage" class="flex items-end space-x-3 max-w-5xl mx-auto">
                    <div class="flex-1 bg-slate-50 border border-slate-200 rounded-2xl flex items-end focus-within:ring-2 focus-within:ring-indigo-500 transition-all shadow-sm">
                        <textarea wire:model="newMessage" placeholder="Type a message to the student..." class="w-full bg-transparent border-0 focus:ring-0 resize-none py-3.5 px-4 text-sm text-slate-800 placeholder-slate-400 min-h-[50px] max-h-[150px] overflow-y-auto" rows="1" x-data x-init="$el.addEventListener('input', function() { this.style.height = 'auto'; this.style.height = (this.scrollHeight) + 'px'; })" @keydown.enter.prevent="$wire.sendMessage(); $el.style.height = 'auto'"></textarea>
                    </div>
                    <button type="submit" class="bg-indigo-600 text-white rounded-full p-3.5 shadow-md hover:bg-indigo-500 transition-all flex-shrink-0 disabled:opacity-50" wire:loading.attr="disabled" wire:target="sendMessage">
                        <svg wire:loading.remove wire:target="sendMessage" class="w-5 h-5 transform rotate-90" fill="currentColor" viewBox="0 0 20 20"><path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z"></path></svg>
                        <svg wire:loading wire:target="sendMessage" class="w-5 h-5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>

<style>
    .animate-fade-in-up { animation: fadeInUp 0.3s ease-out forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
</style>