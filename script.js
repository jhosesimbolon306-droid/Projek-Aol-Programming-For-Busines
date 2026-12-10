const seedEvents = [
 {id:"e1",title:"Business Innovation Talk 2026",category:"Seminar",organizer:"BINUS Business Club",date:"2026-12-17",time:"13:00",location:"Auditorium Kampus",capacity:120,fee:"Gratis",description:"Diskusi inspiratif tentang inovasi bisnis, strategi membangun ide, dan peluang startup bersama praktisi. Cocok untuk mahasiswa yang tertarik pada dunia bisnis dan entrepreneurship."},
 {id:"e2",title:"UI/UX Design: From Idea to Prototype",category:"Workshop",organizer:"BINUS Design Society",date:"2026-12-19",time:"10:00",location:"Lab Komputer 2",capacity:35,fee:"Gratis",description:"Workshop hands-on untuk memahami dasar user experience, membuat wireframe, dan menyusun prototype aplikasi. Peserta disarankan membawa laptop."},
 {id:"e3",title:"Startup Pitch Challenge",category:"Kompetisi",organizer:"Entrepreneurship Club",date:"2026-12-22",time:"09:00",location:"Ruang Seminar 501",capacity:50,fee:"Gratis",description:"Tantang dirimu untuk mempresentasikan ide bisnis di hadapan juri. Bangun kemampuan pitching, business model, dan kerja tim."},
 {id:"e4",title:"Volunteer Day: Campus Care",category:"Organisasi",organizer:"Student Community",date:"2026-12-23",time:"08:30",location:"Titik kumpul Lobby",capacity:60,fee:"Gratis",description:"Aksi bersama untuk menciptakan lingkungan kampus yang lebih nyaman. Terbuka untuk semua mahasiswa yang ingin berkontribusi dan bertemu teman baru."},
 {id:"e5",title:"Personal Branding for Students",category:"Seminar",organizer:"Career Development",date:"2026-12-27",time:"14:00",location:"Ruang 302",capacity:80,fee:"Berbayar",description:"Pelajari cara membangun personal branding, menyusun profil profesional, dan menyiapkan diri untuk kesempatan magang maupun karier."},
 {id:"e6",title:"Excel for Business: Beginner Class",category:"Workshop",organizer:"Business Technology Club",date:"2026-12-29",time:"11:00",location:"Lab Komputer 1",capacity:30,fee:"Gratis",description:"Kelas praktik spreadsheet untuk kebutuhan bisnis: formula dasar, pengolahan data, dan visualisasi sederhana. Cocok untuk pemula."}
];
const art = {Seminar:"🎤",Workshop:"✍️",Kompetisi:"🏆",Organisasi:"🌱"};
const colors = {Seminar:"cover-seminar",Workshop:"cover-workshop",Kompetisi:"cover-competition",Organisasi:"cover-organization"};
let events = JSON.parse(localStorage.getItem("campusevent_events") || "null") || seedEvents;
let registered = JSON.parse(localStorage.getItem("campusevent_registered") || "[]");
let activeCategory = "Semua", currentEvent = null;
const $ = id => document.getElementById(id);
const save = () => {localStorage.setItem("campusevent_events",JSON.stringify(events));localStorage.setItem("campusevent_registered",JSON.stringify(registered));};
const formatDate = d => new Date(d+"T12:00:00").toLocaleDateString("id-ID",{day:"2-digit",month:"short",year:"numeric"});
const dateParts = d => {let x=new Date(d+"T12:00:00");return {day:x.toLocaleDateString("id-ID",{day:"2-digit"}),month:x.toLocaleDateString("id-ID",{month:"short"}).replace(".","").toUpperCase()}};
function cardTemplate(e){
 const dp=dateParts(e.date), isRegistered=registered.includes(e.id);
 return `<article class="event-card"><div class="event-cover ${colors[e.category]||colors.Seminar}"><span class="cover-number">CAMPUS / ${e.id.toUpperCase()}</span><div class="cover-art">${art[e.category]||"✦"}</div><div class="cover-date"><b>${dp.day}</b><small>${dp.month}</small></div></div><div class="event-body"><div class="event-meta"><span class="category-pill">${e.category}</span><span>${e.fee}</span></div><h3>${escapeHTML(e.title)}</h3><p class="organizer">${escapeHTML(e.organizer)}</p><div class="event-details"><span>◷ ${e.time}</span><span>⌖ ${escapeHTML(e.location)}</span></div><div class="card-bottom"><span class="fee ${e.fee==="Berbayar"?"paid":""}">${e.fee==="Gratis"?"FREE EVENT":"PAID EVENT"}</span><button class="detail-btn" data-detail="${e.id}">${isRegistered?"Lihat detail ✓":"Lihat detail"} ↗</button></div></div></article>`;
}
function escapeHTML(s){return String(s).replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));}
function renderEvents(){
 const q=$("searchInput").value.toLowerCase().trim();
 const list=events.filter(e=>(activeCategory==="Semua"||e.category===activeCategory)&&[e.title,e.category,e.organizer,e.location].join(" ").toLowerCase().includes(q));
 $("eventGrid").innerHTML=list.map(cardTemplate).join("");$("emptyState").classList.toggle("hidden",list.length>0);
 $("sideCount").textContent=registered.length;
}
function renderRegistered(){
 const list=events.filter(e=>registered.includes(e.id));
 $("registeredGrid").innerHTML=list.map(cardTemplate).join("");$("registeredEmpty").classList.toggle("hidden",list.length>0);$("sideCount").textContent=registered.length;
}
function showView(view){
 ["discover","my-events","manage"].forEach(v=>$(v==="discover"?"discoverView":v==="my-events"?"myEventsView":"manageView").classList.toggle("hidden",v!==view));
 document.querySelectorAll(".nav-item").forEach(b=>b.classList.toggle("active",b.dataset.view===view));
 $("breadcrumbTitle").textContent=view==="discover"?"Jelajahi Event":view==="my-events"?"Event Saya":"Kelola Event";
 if(view==="my-events")renderRegistered();window.scrollTo({top:0,behavior:"smooth"});
}
function showToast(msg){$("toast").textContent=msg;$("toast").classList.add("show");setTimeout(()=>$("toast").classList.remove("show"),2800);}
function openDetail(id){
 currentEvent=events.find(e=>e.id===id);if(!currentEvent)return;
 const e=currentEvent,dp=dateParts(e.date);
 $("modalCategory").textContent=e.category;$("modalFee").textContent=e.fee;$("modalTitle").textContent=e.title;$("modalDescription").textContent=e.description;
 $("modalDate").textContent=formatDate(e.date);$("modalTime").textContent=e.time;$("modalLocation").textContent=e.location;$("modalOrganizer").textContent=e.organizer;$("modalCapacity").textContent=`Kuota ${e.capacity} peserta`;
 $("modalArt").className="modal-art "+(colors[e.category]||colors.Seminar);$("modalArt").innerHTML=`<span>${art[e.category]||"✦"} &nbsp; CAMPUS EVENT</span>`;
 const already=registered.includes(id);$("registerBtn").textContent=already?"Batalkan pendaftaran":"Daftar event ↗";$("registerBtn").disabled=false;
 $("modalBackdrop").classList.remove("hidden");
}
document.querySelectorAll(".nav-item").forEach(b=>b.addEventListener("click",()=>showView(b.dataset.view)));
document.querySelectorAll("[data-goto]").forEach(b=>b.addEventListener("click",()=>showView(b.dataset.goto)));
$("exploreBtn").addEventListener("click",()=>document.querySelector(".section-heading").scrollIntoView({behavior:"smooth"}));
$("viewAllBtn").addEventListener("click",()=>{$("searchInput").value="";activeCategory="Semua";document.querySelectorAll(".filter").forEach(b=>b.classList.toggle("active",b.dataset.category==="Semua"));renderEvents();});
$("filterTabs").addEventListener("click",e=>{let b=e.target.closest(".filter");if(!b)return;activeCategory=b.dataset.category;document.querySelectorAll(".filter").forEach(x=>x.classList.toggle("active",x===b));renderEvents();});
$("searchInput").addEventListener("input",renderEvents);
document.addEventListener("click",e=>{let b=e.target.closest("[data-detail]");if(b)openDetail(b.dataset.detail);});
$("modalClose").addEventListener("click",()=>$("modalBackdrop").classList.add("hidden"));
$("modalBackdrop").addEventListener("click",e=>{if(e.target===$("modalBackdrop"))$("modalBackdrop").classList.add("hidden");});
$("registerBtn").addEventListener("click",()=>{
 if(!currentEvent)return;
 if(registered.includes(currentEvent.id)){registered=registered.filter(id=>id!==currentEvent.id);showToast("Pendaftaran event dibatalkan.");}
 else{if(registered.length>=5){showToast("Demo membatasi maksimal 5 pendaftaran.");return;}registered.push(currentEvent.id);showToast("Berhasil mendaftar! Event masuk ke Event Saya.");}
 save();renderEvents();renderRegistered();openDetail(currentEvent.id);
});
$("eventForm").addEventListener("submit",e=>{
 e.preventDefault();const f=new FormData(e.target);
 const event={id:"custom"+Date.now(),title:f.get("title").trim(),category:f.get("category"),organizer:f.get("organizer").trim(),date:f.get("date"),time:f.get("time"),location:f.get("location").trim(),capacity:Number(f.get("capacity")),fee:f.get("fee"),description:f.get("description").trim()};
 if(event.date<new Date().toISOString().slice(0,10)){showToast("Tanggal event harus hari ini atau setelahnya.");return;}
 events.unshift(event);save();e.target.reset();renderEvents();showView("discover");showToast("Event berhasil dipublikasikan!");});
renderEvents();renderRegistered();
// Default date for event creation: tomorrow
const tomorrow=new Date();tomorrow.setDate(tomorrow.getDate()+1);$("eventForm").elements.date.min=tomorrow.toISOString().slice(0,10);
