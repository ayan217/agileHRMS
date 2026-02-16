<div class="work-card">

    <!-- Header -->
    <div class="work-header">
        <h3>Work Session</h3>

        <span class="status-badge status-{{ $session->status }}">
            {{ strtoupper($session->status) }}
        </span>
    </div>

    <!-- Global Timer -->
    <div class="timer-section">
        <div class="label">Session Timer</div>
        <div id="globalTimer" 
             class="global-timer"
             data-status="{{ $session->status }}"
             data-clock-in="{{ $session->clock_in }}"
             data-total-worked="{{ $session->total_work_seconds ?? 0 }}">00:00:00</div>
    </div>

    <!-- Info Grid -->
    <div class="info-grid">

        <div class="info-box">
            <span class="info-label">Clock In</span>
            <span class="info-value">
                {{ $session->clock_in ? \Carbon\Carbon::parse($session->clock_in)->format('h:i:s A') : '--' }}
            </span>
        </div>

        <div class="info-box">
            <span class="info-label">Clock Out</span>
            <span class="info-value">
                {{ $session->clock_out ? \Carbon\Carbon::parse($session->clock_out)->format('h:i:s A') : '--' }}
            </span>
        </div>

        <div class="info-box">
            <span class="info-label">Break Taken</span>
            <span class="info-value">
                {{ gmdate('H:i:s', $session->total_break_seconds ?? 0) }}
            </span>
        </div>

        <div class="info-box">
            <span class="info-label">Worked Time</span>
            <span class="info-value">
                @php
                    $workedSeconds = $session->total_work_seconds ?? 0;

                    if ($session->status === 'working' && $session->clock_in) {
                        $workedSeconds += \Carbon\Carbon::parse($session->clock_in)->diffInSeconds(now());
                    }
                @endphp

                {{ gmdate('H:i:s', $workedSeconds) }}

            </span>
        </div>

    </div>

    <!-- Action Buttons -->
    <div class="button-row">
        @if ($session->status !== 'working')
            <button type="button" wire:click="clockIn" wire:loading.attr="disabled" class="btn bg-green-600 hover:bg-green-700">
                <span wire:loading.remove wire:target="clockIn">Clock In</span>
                <span wire:loading wire:target="clockIn">Processing...</span>
            </button>
        @endif

        @if ($session->status === 'working')
            <button type="button" wire:click="clockOut" wire:loading.attr="disabled" class="btn bg-red-600 hover:bg-red-700">
                <span wire:loading.remove wire:target="clockOut">Clock Out</span>
                <span wire:loading wire:target="clockOut">Processing...</span>
            </button>
        @endif

    </div>


</div>

@script
<script>
    // Auto-refresh session every 60 minutes to keep CSRF valid
    setInterval(() => {
        fetch(window.location.href, { 
            method: 'HEAD',
            credentials: 'same-origin'
        }).then(() => {
            console.log('Session refreshed');
        });
    }, 3600000); // 60 minutes

    $wire.on('tokenExpired', () => {
        alert('Your session has expired. The page will reload.');
        window.location.reload();
    });
</script>
@endscript



<!-- SINGLE GLOBAL TIMER -->
<script>
    document.addEventListener('DOMContentLoaded', startGlobalTimer);
    document.addEventListener('livewire:navigated', startGlobalTimer);

    function startGlobalTimer() {

        // Clear previous interval if exists
        if (window.globalTimerLoop) {
            clearInterval(window.globalTimerLoop);
        }

        const display = document.getElementById('globalTimer');
        
        const status = display.getAttribute('data-status');
        const clockIn = display.getAttribute('data-clock-in');
        const totalWorked = parseInt(display.getAttribute('data-total-worked')) || 0;

        let baseSeconds = totalWorked;

        function format(sec) {
            sec = Math.max(0, Math.floor(sec));
            const h = Math.floor(sec / 3600);
            const m = Math.floor((sec % 3600) / 60);
            const s = sec % 60;
            return String(h).padStart(2, '0') + ':' +
                String(m).padStart(2, '0') + ':' +
                String(s).padStart(2, '0');
        }

        // If not currently working → just show stored total
        if (status !== 'working' || !clockIn || clockIn === 'null') {
            display.innerText = format(baseSeconds);
            return;
        }

        const tClockIn = new Date(clockIn).getTime();

        function tick() {
            const now = Date.now();
            const runningSeconds = (now - tClockIn) / 1000;

            const total = baseSeconds + runningSeconds;

            display.innerText = format(total);
        }

        // Run immediately
        tick();

        // Update every second
        window.globalTimerLoop = setInterval(tick, 1000);
    }

    document.addEventListener('livewire:init', () => {
        Livewire.hook('commit', ({ component, respond }) => {
            respond(() => {
                const display = document.getElementById('globalTimer');
                display.classList.add('pulse');
                setTimeout(() => {
                    display.classList.remove('pulse');
                    startGlobalTimer();
                }, 300);
            });
        });
    });
</script>
