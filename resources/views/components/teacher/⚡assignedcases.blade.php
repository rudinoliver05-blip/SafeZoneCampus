<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public $search = '';
    public $statusFilter = '';

    // Modal & Follow-up State
    public $showModal = false;
    public $selectedCase = null;
    public $updateStatus = 'Submitted';
    public $newFollowUpNotes = '';
    public $followUpFile = null;

    public function getAssignedCasesProperty()
    {
        $teacherId = Auth::guard('teacher')->id() ?? Auth::id();

        if (!Schema::hasTable('cases')) return collect([]);

        $query = DB::table('cases')
            ->leftJoin('incident_categories', 'cases.category_id', '=', 'incident_categories.id')
            ->leftJoin('students', 'cases.student_id', '=', 'students.id')
            ->where('cases.teacher_id', $teacherId)
            ->select(
                'cases.*', 
                'incident_categories.name as category_name', 
                'students.full_name as student_name', 
                'students.enrollment_no as student_id_no'
            );

        if (!empty($this->search)) {
            $searchTerm = '%' . $this->search . '%';
            $query->where(function($q) use ($searchTerm) {
                $q->where('cases.anonymous_case_id', 'like', $searchTerm)
                  ->orWhere('cases.description', 'like', $searchTerm)
                  ->orWhere('students.full_name', 'like', $searchTerm);
            });
        }

        if (!empty($this->statusFilter)) {
            $query->where('cases.status', $this->statusFilter);
        }

        return $query->orderBy('cases.created_at', 'desc')->get();
    }

    public function getCaseFollowUpsProperty()
    {
        if (!$this->selectedCase || !Schema::hasTable('case_follow_ups')) {
            return collect([]);
        }

        return DB::table('case_follow_ups')
            ->leftJoin('teachers', 'case_follow_ups.teacher_id', '=', 'teachers.id')
            ->where('case_follow_ups.case_id', $this->selectedCase['id'])
            ->select('case_follow_ups.*', 'teachers.full_name as teacher_name')
            ->orderBy('case_follow_ups.created_at', 'desc')
            ->get();
    }

    public function manageCase($caseId)
    {
        $teacherId = Auth::guard('teacher')->id() ?? Auth::id();

        $case = DB::table('cases')
            ->leftJoin('incident_categories', 'cases.category_id', '=', 'incident_categories.id')
            ->leftJoin('students', 'cases.student_id', '=', 'students.id')
            ->select(
                'cases.*', 
                'incident_categories.name as category_name', 
                'students.full_name as student_name', 
                'students.enrollment_no as student_id_no', 
                'students.email as student_email'
            )
            ->where('cases.id', $caseId)
            ->where('cases.teacher_id', $teacherId)
            ->first();

        if ($case) {
            $this->selectedCase = (array) $case;
            $this->updateStatus = $case->status;
            $this->newFollowUpNotes = '';
            $this->followUpFile = null;
            $this->showModal = true;
        }
    }

    public function updateCaseStatus()
    {
        if ($this->selectedCase) {
            DB::table('cases')
                ->where('id', $this->selectedCase['id'])
                ->update(['status' => $this->updateStatus, 'updated_at' => now()]);

            $this->manageCase($this->selectedCase['id']);
            session()->flash('message', 'Case status successfully updated.');
        }
    }

    public function addFollowUp()
    {
        $this->validate([
            'newFollowUpNotes' => 'required|string|max:2000',
            'followUpFile' => 'nullable|file|max:10240', // Max 10MB file
        ]);

        $teacherId = Auth::guard('teacher')->id() ?? Auth::id();
        $filePath = null;

        if ($this->followUpFile) {
            $filePath = $this->followUpFile->store('case-evidence', 'public');
        }

        if (Schema::hasTable('case_follow_ups')) {
            DB::table('case_follow_ups')->insert([
                'case_id' => $this->selectedCase['id'],
                'teacher_id' => $teacherId,
                'notes' => $this->newFollowUpNotes,
                'file_path' => $filePath,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->newFollowUpNotes = '';
        $this->followUpFile = null;
        $this->manageCase($this->selectedCase['id']);

        session()->flash('message', 'Follow-up progress note successfully added.');
    }

    public function closeModal()
    {
        $this->showModal = false;
        $this->selectedCase = null;
    }
};
?>

<div class="space-y-6 animate-fade-in-up pb-12 relative">
    
    <!-- Page Header -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-8 text-white shadow-xl flex flex-col md:flex-row justify-between items-center border border-indigo-500/20">
        <div>
            <span class="bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 px-3 py-1 rounded-full text-xs font-semibold">👨‍🏫 Faculty Portal</span>
            <h1 class="text-3xl font-extrabold tracking-tight mt-2">My Assigned Cases</h1>
            <p class="text-slate-400 text-sm mt-1">Review cases assigned to you, provide progress updates, and upload follow-up documentation.</p>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search by case ID or description..." class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-medium text-slate-800 focus:ring-2 focus:ring-indigo-500">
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
    </div>

    <!-- Assigned Cases Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-[11px] font-bold uppercase tracking-wider border-b border-slate-200">
                        <th class="py-3.5 px-6">Case ID</th>
                        <th class="py-3.5 px-6">Category</th>
                        <th class="py-3.5 px-6">Privacy Level</th>
                        <th class="py-3.5 px-6">Status</th>
                        <th class="py-3.5 px-6">Date Logged</th>
                        <th class="py-3.5 px-6 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($this->assignedCases as $case)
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
                            <td class="py-4 px-6 text-slate-500 text-xs font-medium">
                                {{ \Carbon\Carbon::parse($case->created_at)->format('M j, Y') }}
                            </td>
                            <td class="py-4 px-6 text-right">
                                <button wire:click="manageCase({{ $case->id }})" class="text-indigo-600 hover:text-indigo-900 font-semibold text-xs bg-indigo-50 px-3.5 py-1.5 rounded-lg border border-indigo-100 transition-colors">
                                    Manage & Follow-up
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-500">
                                <span class="text-3xl block mb-2">📁</span>
                                No cases have been assigned to you yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MANAGEMENT & FOLLOW-UP MODAL -->
    @if($showModal && $selectedCase)
        <div class="fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl shadow-2xl max-w-2xl w-full overflow-hidden border border-slate-100 animate-scale-up flex flex-col max-h-[90vh]">
                
                <!-- Modal Header -->
                <div class="bg-slate-900 text-white px-6 py-5 flex items-center justify-between shrink-0">
                    <div>
                        <span class="text-xs font-bold text-indigo-400 uppercase tracking-wider">Teacher Case Management</span>
                        <h3 class="text-xl font-bold mt-0.5">{{ $selectedCase['anonymous_case_id'] ?? ('SC-' . $selectedCase['id']) }}</h3>
                    </div>
                    <button wire:click="closeModal" class="text-slate-400 hover:text-white p-2 rounded-xl hover:bg-slate-800 transition-colors">✕</button>
                </div>

                <!-- Modal Body (Scrollable) -->
                <div class="p-6 space-y-6 overflow-y-auto flex-1">
                    
                    @if(session()->has('message'))
                        <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold p-3.5 rounded-xl shadow-sm">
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
                            </div>
                        </div>
                    @else
                        <div class="bg-teal-50 border border-teal-100 rounded-2xl p-3.5 text-center">
                            <p class="text-xs font-semibold text-teal-800">🕵️ This case is anonymous. Student details are hidden.</p>
                        </div>
                    @endif

                    <!-- Update Status -->
                    <div>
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

                    <!-- ADD FOLLOW-UP FORM -->
                    <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 space-y-3">
                        <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Add Progress Note & Evidence</h4>
                        
                        <div>
                            <textarea wire:model="newFollowUpNotes" placeholder="Type notes, findings, or action steps taken..." rows="3" class="w-full bg-white border border-slate-300 rounded-xl p-3 text-xs text-slate-800 focus:ring-2 focus:ring-indigo-500 resize-none"></textarea>
                            @error('newFollowUpNotes') <span class="text-rose-500 text-[10px] font-bold">{{ $message }}</span> @enderror
                        </div>

                        <div class="flex items-center justify-between">
                            <input type="file" wire:model="followUpFile" class="text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                            
                            <button wire:click="addFollowUp" class="bg-slate-900 hover:bg-slate-800 text-white font-bold px-5 py-2.5 rounded-xl text-xs shadow-md transition-all">
                                <span wire:loading.remove wire:target="addFollowUp">Submit Follow-Up</span>
                                <span wire:loading wire:target="addFollowUp">Uploading...</span>
                            </button>
                        </div>
                        @error('followUpFile') <span class="text-rose-500 text-[10px] font-bold block">{{ $message }}</span> @enderror
                    </div>

                    <!-- TIMELINE OF EXISTING FOLLOW-UPS -->
                    <div class="border-t border-slate-200 pt-5 space-y-3">
                        <h4 class="text-xs font-bold text-slate-800 uppercase tracking-wider">Follow-Up History</h4>
                        
                        <div class="space-y-3">
                            @forelse($this->caseFollowUps as $followUp)
                                <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-2 shadow-sm">
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="font-bold text-slate-800">👨‍🏫 {{ $followUp->teacher_name ?? 'Faculty' }}</span>
                                        <span class="text-slate-400">{{ \Carbon\Carbon::parse($followUp->created_at)->format('M j, Y • h:i A') }}</span>
                                    </div>
                                    <p class="text-xs text-slate-700 leading-relaxed bg-slate-50 p-3 rounded-xl border border-slate-100">
                                        {{ $followUp->notes }}
                                    </p>
                                    
                                    @if(!empty($followUp->file_path))
                                        <div class="pt-1">
                                            <a href="{{ Storage::url($followUp->file_path) }}" target="_blank" class="inline-flex items-center space-x-1.5 text-xs font-bold text-indigo-600 hover:underline bg-indigo-50 px-3 py-1.5 rounded-lg border border-indigo-100">
                                                <span>📎</span>
                                                <span>View Attached Evidence / Report</span>
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            @empty
                                <div class="bg-slate-50 border border-slate-100 rounded-2xl p-6 text-center">
                                    <p class="text-xs text-slate-500">No follow-ups recorded for this case yet.</p>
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
    .animate-fade-in-up { animation: fadeInUp 0.4s ease-out forwards; }
    .animate-scale-up { animation: scaleUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
    @keyframes scaleUp { from { opacity: 0; transform: scale(0.95); } to { opacity: 1; transform: scale(1); } }
</style>