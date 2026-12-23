const BASE_URL = "https://systemsft.com/CERTIFICADOS%20ISEM/";
const PHOTO_BASE_URL = "FOTOGRAFIAS/";
const PHOTO_EXTENSIONS = ["jpg", "jpeg", "png", "webp", "JPG", "JPEG", "PNG"];
const MESES_CORTOS = ["ene", "feb", "mar", "abr", "may", "jun", "jul", "ago", "sep", "oct", "nov", "dic"];

const MATRIX_COLUMN_LABELS = {
  nombre: "Trabajador", emo: "EMO", induccionGeneral: "Inducción General",
  lototo: "LOTOTO", altura: "Altura", ec: "E. Confin.", caliente: "Caliente",
  izaje: "Izaje", tecles: "Tecles", polipastos: "Polipastos", induccionMinera: "Inducción Minera"
};

const STATUS_FILTER_LABELS = {
  VIGENTE: "Vigente (✓)", POR_VENCER: "Por vencer (!)", VENCIDO: "Vencido (✕)", SIN_REGISTRO: "Sin registro (-)"
};

let rawRecords = [], personalMap = {}, emoMap = {}, workersList = [], currentFilteredWorkers = [];
let catalogFamilies = new Map(), selectedWorkerDni = null, detailVisibleRecords = [], currentModalIndex = -1;
const resolvedPhotoCache = {};
let matrixSort = { col: "nombre", dir: "asc" }, matrixColFilters = {}, activePopoverCol = null;
let industryLoaded = false, industryLoadingPromise = null, industryRecords = [], currentFilteredIndustry = [];

const directoryView = document.getElementById("directoryView");
const workerDetailView = document.getElementById("workerDetailView");
const searchInput = document.getElementById("searchInput");
const unidad2Filter = document.getElementById("unidad2Filter");
const courseCatalogFilter = document.getElementById("courseCatalogFilter");
const workerStatusFilter = document.getElementById("workerStatusFilter");
const switchActiveWorkers = document.getElementById("switchActiveWorkers");
const switchDetailLatestOnly = document.getElementById("switchDetailLatestOnly");
const detailCourseSearchInput = document.getElementById("detailCourseSearchInput");
const btnClearDetailSearch = document.getElementById("btnClearDetailSearch");
const btnClear = document.getElementById("btnClear");
const workersTableBody = document.getElementById("workersTableBody");
const columnPopoverMenu = document.getElementById("columnPopoverMenu");

function applySidebarState(isCollapsed) {
  const shell = document.getElementById("appShell");
  const icon = document.getElementById("sidebarToggleIcon");
  const btn = document.getElementById("btnToggleSidebar");
  shell.classList.toggle("sidebar-collapsed", isCollapsed);
  if (icon) icon.className = isCollapsed ? "bi bi-layout-sidebar" : "bi bi-layout-sidebar-inset";
  if (btn) btn.title = isCollapsed ? "Expandir menú lateral" : "Ocultar / contraer menú lateral";
}

function toggleSidebar() {
  const shell = document.getElementById("appShell");
  const nextState = !shell.classList.contains("sidebar-collapsed");
  applySidebarState(nextState);
  try { localStorage.setItem("mys_sidebar_collapsed", nextState ? "1" : "0"); } catch (e) {}
}

(function restoreSidebarPreference() {
  try { if (localStorage.getItem("mys_sidebar_collapsed") === "1") applySidebarState(true); } catch (e) {}
})();

function switchModule(moduleName) {
  const modIsem = document.getElementById("moduleIsem");
  const modInd  = document.getElementById("moduleIndustry");
  const btnIsem = document.getElementById("navBtnIsem");
  const btnInd  = document.getElementById("navBtnIndustry");
  closeColumnMenu();

  if (moduleName === "industry") {
    modIsem.classList.add("d-none"); modInd.classList.remove("d-none");
    btnIsem.classList.remove("active"); btnInd.classList.add("active");
    if (!industryLoaded) loadIndustryData(false);
  } else {
    modInd.classList.add("d-none"); modIsem.classList.remove("d-none");
    btnInd.classList.remove("active"); btnIsem.classList.add("active");
  }
}

function showModalSafe(modalId, fallbackUrl) {
  const el = document.getElementById(modalId);
  if (window.bootstrap && window.bootstrap.Modal) window.bootstrap.Modal.getOrCreateInstance(el).show();
  else if (fallbackUrl) window.open(fallbackUrl, "_blank");
}

function normalizeText(str) {
  return (str || "").toString().normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
}

function formatTitleCase(str) {
  if (!str) return "";
  return str.toLowerCase().split(" ").filter(Boolean).map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(" ");
}

function formatMatrixDate(fechaStr, fullYear = false) {
  if (!fechaStr || fechaStr === "-") return "";
  const parts = fechaStr.split("-");
  if (parts.length !== 3) return fechaStr;
  const dd = parts[0].padStart(2, "0");
  const mes = MESES_CORTOS[Number(parts[1]) - 1] || parts[1];
  const yy = fullYear ? parts[2] : parts[2].slice(-2);
  return `${dd}-${mes}-${yy}`;
}

function getCourseFamily(courseName) {
  return normalizeText(courseName).replace(/\s*-\s*revalidacion/g, "").replace(/\s+revalidacion/g, "").replace(/\s+/g, " ").trim();
}

function getCleanCatalogLabel(courseName) {
  return (courseName || "").replace(/\s*-\s*REVALIDACI[ÓO]N/gi, "").replace(/\s+REVALIDACI[ÓO]N/gi, "").replace(/\s+/g, " ").trim();
}

function parseFechaToTimestamp(fechaStr) {
  if (!fechaStr) return 0;
  const parts = fechaStr.split("-");
  if (parts.length === 3) return new Date(Number(parts[2]), Number(parts[1]) - 1, Number(parts[0])).getTime();
  if (/^\d{4}$/.test(fechaStr)) return new Date(Number(fechaStr), 11, 31).getTime();
  return 0;
}

function getMesesVigenciaPorCurso(courseName) {
  const nombreNorm = normalizeText(courseName);
  if (nombreNorm.includes("aislamiento") || nombreNorm.includes("lototo") || nombreNorm.includes("bloqueo")) return 12;
  if (nombreNorm.includes("induccion general") || nombreNorm.includes("seguridad y salud en el trabajo") ||
      nombreNorm.includes("caliente") || nombreNorm.includes("confinado") || nombreNorm.includes("altura") ||
      nombreNorm.includes("carga") || nombreNorm.includes("izaje")) return 24;
  return 12;
}

function resolverVencimientoIsem(record) {
  const meses = getMesesVigenciaPorCurso(record.t);
  if (!record.f) return { m: meses, v: "-", vi: "" };
  const parts = record.f.split("-");
  if (parts.length !== 3) return { m: meses, v: "-", vi: "" };
  const fechaVenc = new Date(Number(parts[2]), Number(parts[1]) - 1 + meses, Number(parts[0]));
  const yyyy = fechaVenc.getFullYear();
  const mm = String(fechaVenc.getMonth() + 1).padStart(2, "0");
  const dd = String(fechaVenc.getDate()).padStart(2, "0");
  return { m: meses, v: `${dd}-${mm}-${yyyy}`, vi: `${yyyy}-${mm}-${dd}` };
}

function calcularEstado(vencIso) {
  if (!vencIso) return { code: "SIN_FECHA", label: "Sin fecha", badgeClass: "bg-secondary-subtle text-secondary", dias: null };
  const hoy = new Date(); hoy.setHours(0, 0, 0, 0);
  const [y, m, d] = vencIso.split("-").map(Number);
  const diffDias = Math.round((new Date(y, m - 1, d) - hoy) / (1000 * 60 * 60 * 24));

  if (diffDias < 0) return { code: "VENCIDO", label: `Vencido (${Math.abs(diffDias)}d)`, badgeClass: "bg-danger-subtle text-danger border border-danger-subtle", dias: diffDias };
  if (diffDias <= 30) return { code: "POR_VENCER", label: diffDias === 0 ? "Vence hoy" : `Vence en ${diffDias}d`, badgeClass: "bg-warning-subtle text-warning-emphasis border border-warning-subtle", dias: diffDias };
  return { code: "VIGENTE", label: `Vigente (${diffDias}d)`, badgeClass: "bg-success-subtle text-success border border-success-subtle", dias: diffDias };
}

function getWorkerColStateCode(worker, colKey) {
  if (colKey === "emo") return (!worker.emo || !worker.emo.venc) ? "SIN_REGISTRO" : (worker.emo._estado ? worker.emo._estado.code : "SIN_REGISTRO");
  const c = worker.matrixCols[colKey];
  return (!c || !c._estado) ? "SIN_REGISTRO" : c._estado.code;
}

function getWorkerColTimestamp(worker, colKey) {
  if (colKey === "emo") {
    if (!worker.emo || !worker.emo.vencIso) return null;
    const [y, m, d] = worker.emo.vencIso.split("-").map(Number);
    return new Date(y, m - 1, d).getTime();
  }
  const c = worker.matrixCols[colKey];
  if (!c) return null;
  if (c.vi) { const [y, m, d] = c.vi.split("-").map(Number); return new Date(y, m - 1, d).getTime(); }
  return c._ts || null;
}

function toggleColumnMenu(event, colKey) {
  event.stopPropagation();
  if (activePopoverCol === colKey && !columnPopoverMenu.classList.contains("d-none")) { closeColumnMenu(); return; }
  activePopoverCol = colKey;
  const rect = event.currentTarget.getBoundingClientRect();
  let html = `<div class="col-popover-header">Ordenar • ${MATRIX_COLUMN_LABELS[colKey]}</div>`;

  if (colKey === "nombre") {
    html += `
      <button type="button" class="col-popover-item ${matrixSort.col === "nombre" && matrixSort.dir === "asc" ? "active" : ""}" onclick="applyColumnSort('nombre', 'asc')"><i class="bi bi-sort-alpha-down text-success"></i><span>Ordenar: A → Z</span></button>
      <button type="button" class="col-popover-item ${matrixSort.col === "nombre" && matrixSort.dir === "desc" ? "active" : ""}" onclick="applyColumnSort('nombre', 'desc')"><i class="bi bi-sort-alpha-up text-success"></i><span>Ordenar: Z → A</span></button>`;
  } else {
    const cur = matrixColFilters[colKey] || "";
    html += `
      <button type="button" class="col-popover-item ${matrixSort.col === colKey && matrixSort.dir === "asc" ? "active" : ""}" onclick="applyColumnSort('${colKey}', 'asc')"><i class="bi bi-arrow-up text-success"></i><span>Ordenar: Próximos a vencer</span></button>
      <button type="button" class="col-popover-item ${matrixSort.col === colKey && matrixSort.dir === "desc" ? "active" : ""}" onclick="applyColumnSort('${colKey}', 'desc')"><i class="bi bi-arrow-down text-success"></i><span>Ordenar: Más vigentes / lejanos</span></button>
      <hr class="my-1 opacity-25"><div class="col-popover-header">Filtrar por Estado</div>
      ${["", "VIGENTE", "POR_VENCER", "VENCIDO", "SIN_REGISTRO"].map(code => `
        <button type="button" class="col-popover-item ${cur === code ? "active" : ""}" onclick="applyColumnFilter('${colKey}', '${code}')">
          <span class="col-check-box">${cur === code ? '<i class="bi bi-check"></i>' : ""}</span>
          <span>${code === "" ? "Todos" : STATUS_FILTER_LABELS[code]}</span>
        </button>`).join("")}`;
  }

  columnPopoverMenu.innerHTML = html;
  columnPopoverMenu.classList.remove("d-none");
  let left = Math.min(Math.max(12, rect.left), window.innerWidth - 257);
  let top = rect.bottom + 6;
  if (top + (columnPopoverMenu.offsetHeight || 290) > window.innerHeight - 12) top = Math.max(12, rect.top - (columnPopoverMenu.offsetHeight || 290) - 6);
  columnPopoverMenu.style.left = `${left}px`;
  columnPopoverMenu.style.top = `${top}px`;
}

function closeColumnMenu() { activePopoverCol = null; columnPopoverMenu.classList.add("d-none"); }
function applyColumnSort(colKey, dir) { matrixSort = { col: colKey, dir }; closeColumnMenu(); renderWorkersDirectory(); }
function applyColumnFilter(colKey, statusCode) { if (!statusCode) delete matrixColFilters[colKey]; else matrixColFilters[colKey] = statusCode; closeColumnMenu(); renderWorkersDirectory(); }

function updateMatrixHeaderIndicators() {
  Object.keys(MATRIX_COLUMN_LABELS).forEach(colKey => {
    const btn = document.getElementById(`thBtn_${colKey}`);
    const badge = document.getElementById(`thBadge_${colKey}`);
    if (!btn || !badge) return;
    const isSorted = matrixSort.col === colKey;
    const hasFilter = Boolean(matrixColFilters[colKey]);
    btn.classList.toggle("has-active-col", (isSorted && colKey !== "nombre") || hasFilter);
    let iconHtml = isSorted ? (matrixSort.dir === "asc" ? `<i class="bi bi-arrow-up"></i> ` : `<i class="bi bi-arrow-down"></i> `) : "";
    if (colKey !== "nombre") iconHtml += hasFilter ? `<i class="bi bi-funnel-fill"></i>` : `<i class="bi bi-funnel"></i>`;
    badge.innerHTML = iconHtml;
  });
}

function renderActiveFilterPills() {
  const container = document.getElementById("activeFilterPillsContainer");
  const pills = [];
  if (searchInput.value.trim()) pills.push({ label: `Búsqueda: "${searchInput.value.trim()}"`, clear: () => { searchInput.value = ""; } });
  if (unidad2Filter.value) pills.push({ label: `Unidad 2: ${unidad2Filter.options[unidad2Filter.selectedIndex]?.text}`, clear: () => { unidad2Filter.value = ""; } });
  if (courseCatalogFilter.value) pills.push({ label: `Curso: ${courseCatalogFilter.options[courseCatalogFilter.selectedIndex]?.text}`, clear: () => { courseCatalogFilter.value = ""; } });
  if (workerStatusFilter.value) pills.push({ label: `Situación: ${workerStatusFilter.options[workerStatusFilter.selectedIndex]?.text}`, clear: () => { workerStatusFilter.value = ""; } });
  if (switchActiveWorkers.checked) pills.push({ label: "Solo Vigencia = SI", clear: () => { switchActiveWorkers.checked = false; } });
  Object.entries(matrixColFilters).forEach(([colKey, stCode]) => pills.push({ label: `${MATRIX_COLUMN_LABELS[colKey]}: ${STATUS_FILTER_LABELS[stCode]}`, clear: () => { delete matrixColFilters[colKey]; } }));

  if (pills.length === 0) {
    container.innerHTML = `<span class="text-muted small">Sin filtros activos (mostrando todo el personal)</span>`;
    return;
  }
  container.innerHTML = pills.map((p, idx) => `<span class="active-filter-pill"><span>${p.label}</span><button type="button" onclick="removeFilterPill(${idx})">×</button></span>`).join("");
  window._currentPillClearHandlers = pills.map(p => p.clear);
}

function removeFilterPill(idx) { if (window._currentPillClearHandlers?.[idx]) { window._currentPillClearHandlers[idx](); renderWorkersDirectory(); } }

function buildWorkersAndCatalog() {
  catalogFamilies.clear();
  rawRecords.forEach(r => {
    if (!catalogFamilies.has(r._family)) catalogFamilies.set(r._family, { family: r._family, label: getCleanCatalogLabel(r.t), months: r.m });
  });

  courseCatalogFilter.innerHTML = `<option value="">Todas las capacitaciones</option>`;
  Array.from(catalogFamilies.values()).sort((a, b) => a.label.localeCompare(b.label)).forEach(item => {
    const opt = document.createElement("option"); opt.value = item.family; opt.textContent = item.label; courseCatalogFilter.appendChild(opt);
  });

  const latestMap = new Map();
  rawRecords.forEach(r => {
    const key = `${r.d}|${r._family}`;
    if (!latestMap.has(key) || r._ts >= latestMap.get(key)._ts) latestMap.set(key, r);
  });

  const byDni = new Map();
  Array.from(latestMap.values()).forEach(r => {
    if (!byDni.has(r.d)) byDni.set(r.d, { dni: r.d, nombre: r.n, latestCourses: [], allCourses: [] });
    byDni.get(r.d).latestCourses.push(r);
  });
  rawRecords.forEach(r => { if (byDni.has(r.d)) byDni.get(r.d).allCourses.push(r); });

  const getCourse = (courses, kws) => courses.find(c => kws.some(kw => c._family.includes(kw))) || null;

  workersList = Array.from(byDni.values()).map(w => {
    const p = personalMap[w.dni] || {};
    const rawEmo = emoMap[w.dni] || null;
    const emoInfo = rawEmo ? { ...rawEmo, _estado: calcularEstado(rawEmo.vencIso) } : null;
    const completedFamilies = new Set(w.latestCourses.map(c => c._family));
    const missingCourses = [];
    catalogFamilies.forEach((catItem, famKey) => { if (!completedFamilies.has(famKey)) missingCourses.push(catItem); });
    missingCourses.sort((a, b) => a.label.localeCompare(b.label));

    return {
      ...w, emo: emoInfo,
      unidad2: (p.unidad2 || p.UNIDAD2 || p.Unidad2 || p.unidad_2 || "").toString().trim().toUpperCase(),
      cargo: p.cargo || "", especialidad: p.especialidad || "", linea: p.linea || "",
      ot: p.ot || "", celular: p.celular || "", sangre: p.sangre || "", vigencia: p.vigencia || "",
      vigentesCount: w.latestCourses.filter(c => c._estado.code === "VIGENTE").length,
      porVencerCount: w.latestCourses.filter(c => c._estado.code === "POR_VENCER").length,
      vencidosCount: w.latestCourses.filter(c => c._estado.code === "VENCIDO").length,
      missingCourses,
      matrixCols: {
        induccionGeneral: getCourse(w.latestCourses, ["induccion general", "seguridad y salud en el trabajo"]),
        lototo: getCourse(w.latestCourses, ["aislamiento", "lototo", "bloqueo"]),
        altura: getCourse(w.latestCourses, ["altura"]),
        ec: getCourse(w.latestCourses, ["confinado"]),
        caliente: getCourse(w.latestCourses, ["caliente"]),
        izaje: getCourse(w.latestCourses, ["izaje", "carga"]),
        tecles: getCourse(w.latestCourses, ["tecle"]),
        polipastos: getCourse(w.latestCourses, ["polipasto"]),
        induccionMinera: getCourse(w.latestCourses, ["induccion minera", "minera"])
      }
    };
  }).sort((a, b) => a.nombre.localeCompare(b.nombre));

  unidad2Filter.innerHTML = `<option value="">Todas las unidades</option>`;
  [...new Set(workersList.map(w => w.unidad2).filter(Boolean))].sort().forEach(u => {
    const opt = document.createElement("option"); opt.value = u; opt.textContent = u; unidad2Filter.appendChild(opt);
  });
  if (workersList.some(w => !w.unidad2)) {
    const optSin = document.createElement("option"); optSin.value = "__SIN_UNIDAD2__"; optSin.textContent = "SIN UNIDAD 2"; unidad2Filter.appendChild(optSin);
  }

  document.getElementById("catalogInfoNote").textContent = `Catálogo ISEM: ${catalogFamilies.size} capacitaciones • Base EMO cargada: ${Object.keys(emoMap).length} trabajadores.`;
}

function filtrarPorTarjeta(filtro) { workerStatusFilter.value = filtro; renderWorkersDirectory(); }

function renderWorkersDirectory() {
  const query = normalizeText(searchInput.value.trim());
  const selectedUnidad2 = unidad2Filter.value;
  const selectedCourseFamily = courseCatalogFilter.value;
  const statusMode = workerStatusFilter.value;
  const onlyActiveTareo = switchActiveWorkers.checked;

  const filtered = workersList.filter(w => {
    if (onlyActiveTareo && w.vigencia !== "SI") return false;
    if (selectedUnidad2) {
      if (selectedUnidad2 === "__SIN_UNIDAD2__" && w.unidad2) return false;
      if (selectedUnidad2 !== "__SIN_UNIDAD2__" && w.unidad2 !== selectedUnidad2) return false;
    }
    if (selectedCourseFamily) {
      const match = w.latestCourses.find(c => c._family === selectedCourseFamily);
      if (!match) return false;
      if (statusMode === "ALL_VIGENTE" && match._estado.code !== "VIGENTE") return false;
      if (statusMode === "HAS_POR_VENCER" && match._estado.code !== "POR_VENCER") return false;
      if (statusMode === "HAS_VENCIDO" && match._estado.code !== "VENCIDO") return false;
    } else {
      if (statusMode === "ALL_VIGENTE" && (w.vencidosCount > 0 || w.porVencerCount > 0)) return false;
      if (statusMode === "HAS_POR_VENCER" && w.porVencerCount === 0) return false;
      if (statusMode === "HAS_VENCIDO" && w.vencidosCount === 0) return false;
      if (statusMode === "HAS_EMO_VENCIDO" && (!w.emo || (w.emo._estado.code !== "VENCIDO" && w.emo._estado.code !== "POR_VENCER"))) return false;
      if (statusMode === "HAS_MISSING" && w.missingCourses.length === 0) return false;
    }
    for (const [colKey, req] of Object.entries(matrixColFilters)) {
      if (getWorkerColStateCode(w, colKey) !== req) return false;
    }
    if (!query) return true;
    return w.dni.includes(query) || normalizeText(w.nombre).includes(query) || normalizeText(w.cargo).includes(query) || normalizeText(w.unidad2).includes(query);
  });

  filtered.sort((a, b) => {
    if (matrixSort.col === "nombre") return matrixSort.dir === "asc" ? a.nombre.localeCompare(b.nombre) : b.nombre.localeCompare(a.nombre);
    const tsA = getWorkerColTimestamp(a, matrixSort.col), tsB = getWorkerColTimestamp(b, matrixSort.col);
    if (tsA === null && tsB === null) return a.nombre.localeCompare(b.nombre);
    if (tsA === null) return 1;
    if (tsB === null) return -1;
    return tsA === tsB ? a.nombre.localeCompare(b.nombre) : (matrixSort.dir === "asc" ? tsA - tsB : tsB - tsA);
  });

  currentFilteredWorkers = filtered;
  updateMatrixHeaderIndicators();
  renderActiveFilterPills();

  let totalCerts = 0, totalVig = 0, totalPorV = 0, totalVenc = 0;
  filtered.forEach(w => { totalCerts += w.latestCourses.length; totalVig += w.vigentesCount; totalPorV += w.porVencerCount; totalVenc += w.vencidosCount; });
  document.getElementById("statWorkers").textContent = filtered.length.toLocaleString("es-PE");
  document.getElementById("statTotal").textContent = `${totalCerts.toLocaleString("es-PE")} certificados activos`;
  document.getElementById("statVigentes").textContent = totalVig.toLocaleString("es-PE");
  document.getElementById("statPorVencer").textContent = totalPorV.toLocaleString("es-PE");
  document.getElementById("statVencidos").textContent = totalVenc.toLocaleString("es-PE");
  document.getElementById("statFilteredWorkers").textContent = filtered.length.toLocaleString("es-PE");

  // Actualizar Gráficos 1, 3 y 5 al inicio
  if (typeof renderDashboardCharts === "function") renderDashboardCharts(filtered);

  if (filtered.length === 0) {
    workersTableBody.innerHTML = `<tr><td colspan="12" class="text-center py-5 text-muted"><i class="bi bi-person-x fs-3 d-block mb-2"></i>No se encontraron trabajadores con los filtros seleccionados.</td></tr>`;
    return;
  }

  const dotHtml = (est) => !est ? "" : est.code === "VIGENTE" ? `<span class="matrix-status-dot matrix-dot-vigente" title="${est.label}"><i class="bi bi-check-lg"></i></span>` : est.code === "POR_VENCER" ? `<span class="matrix-status-dot matrix-dot-porvencer" title="${est.label}"><i class="bi bi-exclamation-lg"></i></span>` : est.code === "VENCIDO" ? `<span class="matrix-status-dot matrix-dot-vencido" title="${est.label}"><i class="bi bi-x-lg"></i></span>` : "";
  const cellCourse = (c) => !c ? `<td class="text-center text-muted">-</td>` : `<td class="text-center matrix-cell-date">${formatMatrixDate(c.v || c.f)}${dotHtml(c._estado)}</td>`;

  workersTableBody.innerHTML = filtered.map(w => {
    const c = w.matrixCols;
    const emoTd = (!w.emo || !w.emo.venc) ? `<td class="text-center text-muted">-</td>` : `<td class="text-center matrix-cell-date">${w.emo.venc}${dotHtml(w.emo._estado)}</td>`;
    return `
      <tr class="worker-row" onclick="abrirPerfilTrabajador('${w.dni}')" title="DNI: ${w.dni}${w.unidad2 ? " • " + w.unidad2 : ""}">
        <td class="ps-3 fw-medium text-dark text-nowrap">${formatTitleCase(w.nombre)}</td>
        ${emoTd}${cellCourse(c.induccionGeneral)}${cellCourse(c.lototo)}${cellCourse(c.altura)}${cellCourse(c.ec)}${cellCourse(c.caliente)}${cellCourse(c.izaje)}${cellCourse(c.tecles)}${cellCourse(c.polipastos)}${cellCourse(c.induccionMinera)}
        <td class="text-center pe-3"><button type="button" class="btn btn-outline-success btn-sm py-0 px-2" onclick="event.stopPropagation(); generarConstanciaImagen('${w.dni}')"><i class="bi bi-card-image"></i></button></td>
      </tr>`;
  }).join("");
}

function descargarReporteExcelIsem() {
  if (typeof XLSX === "undefined" || !currentFilteredWorkers.length) return;
  const fmt = (c) => !c ? "-" : `${formatMatrixDate(c.v || c.f, true)}${c._estado?.code === "VENCIDO" ? " (VENCIDO)" : c._estado?.code === "POR_VENCER" ? " (POR VENCER)" : ""}`;
  const rows = currentFilteredWorkers.map((w, i) => ({
    "N°": i + 1, "DNI": w.dni, "APELLIDOS Y NOMBRES": w.nombre, "UNIDAD 2": w.unidad2 || "SIN UNIDAD2",
    "CARGO": w.cargo || "-", "VIGENCIA TAREO": w.vigencia || "-", "EMO VENCIMIENTO": w.emo ? w.emo.venc : "-",
    "INDUCCIÓN GENERAL": fmt(w.matrixCols.induccionGeneral), "LOTOTO": fmt(w.matrixCols.lototo),
    "ALTURA": fmt(w.matrixCols.altura), "ESPACIOS CONFINADOS": fmt(w.matrixCols.ec),
    "TRABAJOS EN CALIENTE": fmt(w.matrixCols.caliente), "IZAJE": fmt(w.matrixCols.izaje),
    "TECLES": fmt(w.matrixCols.tecles), "POLIPASTOS": fmt(w.matrixCols.polipastos),
    "INDUCCIÓN MINERA": fmt(w.matrixCols.induccionMinera), "VIGENTES": w.vigentesCount,
    "POR VENCER": w.porVencerCount, "VENCIDOS": w.vencidosCount
  }));
  const wb = XLSX.utils.book_new();
  XLSX.utils.book_append_sheet(wb, XLSX.utils.json_to_sheet(rows), "Matriz_Capacitaciones");
  const hoy = new Date();
  XLSX.writeFile(wb, `Reporte_Capacitaciones_MYS_${hoy.getFullYear()}${String(hoy.getMonth() + 1).padStart(2, "0")}${String(hoy.getDate()).padStart(2, "0")}.xlsx`);
}

async function init() {
  try {
    const [resIsem, resEmo] = await Promise.all([
      fetch(`datos_protegidos.php?v=${Date.now()}`, { credentials: "same-origin" }),
      fetch(`emo_data.php?v=${Date.now()}`, { credentials: "same-origin" }).catch(() => null)
    ]);
    if (resIsem.status === 403 || resIsem.status === 401) { window.location.href = "login.php"; return; }
    const data = await resIsem.json();
    if (resEmo && resEmo.ok) emoMap = (await resEmo.json()).emo_map || {};

    personalMap = data.personal_map || {};
    rawRecords = (data.registros || []).map(r => {
      const v = resolverVencimientoIsem(r);
      return { ...r, m: v.m, v: v.v, vi: v.vi, _estado: calcularEstado(v.vi), _family: getCourseFamily(r.t), _ts: parseFechaToTimestamp(r.f) };
    });

    document.getElementById("badgeUpdate").innerHTML = `<i class="bi bi-clock-history me-1"></i>Actualizado: ${data.actualizado || "OK"}`;
    buildWorkersAndCatalog();
    renderWorkersDirectory();
  } catch (err) {
    workersTableBody.innerHTML = `<tr><td colspan="12" class="text-center py-4 text-danger">Error: ${err.message}</td></tr>`;
  }
}

document.addEventListener("click", () => closeColumnMenu());
window.addEventListener("scroll", () => closeColumnMenu(), true);
document.getElementById("btnPrevPdf").addEventListener("click", () => openPdfModal(currentModalIndex - 1));
document.getElementById("btnNextPdf").addEventListener("click", () => openPdfModal(currentModalIndex + 1));

searchInput.addEventListener("input", renderWorkersDirectory);
unidad2Filter.addEventListener("change", renderWorkersDirectory);
courseCatalogFilter.addEventListener("change", renderWorkersDirectory);
workerStatusFilter.addEventListener("change", renderWorkersDirectory);
switchActiveWorkers.addEventListener("change", renderWorkersDirectory);
switchDetailLatestOnly.addEventListener("change", renderWorkerDetailCourses);
detailCourseSearchInput.addEventListener("input", () => {
  renderWorkerDetailCourses();
  const w = workersList.find(x => x.dni === selectedWorkerDni);
  if (w) { renderWorkerIndustryCourses(w); renderWorkerMissingCourses(w); }
});
btnClearDetailSearch.addEventListener("click", () => {
  detailCourseSearchInput.value = "";
  renderWorkerDetailCourses();
  const w = workersList.find(x => x.dni === selectedWorkerDni);
  if (w) { renderWorkerIndustryCourses(w); renderWorkerMissingCourses(w); }
});
btnClear.addEventListener("click", () => {
  searchInput.value = ""; unidad2Filter.value = ""; courseCatalogFilter.value = ""; workerStatusFilter.value = "";
  switchActiveWorkers.checked = false; matrixColFilters = {}; matrixSort = { col: "nombre", dir: "asc" };
  closeColumnMenu(); renderWorkersDirectory();
});

document.getElementById("indSearchInput").addEventListener("input", renderIndustryTable);
document.getElementById("indCourseFilter").addEventListener("change", renderIndustryTable);
document.getElementById("indCompanyFilter").addEventListener("change", renderIndustryTable);
document.getElementById("indStatusFilter").addEventListener("change", renderIndustryTable);
document.getElementById("indOnlyActiveSwitch").addEventListener("change", renderIndustryTable);
document.getElementById("indBtnClear").addEventListener("click", () => {
  document.getElementById("indSearchInput").value = ""; document.getElementById("indCourseFilter").value = "";
  document.getElementById("indCompanyFilter").value = ""; document.getElementById("indStatusFilter").value = "";
  document.getElementById("indOnlyActiveSwitch").checked = false; renderIndustryTable();
});

document.getElementById("manualXlsxInput").addEventListener("change", async (e) => {
  const file = e.target.files[0]; if (!file) return;
  const formData = new FormData(); formData.append("excel_file", file);
  const btnSync = document.getElementById("btnSyncSharePoint");
  btnSync.disabled = true; btnSync.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>Procesando Excel...`;
  try {
    const res = await fetch("sync_sharepoint.php", { method: "POST", body: formData, credentials: "same-origin" });
    const data = await res.json();
    if (!res.ok || data.error) throw new Error(data.error || "Error al procesar Excel");
    industryRecords = (data.registros || []).map(r => ({ ...r, _estado: calcularEstado(r.vi) }));
    industryLoaded = true;
    document.getElementById("indSyncStatus").textContent = `Actualizado: ${data.actualizado} (${data.fuente}) • ${industryRecords.length} registros`;
    document.getElementById("indWarningBox").classList.add("d-none");
    populateIndustryFilters(industryRecords); renderIndustryTable();
  } catch (err) { alert("Error: " + err.message); }
  finally { btnSync.disabled = false; btnSync.innerHTML = `<i class="bi bi-arrow-repeat me-1"></i>Sincronizar ahora`; e.target.value = ""; }
});

init();