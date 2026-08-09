<?php

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    use WithFileUploads;

    // Cases data
    public $cases = [];
    
    // Modal state
    public $selectedCaseId = null;
    public $selectedCaseDisplayId = '';
    
    // File upload data
    public $evidenceFiles = [];
    
    // Anonymous tracking search
    public $searchTrackingId = '';

    public function mount()
    {
        $this->loadCases();
    }

    public function loadCases()
    {
        $studentId = Auth::guard('student')->id();
        
        if ($studentId) {
            // Fetch cases linked to this student, joining the categories table for the name
            $this->cases = DB::table('cases')
                ->leftJoin('incident_categories', 'cases.category_id', '=', 'incident_categories.id')
                ->where('cases.student_id', $studentId)
                ->select('cases.*', 'incident_categories.name as category_name')
                ->orderBy('cases.id', 'desc')
                ->get();
        }
    }

    // Opens the modal to attach evidence
    public function openEvidenceModal($caseId, $displayId)
    {
        $this->selectedCaseId = $caseId;
        $this->selectedCaseDisplayId = $displayId;
        $this->evidenceFiles = [];
        $this->resetValidation();
    }

    // Closes the modal
    public function closeEvidenceModal()
    {
        $this->selectedCaseId = null;
        $this->selectedCaseDisplayId = '';
        $this->evidenceFiles = [];
        $this->resetValidation();
    }

    // Allows a student to find a case they reported completely anonymously
    public function findAnonymousCase()
    {
        $this->validate([
            'searchTrackingId' => 'required|string'
        ]);

        $case = DB::table('cases')
                    ->where('anonymous_case_id', strtoupper($this->searchTrackingId))
                    ->first();

        if ($case) {
            $this->openEvidenceModal($case->id, $case->anonymous_case_id);
            $this->searchTrackingId = ''; // Clear the input
        } else {
            session()->flash('error', "No case found with Tracking ID: {$this->searchTrackingId}");
        }
    }

    // Processes the file uploads and inserts them into the database
    public function uploadEvidence()
    {
        $this->validate([
            'evidenceFiles' => 'required|array|min:1',
            'evidenceFiles.*' => 'file|max:10240', // 10MB limit per file
        ]);

        if (!empty($this->evidenceFiles)) {
            $evidenceData = [];
            
            foreach ($this->evidenceFiles as $file) {
                // Save to storage/app/public/evidence
                $path = $file->store('evidence', 'public');
                
                $evidenceData[] = [
                    'case_id' => $this->selectedCaseId,
                    'file_path' => $path,
                ];
            }
            
            // Insert into the case_evidence table
            DB::table('case_evidence')->insert($evidenceData);
        }

        session()->flash('success', "Evidence successfully added to Case #{$this->selectedCaseDisplayId}.");
        $this->closeEvidenceModal();
    }
};
?>

<div class="max-w-6xl mx-auto py-8">
    
    <!-- Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-800">My Cases</h1>
            <p class="mt-2 text-slate-600">Track your reported incidents and provide additional evidence.</p>
        </div>
        <a href="/student/report" class="inline-flex items-center justify-center bg-indigo-600 text-white font-semibold py-2 px-6 rounded-lg shadow-sm hover:bg-indigo-700 transition-colors">
            + New Report
        </a>
    </div>

    <!-- Flash Messages -->
    @if (session()->has('success'))
        <div class="bg-teal-50 border-l-4 border-teal-500 p-4 rounded-r-lg shadow-sm mb-6 flex items-center">
            <span class="text-teal-500 text-xl mr-3">✓</span>
            <p class="text-teal-800 font-medium">{{ session('success') }}</p>
        </div>
    @endif
    @if (session()->has('error'))
        <div class="bg-rose-50 border-l-4 border-rose-500 p-4 rounded-r-lg shadow-sm mb-6 flex items-center">
            <span class="text-rose-500 text-xl mr-3">⚠</span>
            <p class="text-rose-800 font-medium">{{ session('error') }}</p>
        </div>
    @endif

    <!-- Search for Anonymous Case -->
    <div class="bg-indigo-900 rounded-xl p-6 mb-8 flex flex-col md:flex-row items-center justify-between shadow-sm">
        <div class="mb-4 md:mb-0 text-white">
            <h3 class="text-lg font-semibold mb-1">Have an Anonymous Tracking ID?</h3>
            <p class="text-indigo-200 text-sm">Cases reported as "Anonymous" do not appear below to protect your identity. Enter your tracking ID to attach evidence to it.</p>
        </div>
        <form wire:submit.prevent="findAnonymousCase" class="flex w-full md:w-auto gap-2">
            <input type="text" wire:model="searchTrackingId" placeholder="e.g. SC-A9F3X8" class="w-full md:w-48 px-4 py-2 rounded-lg border-none focus:ring-2 focus:ring-indigo-400">
            <button type="submit" class="bg-indigo-500 text-white px-4 py-2 rounded-lg font-semibold hover:bg-indigo-400 transition-colors whitespace-nowrap">
                Find Case
            </button>
        </form>
    </div>

    <!-- Cases Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($cases as $case)
            <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden flex flex-col">
                
                <div class="p-5 flex-1">
                    <div class="flex justify-between items-start mb-3">
                        <span class="text-sm font-mono font-bold text-slate-500">#{{ $case->anonymous_case_id }}</span>
                        
                        <!-- Status Badge -->
                        @php
                            $statusColors = [
                                'Submitted' => 'bg-slate-100 text-slate-800',
                                'Acknowledged' => 'bg-blue-100 text-blue-800',
                                'Under Review' => 'bg-amber-100 text-amber-800',
                                'Action Taken' => 'bg-teal-100 text-teal-800',
                                'Closed' => 'bg-green-100 text-green-800',
                            ];
                            $colorClass = $statusColors[$case->status] ?? 'bg-slate-100 text-slate-800';
                        @endphp
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $colorClass }}">
                            {{ $case->status }}
                        </span>
                    </div>
                    
                    <h3 class="text-lg font-semibold text-slate-800 mb-1">{{ $case->category_name ?? 'Incident' }}</h3>
                    <p class="text-xs text-slate-400 mb-4">
                        Reported on: {{ \Carbon\Carbon::parse($case->created_at ?? now())->format('M d, Y') }}
                    </p>
                    
                    <p class="text-sm text-slate-600 line-clamp-3">
                        {{ $case->description }}
                    </p>
                </div>
                
                <div class="p-4 bg-slate-50 border-t border-slate-100">
                    <button wire:click="openEvidenceModal({{ $case->id }}, '{{ $case->anonymous_case_id }}')" class="w-full bg-white border border-slate-300 text-slate-700 py-2 rounded-lg text-sm font-semibold hover:bg-slate-100 hover:text-indigo-600 transition-colors flex items-center justify-center">
                        <span class="mr-2">📎</span> Attach Evidence
                    </button>
                </div>
                
            </div>
        @empty
            <div class="col-span-full bg-white rounded-xl border border-slate-200 p-12 text-center">
                <div class="text-4xl mb-4">🌱</div>
                <h3 class="text-lg font-medium text-slate-800">No cases found.</h3>
                <p class="text-slate-500 mt-1">You haven't reported any incidents using this account.</p>
            </div>
        @endforelse
    </div>

    <!-- Evidence Upload Modal -->
    @if($selectedCaseId)
        <div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto overflow-x-hidden bg-slate-900/60 backdrop-blur-sm p-4">
            <div class="relative w-full max-w-md bg-white rounded-2xl shadow-xl p-6">
                
                <div class="flex justify-between items-center mb-5">
                    <h3 class="text-xl font-bold text-slate-800">Attach Evidence</h3>
                    <button wire:click="closeEvidenceModal" class="text-slate-400 hover:text-slate-600 text-2xl leading-none">&times;</button>
                </div>
                
                <p class="text-sm text-slate-600 mb-4">
                    Adding files to Case <span class="font-mono font-bold text-indigo-600">#{{ $selectedCaseDisplayId }}</span>.
                </p>

                <form wire:submit.prevent="uploadEvidence">
                    
                    <div class="border-2 border-dashed border-slate-300 rounded-xl p-6 text-center hover:bg-slate-50 transition-colors mb-4">
                        <input type="file" wire:model="evidenceFiles" multiple id="modal-evidence" class="hidden">
                        <label for="modal-evidence" class="cursor-pointer">
                            <div class="text-3xl mb-2">📁</div>
                            <span class="text-indigo-600 font-medium hover:text-indigo-800">Select multiple files</span>
                            <span class="block text-slate-500 text-xs mt-1">(Max 10MB per file)</span>
                        </label>
                        
                        <div wire:loading wire:target="evidenceFiles" class="text-sm text-indigo-600 font-medium mt-3">
                            Uploading to secure server...
                        </div>
                    </div>
                    @error('evidenceFiles.*') <span class="text-rose-500 text-xs block mb-3">{{ $message }}</span> @enderror
                    @error('evidenceFiles') <span class="text-rose-500 text-xs block mb-3">{{ $message }}</span> @enderror

                    @if($evidenceFiles)
                        <div class="mb-4 bg-slate-50 rounded-lg p-3 border border-slate-200 max-h-32 overflow-y-auto">
                            <ul class="space-y-1 text-sm text-slate-600">
                                @foreach($evidenceFiles as $file)
                                    <li class="flex items-center"><span class="mr-2">📄</span> {{ $file->getClientOriginalName() }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="flex gap-3 mt-6">
                        <button type="button" wire:click="closeEvidenceModal" class="flex-1 bg-white border border-slate-300 text-slate-700 py-2.5 rounded-lg font-semibold hover:bg-slate-50 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" wire:loading.attr="disabled" class="flex-1 bg-indigo-600 text-white py-2.5 rounded-lg font-semibold hover:bg-indigo-700 transition-colors disabled:opacity-50 flex justify-center items-center">
                            <span wire:loading.remove wire:target="uploadEvidence">Submit Files</span>
                            <span wire:loading wire:target="uploadEvidence">Saving...</span>
                        </button>
                    </div>
                </form>

            </div>
        </div>
    @endif

</div>