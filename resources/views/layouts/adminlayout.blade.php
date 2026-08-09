<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeCampus - Admin Dashboard</title>
    
    <!-- Fonts -->
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts / Styles (Assuming you are using Vite and Tailwind) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Livewire Styles -->
    @livewireStyles
</head>
<body class="bg-gray-50 text-gray-800 font-sans flex h-screen overflow-hidden">

    <!-- Sidebar -->
    <aside class="w-64 bg-gray-900 text-gray-300 flex flex-col transition-all duration-300">
        <!-- Brand -->
        <div class="h-16 flex items-center px-6 bg-gray-950 text-white font-bold text-xl tracking-wide">
            🛡️ SafeCampus
        </div>

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto py-4">
            <ul class="space-y-1">
                <li>
                    <a href="/admindashboard" class="flex items-center px-6 py-3 text-gray-100 bg-gray-800 hover:bg-gray-800 hover:text-white transition-colors">
                        <span class="mr-3">📊</span> Dashboard
                    </a>
                </li>
                
                <li class="px-6 py-2 mt-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    Incident Management
                </li>
                <li>
                    <a href="/viewallcases" class="flex items-center px-6 py-3 hover:bg-gray-800 hover:text-white transition-colors">
                        <span class="mr-3">📁</span> All Cases
                    </a>
                </li>
                <li>
                    <a href="/critical" class="flex items-center px-6 py-3 hover:bg-gray-800 hover:text-white transition-colors">
                        <span class="mr-3">⚠️</span> Urgent Reports
                    </a>
                </li>
                <li>
    <a href="/graphs" class="flex items-center px-6 py-3 hover:bg-gray-800 hover:text-white transition-colors">
        <span class="mr-3">📊</span> Graphical Reports
    </a>
</li>

                <li class="px-6 py-2 mt-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    User Management
                </li>
                <li>
                    <a href="#" class="flex items-center px-6 py-3 hover:bg-gray-800 hover:text-white transition-colors">
                        <span class="mr-3">🎓</span> Students
                    </a>
                </li>
                <li>
                    <a href="/add_teacher" class="flex items-center px-6 py-3 hover:bg-gray-800 hover:text-white transition-colors">
                        <span class="mr-3">👨‍🏫</span> Teachers & Mentors
                    </a>
                </li>
                <li>
                    <a href="/add_psy" class="flex items-center px-6 py-3 hover:bg-gray-800 hover:text-white transition-colors">
                        <span class="mr-3">🧠</span> Psychologists
                    </a>
                </li>

                <li class="px-6 py-2 mt-4 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    System Setup
                </li>
                <li>
                    <a href="/add_dept" class="flex items-center px-6 py-3 hover:bg-gray-800 hover:text-white transition-colors">
                        <span class="mr-3">🏢</span> Departments
                    </a>
                </li>
                 <li>
                    <a href="/add_batch" class="flex items-center px-6 py-3 hover:bg-gray-800 hover:text-white transition-colors">
                        <span class="mr-3">🏢</span> Batches
                    </a>
                </li>
                <li>
                    <a href="#" class="flex items-center px-6 py-3 hover:bg-gray-800 hover:text-white transition-colors">
                        <span class="mr-3">⚙️</span> Settings
                    </a>
                </li>
            </ul>
        </nav>

        <!-- User / Logout -->
        <div class="p-4 bg-gray-950 border-t border-gray-800">
            <div class="flex items-center">
                <div class="w-8 h-8 rounded-full bg-indigo-500 flex items-center justify-center text-white font-bold">
                    A
                </div>
                <div class="ml-3">
                    <p class="text-sm text-white font-medium">Admin User</p>
                    <a href="/loginroutes" class="text-xs text-red-400 hover:text-red-300">Logout</a>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col min-w-0 bg-white">
        
        <!-- Top Header -->
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6">
            <h2 class="text-xl font-semibold text-gray-800">
                @yield('header_title', 'Dashboard') <!-- Optional dynamic title -->
            </h2>
            <div class="flex items-center space-x-4">
                <button class="text-gray-500 hover:text-gray-700">
                    🔔 <span class="bg-red-500 text-white text-xs rounded-full px-1.5 py-0.5 relative -top-2 -left-2">3</span>
                </button>
            </div>
        </header>

        <!-- Dynamic Content Area -->
        <main class="flex-1 overflow-y-auto p-6 bg-gray-50">
            @yield('content')
        </main>
        
    </div>

    <!-- Livewire Scripts -->
    @livewireScripts
</body>
</html>