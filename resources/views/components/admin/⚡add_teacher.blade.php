<?php

use Livewire\Component;
use App\Models\Teacher;
use App\Models\Department;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

new class extends Component
{
    // State variables
    public $teachers = [];
    public $departments = [];
    
    // Form fields
    public $teacherId = null;
    public $department_id = '';
    public $full_name = '';
    public $email = '';
    public $password = '';
    public $is_mentor = false;

    // Mode toggles
    public $isEditMode = false;
    public $isDeleteMode = false;

    // --- MENTOR ASSIGNMENT MODAL STATE ---
    public $showMentorModal = false;
    public $assigningTeacherId = null;
    public $assigningTeacherName = '';
    
    // Filters for the modal
    public $searchStudent = '';
    public $filterDepartment = '';
    public $filterCourse = '';
    public $filterBatch = '';
    
    // Dynamic dropdown options for the modal filters
    public $modalCourses = [];
    public $modalBatches = [];

    // Load data when component mounts
    public function mount()
    {
        $this->loadData();
    }

    // Fetch from database
    public function loadData()
    {
        $this->teachers = Teacher::with('department')->orderBy('id', 'desc')->get();
        $this->departments = Department::orderBy('name', 'asc')->get();
    }

    // --- STANDARD CRUD METHODS ---

    public function save()
    {
        $this->validate([
            'department_id' => 'required|exists:departments,id',
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:teachers,email',
            'password' => 'required|string|min:6',
            'is_mentor' => 'boolean',
        ]);

        Teacher::create([
            'department_id' => $this->department_id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'password' => Hash::make($this->password),
            'is_mentor' => $this->is_mentor ? 1 : 0,
        ]);

        $this->resetFields();
        $this->loadData();
        session()->flash('success', 'Teacher added successfully.');
    }

    public function edit($id)
    {
        $this->resetValidation();
        $teacher = Teacher::findOrFail($id);
        
        $this->teacherId = $teacher->id;
        $this->department_id = $teacher->department_id;
        $this->full_name = $teacher->full_name;
        $this->email = $teacher->email;
        $this->is_mentor = (bool) $teacher->is_mentor;
        $this->password = ''; 
        
        $this->isEditMode = true;
        $this->isDeleteMode = false;
    }

    public function update()
    {
        $this->validate([
            'department_id' => 'required|exists:departments,id',
            'full_name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('teachers', 'email')->ignore($this->teacherId)],
            'password' => 'nullable|string|min:6',
            'is_mentor' => 'boolean',
        ]);

        $teacher = Teacher::findOrFail($this->teacherId);
        
        $updateData = [
            'department_id' => $this->department_id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'is_mentor' => $this->is_mentor ? 1 : 0,
        ];

        if (!empty($this->password)) {
            $updateData['password'] = Hash::make($this->password);
        }

        $teacher->update($updateData);

        $this->resetFields();
        $this->loadData();
        session()->flash('success', 'Teacher updated successfully.');
    }

    public function confirmDelete($id)
    {
        $this->resetValidation();
        $teacher = Teacher::findOrFail($id);
        
        $this->teacherId = $teacher->id;
        $this->department_id = $teacher->department_id;
        $this->full_name = $teacher->full_name;
        $this->email = $teacher->email;
        
        $this->isEditMode = false;
        $this->isDeleteMode = true;
    }

    public function delete()
    {
        Teacher::destroy($this->teacherId);

        $this->resetFields();
        $this->loadData();
        session()->flash('success', 'Teacher deleted successfully.');
    }

    public function cancel()
    {
        $this->resetFields();
    }

    private function resetFields()
    {
        $this->teacherId = null;
        $this->department_id = '';
        $this->full_name = '';
        $this->email = '';
        $this->password = '';
        $this->is_mentor = false;
        $this->isEditMode = false;
        $this->isDeleteMode = false;
        $this->resetValidation();
    }


    // --- MENTOR ASSIGNMENT LOGIC ---

    public function openMentorModal($id, $name)
    {
        $this->assigningTeacherId = $id;
        $this->assigningTeacherName = $name;
        $this->showMentorModal = true;
        
        // Reset filters
        $this->searchStudent = '';
        $this->filterDepartment = '';
        $this->filterCourse = '';
        $this->filterBatch = '';
        $this->modalCourses = [];
        $this->modalBatches = [];
    }

    public function closeMentorModal()
    {
        $this->showMentorModal = false;
        $this->assigningTeacherId = null;
    }

    // Lifecycle hook: triggers automatically when filterDepartment changes
    public function updatedFilterDepartment($value)
    {
        $this->filterCourse = '';
        $this->filterBatch = '';
        $this->modalBatches = [];
        
        if ($value) {
            $this->modalCourses = DB::table('courses')->where('department_id', $value)->orderBy('name')->get();
        } else {
            $this->modalCourses = [];
        }
    }

    // Lifecycle hook: triggers automatically when filterCourse changes
    public function updatedFilterCourse($value)
    {
        $this->filterBatch = '';
        
        if ($value) {
            $this->modalBatches = DB::table('batches')->where('course_id', $value)->orderBy('start_year', 'desc')->get();
        } else {
            $this->modalBatches = [];
        }
    }

    // Fetch the list of students for the modal dynamically based on filters
    public function getFilteredStudents()
    {
        if (!$this->showMentorModal) return [];

        // Base query joining tables to get department, course, batch, and current mentor info
        $query = DB::table('students')
            ->leftJoin('batches', 'students.batch_id', '=', 'batches.id')
            ->leftJoin('courses', 'batches.course_id', '=', 'courses.id')
            ->leftJoin('departments', 'courses.department_id', '=', 'departments.id')
            // Get current active mentor
            ->leftJoin('mentorships', function($join) {
                $join->on('students.id', '=', 'mentorships.student_id')
                     ->where('mentorships.still_assigned', '=', 1);
            })
            ->leftJoin('teachers as current_mentor', 'mentorships.teacher_id', '=', 'current_mentor.id')
            ->select(
                'students.id', 
                'students.full_name', 
                'students.enrollment_no', 
                'batches.start_year', 
                'batches.end_year', 
                'courses.name as course_name', 
                'departments.name as department_name',
                'current_mentor.id as mentor_id',
                'current_mentor.full_name as mentor_name'
            );

        // Apply Search Filter
        if (!empty($this->searchStudent)) {
            $query->where(function($q) {
                $q->where('students.full_name', 'like', '%' . $this->searchStudent . '%')
                  ->orWhere('students.enrollment_no', 'like', '%' . $this->searchStudent . '%');
            });
        }

        // Apply Dropdown Filters
        if (!empty($this->filterBatch)) {
            $query->where('students.batch_id', $this->filterBatch);
        } elseif (!empty($this->filterCourse)) {
            $query->where('batches.course_id', $this->filterCourse);
        } elseif (!empty($this->filterDepartment)) {
            $query->where('courses.department_id', $this->filterDepartment);
        }

        return $query->take(30)->get(); // Limit to 30 for UI performance
    }

    // The actual backend insertion logic
    public function assignStudentToMentor($studentId)
    {
        // 1. Remove this student from their old mentors
        DB::table('mentorships')
            ->where('student_id', $studentId)
            ->update(['still_assigned' => 0]);

        // 2. Assign to the new mentor
        DB::table('mentorships')->insert([
            'teacher_id' => $this->assigningTeacherId,
            'student_id' => $studentId,
            'still_assigned' => 1,
            // assigned_date uses CURRENT_TIMESTAMP default
        ]);

        session()->flash('modal_success', 'Student successfully assigned!');
    }
};
?>

<div> <!-- Single root wrapper -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        {{-- FORM SECTION (Left Side) --}}
        <div class="lg:col-span-1">
            <div class="bg-white p-6 rounded-lg shadow border border-gray-200">
                <h3 class="text-lg font-bold text-gray-800 mb-4">
                    @if($isDeleteMode)
                        <span class="text-red-600">Delete Teacher</span>
                    @elseif($isEditMode)
                        <span class="text-indigo-600">Edit Teacher</span>
                    @else
                        Add New Teacher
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
                        <label class="block text-sm font-medium text-gray-700 mb-1">Department</label>
                        <select wire:model="department_id" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100 disabled:text-gray-500" @if($isDeleteMode) disabled @endif>
                            <option value="">-- Select Department --</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                            @endforeach
                        </select>
                        @error('department_id') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                        <input type="text" wire:model="full_name" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100 disabled:text-gray-500" placeholder="e.g., Jane Doe" @if($isDeleteMode) disabled @endif>
                        @error('full_name') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                        <input type="email" wire:model="email" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100 disabled:text-gray-500" placeholder="e.g., jane.doe@college.edu" @if($isDeleteMode) disabled @endif>
                        @error('email') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            Password
                            @if($isEditMode) <span class="text-xs font-normal text-gray-500">(Leave blank to keep current)</span> @endif
                        </label>
                        <input type="password" wire:model="password" class="w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-100 disabled:text-gray-500" placeholder="••••••••" @if($isDeleteMode) disabled @endif>
                        @error('password') <span class="text-red-500 text-xs mt-1">{{ $message }}</span> @enderror
                    </div>

                    <div class="mb-6 flex items-center">
                        <input type="checkbox" wire:model="is_mentor" id="is_mentor" class="h-4 w-4 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded disabled:opacity-50" @if($isDeleteMode) disabled @endif>
                        <label for="is_mentor" class="ml-2 block text-sm text-gray-900 font-medium">Assign as Student Mentor</label>
                    </div>

                    <div class="flex space-x-3 mt-6">
                        @if($isDeleteMode)
                            <button type="submit" class="w-full bg-red-600 text-white py-2 px-4 rounded-md hover:bg-red-700 transition">Confirm Delete</button>
                        @elseif($isEditMode)
                            <button type="submit" class="w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700 transition">Update</button>
                        @else
                            <button type="submit" class="w-full bg-gray-900 text-white py-2 px-4 rounded-md hover:bg-gray-800 transition">Save</button>
                        @endif

                        @if($isEditMode || $isDeleteMode)
                            <button type="button" wire:click="cancel" class="w-full bg-gray-200 text-gray-800 py-2 px-4 rounded-md hover:bg-gray-300 transition">Cancel</button>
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
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Name & Role</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            @forelse($teachers as $teacher)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="text-sm font-medium text-gray-900">{{ $teacher->full_name }}</div>
                                        <div class="text-xs text-gray-500">{{ $teacher->email }}</div>
                                        @if($teacher->is_mentor)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-indigo-100 text-indigo-800 mt-1">
                                                Mentor
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        {{ $teacher->department->name ?? 'Unassigned' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium space-x-2">
                                        <!-- Assign Students Button (Only visible if teacher is a mentor) -->
                                        @if($teacher->is_mentor)
                                            <button wire:click="openMentorModal({{ $teacher->id }}, '{{ addslashes($teacher->full_name) }}')" class="text-teal-600 hover:text-teal-900 inline-flex items-center">
                                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                                                Assign
                                            </button>
                                        @endif
                                        <button wire:click="edit({{ $teacher->id }})" class="text-indigo-600 hover:text-indigo-900">Edit</button>
                                        <button wire:click="confirmDelete({{ $teacher->id }})" class="text-red-600 hover:text-red-900">Delete</button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-6 py-4 text-center text-sm text-gray-500">
                                        No teachers found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL OVERLAY: ASSIGN STUDENTS --}}
    @if($showMentorModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto overflow-x-hidden bg-slate-900/60 backdrop-blur-sm p-4">
            <div class="relative w-full max-w-4xl bg-white rounded-2xl shadow-xl flex flex-col max-h-[90vh]">
                
                <!-- Modal Header -->
                <div class="flex justify-between items-center p-6 border-b border-gray-100">
                    <div>
                        <h3 class="text-xl font-bold text-slate-800">Assign Students to Mentor</h3>
                        <p class="text-sm text-slate-500 mt-1">Currently assigning to: <span class="font-semibold text-indigo-600">{{ $assigningTeacherName }}</span></p>
                    </div>
                    <button wire:click="closeMentorModal" class="text-slate-400 hover:text-slate-600 text-3xl leading-none">&times;</button>
                </div>

                <!-- Modal Body (Scrollable) -->
                <div class="p-6 overflow-y-auto flex-1 bg-slate-50">
                    
                    @if (session()->has('modal_success'))
                        <div class="mb-4 p-3 bg-green-100 text-green-700 rounded-lg text-sm flex items-center shadow-sm">
                            <span class="mr-2 font-bold">✓</span> {{ session('modal_success') }}
                        </div>
                    @endif

                    <!-- Filters Section -->
                    <div class="bg-white p-4 rounded-xl shadow-sm border border-slate-200 mb-6 grid grid-cols-1 md:grid-cols-4 gap-4">
                        
                        <!-- Search Box -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Search Name / ID</label>
                            <input type="text" wire:model.live="searchStudent" placeholder="Search students..." class="w-full text-sm border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <!-- Department Filter -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Department</label>
                            <select wire:model.live="filterDepartment" class="w-full text-sm border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">All Departments</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Course Filter -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Course</label>
                            <select wire:model.live="filterCourse" class="w-full text-sm border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500" @if(empty($filterDepartment)) disabled @endif>
                                <option value="">All Courses</option>
                                @foreach($modalCourses as $course)
                                    <option value="{{ $course->id }}">{{ $course->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Batch Filter -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">Batch</label>
                            <select wire:model.live="filterBatch" class="w-full text-sm border-gray-300 rounded-md focus:ring-indigo-500 focus:border-indigo-500" @if(empty($filterCourse)) disabled @endif>
                                <option value="">All Batches</option>
                                @foreach($modalBatches as $batch)
                                    <option value="{{ $batch->id }}">{{ $batch->start_year }} - {{ $batch->end_year }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Students List Table -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Student</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Program</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Current Mentor</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @forelse($this->getFilteredStudents() as $student)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-6 py-3 whitespace-nowrap">
                                            <div class="text-sm font-medium text-gray-900">{{ $student->full_name }}</div>
                                            <div class="text-xs text-gray-500">ID: {{ $student->enrollment_no }}</div>
                                        </td>
                                        <td class="px-6 py-3 whitespace-nowrap">
                                            <div class="text-sm text-gray-900">{{ $student->course_name ?? 'N/A' }}</div>
                                            <div class="text-xs text-gray-500">Batch: {{ $student->start_year }} - {{ $student->end_year }}</div>
                                        </td>
                                        <td class="px-6 py-3 whitespace-nowrap">
                                            @if($student->mentor_name)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800">
                                                    {{ $student->mentor_name }}
                                                </span>
                                            @else
                                                <span class="text-xs text-gray-400 italic">Unassigned</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-3 whitespace-nowrap text-right">
                                            @if($student->mentor_id == $assigningTeacherId)
                                                <button disabled class="bg-gray-100 text-gray-400 text-xs font-semibold py-1.5 px-3 rounded-md cursor-not-allowed">
                                                    Assigned
                                                </button>
                                            @else
                                                <button wire:click="assignStudentToMentor({{ $student->id }})" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold py-1.5 px-3 rounded-md shadow-sm transition-colors">
                                                    Assign
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-6 py-8 text-center text-gray-500">
                                            <div class="text-3xl mb-2">🔍</div>
                                            No students found matching your filters.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>