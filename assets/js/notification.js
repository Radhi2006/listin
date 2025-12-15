// ============================================
// LISTIN REMINDER - Stable (like first version)
// - Data DUE_TASKS + LISTIN_USER_ID harus ada dari dashboard/index.php
// - Waktu patokan: browser
// - Anti spam: localStorage per user
// ============================================

const overlay = document.getElementById("reminderOverlay");
const titleEl = document.getElementById("remTitle");
const dateEl  = document.getElementById("remDate");
const timeEl  = document.getElementById("remTime");
const markBtn = document.getElementById("remMarkDone");
const resBtn  = document.getElementById("remReschedule");

if (!overlay || !titleEl || !dateEl || !timeEl || !markBtn || !resBtn) {
  // Not on dashboard
} else {

  const TASKS = (typeof DUE_TASKS !== "undefined") ? DUE_TASKS : [];
  const USER_ID = (typeof LISTIN_USER_ID !== "undefined") ? LISTIN_USER_ID : 0;

  let currentTaskId = null;

// ===============================
// SHOCK BEEP (lebih bikin kaget)
// Replace startBeep() & stopBeep() lama
// ===============================
let audioCtx = null;
let shockTimer = null;

function playShockBurst() {
  if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
  if (audioCtx.state === "suspended") audioCtx.resume();

  const now = audioCtx.currentTime;
  const osc = audioCtx.createOscillator();
  const gain = audioCtx.createGain();

  // Sawtooth = lebih tajam dari sine
  osc.type = "sawtooth";

  // Pitch "nyentak"
  osc.frequency.setValueAtTime(1200, now);
  osc.frequency.exponentialRampToValueAtTime(2200, now + 0.08);
  osc.frequency.exponentialRampToValueAtTime(900,  now + 0.16);

  // Volume envelope
  gain.gain.setValueAtTime(0.0001, now);
  gain.gain.exponentialRampToValueAtTime(0.14, now + 0.08); // naikkan kalau mau lebih brutal
  gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.18);

  osc.connect(gain);
  gain.connect(audioCtx.destination);

  osc.start(now);
  osc.stop(now + 0.20);
}

function startBeep() {
  try {
    if (shockTimer) return;

    const pattern = () => {
      playShockBurst();
      setTimeout(playShockBurst, 120);
      setTimeout(playShockBurst, 240);
    };

    // sekali langsung bunyi
    pattern();

    // ulang setiap 1.6 detik
    shockTimer = setInterval(pattern, 1600);
  } catch (e) {}
}

function stopBeep() {
  if (shockTimer) {
    clearInterval(shockTimer);
    shockTimer = null;
  }
}


  // ===============================
  // localStorage anti repeat
  // ===============================
  const key = "listin_notified_u_" + USER_ID;

  function getNotifiedMap() {
    try {
      return JSON.parse(localStorage.getItem(key) || "{}");
    } catch (e) {
      return {};
    }
  }

  function setNotifiedMap(map) {
    try {
      localStorage.setItem(key, JSON.stringify(map));
    } catch (e) {}
  }

  // ===============================
  // show/hide modal
  // ===============================
  function showReminder(task) {
    currentTaskId = task.id;

    titleEl.textContent = task.title;

    const d = new Date(String(task.due_at).replace(" ", "T"));
    if (!isNaN(d.getTime())) {
      dateEl.value = d.toISOString().slice(0, 10);
      timeEl.value = d.toTimeString().slice(0, 5);
    } else {
      dateEl.value = "";
      timeEl.value = "";
    }

    overlay.style.display = "flex";
    startBeep();
  }

  function hideReminder() {
    overlay.style.display = "none";
    stopBeep();
  }

  overlay.addEventListener("click", (e) => {
    if (e.target === overlay) hideReminder();
  });

  // ===============================
  // buttons
  // ===============================
  markBtn.addEventListener("click", () => {
    if (!currentTaskId) return;
    window.location.href = "../actions/mark_done.php?id=" + currentTaskId;
  });

  resBtn.addEventListener("click", () => {
    if (!currentTaskId) return;
    window.open("edit.php?id=" + currentTaskId, "_blank");
    hideReminder();
  });

  

  // ===============================
  // core checker
  // ===============================
  function checkDue() {
    if (!TASKS.length) return;

    const now = Date.now();
    const notified = getNotifiedMap();

    for (const t of TASKS) {
      if (!t.due_at) continue;

      const dueMs = new Date(String(t.due_at).replace(" ", "T")).getTime();
      if (isNaN(dueMs)) continue;

      if (dueMs <= now && !notified[t.id]) {
        notified[t.id] = true;
        setNotifiedMap(notified);
        showReminder(t);
        break;
      }
    }
  }

  checkDue();
  setInterval(checkDue, 15000);
}
