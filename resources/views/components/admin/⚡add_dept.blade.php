<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;

new class extends Component
{
    // State variables
    public $departments = [];
    public $name = '';
    public $departmentId = null;

    // Mode toggles
    public $isEditMode = false;
    public $isDeleteMode = false;

    // Load data when component mounts
    public function mount()
    {
        $this->loadDepartments();
    }

    // Fetch from database
    public function loadDepartments()
    {
        $this->departments = DB::table('departments')->orderBy('id', 'desc')->get();
    }

    // Create record
    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:255',
        ]);

        DB::table('departments')->insert([
            'name' => $this->name
        ]);

        $this->resetFields();
        $this->loadDepartments();
        session()->flash('success', 'Department created successfully.');
    }

    // Setup Edit form
    public function edit($id)
    {
        $this->resetValidation();
        $department = DB::table('departments')->where('id', $id)->first();
        
        $this->departmentId = $department->id;
        $this->name = $department->name;
        
        $this->isEditMode = true;
        $this->isDeleteMode = false;
    }

    // Update record
    public function update()
    {
        $this->validate([
            'name' => 'required|string|max:255',
        ]);

        DB::table('departments')->where('id', $this->departmentId)->update([
            'name' => $this->name
        ]);

        $this->resetFields();
        $this->loadDepartments();
        session()->flash('success', 'Department updated successfully.');
    }

    // Setup Delete form
    public function confirmDelete($id)
    {
        $this->resetValidation();
        $department = DB::table('departments')->where('id', $id)->first();
        
        $this->departmentId = $department->id;
        $this->name = $department->name;
        
        $this->isEditMode = false;
        $this->isDeleteMode = true;
    }

    // Delete record
    public function delete()
    {
        DB::table('departments')->where('id', $this->departmentId)->delete();

        $this->resetFields();
        $this->loadDepartments();
        session()->flash('success', 'Department deleted successfully.');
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
        $this->departmentId = null;
        $this->isEditMode = false;
        $this->isDeleteMode = false;
        $this->resetValidation();
    }
};
?>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    
    {{-- FORM SECTION (Left Side) --}}
    <div class="md:col-span-1">
        <div class="bg-white p-6 rounded-lg shadow border border-gray-200">
            <h3 class="text-lg font-bold text-gray-800 mb-4">
                @if($isDeleteMode)
                    <span class="text-red-600">Delete Department</span>
                @elseif($isEditMode)
                    <span class="text-indigo-600">Edit Department</span>
                @else
                    Add New Department
                @endif
            </h3>

            <!-- Flash Message -->
            @if (session()->has('success'))
                <div class="mb-4 p-3 bg-green-100 text-green-700 rounded text-sm">
                    {{ session('success') }}
                </div>
            @endif

            <form wire:submit.prevent="{{ $isDeleteMode ? 'delete' : ($isEditMode ? 'update' : 'save') }}">
                
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Department Name</label>
                    <input 
                        type="text" 
                        wire:model="name" 
                        class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100 disabled:text-gray-500"
                        placeholder="e.g., Computer Science"
                        @if($isDeleteMode) disabled @endif
                    >
                    @error('name') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                </div>

                <div class="flex space-x-3">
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
    <div class="md:col-span-2">
        <div class="bg-white rounded-lg shadow border border-gray-200 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Department Name</th>
                        <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($departments as $dept)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                #{{ $dept->id }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                {{ $dept->name }}
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                <button wire:click="edit({{ $dept->id }})" class="text-indigo-600 hover:text-indigo-900 mx-2">Edit</button>
                                <button wire:click="confirmDelete({{ $dept->id }})" class="text-red-600 hover:text-red-900 mx-2">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">
                                No departments found. Add your first one!
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>