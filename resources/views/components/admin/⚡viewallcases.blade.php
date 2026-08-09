<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

new class extends Component
{
    // Search & Filter Properties
    public $search = '';
    public $departmentFilter = '';
    public $statusFilter = '';
    public $privacyFilter = '';

    // Modal state properties
    public $showModal = false;
    public $selectedCase = null;
    public $updateStatus = 'Submitted';
    public $updatePriority = 'Medium';
    public $selectedTeacherId = '';

    // Computed property for filtered cases list with full relations
    public function getCasesProperty()
    {
        if (!Schema::hasTable('cases')) return collect([]);

        $query = DB::table('cases')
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
            );

        // Live Search
        if (!empty($this->search)) {
            $searchTerm = '%' . $this->search . '%';
            $query->where(function($q) use ($searchTerm) {
                $q->where('cases.anonymous_case_id', 'like', $searchTerm)
                  ->orWhere('cases.description', 'like', $searchTerm)
                  ->orWhere('students.full_name', 'like', $searchTerm)
                  ->orWhere('students.enrollment_no', 'like', $searchTerm);
            });
        }

        // Status Filter
        if (!empty($this->statusFilter)) {
            $query->where('cases.status', $this->statusFilter);
        }

        // Privacy Level Filter
        if (!empty($this->privacyFilter)) {
            $query->where('cases.privacy_level', $this->privacyFilter);
        }

        // Department Filter via relational tables
        if (!empty($this->departmentFilter)) {
            $query->leftJoin('batches', 'students.batch_id', '=', 'batches.id')
                  ->leftJoin('courses', 'batches.course_id', '=', 'courses.id')
                  ->where('courses.department_id', $this->departmentFilter);
        }

        return $query->orderBy('cases.created_at', 'desc')->get();
    }

    public function getDepartmentsProperty()
    {
        return Schema::hasTable('departments') ? DB::table('departments')->get() : collect([]);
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
            $this->updatePriority = $case->priority ?? 'Medium';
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
    
    <!-- Page Header Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-8 text-white shadow-xl relative overflow-hidden flex flex-col md:flex-row justify-between items-center border border-indigo-500/20">
        <div class="relative z-10 mb-4 md:mb-0">
            <span class="bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 px-3 py-1 rounded-full text-xs font-semibold">📁 Comprehensive Registry</span>
            <h1 class="text-3xl font-extrabold tracking-tight mt-2">All Disciplinary & Safety Cases</h1>
            <p class="text-slate-400 text-sm mt-1">Review all logged reports, modify operational statuses, assign faculty oversight, and inspect teacher follow-ups.</p>
        </div>
        <div class="relative z-10 flex items-center space-x-3">
            <a href="/admin/dashboard" class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-4 py-2.5 rounded-xl text-xs font-bold transition-all">
                ← Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Filter & Search Control Toolbar -->
    <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <div>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search ID, description, student..." class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-medium text-slate-800 focus:ring-2 focus:ring-indigo-500">
        </div>
        <div>
            <select wire:model.live="statusFilter" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-indigo-500">
                <option value="">All Statuses</option>
                <option value="Submitted">Submitted</option>
                <option value="Acknowledged">Acknowledged</option>
                <option value="Under Review">Under Review</option>
                <option value="Resolved">Resolved</option>
            </select>
        </div>
        <div>
            <select wire:model.live="privacyFilter" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-indigo-500">
                <option value="">All Privacy Levels</option>
                <option value="Anonymous">Anonymous</option>
                <option value="Confidential">Confidential</option>
            </select>
        </div>
        <div>
            <select wire:model.live="departmentFilter" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-semibold text-slate-800 focus:ring-2 focus:ring-indigo-500">
                <option value="">All Departments</option>
                @foreach($this->departments as $dept)
                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Cases Data Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-[11px] font-bold uppercase tracking-wider border-b border-slate-200">
                        <th class="py-3.5 px-6">Case ID</th>
                        <th class="py-3.5 px-6">Category</th>
                        <th class="py-3.5 px-6">Priority</th>
                        <th class="py-3.5 px-6">Privacy Level</th>
                        <th class="py-3.5 px-6">Assigned Teacher</th>
                        <th class="py-3.5 px-6">Status</th>
                        <th class="py-3.5 px-6 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($this->cases as $case)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-4 px-6 font-bold text-slate-800">
                                {{ $case->anonymous_case_id ?? ('SC-' . $case->id) }}
                            </td>
                            <td class="py-4 px-6 font-medium text-slate-700">
                                {{ $case->category_name ?? 'General Incident' }}
                            </td>
                            <td class="py-4 px-6">
                                @php
                                    $priority = $case->priority ?? 'Medium';
                                    $priorityColor = match(strtolower($priority)) {
                                        'critical' => 'bg-red-100 text-red-700 border-red-200',
                                        'high' => 'bg-orange-100 text-orange-700 border-orange-200',
                                        'low' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                                        default => 'bg-blue-100 text-blue-700 border-blue-200',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider border {{ $priorityColor }}">
                                    {{ $priority }}
                                </span>
                            </td>
                            <td class="py-4 px-6">
                                @php
                                    $privacy = $case->privacy_level ?? 'Anonymous';
                                    $badgeColor = match(strtolower($privacy)) {
                                        'anonymous' => 'bg-teal-100 text-teal-700 border-teal-200',
                                        'confidential' => 'bg-purple-100 text-purple-700 border-purple-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $badgeColor }}">
                                    {{ $privacy }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-slate-600 font-medium">
                                {{ $case->assigned_teacher_name ?? 'Unassigned ⚠️' }}
                            </td>
                            <td class="py-4 px-6">
                                @php
                                    $status = $case->status ?? 'Submitted';
                                    $statusColor = match(strtolower($status)) {
                                        'resolved' => 'bg-emerald-100 text-emerald-700 border-emerald-200',
                                        'under review' => 'bg-amber-100 text-amber-700 border-amber-200',
                                        'acknowledged' => 'bg-blue-100 text-blue-700 border-blue-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="px-2.5 py-1 rounded-full text-xs font-semibold border {{ $statusColor }}">
                                    {{ $status }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-right space-x-2 whitespace-nowrap">
                                <button wire:click="manageCase({{ $case->id }})" class="text-indigo-600 hover:text-indigo-900 font-semibold text-xs bg-indigo-50 px-3 py-1.5 rounded-lg border border-indigo-100 transition-colors">
                                    Manage & Assign
                                </button>
                                <a href="/evidences?case_id={{ $case->id }}" class="inline-block text-teal-600 hover:text-teal-900 font-semibold text-xs bg-teal-50 px-3 py-1.5 rounded-lg border border-teal-100 transition-colors">
                                    View Evidences
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-500">
                                <span class="text-3xl block mb-2">📭</span>
                                No cases found matching your search filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- CASE MANAGEMENT & FOLLOW-UP INSPECTION MODAL -->
    @if($showModal && $selectedCase)
        <div class="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl shadow-2xl max-w-3xl w-full overflow-hidden border border-slate-100 animate-scale-up flex flex-col max-h-[90vh]">
                
                <!-- Modal Header -->
                <div class="bg-slate-900 text-white px-6 py-5 flex items-center justify-between shrink-0">
                    <div>
                        <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider">Comprehensive Case Management</span>
                        <h3 class="text-xl font-bold mt-0.5">{{ $selectedCase['anonymous_case_id'] ?? ('SC-' . $selectedCase['id']) }}</h3>
                    </div>
                    <button wire:click="closeModal" class="text-slate-400 hover:text-white p-2 rounded-xl hover:bg-slate-800 transition-colors">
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
                            <p class="font-bold text-slate-800 mt-0.5">{{ $selectedCase['priority'] ?? 'Medium' }}</p>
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
                        <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 mt-1.5 text-slate-700 text-sm leading-relaxed">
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
                    <div class="bg-indigo-50/30 border border-indigo-100 rounded-2xl p-4 space-y-3">
                        <label class="block text-xs font-bold text-slate-700 uppercase">Update Case Status & Priority</label>
                        <div class="flex flex-col sm:flex-row items-center space-y-3 sm:space-y-0 sm:space-x-3">
                            <select wire:model="updateStatus" class="flex-1 w-full bg-white border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-indigo-500">
                                <option value="Submitted">Submitted</option>
                                <option value="Acknowledged">Acknowledged</option>
                                <option value="Under Review">Under Review</option>
                                <option value="Resolved">Resolved</option>
                            </select>
                            
                            <select wire:model="updatePriority" class="flex-1 w-full bg-white border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-indigo-500">
                                <option value="Low">Low Priority</option>
                                <option value="Medium">Medium Priority</option>
                                <option value="High">High Priority</option>
                                <option value="Critical">Critical Priority</option>
                            </select>

                            <button wire:click="updateCaseDetails" class="w-full sm:w-auto bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-6 py-2.5 rounded-xl text-xs shadow-md transition-all">
                                Save Updates
                            </button>
                        </div>
                    </div>

                    <!-- Teacher Follow-Up & Action Timeline (Inspection View for Admin) -->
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
                                            <a href="{{ Storage::url($followUp->file_path) }}" target="_blank" class="inline-flex items-center space-x-1.5 text-xs font-bold text-indigo-600 hover:text-indigo-800 bg-indigo-50 px-3 py-1.5 rounded-lg border border-indigo-100">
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