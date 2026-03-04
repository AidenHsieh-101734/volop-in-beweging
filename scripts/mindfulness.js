document.addEventListener('DOMContentLoaded', () => {
    const timerContainer = document.getElementById('mindfulness-timer');
    if (!timerContainer) return;

    const durationSeconds = parseInt(timerContainer.dataset.duration, 10);
    let timeRemaining = durationSeconds;
    let timerInterval = null;
    let isRunning = false;

    const minutesEl = document.getElementById('timer-minutes');
    const secondsEl = document.getElementById('timer-seconds');
    const startBtn = document.getElementById('timer-start');
    const resetBtn = document.getElementById('timer-reset');
    const progressEl = document.getElementById('timer-progress');

    function updateDisplay() {
        const minutes = Math.floor(timeRemaining / 60);
        const seconds = timeRemaining % 60;
        minutesEl.textContent = String(minutes).padStart(2, '0');
        secondsEl.textContent = String(seconds).padStart(2, '0');

        if (progressEl) {
            const percentage = (timeRemaining / durationSeconds) * 100;
            progressEl.style.width = `${percentage}%`;
        }
    }

    function startTimer() {
        if (isRunning) return;
        isRunning = true;
        startBtn.textContent = 'Pause';
        resetBtn.style.display = 'inline-block';

        timerInterval = setInterval(() => {
            if (timeRemaining > 0) {
                timeRemaining--;
                updateDisplay();
            } else {
                stopTimer();
                startBtn.textContent = 'Klaar';
                startBtn.disabled = true;
                isRunning = false;
            }
        }, 1000);
    }

    function stopTimer() {
        isRunning = false;
        clearInterval(timerInterval);
        if (timeRemaining > 0) {
            startBtn.textContent = 'Start';
        }
    }

    function toggleTimer() {
        if (isRunning) {
            stopTimer();
        } else {
            startTimer();
        }
    }

    function resetTimer() {
        stopTimer();
        timeRemaining = durationSeconds;
        updateDisplay();
        startBtn.textContent = 'Start';
        startBtn.disabled = false;
        resetBtn.style.display = 'none';
    }

    startBtn.addEventListener('click', toggleTimer);
    resetBtn.addEventListener('click', resetTimer);
});
