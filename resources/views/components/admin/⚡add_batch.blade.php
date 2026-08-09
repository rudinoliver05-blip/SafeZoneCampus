<?php

use Livewire\Component;
use App\Models\Batch;
use App\Models\Course;

new class extends Component
{
    // State variables
    public $batches = [];
    public $courses = [];
    
    // Form fields
    public $batchId = null;
    public $course_id = '';
    public $start_year = '';
    public $end_year = '';

    // Mode toggles
    public $isEditMode = false;
    public $isDeleteMode = false;

    // Load data when component mounts
    public function mount()
    {
        // Default the start year to the current year to save clicks
        $this->start_year = date('Y');
        $this->end_year = date('Y') + 4; // Typical 4-year degree

        $this->loadData();
    }

    // Fetch from database
    public function loadData()
    {
        // Load batches with their associated course
        $this->batches = Batch::with('course')->orderBy('id', 'desc')->get();
        
        // Load courses (along with department names for clarity in the dropdown)
        $this->courses = Course::with('department')->orderBy('name', 'asc')->get();
    }

    // Create record
    public function save()
    {
        $this->validate([
            'course_id' => 'required|exists:courses,id',
            'start_year' => 'required|integer|min:2000|max:2100',
            'end_year' => 'required|integer|gte:start_year', // Must be >= start_year
        ]);

        Batch::create([
            'course_id' => $this->course_id,
            'start_year' => $this->start_year,
            'end_year' => $this->end_year,
        ]);

        $this->resetFields();
        $this->loadData();
        session()->flash('success', 'Batch added successfully.');
    }

    // Setup Edit form
    public function edit($id)
    {
        $this->resetValidation();
        $batch = Batch::findOrFail($id);
        
        $this->batchId = $batch->id;
        $this->course_id = $batch->course_id;
        $this->start_year = $batch->start_year;
        $this->end_year = $batch->end_year;
        
        $this->isEditMode = true;
        $this->isDeleteMode = false;
    }

    // Update record
    public function update()
    {
        $this->validate([
            'course_id' => 'required|exists:courses,id',
            'start_year' => 'required|integer|min:2000|max:2100',
            'end_year' => 'required|integer|gte:start_year',
        ]);

        $batch = Batch::findOrFail($this->batchId);
        $batch->update([
            'course_id' => $this->course_id,
            'start_year' => $this->start_year,
            'end_year' => $this->end_year,
        ]);

        $this->resetFields();
        $this->loadData();
        session()->flash('success', 'Batch updated successfully.');
    }

    // Setup Delete form
    public function confirmDelete($id)
    {
        $this->resetValidation();
        $batch = Batch::findOrFail($id);
        
        $this->batchId = $batch->id;
        $this->course_id = $batch->course_id;
        $this->start_year = $batch->start_year;
        $this->end_year = $batch->end_year;
        
        $this->isEditMode = false;
        $this->isDeleteMode = true;
    }

    // Delete record
    public function delete()
    {
        Batch::destroy($this->batchId);

        $this->resetFields();
        $this->loadData();
        session()->flash('success', 'Batch deleted successfully.');
    }

    // Cancel action
    public function cancel()
    {
        $this->resetFields();
    }

    // Reset component state
    private function resetFields()
    {
        $this->batchId = null;
        $this->course_id = '';
        $this->start_year = date('Y');
        $this->end_year = date('Y') + 4;
        $this->isEditMode = false;
        $this->isDeleteMode = false;
        $this->resetValidation();
    }
};
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    
    {{-- FORM SECTION (Left Side) --}}
    <div class="lg:col-span-1">
        <div class="bg-white p-6 rounded-lg shadow border border-gray-200">
            <h3 class="text-lg font-bold text-gray-800 mb-4">
                @if($isDeleteMode)
                    <span class="text-red-600">Delete Batch</span>
                @elseif($isEditMode)
                    <span class="text-indigo-600">Edit Batch</span>
                @else
                    Add New Batch
                @endif
            </h3>

            <!-- Flash Message -->
            @if (session()->has('success'))
                <div class="mb-4 p-3 bg-green-100 text-green-700 rounded text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <form wire:submit.prevent="{{ $isDeleteMode ? 'delete' : ($isEditMode ? 'update' : 'save') }}">
                
                <!-- Course Dropdown -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Course</label>
                    <select 
                        wire:model="course_id" 
                        class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100 disabled:text-gray-500"
                        @if($isDeleteMode) disabled @endif
                    >
                        <option value="">-- Choose a Course --</option>
                        @foreach($courses as $course)
                            <option value="{{ $course->id }}">
                                {{ $course->name }} 
                                @if($course->department) ({{ $course->department->name }}) @endif
                            </option>
                        @endforeach
                    </select>
                    @error('course_id') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <!-- Start Year -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Start Year</label>
                        <input 
                            type="number" 
                            wire:model="start_year" 
                            class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100 disabled:text-gray-500"
                            placeholder="e.g., 2024"
                            @if($isDeleteMode) disabled @endif
                        >
                        @error('start_year') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                    </div>

                    <!-- End Year -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">End Year</label>
                        <input 
                            type="number" 
                            wire:model="end_year" 
                            class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100 disabled:text-gray-500"
                            placeholder="e.g., 2028"
                            @if($isDeleteMode) disabled @endif
                        >
                        @error('end_year') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="flex space-x-3 mt-4">
                    @if($isDeleteMode)
                        <button type="submit" class="w-full bg-red-600 text-white py-2 px-4 rounded-md hover:bg-red-700 transition">
                            Confirm Delete
                        </button>
                    @elseif($isEditMode)
                        <button type="submit" class="w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700 transition">
                            Update
                        </button>
                    @else
                        <button type="submit" class="w-full bg-gray-900 text-white py-2 px-4 rounded-md hover:bg-gray-800 transition">
                            Save
                        </button>
                    @endif

                    @if($isEditMode || $isDeleteMode)
                        <button type="button" wire:click="cancel" class="w-full bg-gray-200 text-gray-800 py-2 px-4 rounded-md hover:bg-gray-300 transition">
                            Cancel
                        </button>
                    @endif
                </div>
            </form>
        </div>
    </div>

    {{-- TABLE SECTION (Right Side) --}}
    <div class="lg:col-span-2">
        <div class="bg-white rounded-lg shadow border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Course</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Timeline</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($batches as $batch)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    #{{ $batch->id }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    {{ $batch->course->name ?? 'Unassigned' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        {{ $batch->start_year }} - {{ $batch->end_year }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <button wire:click="edit({{ $batch->id }})" class="text-indigo-600 hover:text-indigo-900 mx-2">Edit</button>
                                    <button wire:click="confirmDelete({{ $batch->id }})" class="text-red-600 hover:text-red-900 mx-2">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-4 text-center text-sm text-gray-500">
                                    No batches found. Add your first one!
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>