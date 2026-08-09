<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

new class extends Component
{
    public $mentors = [];

    public function mount()
    {
        $studentId = Auth::guard('student')->id();
        
        if ($studentId) {
            //dd($studentId);
            // Fetch currently active mentors assigned to this student
            $this->mentors = DB::table('mentorships')
                ->join('teachers', 'mentorships.teacher_id', '=', 'teachers.id')
                ->leftJoin('departments', 'teachers.department_id', '=', 'departments.id')
                ->where('mentorships.student_id', $studentId)
                ->where('mentorships.still_assigned', 1)
                ->select(
                    'teachers.id', 
                    'teachers.full_name', 
                    'teachers.email', 
                    'departments.name as department_name'
                )
                ->get();
        }
    }
};
?>

<div class="max-w-5xl mx-auto py-8 animate-fade-in-up">
    
    <!-- Page Header -->
    <div class="mb-8">
        <a href="/student/dashboard" class="text-sm text-indigo-600 hover:text-indigo-800 font-medium flex items-center mb-4 transition-colors">
            ← Back to Dashboard
        </a>
        <h1 class="text-3xl font-bold text-slate-800">My Mentor</h1>
        <p class="mt-2 text-slate-600 text-lg max-w-2xl">
            Your assigned faculty mentor is here to guide you, answer questions, and provide a safe space for support during your college journey.
        </p>
    </div>

    <!-- Mentors List -->
    <div class="space-y-6">
        @forelse($mentors as $mentor)
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden flex flex-col md:flex-row">
                
                <!-- Left Side: Mentor Profile Info -->
                <div class="p-6 md:p-8 md:w-1/2 lg:w-5/12 bg-slate-50 border-b md:border-b-0 md:border-r border-slate-100 flex flex-col justify-center items-center md:items-start text-center md:text-left">
                    
                    <!-- Avatar Placeholder -->
                    <div class="w-24 h-24 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center text-3xl font-bold mb-4 shadow-inner">
                        {{ substr($mentor->full_name, 0, 1) }}
                    </div>
                    
                    <h2 class="text-2xl font-bold text-slate-800 mb-1">{{ $mentor->full_name }}</h2>
                    <p class="text-sm font-medium text-indigo-600 mb-4 bg-indigo-50 px-3 py-1 rounded-full">
                        {{ $mentor->department_name ?? 'Faculty Member' }}
                    </p>
                    
                    <div class="space-y-2 w-full">
                        <div class="flex items-center justify-center md:justify-start text-slate-600 text-sm">
                            <span class="mr-3 text-lg">✉️</span>
                            <a href="mailto:{{ $mentor->email }}" class="hover:text-indigo-600 transition-colors">
                                {{ $mentor->email }}
                            </a>
                        </div>
                        <div class="flex items-center justify-center md:justify-start text-slate-600 text-sm">
                            <span class="mr-3 text-lg">🎓</span>
                            <span>Official Student Mentor</span>
                        </div>
                    </div>
                </div>

                <!-- Right Side: Chat & Communication Options -->
                <div class="p-6 md:p-8 md:w-1/2 lg:w-7/12 flex flex-col justify-center">
                    <h3 class="text-lg font-semibold text-slate-800 mb-4 text-center md:text-left">Connect with your mentor</h3>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        
                        <!-- Open Chat Option -->
                        <!-- Adjust the href to point to your actual chat route -->
                        <a href="/standardchat/{{ $mentor->id }}" class="group relative block p-5 bg-white rounded-xl border border-slate-200 shadow-sm hover:shadow-md hover:border-indigo-300 transition-all duration-200">
                            <div class="flex items-center mb-2">
                                <div class="w-8 h-8 bg-indigo-50 rounded-lg flex items-center justify-center mr-3 group-hover:scale-105 transition-transform">
                                    <span class="text-lg">💬</span>
                                </div>
                                <h4 class="font-semibold text-slate-800">Chat Openly</h4>
                            </div>
                            <p class="text-xs text-slate-500 mb-3 leading-relaxed">
                                Message using your real name. Best for general guidance, academics, and standard support.
                            </p>
                            <span class="text-sm font-medium text-indigo-600 group-hover:text-indigo-700 flex items-center">
                                Start standard chat <span class="ml-1 transition-transform group-hover:translate-x-1">→</span>
                            </span>
                        </a>

                        <!-- Anonymous Chat Option -->
                        <!-- Adjust the href to point to your actual chat route -->
                       <a href="/anonymouschat/{{ $mentor->id }}" class="group relative block p-5 bg-gradient-to-b from-teal-50 to-white rounded-xl border border-teal-200 shadow-sm hover:shadow-md hover:border-teal-400 transition-all duration-200">
                            <div class="flex items-center mb-2">
                                <div class="w-8 h-8 bg-teal-100 rounded-lg flex items-center justify-center mr-3 group-hover:scale-105 transition-transform">
                                    <span class="text-lg">🎭</span>
                                </div>
                                <h4 class="font-semibold text-teal-900">Chat Anonymously</h4>
                            </div>
                            <p class="text-xs text-teal-700 mb-3 leading-relaxed">
                                Your mentor will not know who you are. Best for sensitive issues, reporting, or seeking safe advice.
                            </p>
                            <span class="text-sm font-medium text-teal-700 group-hover:text-teal-800 flex items-center">
                                Start secure chat <span class="ml-1 transition-transform group-hover:translate-x-1">→</span>
                            </span>
                        </a>

                    </div>
                    
                    <p class="text-xs text-slate-400 mt-6 text-center md:text-left">
                        SafeCampus monitors communication metadata to ensure platform safety. <a href="#" class="underline hover:text-slate-600">Learn about our privacy policy</a>.
                    </p>
                </div>
            </div>
        @empty
            <!-- Empty State -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-12 text-center flex flex-col items-center">
                <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center text-4xl mb-4 border border-slate-100">
                    🤝
                </div>
                <h3 class="text-xl font-bold text-slate-800 mb-2">No Mentor Assigned Yet</h3>
                <p class="text-slate-500 max-w-md mx-auto mb-6">
                    It looks like the administration hasn't assigned a faculty mentor to you yet. If you need immediate assistance or support, please reach out directly to the counseling center.
                </p>
                <a href="/student/support" class="bg-indigo-600 text-white font-semibold py-2.5 px-6 rounded-lg shadow-sm hover:bg-indigo-700 transition-colors">
                    Find Support Resources
                </a>
            </div>
        @endforelse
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