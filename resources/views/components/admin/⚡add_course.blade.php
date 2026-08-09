<?php

use Livewire\Component;
use App\Models\Course;
use App\Models\Department;

new class extends Component
{
    // State variables
    public $courses = [];
    public $departments = []; // For the dropdown
    
    // Form fields
    public $courseId = null;
    public $name = '';
    public $department_id = '';

    // Mode toggles
    public $isEditMode = false;
    public $isDeleteMode = false;

    // Load data when component mounts
    public function mount()
    {
        $this->loadData();
    }

    // Fetch from database
    public function loadData()
    {
        // Load courses with their associated department to prevent N+1 query issues
        $this->courses = Course::with('department')->orderBy('id', 'desc')->get();
        
        // Load departments for the select dropdown
        $this->departments = Department::orderBy('name', 'asc')->get();
    }

    // Create record
    public function save()
    {
        $this->validate([
            'department_id' => 'required|exists:departments,id',
            'name' => 'required|string|max:255',
        ]);

        Course::create([
            'department_id' => $this->department_id,
            'name' => $this->name
        ]);

        $this->resetFields();
        $this->loadData();
        session()->flash('success', 'Course created successfully.');
    }

    // Setup Edit form
    public function edit($id)
    {
        $this->resetValidation();
        $course = Course::findOrFail($id);
        
        $this->courseId = $course->id;
        $this->department_id = $course->department_id;
        $this->name = $course->name;
        
        $this->isEditMode = true;
        $this->isDeleteMode = false;
    }

    // Update record
    public function update()
    {
        $this->validate([
            'department_id' => 'required|exists:departments,id',
            'name' => 'required|string|max:255',
        ]);

        $course = Course::findOrFail($this->courseId);
        $course->update([
            'department_id' => $this->department_id,
            'name' => $this->name
        ]);

        $this->resetFields();
        $this->loadData();
        session()->flash('success', 'Course updated successfully.');
    }

    // Setup Delete form
    public function confirmDelete($id)
    {
        $this->resetValidation();
        $course = Course::findOrFail($id);
        
        $this->courseId = $course->id;
        $this->department_id = $course->department_id;
        $this->name = $course->name;
        
        $this->isEditMode = false;
        $this->isDeleteMode = true;
    }

    // Delete record
    public function delete()
    {
        Course::destroy($this->courseId);

        $this->resetFields();
        $this->loadData();
        session()->flash('success', 'Course deleted successfully.');
    }

    // Cancel action
    public function cancel()
    {
        $this->resetFields();
    }

    // Reset component state
    private function resetFields()
    {
        $this->name = '';
        $this->department_id = '';
        $this->courseId = null;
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
                    <span class="text-red-600">Delete Course</span>
                @elseif($isEditMode)
                    <span class="text-indigo-600">Edit Course</span>
                @else
                    Add New Course
                @endif
            </h3>

            <!-- Flash Message -->
            @if (session()->has('success'))
                <div class="mb-4 p-3 bg-green-100 text-green-700 rounded text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <form wire:submit.prevent="{{ $isDeleteMode ? 'delete' : ($isEditMode ? 'update' : 'save') }}">
                
                <!-- Department Dropdown -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Select Department</label>
                    <select 
                        wire:model="department_id" 
                        class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100 disabled:text-gray-500"
                        @if($isDeleteMode) disabled @endif
                    >
                        <option value="">-- Choose a Department --</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                        @endforeach
                    </select>
                    @error('department_id') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <!-- Course Name -->
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Course Name</label>
                    <input 
                        type="text" 
                        wire:model="name" 
                        class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100 disabled:text-gray-500"
                        placeholder="e.g., B.Tech Cyber Security"
                        @if($isDeleteMode) disabled @endif
                    >
                    @error('name') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <!-- Action Buttons -->
                <div class="flex space-x-3 mt-6">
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
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Course Name</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($courses as $course)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    #{{ $course->id }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                    {{ $course->name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ $course->department->name ?? 'Unassigned' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <button wire:click="edit({{ $course->id }})" class="text-indigo-600 hover:text-indigo-900 mx-2">Edit</button>
                                    <button wire:click="confirmDelete({{ $course->id }})" class="text-red-600 hover:text-red-900 mx-2">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-4 text-center text-sm text-gray-500">
                                    No courses found. Add your first one!
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>