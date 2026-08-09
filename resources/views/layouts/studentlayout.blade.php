<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SafeCampus - Student Dashboard</title>
    
    <!-- Fonts -->
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts / Styles (Assuming Vite and Tailwind) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Livewire Styles -->
    @livewireStyles
</head>
<body class="bg-gray-50 text-gray-800 font-sans flex h-screen overflow-hidden">

    <!-- Sidebar -->
    <!-- Using a deep indigo tone to feel trustworthy and secure -->
    <aside class="w-64 bg-indigo-950 text-indigo-100 flex flex-col transition-all duration-300">
        <!-- Brand -->
        <div class="h-16 flex items-center px-6 bg-indigo-900 text-white font-bold text-xl tracking-wide border-b border-indigo-800">
            🛡️ SafeCampus
        </div>

        <!-- Navigation -->
        <nav class="flex-1 overflow-y-auto py-4">
            
            <!-- Quick Action Button -->
            <div class="px-6 mb-6">
                <a href="/report" class="block w-full text-center bg-white text-indigo-900 font-semibold py-2 rounded-md shadow hover:bg-gray-100 transition">
                    + Report Incident
                </a>
            </div>

            <ul class="space-y-1">
                <li>
                    <a href="#" class="flex items-center px-6 py-3 bg-indigo-900 text-white border-l-4 border-white transition-colors">
                        <span class="mr-3">🏠</span> Dashboard
                    </a>
                </li>
                
                <li class="px-6 py-2 mt-4 text-xs font-semibold text-indigo-300 uppercase tracking-wider">
                    My Activity
                </li>
                <li>
                    <a href="/mycases" class="flex items-center px-6 py-3 hover:bg-indigo-900 hover:text-white transition-colors">
                        <span class="mr-3">📁</span> My Cases
                    </a>
                </li>
                <li>
                    <a href="#" class="flex items-center px-6 py-3 hover:bg-indigo-900 hover:text-white transition-colors">
                        <span class="mr-3">💬</span> Anonymous Chats
                    </a>
                </li>

                <li class="px-6 py-2 mt-4 text-xs font-semibold text-indigo-300 uppercase tracking-wider">
                    Support
                </li>
                <li>
                    <a href="/talktopsy" class="flex items-center px-6 py-3 hover:bg-indigo-900 hover:text-white transition-colors">
                        <span class="mr-3">🧠</span> Talk to a Counselor
                    </a>
                </li>
                <li>
                    <a href="/mymentors" class="flex items-center px-6 py-3 hover:bg-indigo-900 hover:text-white transition-colors">
                        <span class="mr-3">🤝</span> My Mentor
                    </a>
                </li>
                <li>
                    <a href="#" class="flex items-center px-6 py-3 hover:bg-indigo-900 hover:text-white transition-colors">
                        <span class="mr-3">📚</span> Resources
                    </a>
                </li>

                <li class="px-6 py-2 mt-4 text-xs font-semibold text-indigo-300 uppercase tracking-wider">
                    Account & Privacy
                </li>
                <li>
                    <a href="#" class="flex items-center px-6 py-3 hover:bg-indigo-900 hover:text-white transition-colors">
                        <span class="mr-3">🔒</span> Privacy Settings
                    </a>
                </li>
                <li>
                    <a href="#" class="flex items-center px-6 py-3 hover:bg-indigo-900 hover:text-white transition-colors">
                        <span class="mr-3">🔑</span> Safe Reveal
                    </a>
                </li>
            </ul>
        </nav>

        <!-- User / Logout -->
        <div class="p-4 bg-indigo-900 border-t border-indigo-800">
            <div class="flex items-center">
                <div class="w-8 h-8 rounded-full bg-indigo-500 flex items-center justify-center text-white font-bold">
                    S
                </div>
                <div class="ml-3">
                    <p class="text-sm text-white font-medium">Student Profile</p>
                    <a href="/loginroutes" class="text-xs text-indigo-300 hover:text-white">Logout</a>
                </div>
            </div>
        </div>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col min-w-0 bg-gray-50">
        
        <!-- Top Header -->
        <header class="h-16 bg-white border-b border-gray-200 flex items-center justify-between px-6 shadow-sm z-10">
            <h2 class="text-xl font-semibold text-gray-800">
                @yield('header_title', 'Student Dashboard')
            </h2>
            
            <div class="flex items-center space-x-6">
                <!-- Notifications -->
                <button class="text-gray-500 hover:text-gray-700 relative">
                    🔔 
                    <span class="absolute top-0 right-0 -mt-1 -mr-1 flex h-3 w-3">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-3 w-3 bg-red-500"></span>
                    </span>
                </button>

                <!-- Emergency Safety Button -->
                <a href="#" class="flex items-center space-x-2 bg-red-50 text-red-700 border border-red-200 px-4 py-2 rounded-full font-semibold text-sm hover:bg-red-100 hover:border-red-300 transition">
                    <span>🚨</span>
                    <span>Immediate Danger</span>
                </a>
            </div>
        </header>

        <!-- Dynamic Content Area -->
        <main class="flex-1 overflow-y-auto p-6">
            <div class="max-w-7xl mx-auto">
                @yield('content')
            </div>
        </main>
        
    </div>

    <!-- Livewire Scripts -->
    @livewireScripts
</body>
</html>