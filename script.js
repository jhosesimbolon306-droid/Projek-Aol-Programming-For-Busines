const art = { Seminar: "🎤", Workshop: "✍️", Kompetisi: "🏆", Organisasi: "🌱" };
const colors = {
  Seminar: "cover-seminar",
  Workshop: "cover-workshop",
  Kompetisi: "cover-competition",
  Organisasi: "cover-organization"
};

let events = [];
let registeredEvents = [];
let registeredIds = [];
let activeCategory = "Semua";
let currentEvent = null;
let searchTimer = null;

const $ = id => document.getElementById(id);

async function apiRequest(url, options = {}) {
  const res = await fetch(url, {
    credentials: "same-origin",
    headers: { "Content-Type": "application/json", ...(options.headers || {}) },
    ...options
  });
  const data = await res.json();
  if (!res.ok || !data.ok) {
    throw new Error(data.message || "Terjadi kesalahan pada server.");
  }
  return data;
}

const formatDate = d => new Date(d + "T12:00:00").toLocaleDateString("id-ID", { day: "2-digit", month: "short", year: "numeric" });
const dateParts = d => {
  const x = new Date(d + "T12:00:00");
  return {
    day: x.toLocaleDateString("id-ID", { day: "2-digit" }),
    month: x.toLocaleDateString("id-ID", { month: "short" }).replace(".", "").toUpperCase()
  };
};

function escapeHTML(s) {
  return String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
}

function cardTemplate(e) {
  const dp = dateParts(e.date);
  const isRegistered = registeredIds.includes(Number(e.id));
  const code = e.code || ("E" + e.id);
  const coverClass = e.cover_class || colors[e.category] || colors.Seminar;
  const icon = e.category_icon || art[e.category] || "✦";
  return `<article class="event-card"><div class="event-cover ${coverClass}"><span class="cover-number">CAMPUS / ${escapeHTML(code)}</span><div class="cover-art">${icon}</div><div class="cover-date"><b>${dp.day}</b><small>${dp.month}</small></div></div><div class="event-body"><div class="event-meta"><span class="category-pill">${escapeHTML(e.category)}</span><span>${escapeHTML(e.fee)}</span></div><h3>${escapeHTML(e.title)}</h3><p class="organizer">${escapeHTML(e.organizer)}</p><div class="event-details"><span>◷ ${escapeHTML(e.time)}</span><span>⌖ ${escapeHTML(e.location)}</span></div><div class="card-bottom"><span class="fee ${e.fee === "Berbayar" ? "paid" : ""}">${e.fee === "Gratis" ? "FREE EVENT" : "PAID EVENT"}</span><button class="detail-btn" data-detail="${e.id}">${isRegistered ? "Lihat detail ✓" : "Lihat detail"} ↗</button></div></div></article>`;
}

function renderEvents() {
  $("eventGrid").innerHTML = events.map(cardTemplate).join("");
  $("emptyState").classList.toggle("hidden", events.length > 0);
  $("sideCount").textContent = registeredIds.length;
}

function renderRegistered() {
  $("registeredGrid").innerHTML = registeredEvents.map(cardTemplate).join("");
  $("registeredEmpty").classList.toggle("hidden", registeredEvents.length > 0);
  $("sideCount").textContent = registeredIds.length;
}

async function loadEvents() {
  const q = $("searchInput").value.trim();
  const params = new URLSearchParams();
  if (activeCategory && activeCategory !== "Semua") params.set("category", activeCategory);
  if (q) params.set("q", q);
  const queryStr = params.toString() ? `?${params.toString()}` : "";
  const data = await apiRequest(`api/events.php${queryStr}`);
  events = data.events || [];
  registeredIds = (data.registered_ids || []).map(Number);
  renderEvents();
}

async function loadRegistered() {
  const data = await apiRequest("api/registrations.php");
  registeredEvents = data.events || [];
  registeredIds = (data.registered_ids || []).map(Number);
  renderRegistered();
}

async function refreshAll() {
  await Promise.all([loadEvents(), loadRegistered()]);
}

function showView(view) {
  ["discover", "my-events", "manage"].forEach(v =>
    $(v === "discover" ? "discoverView" : v === "my-events" ? "myEventsView" : "manageView").classList.toggle("hidden", v !== view)
  );
  document.querySelectorAll(".nav-item").forEach(b => b.classList.toggle("active", b.dataset.view === view));
  $("breadcrumbTitle").textContent = view === "discover" ? "Jelajahi Event" : view === "my-events" ? "Event Saya" : "Kelola Event";
  if (view === "my-events") loadRegistered().catch(err => showToast(err.message));
  window.scrollTo({ top: 0, behavior: "smooth" });
}

let toastTimer = null;
function showToast(msg) {
  $("toast").textContent = msg;
  $("toast").classList.add("show");
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => $("toast").classList.remove("show"), 2800);
}

function openDetail(id) {
  const numId = Number(id);
  currentEvent = events.find(e => Number(e.id) === numId) || registeredEvents.find(e => Number(e.id) === numId);
  if (!currentEvent) return;
  const e = currentEvent;
  const coverClass = e.cover_class || colors[e.category] || colors.Seminar;
  const icon = e.category_icon || art[e.category] || "✦";
  $("modalCategory").textContent = e.category;
  $("modalFee").textContent = e.fee;
  $("modalTitle").textContent = e.title;
  $("modalDescription").textContent = e.description;
  $("modalDate").textContent = formatDate(e.date);
  $("modalTime").textContent = e.time;
  $("modalLocation").textContent = e.location;
  $("modalOrganizer").textContent = e.organizer;
  $("modalCapacity").textContent = `Kuota ${e.capacity} peserta (${e.registered_count} terdaftar)`;
  $("modalArt").className = "modal-art " + coverClass;
  $("modalArt").innerHTML = `<span>${icon} &nbsp; CAMPUS EVENT</span>`;

  const already = registeredIds.includes(numId);
  const isFull = Number(e.remaining_quota) <= 0;
  if (already) {
    $("registerBtn").textContent = "Batalkan pendaftaran";
    $("registerBtn").disabled = false;
  } else if (isFull) {
    $("registerBtn").textContent = "Kuota penuh";
    $("registerBtn").disabled = true;
  } else {
    $("registerBtn").textContent = "Daftar event ↗";
    $("registerBtn").disabled = false;
  }
  $("modalBackdrop").classList.remove("hidden");
}

document.querySelectorAll(".nav-item").forEach(b => b.addEventListener("click", () => showView(b.dataset.view)));
document.querySelectorAll("[data-goto]").forEach(b => b.addEventListener("click", () => showView(b.dataset.goto)));
$("exploreBtn").addEventListener("click", () => document.querySelector(".section-heading").scrollIntoView({ behavior: "smooth" }));
$("viewAllBtn").addEventListener("click", () => {
  $("searchInput").value = "";
  activeCategory = "Semua";
  document.querySelectorAll(".filter").forEach(b => b.classList.toggle("active", b.dataset.category === "Semua"));
  loadEvents().catch(err => showToast(err.message));
});
$("filterTabs").addEventListener("click", e => {
  const b = e.target.closest(".filter");
  if (!b) return;
  activeCategory = b.dataset.category;
  document.querySelectorAll(".filter").forEach(x => x.classList.toggle("active", x === b));
  loadEvents().catch(err => showToast(err.message));
});
$("searchInput").addEventListener("input", () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => loadEvents().catch(err => showToast(err.message)), 200);
});
document.addEventListener("click", e => {
  const b = e.target.closest("[data-detail]");
  if (b) openDetail(b.dataset.detail);
});
$("modalClose").addEventListener("click", () => $("modalBackdrop").classList.add("hidden"));
$("modalBackdrop").addEventListener("click", e => {
  if (e.target === $("modalBackdrop")) $("modalBackdrop").classList.add("hidden");
});

$("registerBtn").addEventListener("click", async () => {
  if (!currentEvent) return;
  const eventId = Number(currentEvent.id);
  const already = registeredIds.includes(eventId);
  $("registerBtn").disabled = true;
  try {
    const res = already
      ? await apiRequest(`api/registrations.php?event_id=${eventId}`, { method: "DELETE" })
      : await apiRequest("api/registrations.php", { method: "POST", body: JSON.stringify({ event_id: eventId }) });
    showToast(res.message);
    await refreshAll();
    openDetail(eventId);
  } catch (err) {
    showToast(err.message);
    $("registerBtn").disabled = false;
  }
});

$("eventForm").addEventListener("submit", async e => {
  e.preventDefault();
  const f = new FormData(e.target);
  const payload = {
    title: f.get("title").trim(),
    category: f.get("category"),
    organizer: f.get("organizer").trim(),
    date: f.get("date"),
    time: f.get("time"),
    location: f.get("location").trim(),
    capacity: Number(f.get("capacity")),
    fee: f.get("fee"),
    description: f.get("description").trim()
  };
  try {
    const res = await apiRequest("api/events.php", { method: "POST", body: JSON.stringify(payload) });
    e.target.reset();
    await refreshAll();
    showView("discover");
    showToast(res.message);
  } catch (err) {
    showToast(err.message);
  }
});

const tomorrow = new Date();
tomorrow.setDate(tomorrow.getDate() + 1);
$("eventForm").elements.date.min = tomorrow.toISOString().slice(0, 10);

refreshAll().catch(err => showToast(err.message));
