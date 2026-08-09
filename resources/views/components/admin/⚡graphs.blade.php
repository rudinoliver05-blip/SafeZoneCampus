<?php

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

new class extends Component
{
    public $chartData = [];

    public function mount()
    {
        // Fail-safe if the table doesn't exist yet
        if (!Schema::hasTable('cases')) {
            $this->chartData = json_encode([]);
            return;
        }

        // 1. Priority Distribution (Critical, High, Medium, Low)
        $priorityRaw = DB::table('cases')->selectRaw('priority, count(*) as count')->groupBy('priority')->get();
        $priorities = ['Critical' => 0, 'High' => 0, 'Medium' => 0, 'Low' => 0];
        foreach($priorityRaw as $p) { $priorities[$p->priority ?? 'Medium'] = $p->count; }

        // 2. Assignment Distribution (Assigned vs Unassigned)
        $assignedCount = DB::table('cases')->whereNotNull('teacher_id')->count();
        $unassignedCount = DB::table('cases')->whereNull('teacher_id')->count();

        // 3. Privacy Level Distribution
        $privacyRaw = DB::table('cases')->selectRaw('privacy_level, count(*) as count')->groupBy('privacy_level')->get();
        $privacies = ['Anonymous' => 0, 'Confidential' => 0];
        foreach($privacyRaw as $p) { $privacies[$p->privacy_level ?? 'Anonymous'] = $p->count; }

        // 4. Case Status Distribution
        $statusRaw = DB::table('cases')->selectRaw('status, count(*) as count')->groupBy('status')->get();
        $statuses = ['Submitted' => 0, 'Acknowledged' => 0, 'Under Review' => 0, 'Resolved' => 0];
        foreach($statusRaw as $s) { $statuses[$s->status ?? 'Submitted'] = $s->count; }

        // 5. Category Distribution (For a Bar Chart)
        $categoriesRaw = DB::table('cases')
            ->leftJoin('incident_categories', 'cases.category_id', '=', 'incident_categories.id')
            ->selectRaw('COALESCE(incident_categories.name, "General") as name, count(cases.id) as count')
            ->groupBy('name')
            ->orderByDesc('count')
            ->limit(7) // Limit to top 7 categories for clean UI
            ->get();
            
        $categoryLabels = $categoriesRaw->pluck('name')->toArray();
        $categoryCounts = $categoriesRaw->pluck('count')->toArray();

        // Compile all data into a JSON object to pass to Chart.js
        $this->chartData = json_encode([
            'priorities' => array_values($priorities),
            'assignments' => [$assignedCount, $unassignedCount],
            'privacies' => array_values($privacies),
            'statuses' => array_values($statuses),
            'categories' => [
                'labels' => $categoryLabels,
                'data' => $categoryCounts
            ]
        ]);
    }
};
?>

<div class="space-y-6 animate-fade-in-up pb-12">
    
    <!-- Header Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 rounded-3xl p-8 text-white shadow-xl relative overflow-hidden flex flex-col md:flex-row justify-between items-center border border-indigo-500/20">
        <div class="relative z-10 mb-4 md:mb-0">
            <span class="bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 px-3 py-1 rounded-full text-xs font-semibold">
                📊 Analytics Engine
            </span>
            <h1 class="text-3xl font-extrabold tracking-tight mt-2">Case Insights & Metrics</h1>
            <p class="text-slate-400 text-sm mt-1">Visualize system health, identify trends, and track faculty response metrics.</p>
        </div>
        <div class="relative z-10 flex items-center space-x-3">
            <a href="/admin/dashboard" class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-4 py-2.5 rounded-xl text-xs font-bold transition-all">
                ← Back to Dashboard
            </a>
        </div>
    </div>

    <!-- Charts Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6" wire:ignore>
        
        <!-- Chart 1: Priorities (Doughnut) -->
        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200 flex flex-col items-center">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider w-full text-left mb-4">Case Priority Levels</h3>
            <div class="relative w-full aspect-square max-w-[220px]">
                <canvas id="priorityChart"></canvas>
            </div>
        </div>

        <!-- Chart 2: Assignments (Pie) -->
        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200 flex flex-col items-center">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider w-full text-left mb-4">Faculty Assignments</h3>
            <div class="relative w-full aspect-square max-w-[220px]">
                <canvas id="assignmentChart"></canvas>
            </div>
        </div>

        <!-- Chart 3: Privacy Levels (Doughnut) -->
        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200 flex flex-col items-center">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider w-full text-left mb-4">Privacy Demographics</h3>
            <div class="relative w-full aspect-square max-w-[220px]">
                <canvas id="privacyChart"></canvas>
            </div>
        </div>

        <!-- Chart 4: Statuses (Polar Area / Pie) -->
        <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200 flex flex-col items-center">
            <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider w-full text-left mb-4">Current Case Statuses</h3>
            <div class="relative w-full aspect-square max-w-[220px]">
                <canvas id="statusChart"></canvas>
            </div>
        </div>

    </div>

    <!-- Wide Chart: Categories (Bar Chart) -->
    <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-200" wire:ignore>
        <h3 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-6">Top Incident Categories</h3>
        <div class="relative w-full h-72">
            <canvas id="categoryChart"></canvas>
        </div>
    </div>

    <!-- Chart.js Injection & Initialization -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('livewire:initialized', () => {
            const rawData = @json($chartData);
            if(!rawData || rawData === '[]') return;
            
            const data = JSON.parse(rawData);

            // Chart Configuration Defaults
            Chart.defaults.font.family = "'Inter', 'sans-serif'";
            Chart.defaults.color = '#64748b';
            const commonOptions = { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15, font: { size: 11, weight: 'bold' } } } }, cutout: '65%' };

            // 1. Priority Doughnut Chart
            new Chart(document.getElementById('priorityChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Critical', 'High', 'Medium', 'Low'],
                    datasets: [{
                        data: data.priorities,
                        backgroundColor: ['#ef4444', '#f97316', '#3b82f6', '#10b981'],
                        borderWidth: 0, hoverOffset: 4
                    }]
                },
                options: commonOptions
            });

            // 2. Assignments Pie Chart
            new Chart(document.getElementById('assignmentChart'), {
                type: 'pie',
                data: {
                    labels: ['Assigned to Faculty', 'Unassigned (Action Required)'],
                    datasets: [{
                        data: data.assignments,
                        backgroundColor: ['#6366f1', '#f43f5e'],
                        borderWidth: 0, hoverOffset: 4
                    }]
                },
                options: { ...commonOptions, cutout: '0%' } // Make it a full Pie
            });

            // 3. Privacy Doughnut Chart
            new Chart(document.getElementById('privacyChart'), {
                type: 'doughnut',
                data: {
                    labels: ['Anonymous', 'Confidential'],
                    datasets: [{
                        data: data.privacies,
                        backgroundColor: ['#14b8a6', '#8b5cf6'],
                        borderWidth: 0, hoverOffset: 4
                    }]
                },
                options: commonOptions
            });

            // 4. Statuses Pie Chart
            new Chart(document.getElementById('statusChart'), {
                type: 'pie',
                data: {
                    labels: ['Submitted', 'Acknowledged', 'Under Review', 'Resolved'],
                    datasets: [{
                        data: data.statuses,
                        backgroundColor: ['#cbd5e1', '#60a5fa', '#f59e0b', '#10b981'],
                        borderWidth: 0, hoverOffset: 4
                    }]
                },
                options: { ...commonOptions, cutout: '0%' }
            });

            // 5. Category Bar Chart
            new Chart(document.getElementById('categoryChart'), {
                type: 'bar',
                data: {
                    labels: data.categories.labels,
                    datasets: [{
                        label: 'Total Cases',
                        data: data.categories.data,
                        backgroundColor: '#6366f1',
                        borderRadius: 6,
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { stepSize: 1, font: { weight: 'bold' } } },
                        x: { grid: { display: false }, ticks: { font: { weight: 'bold' } } }
                    }
                }
            });
        });
    </script>

    <style>
        .animate-fade-in-up { animation: fadeInUp 0.4s ease-out forwards; }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(15px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</div>