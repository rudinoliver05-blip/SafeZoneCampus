<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeZone - Portal Selection</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-950 text-white min-h-screen flex flex-col items-center justify-center p-6 relative overflow-hidden">

    <!-- Background Glow Effects -->
    <div class="absolute -top-40 -left-40 w-96 h-96 bg-indigo-600/20 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-teal-600/20 rounded-full blur-3xl pointer-events-none"></div>

    <!-- Main Container -->
    <div class="max-w-4xl w-full mx-auto text-center relative z-10 space-y-8">
        
        <!-- Header Text -->
        <div class="space-y-3">
            <span class="bg-indigo-500/10 border border-indigo-500/30 text-indigo-400 px-4 py-1.5 rounded-full text-xs font-bold uppercase tracking-widest shadow-inner">
                🛡️ Secure Campus Portal
            </span>
            <h1 class="text-4xl sm:text-5xl font-black tracking-tight text-white">
                Welcome to SafeZone
            </h1>
            <p class="text-slate-400 text-sm sm:text-base max-w-lg mx-auto leading-relaxed">
                Please select your portal role below to access secure reporting, student support, and administration management.
            </p>
        </div>

        <!-- Role Selection Grid (4 Options) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 pt-4">
            
            <!-- 1. ADMIN CARD -->
            <a href="/adminlogin" class="group bg-slate-900 border border-slate-800 hover:border-indigo-500/50 rounded-3xl p-6 text-center transition-all duration-300 hover:shadow-xl hover:shadow-indigo-500/10 hover:-translate-y-1 flex flex-col items-center">
                <div class="w-16 h-16 rounded-2xl bg-indigo-500/10 text-indigo-400 flex items-center justify-center text-3xl mb-4 border border-indigo-500/20 group-hover:scale-110 transition-transform">
                    🔐
                </div>
                <h3 class="text-lg font-bold text-white group-hover:text-indigo-400 transition-colors">Admin</h3>
                <p class="text-xs text-slate-400 mt-1 leading-relaxed">System oversight, cases & department management.</p>
                <span class="mt-6 text-xs font-bold text-indigo-400 opacity-0 group-hover:opacity-100 transition-opacity flex items-center">
                    Access Portal →
                </span>
            </a>

            <!-- 2. TEACHER CARD -->
            <a href="/teacherlogin" class="group bg-slate-900 border border-slate-800 hover:border-blue-500/50 rounded-3xl p-6 text-center transition-all duration-300 hover:shadow-xl hover:shadow-blue-500/10 hover:-translate-y-1 flex flex-col items-center">
                <div class="w-16 h-16 rounded-2xl bg-blue-500/10 text-blue-400 flex items-center justify-center text-3xl mb-4 border border-blue-500/20 group-hover:scale-110 transition-transform">
                    🏫
                </div>
                <h3 class="text-lg font-bold text-white group-hover:text-blue-400 transition-colors">Teacher</h3>
                <p class="text-xs text-slate-400 mt-1 leading-relaxed">Assigned student cases, follow-ups & messaging.</p>
                <span class="mt-6 text-xs font-bold text-blue-400 opacity-0 group-hover:opacity-100 transition-opacity flex items-center">
                    Access Portal →
                </span>
            </a>

            <!-- 3. COUNSELOR CARD -->
            <a href="/psylogin" class="group bg-slate-900 border border-slate-800 hover:border-purple-500/50 rounded-3xl p-6 text-center transition-all duration-300 hover:shadow-xl hover:shadow-purple-500/10 hover:-translate-y-1 flex flex-col items-center">
                <div class="w-16 h-16 rounded-2xl bg-purple-500/10 text-purple-400 flex items-center justify-center text-3xl mb-4 border border-purple-500/20 group-hover:scale-110 transition-transform">
                    🛋️
                </div>
                <h3 class="text-lg font-bold text-white group-hover:text-purple-400 transition-colors">Counselor</h3>
                <p class="text-xs text-slate-400 mt-1 leading-relaxed">Mental health sessions, slot management & chats.</p>
                <span class="mt-6 text-xs font-bold text-purple-400 opacity-0 group-hover:opacity-100 transition-opacity flex items-center">
                    Access Portal →
                </span>
            </a>

            <!-- 4. STUDENT CARD -->
            <a href="/studentlogin" class="group bg-slate-900 border border-slate-800 hover:border-teal-500/50 rounded-3xl p-6 text-center transition-all duration-300 hover:shadow-xl hover:shadow-teal-500/10 hover:-translate-y-1 flex flex-col items-center">
                <div class="w-16 h-16 rounded-2xl bg-teal-500/10 text-teal-400 flex items-center justify-center text-3xl mb-4 border border-teal-500/20 group-hover:scale-110 transition-transform">
                    🎓
                </div>
                <h3 class="text-lg font-bold text-white group-hover:text-teal-400 transition-colors">Student</h3>
                <p class="text-xs text-slate-400 mt-1 leading-relaxed">Anonymous reporting, mentor chat & counselor bookings.</p>
                <span class="mt-6 text-xs font-bold text-teal-400 opacity-0 group-hover:opacity-100 transition-opacity flex items-center">
                    Access Portal →
                </span>
            </a>

        </div>

        <!-- Footer Note -->
        <div class="pt-8 text-xs text-slate-500 border-t border-slate-900">
            &copy; 2026 SafeZone Campus Safety & Student Support System. All rights reserved.
        </div>

    </div>

</body>
</html>