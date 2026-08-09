<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

new class extends Component
{
    public $totalStudents = 0;
    public $totalTeachers = 0;
    public $totalMentors = 0;
    public $totalCounselors = 0;

    public $totalCases = 0;
    public $openCases = 0;
    public $urgentCases = 0;
    public $resolvedCases = 0;

    public $anonymousReportsCount = 0;
    public $pendingCounselingRequests = 0;

    // Search & Filter Properties
    public $search = '';
    public $departmentFilter = '';

    // Modal state properties
    public $showModal = false;
    public $selectedCase = null;
    public $updateStatus = 'Submitted';
    public $selectedTeacherId = '';

    public function mount()
    {
        $this->loadAdminData();
    }

    public function loadAdminData()
    {
        // 1. User & Personnel Counts
        $this->totalStudents = Schema::hasTable('students') ? DB::table('students')->count() : 0;
        $this->totalTeachers = Schema::hasTable('teachers') ? DB::table('teachers')->count() : 0;
        $this->totalMentors = Schema::hasTable('teachers') ? DB::table('teachers')->where('is_mentor', 1)->count() : 0;
        $this->totalCounselors = Schema::hasTable('psychologists') ? DB::table('psychologists')->count() : 0;

        // 2. Exact Schema Case Counts based on your 'cases' table
        if (Schema::hasTable('cases')) {
            $this->totalCases = DB::table('cases')->count();
            
            $this->openCases = DB::table('cases')
                ->whereIn('status', ['Submitted', 'Acknowledged', 'Under Review'])
                ->count();
                
            $this->urgentCases = DB::table('cases')
                ->where('privacy_level', 'Anonymous')
                ->count();
                
            $this->resolvedCases = DB::table('cases')
                ->where('status', 'Resolved')
                ->count();
        } else {
            $this->totalCases = 0;
            $this->openCases = 0;
            $this->urgentCases = 0;
            $this->resolvedCases = 0;
        }

        // 3. Activity Counters
        $this->anonymousReportsCount = Schema::hasTable('chat_sessions') 
            ? DB::table('chat_sessions')->where('is_anonymous', true)->count() 
            : 0;
            
        $this->pendingCounselingRequests = Schema::hasTable('counseling_requests') 
            ? DB::table('counseling_requests')->where('status', 'Pending')->count() 
            : 0;
    }

    // Computed property for filtered recent cases list
    public function getRecentCasesProperty()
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

        // Department Filter via relational tables
        if (!empty($this->departmentFilter)) {
            $query->leftJoin('batches', 'students.batch_id', '=', 'batches.id')
                  ->leftJoin('courses', 'batches.course_id', '=', 'courses.id')
                  ->where('courses.department_id', $this->departmentFilter);
        }

        return $query->orderBy('cases.created_at', 'desc')->take(10)->get();
    }

    public function getDepartmentsProperty()
    {
        return Schema::hasTable('departments') ? DB::table('departments')->get() : collect([]);
    }

    public function getTeachersProperty()
    {
        return Schema::hasTable('teachers') ? DB::table('teachers')->get() : collect([]);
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
            $this->updateStatus = $case->status;
            $this->selectedTeacherId = $case->teacher_id ?? '';
            $this->showModal = true;
        }
    }

    // Update case status in database
    public function updateCaseStatus()
    {
        if ($this->selectedCase) {
            DB::table('cases')
                ->where('id', $this->selectedCase['id'])
                ->update(['status' => $this->updateStatus, 'updated_at' => now()]);

            $existingCaseId = $this->selectedCase['id'];
            $this->loadAdminData();
            $this->manageCase($existingCaseId);
            
            session()->flash('message', 'Case status successfully updated!');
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
            $this->loadAdminData();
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

<div class="space-y-8 animate-fade-in-up pb-12 relative">
    
    <!-- Admin Header Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-8 text-white shadow-xl relative overflow-hidden flex flex-col md:flex-row justify-between items-center border border-indigo-500/20">
        <div class="absolute -right-10 -bottom-10 opacity-10 pointer-events-none">
            <svg class="w-72 h-72" fill="currentColor" viewBox="0 0 24 24"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm0 10.99h7c-.53 4.12-3.28 7.79-7 8.94V12H5V6.3l7-3.11v8.8z"/></svg>
        </div>
        
        <div class="relative z-10 mb-6 md:mb-0">
            <div class="flex items-center space-x-3 mb-2">
                <span class="bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 px-3 py-1 rounded-full text-xs font-semibold">🔐 Admin Control Center</span>
            </div>
            <h1 class="text-3xl font-extrabold tracking-tight">System Administration Dashboard</h1>
            <p class="text-slate-400 text-sm mt-1">Monitor safety metrics, oversee disciplinary cases, and manage platform resources.</p>
        </div>

        <!-- Quick Action Toolbar Grid -->
        <div class="relative z-10 flex flex-wrap gap-2.5">
            <a href="/admin/cases" class="bg-indigo-600 hover:bg-indigo-500 text-white px-4 py-2.5 rounded-xl text-xs font-bold shadow-md transition-all flex items-center">
                <span class="mr-1.5">📁</span> [View Cases]
            </a>
            <a href="/admin/cases?filter=urgent" class="bg-rose-600 hover:bg-rose-500 text-white px-4 py-2.5 rounded-xl text-xs font-bold shadow-md transition-all flex items-center">
                <span class="mr-1.5">🚨</span> [View Urgent Cases]
            </a>
            <a href="/admin/teachers/create" class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center">
                <span class="mr-1.5">👨‍🏫</span> [Add Teacher]
            </a>
            <a href="/admin/counselors/create" class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center">
                <span class="mr-1.5">🧠</span> [Add Counselor]
            </a>
            <a href="/admin/mentorships/assign" class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-4 py-2.5 rounded-xl text-xs font-bold transition-all flex items-center">
                <span class="mr-1.5">🤝</span> [Assign Mentor]
            </a>
        </div>
    </div>

    <!-- SECTION 1: System Demographics & Personnel -->
    <div>
        <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4">Platform Personnel & Users</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 flex items-center justify-between hover:shadow-md transition-shadow">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase">Total Students</p>
                    <h3 class="text-3xl font-extrabold text-slate-900 mt-1">{{ number_format($totalStudents) }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl">🎓</div>
            </div>

            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 flex items-center justify-between hover:shadow-md transition-shadow">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase">Total Teachers</p>
                    <h3 class="text-3xl font-extrabold text-slate-900 mt-1">{{ number_format($totalTeachers) }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl">🏫</div>
            </div>

            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 flex items-center justify-between hover:shadow-md transition-shadow">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase">Total Mentors</p>
                    <h3 class="text-3xl font-extrabold text-slate-900 mt-1">{{ number_format($totalMentors) }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-xl">⭐</div>
            </div>

            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 flex items-center justify-between hover:shadow-md transition-shadow">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase">Total Counselors</p>
                    <h3 class="text-3xl font-extrabold text-slate-900 mt-1">{{ number_format($totalCounselors) }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl">🩺</div>
            </div>

        </div>
    </div>

    <!-- SECTION 2: Incident Cases & Reports Overview -->
    <div>
        <h2 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-4">Safety Incidents & Operational Status</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            
            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-slate-500 uppercase">Total Cases</p>
                    <h3 class="text-3xl font-extrabold text-slate-900 mt-1">{{ $totalCases }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xl">📊</div>
            </div>

            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-amber-600 uppercase">Open Cases</p>
                    <h3 class="text-3xl font-extrabold text-amber-600 mt-1">{{ $openCases }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl">⏳</div>
            </div>

            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-rose-600 uppercase">Anonymous Reports</p>
                    <h3 class="text-3xl font-extrabold text-rose-600 mt-1">{{ $urgentCases }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl">🕵️</div>
            </div>

            <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 flex items-center justify-between">
                <div>
                    <p class="text-xs font-semibold text-emerald-600 uppercase">Resolved Cases</p>
                    <h3 class="text-3xl font-extrabold text-emerald-600 mt-1">{{ $resolvedCases }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">✅</div>
            </div>

        </div>
    </div>

    <!-- SECTION 3: Secondary Metrics -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        
        <div class="bg-gradient-to-br from-teal-900 to-slate-900 text-white rounded-2xl p-6 shadow-sm flex items-center justify-between border border-teal-500/20">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-teal-400 bg-teal-500/10 px-2.5 py-1 rounded-md border border-teal-500/20">Secure Channels</span>
                <h3 class="text-3xl font-extrabold mt-3">{{ $anonymousReportsCount }}</h3>
                <p class="text-sm text-slate-300 mt-1">Anonymous Chat Sessions Logged</p>
            </div>
            <div class="text-4xl bg-teal-500/20 p-4 rounded-2xl border border-teal-500/30">🎭</div>
        </div>

        <div class="bg-gradient-to-br from-indigo-900 to-slate-900 text-white rounded-2xl p-6 shadow-sm flex items-center justify-between border border-indigo-500/20">
            <div>
                <span class="text-xs font-semibold uppercase tracking-wider text-indigo-400 bg-indigo-500/10 px-2.5 py-1 rounded-md border border-indigo-500/20">Support Queue</span>
                <h3 class="text-3xl font-extrabold mt-3">{{ $pendingCounselingRequests }}</h3>
                <p class="text-sm text-slate-300 mt-1">Pending Counseling Requests</p>
            </div>
            <div class="text-4xl bg-indigo-500/20 p-4 rounded-2xl border border-indigo-500/30">📅</div>
        </div>

    </div>

    <!-- SECTION 4: Recent Safety Cases Table with Live Search & Filters -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 flex flex-col md:flex-row justify-between items-center bg-slate-50/50 gap-4">
            <div>
                <h2 class="text-base font-bold text-slate-800">Recent Disciplinary & Safety Cases</h2>
                <p class="text-xs text-slate-500">Live feed of reported incidents requiring administrative tracking.</p>
            </div>
            
            <!-- Dashboard Filter Toolbar -->
            <div class="flex items-center space-x-3 w-full md:w-auto">
                <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search cases..." class="bg-white border border-slate-300 rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500">
                <select wire:model.live="departmentFilter" class="bg-white border border-slate-300 rounded-xl px-3 py-1.5 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500">
                    <option value="">All Depts</option>
                    @foreach($this->departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-[11px] font-bold uppercase tracking-wider border-b border-slate-200">
                        <th class="py-3.5 px-6">Case ID</th>
                        <th class="py-3.5 px-6">Category</th>
                        <th class="py-3.5 px-6">Privacy Level</th>
                        <th class="py-3.5 px-6">Assigned Teacher</th>
                        <th class="py-3.5 px-6">Status</th>
                        <th class="py-3.5 px-6 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($this->recentCases as $case)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-4 px-6 font-bold text-slate-800">
                                {{ $case->anonymous_case_id ?? ('SC-' . $case->id) }}
                            </td>
                            <td class="py-4 px-6 font-medium text-slate-700">
                                {{ $case->category_name ?? 'General Incident' }}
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
                            <td class="py-4 px-6 text-right">
                                <button wire:click="manageCase({{ $case->id }})" class="text-indigo-600 hover:text-indigo-900 font-semibold text-xs bg-indigo-50 px-3 py-1.5 rounded-lg border border-indigo-100 transition-colors">
                                    Manage & Assign
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-500">
                                No active cases recorded matching criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- CASE MANAGEMENT MODAL -->
    @if($showModal && $selectedCase)
        <div class="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl shadow-2xl max-w-lg w-full overflow-hidden border border-slate-100 animate-scale-up">
                
                <!-- Modal Header -->
                <div class="bg-slate-900 text-white px-6 py-5 flex items-center justify-between">
                    <div>
                        <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider">Case Management</span>
                        <h3 class="text-xl font-bold mt-0.5">{{ $selectedCase['anonymous_case_id'] ?? ('SC-' . $selectedCase['id']) }}</h3>
                    </div>
                    <button wire:click="closeModal" class="text-slate-400 hover:text-white p-2 rounded-xl hover:bg-slate-800 transition-colors">
                        ✕
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 space-y-5 max-h-[70vh] overflow-y-auto">
                    
                    @if(session()->has('message'))
                        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold p-3 rounded-xl">
                            {{ session('message') }}
                        </div>
                    @endif

                    <!-- Incident Overview -->
                    <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 rounded-2xl border border-slate-100 text-sm">
                        <div>
                            <span class="text-xs font-semibold text-slate-400 uppercase">Category</span>
                            <p class="font-bold text-slate-800 mt-0.5">{{ $selectedCase['category_name'] ?? 'General' }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-slate-400 uppercase">Privacy Level</span>
                            <p class="font-bold text-slate-800 mt-0.5">{{ $selectedCase['privacy_level'] ?? 'Anonymous' }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-slate-400 uppercase">Incident Date</span>
                            <p class="font-semibold text-slate-700 mt-0.5">{{ $selectedCase['incident_date'] ? \Carbon\Carbon::parse($selectedCase['incident_date'])->format('M j, Y') : 'Not specified' }}</p>
                        </div>
                        <div>
                            <span class="text-xs font-semibold text-slate-400 uppercase">Location</span>
                            <p class="font-semibold text-slate-700 mt-0.5">{{ $selectedCase['location'] ?? 'Not specified' }}</p>
                        </div>
                    </div>

                    <!-- Description -->
                    <div>
                        <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider">Description</span>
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
                        <div class="flex items-center space-x-3">
                            <select wire:model="selectedTeacherId" class="flex-1 bg-white border border-slate-300 rounded-xl px-4 py-2 text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-indigo-500">
                                <option value="">-- Choose Faculty Member --</option>
                                @foreach($this->teachers as $teacher)
                                    <option value="{{ $teacher->id }}">{{ $teacher->full_name }} ({{ $teacher->email }})</option>
                                @endforeach
                            </select>
                            <button wire:click="assignTeacher" class="bg-slate-900 hover:bg-slate-800 text-white font-bold px-4 py-2 rounded-xl text-xs shadow-md transition-all">
                                Assign
                            </button>
                        </div>
                    </div>

                    <!-- Update Status Form -->
                    <div class="pt-2 border-t border-slate-100">
                        <label class="block text-xs font-bold text-slate-700 uppercase mb-2">Update Case Status</label>
                        <div class="flex items-center space-x-3">
                            <select wire:model="updateStatus" class="flex-1 bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-semibold text-slate-800 focus:ring-2 focus:ring-indigo-500">
                                <option value="Submitted">Submitted</option>
                                <option value="Acknowledged">Acknowledged</option>
                                <option value="Under Review">Under Review</option>
                                <option value="Resolved">Resolved</option>
                            </select>
                            <button wire:click="updateCaseStatus" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold px-5 py-2.5 rounded-xl text-xs shadow-md transition-all">
                                Save Status
                            </button>
                        </div>
                    </div>

                </div>

                <!-- Modal Footer -->
                <div class="bg-slate-50 px-6 py-4 border-t border-slate-100 flex justify-end">
                    <button wire:click="closeModal" class="bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold px-5 py-2 rounded-xl text-xs transition-colors">
                        Close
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