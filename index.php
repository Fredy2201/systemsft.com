<?php
session_start();
if (!isset($_SESSION['usuario_dni'])) {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Portal de Capacitaciones | MYS</title>
  <link rel="icon" type="image/png" href="img/LOGO-2.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="css/styles.css?v=1.0" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
</head>
<body>

<div class="app-shell" id="appShell">
  <!-- SIDEBAR CORPORATIVO VERDE M&S -->
  <aside class="app-sidebar" id="appSidebar">
    <div class="sidebar-brand">
      <button type="button" class="btn-sidebar-collapse" id="btnToggleSidebar" onclick="toggleSidebar()" title="Ocultar / contraer menú lateral">
        <i class="bi bi-layout-sidebar-inset" id="sidebarToggleIcon"></i>
      </button>

      <div class="sidebar-logo-wrap">
        <img src="img/LOGO-2.png" alt="Logo M&S">
      </div>
      <div class="sidebar-brand-text">
        <div class="fw-bold fs-6 lh-sm">Portal Capacitaciones</div>
        <small class="text-white-50 d-block" style="font-size: 0.72rem;">Mantenimiento y Supervisión S.A.</small>
      </div>
    </div>

    <nav class="sidebar-nav">
      <button type="button" class="nav-module-btn active" id="navBtnIsem" onclick="switchModule('isem'); volverAlListado();" title="Certificados ISEM">
        <i class="bi bi-shield-check fs-5"></i>
        <span class="nav-btn-label">Certificados ISEM</span>
      </button>
      <button type="button" class="nav-module-btn" id="navBtnIndustry" onclick="switchModule('industry')" title="Capacitaciones Industry / Admin">
        <i class="bi bi-award fs-5"></i>
        <span class="nav-btn-label">Capacitaciones Industry / Admin</span>
      </button>
    </nav>

    <div class="sidebar-footer">
      <div class="user-box" title="<?= htmlspecialchars($_SESSION['nombre']) ?>">
        <div class="d-flex align-items-center justify-content-center justify-content-lg-start gap-2 text-white small fw-semibold">
          <i class="bi bi-person-circle text-success-emphasis bg-white rounded-circle px-1"></i>
          <span class="text-truncate user-details-text"><?= htmlspecialchars($_SESSION['nombre']) ?></span>
        </div>
        <div class="text-white-50 mt-1 user-details-text" style="font-size: 0.7rem;" id="badgeUpdate">
          <i class="bi bi-clock-history me-1"></i>Actualizado: Cargando...
        </div>
      </div>

      <a href="logout.php" class="btn btn-outline-light btn-sm w-100 fw-semibold rounded-3 py-2 btn-logout-sidebar" style="border-color: rgba(255,255,255,0.25);" title="Salir">
        <i class="bi bi-box-arrow-right"></i><span class="logout-label ms-1">Salir</span>
      </a>
    </div>
  </aside>

  <!-- CONTENIDO PRINCIPAL -->
  <main class="app-main">

    <!-- MÓDULO 1: CERTIFICADOS ISEM + EMO -->
    <div id="moduleIsem">

      <!-- Cabecera Ejecutiva -->
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div class="d-flex align-items-center gap-2">
          <button type="button" class="btn btn-white bg-white border shadow-sm d-none d-lg-inline-flex align-items-center justify-content-center" id="btnHeaderToggleSidebar" onclick="toggleSidebar()" title="Mostrar / ocultar menú lateral">
            <i class="bi bi-list fs-5"></i>
          </button>
          <div>
            <h1 class="h4 fw-bold text-dark mb-0">Panel de Control de Capacitaciones y Habilitaciones</h1>
            <small class="text-muted">M&S • Control de Habilitaciones de Personal (Condorcocha - Atocongo)</small>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
          <button class="btn btn-outline-dark bg-white btn-sm fw-semibold px-3 shadow-sm" type="button" id="btnToggleAnalytics" onclick="toggleAnalyticsSection()">
            <i class="bi bi-bar-chart-line-fill text-success me-1"></i><span>Ocultar Gráficos</span>
          </button>
          <button class="btn btn-mys-green btn-sm fw-semibold px-3 shadow-sm" type="button" onclick="descargarReporteExcelIsem()" title="Descargar reporte filtrado en Excel (.xlsx)">
            <i class="bi bi-file-earmark-excel-fill me-1"></i>Exportar Excel
          </button>
          <button class="btn btn-white bg-white border btn-sm shadow-sm" type="button" onclick="init()" title="Recargar datos">
            <i class="bi bi-arrow-clockwise"></i>
          </button>
        </div>
      </div>

      <!-- VISTA 1: DIRECTORIO DE PERSONAL -->
      <div id="directoryView">

        <!-- BLOQUE DE GRÁFICOS AL INICIO (1: Cursos Críticos, 3: Proyección Vencimientos, 5: Top 10 Cargos) -->
        <div id="analyticsSection" class="mb-4">
          <div class="row g-3">
            <!-- Gráfico 1 -->
            <div class="col-12 col-xl-5">
              <div class="card border-0 shadow-sm rounded-3 h-100 chart-card">
                <div class="card-header bg-white border-0 pt-3 pb-0 px-3 d-flex justify-content-between align-items-center">
                  <div>
                    <h6 class="fw-bold text-dark mb-0 small"><i class="bi bi-shield-exclamation text-success me-1"></i>1. Estado por Capacitación Crítica</h6>
                    <small class="text-muted" style="font-size: 0.72rem;">Clic en una barra para filtrar ese curso en la matriz</small>
                  </div>
                </div>
                <div class="card-body pt-2 pb-3 px-3">
                  <div class="chart-box-lg">
                    <canvas id="chartCoursesStatus"></canvas>
                  </div>
                </div>
              </div>
            </div>

            <!-- Gráfico 3 -->
            <div class="col-12 col-md-6 col-xl-3">
              <div class="card border-0 shadow-sm rounded-3 h-100 chart-card">
                <div class="card-header bg-white border-0 pt-3 pb-0 px-3">
                  <h6 class="fw-bold text-dark mb-0 small"><i class="bi bi-calendar-event text-warning-emphasis me-1"></i>3. Próximos Vencimientos</h6>
                  <small class="text-muted" style="font-size: 0.72rem;">Certificados y EMOs por caducar (90d)</small>
                </div>
                <div class="card-body pt-2 pb-3 px-3">
                  <div class="chart-box-lg">
                    <canvas id="chartUpcomingTimeline"></canvas>
                  </div>
                </div>
              </div>
            </div>

            <!-- Gráfico 5 -->
            <div class="col-12 col-md-6 col-xl-4">
              <div class="card border-0 shadow-sm rounded-3 h-100 chart-card">
                <div class="card-header bg-white border-0 pt-3 pb-0 px-3">
                  <h6 class="fw-bold text-dark mb-0 small"><i class="bi bi-person-workspace text-danger me-1"></i>5. Top 10 Cargos con Mayor Brecha</h6>
                  <small class="text-muted" style="font-size: 0.72rem;">Vencidos + Por vencer (clic para filtrar cargo)</small>
                </div>
                <div class="card-body pt-2 pb-3 px-3">
                  <div class="chart-box-lg">
                    <canvas id="chartTopRolesGap"></canvas>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- 4 Tarjetas KPI -->
        <div class="row g-3 mb-4">
          <div class="col-6 col-xl-3">
            <div class="card shadow-sm h-100 stat-card stat-top-primary" onclick="filtrarPorTarjeta('')">
              <div class="card-body d-flex align-items-center justify-content-between p-3">
                <div>
                  <div class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem;">Personal Evaluado</div>
                  <div class="fs-2 fw-bold text-dark lh-sm my-1" id="statWorkers">-</div>
                  <small class="text-muted" id="statTotal">- certificados activos</small>
                </div>
                <div class="kpi-icon-circle bg-primary bg-opacity-10 text-primary">
                  <i class="bi bi-people-fill"></i>
                </div>
              </div>
            </div>
          </div>

          <div class="col-6 col-xl-3">
            <div class="card shadow-sm h-100 stat-card stat-top-success" onclick="filtrarPorTarjeta('ALL_VIGENTE')">
              <div class="card-body d-flex align-items-center justify-content-between p-3">
                <div>
                  <div class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem;">Cursos Vigentes</div>
                  <div class="fs-2 fw-bold text-success lh-sm my-1" id="statVigentes">-</div>
                  <small class="text-muted">Más de 30 días restantes</small>
                </div>
                <div class="kpi-icon-circle bg-success bg-opacity-10 text-success">
                  <i class="bi bi-check-circle"></i>
                </div>
              </div>
            </div>
          </div>

          <div class="col-6 col-xl-3">
            <div class="card shadow-sm h-100 stat-card stat-top-warning" onclick="filtrarPorTarjeta('HAS_POR_VENCER')">
              <div class="card-body d-flex align-items-center justify-content-between p-3">
                <div>
                  <div class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem;">Por Vencer (≤30d)</div>
                  <div class="fs-2 fw-bold text-warning-emphasis lh-sm my-1" id="statPorVencer">-</div>
                  <small class="text-muted">Clic para ver afectados</small>
                </div>
                <div class="kpi-icon-circle bg-warning bg-opacity-15 text-warning-emphasis">
                  <i class="bi bi-exclamation-triangle"></i>
                </div>
              </div>
            </div>
          </div>

          <div class="col-6 col-xl-3">
            <div class="card shadow-sm h-100 stat-card stat-top-danger" onclick="filtrarPorTarjeta('HAS_VENCIDO')">
              <div class="card-body d-flex align-items-center justify-content-between p-3">
                <div>
                  <div class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem;">Cursos Vencidos</div>
                  <div class="fs-2 fw-bold text-danger lh-sm my-1" id="statVencidos">-</div>
                  <small class="text-muted">Clic para ver afectados</small>
                </div>
                <div class="kpi-icon-circle bg-danger bg-opacity-10 text-danger">
                  <i class="bi bi-x-octagon"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- PANEL DE FILTROS DESTACADO -->
        <div class="filter-panel-highlighted p-3 p-md-4 mb-4">
          <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
            <span class="filter-badge-title">
              <i class="bi bi-funnel-fill"></i> FILTROS DE BÚSQUEDA
            </span>
            <div id="activeFilterPillsContainer" class="d-flex align-items-center flex-wrap gap-2"></div>
          </div>

          <div class="row g-2 g-md-3 align-items-end">
            <div class="col-12 col-lg-3">
              <label for="searchInput" class="form-label fw-semibold small text-dark mb-1">
                Buscar por DNI, Apellidos o Cargo
              </label>
              <div class="input-group input-group-sm">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" class="form-control bg-white" id="searchInput" placeholder="Ej. 80119625, ACOSTA..." autocomplete="off" />
              </div>
            </div>

            <div class="col-12 col-md-4 col-lg-2">
              <label for="unidad2Filter" class="form-label fw-semibold small text-dark mb-1">
                Filtrar por Unidad 2
              </label>
              <select class="form-select form-select-sm bg-white" id="unidad2Filter">
                <option value="">Todas las unidades</option>
              </select>
            </div>

            <div class="col-12 col-md-4 col-lg-2">
              <label for="courseCatalogFilter" class="form-label fw-semibold small text-dark mb-1">
                Capacitación (ISEM)
              </label>
              <select class="form-select form-select-sm bg-white" id="courseCatalogFilter">
                <option value="">Todas las capacitaciones</option>
              </select>
            </div>

            <div class="col-12 col-md-4 col-lg-3">
              <label for="workerStatusFilter" class="form-label fw-semibold small text-dark mb-1">
                Filtrar Personal por Situación
              </label>
              <select class="form-select form-select-sm bg-white" id="workerStatusFilter">
                <option value="">Todos los trabajadores</option>
                <option value="ALL_VIGENTE">100% al día (Sin vencidos ni por vencer)</option>
                <option value="HAS_POR_VENCER">Con cursos por vencer (≤30d)</option>
                <option value="HAS_VENCIDO">Con cursos vencidos</option>
                <option value="HAS_EMO_VENCIDO">Con EMO vencido o por vencer</option>
                <option value="HAS_MISSING">Con capacitaciones faltantes del catálogo</option>
              </select>
            </div>

            <div class="col-12 col-lg-2 d-flex gap-2">
              <button class="btn btn-outline-secondary btn-sm bg-white fw-semibold flex-fill" id="btnClear" type="button" title="Limpiar todos los filtros y ordenamientos">
                <i class="bi bi-eraser-fill me-1"></i>Limpiar
              </button>
              <button class="btn btn-mys-green btn-sm fw-semibold flex-fill" id="btnExportExcelIsem" type="button" onclick="descargarReporteExcelIsem()" title="Descargar reporte filtrado en Excel (.xlsx)">
                <i class="bi bi-file-earmark-excel-fill me-1"></i>Excel
              </button>
            </div>
          </div>

          <hr class="my-3 opacity-25">

          <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" role="switch" id="switchActiveWorkers">
              <label class="form-check-label small fw-semibold text-dark" for="switchActiveWorkers">
                Mostrar solo personal vigente en Tareo (<code>VIGENCIA = SI</code>)
              </label>
            </div>

            <div class="d-flex align-items-center gap-3 flex-wrap small text-muted">
              <span><span class="matrix-status-dot matrix-dot-vigente me-1"><i class="bi bi-check"></i></span>Vigente</span>
              <span><span class="matrix-status-dot matrix-dot-porvencer me-1"><i class="bi bi-exclamation"></i></span>Por vencer (≤30d)</span>
              <span><span class="matrix-status-dot matrix-dot-vencido me-1"><i class="bi bi-x"></i></span>Vencido</span>
              <span class="ms-1 text-primary fw-semibold"><i class="bi bi-hand-index-thumb me-1"></i>Clic en una fila para ver ficha consolidada y PDFs</span>
            </div>
          </div>
        </div>

        <!-- Tabla Matriz -->
        <div class="matrix-card shadow-sm">
          <div class="matrix-table-wrap">
            <table class="table table-hover align-middle mb-0">
              <thead class="matrix-thead">
                <tr>
                  <th class="ps-3">
                    <button type="button" class="th-interactive-btn th-worker-btn" id="thBtn_nombre" onclick="toggleColumnMenu(event, 'nombre')">
                      <span>Trabajador</span>
                      <span class="col-indicator-badge" id="thBadge_nombre"><i class="bi bi-arrow-up"></i> <i class="bi bi-funnel"></i></span>
                    </button>
                  </th>
                  <th class="text-center">
                    <button type="button" class="th-interactive-btn" id="thBtn_emo" onclick="toggleColumnMenu(event, 'emo')">
                      <i class="bi bi-heart-pulse-fill matrix-icon"></i>
                      <span class="th-label-row">EMO <span class="col-indicator-badge" id="thBadge_emo"><i class="bi bi-funnel"></i></span></span>
                    </button>
                  </th>
                  <th class="text-center">
                    <button type="button" class="th-interactive-btn" id="thBtn_induccionGeneral" onclick="toggleColumnMenu(event, 'induccionGeneral')">
                      <i class="bi bi-clipboard-check-fill matrix-icon"></i>
                      <span class="th-label-row">Inducción General <span class="col-indicator-badge" id="thBadge_induccionGeneral"><i class="bi bi-funnel"></i></span></span>
                    </button>
                  </th>
                  <th class="text-center">
                    <button type="button" class="th-interactive-btn" id="thBtn_lototo" onclick="toggleColumnMenu(event, 'lototo')">
                      <i class="bi bi-lock-fill matrix-icon"></i>
                      <span class="th-label-row">LOTOTO <span class="col-indicator-badge" id="thBadge_lototo"><i class="bi bi-funnel"></i></span></span>
                    </button>
                  </th>
                  <th class="text-center">
                    <button type="button" class="th-interactive-btn" id="thBtn_altura" onclick="toggleColumnMenu(event, 'altura')">
                      <i class="bi bi-ladder matrix-icon"></i>
                      <span class="th-label-row">Altura <span class="col-indicator-badge" id="thBadge_altura"><i class="bi bi-funnel"></i></span></span>
                    </button>
                  </th>
                  <th class="text-center">
                    <button type="button" class="th-interactive-btn" id="thBtn_ec" onclick="toggleColumnMenu(event, 'ec')">
                      <svg class="matrix-svg-icon" viewBox="0 0 24 20" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 17.5h20"/>
                        <path d="M3.5 17.5c0.4-3 1.2-4.5 2.5-5.5 0.9-0.7 1.1-2.5 1.7-4.5 0.6-1.8 1.8-2.8 3.1-4.2 0.7-0.7 1.7-0.7 2.4 0 1.3 1.4 2.5 2.4 3.1 4.2 0.6 2 0.8 3.8 1.7 4.5 1.3 1 2.1 2.5 2.5 5.5"/>
                        <path d="M8.8 17.5v-4.2a3.2 3.2 0 0 1 6.4 0v4.2"/>
                      </svg>
                      <span class="th-label-row">E. Confin. <span class="col-indicator-badge" id="thBadge_ec"><i class="bi bi-funnel"></i></span></span>
                    </button>
                  </th>
                  <th class="text-center">
                    <button type="button" class="th-interactive-btn" id="thBtn_caliente" onclick="toggleColumnMenu(event, 'caliente')">
                      <i class="bi bi-fire matrix-icon"></i>
                      <span class="th-label-row">Caliente <span class="col-indicator-badge" id="thBadge_caliente"><i class="bi bi-funnel"></i></span></span>
                    </button>
                  </th>
                  <th class="text-center">
                    <button type="button" class="th-interactive-btn" id="thBtn_izaje" onclick="toggleColumnMenu(event, 'izaje')">
                      <i class="bi bi-diagram-2-fill matrix-icon"></i>
                      <span class="th-label-row">Izaje <span class="col-indicator-badge" id="thBadge_izaje"><i class="bi bi-funnel"></i></span></span>
                    </button>
                  </th>
                  <th class="text-center">
                    <button type="button" class="th-interactive-btn" id="thBtn_tecles" onclick="toggleColumnMenu(event, 'tecles')">
                      <i class="bi bi-gear-wide-connected matrix-icon"></i>
                      <span class="th-label-row">Tecles <span class="col-indicator-badge" id="thBadge_tecles"><i class="bi bi-funnel"></i></span></span>
                    </button>
                  </th>
                  <th class="text-center">
                    <button type="button" class="th-interactive-btn" id="thBtn_polipastos" onclick="toggleColumnMenu(event, 'polipastos')">
                      <i class="bi bi-link-45deg matrix-icon"></i>
                      <span class="th-label-row">Polipastos <span class="col-indicator-badge" id="thBadge_polipastos"><i class="bi bi-funnel"></i></span></span>
                    </button>
                  </th>
                  <th class="text-center">
                    <button type="button" class="th-interactive-btn" id="thBtn_induccionMinera" onclick="toggleColumnMenu(event, 'induccionMinera')">
                      <i class="bi bi-person-badge-fill matrix-icon"></i>
                      <span class="th-label-row">Inducción Minera <span class="col-indicator-badge" id="thBadge_induccionMinera"><i class="bi bi-funnel"></i></span></span>
                    </button>
                  </th>
                  <th class="text-center pe-3">
                    <i class="bi bi-card-image matrix-icon"></i>
                    Const.
                  </th>
                </tr>
              </thead>
              <tbody id="workersTableBody" class="matrix-tbody small bg-white">
                <tr>
                  <td colspan="12" class="text-center py-5 text-muted">
                    <div class="spinner-border spinner-border-sm text-success me-2" role="status"></div>
                    Cargando matriz de personal y EMO...
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-3 text-muted small flex-wrap gap-2">
          <span id="catalogInfoNote"></span>
          <span>Mostrando <strong id="statFilteredWorkers">0</strong> trabajadores</span>
        </div>
      </div>

      <!-- VISTA 2: PERFIL INDIVIDUAL CONSOLIDADO DEL TRABAJADOR -->
      <div id="workerDetailView" class="d-none">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
          <button type="button" class="btn btn-outline-dark btn-sm fw-semibold rounded-pill px-3 bg-white" onclick="volverAlListado()">
            <i class="bi bi-arrow-left me-1"></i>Volver a la matriz de personal
          </button>

          <div class="d-flex align-items-center gap-3 flex-wrap">
            <button type="button" class="btn btn-mys-green btn-sm fw-semibold rounded-pill px-3 shadow-sm" onclick="generarConstanciaImagen(selectedWorkerDni)">
              <i class="bi bi-card-image me-1"></i>Generar Constancia Alto Riesgo (PNG)
            </button>

            <div class="form-check form-switch mb-0">
              <input class="form-check-input" type="checkbox" role="switch" id="switchDetailLatestOnly" checked>
              <label class="form-check-label small fw-medium text-dark" for="switchDetailLatestOnly">
                Ocultar cursos antiguos ya revalidados
              </label>
            </div>
          </div>
        </div>

        <div id="workerExpiredAlertBox" class="d-none mb-4"></div>

        <div class="card border-0 shadow-sm rounded-3 mb-4 border-start border-success border-4">
          <div class="card-body p-3 p-md-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
              <div class="d-flex align-items-center gap-3">
                <div class="position-relative flex-shrink-0">
                  <img id="detailPhoto" src="" alt="Foto trabajador"
                       class="rounded-3 border shadow-sm worker-avatar-lg d-none"
                       title="Clic para ampliar fotografía">
                  <div id="detailPhotoFallback"
                       class="bg-success text-white rounded-3 d-flex align-items-center justify-content-center shadow-sm"
                       style="width: 84px; height: 84px;">
                    <i class="bi bi-person-vcard-fill fs-1"></i>
                  </div>
                </div>

                <div>
                  <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h2 class="h4 fw-bold mb-0 text-dark" id="detailName">TRABAJADOR</h2>
                    <span class="badge bg-dark font-monospace fs-6" id="detailDni">DNI: -</span>
                    <span id="detailUnidad2Badge"></span>
                    <span id="detailVigenciaBadge"></span>
                  </div>
                  <div class="text-secondary mt-1 fw-medium" id="detailJobInfo">-</div>
                  <div class="d-flex flex-wrap gap-3 small text-muted mt-2" id="detailExtraInfo"></div>
                </div>
              </div>

              <div class="d-flex gap-2 flex-wrap" id="detailSummaryPills"></div>
            </div>
          </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
          <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="small fw-semibold text-secondary">
              <i class="bi bi-funnel-fill text-success me-1"></i>Filtrar todas las capacitaciones de este trabajador (ISEM, Industry/Admin y Faltantes):
            </span>
            <div class="input-group input-group-sm" style="width: 300px; max-width: 100%;">
              <span class="input-group-text bg-light"><i class="bi bi-search text-muted"></i></span>
              <input type="text" class="form-control" id="detailCourseSearchInput" placeholder="Ej. altura, iperc, manejo, horno..." autocomplete="off">
              <button class="btn btn-outline-secondary d-none" type="button" id="btnClearDetailSearch" title="Limpiar búsqueda">
                <i class="bi bi-x"></i>
              </button>
            </div>
          </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
          <div class="card-header bg-white py-3 px-3 px-md-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-patch-check-fill text-success fs-5"></i>
              <div>
                <h5 class="mb-0 fw-bold text-dark fs-6">Capacitaciones Registradas (ISEM)</h5>
                <small class="text-muted">Certificados oficiales ISEM con respaldo PDF descargable</small>
              </div>
            </div>
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3" id="detailCompletedCount">0 cursos</span>
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light text-uppercase small text-secondary">
                <tr>
                  <th class="ps-3">Capacitación (Catálogo ISEM)</th>
                  <th>Emisión</th>
                  <th>Vencimiento</th>
                  <th>Estado</th>
                  <th class="text-center">Nota</th>
                  <th class="text-end pe-3">Certificado</th>
                </tr>
              </thead>
              <tbody id="detailCoursesBody" class="small"></tbody>
            </table>
          </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4 border-start border-info border-4">
          <div class="card-header bg-white py-3 px-3 px-md-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-award-fill text-info-emphasis fs-5"></i>
              <div>
                <h5 class="mb-0 fw-bold text-dark fs-6">Capacitaciones Industry / Administración (SharePoint)</h5>
                <small class="text-muted">Cruce automático por DNI con la hoja CUADRO de Administración / Industry</small>
              </div>
            </div>
            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-3" id="detailIndustryCount">0 cursos</span>
          </div>
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light text-uppercase small text-secondary">
                <tr>
                  <th class="ps-3">Tipo de Capacitación (Industry / Admin)</th>
                  <th>Empresa Certificadora</th>
                  <th>Obs. ISEM</th>
                  <th>Emisión</th>
                  <th>Vencimiento</th>
                  <th class="pe-3">Estado</th>
                </tr>
              </thead>
              <tbody id="detailIndustryBody" class="small"></tbody>
            </table>
          </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
          <div class="card-header bg-white py-3 px-3 px-md-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-exclamation-diamond-fill text-warning-emphasis fs-5"></i>
              <div>
                <h5 class="mb-0 fw-bold text-dark fs-6">Capacitaciones No Llevadas / Pendientes del Catálogo ISEM</h5>
                <small class="text-muted">Comparado contra el catálogo general de cursos ISEM registrados en el sistema</small>
              </div>
            </div>
            <span class="badge bg-secondary-subtle text-dark border rounded-pill px-3" id="detailMissingCount">0 faltantes</span>
          </div>
          <div class="card-body p-3 p-md-4" id="detailMissingContainer"></div>
        </div>
      </div>
    </div>

    <!-- MÓDULO 2: CAPACITACIONES INDUSTRY / ADMINISTRACIÓN -->
    <div id="moduleIndustry" class="d-none">
      <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
        <div class="card-body p-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
          <div class="d-flex align-items-center gap-3">
            <button type="button" class="btn btn-white bg-white border shadow-sm d-none d-lg-inline-flex align-items-center justify-content-center" onclick="toggleSidebar()" title="Mostrar / ocultar menú lateral">
              <i class="bi bi-list fs-5"></i>
            </button>
            <div class="bg-info bg-opacity-10 text-info-emphasis rounded-3 p-2 px-3">
              <i class="bi bi-cloud-arrow-down-fill fs-4"></i>
            </div>
            <div>
              <h5 class="mb-0 fw-bold text-dark fs-6">Lista de Capacitaciones - Administración / Industry</h5>
              <small class="text-muted" id="indSyncStatus">Conectado a hoja CUADRO de SharePoint</small>
            </div>
          </div>

          <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="https://myscia-my.sharepoint.com/:x:/g/personal/administrador_condorcocha_myssa_com_pe/IQBsIzBnnOJHRYCqpG7z8HcKAT9R7G3oksioxtTrSQuqZs8?e=2zSaqj"
               target="_blank" class="btn btn-outline-secondary btn-sm fw-semibold">
              <i class="bi bi-box-arrow-up-right me-1"></i>Abrir SharePoint
            </a>
            <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnSyncSharePoint" onclick="loadIndustryData(true)">
              <i class="bi bi-arrow-repeat me-1"></i>Sincronizar ahora
            </button>
            <label class="btn btn-outline-dark btn-sm fw-semibold mb-0" title="Subir archivo Excel manualmente si SharePoint bloquea la descarga directa">
              <i class="bi bi-upload me-1"></i>Subir .xlsx
              <input type="file" id="manualXlsxInput" accept=".xlsx" class="d-none">
            </label>
            <button type="button" class="btn btn-mys-green btn-sm fw-semibold" onclick="descargarReporteExcelIndustry()" title="Descargar tabla filtrada en Excel (.xlsx)">
              <i class="bi bi-file-earmark-excel-fill me-1"></i>Descargar Excel
            </button>
          </div>
        </div>
      </div>

      <div class="alert alert-warning d-none shadow-sm border-0 rounded-3" id="indWarningBox"></div>

      <!-- KPIs Industry -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
          <div class="card shadow-sm h-100 stat-card stat-top-primary" onclick="filtrarIndustryTarjeta('')">
            <div class="card-body d-flex align-items-center justify-content-between p-3">
              <div>
                <div class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem;">Total Registros</div>
                <div class="fs-2 fw-bold text-dark lh-sm my-1" id="indStatTotal">-</div>
                <small class="text-muted" id="indStatWorkers">- trabajadores</small>
              </div>
              <div class="kpi-icon-circle bg-primary bg-opacity-10 text-primary">
                <i class="bi bi-journal-check"></i>
              </div>
            </div>
          </div>
        </div>
        <div class="col-6 col-xl-3">
          <div class="card shadow-sm h-100 stat-card stat-top-success" onclick="filtrarIndustryTarjeta('VIGENTE')">
            <div class="card-body d-flex align-items-center justify-content-between p-3">
              <div>
                <div class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem;">Vigentes</div>
                <div class="fs-2 fw-bold text-success lh-sm my-1" id="indStatVigentes">-</div>
                <small class="text-muted">Más de 30 días restantes</small>
              </div>
              <div class="kpi-icon-circle bg-success bg-opacity-10 text-success">
                <i class="bi bi-check-circle"></i>
              </div>
            </div>
          </div>
        </div>
        <div class="col-6 col-xl-3">
          <div class="card shadow-sm h-100 stat-card stat-top-warning" onclick="filtrarIndustryTarjeta('POR_VENCER')">
            <div class="card-body d-flex align-items-center justify-content-between p-3">
              <div>
                <div class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem;">Por Vencer (≤30d)</div>
                <div class="fs-2 fw-bold text-warning-emphasis lh-sm my-1" id="indStatPorVencer">-</div>
                <small class="text-muted">Próximos a caducar</small>
              </div>
              <div class="kpi-icon-circle bg-warning bg-opacity-15 text-warning-emphasis">
                <i class="bi bi-exclamation-triangle"></i>
              </div>
            </div>
          </div>
        </div>
        <div class="col-6 col-xl-3">
          <div class="card shadow-sm h-100 stat-card stat-top-danger" onclick="filtrarIndustryTarjeta('VENCIDO')">
            <div class="card-body d-flex align-items-center justify-content-between p-3">
              <div>
                <div class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem;">Vencidos</div>
                <div class="fs-2 fw-bold text-danger lh-sm my-1" id="indStatVencidos">-</div>
                <small class="text-muted">Plazo expirado</small>
              </div>
              <div class="kpi-icon-circle bg-danger bg-opacity-10 text-danger">
                <i class="bi bi-x-octagon"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="filter-panel-highlighted p-3 p-md-4 mb-4">
        <div class="row g-3 align-items-end">
          <div class="col-12 col-lg-4">
            <label for="indSearchInput" class="form-label fw-semibold small text-dark mb-1">Buscar por DNI o Apellidos y Nombres</label>
            <div class="input-group input-group-sm">
              <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
              <input type="text" class="form-control bg-white" id="indSearchInput" placeholder="Ej. 41775553 o ESPINOZA..." autocomplete="off">
            </div>
          </div>
          <div class="col-12 col-md-4 col-lg-3">
            <label for="indCourseFilter" class="form-label fw-semibold small text-dark mb-1">Tipo de Capacitación</label>
            <select class="form-select form-select-sm bg-white" id="indCourseFilter"><option value="">Todas las capacitaciones</option></select>
          </div>
          <div class="col-6 col-md-4 col-lg-3">
            <label for="indCompanyFilter" class="form-label fw-semibold small text-dark mb-1">Empresa Certificadora</label>
            <select class="form-select form-select-sm bg-white" id="indCompanyFilter"><option value="">Todas las empresas</option></select>
          </div>
          <div class="col-6 col-md-4 col-lg-2">
            <label for="indStatusFilter" class="form-label fw-semibold small text-dark mb-1">Vigencia Fecha</label>
            <select class="form-select form-select-sm bg-white" id="indStatusFilter">
              <option value="">Todos</option>
              <option value="VIGENTE">Vigentes</option>
              <option value="POR_VENCER">Por vencer (≤30d)</option>
              <option value="VENCIDO">Vencidos</option>
            </select>
          </div>
        </div>
        <hr class="my-3 opacity-25">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
          <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="indOnlyActiveSwitch">
            <label class="form-check-label small fw-semibold text-dark" for="indOnlyActiveSwitch">Ocultar personal <code>RETIRADO</code> en hoja Excel</label>
          </div>
          <button type="button" class="btn btn-outline-secondary btn-sm bg-white fw-semibold px-3" id="indBtnClear">
            <i class="bi bi-eraser-fill me-1"></i>Limpiar
          </button>
        </div>
      </div>

      <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light text-uppercase small text-secondary">
              <tr>
                <th class="ps-3">DNI</th>
                <th>Apellidos y Nombres</th>
                <th>Tipo de Capacitación (Industry)</th>
                <th>Obs. ISEM</th>
                <th>Empresa</th>
                <th>Emisión</th>
                <th>Vencimiento</th>
                <th>Estado Fecha</th>
                <th class="text-center pe-3">Condición</th>
              </tr>
            </thead>
            <tbody id="indTableBody" class="small">
              <tr><td colspan="9" class="text-center py-5 text-muted">Selecciona esta pestaña para cargar las capacitaciones de SharePoint...</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="d-flex justify-content-end mt-3 text-muted small">
        <span>Mostrando <strong id="indStatFiltered">0</strong> registros</span>
      </div>
    </div>
  </main>
</div>

<!-- Popover Global Flotante -->
<div id="columnPopoverMenu" class="col-popover-menu d-none" onclick="event.stopPropagation()"></div>

<!-- Modales (PDF, Fotografía, Constancia PNG) -->
<div class="modal fade" id="pdfModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
      <div class="modal-header bg-dark text-white py-2 px-3">
        <div class="text-truncate pe-2">
          <h6 class="modal-title mb-0 text-truncate" id="modalPdfTitle">Certificado PDF</h6>
          <small class="text-white-50" id="modalPdfSubtitle">-</small>
        </div>
        <div class="d-flex align-items-center gap-2 ms-auto">
          <div class="btn-group btn-group-sm">
            <button type="button" class="btn btn-outline-light" id="btnPrevPdf" title="Anterior"><i class="bi bi-chevron-left"></i></button>
            <button type="button" class="btn btn-outline-light" id="btnNextPdf" title="Siguiente"><i class="bi bi-chevron-right"></i></button>
          </div>
          <a href="#" id="modalDownloadBtn" download class="btn btn-primary btn-sm fw-semibold"><i class="bi bi-download me-1"></i>Descargar</a>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
      </div>
      <div class="modal-body p-0 bg-dark"><iframe id="pdfIframe" class="pdf-frame" src=""></iframe></div>
    </div>
  </div>
</div>

<div class="modal fade" id="photoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-sm modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
      <div class="modal-header bg-dark text-white py-2 px-3">
        <h6 class="modal-title mb-0 text-truncate small" id="photoModalTitle">Fotografía</h6>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body p-2 bg-light text-center"><img id="photoModalImg" src="" alt="Fotografía ampliada" class="img-fluid rounded-3 shadow-sm"></div>
      <div class="modal-footer py-2 px-3 bg-white justify-content-between">
        <small class="text-muted font-monospace" id="photoModalDni"></small>
        <a id="photoModalDownload" href="#" download class="btn btn-primary btn-sm"><i class="bi bi-download me-1"></i>Descargar</a>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="constanciaModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
      <div class="modal-header bg-dark text-white py-2 px-3">
        <div class="d-flex align-items-center gap-2 text-truncate">
          <i class="bi bi-card-image text-success fs-5"></i>
          <h6 class="modal-title mb-0 text-truncate" id="constanciaModalTitle">Constancia de Capacitaciones de Alto Riesgo</h6>
        </div>
        <div class="d-flex align-items-center gap-2 ms-auto">
          <a id="constanciaDownloadBtn" href="#" download="Constancia.png" class="btn btn-mys-green btn-sm fw-semibold"><i class="bi bi-download me-1"></i>Descargar Imagen (PNG)</a>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
      </div>
      <div class="modal-body p-3 bg-secondary bg-opacity-10 text-center">
        <div id="constanciaSpinner" class="py-5 text-muted">
          <div class="spinner-border text-success mb-2" role="status"></div>
          <div class="small">Generando imagen de constancia...</div>
        </div>
        <img id="constanciaPreviewImg" src="" alt="Constancia de Alto Riesgo" class="img-fluid rounded-3 shadow border d-none" style="max-height: 75vh;">
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="js/analytics.js?v=1.0"></script>
<script src="js/worker-detail.js?v=1.0"></script>
<script src="js/industry.js?v=1.0"></script>
<script src="js/app.js?v=1.0"></script>
</body>
</html>