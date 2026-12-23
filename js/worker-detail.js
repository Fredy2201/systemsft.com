function buildPdfUrl(dni, filename) {
  return `${BASE_URL}${encodeURIComponent(dni)}/${encodeURIComponent(filename)}`;
}

function handlePhotoError(imgEl, dni) {
  const idx = Number(imgEl.dataset.extIdx || 0) + 1;
  if (idx < PHOTO_EXTENSIONS.length) {
    imgEl.dataset.extIdx = idx;
    imgEl.src = `${PHOTO_BASE_URL}${encodeURIComponent(dni)}.${PHOTO_EXTENSIONS[idx]}`;
  } else {
    resolvedPhotoCache[dni] = null;
    imgEl.classList.add("d-none");
    const fallback = imgEl.nextElementSibling;
    if (fallback) fallback.classList.remove("d-none");
  }
}

function handlePhotoLoad(imgEl, dni) {
  resolvedPhotoCache[dni] = imgEl.src;
  imgEl.classList.remove("d-none");
  const fallback = imgEl.nextElementSibling;
  if (fallback) fallback.classList.add("d-none");
}

function getInitialPhotoSrc(dni) {
  if (resolvedPhotoCache[dni]) return resolvedPhotoCache[dni];
  return `${PHOTO_BASE_URL}${encodeURIComponent(dni)}.${PHOTO_EXTENSIONS[0]}`;
}

function openPhotoModal(dni, nombre, imgSrc) {
  if (!imgSrc) return;
  document.getElementById("photoModalTitle").textContent = nombre;
  document.getElementById("photoModalDni").textContent = `DNI: ${dni}`;
  document.getElementById("photoModalImg").src = imgSrc;
  const dlBtn = document.getElementById("photoModalDownload");
  dlBtn.href = imgSrc;
  dlBtn.setAttribute("download", `${dni}_${nombre.replace(/\s+/g, "_")}`);
  showModalSafe("photoModal", imgSrc);
}

function loadImageSafe(src) {
  return new Promise(resolve => {
    if (!src) return resolve(null);
    const img = new Image();
    img.crossOrigin = "anonymous";
    img.onload = () => resolve(img);
    img.onerror = () => resolve(null);
    img.src = src;
  });
}

async function resolveWorkerPhotoForCanvas(dni) {
  if (resolvedPhotoCache[dni] === null) return null;
  if (resolvedPhotoCache[dni]) return await loadImageSafe(resolvedPhotoCache[dni]);
  for (const ext of PHOTO_EXTENSIONS) {
    const url = `${PHOTO_BASE_URL}${encodeURIComponent(dni)}.${ext}`;
    const img = await loadImageSafe(url);
    if (img) {
      resolvedPhotoCache[dni] = url;
      return img;
    }
  }
  resolvedPhotoCache[dni] = null;
  return null;
}

function drawRoundedRect(ctx, x, y, w, h, r) {
  ctx.beginPath();
  ctx.moveTo(x + r, y);
  ctx.lineTo(x + w - r, y);
  ctx.quadraticCurveTo(x + w, y, x + w, y + r);
  ctx.lineTo(x + w, y + h - r);
  ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
  ctx.lineTo(x + r, y + h);
  ctx.quadraticCurveTo(x, y + h, x, y + h - r);
  ctx.lineTo(x, y + r);
  ctx.quadraticCurveTo(x, y, x + r, y);
  ctx.closePath();
}

async function generarConstanciaImagen(dni) {
  const worker = workersList.find(w => w.dni === dni);
  if (!worker) return;

  const previewImg = document.getElementById("constanciaPreviewImg");
  const spinner = document.getElementById("constanciaSpinner");
  const dlBtn = document.getElementById("constanciaDownloadBtn");

  document.getElementById("constanciaModalTitle").textContent = `Constancia Alto Riesgo • ${worker.nombre}`;
  previewImg.classList.add("d-none");
  spinner.classList.remove("d-none");
  showModalSafe("constanciaModal");

  const [logoImg, workerPhoto] = await Promise.all([
    loadImageSafe("img/LOGO-2.png"),
    resolveWorkerPhotoForCanvas(worker.dni)
  ]);

  const cols = worker.matrixCols;
  const highRiskItems = [
    { label: "Inducción General de Seguridad y Salud", course: cols.induccionGeneral },
    { label: "Aislamiento de Energía (LOTOTO)", course: cols.lototo },
    { label: "Seguridad en Trabajos en Altura", course: cols.altura },
    { label: "Seguridad en Espacios Confinados", course: cols.ec },
    { label: "Seguridad en Trabajos en Caliente", course: cols.caliente },
    { label: "Izaje de Cargas Autorizado", course: cols.izaje },
    { label: "Seguridad con Tecles, Tirfor y Winches", course: cols.tecles },
    { label: "Seguridad con Polipastos", course: cols.polipastos },
    { label: "Inducción Minera / Anexo 4", course: cols.induccionMinera }
  ];

  const canvas = document.createElement("canvas");
  const W = 920, H = 1140;
  canvas.width = W;
  canvas.height = H;
  const ctx = canvas.getContext("2d");

  ctx.fillStyle = "#f8fafc";
  ctx.fillRect(0, 0, W, H);
  ctx.strokeStyle = "#cbd5e1";
  ctx.lineWidth = 3;
  ctx.strokeRect(12, 12, W - 24, H - 24);

  ctx.fillStyle = "#1b3b2b";
  ctx.fillRect(12, 12, W - 24, 155);
  ctx.fillStyle = "#356f42";
  ctx.fillRect(12, 162, W - 24, 7);

  ctx.save();
  ctx.fillStyle = "#ffffff";
  ctx.beginPath();
  ctx.arc(88, 88, 46, 0, Math.PI * 2);
  ctx.fill();
  if (logoImg) ctx.drawImage(logoImg, 48, 48, 80, 80);
  ctx.restore();

  ctx.fillStyle = "#ffffff";
  ctx.font = "bold 25px 'Segoe UI', Arial, sans-serif";
  ctx.fillText("MANTENIMIENTO Y SUPERVISIÓN S.A.", 155, 74);
  ctx.fillStyle = "#bbf7d0";
  ctx.font = "bold 18px 'Segoe UI', Arial, sans-serif";
  ctx.fillText("CONSTANCIA DE CAPACITACIONES DE ALTO RIESGO (ISEM)", 155, 106);

  const fechaEmisionHoy = new Date().toLocaleDateString("es-PE", { day: "2-digit", month: "2-digit", year: "numeric" });
  ctx.fillStyle = "#cbd5e1";
  ctx.font = "14px 'Segoe UI', Arial, sans-serif";
  ctx.fillText(`Control de Habilitaciones • Fecha de consulta: ${fechaEmisionHoy}`, 155, 134);

  drawRoundedRect(ctx, 36, 192, W - 72, 148, 14);
  ctx.fillStyle = "#ffffff";
  ctx.fill();
  ctx.strokeStyle = "#e2e8f0";
  ctx.lineWidth = 2;
  ctx.stroke();

  ctx.fillStyle = "#356f42";
  ctx.fillRect(36, 206, 6, 120);

  ctx.save();
  drawRoundedRect(ctx, 58, 208, 108, 116, 10);
  ctx.clip();
  if (workerPhoto) {
    ctx.drawImage(workerPhoto, 58, 208, 108, 116);
  } else {
    ctx.fillStyle = "#1b3b2b";
    ctx.fillRect(58, 208, 108, 116);
    ctx.fillStyle = "#ffffff";
    ctx.font = "bold 34px 'Segoe UI', Arial, sans-serif";
    const iniciales = worker.nombre.split(" ").filter(Boolean).slice(0, 2).map(p => p[0]).join("");
    ctx.fillText(iniciales || "MYS", 82, 278);
  }
  ctx.restore();

  ctx.fillStyle = "#64748b";
  ctx.font = "bold 12px 'Segoe UI', Arial, sans-serif";
  ctx.fillText("TRABAJADOR EVALUADO", 186, 224);

  ctx.fillStyle = "#0f172a";
  ctx.font = "bold 22px 'Segoe UI', Arial, sans-serif";
  const nombreMostrar = worker.nombre.length > 36 ? worker.nombre.slice(0, 36) + "..." : worker.nombre;
  ctx.fillText(nombreMostrar, 186, 253);

  drawRoundedRect(ctx, 186, 267, 175, 30, 6);
  ctx.fillStyle = "#1b3b2b";
  ctx.fill();
  ctx.fillStyle = "#ffffff";
  ctx.font = "bold 15px Consolas, monospace";
  ctx.fillText(`DNI: ${worker.dni}`, 200, 287);

  if (worker.vigencia === "SI") {
    drawRoundedRect(ctx, 372, 267, 165, 30, 6);
    ctx.fillStyle = "#dcfce7";
    ctx.fill();
    ctx.fillStyle = "#15803d";
    ctx.font = "bold 13px 'Segoe UI', Arial, sans-serif";
    ctx.fillText("PERSONAL VIGENTE", 387, 287);
  }

  ctx.fillStyle = "#475569";
  ctx.font = "15px 'Segoe UI', Arial, sans-serif";
  const cargoTexto = worker.cargo
    ? `${worker.cargo}${worker.especialidad ? " • " + worker.especialidad : ""}`
    : "Personal Operativo / Técnico";
  ctx.fillText(cargoTexto.slice(0, 58), 186, 321);

  const tableTop = 365;
  drawRoundedRect(ctx, 36, tableTop, W - 72, 44, 8);
  ctx.fillStyle = "#f5dde4";
  ctx.fill();

  ctx.fillStyle = "#1e293b";
  ctx.font = "bold 14px 'Segoe UI', Arial, sans-serif";
  ctx.fillText("CAPACITACIÓN DE ALTO RIESGO (ISEM)", 56, tableTop + 27);
  ctx.fillText("VENCIMIENTO", 535, tableTop + 27);
  ctx.fillText("ESTADO", 715, tableTop + 27);

  let rowY = tableTop + 54;
  const rowH = 66;
  let vigentesTotal = 0;

  highRiskItems.forEach((item, index) => {
    drawRoundedRect(ctx, 36, rowY, W - 72, rowH - 6, 8);
    ctx.fillStyle = index % 2 === 0 ? "#ffffff" : "#f8fafc";
    ctx.fill();
    ctx.strokeStyle = "#e2e8f0";
    ctx.lineWidth = 1.5;
    ctx.stroke();

    ctx.fillStyle = "#94a3b8";
    ctx.font = "bold 14px 'Segoe UI', Arial, sans-serif";
    ctx.fillText(`${index + 1}.`, 52, rowY + 35);

    ctx.fillStyle = item.course ? "#0f172a" : "#64748b";
    ctx.font = item.course ? "bold 16px 'Segoe UI', Arial, sans-serif" : "15px 'Segoe UI', Arial, sans-serif";
    ctx.fillText(item.label, 80, rowY + 35);

    let fechaText = "-", statusLabel = "NO REGISTRADO", pillBg = "#f1f5f9", pillText = "#64748b";

    if (item.course) {
      fechaText = formatMatrixDate(item.course.v || item.course.f, true);
      const code = item.course._estado.code;
      if (code === "VIGENTE") {
        vigentesTotal++;
        statusLabel = "VIGENTE"; pillBg = "#dcfce7"; pillText = "#15803d";
      } else if (code === "POR_VENCER") {
        vigentesTotal++;
        statusLabel = `POR VENCER (${item.course._estado.dias}d)`; pillBg = "#fef3c7"; pillText = "#b45309";
      } else if (code === "VENCIDO") {
        statusLabel = "VENCIDO"; pillBg = "#fee2e2"; pillText = "#b91c1c";
      }
    }

    ctx.fillStyle = item.course ? "#1e293b" : "#94a3b8";
    ctx.font = "bold 15px 'Segoe UI', Arial, sans-serif";
    ctx.fillText(fechaText, 535, rowY + 35);

    drawRoundedRect(ctx, 685, rowY + 14, 180, 32, 16);
    ctx.fillStyle = pillBg;
    ctx.fill();

    ctx.fillStyle = pillText;
    ctx.font = "bold 13px 'Segoe UI', Arial, sans-serif";
    ctx.textAlign = "center";
    ctx.fillText(statusLabel, 775, rowY + 35);
    ctx.textAlign = "left";

    rowY += rowH;
  });

  const footerY = rowY + 14;
  drawRoundedRect(ctx, 36, footerY, W - 72, 68, 10);
  ctx.fillStyle = "#1b3b2b";
  ctx.fill();

  ctx.fillStyle = "#ffffff";
  ctx.font = "bold 16px 'Segoe UI', Arial, sans-serif";
  ctx.fillText(`RESUMEN: ${vigentesTotal} de ${highRiskItems.length} capacitaciones de alto riesgo vigentes`, 58, footerY + 30);
  ctx.fillStyle = "#cbd5e1";
  ctx.font = "13px 'Segoe UI', Arial, sans-serif";
  ctx.fillText("Documento informativo generado desde el Portal de Capacitaciones M&S (No incluye EMO).", 58, footerY + 52);

  const dataUrl = canvas.toDataURL("image/png");
  dlBtn.href = dataUrl;
  dlBtn.setAttribute("download", `Constancia_AltoRiesgo_${worker.dni}_${worker.nombre.replace(/\s+/g, "_")}.png`);
  previewImg.src = dataUrl;
  spinner.classList.add("d-none");
  previewImg.classList.remove("d-none");
}

function getWorkerIndustryCourses(dni) {
  if (!industryLoaded || !Array.isArray(industryRecords)) return [];
  return industryRecords.filter(r => String(r.d || "").trim() === String(dni).trim());
}

function renderWorkerExpirationAlert(worker) {
  const alertBox = document.getElementById("workerExpiredAlertBox");
  const expiredList = worker.latestCourses.filter(c => c._estado.code === "VENCIDO");
  const expiringList = worker.latestCourses.filter(c => c._estado.code === "POR_VENCER");
  const emoExpired = worker.emo && worker.emo._estado.code === "VENCIDO";
  const emoExpiring = worker.emo && worker.emo._estado.code === "POR_VENCER";

  const indCourses = getWorkerIndustryCourses(worker.dni);
  const indExpired = indCourses.filter(c => c._estado.code === "VENCIDO");
  const indExpiring = indCourses.filter(c => c._estado.code === "POR_VENCER");

  if (expiredList.length === 0 && expiringList.length === 0 && !emoExpired && !emoExpiring && indExpired.length === 0 && indExpiring.length === 0) {
    alertBox.classList.add("d-none");
    alertBox.innerHTML = "";
    return;
  }

  let html = "";
  if (expiredList.length > 0 || emoExpired || indExpired.length > 0) {
    html += `
      <div class="alert alert-danger border-0 border-start border-danger border-4 shadow-sm rounded-3 mb-2" role="alert">
        <div class="d-flex align-items-start gap-3">
          <i class="bi bi-exclamation-octagon-fill fs-3 text-danger flex-shrink-0 mt-1"></i>
          <div class="w-100">
            <div class="fw-bold fs-6 mb-1">Atención: Este trabajador presenta habilitaciones VENCIDAS</div>
            <ul class="mb-0 ps-3 small">
              ${emoExpired ? `<li class="mb-1"><strong>Examen Médico Ocupacional (EMO)</strong> — Venció el <strong>${worker.emo.venc}</strong> <span class="badge bg-danger ms-1">Hace ${Math.abs(worker.emo._estado.dias)} día(s)</span></li>` : ""}
              ${expiredList.map(c => `<li class="mb-1"><strong>[ISEM] ${c.t}</strong> — Venció el <strong>${c.v || "-"}</strong> <span class="badge bg-danger ms-1">Hace ${Math.abs(c._estado.dias)} día(s)</span></li>`).join("")}
              ${indExpired.map(c => `<li class="mb-1"><strong>[Industry/Admin] ${c.t}</strong> — Venció el <strong>${c.v || "-"}</strong> <span class="badge bg-danger ms-1">Hace ${Math.abs(c._estado.dias)} día(s)</span></li>`).join("")}
            </ul>
          </div>
        </div>
      </div>`;
  }

  if (expiringList.length > 0 || emoExpiring || indExpiring.length > 0) {
    html += `
      <div class="alert alert-warning border-0 border-start border-warning border-4 shadow-sm rounded-3 mb-0" role="alert">
        <div class="d-flex align-items-start gap-3">
          <i class="bi bi-exclamation-triangle-fill fs-4 text-warning-emphasis flex-shrink-0 mt-1"></i>
          <div class="w-100">
            <div class="fw-bold small mb-1">Próximas a vencer (≤ 30 días):</div>
            <ul class="mb-0 ps-3 small">
              ${emoExpiring ? `<li><strong>Examen Médico Ocupacional (EMO)</strong> — Vence el <strong>${worker.emo.venc}</strong> (${worker.emo._estado.label})</li>` : ""}
              ${expiringList.map(c => `<li><strong>[ISEM] ${c.t}</strong> — Vence el <strong>${c.v || "-"}</strong> (${c._estado.label})</li>`).join("")}
              ${indExpiring.map(c => `<li><strong>[Industry/Admin] ${c.t}</strong> — Vence el <strong>${c.v || "-"}</strong> (${c._estado.label})</li>`).join("")}
            </ul>
          </div>
        </div>
      </div>`;
  }

  alertBox.innerHTML = html;
  alertBox.classList.remove("d-none");
}

function updateDetailSummaryPills(worker) {
  const indCourses = getWorkerIndustryCourses(worker.dni);
  const totalVig = worker.vigentesCount + indCourses.filter(c => c._estado.code === "VIGENTE").length;
  const totalPorV = worker.porVencerCount + indCourses.filter(c => c._estado.code === "POR_VENCER").length;
  const totalVenc = worker.vencidosCount + indCourses.filter(c => c._estado.code === "VENCIDO").length;

  document.getElementById("detailSummaryPills").innerHTML = `
    <span class="badge bg-success rounded-pill px-3 py-2">${totalVig} Vigente(s)</span>
    ${totalPorV > 0 ? `<span class="badge bg-warning text-dark rounded-pill px-3 py-2">${totalPorV} Por vencer</span>` : ""}
    ${totalVenc > 0 ? `<span class="badge bg-danger rounded-pill px-3 py-2">${totalVenc} Vencido(s)</span>` : ""}
    ${indCourses.length > 0 ? `<span class="badge bg-info text-dark rounded-pill px-3 py-2">${indCourses.length} Industry/Admin</span>` : ""}
    <span class="badge bg-secondary rounded-pill px-3 py-2">${worker.missingCourses.length} Faltante(s) ISEM</span>
  `;
}

async function abrirPerfilTrabajador(dni) {
  const worker = workersList.find(w => w.dni === dni);
  if (!worker) return;
  selectedWorkerDni = dni;
  detailCourseSearchInput.value = "";
  btnClearDetailSearch.classList.add("d-none");
  closeColumnMenu();

  directoryView.classList.add("d-none");
  workerDetailView.classList.remove("d-none");
  window.scrollTo({ top: 0, behavior: "smooth" });

  document.getElementById("detailName").textContent = worker.nombre;
  document.getElementById("detailDni").textContent = `DNI: ${worker.dni}`;
  document.getElementById("detailUnidad2Badge").innerHTML = worker.unidad2
    ? `<span class="badge bg-success-subtle text-success border border-success-subtle">${worker.unidad2}</span>` : "";

  const photoEl = document.getElementById("detailPhoto");
  const fallbackEl = document.getElementById("detailPhotoFallback");
  if (resolvedPhotoCache[dni] === null) {
    photoEl.classList.add("d-none");
    fallbackEl.classList.remove("d-none");
  } else {
    photoEl.dataset.extIdx = "0";
    photoEl.classList.add("d-none");
    fallbackEl.classList.remove("d-none");
    photoEl.onload = () => handlePhotoLoad(photoEl, dni);
    photoEl.onerror = () => handlePhotoError(photoEl, dni);
    photoEl.onclick = () => openPhotoModal(dni, worker.nombre, photoEl.src);
    photoEl.src = getInitialPhotoSrc(dni);
  }

  const vigBadge = document.getElementById("detailVigenciaBadge");
  if (worker.vigencia === "SI") vigBadge.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle">VIGENTE EN OBRA</span>`;
  else if (worker.vigencia === "NO") vigBadge.innerHTML = `<span class="badge bg-secondary-subtle text-secondary border">CESADO / NO VIGENTE</span>`;
  else vigBadge.innerHTML = "";

  document.getElementById("detailJobInfo").textContent = worker.cargo
    ? `${worker.cargo}${worker.especialidad ? " • " + worker.especialidad : ""}${worker.linea ? " (" + worker.linea + ")" : ""}`
    : "Sin datos adicionales en lista de Tareo";

  const extras = [];
  if (worker.emo) extras.push(`<span><i class="bi bi-heart-pulse-fill text-danger me-1"></i>EMO Vence: <strong>${worker.emo.venc}</strong> <span class="badge ${worker.emo._estado.badgeClass} ms-1">${worker.emo._estado.label}</span></span>`);
  if (worker.ot && worker.ot !== "0") extras.push(`<span><i class="bi bi-briefcase-fill text-success me-1"></i>OT: <strong>${worker.ot}</strong></span>`);
  if (worker.celular) extras.push(`<span><i class="bi bi-telephone-fill text-success me-1"></i>Cel: <strong>${worker.celular}</strong></span>`);
  if (worker.sangre) extras.push(`<span><i class="bi bi-droplet-fill text-danger me-1"></i>Grupo: <strong>${worker.sangre}</strong></span>`);
  document.getElementById("detailExtraInfo").innerHTML = extras.join("");

  renderWorkerExpirationAlert(worker);
  updateDetailSummaryPills(worker);
  renderWorkerDetailCourses();
  renderWorkerIndustryCourses(worker);
  renderWorkerMissingCourses(worker);

  if (!industryLoaded) {
    document.getElementById("detailIndustryBody").innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted"><div class="spinner-border spinner-border-sm text-info me-2"></div>Consultando registros en módulo Industry / Administración...</td></tr>`;
    await loadIndustryData(false, true);
    if (selectedWorkerDni === dni) {
      renderWorkerExpirationAlert(worker);
      updateDetailSummaryPills(worker);
      renderWorkerIndustryCourses(worker);
    }
  }
}

function renderWorkerDetailCourses() {
  const worker = workersList.find(w => w.dni === selectedWorkerDni);
  if (!worker) return;

  const courseQuery = normalizeText(detailCourseSearchInput.value.trim());
  btnClearDetailSearch.classList.toggle("d-none", !courseQuery);

  const baseRecords = switchDetailLatestOnly.checked ? [...worker.latestCourses] : [...worker.allCourses];
  detailVisibleRecords = courseQuery ? baseRecords.filter(r => normalizeText(r.t).includes(courseQuery)) : baseRecords;

  const priority = { VENCIDO: 1, POR_VENCER: 2, VIGENTE: 3, SIN_FECHA: 4 };
  detailVisibleRecords.sort((a, b) => (priority[a._estado.code] || 9) - (priority[b._estado.code] || 9));
  document.getElementById("detailCompletedCount").textContent = `${detailVisibleRecords.length} curso(s)`;

  const tbody = document.getElementById("detailCoursesBody");
  if (detailVisibleRecords.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted">No se encontraron capacitaciones registradas en ISEM con esa búsqueda.</td></tr>`;
    return;
  }

  tbody.innerHTML = detailVisibleRecords.map((r, idx) => {
    const url = buildPdfUrl(r.d, r.a);
    const est = r._estado;
    return `
      <tr>
        <td class="ps-3"><div class="fw-semibold text-dark">${r.t}</div><small class="text-muted">Duración: ${r.m} meses</small></td>
        <td class="text-nowrap text-secondary">${r.f}</td>
        <td class="text-nowrap fw-medium text-dark">${r.v || "-"}</td>
        <td class="text-nowrap"><span class="badge ${est.badgeClass} rounded-pill px-2 py-1 fw-semibold">${est.label}</span></td>
        <td class="text-center"><span class="badge bg-light text-dark border rounded-pill px-2 py-1 fw-bold">${r.p}</span></td>
        <td class="text-end pe-3 text-nowrap">
          <div class="btn-group btn-group-sm" role="group">
            <button type="button" class="btn btn-mys-green fw-medium" onclick="openPdfModal(${idx})" title="Vista rápida"><i class="bi bi-eye-fill me-1"></i>Ver</button>
            <a class="btn btn-outline-secondary fw-medium" href="${url}" download="${r.a}" title="Descargar PDF"><i class="bi bi-download"></i></a>
          </div>
        </td>
      </tr>`;
  }).join("");
}

function renderWorkerIndustryCourses(worker) {
  const tbody = document.getElementById("detailIndustryBody");
  const countBadge = document.getElementById("detailIndustryCount");
  const courseQuery = normalizeText(detailCourseSearchInput.value.trim());

  const allInd = getWorkerIndustryCourses(worker.dni);
  const filteredInd = courseQuery
    ? allInd.filter(r => normalizeText(r.t).includes(courseQuery) || normalizeText(r.empresa).includes(courseQuery) || normalizeText(r.isem).includes(courseQuery))
    : allInd;

  const priority = { VENCIDO: 1, POR_VENCER: 2, VIGENTE: 3, SIN_FECHA: 4 };
  filteredInd.sort((a, b) => (priority[a._estado.code] || 9) - (priority[b._estado.code] || 9));
  countBadge.textContent = `${filteredInd.length} curso(s)`;

  if (allInd.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted">Este trabajador no registra capacitaciones adicionales en el cuadro de Industry / Administración.</td></tr>`;
    return;
  }
  if (filteredInd.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" class="text-center py-4 text-muted">No se encontraron capacitaciones Industry / Admin que coincidan con la búsqueda.</td></tr>`;
    return;
  }

  tbody.innerHTML = filteredInd.map(r => `
    <tr>
      <td class="ps-3 fw-semibold text-primary-emphasis">${r.t}</td>
      <td class="text-secondary">${r.empresa || "-"}</td>
      <td>${r.isem ? `<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">${r.isem}</span>` : `<span class="text-muted">-</span>`}</td>
      <td class="text-nowrap text-secondary">${r.f || "-"}</td>
      <td class="text-nowrap fw-medium text-dark">${r.v || "-"}</td>
      <td class="text-nowrap pe-3"><span class="badge ${r._estado.badgeClass} rounded-pill px-2 py-1 fw-semibold">${r._estado.label}</span></td>
    </tr>`).join("");
}

function renderWorkerMissingCourses(worker) {
  const container = document.getElementById("detailMissingContainer");
  const courseQuery = normalizeText(detailCourseSearchInput.value.trim());
  const missing = courseQuery ? worker.missingCourses.filter(item => normalizeText(item.label).includes(courseQuery)) : worker.missingCourses;

  document.getElementById("detailMissingCount").textContent = `${missing.length} faltante(s)`;

  if (worker.missingCourses.length === 0) {
    container.innerHTML = `<div class="alert alert-success mb-0 d-flex align-items-center gap-2"><i class="bi bi-check-circle-fill fs-5"></i><div><strong>¡Catálogo completo!</strong> Este trabajador cuenta con todas las capacitaciones registradas en el sistema.</div></div>`;
    return;
  }
  if (missing.length === 0) {
    container.innerHTML = `<div class="text-center text-muted small py-2">No hay capacitaciones pendientes que coincidan con la búsqueda.</div>`;
    return;
  }

  container.innerHTML = `
    <div class="row g-2">
      ${missing.map(item => `
        <div class="col-12 col-md-6">
          <div class="p-3 rounded-3 border missing-course-card d-flex align-items-center justify-content-between gap-2 h-100">
            <div class="d-flex align-items-start gap-2">
              <i class="bi bi-dash-circle text-secondary mt-1"></i>
              <div><div class="fw-semibold text-dark small">${item.label}</div><small class="text-muted">Vigencia estándar: ${item.months} meses</small></div>
            </div>
            <span class="badge bg-light text-secondary border text-nowrap">No llevado</span>
          </div>
        </div>`).join("")}
    </div>`;
}

function volverAlListado() {
  selectedWorkerDni = null;
  workerDetailView.classList.add("d-none");
  directoryView.classList.remove("d-none");
}

function openPdfModal(index) {
  if (index < 0 || index >= detailVisibleRecords.length) return;
  currentModalIndex = index;
  const r = detailVisibleRecords[index];
  const url = buildPdfUrl(r.d, r.a);

  document.getElementById("modalPdfTitle").textContent = `${r.n} (${r.d})`;
  document.getElementById("modalPdfSubtitle").textContent = `${r.t} • Emitido: ${r.f} • Vence: ${r.v || "-"}`;
  document.getElementById("pdfIframe").src = url;
  document.getElementById("modalDownloadBtn").href = url;
  document.getElementById("modalDownloadBtn").setAttribute("download", r.a);

  document.getElementById("btnPrevPdf").disabled = index === 0;
  document.getElementById("btnNextPdf").disabled = index === detailVisibleRecords.length - 1;
  showModalSafe("pdfModal", url);
}