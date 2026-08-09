<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

new class extends Component
{
    public $sessionId;
    public $chatSession;
    public $psychologist;
    public $student;
    public $messages = [];
    public $newMessage = '';
    
    // Safety net for white screens
    public $errorMessage = null; 
    
    public function mount($sessionId)
    {
        try {
            $this->sessionId = $sessionId;
            
            // 1. Load the specific chat session
            $this->chatSession = DB::table('chat_sessions')->where('id', $this->sessionId)->first();
            
            if (!$this->chatSession) {
                $this->errorMessage = "Chat session #" . $this->sessionId . " could not be found in the database.";
                return;
            }

            // 2. Load the Logged-In Student & Verify Ownership
            $studentId = Auth::guard('student')->id() ?? Auth::id();
            
            if ($this->chatSession->student_id !== $studentId) {
                $this->errorMessage = "Unauthorized access. This session belongs to a different student.";
                return;
            }

            $this->student = DB::table('students')->where('id', $studentId)->first();
            
            // 3. Load the psychologist
            $this->psychologist = DB::table('psychologists')->where('id', $this->chatSession->psychologist_id)->first();
            
            if (!$this->psychologist) {
                $this->errorMessage = "Psychologist assigned to this chat could not be found.";
                return;
            }

            // 4. Load initial messages
            $this->loadMessages();

        } catch (\Exception $e) {
            // CATCH FATAL ERRORS AND DISPLAY THEM INSTEAD OF A WHITE SCREEN
            $this->errorMessage = "SYSTEM ERROR: " . $e->getMessage() . " (Line: " . $e->getLine() . ")";
        }
    }

    public function loadMessages()
    {
        if ($this->errorMessage) return;

        try {
            $rawMessages = DB::table('chat_messages')
                ->where('chat_session_id', $this->sessionId)
                ->orderBy('created_at', 'asc')
                ->get();

            // Mark unread Psychologist messages as read
            $unreadPsyMessageIds = $rawMessages->where('sender_type', 'Psychologist')->where('is_read', 0)->pluck('id')->toArray();
            
            if (!empty($unreadPsyMessageIds)) {
                DB::table('chat_messages')->whereIn('id', $unreadPsyMessageIds)->update(['is_read' => 1]);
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
                
                // Add formatted time string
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

        DB::table('chat_messages')->insert([
            'chat_session_id' => $this->chatSession->id,
            'sender_type' => 'Student',
            'sender_id' => $this->student->id, // Standard chat uses the real ID
            'message' => $this->newMessage,
            'is_read' => 0,
            'created_at' => now(),
        ]);

        $this->newMessage = '';
        $this->loadMessages();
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
        <!-- Standard Chat Container -->
        <div class="max-w-5xl mx-auto h-[calc(100vh-6rem)] flex flex-col bg-white rounded-2xl shadow-xl border border-slate-200 overflow-hidden" 
             x-data="{ scrollToBottom() { this.$refs.chatContainer.scrollTop = this.$refs.chatContainer.scrollHeight; } }"
             x-init="scrollToBottom()"
             @message-sent.window="setTimeout(() => scrollToBottom(), 50)">
            
            <!-- Standard Mode Banner -->
            <div class="bg-indigo-100 text-indigo-800 text-xs py-2 px-6 text-center font-bold tracking-wide flex justify-center items-center border-b border-indigo-200">
                <span class="mr-2">👤</span> Standard Session: The counselor can see your profile and enrollment details.
            </div>

            <!-- Chat Header -->
            <div class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between shadow-sm z-10 relative">
                <div class="flex items-center space-x-4">
                    <!-- Back Button -->
                    <a href="/talktopsy" class="text-slate-400 hover:text-indigo-600 transition-colors p-2 -ml-2 rounded-lg hover:bg-slate-50">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    </a>
                    
                    <!-- Psychologist Avatar -->
                    <div class="relative">
                        <div class="w-10 h-10 rounded-full bg-indigo-50 text-indigo-700 flex items-center justify-center font-bold border border-indigo-200">
                            {{ substr($psychologist->full_name ?? 'P', 0, 1) }}
                        </div>
                        <div class="absolute bottom-0 right-0 w-3 h-3 bg-emerald-500 border-2 border-white rounded-full"></div>
                    </div>
                    
                    <!-- Psychologist Details -->
                    <div>
                        <h2 class="text-base font-bold text-slate-900 leading-tight">Dr. {{ $psychologist->full_name ?? 'Psychologist' }}</h2>
                        <p class="text-xs font-medium text-slate-500">Campus Counselor</p>
                    </div>
                </div>

                <div class="hidden sm:flex items-center space-x-3">
                    <div class="text-right mr-3">
                        <p class="text-xs font-bold text-slate-800">{{ $student->full_name ?? 'Student' }}</p>
                        <p class="text-[10px] text-slate-500">{{ $student->enrollment_no ?? '' }}</p>
                    </div>
                    <div class="w-8 h-8 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-xs font-bold">
                        {{ substr($student->full_name ?? 'S', 0, 1) }}
                    </div>
                </div>
            </div>

            <!-- Messages Area -->
            <div wire:poll.3s="loadMessages" 
                 x-ref="chatContainer"
                 class="flex-1 overflow-y-auto p-6 bg-slate-50 space-y-6 scroll-smooth">
                
                @forelse($messages as $date => $dayMessages)
                    
                    <!-- DATE DIVIDER -->
                    <div class="flex justify-center my-6">
                        <span class="text-xs font-bold text-slate-500 bg-white px-4 py-1.5 rounded-full shadow-sm border border-slate-200">
                            {{ $date }}
                        </span>
                    </div>

                    @foreach($dayMessages as $msg)
                        @if($msg->sender_type === 'Student')
                            
                            <!-- STUDENT MESSAGE (Right Aligned - Indigo Theme) -->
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

                            <!-- PSYCHOLOGIST MESSAGE (Left Aligned - Light Theme) -->
                            <div class="flex flex-col items-start mb-4 animate-fade-in-up">
                                <div class="flex items-end max-w-[85%] sm:max-w-[60%]">
                                    <div class="w-8 h-8 rounded-full bg-indigo-50 text-indigo-700 flex items-center justify-center font-bold shadow-sm mr-2 flex-shrink-0 text-xs border border-indigo-100">
                                        {{ substr($psychologist->full_name ?? 'P', 0, 1) }}
                                    </div>
                                    <div class="bg-white border border-slate-200 text-slate-800 p-4 rounded-2xl rounded-bl-sm shadow-sm">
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
                    <div class="flex flex-col items-center justify-center h-full text-center px-4">
                        <div class="w-16 h-16 bg-indigo-50 rounded-full flex items-center justify-center text-3xl mb-4 border border-indigo-100">👋</div>
                        <h3 class="text-slate-800 font-bold mb-1">Say Hello to Dr. {{ $psychologist->full_name ?? 'Counselor' }}</h3>
                        <p class="text-slate-500 text-sm max-w-sm leading-relaxed">
                            This is a standard session. The counselor can see your profile to provide personalized, identified support.
                        </p>
                    </div>
                @endforelse
            </div>

            <!-- Chat Input Area -->
            <div class="bg-white border-t border-slate-200 p-4 relative z-10">
                <form wire:submit.prevent="sendMessage" class="flex items-end space-x-3 max-w-5xl mx-auto">
                    
                    <div class="flex-1 bg-slate-50 border border-slate-200 rounded-2xl flex items-end focus-within:ring-2 focus-within:ring-indigo-500 focus-within:border-indigo-500 transition-all overflow-hidden shadow-sm">
                        <textarea 
                            wire:model="newMessage" 
                            placeholder="Type a message to Dr. {{ $psychologist->full_name ?? 'Counselor' }}..." 
                            class="w-full bg-transparent border-0 focus:ring-0 resize-none py-3.5 px-4 text-sm text-slate-800 placeholder-slate-400 min-h-[50px] max-h-[150px] overflow-y-auto"
                            rows="1"
                            x-data
                            x-init="$el.addEventListener('input', function() { this.style.height = 'auto'; this.style.height = (this.scrollHeight) + 'px'; })"
                            @keydown.enter.prevent="$wire.sendMessage(); $el.style.height = 'auto'"
                        ></textarea>
                        
                        <button type="button" class="p-3.5 text-slate-400 hover:text-indigo-600 transition-colors">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                        </button>
                    </div>

                    <button 
                        type="submit" 
                        class="bg-indigo-600 text-white rounded-full p-3.5 shadow-md hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-all flex-shrink-0 disabled:opacity-50"
                        wire:loading.attr="disabled"
                        wire:target="sendMessage"
                    >
                        <svg wire:loading.remove wire:target="sendMessage" class="w-5 h-5 transform rotate-90" fill="currentColor" viewBox="0 0 20 20"><path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z"></path></svg>
                        <svg wire:loading wire:target="sendMessage" class="w-5 h-5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    </button>
                </form>
                <div class="text-center mt-2">
                     <span class="text-[10px] text-slate-400">Press <strong>Enter</strong> to send.</span>
                </div>
            </div>
        </div>
    @endif
</div>

<style>
    .animate-fade-in-up { animation: fadeInUp 0.3s ease-out forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
</style>