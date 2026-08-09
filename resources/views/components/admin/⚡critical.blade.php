<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

new class extends Component
{
    // Modal state properties
    public $showModal = false;
    public $selectedCase = null;
    public $updateStatus = 'Submitted';
    public $updatePriority = 'Critical';
    public $selectedTeacherId = '';

    // Computed property to fetch only critical cases
    public function getCriticalCasesProperty()
    {
        if (!Schema::hasTable('cases')) return collect([]);

        return DB::table('cases')
            ->leftJoin('incident_categories', 'cases.category_id', '=', 'incident_categories.id')
            ->leftJoin('students', 'cases.student_id', '=', 'students.id')
            ->leftJoin('teachers', 'cases.teacher_id', '=', 'teachers.id')
            ->select(
                'cases.*', 
                'incident_categories.name as category_name', 
                'students.full_name as student_name', 
                'students.enrollment_no as student_id_no', 
                'students.email as student_email',
                'teachers.full_name as assigned_teacher_name'
            )
            ->where('cases.priority', 'Critical')
            ->orderBy('cases.created_at', 'desc')
            ->get();
    }

    public function getTeachersProperty()
    {
        return Schema::hasTable('teachers') ? DB::table('teachers')->get() : collect([]);
    }

    // Fetch follow-ups from the case_follow_ups table for inspection by admin
    public function getCaseFollowUpsProperty()
    {
        if (!$this->selectedCase || !Schema::hasTable('case_follow_ups')) {
            return collect([]);
        }

        return DB::table('case_follow_ups')
            ->leftJoin('teachers', 'case_follow_ups.teacher_id', '=', 'teachers.id')
            ->where('case_follow_ups.case_id', $this->selectedCase['id'])
            ->select(
                'case_follow_ups.*', 
                'teachers.full_name as teacher_name',
                'teachers.email as teacher_email'
            )
            ->orderBy('case_follow_ups.created_at', 'desc')
            ->get();
    }

    // Open modal and load case details
    public function manageCase($caseId)
    {
        $case = DB::table('cases')
            ->leftJoin('incident_categories', 'cases.category_id', '=', 'incident_categories.id')
            ->leftJoin('students', 'cases.student_id', '=', 'students.id')
            ->leftJoin('teachers', 'cases.teacher_id', '=', 'teachers.id')
            ->select(
                'cases.*', 
                'incident_categories.name as category_name', 
                'students.full_name as student_name', 
                'students.enrollment_no as student_id_no', 
                'students.email as student_email',
                'teachers.full_name as assigned_teacher_name'
            )
            ->where('cases.id', $caseId)
            ->first();

        if ($case) {
            $this->selectedCase = (array) $case;
            $this->updateStatus = $case->status ?? 'Submitted';
            $this->updatePriority = $case->priority ?? 'Critical';
            $this->selectedTeacherId = $case->teacher_id ?? '';
            $this->showModal = true;
        }
    }

    // Update case status & priority in database
    public function updateCaseDetails()
    {
        if ($this->selectedCase) {
            DB::table('cases')
                ->where('id', $this->selectedCase['id'])
                ->update([
                    'status' => $this->updateStatus, 
                    'priority' => $this->updatePriority,
                    'updated_at' => now()
                ]);

            $existingCaseId = $this->selectedCase['id'];
            $this->manageCase($existingCaseId);
            
            session()->flash('message', 'Case status and priority successfully updated!');
        }
    }

    // Assign Teacher to Case
    public function assignTeacher()
    {
        if ($this->selectedCase) {
            if (!Schema::hasColumn('cases', 'teacher_id')) {
                DB::statement('ALTER TABLE `cases` ADD `teacher_id` INT NULL AFTER `student_id`');
            }

            DB::table('cases')
                ->where('id', $this->selectedCase['id'])
                ->update(['teacher_id' => $this->selectedTeacherId ?: null, 'updated_at' => now()]);

            $existingCaseId = $this->selectedCase['id'];
            $this->manageCase($existingCaseId);

            session()->flash('message', 'Teacher successfully assigned to this case!');
        }
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->selectedCase = null;
    }
};
?>

<div class="space-y-6 animate-fade-in-up pb-12 relative">
    
    <!-- Urgent Header Banner -->
    <div class="bg-gradient-to-r from-rose-900 via-red-900 to-rose-950 rounded-3xl p-8 text-white shadow-xl shadow-rose-900/20 relative overflow-hidden flex flex-col md:flex-row justify-between items-center border border-rose-500/30">
        
        <!-- Pulsing background effect -->
        <div class="absolute -top-24 -right-24 w-64 h-64 bg-red-600/30 rounded-full blur-3xl animate-pulse pointer-events-none"></div>

        <div class="relative z-10 mb-4 md:mb-0">
            <span class="bg-rose-500/30 border border-rose-400/50 text-rose-200 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider flex items-center inline-flex w-max">
                <span class="w-2 h-2 rounded-full bg-red-400 animate-ping mr-2"></span>
                Emergency & Critical Cases
            </span>
            <h1 class="text-3xl font-extrabold tracking-tight mt-3 text-rose-50">Critical Priority Dashboard</h1>
            <p class="text-rose-200 text-sm mt-1 font-medium">These cases require immediate administrative attention and intervention.</p>
        </div>
        <div class="relative z-10 flex items-center space-x-3">
            <a href="/admin/dashboard" class="bg-rose-950/50 hover:bg-rose-900 text-rose-100 border border-rose-800 px-4 py-2.5 rounded-xl text-xs font-bold transition-all">
                ← Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Critical Cases Grid/List -->
    <div class="grid grid-cols-1 gap-4">
        @forelse($this->criticalCases as $case)
            <div class="bg-white border-l-4 border-l-rose-600 border border-y-slate-200 border-r-slate-200 rounded-2xl p-5 shadow-sm hover:shadow-md transition-shadow relative overflow-hidden flex flex-col md:flex-row items-start md:items-center justify-between">
                
                <div class="flex-1 space-y-3 w-full">
                    <!-- Top Row Info -->
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="font-black text-slate-800 text-lg">
                            {{ $case->anonymous_case_id ?? ('SC-' . $case->id) }}
                        </span>
                        <span class="bg-rose-100 text-rose-700 border border-rose-200 px-2.5 py-1 rounded-md text-[10px] font-black uppercase tracking-wider">
                            🚨 CRITICAL
                        </span>
                        <span class="bg-slate-100 text-slate-600 border border-slate-200 px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider">
                            {{ $case->status ?? 'Submitted' }}
                        </span>
                    </div>

                    <!-- Meta Data -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm text-slate-600">
                        <div>
                            <span class="block text-[10px] font-bold text-slate-400 uppercase">Category</span>
                            <span class="font-semibold text-slate-700">{{ $case->category_name ?? 'General Incident' }}</span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold text-slate-400 uppercase">Privacy Level</span>
                            <span class="font-semibold text-slate-700">
                                {{ $case->privacy_level ?? 'Anonymous' }}
                                @if(strtolower($case->privacy_level ?? '') !== 'anonymous' && !empty($case->student_name))
                                    <span class="text-xs text-slate-500 font-normal">({{ $case->student_name }})</span>
                                @endif
                            </span>
                        </div>
                        <div>
                            <span class="block text-[10px] font-bold text-slate-400 uppercase">Assigned Faculty</span>
                            <span class="font-semibold {{ $case->assigned_teacher_name ? 'text-indigo-700' : 'text-rose-600' }}">
                                {{ $case->assigned_teacher_name ?? '⚠️ Unassigned' }}
                            </span>
                        </div>
                    </div>
                    
                    <!-- Short Description -->
                    <p class="text-xs text-slate-500 bg-slate-50 p-3 rounded-xl border border-slate-100 line-clamp-2">
                        <span class="font-semibold text-slate-700">Description:</span> {{ $case->description }}
                    </p>
                </div>

                <!-- Actions -->
                <div class="mt-4 md:mt-0 md:ml-6 flex flex-row md:flex-col gap-2 w-full md:w-auto shrink-0">
                    <button wire:click="manageCase({{ $case->id }})" class="flex-1 md:flex-none text-center bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-md shadow-rose-600/20 transition-all border border-rose-700">
                        Manage & Assign
                    </button>
                    <a href="/evidences?case_id={{ $case->id }}" class="flex-1 md:flex-none text-center text-rose-700 hover:text-rose-900 font-bold text-xs bg-rose-50 hover:bg-rose-100 px-5 py-2.5 rounded-xl border border-rose-200 transition-colors">
                        View Evidences
                    </a>
                </div>

            </div>
        @empty
            <div class="bg-emerald-50 border border-emerald-200 rounded-3xl p-12 text-center shadow-sm">
                <div class="w-20 h-20 bg-emerald-100 rounded-full flex items-center justify-center mx-auto mb-4">
                    <span class="text-4xl">✅</span>
                </div>
                <h3 class="text-xl font-extrabold text-emerald-900 mb-2">All Clear!</h3>
                <p class="text-emerald-700 font-medium text-sm">There are currently zero active critical priority cases requiring intervention.</p>
            </div>
        @endforelse
    </div>

    <!-- CASE MANAGEMENT & FOLLOW-UP INSPECTION MODAL -->
    @if($showModal && $selectedCase)
        <div class="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl shadow-2xl max-w-3xl w-full overflow-hidden border border-slate-100 animate-scale-up flex flex-col max-h-[90vh]">
                
                <!-- Modal Header -->
                <div class="bg-rose-950 text-white px-6 py-5 flex items-center justify-between shrink-0">
                    <div>
                        <span class="text-xs font-bold text-rose-400 uppercase tracking-wider">Critical Case Management</span>
                        <h3 class="text-xl font-bold mt-0.5">{{ $selectedCase['anonymous_case_id'] ?? ('SC-' . $selectedCase['id']) }}</h3>
                    </div>
                    <button wire:click="closeModal" class="text-rose-400 hover:text-white p-2 rounded-xl hover:bg-rose-900 transition-colors">
                        ✕
                    </button>
                </div>

                <!-- Modal Body (Scrollable) -->
                <div class="p-6 space-y-6 overflow-y-auto flex-1">
                    
                    @if(session()->has('message'))
                        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold p-3.5 rounded-xl shadow-sm">
                            {{ session('message') }}
                        </div>
                    @endif

                    <!-- Incident Overview Grid -->
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-4 bg-slate-50 p-4 rounded-2xl border border-slate-100 text-sm">
                        <div>
                            <span class="text-xs font-semibold text-slate-400 uppercase">Category</span>
                            <p class="font-bold text-slate-800 mt-0.5">{{ $selectedCase['category_name'] ?? 'General' }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-slate-400 uppercase">Priority</span>
                            <p class="font-bold text-rose-600 mt-0.5">{{ $selectedCase['priority'] ?? 'Medium' }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-slate-400 uppercase">Privacy Level</span>
                            <p class="font-bold text-slate-800 mt-0.5">{{ $selectedCase['privacy_level'] ?? 'Anonymous' }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-slate-400 uppercase">Incident Date</span>
                            <p class="font-semibold text-slate-700 mt-0.5">{{ $selectedCase['incident_date'] ? \Carbon\Carbon::parse($selectedCase['incident_date'])->format('M j, Y') : 'Not specified' }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <span class="text-xs font-semibold text-slate-400 uppercase">Location</span>
                            <p class="font-semibold text-slate-700 mt-0.5">{{ $selectedCase['location'] ?? 'Not specified' }}</p>
                        </div>
                    </div>

                    <!-- Description -->
                    <div>
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Incident Description</span>
                        <div class="bg-rose-50/30 border border-rose-100 rounded-2xl p-4 mt-1.5 text-slate-700 text-sm leading-relaxed">
                            {{ $selectedCase['description'] }}
                        </div>
                    </div>

                    <!-- Student Details (If Not Anonymous) -->
                    @if(strtolower($selectedCase['privacy_level'] ?? '') !== 'anonymous' && !empty($selectedCase['student_name']))
                        <div class="bg-indigo-50/50 border border-indigo-100 rounded-2xl p-4">
                            <div class="flex items-center space-x-2 mb-2">
                                <span class="text-base">🎓</span>
                                <h4 class="text-xs font-bold text-indigo-900 uppercase tracking-wider">Associated Student Details</h4>
                            </div>
                            <div class="grid grid-cols-2 gap-3 text-sm">
                                <div>
                                    <span class="text-[10px] text-slate-500 uppercase font-semibold">Full Name</span>
                                    <p class="font-bold text-slate-800">{{ $selectedCase['student_name'] }}</p>
                                </div>
                                <div>
                                    <span class="text-[10px] text-slate-500 uppercase font-semibold">Enrollment ID</span>
                                    <p class="font-bold text-slate-800">{{ $selectedCase['student_id_no'] ?? 'N/A' }}</p>
                                </div>
                                <div class="col-span-2">
                                    <span class="text-[10px] text-slate-500 uppercase font-semibold">Email</span>
                                    <p class="font-semibold text-slate-700">{{ $selectedCase['student_email'] ?? 'N/A' }}</p>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="bg-teal-50 border border-teal-100 rounded-2xl p-3.5 text-center">
                            <p class="text-xs font-semibold text-teal-800">🕵️ This case is fully anonymous. Student identity is hidden.</p>
                        </div>
                    @endif

                    <!-- Teacher Assignment Section -->
                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-3">
                        <label class="block text-xs font-bold text-slate-700 uppercase">Assign Responsible Teacher / Faculty</label>
                        <div class="flex flex-col sm:flex-row items-center space-y-3 sm:space-y-0 sm:space-x-3">
                            <select wire:model="selectedTeacherId" class="flex-1 w-full bg-white border border-slate-300 rounded-xl px-4 py-2 text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-indigo-500">
                                <option value="">-- Choose Faculty Member --</option>
                                @foreach($this->teachers as $teacher)
                                    <option value="{{ $teacher->id }}">{{ $teacher->full_name }} ({{ $teacher->email }})</option>
                                @endforeach
                            </select>
                            <button wire:click="assignTeacher" class="w-full sm:w-auto bg-slate-900 hover:bg-slate-800 text-white font-bold px-5 py-2.5 rounded-xl text-xs shadow-md transition-all">
                                Assign
                            </button>
                        </div>
                    </div>

                    <!-- Update Status & Priority Form -->
                    <div class="bg-rose-50/50 border border-rose-100 rounded-2xl p-4 space-y-3">
                        <label class="block text-xs font-bold text-slate-700 uppercase">Update Case Status & Priority</label>
                        <div class="flex flex-col sm:flex-row items-center space-y-3 sm:space-y-0 sm:space-x-3">
                            <select wire:model="updateStatus" class="flex-1 w-full bg-white border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-rose-500">
                                <option value="Submitted">Submitted</option>
                                <option value="Acknowledged">Acknowledged</option>
                                <option value="Under Review">Under Review</option>
                                <option value="Resolved">Resolved</option>
                            </select>
                            
                            <select wire:model="updatePriority" class="flex-1 w-full bg-white border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-rose-500">
                                <option value="Low">Low Priority</option>
                                <option value="Medium">Medium Priority</option>
                                <option value="High">High Priority</option>
                                <option value="Critical">Critical Priority</option>
                            </select>

                            <button wire:click="updateCaseDetails" class="w-full sm:w-auto bg-rose-600 hover:bg-rose-500 text-white font-bold px-6 py-2.5 rounded-xl text-xs shadow-md transition-all">
                                Save Updates
                            </button>
                        </div>
                    </div>

                    <!-- Teacher Follow-Up & Action Timeline -->
                    <div class="border-t border-slate-200 pt-5 space-y-3">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Teacher Follow-Up & Action Timeline</h4>
                            <span class="text-[10px] font-semibold text-slate-400 bg-slate-100 px-2.5 py-0.5 rounded-full">Inspection View</span>
                        </div>

                        <div class="space-y-3">
                            @forelse($this->caseFollowUps as $followUp)
                                <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 space-y-2">
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="font-bold text-slate-800">👨‍🏫 {{ $followUp->teacher_name ?? 'Faculty Member' }} <span class="text-[10px] font-normal text-slate-500">({{ $followUp->teacher_email ?? '' }})</span></span>
                                        <span class="text-slate-400">{{ \Carbon\Carbon::parse($followUp->created_at)->format('M j, Y • h:i A') }}</span>
                                    </div>
                                    <p class="text-xs text-slate-700 leading-relaxed bg-white p-3 rounded-xl border border-slate-100">
                                        {{ $followUp->notes }}
                                    </p>
                                    
                                    @if(!empty($followUp->file_path))
                                        <div class="pt-1">
                                            <a href="{{ Storage::url($followUp->file_path) }}" target="_blank" class="inline-flex items-center space-x-1.5 text-xs font-bold text-rose-600 hover:text-rose-800 bg-rose-50 px-3 py-1.5 rounded-lg border border-rose-100">
                                                <span>📎</span>
                                                <span>View Uploaded Evidence / Report</span>
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="bg-slate-50 border border-slate-100 rounded-2xl p-6 text-center">
                                    <span class="text-2xl block mb-1">📝</span>
                                    <p class="text-xs font-medium text-slate-500">No follow-ups or progress notes have been submitted by teachers for this case yet.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="bg-slate-50 px-6 py-4 border-t border-slate-100 flex justify-end shrink-0">
                    <button wire:click="closeModal" class="bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold px-5 py-2 rounded-xl text-xs transition-colors">
                        Close Window
                    </button>
                </div>

            </div>
        </div>
    @endif

</div>

<style>
    .animate-fade-in-up {
        animation: fadeInUp 0.4s ease-out forwards;
    }
    .animate-scale-up {
        animation: scaleUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(15px); }
        to { opacity: 1; transform: translateY(0); }
    }
    @keyframes scaleUp {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }
</style>