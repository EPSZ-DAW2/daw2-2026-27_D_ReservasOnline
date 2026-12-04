const dialog = document.querySelector("#booking-dialog");
const bookingForm = document.querySelector("#booking-form");
const rows = document.querySelector("#reservation-rows");
const searchInputs = [document.querySelector("#reservation-search"), document.querySelector("#global-search")];
const statusFilter = document.querySelector("#status-filter");
const toast = document.querySelector("#toast");
const themeTrigger = document.querySelector("#theme-trigger");
const themeMenu = document.querySelector("#theme-menu");
const themeOptions = [...document.querySelectorAll("[data-theme-choice]")];
const actionsDialog = document.querySelector("#reservation-actions");
const sectors = {
  beauty: {
    name: "Salón de belleza",
    description: "Citas individuales con asignación de profesional y dos puestos disponibles por franja.",
    services: ["Corte + peinado", "Color y tratamiento", "Manicura semipermanente", "Limpieza facial", "Corte clásico"],
    locations: ["Bruma Estudio · Madrid"],
    staff: ["Equipo Bruma", "Lucía Martín", "Nora Vidal"],
    capacity: 2
  },
  restaurant: {
    name: "Restaurante",
    description: "Gestiona mesas, turnos y aforo. Las plazas de cada reserva descuentan la capacidad disponible.",
    services: ["Mesa interior", "Mesa terraza", "Menú degustación"],
    locations: ["Sala principal", "Terraza"],
    staff: ["Equipo de sala"],
    capacity: 24
  },
  classes: {
    name: "Clases y talleres",
    description: "Inscripciones con plazas limitadas y recursos para clases, cursos y talleres.",
    services: ["Yoga · sesión", "Cerámica · taller", "Cocina · curso"],
    locations: ["Aula 1", "Aula 2"],
    staff: ["Equipo docente", "Instructor/a"],
    capacity: 12
  },
  events: {
    name: "Eventos",
    description: "Entradas y control de aforo para eventos con varias ubicaciones y tipos de acceso.",
    services: ["Entrada general", "Entrada VIP", "Visita guiada"],
    locations: ["Sala principal", "Patio", "Auditorio"],
    staff: ["Equipo de acceso"],
    capacity: 120
  },
  meetings: {
    name: "Reuniones",
    description: "Reserva salas y recursos compartidos con capacidad por espacio.",
    services: ["Sala ejecutiva", "Sala de reuniones", "Videoconferencia"],
    locations: ["Sede central", "Sala norte", "Sala sur"],
    staff: ["Recepción"],
    capacity: 8
  }
};
const translations = {
  es: {
    labels: { clientName: "Nombre del cliente", email: "Correo electrónico", sector: "Sector", service: "Servicio / recurso", location: "Ubicación", staff: "Profesional / equipo", date: "Fecha", time: "Hora", guests: "Personas / plazas", language: "Idioma del cliente", deposit: "Fianza", payment: "Método de pago previsto", status: "Estado", reminder: "Programar recordatorio", cancel: "Cancelar", submit: "Crear reserva", newBooking: "Crear una reserva", editBooking: "Modificar una reserva", noService: "Selecciona un servicio" },
    sectors: { beauty: "Salón de belleza", restaurant: "Restaurante", classes: "Clases y talleres", events: "Eventos", meetings: "Reuniones" },
    services: {}, locations: {}, staff: {},
    values: { "Confirmada": "Confirmada", "Pendiente": "Pendiente", "Tarjeta": "Tarjeta", "PayPal": "PayPal", "En el local": "En el local" },
    deposits: { "0": "Sin fianza", "20": "20 € · Pendiente", "50": "50 € · Pendiente", "100": "100 € · Pendiente" },
    messages: { created: (name) => `Reserva de ${name} añadida. Confirmación y recordatorio registrados.`, updated: "La reserva se ha actualizado. El aviso se registra en la aplicación.", full: (seats) => `No hay aforo suficiente: quedan ${seats} plazas para ese horario.` }
  },
  en: {
    labels: { clientName: "Customer name", email: "Email address", sector: "Business type", service: "Service / resource", location: "Location", staff: "Staff / team", date: "Date", time: "Time", guests: "People / seats", language: "Customer language", deposit: "Deposit", payment: "Preferred payment method", status: "Status", reminder: "Schedule reminder", cancel: "Cancel", submit: "Create booking", newBooking: "Create a booking", editBooking: "Edit booking", noService: "Choose a service" },
    sectors: { beauty: "Beauty salon", restaurant: "Restaurant", classes: "Classes & workshops", events: "Events", meetings: "Meetings" },
    services: { "Corte + peinado": "Cut & blow-dry", "Color y tratamiento": "Color & treatment", "Manicura semipermanente": "Gel manicure", "Limpieza facial": "Facial cleansing", "Corte clásico": "Classic haircut", "Mesa interior": "Indoor table", "Mesa terraza": "Terrace table", "Menú degustación": "Tasting menu", "Yoga · sesión": "Yoga session", "Cerámica · taller": "Ceramics workshop", "Cocina · curso": "Cooking class", "Entrada general": "General admission", "Entrada VIP": "VIP ticket", "Visita guiada": "Guided tour", "Sala ejecutiva": "Executive room", "Sala de reuniones": "Meeting room", "Videoconferencia": "Video conference" },
    locations: { "Bruma Estudio · Madrid": "Bruma Studio · Madrid", "Sala principal": "Main room", "Terraza": "Terrace", "Aula 1": "Classroom 1", "Aula 2": "Classroom 2", "Patio": "Courtyard", "Auditorio": "Auditorium", "Sede central": "Head office", "Sala norte": "North room", "Sala sur": "South room" },
    staff: { "Equipo Bruma": "Bruma team", "Lucía Martín": "Lucía Martín", "Nora Vidal": "Nora Vidal", "Equipo de sala": "Service team", "Equipo docente": "Teaching team", "Instructor/a": "Instructor", "Equipo de acceso": "Event staff", "Recepción": "Reception" },
    values: { "Confirmada": "Confirmed", "Pendiente": "Pending", "Tarjeta": "Card", "PayPal": "PayPal", "En el local": "At the venue" },
    deposits: { "0": "No deposit", "20": "€20 · Due", "50": "€50 · Due", "100": "€100 · Due" },
    messages: { created: (name) => `Booking for ${name} added. Confirmation and reminder recorded.`, updated: "Booking updated. The notification is recorded in the app.", full: (seats) => `Not enough capacity: ${seats} seats remain for that time.` }
  },
  fr: {
    labels: { clientName: "Nom du client", email: "Adresse e-mail", sector: "Type d'activité", service: "Service / ressource", location: "Lieu", staff: "Professionnel / équipe", date: "Date", time: "Heure", guests: "Personnes / places", language: "Langue du client", deposit: "Acompte", payment: "Mode de paiement prévu", status: "État", reminder: "Programmer un rappel", cancel: "Annuler", submit: "Créer la réservation", newBooking: "Créer une réservation", editBooking: "Modifier la réservation", noService: "Choisir un service" },
    sectors: { beauty: "Salon de beauté", restaurant: "Restaurant", classes: "Cours et ateliers", events: "Événements", meetings: "Réunions" },
    services: { "Corte + peinado": "Coupe et brushing", "Color y tratamiento": "Coloration et soin", "Manicura semipermanente": "Manucure semi-permanente", "Limpieza facial": "Soin du visage", "Corte clásico": "Coupe classique", "Mesa interior": "Table intérieure", "Mesa terraza": "Table en terrasse", "Menú degustación": "Menu dégustation", "Yoga · sesión": "Séance de yoga", "Cerámica · taller": "Atelier de céramique", "Cocina · curso": "Cours de cuisine", "Entrada general": "Entrée générale", "Entrada VIP": "Billet VIP", "Visita guiada": "Visite guidée", "Sala ejecutiva": "Salle exécutive", "Sala de reuniones": "Salle de réunion", "Videoconferencia": "Visioconférence" },
    locations: { "Bruma Estudio · Madrid": "Studio Bruma · Madrid", "Sala principal": "Salle principale", "Terraza": "Terrasse", "Aula 1": "Salle 1", "Aula 2": "Salle 2", "Patio": "Patio", "Auditorio": "Auditorium", "Sede central": "Siège central", "Sala norte": "Salle nord", "Sala sur": "Salle sud" },
    staff: { "Equipo Bruma": "Équipe Bruma", "Lucía Martín": "Lucía Martín", "Nora Vidal": "Nora Vidal", "Equipo de sala": "Équipe de salle", "Equipo docente": "Équipe pédagogique", "Instructor/a": "Instructeur·rice", "Equipo de acceso": "Équipe d'accueil", "Recepción": "Réception" },
    values: { "Confirmada": "Confirmée", "Pendiente": "En attente", "Tarjeta": "Carte", "PayPal": "PayPal", "En el local": "Sur place" },
    deposits: { "0": "Sans acompte", "20": "20 € · À régler", "50": "50 € · À régler", "100": "100 € · À régler" },
    messages: { created: (name) => `Réservation de ${name} ajoutée. Confirmation et rappel enregistrés.`, updated: "Réservation modifiée. La notification est enregistrée dans l'application.", full: (seats) => `Capacité insuffisante : ${seats} places restent à cette heure.` }
  }
};
let toastTimer;
let currentSector = "beauty";
let currentLanguage = "es";
let activeBookingId = null;
let bookings = loadBookings();
let waitlist = loadList("turno-waitlist", []);

function showToast(message) {
  toast.textContent = message;
  toast.classList.add("visible");
  window.clearTimeout(toastTimer);
  toastTimer = window.setTimeout(() => toast.classList.remove("visible"), 3200);
}

function saveList(key, value) {
  try {
    localStorage.setItem(key, JSON.stringify(value));
  } catch (error) {
    console.error(`No se pudo guardar ${key} en el almacenamiento local.`, error);
    showToast("No se pudieron guardar los cambios en este navegador.");
  }
}

function loadList(key, fallback) {
  try {
    const stored = localStorage.getItem(key);
    return stored === null ? fallback : JSON.parse(stored);
  } catch (error) {
    console.error(`No se pudo leer ${key} del almacenamiento local.`, error);
    showToast("No se pudieron recuperar los datos guardados; se mostrarán datos de ejemplo.");
    return fallback;
  }
}

function loadTheme() {
  try {
    return localStorage.getItem("turno-theme") || "system";
  } catch (error) {
    console.error("No se pudo leer la apariencia guardada.", error);
    showToast("No se pudo recuperar la apariencia guardada.");
    return "system";
  }
}

function makeId() {
  return `${Date.now()}-${Math.random().toString(36).slice(2, 9)}`;
}

function localDateString(date = new Date()) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

function createSeedBookings() {
  return [...rows.querySelectorAll("tr[data-status]")].map((row) => {
    const cells = row.querySelectorAll("td");
    return {
      id: makeId(),
      client: cells[0].querySelector("strong").textContent.trim(),
      email: cells[0].querySelector("small").textContent.trim(),
      service: cells[1].querySelector(".service-name").textContent.trim(),
      sector: "beauty",
      location: "Bruma Estudio · Madrid",
      staff: "Equipo Bruma",
      date: localDateString(),
      time: cells[2].querySelector("strong").textContent.trim(),
      guests: 1,
      status: row.dataset.status,
      deposit: 0,
      depositPaid: false,
      payment: "Tarjeta",
      language: "es",
      reminder: true
    };
  });
}

function loadBookings() {
  const stored = loadList("turno-bookings", null);
  if (stored === null) return createSeedBookings();
  if (!Array.isArray(stored) || stored.some((booking) => !booking || typeof booking.id !== "string" || typeof booking.client !== "string")) {
    console.error("El formato de las reservas guardadas no es válido.");
    showToast("Los datos guardados de reservas no son válidos; se mostrarán datos de ejemplo.");
    return createSeedBookings();
  }
  return stored;
}

function setTheme(theme) {
  const effectiveTheme = theme === "system"
    ? (window.matchMedia("(prefers-color-scheme: dark)").matches ? "dark" : "light")
    : theme;
  document.documentElement.dataset.theme = effectiveTheme;
  try {
    localStorage.setItem("turno-theme", theme);
  } catch (error) {
    console.error("No se pudo guardar la apariencia seleccionada.", error);
  }
  document.querySelector('meta[name="theme-color"]').content = effectiveTheme === "dark" ? "#151c18" : "#f6f7f4";
  themeOptions.forEach((option) => {
    if (option.dataset.themeChoice === "special") return;
    option.setAttribute("aria-checked", String(option.dataset.themeChoice === theme));
  });
}

function closeThemeMenu() {
  themeMenu.hidden = true;
  themeTrigger.setAttribute("aria-expanded", "false");
}

const savedTheme = loadTheme();
setTheme(["dark", "light", "system"].includes(savedTheme) ? savedTheme : "system");
window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", () => {
  if (loadTheme() === "system") setTheme("system");
});

themeTrigger.addEventListener("click", () => {
  const isExpanded = themeTrigger.getAttribute("aria-expanded") === "true";
  themeMenu.hidden = isExpanded;
  themeTrigger.setAttribute("aria-expanded", String(!isExpanded));
});

themeOptions.forEach((option) => {
  option.addEventListener("click", () => {
    const choice = option.dataset.themeChoice;
    closeThemeMenu();
    if (choice === "special") {
      showToast("El diseño especial «Burbuja» estará disponible próximamente.");
      return;
    }
    setTheme(choice);
    showToast(choice === "system" ? "Apariencia del sistema activada." : `Modo ${choice === "dark" ? "oscuro" : "claro"} activado.`);
  });
});

document.addEventListener("click", (event) => {
  if (!event.target.closest(".theme-switcher")) closeThemeMenu();
});

document.addEventListener("keydown", (event) => {
  if (event.key === "Escape" && !themeMenu.hidden) {
    closeThemeMenu();
    themeTrigger.focus();
  }
  if ((event.ctrlKey || event.metaKey) && event.key.toLocaleLowerCase() === "k") {
    event.preventDefault();
    document.querySelector("#global-search").focus();
  }
});

function normalizeText(value) {
  return value.toLocaleLowerCase("es").normalize("NFD").replace(/[\u0300-\u036f]/g, "");
}

function formatDate(dateString, options = { day: "2-digit", month: "short", year: "numeric" }) {
  return new Intl.DateTimeFormat("es-ES", options).format(new Date(`${dateString}T12:00:00`)).replace(".", "");
}

function createCell(content, className) {
  const cell = document.createElement("td");
  if (className) cell.className = className;
  cell.textContent = content;
  return cell;
}

function renderBookings() {
  rows.replaceChildren();
  const query = normalizeText(searchInputs.map((input) => input.value.trim()).find(Boolean) || "");
  const selectedStatus = statusFilter.value;
  const visible = bookings.filter((booking) => {
    const matchesText = normalizeText(`${booking.client} ${booking.email} ${booking.service} ${booking.location}`).includes(query);
    const matchesStatus = selectedStatus === "all" || booking.status === selectedStatus;
    return matchesText && matchesStatus;
  });

  visible.forEach((booking) => {
    const row = document.createElement("tr");
    row.dataset.status = booking.status;
    const customerCell = document.createElement("td");
    const customer = document.createElement("div");
    customer.className = "customer-cell";
    const identity = document.createElement("span");
    const customerName = document.createElement("strong");
    customerName.textContent = booking.client;
    const email = document.createElement("small");
    email.textContent = booking.email;
    identity.append(customerName, email);
    customer.append(identity);
    customerCell.append(customer);

    const serviceCell = document.createElement("td");
    const serviceName = document.createElement("span");
    serviceName.className = "service-name";
    serviceName.textContent = booking.service;
    const serviceNote = document.createElement("small");
    serviceNote.className = "service-note";
    serviceNote.textContent = `${sectors[booking.sector]?.name || "Servicio"} · ${booking.location}`;
    serviceCell.append(serviceName, serviceNote);

    const dateCell = document.createElement("td");
    const time = document.createElement("strong");
    time.textContent = booking.time;
    dateCell.append(time);

    const badge = document.createElement("span");
    badge.className = `badge ${booking.status === "Confirmada" ? "confirmed" : booking.status === "Cancelada" ? "cancelled" : "pending"}`;
    badge.textContent = booking.status;
    const statusCell = document.createElement("td");
    statusCell.append(badge);
    const actionButton = document.createElement("button");
    actionButton.className = "button button-outline row-more";
    actionButton.type = "button";
    actionButton.dataset.bookingId = booking.id;
    actionButton.setAttribute("aria-label", `Gestionar reserva de ${booking.client}`);
    actionButton.textContent = "Gestionar";

    row.append(customerCell, serviceCell, dateCell, createCell(`${booking.guests} ${booking.guests === 1 ? "persona" : "personas"}`), statusCell);
    const actionCell = document.createElement("td");
    actionCell.append(actionButton);
    row.append(actionCell);
    rows.append(row);
  });

  if (visible.length === 0) {
    const emptyRow = document.createElement("tr");
    emptyRow.className = "empty-row";
    const emptyCell = createCell("No hay reservas que coincidan con la búsqueda.", "");
    emptyCell.colSpan = 6;
    emptyRow.append(emptyCell);
    rows.append(emptyRow);
  }
  document.querySelector("#booking-total").textContent = String(bookings.length);
  document.querySelector("#reservation-nav-count").textContent = String(bookings.filter((booking) => booking.status !== "Cancelada").length);
  document.querySelector("#results-label").textContent = `Mostrando ${visible.length} de ${bookings.length} reservas`;
  renderClients();
  renderReports();
}

function filterReservations() {
  renderBookings();
}

searchInputs.forEach((input) => {
  input.addEventListener("input", () => {
    searchInputs.forEach((otherInput) => {
      if (otherInput !== input) otherInput.value = input.value;
    });
    filterReservations();
  });
});
statusFilter.addEventListener("change", filterReservations);

function sectorConfig(sector = currentSector) {
  return sectors[sector] || sectors.beauty;
}

function localizeOption(value, group) {
  return currentLanguage === "es" ? value : translations[currentLanguage][group]?.[value] || value;
}

function updateBookingLanguage() {
  const language = bookingForm.elements.language.value;
  currentLanguage = translations[language] ? language : "es";
  const dictionary = translations[currentLanguage];
  bookingForm.querySelectorAll("[data-i18n]").forEach((element) => {
    const text = dictionary.labels[element.dataset.i18n];
    if (text) element.textContent = text;
  });
  document.querySelector("#dialog-title").textContent = bookingForm.dataset.editId ? dictionary.labels.editBooking : dictionary.labels.newBooking;
  document.querySelector("#booking-sector").querySelectorAll("option").forEach((option) => {
    option.textContent = dictionary.sectors[option.value] || option.textContent;
  });
  [
    ["#booking-service", "services"],
    ["#booking-location", "locations"],
    ["#booking-staff", "staff"]
  ].forEach(([selector, group]) => {
    document.querySelector(selector).querySelectorAll("option").forEach((option) => {
      option.textContent = option.value ? localizeOption(option.value, group) : dictionary.labels.noService;
    });
  });
  ["status", "deposit", "payment"].forEach((name) => {
    bookingForm.elements[name].querySelectorAll("option").forEach((option) => {
      option.textContent = name === "deposit"
        ? dictionary.deposits[option.value]
        : dictionary.values[option.value] || option.textContent;
    });
  });
}

function fillOptions(select, values, selected, placeholder, localized = false) {
  select.replaceChildren();
  if (placeholder) {
    const firstOption = document.createElement("option");
    firstOption.value = "";
    firstOption.textContent = localized ? localizeOption(placeholder, "values") : placeholder;
    select.append(firstOption);
  }
  values.forEach((value) => {
    const option = document.createElement("option");
    option.value = value;
    option.textContent = localized ? localizeOption(value, select.id === "booking-service" ? "services" : select.id === "booking-location" ? "locations" : "staff") : value;
    select.append(option);
  });
  if (values.includes(selected)) select.value = selected;
}

function syncSectorControls() {
  const config = sectorConfig();
  const bookingService = document.querySelector("#booking-service");
  const bookingLocation = document.querySelector("#booking-location");
  const bookingStaff = document.querySelector("#booking-staff");
  const oldService = bookingService.value;
  const oldLocation = bookingLocation.value;
  fillOptions(bookingService, config.services, oldService, "Selecciona un servicio", true);
  fillOptions(bookingLocation, config.locations, oldLocation, "", true);
  fillOptions(bookingStaff, config.staff, bookingStaff.value, "", true);
  bookingService.selectedIndex = config.services.includes(oldService) ? config.services.indexOf(oldService) + 1 : 0;

  fillOptions(document.querySelector("#calendar-service"), config.services, config.services[0]);
  fillOptions(document.querySelector("#calendar-location"), config.locations, config.locations[0]);
  fillOptions(document.querySelector("#waitlist-service"), config.services, config.services[0]);
  document.querySelector("#business-sector").value = currentSector;
  document.querySelector("#booking-sector").value = currentSector;
  document.querySelector("#sector-description").textContent = config.description;
  renderServices();
  renderCalendar();
  updateBookingLanguage();
}

function setSector(sector) {
  currentSector = Object.hasOwn(sectors, sector) ? sector : "beauty";
  syncSectorControls();
}

document.querySelector("#business-sector").addEventListener("change", (event) => setSector(event.target.value));
document.querySelector("#booking-sector").addEventListener("change", (event) => setSector(event.target.value));
bookingForm.elements.language.addEventListener("change", updateBookingLanguage);
document.querySelector("#booking-service").addEventListener("change", renderCalendar);
document.querySelector("#booking-location").addEventListener("change", renderCalendar);
document.querySelector("#calendar-date").addEventListener("change", renderCalendar);
document.querySelector("#calendar-service").addEventListener("change", renderCalendar);
document.querySelector("#calendar-location").addEventListener("change", renderCalendar);

function countSeats(sector, service, date, time, location, excludedId) {
  return bookings.filter((booking) =>
    booking.id !== excludedId &&
    booking.status !== "Cancelada" &&
    booking.sector === sector &&
    booking.service === service &&
    booking.date === date &&
    booking.time === time &&
    booking.location === location
  ).reduce((total, booking) => total + Number(booking.guests || 1), 0);
}

function renderCalendar() {
  const date = document.querySelector("#calendar-date").value || localDateString();
  const service = document.querySelector("#calendar-service").value;
  const location = document.querySelector("#calendar-location").value;
  const config = sectorConfig();
  const slots = document.querySelector("#time-slots");
  slots.replaceChildren();
  let availableCount = 0;
  for (let minutes = 9 * 60; minutes < 18 * 60; minutes += 30) {
    const time = `${String(Math.floor(minutes / 60)).padStart(2, "0")}:${String(minutes % 60).padStart(2, "0")}`;
    const reserved = countSeats(currentSector, service, date, time, location);
    const remaining = Math.max(0, config.capacity - reserved);
    const available = remaining > 0;
    if (available) availableCount += 1;
    const button = document.createElement("button");
    button.type = "button";
    button.className = `slot-button${available ? "" : " slot-full"}`;
    button.disabled = !available;
    button.setAttribute("aria-label", `${time}, ${available ? `${remaining} plazas disponibles` : "completo"}`);
    const slotTime = document.createElement("strong");
    slotTime.textContent = time;
    const slotStatus = document.createElement("small");
    slotStatus.textContent = available ? `${remaining} plazas` : "Completo";
    button.append(slotTime, slotStatus);
    button.addEventListener("click", () => openBooking({
      sector: currentSector,
      service,
      location,
      date,
      time
    }));
    slots.append(button);
  }
  document.querySelector("#availability-summary").textContent = `${availableCount} franjas disponibles · ${location}`;
}

function openBooking(prefill = {}) {
  bookingForm.reset();
  bookingForm.dataset.editId = prefill.id || "";
  bookingForm.dataset.offeredWaiterId = prefill.offeredWaiterId || "";
  const date = prefill.date || document.querySelector("#calendar-date").value || localDateString();
  document.querySelector("#dialog-title").textContent = prefill.id ? "Modificar una reserva" : "Crear una reserva";
  setSector(prefill.sector || currentSector);
  bookingForm.elements.client.value = prefill.client || "";
  bookingForm.elements.email.value = prefill.email || "";
  bookingForm.elements.service.value = prefill.service || "";
  bookingForm.elements.location.value = prefill.location || sectorConfig().locations[0];
  bookingForm.elements.staff.value = prefill.staff || sectorConfig().staff[0];
  bookingForm.elements.date.value = date;
  bookingForm.elements.time.value = prefill.time || "16:00";
  bookingForm.elements.guests.value = prefill.guests || 1;
  bookingForm.elements.language.value = prefill.language || "es";
  bookingForm.elements.deposit.value = String(prefill.deposit || 0);
  bookingForm.elements.payment.value = prefill.payment || "Tarjeta";
  bookingForm.elements.status.value = prefill.status || "Confirmada";
  bookingForm.elements.reminder.checked = prefill.reminder !== false;
  updateBookingLanguage();
  dialog.showModal();
}

document.querySelector("#open-booking").addEventListener("click", () => openBooking());
document.querySelector("#book-from-calendar").addEventListener("click", () => openBooking({
  sector: currentSector,
  service: document.querySelector("#calendar-service").value,
  location: document.querySelector("#calendar-location").value,
  date: document.querySelector("#calendar-date").value
}));
document.querySelector(".close-dialog").addEventListener("click", () => dialog.close());
document.querySelector(".cancel-dialog").addEventListener("click", () => dialog.close());
dialog.addEventListener("click", (event) => {
  if (event.target === dialog) dialog.close();
});

function saveBookings() {
  saveList("turno-bookings", bookings);
  renderBookings();
  renderCalendar();
}

bookingForm.addEventListener("submit", (event) => {
  event.preventDefault();
  const formData = new FormData(bookingForm);
  const editId = bookingForm.dataset.editId;
  const existing = bookings.find((booking) => booking.id === editId);
  const reservation = {
    id: existing?.id || makeId(),
    client: String(formData.get("client")).trim(),
    email: String(formData.get("email")).trim(),
    sector: String(formData.get("sector")),
    service: String(formData.get("service")),
    location: String(formData.get("location")),
    staff: String(formData.get("staff")),
    date: String(formData.get("date")),
    time: String(formData.get("time")),
    guests: Math.max(1, Number(formData.get("guests"))),
    language: String(formData.get("language")),
    deposit: Number(formData.get("deposit")),
    depositPaid: existing?.depositPaid || false,
    payment: String(formData.get("payment")),
    status: String(formData.get("status")),
    reminder: formData.get("reminder") === "on"
  };
  const availableSeats = sectorConfig(reservation.sector).capacity -
    countSeats(reservation.sector, reservation.service, reservation.date, reservation.time, reservation.location, reservation.id);
  if (reservation.guests > availableSeats) {
    showToast(translations[reservation.language].messages.full(Math.max(0, availableSeats)));
    return;
  }
  if (existing) {
    bookings = bookings.map((booking) => booking.id === editId ? reservation : booking);
  } else {
    bookings.unshift(reservation);
  }
  const offeredWaiter = bookingForm.dataset.offeredWaiterId;
  if (offeredWaiter) waitlist = waitlist.filter((entry) => entry.id !== offeredWaiter);
  delete bookingForm.dataset.offeredWaiterId;
  saveBookings();
  saveList("turno-waitlist", waitlist);
  renderWaitlist();
  dialog.close();
  const messages = translations[reservation.language]?.messages || translations.es.messages;
  showToast(existing ? messages.updated : messages.created(reservation.client));
});

function openActions(booking) {
  activeBookingId = booking.id;
  document.querySelector("#actions-title").textContent = booking.client;
  document.querySelector("#action-description").textContent = `${booking.service} · ${formatDate(booking.date)} a las ${booking.time} · ${booking.guests} ${booking.guests === 1 ? "persona" : "personas"} · ${booking.status}${booking.deposit ? ` · Fianza: ${booking.deposit} € (${booking.depositPaid ? "pagada" : "pendiente"})` : ""}`;
  document.querySelector("#confirm-booking").hidden = booking.status === "Confirmada" || booking.status === "Cancelada";
  document.querySelector("#cancel-booking").hidden = booking.status === "Cancelada";
  document.querySelector("#edit-booking").hidden = booking.status === "Cancelada";
  actionsDialog.showModal();
}

rows.addEventListener("click", (event) => {
  const button = event.target.closest("[data-booking-id]");
  if (!button) return;
  const booking = bookings.find((item) => item.id === button.dataset.bookingId);
  if (booking) openActions(booking);
});

document.querySelector("#close-actions").addEventListener("click", () => actionsDialog.close());
actionsDialog.addEventListener("click", (event) => {
  if (event.target === actionsDialog) actionsDialog.close();
});
document.querySelector("#edit-booking").addEventListener("click", () => {
  const booking = bookings.find((item) => item.id === activeBookingId);
  if (!booking) return;
  actionsDialog.close();
  openBooking(booking);
});
document.querySelector("#confirm-booking").addEventListener("click", () => {
  bookings = bookings.map((booking) => booking.id === activeBookingId ? { ...booking, status: "Confirmada" } : booking);
  saveBookings();
  actionsDialog.close();
  showToast("Confirmación registrada. El envío del mensaje requiere conectar un proveedor.");
});
document.querySelector("#cancel-booking").addEventListener("click", () => {
  const cancelled = bookings.find((booking) => booking.id === activeBookingId);
  if (!cancelled) return;
  bookings = bookings.map((booking) => booking.id === activeBookingId ? { ...booking, status: "Cancelada" } : booking);
  const waitingCustomer = waitlist.find((entry) => entry.service === cancelled.service && !entry.offered);
  if (waitingCustomer) {
    waitingCustomer.offered = { date: cancelled.date, time: cancelled.time, location: cancelled.location, sector: cancelled.sector };
    saveList("turno-waitlist", waitlist);
    showToast(`Plaza liberada: ${waitingCustomer.client} está en lista de espera. La notificación es simulada.`);
  } else {
    showToast("Reserva cancelada y plaza liberada.");
  }
  saveBookings();
  renderWaitlist();
  actionsDialog.close();
});

function renderClients() {
  const container = document.querySelector("#client-list");
  const query = normalizeText(document.querySelector("#client-search").value.trim());
  const clients = new Map();
  bookings.forEach((booking) => {
    const key = normalizeText(booking.email || booking.client);
    const client = clients.get(key) || { name: booking.client, email: booking.email, count: 0, lastDate: booking.date, language: booking.language || "es" };
    client.count += 1;
    if (booking.date >= client.lastDate) client.lastDate = booking.date;
    clients.set(key, client);
  });
  const visible = [...clients.values()].filter((client) => normalizeText(`${client.name} ${client.email}`).includes(query));
  document.querySelector("#client-total").textContent = String(clients.size);
  container.replaceChildren();
  if (!visible.length) {
    const empty = document.createElement("p");
    empty.className = "empty-message";
    empty.textContent = "Todavía no hay clientes que coincidan.";
    container.append(empty);
    return;
  }
  visible.sort((a, b) => a.name.localeCompare(b.name, "es")).forEach((client) => {
    const card = document.createElement("article");
    card.className = "client-card";
    const identity = document.createElement("div");
    identity.className = "client-identity";
    const details = document.createElement("span");
    const name = document.createElement("strong");
    name.textContent = client.name;
    const email = document.createElement("small");
    email.textContent = client.email;
    details.append(name, email);
    identity.append(details);
    const summary = document.createElement("span");
    summary.className = "client-summary";
    summary.textContent = `${client.count} ${client.count === 1 ? "reserva" : "reservas"} · última ${formatDate(client.lastDate)}`;
    const button = document.createElement("button");
    button.className = "button button-outline";
    button.type = "button";
    button.textContent = "Nueva reserva";
    button.addEventListener("click", () => openBooking({ client: client.name, email: client.email, language: client.language }));
    card.append(identity, summary, button);
    container.append(card);
  });
}

document.querySelector("#client-search").addEventListener("input", renderClients);

document.querySelector("#waitlist-form").addEventListener("submit", (event) => {
  event.preventDefault();
  const formData = new FormData(event.currentTarget);
  waitlist.push({
    id: makeId(),
    client: String(formData.get("client")).trim(),
    email: String(formData.get("email")).trim(),
    service: String(formData.get("service")),
    sector: currentSector,
    date: String(formData.get("date")),
    offered: null
  });
  saveList("turno-waitlist", waitlist);
  event.currentTarget.reset();
  document.querySelector("#waitlist-date").value = localDateString();
  renderWaitlist();
  showToast("Cliente añadido a la lista de espera.");
});

function renderWaitlist() {
  const container = document.querySelector("#waitlist-list");
  container.replaceChildren();
  document.querySelector("#waitlist-total").textContent = String(waitlist.length);
  if (!waitlist.length) {
    const empty = document.createElement("p");
    empty.className = "empty-message";
    empty.textContent = "La lista está vacía. Añade clientes para ofrecerles huecos liberados.";
    container.append(empty);
    return;
  }
  waitlist.forEach((entry) => {
    const card = document.createElement("article");
    card.className = "waitlist-card";
    const details = document.createElement("div");
    const name = document.createElement("strong");
    name.textContent = entry.client;
    const info = document.createElement("small");
    info.textContent = `${entry.service} · ${entry.email}${entry.date ? ` · Preferencia: ${formatDate(entry.date)}` : ""}`;
    details.append(name, info);
    const actions = document.createElement("div");
    actions.className = "waitlist-card-actions";
    if (entry.offered) {
      const offer = document.createElement("button");
      offer.className = "button button-primary";
      offer.type = "button";
      offer.textContent = `Reservar ${entry.offered.time}`;
      offer.addEventListener("click", () => {
        openBooking({
          client: entry.client,
          email: entry.email,
          service: entry.service,
          sector: entry.offered.sector,
          location: entry.offered.location,
          date: entry.offered.date,
          time: entry.offered.time,
          offeredWaiterId: entry.id
        });
        bookingForm.dataset.editId = "";
        bookingForm.dataset.offeredWaiterId = entry.id;
      });
      actions.append(offer);
    }
    const remove = document.createElement("button");
    remove.className = "button button-outline";
    remove.type = "button";
    remove.textContent = "Quitar";
    remove.addEventListener("click", () => {
      waitlist = waitlist.filter((customer) => customer.id !== entry.id);
      saveList("turno-waitlist", waitlist);
      renderWaitlist();
    });
    actions.append(remove);
    card.append(details, actions);
    container.append(card);
  });
}

document.querySelector("#calendar-date").value = localDateString();
document.querySelector("#waitlist-date").value = localDateString();
document.querySelector("#calendar-date").min = localDateString();
document.querySelector("#waitlist-date").min = localDateString();
bookingForm.elements.date.min = localDateString();

function renderServices() {
  const config = sectorConfig();
  const container = document.querySelector("#service-list");
  container.replaceChildren();
  config.services.forEach((service, index) => {
    const card = document.createElement("article");
    card.className = "service-card";
    const name = document.createElement("strong");
    name.textContent = service;
    const detail = document.createElement("span");
    detail.textContent = `${config.locations[index % config.locations.length]} · ${config.capacity} plazas por franja`;
    card.append(name, detail);
    if (currentSector === "restaurant") {
      const menu = document.createElement("small");
      menu.textContent = "Menú digital · disponible para compartir";
      card.append(menu);
    }
    container.append(card);
  });
  const reportService = document.querySelector("#calendar-service").value;
  if (reportService) renderReports();
}

function renderReports() {
  const active = bookings.filter((booking) => booking.status !== "Cancelada");
  const cancelledCount = bookings.length - active.length;
  const deposits = active.reduce((sum, booking) => sum + (booking.depositPaid ? 0 : Number(booking.deposit || 0)), 0);
  const todayBookings = active.filter((booking) => booking.date === localDateString() && booking.sector === currentSector);
  const todaySeats = todayBookings.reduce((sum, booking) => sum + Number(booking.guests || 1), 0);
  const dailyCapacity = sectorConfig().capacity * 18;
  document.querySelector("#report-bookings").textContent = String(active.length);
  document.querySelector("#report-occupancy").textContent = `${Math.min(100, Math.round(todaySeats / dailyCapacity * 100))}%`;
  document.querySelector("#report-deposits").textContent = `${deposits.toLocaleString("es-ES")} €`;
  document.querySelector("#report-cancellations").textContent = String(cancelledCount);

  const counts = new Map();
  active.forEach((booking) => {
    if (booking.sector === currentSector) counts.set(booking.service, (counts.get(booking.service) || 0) + 1);
  });
  const chart = document.querySelector("#report-bars");
  chart.replaceChildren();
  const maxCount = Math.max(1, ...counts.values());
  [...counts.entries()].sort((a, b) => b[1] - a[1]).forEach(([service, count]) => {
    const line = document.createElement("div");
    line.className = "report-bar-row";
    const label = document.createElement("span");
    label.textContent = service;
    const track = document.createElement("span");
    track.className = "report-bar-track";
    const fill = document.createElement("i");
    fill.style.width = `${Math.max(8, count / maxCount * 100)}%`;
    track.append(fill);
    const value = document.createElement("strong");
    value.textContent = String(count);
    line.append(label, track, value);
    chart.append(line);
  });
}

document.querySelector("#export-button").addEventListener("click", () => {
  const visibleRows = [...rows.querySelectorAll("tr[data-status]")];
  const values = [["Cliente", "Correo", "Sector", "Servicio", "Ubicación", "Fecha", "Hora", "Personas", "Estado", "Fianza", "Pago", "Idioma"]];
  visibleRows.forEach((row) => {
    const booking = bookings.find((item) => item.id === row.querySelector("[data-booking-id]").dataset.bookingId);
    if (booking) values.push([booking.client, booking.email, sectors[booking.sector]?.name || booking.sector, booking.service, booking.location, booking.date, booking.time, String(booking.guests), booking.status, `${booking.deposit} €`, booking.payment, booking.language]);
  });
  downloadCsv(values, "reservas-turno.csv");
});

document.querySelector("#export-report").addEventListener("click", () => {
  const values = [["Métrica", "Valor"], ["Reservas activas", document.querySelector("#report-bookings").textContent], ["Ocupación", document.querySelector("#report-occupancy").textContent], ["Fianzas pendientes", document.querySelector("#report-deposits").textContent], ["Cancelaciones", document.querySelector("#report-cancellations").textContent]];
  downloadCsv(values, "informe-turno.csv");
});

document.querySelector("#show-clients").addEventListener("click", () => {
  document.querySelector("#clientes").scrollIntoView();
});

document.querySelector("#show-all-reservations").addEventListener("click", () => {
  searchInputs.forEach((input) => { input.value = ""; });
  statusFilter.value = "all";
  renderBookings();
  document.querySelector("#reservas").scrollIntoView();
});

function downloadCsv(values, filename) {
  const csv = values.map((line) => line.map((value) => `"${String(value).replaceAll('"', '""')}"`).join(",")).join("\r\n");
  const url = URL.createObjectURL(new Blob(["\uFEFF", csv], { type: "text/csv;charset=utf-8" }));
  const link = document.createElement("a");
  link.href = url;
  link.download = filename;
  link.click();
  window.setTimeout(() => URL.revokeObjectURL(url), 1000);
  showToast("El archivo CSV se ha descargado.");
}

document.querySelectorAll(".main-nav .nav-link").forEach((link) => {
  link.addEventListener("click", () => {
    document.querySelectorAll(".main-nav .nav-link").forEach((item) => item.classList.remove("active"));
    link.classList.add("active");
  });
});

setSector(currentSector);
renderBookings();
renderWaitlist();
