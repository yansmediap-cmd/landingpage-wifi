const loginCard = document.getElementById('login-card');
const videoCard = document.getElementById('video-card');
const resultCard = document.getElementById('result-card');
const loginForm = document.getElementById('login-form');
const usernameInput = document.getElementById('username');
const phoneInput = document.getElementById('phone');
const formError = document.getElementById('form-error');
const videoElement = document.getElementById('ads-video');
const countdownText = document.getElementById('countdown-text');
const playOverlay = document.getElementById('play-overlay');
const resultTitle = document.getElementById('result-title');
const resultMessage = document.getElementById('result-message');
const retryButton = document.getElementById('retry-btn');

const REQUIRED_AD_DURATION = 30;

let countdownTimer = null;
let elapsedSeconds = 0;
let lastTick = null;
let authorizeInProgress = false;
let currentPayload = null;

const urlParams = new URLSearchParams(window.location.search);

function setVisibleCard(card) {
  [loginCard, videoCard, resultCard].forEach((item) => item.classList.add('is-hidden'));
  card.classList.remove('is-hidden');
}

function updateCountdown() {
  const remaining = Math.max(0, Math.ceil(REQUIRED_AD_DURATION - elapsedSeconds));
  countdownText.textContent = `Internet aktif dalam ${remaining} detik`;

  if (remaining === 0) {
    stopCountdown();
    authorizeInternet();
  }
}

function startCountdown() {
  stopCountdown();
  lastTick = performance.now();
  updateCountdown();
  countdownTimer = setInterval(() => {
    const now = performance.now();
    const delta = (now - lastTick) / 1000;
    lastTick = now;

    if (!videoElement.paused && !videoElement.ended) {
      elapsedSeconds += delta;
    }

    updateCountdown();
  }, 250);
}

function stopCountdown() {
  if (countdownTimer) {
    clearInterval(countdownTimer);
    countdownTimer = null;
  }
  lastTick = null;
}

function buildPayload(username, phone) {
  return {
    username,
    phone,
    ip: urlParams.get('ip') || '',
    mac: urlParams.get('mac') || '',
    ap: urlParams.get('ap') || '',
    campaign: 'VIDEO-ADS-30S',
  };
}

function showSuccess() {
  setVisibleCard(resultCard);
  resultTitle.textContent = 'Internet Aktif';
  resultMessage.textContent = 'Silakan mulai browsing';
  retryButton.classList.add('is-hidden');
}

function showError(message) {
  setVisibleCard(resultCard);
  resultTitle.textContent = 'Terjadi Kesalahan';
  resultMessage.textContent = message || 'Gagal mengaktifkan internet';
  retryButton.classList.remove('is-hidden');
}

function resetToLogin() {
  authorizeInProgress = false;
  currentPayload = null;
  formError.textContent = '';
  elapsedSeconds = 0;
  videoElement.pause();
  videoElement.currentTime = 0;
  playOverlay.classList.add('is-hidden');
  stopCountdown();
  setVisibleCard(loginCard);
}

async function authorizeInternet() {
  if (authorizeInProgress || !currentPayload) {
    return;
  }

  authorizeInProgress = true;
  countdownText.textContent = 'Mengaktifkan internet...';

  try {
    const response = await fetch('/api/wifi/authorize', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
      },
      body: JSON.stringify(currentPayload),
    });

    const data = await response.json().catch(() => ({}));

    if (!response.ok || data.status !== 'success') {
      throw new Error(data.message || 'Gagal mengaktifkan internet');
    }

    showSuccess();
  } catch (error) {
    showError(error.message);
  }
}

function startVideoFlow() {
  setVisibleCard(videoCard);
  authorizeInProgress = false;
  elapsedSeconds = 0;
  updateCountdown();
  const playPromise = videoElement.play();
  startCountdown();

  if (playPromise && typeof playPromise.catch === 'function') {
    playPromise.catch(() => {
      playOverlay.classList.remove('is-hidden');
    });
  }
}

videoElement.addEventListener('play', () => {
  playOverlay.classList.add('is-hidden');
  startCountdown();
});

playOverlay.addEventListener('click', () => {
  playOverlay.classList.add('is-hidden');
  videoElement.play().catch(() => {});
});

loginForm.addEventListener('submit', (event) => {
  event.preventDefault();
  formError.textContent = '';

  const username = usernameInput.value.trim();
  const phone = phoneInput.value.trim();

  if (!username || !phone) {
    formError.textContent = 'Semua input wajib diisi.';
    return;
  }

  currentPayload = buildPayload(username, phone);
  startVideoFlow();
});

retryButton.addEventListener('click', resetToLogin);
