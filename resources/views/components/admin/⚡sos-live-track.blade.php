<?php

use App\Models\SosAlert;
use Livewire\Component;

new class extends Component {
    public int $alertId;

    public function mount(int $alertId): void
    {
        $this->alertId = $alertId;
    }

    public function markResolved(?float $lastLat = null, ?float $lastLng = null): void
    {
        $alert = SosAlert::findOrFail($this->alertId);

        $validLat = ($lastLat !== null && $lastLat >= -90 && $lastLat <= 90) ? $lastLat : null;
        $validLng = ($lastLng !== null && $lastLng >= -180 && $lastLng <= 180) ? $lastLng : null;

        // Single final write: freezes the last tracked coordinate on resolve
        $alert->update([
            'status'         => 'resolved',
            'last_latitude'  => $validLat ?? $alert->last_latitude ?? $alert->latitude,
            'last_longitude' => $validLng ?? $alert->last_longitude ?? $alert->longitude,
        ]);

        $this->dispatch('sos-resolved');
    }

    public function with(): array
    {
        return [
            'alert' => SosAlert::with('student')->findOrFail($this->alertId),
        ];
    }
};
?>

@assets
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endassets

<div class="p-6 space-y-4">
    <!-- Top Info Card -->
    <div class="bg-white rounded-xl shadow p-5 border flex flex-wrap items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-xl font-bold text-gray-900">
                    {{ $alert->status === 'resolved' ? 'Resolved SOS Map' : 'Live SOS Tracking' }} —
                    {{ $alert->student?->name
                        ?? $alert->student?->full_name
                        ?? $alert->student?->student_name
                        ?? ('Student #' . $alert->student_id) }}
                </h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold
                    {{ $alert->status === 'pending' ? 'bg-red-100 text-red-700' : ($alert->status === 'acknowledged' ? 'bg-yellow-100 text-yellow-700' : 'bg-green-100 text-green-700') }}">
                    {{ ucfirst($alert->status) }}
                </span>
            </div>
            <p class="text-sm text-gray-700 mt-1">{{ $alert->details }}</p>
            <p class="text-xs text-gray-500 mt-1">
                SOS Sent: {{ $alert->created_at->format('d M Y, h:i:s A') }}
                <span id="live-status-text" wire:ignore>
                    @if ($alert->status === 'resolved')
                        · Resolved (stopped at last tracked point)
                    @else
                        · Connecting to live stream...
                    @endif
                </span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @php
                $mapLat = $alert->last_latitude ?? $alert->latitude;
                $mapLng = $alert->last_longitude ?? $alert->longitude;
            @endphp

            <a
                id="google-maps-live-btn"
                wire:ignore
                href="{{ ($mapLat && $mapLng) ? 'https://www.google.com/maps?q=' . $mapLat . ',' . $mapLng : '#' }}"
                target="_blank"
                class="{{ ($mapLat && $mapLng) ? '' : 'hidden' }} bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-3.5 py-2 rounded"
            >
                {{ $alert->status === 'resolved' ? 'Open Final Point in Google Maps' : 'Open Latest in Google Maps' }}
            </a>

            @if ($alert->status !== 'resolved')
                <button
                    type="button"
                    id="resolve-sos-btn"
                    class="bg-gray-900 hover:bg-gray-800 disabled:opacity-60 text-white text-xs font-bold px-3.5 py-2 rounded"
                >
                    Mark Resolved (Stop at Last Point)
                </button>
            @endif
        </div>
    </div>

    <!-- Coordinates Summary -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
        <div class="bg-red-50 border border-red-200 rounded-lg p-3.5">
            <p class="font-bold text-red-700">🔴 Initial SOS Location (When Sent)</p>
            @if ($alert->latitude && $alert->longitude)
                <p class="text-gray-800 mt-1 font-mono text-xs">
                    {{ $alert->latitude }}, {{ $alert->longitude }}
                </p>
            @else
                <p class="text-gray-500 text-xs mt-1">Not captured when SOS was triggered</p>
            @endif
        </div>

        <div class="bg-blue-50 border border-blue-200 rounded-lg p-3.5" wire:ignore>
            <p id="live-card-title" class="font-bold text-blue-700">
                {{ $alert->status === 'resolved' ? '🏁 Final Tracked Location' : '🔵 Current Live Location' }}
            </p>
            <p id="live-coords-text" class="text-gray-800 text-xs mt-1 font-mono">
                @if ($alert->last_latitude && $alert->last_longitude)
                    {{ $alert->last_latitude }}, {{ $alert->last_longitude }}
                @elseif ($alert->status === 'resolved')
                    Same as initial SOS location
                @else
                    Waiting for live GPS signal...
                @endif
            </p>
        </div>
    </div>

    <!-- Map Container -->
    <div wire:ignore class="bg-white rounded-xl shadow border overflow-hidden">
        <div id="sos-live-map" style="height: 480px; width: 100%; z-index: 1;"></div>
    </div>
</div>

@script
<script>
    const alertId = @js($alert->id);
    const isInitiallyResolved = @js($alert->status === 'resolved');
    const initialLat = @js($alert->latitude ? (float) $alert->latitude : null);
    const initialLng = @js($alert->longitude ? (float) $alert->longitude : null);
    const savedLastLat = @js($alert->last_latitude ? (float) $alert->last_latitude : null);
    const savedLastLng = @js($alert->last_longitude ? (float) $alert->last_longitude : null);
    const initialTime = @js($alert->created_at->format('h:i:s A'));

    let map = null;
    let liveMarker = null;
    let accuracyCircle = null;
    let trailLine = null;
    let hasCentered = false;
    let latestPoint = (savedLastLat !== null && savedLastLng !== null)
        ? { lat: savedLastLat, lng: savedLastLng }
        : (initialLat !== null && initialLng !== null ? { lat: initialLat, lng: initialLng } : null);

    const trailPoints = [];

    const redIcon = L.divIcon({
        className: '',
        html: '<div style="width:16px;height:16px;background:#dc2626;border:3px solid #fff;border-radius:50%;box-shadow:0 0 6px rgba(0,0,0,0.4);"></div>',
        iconSize: [16, 16],
        iconAnchor: [8, 8],
    });

    const bluePulseIcon = L.divIcon({
        className: '',
        html: '<div style="width:18px;height:18px;background:#2563eb;border:3px solid #fff;border-radius:50%;box-shadow:0 0 12px rgba(37,99,235,0.9);"></div>',
        iconSize: [18, 18],
        iconAnchor: [9, 9],
    });

    const finalGreenIcon = L.divIcon({
        className: '',
        html: '<div style="width:18px;height:18px;background:#16a34a;border:3px solid #fff;border-radius:50%;box-shadow:0 0 8px rgba(0,0,0,0.45);"></div>',
        iconSize: [18, 18],
        iconAnchor: [9, 9],
    });

    function initMap(lat = 10.0, lng = 76.3) {
        if (map) return;
        map = L.map('sos-live-map').setView([lat, lng], 16);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors',
        }).addTo(map);
    }

    // 1. Plot frozen initial SOS spot
    if (initialLat !== null && initialLng !== null) {
        initMap(initialLat, initialLng);
        L.marker([initialLat, initialLng], { icon: redIcon })
            .addTo(map)
            .bindPopup(`<b>Initial SOS Spot</b><br>${initialTime}`);
        trailPoints.push([initialLat, initialLng]);
        hasCentered = true;
    } else if (savedLastLat !== null && savedLastLng !== null) {
        initMap(savedLastLat, savedLastLng);
    } else {
        initMap();
    }

    // 2. If already resolved, plot the saved final point and skip live streaming
    if (isInitiallyResolved) {
        if (savedLastLat !== null && savedLastLng !== null) {
            liveMarker = L.marker([savedLastLat, savedLastLng], { icon: finalGreenIcon })
                .addTo(map)
                .bindPopup('<b>Final Tracked Position</b><br>Tracking stopped here');

            if (initialLat !== null && initialLng !== null && (initialLat !== savedLastLat || initialLng !== savedLastLng)) {
                L.polyline([[initialLat, initialLng], [savedLastLat, savedLastLng]], {
                    color: '#16a34a',
                    weight: 3,
                    dashArray: '6, 6',
                }).addTo(map);

                map.fitBounds([[initialLat, initialLng], [savedLastLat, savedLastLng]], { padding: [50, 50] });
            } else {
                map.setView([savedLastLat, savedLastLng], 17);
            }
        }
    } else {
        // 3. Active SOS: stream live movement over Reverb
        function updateLivePosition({ lat, lng, acc, time }) {
            latestPoint = { lat, lng, acc, time };
            initMap(lat, lng);

            if (!liveMarker) {
                liveMarker = L.marker([lat, lng], { icon: bluePulseIcon }).addTo(map);
            } else {
                liveMarker.setLatLng([lat, lng]);
            }
            liveMarker.bindPopup(`<b>Live Position</b><br>Updated: ${time}`);

            if (acc) {
                if (!accuracyCircle) {
                    accuracyCircle = L.circle([lat, lng], {
                        radius: acc,
                        color: '#2563eb',
                        fillColor: '#3b82f6',
                        fillOpacity: 0.12,
                        weight: 1,
                    }).addTo(map);
                } else {
                    accuracyCircle.setLatLng([lat, lng]);
                    accuracyCircle.setRadius(acc);
                }
            }

            const last = trailPoints[trailPoints.length - 1];
            if (!last || last[0] !== lat || last[1] !== lng) {
                trailPoints.push([lat, lng]);
                if (trailPoints.length > 1) {
                    if (!trailLine) {
                        trailLine = L.polyline(trailPoints, {
                            color: '#2563eb',
                            weight: 4,
                            opacity: 0.85,
                        }).addTo(map);
                    } else {
                        trailLine.setLatLngs(trailPoints);
                    }
                }
            }

            if (!hasCentered) {
                map.setView([lat, lng], 17);
                hasCentered = true;
            } else {
                map.panTo([lat, lng]);
            }

            const coordsEl = document.getElementById('live-coords-text');
            if (coordsEl) {
                coordsEl.innerText = `${lat.toFixed(7)}, ${lng.toFixed(7)}${acc ? ` (±${Math.round(acc)}m)` : ''}`;
            }

            const statusEl = document.getElementById('live-status-text');
            if (statusEl) {
                statusEl.innerHTML = ` · <strong class="text-green-700">Live</strong> (Last ping: ${time})`;
            }

            const mapsBtn = document.getElementById('google-maps-live-btn');
            if (mapsBtn) {
                mapsBtn.href = `https://www.google.com/maps?q=${lat},${lng}`;
                mapsBtn.classList.remove('hidden');
            }
        }

        const channelName = `sos.${alertId}`;
        const channel = window.Echo.private(channelName);

        channel.subscribed(() => {
            const statusEl = document.getElementById('live-status-text');
            if (statusEl) statusEl.innerText = ' · Connected (requesting student GPS...)';
            channel.whisper('request-location', {});
        });

        channel.listenForWhisper('location', (point) => {
            updateLivePosition(point);
        });

        // Resolve button passes the exact last tracked coordinates to Livewire
        const resolveBtn = $wire.$el.querySelector('#resolve-sos-btn');
        if (resolveBtn) {
            resolveBtn.addEventListener('click', async () => {
                resolveBtn.disabled = true;
                resolveBtn.innerText = 'Resolving...';
                await $wire.markResolved(
                    latestPoint ? latestPoint.lat : null,
                    latestPoint ? latestPoint.lng : null
                );
            });
        }

        // Freeze map marker and shut down student GPS when resolved
        $wire.on('sos-resolved', () => {
            channel.whisper('resolved', {});
            window.Echo.leave(channelName);

            if (liveMarker) {
                liveMarker.setIcon(finalGreenIcon);
                liveMarker.bindPopup('<b>Final Tracked Position</b><br>Tracking stopped here').openPopup();
            }

            const cardTitle = document.getElementById('live-card-title');
            if (cardTitle) cardTitle.innerText = '🏁 Final Tracked Location';

            const statusEl = document.getElementById('live-status-text');
            if (statusEl) statusEl.innerText = ' · Resolved (stopped at last tracked point)';

            const mapsBtn = document.getElementById('google-maps-live-btn');
            if (mapsBtn) mapsBtn.innerText = 'Open Final Point in Google Maps';
        });
    }
</script>
@endscript