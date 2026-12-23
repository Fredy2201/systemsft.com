async function loadIndustryData(forceSync = false, silent = false) {
  if (industryLoadingPromise && !forceSync) return industryLoadingPromise;

  const btnSync = document.getElementById("btnSyncSharePoint");
  const statusEl = document.getElementById("indSyncStatus");
  const warnBox = document.getElementById("indWarningBox");
  const tbody = document.getElementById("indTableBody");

  btnSync.disabled = true;
  btnSync.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>Sincronizando...`;
  warnBox.classList.add("d-none");

  if (!industryLoaded) {
    tbody.innerHTML = `<tr><td colspan="9" class="text-center py-5 text-muted"><div class="spinner-border spinner-border-sm text-primary me-2"></div>Descargando datos desde SharePoint...</td></tr>`;
  }

  industryLoadingPromise = (async () => {
    try {
      const action = forceSync ? "sync" : "get";
      const res = await fetch(`sync_sharepoint.php?action=${action}&v=${Date.now()}`, { credentials: "same-origin" });
      const data = await res.json();

      if (!res.ok || data.error) throw new Error(data.error || `HTTP ${res.status}`);

      if (data.warning) {
        warnBox.textContent = `Aviso de sincronización: ${data.warning} (Mostrando última copia guardada).`;
        warnBox.classList.remove("d-none");
      }

      industryRecords = (data.registros || []).map(r => ({ ...r, _estado: calcularEstado(r.vi) }));
      industryLoaded = true;
      statusEl.textContent = `Actualizado: ${data.actualizado} (${data.fuente}) • ${industryRecords.length} registros`;

      populateIndustryFilters(industryRecords);
      renderIndustryTable();
    } catch (err) {
      if (!silent) {
        tbody.innerHTML = `<tr><td colspan="9" class="text-center py-4 text-danger"><i class="bi bi-exclamation-octagon-fill me-1"></i> ${err.message}</td></tr>`;
      } else if (selectedWorkerDni) {
        document.getElementById("detailIndustryBody").innerHTML = `<tr><td colspan="6" class="text-center py-3 text-muted small">No se pudo conectar con SharePoint en este momento (${err.message}).</td></tr>`;
      }
    } finally {
      btnSync.disabled = false;
      btnSync.innerHTML = `<i class="bi bi-arrow-repeat me-1"></i>Sincronizar ahora`;
      industryLoadingPromise = null;
    }
  })();

  return industryLoadingPromise;
}

function populateIndustryFilters(records) {
  const courseSel = document.getElementById("indCourseFilter");
  const compSel   = document.getElementById("indCompanyFilter");
  courseSel.innerHTML = `<option value="">Todas las capacitaciones</option>`;
  compSel.innerHTML   = `<option value="">Todas las empresas</option>`;

  [...new Set(records.map(r => r.t))].sort().forEach(c => {
    const opt = document.createElement("option");
    opt.value = c;
    opt.textContent = c;
    courseSel.appendChild(opt);
  });

  [...new Set(records.map(r => r.empresa).filter(Boolean))].sort().forEach(e => {
    const opt = document.createElement("option");
    opt.value = e;
    opt.textContent = e;
    compSel.appendChild(opt);
  });
}

function filtrarIndustryTarjeta(estado) {
  document.getElementById("indStatusFilter").value = estado;
  renderIndustryTable();
}

function renderIndustryTable() {
  const query = normalizeText(document.getElementById("indSearchInput").value.trim());
  const courseF = document.getElementById("indCourseFilter").value;
  const compF   = document.getElementById("indCompanyFilter").value;
  const statusF = document.getElementById("indStatusFilter").value;
  const hideRet = document.getElementById("indOnlyActiveSwitch").checked;

  const base = hideRet ? industryRecords.filter(r => r.estado_excel !== "RETIRADO") : industryRecords;

  document.getElementById("indStatTotal").textContent = base.length.toLocaleString("es-PE");
  document.getElementById("indStatWorkers").textContent = `${new Set(base.map(r => r.d)).size} trabajadores`;
  document.getElementById("indStatVigentes").textContent = base.filter(r => r._estado.code === "VIGENTE").length.toLocaleString("es-PE");
  document.getElementById("indStatPorVencer").textContent = base.filter(r => r._estado.code === "POR_VENCER").length.toLocaleString("es-PE");
  document.getElementById("indStatVencidos").textContent = base.filter(r => r._estado.code === "VENCIDO").length.toLocaleString("es-PE");

  const filtered = base.filter(r => {
    if (courseF && r.t !== courseF) return false;
    if (compF && r.empresa !== compF) return false;
    if (statusF && r._estado.code !== statusF) return false;
    if (!query) return true;
    return r.d.includes(query) || normalizeText(r.n).includes(query);
  });

  currentFilteredIndustry = filtered;
  document.getElementById("indStatFiltered").textContent = filtered.length.toLocaleString("es-PE");
  const tbody = document.getElementById("indTableBody");

  if (filtered.length === 0) {
    tbody.innerHTML = `<tr><td colspan="9" class="text-center py-5 text-muted">No se encontraron registros con los filtros aplicados.</td></tr>`;
    return;
  }

  tbody.innerHTML = filtered.map(r => {
    const est = r._estado;
    const condBadge = r.estado_excel === "VIGENTE"
      ? `<span class="badge bg-success-subtle text-success border border-success-subtle">VIGENTE</span>`
      : (r.estado_excel === "RETIRADO"
          ? `<span class="badge bg-danger-subtle text-danger border border-danger-subtle">RETIRADO</span>`
          : `<span class="badge bg-light text-secondary border">${r.estado_excel || "-"}</span>`);

    return `
      <tr>
        <td class="ps-3"><span class="badge bg-light text-dark border font-monospace">${r.d}</span></td>
        <td class="fw-semibold text-dark">${r.n}</td>
        <td class="fw-medium text-primary-emphasis">${r.t}</td>
        <td>${r.isem ? `<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">${r.isem}</span>` : `<span class="text-muted">-</span>`}</td>
        <td class="small text-secondary">${r.empresa || "-"}</td>
        <td class="text-nowrap text-secondary">${r.f || "-"}</td>
        <td class="text-nowrap fw-medium text-dark">${r.v || "-"}</td>
        <td class="text-nowrap"><span class="badge ${est.badgeClass} rounded-pill px-2 py-1 fw-semibold">${est.label}</span></td>
        <td class="text-center pe-3 text-nowrap">${condBadge}</td>
      </tr>`;
  }).join("");
}

function descargarReporteExcelIndustry() {
  if (typeof XLSX === "undefined" || !currentFilteredIndustry || currentFilteredIndustry.length === 0) return;

  const rows = currentFilteredIndustry.map((r, idx) => ({
    "N°": idx + 1,
    "DNI": r.d,
    "APELLIDOS Y NOMBRES": r.n,
    "TIPO CAPACITACIÓN": r.t,
    "OBS. ISEM": r.isem || "-",
    "EMPRESA CERTIFICADORA": r.empresa || "-",
    "FECHA EMISIÓN": r.f || "-",
    "FECHA VENCIMIENTO": r.v || "-",
    "ESTADO": r._estado ? r._estado.label : "-",
    "CONDICIÓN EXCEL": r.estado_excel || "-"
  }));

  const wb = XLSX.utils.book_new();
  const ws = XLSX.utils.json_to_sheet(rows);
  XLSX.utils.book_append_sheet(wb, ws, "Industry_Admin");
  const hoy = new Date();
  const fechaTag = `${hoy.getFullYear()}${String(hoy.getMonth() + 1).padStart(2, "0")}${String(hoy.getDate()).padStart(2, "0")}`;
  XLSX.writeFile(wb, `Reporte_Industry_Admin_MYS_${fechaTag}.xlsx`);
}