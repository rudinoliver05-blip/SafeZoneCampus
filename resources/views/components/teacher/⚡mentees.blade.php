<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

new class extends Component
{
    public $search = '';
    public $showModal = false;
    public $selectedMentee = null;

    // Fetch all mentees assigned to the logged-in teacher via the mentorships table
    public function getMenteesProperty()
    {
        $teacherId = Auth::guard('teacher')->id() ?? Auth::id();

        if (!Schema::hasTable('students') || !Schema::hasTable('mentorships')) return collect([]);

        $query = DB::table('students')
            ->join('mentorships', 'students.id', '=', 'mentorships.student_id')
            ->leftJoin('batches', 'students.batch_id', '=', 'batches.id')
            ->leftJoin('courses', 'batches.course_id', '=', 'courses.id')
            ->leftJoin('departments', 'courses.department_id', '=', 'departments.id')
            ->where('mentorships.teacher_id', $teacherId)
            ->where('mentorships.still_assigned', 1)
            ->select(
                'students.*',
                DB::Raw("CONCAT(batches.start_year, ' - ', batches.end_year) as batch_name"),
                'courses.name as course_name',
                'departments.name as department_name'
            );

        if (!empty($this->search)) {
            $searchTerm = '%' . $this->search . '%';
            $query->where(function($q) use ($searchTerm) {
                $q->where('students.full_name', 'like', $searchTerm)
                  ->orWhere('students.enrollment_no', 'like', $searchTerm)
                  ->orWhere('students.email', 'like', $searchTerm);
            });
        }

        return $query->orderBy('students.full_name', 'asc')->get();
    }

    // Open comprehensive modal with mentee details
    public function viewMentee($studentId)
    {
        $teacherId = Auth::guard('teacher')->id() ?? Auth::id();

        $mentee = DB::table('students')
            ->join('mentorships', 'students.id', '=', 'mentorships.student_id')
            ->leftJoin('batches', 'students.batch_id', '=', 'batches.id')
            ->leftJoin('courses', 'batches.course_id', '=', 'courses.id')
            ->leftJoin('departments', 'courses.department_id', '=', 'departments.id')
            ->where('students.id', $studentId)
            ->where('mentorships.teacher_id', $teacherId)
            ->where('mentorships.still_assigned', 1)
            ->select(
                'students.*',
                DB::Raw("CONCAT(batches.start_year, ' - ', batches.end_year) as batch_name"),
                'courses.name as course_name',
                'departments.name as department_name'
            )
            ->first();

        if ($mentee) {
            $this->selectedMentee = (array) $mentee;
            $this->showModal = true;
        }
    }

    // Chat logic: Open existing session or create a new one, then redirect to teacher standard chat
    public function chatWithMentee($studentId)
    {
        $teacherId = Auth::guard('teacher')->id() ?? Auth::id();

        // 1. Check if a standard chat session already exists between this teacher and student
        $existingSession = DB::table('chat_sessions')
            ->where('teacher_id', $teacherId)
            ->where('student_id', $studentId)
            ->where('is_anonymous', 0)
            ->first();

        if ($existingSession) {
            $sessionId = $existingSession->id;
        } else {
            // 2. Create a new standard chat session if one doesn't exist
            $sessionId = DB::table('chat_sessions')->insertGetId([
                'student_id' => $studentId,
                'teacher_id' => $teacherId,
                'psychologist_id' => null,
                'is_anonymous' => 0,
                'anonymous_alias' => null,
                'anonymous_token' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 3. Redirect to your existing teacher standard chat route
        return redirect()->to('/teacherstandardchat/' . $sessionId);
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->selectedMentee = null;
    }
};
?>

<div class="space-y-6 animate-fade-in-up pb-12 relative">
    
    <!-- Page Header -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-8 text-white shadow-xl flex flex-col md:flex-row justify-between items-center border border-indigo-500/20">
        <div>
            <span class="bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 px-3 py-1 rounded-full text-xs font-semibold">🤝 Faculty Mentorship</span>
            <h1 class="text-3xl font-extrabold tracking-tight mt-2">My Assigned Mentees</h1>
            <p class="text-slate-400 text-sm mt-1">View comprehensive student profiles, academic progress, and initiate direct chats.</p>
        </div>
    </div>

    <!-- Search Toolbar -->
    <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200">
        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search mentees by name, enrollment ID, or email..." class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-medium text-slate-800 focus:ring-2 focus:ring-indigo-500">
    </div>

    <!-- Mentees Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($this->mentees as $mentee)
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6 flex flex-col h-full hover:shadow-md transition-all relative overflow-hidden">
                
                <div class="flex items-center space-x-4 mb-4">
                    <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-700 flex items-center justify-center text-xl font-bold border border-indigo-100 flex-shrink-0">
                        {{ substr($mentee->full_name, 0, 1) }}
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900 leading-tight">{{ $mentee->full_name }}</h3>
                        <p class="text-xs font-semibold text-indigo-600 mt-0.5">{{ $mentee->enrollment_no ?? 'ID N/A' }}</p>
                    </div>
                </div>

                <div class="bg-slate-50 rounded-2xl p-3.5 space-y-1.5 text-xs text-slate-600 border border-slate-100 mb-6">
                    <div class="flex justify-between">
                        <span class="text-slate-400 uppercase font-bold text-[10px]">Department:</span>
                        <span class="font-semibold text-slate-800">{{ $mentee->department_name ?? 'N/A' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-400 uppercase font-bold text-[10px]">Batch Year:</span>
                        <span class="font-semibold text-slate-800">{{ $mentee->batch_name ?? 'N/A' }}</span>
                    </div>
                </div>

                <div class="mt-auto pt-4 border-t border-slate-100 grid grid-cols-2 gap-2">
                    <button wire:click="viewMentee({{ $mentee->id }})" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-2.5 rounded-xl text-xs transition-colors w-full">
                        View More
                    </button>
                    <button wire:click="chatWithMentee({{ $mentee->id }})" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-2.5 rounded-xl text-xs shadow-md transition-colors w-full flex items-center justify-center space-x-1">
                        <span>💬 Chat</span>
                    </button>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white border border-slate-200 rounded-3xl py-16 text-center text-slate-500">
                <span class="text-4xl block mb-2">🎓</span>
                <h3 class="text-base font-bold text-slate-800">No Mentees Assigned</h3>
                <p class="text-xs text-slate-400 mt-1">You currently do not have any students assigned to your mentorship list.</p>
            </div>
        @endforelse
    </div>

    <!-- COMPREHENSIVE MENTEE DETAILS MODAL -->
    @if($showModal && $selectedMentee)
        <div class="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl shadow-2xl max-w-lg w-full overflow-hidden border border-slate-100 animate-scale-up flex flex-col max-h-[90vh]">
                
                <!-- Modal Header -->
                <div class="bg-slate-900 text-white px-6 py-5 flex items-center justify-between shrink-0">
                    <div>
                        <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider">Mentee Profile</span>
                        <h3 class="text-xl font-bold mt-0.5">{{ $selectedMentee['full_name'] }}</h3>
                    </div>
                    <button wire:click="closeModal" class="text-slate-400 hover:text-white p-2 rounded-xl hover:bg-slate-800 transition-colors">✕</button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 space-y-5 overflow-y-auto flex-1 text-sm">
                    
                    <div class="text-center pb-4 border-b border-slate-100">
                        <div class="w-20 h-20 mx-auto rounded-3xl bg-indigo-50 text-indigo-700 flex items-center justify-center text-3xl font-bold border border-indigo-100 mb-3">
                            {{ substr($selectedMentee['full_name'], 0, 1) }}
                        </div>
                        <h2 class="text-lg font-bold text-slate-900">{{ $selectedMentee['full_name'] }}</h2>
                        <p class="text-xs text-indigo-600 font-semibold">{{ $selectedMentee['enrollment_no'] ?? 'No Enrollment ID' }}</p>
                    </div>

                    <div class="bg-slate-50 rounded-2xl p-4 space-y-3 border border-slate-100 text-xs">
                        <div class="flex justify-between border-b border-slate-200/60 pb-2">
                            <span class="text-slate-400 font-bold uppercase">Email Address</span>
                            <span class="font-semibold text-slate-800">{{ $selectedMentee['email'] ?? 'Not provided' }}</span>
                        </div>
                        <div class="flex justify-between border-b border-slate-200/60 pb-2">
                            <span class="text-slate-400 font-bold uppercase">Department</span>
                            <span class="font-semibold text-slate-800">{{ $selectedMentee['department_name'] ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between border-b border-slate-200/60 pb-2">
                            <span class="text-slate-400 font-bold uppercase">Course</span>
                            <span class="font-semibold text-slate-800">{{ $selectedMentee['course_name'] ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-400 font-bold uppercase">Batch Year</span>
                            <span class="font-semibold text-slate-800">{{ $selectedMentee['batch_name'] ?? 'N/A' }}</span>
                        </div>
                    </div>

                    <!-- Direct Chat Action in Modal -->
                    <div class="pt-2">
                        <button wire:click="chatWithMentee({{ $selectedMentee['id'] }})" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-3.5 rounded-xl text-xs shadow-md transition-all flex items-center justify-center space-x-2">
                            <span>💬 Open Standard Chat Room</span>
                        </button>
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="bg-slate-50 px-6 py-4 border-t border-slate-100 flex justify-end shrink-0">
                    <button wire:click="closeModal" class="bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold px-5 py-2 rounded-xl text-xs transition-colors">
                        Close
                    </button>
                </div>

            </div>
        </div>
    @endif

</div>

<style>
    .animate-fade-in-up { animation: fadeInUp 0.4s ease-out forwards; }
    .animate-scale-up { animation: scaleUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes scaleUp { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
</style>