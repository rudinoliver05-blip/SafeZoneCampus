<?php

use App\Models\SosAlert;
use Livewire\Component;

new class extends Component {
    public function mount(): void
    {
        $this->broadcastAlarmState();
    }

    public function checkAlerts(): void
    {
        $this->broadcastAlarmState();
    }

    public function acknowledge(int $alertId): void
    {
        SosAlert::whereKey($alertId)->update(['status' => 'acknowledged']);
        $this->broadcastAlarmState();
    }

    public function acknowledgeAndTrack(int $alertId)
    {
        SosAlert::whereKey($alertId)->update(['status' => 'acknowledged']);
        $this->broadcastAlarmState();

        return $this->redirectRoute('admin.sos.track', ['id' => $alertId]);
    }

    private function getPendingAlerts()
    {
        return SosAlert::with('student')
            ->where('status', 'pending')
            ->latest()
            ->get();
    }

    private function broadcastAlarmState(): void
    {
        $alerts = $this->getPendingAlerts();

        $this->dispatch(
            'sos-alarm-state',
            active: $alerts->isNotEmpty(),
            alerts: $alerts->map(fn ($alert) => [
                'id'      => $alert->id,
                'student' => $alert->student?->name
                    ?? $alert->student?->full_name
                    ?? $alert->student?->student_name
                    ?? ('Student #' . $alert->student_id),
                'details' => $alert->details,
            ])->values()->all()
        );
    }

    public function with(): array
    {
        return [
            'pendingAlerts' => $this->getPendingAlerts(),
        ];
    }
};
?>

<div
    wire:poll.4s.keep-alive="checkAlerts"
    data-has-active="{{ $pendingAlerts->isNotEmpty() ? '1' : '0' }}"
>
    <!-- Floating Audio + Desktop Notification Controls (wire:ignore keeps state across polls) -->
    <div wire:ignore class="fixed bottom-4 right-4 z-50 flex items-center gap-2">
        <button
            type="button"
            id="arm-alarm-btn"
            class="bg-gray-800 hover:bg-gray-700 text-white text-xs font-medium px-3.5 py-2 rounded-full shadow-lg transition"
        >
            🔇 Click to Enable SOS Alarm Sound
        </button>
        <button
            type="button"
            id="test-alarm-btn"
            class="bg-gray-700 hover:bg-gray-600 text-white text-xs font-medium px-2.5 py-2 rounded-full shadow-lg transition"
            title="Test siren sound"
        >
            Test
        </button>
    </div>

    <!-- Incoming SOS Modal -->
    @if ($pendingAlerts->isNotEmpty())
        <div class="fixed inset-0 bg-red-950/80 z-50 flex items-center justify-center p-4">
            <div class="bg-white rounded-xl max-w-lg w-full p-6 shadow-2xl border-4 border-red-600">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-extrabold text-red-600">
                        🚨 INCOMING STUDENT SOS ({{ $pendingAlerts->count() }})
                    </h2>
                </div>

                <div class="space-y-3 max-h-80 overflow-y-auto">
                    @foreach ($pendingAlerts as $alert)
                        <div wire:key="sos-{{ $alert->id }}" class="p-3.5 bg-red-50 border border-red-200 rounded-lg">
                            <div class="flex justify-between items-start">
                                <p class="font-bold text-gray-900">
                                    {{ $alert->student?->name
                                        ?? $alert->student?->full_name
                                        ?? $alert->student?->student_name
                                        ?? ('Student #' . $alert->student_id) }}
                                </p>
                                <span class="text-xs text-gray-500">
                                    {{ $alert->created_at->diffForHumans() }}
                                </span>
                            </div>

                            <p class="text-sm text-gray-800 mt-1">{{ $alert->details }}</p>

                            @if ($alert->latitude && $alert->longitude)
                                <a
                                    href="https://www.google.com/maps?q={{ $alert->latitude }},{{ $alert->longitude }}"
                                    target="_blank"
                                    class="inline-block mt-2 text-xs font-semibold text-blue-600 underline"
                                >
                                    📍 Open Sent Location on Map
                                </a>
                            @else
                                <span class="block mt-2 text-xs text-gray-500">Location not shared</span>
                            @endif

                            <div class="mt-3 flex flex-wrap items-center gap-2">
                                <button
                                    type="button"
                                    wire:click="acknowledgeAndTrack({{ $alert->id }})"
                                    class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-3.5 py-1.5 rounded transition"
                                >
                                    📡 Live Track on Map
                                </button>

                                <button
                                    type="button"
                                    wire:click="acknowledge({{ $alert->id }})"
                                    class="bg-red-600 hover:bg-red-700 text-white text-xs font-bold px-3.5 py-1.5 rounded transition"
                                >
                                    Acknowledge & Stop Alarm
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>

@script
<script>
    let audioCtx = null;
    let mainOsc = null;
    let lfoOsc = null;
    let titleInterval = null;
    let isPlaying = false;
    let audioUnlocked = false;
    let hasActiveSos = $wire.$el.dataset.hasActive === '1';

    const originalTitle = document.title;
    const notifiedIds = new Set();
    const channel = ('BroadcastChannel' in window) ? new BroadcastChannel('safezone-sos') : null;

    const armBtn = $wire.$el.querySelector('#arm-alarm-btn');
    const testBtn = $wire.$el.querySelector('#test-alarm-btn');

    function playConfirmBeep() {
        if (!audioCtx || audioCtx.state !== 'running') return;
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = 'sine';
        osc.frequency.value = 880;
        gain.gain.setValueAtTime(0.15, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.18);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start();
        osc.stop(audioCtx.currentTime + 0.18);
    }

    function armAlerts(playBeep = false) {
        if (!audioCtx) {
            const AudioContextClass = window.AudioContext || window.webkitAudioContext;
            audioCtx = new AudioContextClass();
        }

        const finishArm = () => {
            audioUnlocked = true;
            if (armBtn) {
                armBtn.innerText = '🔊 SOS Alarm Armed';
                armBtn.classList.remove('bg-gray-800', 'hover:bg-gray-700');
                armBtn.classList.add('bg-green-700', 'hover:bg-green-600');
            }

            if (hasActiveSos) {
                startSirenAudio();
            } else if (playBeep) {
                playConfirmBeep();
            }
        };

        if (audioCtx.state === 'suspended') {
            audioCtx.resume().then(finishArm).catch(() => {});
        } else {
            finishArm();
        }

        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission().catch(() => {});
        }
    }

    if (armBtn) {
        armBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            armAlerts(true);
        });
    }

    if (testBtn) {
        testBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            armAlerts(false);
            setTimeout(() => {
                startSirenAudio();
                setTimeout(() => {
                    if (!hasActiveSos) stopSirenAudio();
                }, 1500);
            }, 50);
        });
    }

    // Unlock audio automatically on the first click anywhere on the admin page
    document.addEventListener('click', () => {
        if (!audioUnlocked) armAlerts(false);
    }, { once: true });

    function startSirenAudio() {
        if (!audioUnlocked || !audioCtx || mainOsc) return;

        if (audioCtx.state === 'suspended') {
            audioCtx.resume().then(() => {
                if (hasActiveSos && !mainOsc) startSirenAudio();
            }).catch(() => {});
            return;
        }

        mainOsc = audioCtx.createOscillator();
        lfoOsc = audioCtx.createOscillator();
        const lfoGain = audioCtx.createGain();
        const masterGain = audioCtx.createGain();

        // Loud two-tone alternating siren (660 Hz <-> 880 Hz)
        mainOsc.type = 'sawtooth';
        mainOsc.frequency.value = 770;

        lfoOsc.type = 'square';
        lfoOsc.frequency.value = 1.8;
        lfoGain.gain.value = 110;

        masterGain.gain.value = 0.35;

        lfoOsc.connect(lfoGain);
        lfoGain.connect(mainOsc.frequency);
        mainOsc.connect(masterGain);
        masterGain.connect(audioCtx.destination);

        mainOsc.start();
        lfoOsc.start();
    }

    function stopSirenAudio() {
        if (mainOsc) {
            try { mainOsc.stop(); mainOsc.disconnect(); } catch (e) {}
            mainOsc = null;
        }
        if (lfoOsc) {
            try { lfoOsc.stop(); lfoOsc.disconnect(); } catch (e) {}
            lfoOsc = null;
        }
    }

    function sendDesktopNotifications(alerts) {
        if (!('Notification' in window) || Notification.permission !== 'granted') return;

        alerts.forEach((alert) => {
            if (notifiedIds.has(alert.id)) return;
            notifiedIds.add(alert.id);

            const notification = new Notification(`🚨 SOS Alert: ${alert.student}`, {
                body: alert.details,
                tag: `sos-${alert.id}`,
                requireInteraction: true,
            });

            notification.onclick = () => {
                window.focus();
                notification.close();
            };
        });
    }

    function startAlarm(alerts) {
        hasActiveSos = true;
        sendDesktopNotifications(alerts);
        startSirenAudio();

        if (isPlaying) return;
        isPlaying = true;

        let toggle = false;
        titleInterval = setInterval(() => {
            document.title = toggle ? '🚨 INCOMING SOS!' : originalTitle;
            toggle = !toggle;
        }, 800);
    }

    function stopAlarm() {
        hasActiveSos = false;
        isPlaying = false;
        stopSirenAudio();
        clearInterval(titleInterval);
        titleInterval = null;
        document.title = originalTitle;
    }

    if (channel) {
        channel.onmessage = (event) => {
            if (event.data === 'stop') stopAlarm();
        };
    }

    $wire.on('sos-alarm-state', (payload) => {
        const data = Array.isArray(payload) ? payload[0] : payload;
        if (data && data.active) {
            startAlarm(data.alerts || []);
        } else {
            stopAlarm();
            if (channel) channel.postMessage('stop');
        }
    });
</script>
@endscript