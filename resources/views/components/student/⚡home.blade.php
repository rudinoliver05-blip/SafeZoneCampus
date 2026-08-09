<?php

use Livewire\Component;

new class extends Component
{
    
};
?>
<div>
<div class="max-w-7xl mx-auto animate-fade-in-up">
    
    <!-- 1. Welcome Section -->
    <div class="mb-10">
        <h1 class="text-3xl font-semibold text-slate-800 tracking-tight">Hi, Alex 👋</h1>
        <p class="mt-3 text-slate-600 max-w-2xl text-lg leading-relaxed">
            You’re not alone. Whether you need support, want to report something, or simply need someone to talk to, we’re here to help.
        </p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- LEFT COLUMN (Main Actions & Cases) -->
        <div class="lg:col-span-2 space-y-8">
            
            <!-- 2. Primary Actions Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                
                <!-- Report an Incident -->
                <a href="#" class="group relative block p-6 bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md hover:border-teal-300 transition-all duration-200">
                    <div class="w-12 h-12 bg-teal-50 rounded-xl flex items-center justify-center mb-4 group-hover:scale-105 transition-transform">
                        <span class="text-2xl">🛡️</span>
                    </div>
                    <h3 class="text-lg font-semibold text-slate-800 mb-1">Report an Incident</h3>
                    <p class="text-sm text-slate-500 mb-3">Report ragging, bullying, or harassment.</p>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-teal-100 text-teal-800">
                        You can report anonymously
                    </span>
                </a>

                <!-- I Need Support -->
                <a href="#" class="group relative block p-6 bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md hover:border-indigo-300 transition-all duration-200">
                    <div class="w-12 h-12 bg-indigo-50 rounded-xl flex items-center justify-center mb-4 group-hover:scale-105 transition-transform">
                        <span class="text-2xl">💙</span>
                    </div>
                    <h3 class="text-lg font-semibold text-slate-800 mb-1">I Need Support</h3>
                    <p class="text-sm text-slate-500 mb-3">Feel overwhelmed? Talk to a counselor or get emotional support.</p>
                </a>

                <!-- I Witnessed Something -->
                <a href="#" class="group relative block p-6 bg-white rounded-2xl border border-slate-200 shadow-sm hover:shadow-md hover:border-slate-300 transition-all duration-200">
                    <div class="w-12 h-12 bg-slate-100 rounded-xl flex items-center justify-center mb-4 group-hover:scale-105 transition-transform">
                        <span class="text-2xl">👁️</span>
                    </div>
                    <h3 class="text-lg font-semibold text-slate-800 mb-1">I Witnessed Something</h3>
                    <p class="text-sm text-slate-500">Report an incident you saw, even if you weren't directly involved.</p>
                </a>

                <!-- I Feel Unsafe -->
                <a href="#" class="group relative block p-6 bg-rose-50 rounded-2xl border border-rose-100 shadow-sm hover:shadow-md hover:bg-rose-100 transition-all duration-200">
                    <div class="w-12 h-12 bg-white rounded-xl flex items-center justify-center mb-4 group-hover:scale-105 transition-transform shadow-sm">
                        <span class="text-2xl">🚨</span>
                    </div>
                    <h3 class="text-lg font-semibold text-rose-900 mb-1">I Feel Unsafe</h3>
                    <p class="text-sm text-rose-700">Immediate campus safety and emergency resources.</p>
                </a>
            </div>

            <!-- 6. Anonymous Support Chat Banner -->
            <div class="bg-indigo-900 rounded-2xl p-6 sm:p-8 flex flex-col sm:flex-row items-center justify-between shadow-sm relative overflow-hidden">
                <!-- Background decorative shape -->
                <div class="absolute top-0 right-0 -mr-8 -mt-8 w-32 h-32 rounded-full bg-indigo-800 opacity-50 blur-2xl"></div>
                
                <div class="relative z-10 text-center sm:text-left mb-4 sm:mb-0">
                    <h3 class="text-xl font-semibold text-white mb-2">Need to talk, but not ready to share your identity?</h3>
                    <p class="text-indigo-200 text-sm max-w-md">Start a protected conversation with a support person. We won't know who you are unless you choose to tell us.</p>
                </div>
                <button class="relative z-10 whitespace-nowrap bg-white text-indigo-900 px-6 py-3 rounded-lg font-semibold shadow-sm hover:bg-indigo-50 transition-colors">
                    Start Anonymous Chat
                </button>
            </div>

            <!-- 4. My Active Cases -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-6 py-5 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                    <h3 class="text-lg font-semibold text-slate-800">My Active Cases</h3>
                    <a href="#" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">View All</a>
                </div>
                
                <ul class="divide-y divide-slate-100">
                    <!-- Case Item 1 -->
                    <li class="p-6 hover:bg-slate-50 transition-colors">
                        <div class="flex items-center justify-between flex-wrap gap-4">
                            <div>
                                <div class="flex items-center space-x-3 mb-1">
                                    <span class="text-sm font-mono font-medium text-slate-500">#SC-8F42K</span>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-100 text-amber-800">
                                        Under Review
                                    </span>
                                </div>
                                <p class="text-base font-medium text-slate-800">Harassment Report</p>
                                <p class="text-xs text-slate-500 mt-1">Last updated: Today, 10:30 AM</p>
                            </div>
                            <a href="#" class="px-4 py-2 bg-white border border-slate-200 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors shadow-sm">
                                View Case
                            </a>
                        </div>
                    </li>

                    <!-- Case Item 2 -->
                    <li class="p-6 hover:bg-slate-50 transition-colors">
                        <div class="flex items-center justify-between flex-wrap gap-4">
                            <div>
                                <div class="flex items-center space-x-3 mb-1">
                                    <span class="text-sm font-mono font-medium text-slate-500">#SC-92M1P</span>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                        Counseling Requested
                                    </span>
                                </div>
                                <p class="text-base font-medium text-slate-800">Mental Health Support</p>
                                <p class="text-xs text-slate-500 mt-1">Last updated: 2 days ago</p>
                            </div>
                            <a href="#" class="px-4 py-2 bg-white border border-slate-200 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-50 transition-colors shadow-sm">
                                View Case
                            </a>
                        </div>
                    </li>
                    
                    <!-- Empty State Example (Commented out) -->
                    {{-- 
                    <li class="p-8 text-center">
                        <div class="text-4xl mb-3">🌱</div>
                        <p class="text-slate-600 font-medium">You don't have any active cases.</p>
                        <p class="text-sm text-slate-500 mt-1">Need help? You can report something whenever you're ready.</p>
                    </li> 
                    --}}
                </ul>
            </div>
            
        </div>

        <!-- RIGHT COLUMN (Sidebar items) -->
        <div class="space-y-6">
            
            <!-- 3. Privacy & Anonymity Card -->
            <div class="bg-gradient-to-br from-teal-50 to-emerald-50 rounded-2xl p-6 border border-teal-100 shadow-sm">
                <div class="flex items-center space-x-3 mb-3">
                    <div class="w-8 h-8 rounded-full bg-teal-100 flex items-center justify-center text-teal-700">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M2.166 4.999A11.954 11.954 0 0010 1.944 11.954 11.954 0 0017.834 5c.11.65.166 1.32.166 2.001 0 5.225-3.34 9.67-8 11.317C5.34 16.67 2 12.225 2 7c0-.682.057-1.35.166-2.001zm11.541 3.708a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
                    </div>
                    <h3 class="text-lg font-semibold text-teal-900">Your privacy matters.</h3>
                </div>
                <p class="text-sm text-teal-800 leading-relaxed mb-4">
                    Choose how much information you share. You can report anonymously, communicate through a protected case chat, and reveal your identity only when you’re ready.
                </p>
                <a href="#" class="text-sm font-medium text-teal-700 hover:text-teal-900 flex items-center">
                    How does anonymity work? <span class="ml-1">→</span>
                </a>
            </div>

            <!-- 8. Recent Updates / Notifications -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-base font-semibold text-slate-800 mb-4">Recent Updates</h3>
                <ul class="space-y-4">
                    <li class="flex items-start space-x-3">
                        <div class="w-2 h-2 mt-2 rounded-full bg-indigo-500 flex-shrink-0"></div>
                        <div>
                            <p class="text-sm font-medium text-slate-800">You have a new SafeCampus update.</p>
                            <p class="text-xs text-slate-500 mt-0.5">2 hours ago</p>
                        </div>
                    </li>
                    <li class="flex items-start space-x-3">
                        <div class="w-2 h-2 mt-2 rounded-full bg-slate-300 flex-shrink-0"></div>
                        <div>
                            <p class="text-sm text-slate-600">Your counselor appointment is confirmed.</p>
                            <p class="text-xs text-slate-500 mt-0.5">Yesterday</p>
                        </div>
                    </li>
                </ul>
            </div>

            <!-- 5. Counseling & Support -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-base font-semibold text-slate-800 mb-4">Professional Support</h3>
                <div class="space-y-3">
                    <a href="#" class="flex items-center p-3 rounded-xl border border-slate-100 hover:bg-slate-50 hover:border-slate-300 transition-colors">
                        <span class="text-xl mr-3">📅</span>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-slate-800">Book an Appointment</p>
                            <p class="text-xs text-slate-500">Schedule time with a counselor</p>
                        </div>
                    </a>
                    <a href="#" class="flex items-center p-3 rounded-xl border border-slate-100 hover:bg-slate-50 hover:border-slate-300 transition-colors">
                        <span class="text-xl mr-3">🤝</span>
                        <div class="flex-1">
                            <p class="text-sm font-medium text-slate-800">Talk to a Student Mentor</p>
                            <p class="text-xs text-slate-500">Peer-to-peer guidance</p>
                        </div>
                    </a>
                </div>
            </div>

            <!-- 7. Helpful Resources -->
            <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
                <h3 class="text-base font-semibold text-slate-800 mb-4">Helpful Resources</h3>
                <ul class="space-y-3 text-sm">
                    <li>
                        <a href="#" class="flex items-center text-slate-600 hover:text-indigo-600 transition-colors">
                            <span class="mr-2 text-slate-400">📄</span> Anti-Ragging Policies
                        </a>
                    </li>
                    <li>
                        <a href="#" class="flex items-center text-slate-600 hover:text-indigo-600 transition-colors">
                            <span class="mr-2 text-slate-400">🧠</span> Managing Stress & Anxiety
                        </a>
                    </li>
                    <li>
                        <a href="#" class="flex items-center text-slate-600 hover:text-indigo-600 transition-colors">
                            <span class="mr-2 text-slate-400">❓</span> Frequently Asked Questions
                        </a>
                    </li>
                </ul>
            </div>

        </div>
    </div>
</div>

<!-- Optional subtle entry animation style -->
<style>
    .animate-fade-in-up {
        animation: fadeInUp 0.6s ease-out forwards;
    }
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>
</div>