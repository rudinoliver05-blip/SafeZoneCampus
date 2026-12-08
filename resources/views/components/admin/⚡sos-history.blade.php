<?php

use App\Models\SosAlert;
use Livewire\Component;

new class extends Component {
    public function resolve(int $alertId): void
    {
        $alert = SosAlert::find($alertId);
        if (!$alert) {
            return;
        }

        // If resolved directly from history, fall back to initial coords if no last point was saved
        $alert->update([
            'status'         => 'resolved',
            'last_latitude'  => $alert->last_latitude ?? $alert->latitude,
            'last_longitude' => $alert->last_longitude ?? $alert->longitude,
        ]);
    }

    public function with(): array
    {
        return [
            'alerts' => SosAlert::with('student')->latest()->get(),
        ];
    }
};
?>

<div class="p-6" wire:poll.5s>
    <h1 class="text-2xl font-bold mb-4">SOS Alert History</h1>

    <div class="overflow-x-auto bg-white rounded-lg shadow">
        <table class="w-full text-left border-collapse text-sm">
            <thead>
                <tr class="border-b bg-gray-50">
                    <th class="p-3">Student</th>
                    <th class="p-3">Details</th>
                    <th class="p-3">Location & Tracking</th>
                    <th class="p-3">Status</th>
                    <th class="p-3">Time</th>
                    <th class="p-3">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($alerts as $alert)
                    <tr wire:key="history-{{ $alert->id }}" class="border-b">
                        <td class="p-3 font-medium">
                            {{ $alert->student?->name
                                ?? $alert->student?->full_name
                                ?? $alert->student?->student_name
                                ?? trim(($alert->student?->first_name ?? '') . ' ' . ($alert->student?->last_name ?? ''))
                                ?: ($alert->student?->email ?? 'Student #' . $alert->student_id) }}
                        </td>
                        <td class="p-3">{{ $alert->details }}</td>

                        <!-- Two Map Options: Sent Location + Live/Final Track -->
                        <td class="p-3">
                            <div class="flex flex-wrap items-center gap-2">
                                {{-- Option 1: Exact location where the SOS was sent --}}
                                @if ($alert->latitude && $alert->longitude)
                                    <a
                                        href="https://www.google.com/maps?q={{ $alert->latitude }},{{ $alert->longitude }}"
                                        target="_blank"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-semibold bg-red-50 text-red-700 border border-red-200 hover:bg-red-100"
                                    >
                                        📍 Sent Location
                                    </a>
                                @else
                                    <span class="text-xs text-gray-400">No initial GPS</span>
                                @endif

                                {{-- Option 2: Live Track while active, or frozen Last Tracked Map when resolved --}}
                                @if ($alert->status !== 'resolved')
                                    <a
                                        href="{{ route('admin.sos.track', $alert->id) }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-bold bg-blue-600 text-white hover:bg-blue-700"
                                    >
                                        📡 Live Track
                                    </a>
                                @else
                                    <a
                                        href="{{ route('admin.sos.track', $alert->id) }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-semibold bg-gray-100 text-gray-700 border border-gray-300 hover:bg-gray-200"
                                    >
                                        🏁 Last Tracked Map
                                    </a>
                                @endif
                            </div>
                        </td>

                        <td class="p-3">
                            <span class="px-2 py-0.5 rounded text-xs font-semibold
                                {{ $alert->status === 'pending' ? 'bg-red-100 text-red-700' : ($alert->status === 'acknowledged' ? 'bg-yellow-100 text-yellow-700' : 'bg-green-100 text-green-700') }}">
                                {{ ucfirst($alert->status) }}
                            </span>
                        </td>
                        <td class="p-3 text-gray-500">{{ $alert->created_at->format('d M Y, h:i A') }}</td>
                        <td class="p-3">
                            @if ($alert->status !== 'resolved')
                                <button
                                    type="button"
                                    wire:click="resolve({{ $alert->id }})"
                                    class="text-xs bg-gray-800 text-white px-2.5 py-1 rounded hover:bg-gray-700"
                                >
                                    Mark Resolved
                                </button>
                            @else
                                <span class="text-xs text-gray-400">Completed</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-4 text-center text-gray-500">No SOS alerts recorded.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>