<?php

use Livewire\Component;
use Livewire\WithFileUploads; // 1. Import the file uploads trait
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

new class extends Component
{
    use WithFileUploads; // 2. Use the trait inside the class

    // Form fields mapped to your schema
    public $category_id = '';
    public $description = '';
    public $incident_date = '';
    public $location = '';
    public $privacy_level = 'Anonymous'; 
    
    // Array to hold multiple evidence files
    public $evidenceFiles = []; 
    
    // For the category dropdown
    public $categories = [];

    public function mount()
    {
        $this->categories = DB::table('incident_categories')->get();
    }

    public function submitReport()
    {
        // 1. Validate the form data AND the files
        $this->validate([
            'category_id' => 'required|integer|exists:incident_categories,id',
            'description' => 'required|string',
            'incident_date' => 'nullable|date|before_or_equal:today',
            'location' => 'nullable|string|max:255',
            'privacy_level' => 'required|in:Anonymous,Confidential,Identified',
            'evidenceFiles.*' => 'nullable|file|max:10240', // Max 10MB per file
        ]);

        // 2. Handle the Student ID based on Privacy Level
        $studentId = ($this->privacy_level === 'Anonymous') ? null : Auth::guard('student')->id();

        // 3. Generate the required anonymous_case_id
        $generatedCaseId = 'SC-' . strtoupper(Str::random(6));

        // 4. Format the Datetime for MySQL
        $formattedDate = null;
        if (!empty($this->incident_date)) {
            $formattedDate = date('Y-m-d H:i:s', strtotime($this->incident_date));
        }

        // 5. Save the Case and GET THE NEW ID back
        $newCaseDatabaseId = DB::table('cases')->insertGetId([
            'anonymous_case_id' => $generatedCaseId,
            'student_id' => $studentId,
            'category_id' => $this->category_id,
            'description' => $this->description,
            'incident_date' => $formattedDate,
            'location' => $this->location ?: null,
            'privacy_level' => $this->privacy_level,
            'status' => 'Submitted',
        ]);

        // 6. Handle Evidence File Uploads
        if (!empty($this->evidenceFiles)) {
            $evidenceData = [];
            
            foreach ($this->evidenceFiles as $file) {
                // Store the file in 'storage/app/public/evidence'
                $path = $file->store('evidence', 'public');
                
                // Add to our batch insert array
                $evidenceData[] = [
                    'case_id' => $newCaseDatabaseId, // Link to the case we just created
                    'file_path' => $path,
                    // uploaded_at is handled automatically by MySQL DEFAULT_GENERATED
                ];
            }
            
            // Insert all evidence records into the database at once
            DB::table('case_evidence')->insert($evidenceData);
        }

        // 7. Reset form and show success message
        $this->reset(['category_id', 'description', 'incident_date', 'location', 'evidenceFiles']);
        $this->privacy_level = 'Anonymous'; 
        
        session()->flash('success', "Your report has been submitted securely. Your tracking ID is $generatedCaseId.");
    }
};
?>

<div class="max-w-4xl mx-auto py-8 animate-fade-in-up">
    
    <!-- Page Header -->
    <div class="mb-8">
        <a href="/student/dashboard" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium flex items-center mb-4">
            ← Back to Dashboard
        </a>
        <h1 class="text-3xl font-bold text-slate-800">Report an Incident</h1>
        <p class="mt-2 text-slate-600 text-lg">
            This is a safe space. Share what happened, and we will take it from here. 
        </p>
    </div>

    @if (session()->has('success'))
        <div class="bg-teal-50 border-l-4 border-teal-500 p-6 rounded-r-xl shadow-sm mb-8 flex items-start">
            <div class="text-teal-500 text-2xl mr-4">🛡️</div>
            <div>
                <h3 class="text-teal-800 font-bold text-lg">Report Submitted Successfully</h3>
                <p class="text-teal-700 mt-1">{{ session('success') }}</p>
                <p class="text-teal-600 text-sm mt-2 font-medium">Please save your tracking ID. It is the only way to track an anonymous case.</p>
            </div>
        </div>
    @endif

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
        <form wire:submit.prevent="submitReport" class="divide-y divide-slate-100">
            
            <!-- STEP 1: Privacy Setting -->
            <div class="p-6 sm:p-8 bg-slate-50">
                <h3 class="text-lg font-semibold text-slate-800 mb-4">1. Choose your privacy level</h3>
                
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <label class="relative flex cursor-pointer rounded-xl border p-4 hover:border-indigo-300 transition-colors {{ $privacy_level === 'Anonymous' ? 'border-indigo-500 bg-indigo-50/50 ring-1 ring-indigo-500' : 'border-slate-200 bg-white' }}">
                        <input type="radio" wire:model.live="privacy_level" name="privacy" value="Anonymous" class="sr-only">
                        <div class="flex-1">
                            <span class="block text-indigo-900 font-semibold text-sm mb-1">🎭 Anonymous</span>
                            <span class="text-xs text-slate-500 leading-tight block">Your identity is completely hidden from everyone.</span>
                        </div>
                    </label>

                    <label class="relative flex cursor-pointer rounded-xl border p-4 hover:border-indigo-300 transition-colors {{ $privacy_level === 'Confidential' ? 'border-indigo-500 bg-indigo-50/50 ring-1 ring-indigo-500' : 'border-slate-200 bg-white' }}">
                        <input type="radio" wire:model.live="privacy_level" name="privacy" value="Confidential" class="sr-only">
                        <div class="flex-1">
                            <span class="block text-slate-900 font-semibold text-sm mb-1">🔒 Confidential</span>
                            <span class="text-xs text-slate-500 leading-tight block">Only authorized counselors know who you are.</span>
                        </div>
                    </label>

                    <label class="relative flex cursor-pointer rounded-xl border p-4 hover:border-indigo-300 transition-colors {{ $privacy_level === 'Identified' ? 'border-indigo-500 bg-indigo-50/50 ring-1 ring-indigo-500' : 'border-slate-200 bg-white' }}">
                        <input type="radio" wire:model.live="privacy_level" name="privacy" value="Identified" class="sr-only">
                        <div class="flex-1">
                            <span class="block text-slate-900 font-semibold text-sm mb-1">🙋 Identified</span>
                            <span class="text-xs text-slate-500 leading-tight block">Your identity is shared for a formal investigation.</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- STEP 2: Incident Details -->
            <div class="p-6 sm:p-8 space-y-6">
                <h3 class="text-lg font-semibold text-slate-800 mb-2">2. What happened?</h3>
                
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Incident Category</label>
                    <select wire:model="category_id" class="w-full sm:w-1/2 border-slate-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 py-2.5">
                        <option value="">-- Select a Category --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Detailed Description</label>
                    <p class="text-xs text-slate-500 mb-2">Please provide as much detail as you feel comfortable sharing.</p>
                    <textarea wire:model="description" rows="5" class="w-full border-slate-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 py-2.5" placeholder="Type here..."></textarea>
                    @error('description') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Date of Incident (Optional)</label>
                        <input type="datetime-local" wire:model="incident_date" max="{{ date('Y-m-d\TH:i') }}" class="w-full border-slate-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 py-2.5">
                        @error('incident_date') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Location (Optional)</label>
                        <input type="text" wire:model="location" class="w-full border-slate-300 rounded-lg shadow-sm focus:ring-indigo-500 focus:border-indigo-500 py-2.5" placeholder="e.g., Boys Hostel, 2nd Floor">
                        @error('location') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror
                    </div>
                </div>
            </div>

            <!-- STEP 3: Evidence Upload -->
            <div class="p-6 sm:p-8 space-y-4">
                <h3 class="text-lg font-semibold text-slate-800">3. Attach Evidence (Optional)</h3>
                <p class="text-xs text-slate-500 mb-4">You can upload screenshots, photos, or documents that support your report. (Max 10MB per file)</p>
                
                <div class="border-2 border-dashed border-slate-300 rounded-xl p-6 text-center hover:bg-slate-50 transition-colors">
                    <input type="file" wire:model="evidenceFiles" multiple id="evidence" class="hidden">
                    <label for="evidence" class="cursor-pointer">
                        <div class="text-3xl mb-2">📁</div>
                        <span class="text-indigo-600 font-medium hover:text-indigo-800">Click to upload files</span>
                        <span class="text-slate-500 text-sm"> or drag and drop</span>
                    </label>

                    <!-- Loading Indicator while files are being uploaded to Livewire -->
                    <div wire:loading wire:target="evidenceFiles" class="text-sm text-indigo-600 font-medium mt-3">
                        Uploading... please wait.
                    </div>
                </div>
                @error('evidenceFiles.*') <span class="text-rose-500 text-xs mt-1">{{ $message }}</span> @enderror

                <!-- File Preview List -->
                @if($evidenceFiles)
                    <div class="mt-4 bg-slate-50 rounded-lg p-4 border border-slate-200">
                        <h4 class="text-sm font-medium text-slate-700 mb-2">Files ready to submit:</h4>
                        <ul class="space-y-2">
                            @foreach($evidenceFiles as $file)
                                <li class="text-sm text-slate-600 flex items-center">
                                    <span class="mr-2">📄</span> {{ $file->getClientOriginalName() }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            <!-- Submit Section -->
            <div class="p-6 sm:p-8 bg-slate-50 flex items-center justify-between flex-wrap gap-4">
                <p class="text-xs text-slate-500 max-w-sm">
                    By submitting, you agree to the SafeCampus terms. False reporting may lead to disciplinary action.
                </p>
                <!-- Disable button while uploading to prevent errors -->
                <button type="submit" wire:loading.attr="disabled" class="bg-indigo-600 text-white font-semibold py-3 px-8 rounded-xl shadow-sm hover:bg-indigo-700 focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors w-full sm:w-auto text-center disabled:opacity-50">
                    <span wire:loading.remove wire:target="submitReport">Submit Secure Report</span>
                    <span wire:loading wire:target="submitReport">Submitting...</span>
                </button>
            </div>
            
        </form>
    </div>
</div>

<style>
    .animate-fade-in-up {
        animation: fadeInUp 0.5s ease-out forwards;
    }
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>