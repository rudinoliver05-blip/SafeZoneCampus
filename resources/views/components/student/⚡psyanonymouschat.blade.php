<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

new class extends Component
{
    public $sessionId;
    public $psychologist;
    public $chatSession;
    public $newMessage = '';
    
    // Safety net for white screens
    public $errorMessage = null; 
    
    public function mount($sessionId)
    {
        try {
            $this->sessionId = $sessionId;
            $studentId = Auth::guard('student')->id() ?? Auth::id();
            
            // 1. Load the specific chat session
            $this->chatSession = DB::table('chat_sessions')->where('id', $this->sessionId)->first();
            
            if (!$this->chatSession) {
                $this->errorMessage = "Chat session #" . $this->sessionId . " could not be found in the database.";
                return;
            }

            // 2. Iron-Clad Security Check: Re-calculate the hash to prove ownership
            $expectedToken = hash_hmac('sha256', 'student_' . $studentId . '_psy_' . $this->chatSession->psychologist_id, config('app.key'));
            
            if ($this->chatSession->anonymous_token !== $expectedToken) {
                $this->errorMessage = "Unauthorized. This anonymous chat session does not belong to you.";
                return;
            }
            
            // 3. Load the psychologist
            $this->psychologist = DB::table('psychologists')->where('id', $this->chatSession->psychologist_id)->first();
            
            if (!$this->psychologist) {
                $this->errorMessage = "Psychologist assigned to this chat could not be found.";
                return;
            }

        } catch (\Exception $e) {
            $this->errorMessage = "SYSTEM ERROR: " . $e->getMessage() . " (Line: " . $e->getLine() . ")";
        }
    }

    // Use a Computed Property instead of a public variable to prevent Livewire hydration bugs
    public function getMessagesProperty()
    {
        if ($this->errorMessage || !$this->chatSession) return [];

        try {
            $rawMessages = DB::table('chat_messages')
                ->where('chat_session_id', $this->sessionId)
                ->orderBy('created_at', 'asc')
                ->get();

            // Mark unread Psychologist messages as read
            $unreadPsyMessageIds = $rawMessages->where('sender_type', 'Psychologist')->where('is_read', 0)->pluck('id')->toArray();
            
            if (!empty($unreadPsyMessageIds)) {
                DB::table('chat_messages')->whereIn('id', $unreadPsyMessageIds)->update(['is_read' => 1]);
                
                // Update local objects so they show as read immediately without needing a page refresh
                foreach ($rawMessages as $msg) {
                    if (in_array($msg->id, $unreadPsyMessageIds)) {
                        $msg->is_read = 1;
                    }
                }
            }

            // Group messages by Date
            $grouped = [];
            foreach ($rawMessages as $msg) {
                $date = Carbon::parse($msg->created_at);
                if ($date->isToday()) {
                    $dateKey = 'Today';
                } elseif ($date->isYesterday()) {
                    $dateKey = 'Yesterday';
                } else {
                    $dateKey = $date->format('F j, Y');
                }
                
                // Add a formatted time string so blade doesn't have to parse it
                $msg->time_string = $date->format('h:i A');
                $grouped[$dateKey][] = $msg;
            }

            return $grouped;
            
        } catch (\Exception $e) {
            $this->errorMessage = "MESSAGE LOAD ERROR: " . $e->getMessage();
            return [];
        }
    }

    public function sendMessage()
    {
        if (trim($this->newMessage) === '') return;

        DB::table('chat_messages')->insert([
            'chat_session_id' => $this->chatSession->id,
            'sender_type' => 'Student',
            'sender_id' => null, // 🔒 Strictly NULL for anonymous messages
            'message' => $this->newMessage,
            'is_read' => 0,
            'created_at' => now(),
        ]);

        $this->newMessage = '';
        
        // Dispatching the event will automatically re-evaluate the computed messages property
        $this->dispatch('message-sent');
    }
};
?>

<div class="w-full">
    <!-- ERROR TRAP (PREVENTS BLANK SCREEN) -->
    @if($errorMessage)
        <div class="max-w-4xl mx-auto mt-10 p-8 bg-rose-50 border-l-8 border-rose-600 rounded-r-2xl shadow-lg">
            <h2 class="text-2xl font-black text-rose-800 flex items-center"><span class="text-3xl mr-3">⚠️</span> Fatal Crash Prevented</h2>
            <p class="text-rose-700 font-mono text-sm mt-4 p-4 bg-white border border-rose-200 rounded-lg shadow-inner">
                {{ $errorMessage }}
            </p>
            <a href="/talktopsy" class="inline-block mt-6 px-6 py-2 bg-slate-900 text-white font-bold rounded-lg hover:bg-slate-800 transition">← Go Back</a>
        </div>
    @else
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
                    <a href="/talktopsy" class="text-slate-400 hover:text-teal-400 transition-colors p-2 -ml-2 rounded-lg hover:bg-slate-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    </a>
                    
                    <!-- Psychologist Avatar -->
                    <div class="relative">
                        <div class="w-10 h-10 rounded-full bg-slate-700 text-slate-300 flex items-center justify-center font-bold shadow-inner border border-slate-600">
                            {{ substr($psychologist->full_name ?? 'P', 0, 1) }}
                        </div>
                        <div class="absolute bottom-0 right-0 w-3 h-3 bg-emerald-500 border-2 border-slate-800 rounded-full"></div>
                    </div>
                    
                    <!-- Psychologist Details -->
                    <div>
                        <h2 class="text-base font-bold text-white leading-tight">Dr. {{ $psychologist->full_name ?? 'Psychologist' }}</h2>
                        <p class="text-xs font-medium text-slate-400">Campus Counselor</p>
                    </div>
                </div>

                <div class="hidden sm:flex items-center space-x-2">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-slate-700 text-teal-400 border border-slate-600 shadow-inner">
                        <span class="mr-1.5">🕵️</span> Alias: {{ $chatSession->anonymous_alias ?? 'Anonymous' }}
                    </span>
                </div>
            </div>

            <!-- Messages Area (Using wire:poll.3s without calling a specific function) -->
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
                            
                            <!-- STUDENT MESSAGE -->
                            <div class="flex flex-col items-end mb-4 animate-fade-in-up">
                                <div class="flex items-end max-w-[85%] sm:max-w-[60%]">
                                    <div class="bg-teal-700 text-white p-4 rounded-2xl rounded-br-sm shadow-md relative border border-teal-600">
                                        <p class="text-sm leading-relaxed">{{ $msg->message }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center mt-1 mr-1 space-x-1 text-slate-500">
                                    <span class="text-[10px] font-medium">{{ $msg->time_string }}</span>
                                    @if($msg->is_read)
                                        <span class="text-teal-400 text-xs font-bold leading-none tracking-tighter">✓✓</span>
                                    @else
                                        <span class="text-slate-500 text-xs leading-none">✓</span>
                                    @endif
                                </div>
                            </div>

                        @else

                            <!-- PSYCHOLOGIST MESSAGE -->
                            <div class="flex flex-col items-start mb-4 animate-fade-in-up">
                                <div class="flex items-end max-w-[85%] sm:max-w-[60%]">
                                    <div class="w-8 h-8 rounded-full bg-slate-700 text-slate-300 flex items-center justify-center font-bold shadow-inner mr-2 flex-shrink-0 text-xs border border-slate-600">
                                        {{ substr($psychologist->full_name ?? 'P', 0, 1) }}
                                    </div>
                                    <div class="bg-slate-800 border border-slate-700 text-slate-200 p-4 rounded-2xl rounded-bl-sm shadow-md">
                                        <p class="text-sm leading-relaxed">{{ $msg->message }}</p>
                                    </div>
                                </div>
                                <span class="text-[10px] font-medium text-slate-500 mt-1 ml-10">
                                    {{ $msg->time_string }}
                                </span>
                            </div>

                        @endif
                    @endforeach

                @empty
                    <div class="flex flex-col items-center justify-center h-full text-center px-4 opacity-75">
                        <div class="w-16 h-16 bg-slate-800 rounded-full flex items-center justify-center text-3xl mb-4 shadow-sm border border-slate-700">🛋️</div>
                        <h3 class="text-white font-semibold mb-1">Your Session has Begun</h3>
                        <p class="text-slate-400 text-sm max-w-sm leading-relaxed">
                            You are connected to <span class="text-teal-400">Dr. {{ $psychologist->full_name ?? 'Counselor' }}</span>. They will only see you as <strong>"{{ $chatSession->anonymous_alias ?? 'Anonymous' }}"</strong>. 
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
                            placeholder="Type an anonymous message to Dr. {{ $psychologist->full_name ?? 'Counselor' }}..." 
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
    @endif
</div>

<style>
    .animate-fade-in-up { animation: fadeInUp 0.3s ease-out forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
</style>