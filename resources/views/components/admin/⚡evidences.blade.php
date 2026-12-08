<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

new class extends Component
{
    public $caseId;
    public $caseDetails = null;

    // Capture the case_id query parameter when the page loads
    public function mount()
    {
        $this->caseId = request()->query('case_id');

        if ($this->caseId && Schema::hasTable('cases')) {
            $this->caseDetails = DB::table('cases')
                ->leftJoin('incident_categories', 'cases.category_id', '=', 'incident_categories.id')
                ->select('cases.*', 'incident_categories.name as category_name')
                ->where('cases.id', $this->caseId)
                ->first();
        }
    }

    // Computed property to fetch all evidence files for this case from `case_evidence`
    public function getEvidencesProperty()
    {
        if (!$this->caseId || !Schema::hasTable('case_evidence')) {
            return collect([]);
        }

        return DB::table('case_evidence')
            ->where('case_id', $this->caseId)
            ->orderBy('uploaded_at', 'desc')
            ->get();
    }
};
?>

<div class="space-y-6 animate-fade-in-up pb-12 relative max-w-6xl mx-auto">
    
    <!-- Page Header Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-8 text-white shadow-xl relative overflow-hidden flex flex-col md:flex-row justify-between items-center border border-indigo-500/20">
        <div class="relative z-10 mb-4 md:mb-0">
            <span class="bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 px-3 py-1 rounded-full text-xs font-semibold">📎 Evidence Vault</span>
            <h1 class="text-3xl font-extrabold tracking-tight mt-2">
                @if($caseDetails)
                    Evidences for Case: {{ $caseDetails->anonymous_case_id ?? ('SC-' . $caseDetails->id) }}
                @else
                    All Uploaded Case Evidences
                @endif
            </h1>
            <p class="text-slate-400 text-sm mt-1">Inspect, preview, and download secure media or files uploaded for this incident report.</p>
        </div>
        <div class="relative z-10 flex items-center space-x-3">
            <a href="/viewallcases" class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-4 py-2.5 rounded-xl text-xs font-bold transition-all">
                ← Back to Cases Registry
            </a>
        </div>
    </div>

    @if($caseDetails)
        <!-- Case Summary Card -->
        <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-200 grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
            <div>
                <span class="text-xs font-semibold text-slate-400 uppercase">Category</span>
                <p class="font-bold text-slate-800 mt-0.5">{{ $caseDetails->category_name ?? 'General' }}</p>
            </div>
            <div>
                <span class="text-xs font-semibold text-slate-400 uppercase">Privacy Level</span>
                <p class="font-bold text-slate-800 mt-0.5">{{ $caseDetails->privacy_level ?? 'Anonymous' }}</p>
            </div>
            <div>
                <span class="text-xs font-semibold text-slate-400 uppercase">Current Status</span>
                <p class="font-bold text-indigo-600 mt-0.5">{{ $caseDetails->status ?? 'Submitted' }}</p>
            </div>
            <div>
                <span class="text-xs font-semibold text-slate-400 uppercase">Logged Date</span>
                <p class="font-semibold text-slate-700 mt-0.5">{{ \Carbon\Carbon::parse($caseDetails->created_at)->format('M j, Y') }}</p>
            </div>
        </div>
    @endif

    <!-- Evidences Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($this->evidences as $evidence)
            @php
              $fileUrl = route('admin.evidences.file', ['path' => ltrim($evidence->file_path, '/')]);
                $extension = pathinfo($evidence->file_path, PATHINFO_EXTENSION);
                $isImage = in_array(strtolower($extension), ['jpg', 'jpeg', 'png', 'gif', 'webp']);
            @endphp

            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-5 flex flex-col justify-between hover:shadow-md transition-shadow overflow-hidden">
                
                <div>
                    <!-- Preview Container -->
                    <div class="bg-slate-900 rounded-2xl h-48 flex items-center justify-center overflow-hidden relative border border-slate-800 mb-4">
                        @if($isImage)
                            <img src="{{ $fileUrl }}" alt="Evidence Image" class="w-full h-full object-cover">
                        @else
                            <div class="text-center p-6 text-slate-300">
                                <span class="text-5xl block mb-2">📄</span>
                                <span class="text-xs uppercase font-bold tracking-wider bg-slate-800 px-3 py-1 rounded-lg text-indigo-400">{{ $extension ?: 'FILE' }}</span>
                            </div>
                        @endif
                    </div>

                    <!-- File Details -->
                    <div class="space-y-1 mb-4">
                        <p class="text-xs font-bold text-slate-800 truncate" title="{{ basename($evidence->file_path) }}">
                            {{ basename($evidence->file_path) }}
                        </p>
                        <p class="text-[11px] text-slate-400 font-medium">
                            Uploaded: {{ \Carbon\Carbon::parse($evidence->uploaded_at)->format('M j, Y • h:i A') }}
                        </p>
                    </div>
                </div>

                <!-- Action Button -->
                <div class="pt-3 border-t border-slate-100">
                    <a href="{{ $fileUrl }}" target="_blank" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-2.5 rounded-xl text-xs shadow-md transition-colors flex items-center justify-center space-x-2">
                        <span>🔍 View / Download File</span>
                    </a>
                </div>

            </div>
        @empty
            <div class="col-span-full bg-white border border-slate-200 rounded-3xl py-16 text-center text-slate-500 shadow-sm">
                <span class="text-4xl block mb-3">📁</span>
                <h3 class="text-base font-bold text-slate-800">No Evidence Found</h3>
                <p class="text-xs text-slate-400 mt-1">There are no files or evidence documents uploaded for this case.</p>
            </div>
        @endforelse
    </div>

</div>

<style>
    .animate-fade-in-up { animation: fadeInUp 0.4s ease-out forwards; }
    @keyframes fadeInUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
</style>