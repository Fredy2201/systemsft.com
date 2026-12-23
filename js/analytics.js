let chartCoursesInstance = null;
let chartTimelineInstance = null;
let chartRolesInstance = null;

function toggleAnalyticsSection() {
  const sec = document.getElementById("analyticsSection");
  const btn = document.getElementById("btnToggleAnalytics");
  const isHidden = sec.classList.toggle("d-none");

  btn.innerHTML = isHidden
    ? `<i class="bi bi-bar-chart-line-fill text-success me-1"></i><span>Mostrar Gráficos</span>`
    : `<i class="bi bi-bar-chart-line-fill text-success me-1"></i><span>Ocultar Gráficos</span>`;

  try {
    localStorage.setItem("mys_hide_analytics", isHidden ? "1" : "0");
  } catch (e) {}

  if (!isHidden && typeof currentFilteredWorkers !== "undefined") {
    renderDashboardCharts(currentFilteredWorkers);
  }
}

(function restoreAnalyticsVisibility() {
  try {
    if (localStorage.getItem("mys_hide_analytics") === "1") {
      const sec = document.getElementById("analyticsSection");
      const btn = document.getElementById("btnToggleAnalytics");
      if (sec) sec.classList.add("d-none");
      if (btn) btn.innerHTML = `<i class="bi bi-bar-chart-line-fill text-success me-1"></i><span>Mostrar Gráficos</span>`;
    }
  } catch (e) {}
})();

function renderDashboardCharts(workers) {
  if (typeof Chart === "undefined") return;
  const sec = document.getElementById("analyticsSection");
  if (!sec || sec.classList.contains("d-none")) return;

  renderChart1CoursesStatus(workers);
  renderChart3UpcomingTimeline(workers);
  renderChart5TopRolesGap(workers);
}

// GRÁFICO 1: Estado por Capacitación Crítica (Barras Apiladas Horizontales)
function renderChart1CoursesStatus(workers) {
  const canvas = document.getElementById("chartCoursesStatus");
  if (!canvas) return;

  const courseDefs = [
    { key: "emo", label: "EMO" },
    { key: "induccionGeneral", label: "Inducción Gral." },
    { key: "lototo", label: "LOTOTO" },
    { key: "altura", label: "Altura" },
    { key: "ec", label: "E. Confinados" },
    { key: "caliente", label: "Caliente" },
    { key: "izaje", label: "Izaje" },
    { key: "tecles", label: "Tecles" },
    { key: "polipastos", label: "Polipastos" },
    { key: "induccionMinera", label: "Ind. Minera" }
  ];

  const vigData = [];
  const porVData = [];
  const vencData = [];

  courseDefs.forEach(def => {
    let vig = 0, porV = 0, venc = 0;
    workers.forEach(w => {
      const st = getWorkerColStateCode(w, def.key);
      if (st === "VIGENTE") vig++;
      else if (st === "POR_VENCER") porV++;
      else if (st === "VENCIDO") venc++;
    });
    vigData.push(vig);
    porVData.push(porV);
    vencData.push(venc);
  });

  if (chartCoursesInstance) chartCoursesInstance.destroy();

  chartCoursesInstance = new Chart(canvas, {
    type: "bar",
    data: {
      labels: courseDefs.map(d => d.label),
      datasets: [
        { label: "Vencido", data: vencData, backgroundColor: "#dc2626", borderRadius: 2 },
        { label: "Por vencer (≤30d)", data: porVData, backgroundColor: "#f59e0b", borderRadius: 2 },
        { label: "Vigente", data: vigData, backgroundColor: "#16a34a", borderRadius: 2 }
      ]
    },
    options: {
      indexAxis: "y",
      responsive: true,
      maintainAspectRatio: false,
      onClick: (evt, elements) => {
        if (!elements.length) return;
        const idx = elements[0].index;
        const dsIdx = elements[0].datasetIndex;
        const colKey = courseDefs[idx].key;
        const statusMap = ["VENCIDO", "POR_VENCER", "VIGENTE"];
        matrixColFilters = { [colKey]: statusMap[dsIdx] };
        renderWorkersDirectory();
      },
      plugins: {
        legend: { position: "bottom", labels: { boxWidth: 11, font: { size: 11 } } },
        tooltip: { mode: "index", intersect: false }
      },
      scales: {
        x: { stacked: true, ticks: { font: { size: 10 } }, grid: { color: "#f1f5f9" } },
        y: { stacked: true, ticks: { font: { size: 10, weight: "600" } }, grid: { display: false } }
      }
    }
  });
}

// GRÁFICO 3: Proyección de Vencimientos Próximos (7d, 15d, 30d, 60d, 90d)
function renderChart3UpcomingTimeline(workers) {
  const canvas = document.getElementById("chartUpcomingTimeline");
  if (!canvas) return;

  const buckets = [0, 0, 0, 0, 0]; // 1-7d, 8-15d, 16-30d, 31-60d, 61-90d

  workers.forEach(w => {
    const checkDays = (dias) => {
      if (dias === null || dias < 0 || dias > 90) return;
      if (dias <= 7) buckets[0]++;
      else if (dias <= 15) buckets[1]++;
      else if (dias <= 30) buckets[2]++;
      else if (dias <= 60) buckets[3]++;
      else buckets[4]++;
    };

    if (w.emo && w.emo._estado) checkDays(w.emo._estado.dias);
    w.latestCourses.forEach(c => {
      if (c._estado) checkDays(c._estado.dias);
    });
  });

  if (chartTimelineInstance) chartTimelineInstance.destroy();

  chartTimelineInstance = new Chart(canvas, {
    type: "bar",
    data: {
      labels: ["1-7 días", "8-15 días", "16-30 días", "31-60 días", "61-90 días"],
      datasets: [{
        label: "Habilitaciones por vencer",
        data: buckets,
        backgroundColor: ["#dc2626", "#ea580c", "#f59e0b", "#3b82f6", "#10b981"],
        borderRadius: 6
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false }
      },
      scales: {
        x: { ticks: { font: { size: 10 } }, grid: { display: false } },
        y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid: { color: "#f1f5f9" } }
      }
    }
  });
}

// GRÁFICO 5: Top 10 Cargos con Mayor Brecha (Vencidos + Por Vencer)
function renderChart5TopRolesGap(workers) {
  const canvas = document.getElementById("chartTopRolesGap");
  if (!canvas) return;

  const roleMap = new Map();

  workers.forEach(w => {
    const roleName = (w.cargo || "SIN CARGO DEFINIDO").trim().toUpperCase();
    const emoAlert = w.emo && (w.emo._estado.code === "VENCIDO" || w.emo._estado.code === "POR_VENCER") ? 1 : 0;
    const totalAlerts = w.vencidosCount + w.porVencerCount + emoAlert;

    if (totalAlerts > 0) {
      roleMap.set(roleName, (roleMap.get(roleName) || 0) + totalAlerts);
    }
  });

  const sortedRoles = Array.from(roleMap.entries())
    .sort((a, b) => b[1] - a[1])
    .slice(0, 10);

  if (chartRolesInstance) chartRolesInstance.destroy();

  chartRolesInstance = new Chart(canvas, {
    type: "bar",
    data: {
      labels: sortedRoles.map(r => r[0].length > 24 ? r[0].slice(0, 24) + "…" : r[0]),
      datasets: [{
        label: "Alertas (Vencidos + ≤30d)",
        data: sortedRoles.map(r => r[1]),
        backgroundColor: "#356f42",
        borderRadius: 4
      }]
    },
    options: {
      indexAxis: "y",
      responsive: true,
      maintainAspectRatio: false,
      onClick: (evt, elements) => {
        if (!elements.length) return;
        const fullRole = sortedRoles[elements[0].index][0];
        if (fullRole !== "SIN CARGO DEFINIDO") {
          searchInput.value = fullRole;
          renderWorkersDirectory();
        }
      },
      plugins: {
        legend: { display: false },
        tooltip: {
          callbacks: {
            title: (items) => sortedRoles[items[0].dataIndex][0]
          }
        }
      },
      scales: {
        x: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } }, grid: { color: "#f1f5f9" } },
        y: { ticks: { font: { size: 10 } }, grid: { display: false } }
      }
    }
  });
}