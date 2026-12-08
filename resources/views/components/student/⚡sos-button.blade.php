<?php

use App\Models\SosAlert;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component {
    #[Validate('required|string|max:1000')]
    public string $details = '';

    public bool $shareLocation = true;
    public ?int $activeAlertId = null;
    public bool $sent = false;

    public function mount(): void
    {
        $studentId = Auth::guard('student')->id() ?? Auth::id();

        $active = SosAlert::where('student_id', $studentId)
            ->whereIn('status', ['pending', 'acknowledged'])
            ->latest()
            ->first();

        if ($active) {
            $this->activeAlertId = $active->id;
        }
    }

    public function sendSos(?float $latitude = null, ?float $longitude = null): void
    {
        $this->validate();

        $lat = ($latitude !== null && $latitude >= -90 && $latitude <= 90) ? $latitude : null;
        $lng = ($longitude !== null && $longitude >= -180 && $longitude <= 180) ? $longitude : null;

        // Single DB insert for the entire SOS lifecycle
        $alert = SosAlert::create([
            'student_id' => Auth::guard('student')->id() ?? Auth::id(),
            'details'    => $this->details,
            'latitude'   => $lat,
            'longitude'  => $lng,
            'status'     => 'pending',
        ]);

        $this->reset('details');
        $this->sent = true;

        if ($this->shareLocation) {
            $this->activeAlertId = $alert->id;
            $this->dispatch('start-live-tracking', alertId: $alert->id);
        }
    }

   public function stopTracking(?float $lastLat = null, ?float $lastLng = null): void
{
    $oldId = $this->activeAlertId;

    if ($oldId && $lastLat !== null && $lastLng !== null) {
        SosAlert::whereKey($oldId)->update([
            'last_latitude'  => $lastLat,
            'last_longitude' => $lastLng,
        ]);
    }

    $this->activeAlertId = null;
    $this->dispatch('stop-live-tracking', alertId: $oldId);
}
};
?>

<div class="p-4 bg-red-50 border border-red-200 rounded-lg max-w-md">
    <h3 class="text-lg font-bold text-red-700 mb-2">Emergency SOS</h3>

    @if ($sent)
        <div class="mb-3 p-2.5 bg-green-100 border border-green-300 text-green-800 rounded text-sm">
            SOS alert sent to the admin! Help is being notified.
        </div>
    @endif

    @if ($activeAlertId)
        <div class="mb-3 p-3 bg-blue-50 border border-blue-200 rounded text-xs text-blue-900 space-y-1">
            <div class="flex items-center justify-between">
                <span class="font-bold flex items-center gap-1.5">
                    <span class="inline-block w-2.5 h-2.5 rounded-full bg-green-500 animate-ping"></span>
                    Live Location Streaming Active
                </span>
                <button
                    type="button"
                    wire:click="stopTracking"
                    class="text-red-600 underline font-semibold"
                >
                    Stop
                </button>
            </div>
            <p class="text-blue-700">
                Keep this tab open so the admin can follow your location in real time.
                <span id="student-last-ping" class="block font-medium mt-0.5"></span>
            </p>
        </div>
    @endif

    <form id="student-sos-form" class="space-y-3">
        <div>
            <textarea
                wire:model="details"
                rows="3"
                required
                placeholder="Describe your emergency..."
                class="w-full p-2.5 border border-gray-300 rounded text-sm focus:outline-none focus:border-red-500"
            ></textarea>
            @error('details')
                <span class="text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
            <input type="checkbox" wire:model="shareLocation" class="rounded text-red-600">
            Include & stream my live location
        </label>

        <button
            type="submit"
            id="sos-submit-btn"
            class="w-full bg-red-600 hover:bg-red-700 disabled:opacity-60 text-white font-bold py-2.5 px-4 rounded transition"
        >
            SEND SOS ALERT
        </button>
    </form>
</div>

@script
<script>
    const form = $wire.$el.querySelector('#student-sos-form');
    const btn = $wire.$el.querySelector('#sos-submit-btn');

    let watchId = null;
    let activeChannel = null;
    let activeChannelName = null;
    let latestCoords = null;
    let lastSentAt = 0;

    function whisperLocation(coords) {
        if (!activeChannel || !coords) return;

        const time = new Date().toLocaleTimeString([], {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
        });

        activeChannel.whisper('location', {
            lat: coords.lat,
            lng: coords.lng,
            acc: coords.acc,
            time,
        });

        const statusEl = $wire.$el.querySelector('#student-last-ping');
        if (statusEl) statusEl.innerText = `Last streamed: ${time}`;
    }

    function startLiveTracking(alertId) {
        if (!navigator.geolocation || !window.Echo || !alertId) return;

        stopLiveTracking();

        activeChannelName = `sos.${alertId}`;
        activeChannel = window.Echo.private(activeChannelName);

        // If admin opens the live map later, reply immediately with current position
        activeChannel.listenForWhisper('request-location', () => {
            if (latestCoords) whisperLocation(latestCoords);
        });

        // Admin resolved the SOS -> shut off GPS immediately
        activeChannel.listenForWhisper('resolved', () => {
    const finalCoords = latestCoords;
    stopLiveTracking();
    $wire.stopTracking(finalCoords?.lat ?? null, finalCoords?.lng ?? null);
});

        activeChannel.subscribed(() => {
            if (latestCoords) whisperLocation(latestCoords);
        });

        watchId = navigator.geolocation.watchPosition(
            (pos) => {
                latestCoords = {
                    lat: pos.coords.latitude,
                    lng: pos.coords.longitude,
                    acc: pos.coords.accuracy,
                };

                // Stream directly over WebSocket (max once every 2 seconds)
                const now = Date.now();
                if (now - lastSentAt >= 2000) {
                    lastSentAt = now;
                    whisperLocation(latestCoords);
                }
            },
            (err) => console.warn('GPS warning:', err.message),
            { enableHighAccuracy: true, maximumAge: 2000, timeout: 10000 }
        );
    }

    function stopLiveTracking() {
        if (watchId !== null) {
            navigator.geolocation.clearWatch(watchId);
            watchId = null;
        }
        if (activeChannelName && window.Echo) {
            window.Echo.leave(activeChannelName);
        }
        activeChannel = null;
        activeChannelName = null;
    }

    $wire.on('start-live-tracking', ({ alertId }) => startLiveTracking(alertId));
    $wire.on('stop-live-tracking', () => stopLiveTracking());

    // Resume automatically if the student reloads while SOS is still open
    if ($wire.activeAlertId) {
        startLiveTracking($wire.activeAlertId);
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        btn.disabled = true;

        const finishSubmit = async (lat = null, lng = null) => {
            btn.innerText = 'Sending SOS...';
            try {
                await $wire.sendSos(lat, lng);
            } finally {
                btn.disabled = false;
                btn.innerText = 'SEND SOS ALERT';
            }
        };

        if (!$wire.shareLocation || !navigator.geolocation) {
            await finishSubmit();
            return;
        }

        btn.innerText = 'Fetching location...';

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                latestCoords = {
                    lat: pos.coords.latitude,
                    lng: pos.coords.longitude,
                    acc: pos.coords.accuracy,
                };
                finishSubmit(pos.coords.latitude, pos.coords.longitude);
            },
            () => finishSubmit(null, null),
            { timeout: 5000, enableHighAccuracy: true }
        );
    });
</script>
@endscript