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
  <title>Portal de Certificados | MYS</title>
  <link rel="icon" type="image/png" href="img/LOGO-2.png">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
  <style>
    body { background-color: #f1f5f9; }
    .navbar-custom { background-color: #0f172a; }
    .navbar-logo-wrap {
      width: 42px;
      height: 42px;
      background-color: #ffffff;
      border-radius: 50%;
      padding: 3px;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
      flex-shrink: 0;
    }
    .navbar-logo-wrap img {
      width: 100%;
      height: 100%;
      object-fit: contain;
    }
    .table > :not(caption) > * > * { vertical-align: middle; }
    .stat-card { cursor: pointer; transition: transform 0.15s ease, box-shadow 0.15s ease; }
    .stat-card:hover { transform: translateY(-2px); box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.08) !important; }
    .worker-row { cursor: pointer; transition: background-color 0.12s ease; }
    .pdf-frame { width: 100%; height: 75vh; border: none; background: #1e293b; }
    .worker-avatar-lg { width: 84px; height: 84px; object-fit: cover; cursor: pointer; }
    .missing-course-card { border-left: 3px solid #94a3b8; background-color: #f8fafc; transition: all 0.15s ease; }
    .missing-course-card:hover { background-color: #ffffff; border-left-color: #0d6efd; box-shadow: 0 2px 6px rgba(0,0,0,0.05); }
    .nav-module-btn { border-radius: 999px; font-weight: 600; font-size: 0.85rem; padding: 0.4rem 1rem; transition: all 0.15s; }
    .nav-module-btn.active { background-color: #2563eb; color: #fff; box-shadow: 0 2px 8px rgba(37,99,235,0.4); }
    .nav-module-btn:not(.active) { color: #cbd5e1; background-color: rgba(255,255,255,0.07); }
    .nav-module-btn:not(.active):hover { color: #fff; background-color: rgba(255,255,255,0.15); }

    /* Estilos de Matriz tipo Cuadro de Control */
    .matrix-thead th {
      background-color: #f5dde4 !important;
      color: #1e293b;
      font-weight: 700;
      font-size: 0.74rem;
      border-bottom: 2px solid #e5c3ce;
      white-space: nowrap;
      padding: 0.6rem 0.4rem;
    }
    .matrix-tbody td {
      padding: 0.55rem 0.4rem;
    }
    .matrix-icon {
      color: #b91c48;
      font-size: 0.95rem;
      display: block;
      line-height: 1.1;
      margin-bottom: 2px;
    }
    .matrix-svg-icon {
      display: block;
      width: 19px;
      height: 16px;
      margin: 0 auto 2px auto;
      color: #b91c48;
    }
    .matrix-status-dot {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 17px;
      height: 17px;
      border-radius: 50%;
      font-size: 0.65rem;
      color: #fff;
      vertical-align: middle;
      margin-left: 3px;
    }
    .matrix-dot-vigente { background-color: #16a34a; }
    .matrix-dot-porvencer { background-color: #f59e0b; }
    .matrix-dot-vencido { background-color: #dc2626; }
    .matrix-cell-date {
      font-size: 0.76rem;
      font-weight: 500;
      color: #334155;
      white-space: nowrap;
    }
  </style>
</head>
<body>

  <!-- Navbar Superior con Logo M&S y Menú de Módulos -->
  <nav class="navbar navbar-expand-lg navbar-dark navbar-custom shadow-sm sticky-top">
    <div class="container">
      <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="index.php" onclick="switchModule('isem'); volverAlListado(); return false;">
        <div class="navbar-logo-wrap">
          <img src="img/LOGO-2.png" alt="Logo M&S">
        </div>
        <div>
          <span class="d-block lh-1">Portal Capacitaciones</span>
          <small class="text-white-50 fw-normal" style="font-size: 0.72rem;">Mantenimiento y Supervisión S.A.</small>
        </div>
      </a>

      <!-- Menú de Navegación -->
      <div class="d-flex align-items-center gap-2 my-2 my-lg-0 mx-lg-4">
        <button type="button" class="btn btn-sm nav-module-btn active" id="navBtnIsem" onclick="switchModule('isem')">
          <i class="bi bi-shield-check me-1"></i>Certificados ISEM
        </button>
        <button type="button" class="btn btn-sm nav-module-btn" id="navBtnIndustry" onclick="switchModule('industry')">
          <i class="bi bi-award me-1"></i>Capacitaciones Industry / Admin
        </button>
      </div>

      <div class="d-flex align-items-center gap-2 gap-md-3 ms-auto flex-wrap">
        <span class="badge bg-secondary bg-opacity-25 text-light border border-secondary border-opacity-50 fw-normal py-2 px-3 rounded-pill d-none d-xl-inline-flex align-items-center gap-1" id="badgeUpdate">
          <i class="bi bi-clock-history"></i> Cargando...
        </span>

        <div class="d-flex align-items-center gap-2 text-white small bg-white bg-opacity-10 px-3 py-1 rounded-pill">
          <i class="bi bi-person-circle text-info"></i>
          <span class="fw-medium text-truncate" style="max-width: 170px;"><?= htmlspecialchars($_SESSION['nombre']) ?></span>
        </div>

        <a href="logout.php" class="btn btn-danger btn-sm fw-semibold rounded-pill px-3">
          <i class="bi bi-box-arrow-right me-1"></i>Salir
        </a>
      </div>
    </div>
  </nav>

  <main class="container-fluid px-2 px-xl-4 py-4">

    <!-- =================================================================== -->
    <!-- MÓDULO 1: CERTIFICADOS ISEM + EMO (MATRIZ + FICHA CONSOLIDADA)      -->
    <!-- =================================================================== -->
    <div id="moduleIsem">

      <!-- VISTA 1: DIRECTORIO DE PERSONAL EN FORMATO MATRIZ -->
      <div id="directoryView" class="container-fluid px-0">
        <div class="row g-3 mb-4">
          <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 border-start border-primary border-4 stat-card" onclick="filtrarPorTarjeta('')">
              <div class="card-body d-flex align-items-center justify-content-between p-3">
                <div>
                  <div class="text-uppercase text-muted fw-bold" style="font-size: 0.72rem;">Personal Evaluado</div>
                  <div class="fs-3 fw-bold text-dark mt-1" id="statWorkers">-</div>
                  <small class="text-muted" id="statTotal">- certificados activos</small>
                </div>
                <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-2 p-md-3">
                  <i class="bi bi-people-fill fs-4"></i>
                </div>
              </div>
            </div>
          </div>

          <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 border-start border-success border-4 stat-card" onclick="filtrarPorTarjeta('ALL_VIGENTE')">
              <div class="card-body d-flex align-items-center justify-content-between p-3">
                <div>
                  <div class="text-uppercase text-muted fw-bold" style="font-size: 0.72rem;">Cursos Vigentes</div>
                  <div class="fs-3 fw-bold text-success mt-1" id="statVigentes">-</div>
                  <small class="text-muted">Más de 30 días restantes</small>
                </div>
                <div class="bg-success bg-opacity-10 text-success rounded-3 p-2 p-md-3">
                  <i class="bi bi-check-circle-fill fs-4"></i>
                </div>
              </div>
            </div>
          </div>

          <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 border-start border-warning border-4 stat-card" onclick="filtrarPorTarjeta('HAS_POR_VENCER')">
              <div class="card-body d-flex align-items-center justify-content-between p-3">
                <div>
                  <div class="text-uppercase text-muted fw-bold" style="font-size: 0.72rem;">Por Vencer (≤30d)</div>
                  <div class="fs-3 fw-bold text-warning-emphasis mt-1" id="statPorVencer">-</div>
                  <small class="text-muted">Clic para ver afectados</small>
                </div>
                <div class="bg-warning bg-opacity-10 text-warning-emphasis rounded-3 p-2 p-md-3">
                  <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                </div>
              </div>
            </div>
          </div>

          <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 h-100 border-start border-danger border-4 stat-card" onclick="filtrarPorTarjeta('HAS_VENCIDO')">
              <div class="card-body d-flex align-items-center justify-content-between p-3">
                <div>
                  <div class="text-uppercase text-muted fw-bold" style="font-size: 0.72rem;">Cursos Vencidos</div>
                  <div class="fs-3 fw-bold text-danger mt-1" id="statVencidos">-</div>
                  <small class="text-muted">Clic para ver afectados</small>
                </div>
                <div class="bg-danger bg-opacity-10 text-danger rounded-3 p-2 p-md-3">
                  <i class="bi bi-x-octagon-fill fs-4"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Panel de Búsqueda de Personal, Unidad 2 y Capacitación -->
        <div class="card border-0 shadow-sm rounded-3 mb-4">
          <div class="card-body p-3 p-md-4">
            <div class="row g-3 align-items-end">
              <div class="col-12 col-lg-3">
                <label for="searchInput" class="form-label fw-semibold small text-secondary">
                  Buscar por DNI, Apellidos o Cargo
                </label>
                <div class="input-group">
                  <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                  <input type="text" class="form-control" id="searchInput" placeholder="Ej. 80119625, ACOSTA..." autocomplete="off" />
                </div>
              </div>

              <div class="col-12 col-md-4 col-lg-2">
                <label for="unidad2Filter" class="form-label fw-semibold small text-secondary">
                  Filtrar por Unidad 2
                </label>
                <select class="form-select" id="unidad2Filter">
                  <option value="">Todas las unidades</option>
                </select>
              </div>

              <div class="col-12 col-md-4 col-lg-2">
                <label for="courseCatalogFilter" class="form-label fw-semibold small text-secondary">
                  Capacitación (ISEM)
                </label>
                <select class="form-select" id="courseCatalogFilter">
                  <option value="">Todas las capacitaciones</option>
                </select>
              </div>

              <div class="col-12 col-md-4 col-lg-3">
                <label for="workerStatusFilter" class="form-label fw-semibold small text-secondary">
                  Filtrar Personal por Situación
                </label>
                <select class="form-select" id="workerStatusFilter">
                  <option value="">Todos los trabajadores</option>
                  <option value="ALL_VIGENTE">100% al día (Sin vencidos ni por vencer)</option>
                  <option value="HAS_POR_VENCER">Con cursos por vencer (≤30d)</option>
                  <option value="HAS_VENCIDO">Con cursos vencidos</option>
                  <option value="HAS_EMO_VENCIDO">Con EMO vencido o por vencer</option>
                  <option value="HAS_MISSING">Con capacitaciones faltantes del catálogo</option>
                </select>
              </div>

              <div class="col-12 col-lg-2 d-flex gap-2">
                <button class="btn btn-outline-secondary fw-semibold flex-fill" id="btnClear" type="button" title="Limpiar filtros">
                  <i class="bi bi-eraser-fill me-1"></i>Limpiar
                </button>
                <button class="btn btn-success fw-semibold flex-fill" id="btnExportExcelIsem" type="button" onclick="descargarReporteExcelIsem()" title="Descargar reporte filtrado en Excel (.xlsx)">
                  <i class="bi bi-file-earmark-excel-fill me-1"></i>Excel
                </button>
              </div>
            </div>

            <hr class="my-3 text-muted opacity-25">

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="switchActiveWorkers">
                <label class="form-check-label small fw-medium text-dark" for="switchActiveWorkers">
                  Mostrar solo personal vigente en Tareo (<code>VIGENCIA = SI</code>)
                </label>
              </div>

              <div class="d-flex align-items-center gap-3 flex-wrap small text-muted">
                <span><span class="matrix-status-dot matrix-dot-vigente me-1"><i class="bi bi-check"></i></span>Vigente</span>
                <span><span class="matrix-status-dot matrix-dot-porvencer me-1"><i class="bi bi-exclamation"></i></span>Por vencer (≤30d)</span>
                <span><span class="matrix-status-dot matrix-dot-vencido me-1"><i class="bi bi-x"></i></span>Vencido</span>
                <span class="ms-2 text-primary fw-medium"><i class="bi bi-hand-index-thumb me-1"></i>Clic en una fila para ver ficha consolidada y PDFs</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Tabla Matriz -->
        <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="matrix-thead">
                <tr>
                  <th class="ps-3">Trabajador</th>
                  <th class="text-center">
                    <i class="bi bi-heart-pulse-fill matrix-icon"></i>
                    EMO
                  </th>
                  <th class="text-center">
                    <i class="bi bi-clipboard-check-fill matrix-icon"></i>
                    Inducción General
                  </th>
                  <th class="text-center">
                    <i class="bi bi-lock-fill matrix-icon"></i>
                    LOTOTO
                  </th>
                  <th class="text-center">
                    <i class="bi bi-ladder matrix-icon"></i>
                    Altura
                  </th>
                  <th class="text-center">
                    <svg class="matrix-svg-icon" viewBox="0 0 24 20" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                      <path d="M2 17.5h20"/>
                      <path d="M3.5 17.5c0.4-3 1.2-4.5 2.5-5.5 0.9-0.7 1.1-2.5 1.7-4.5 0.6-1.8 1.8-2.8 3.1-4.2 0.7-0.7 1.7-0.7 2.4 0 1.3 1.4 2.5 2.4 3.1 4.2 0.6 2 0.8 3.8 1.7 4.5 1.3 1 2.1 2.5 2.5 5.5"/>
                      <path d="M8.8 17.5v-4.2a3.2 3.2 0 0 1 6.4 0v4.2"/>
                    </svg>
                    E. Confin.
                  </th>
                  <th class="text-center">
                    <i class="bi bi-fire matrix-icon"></i>
                    Caliente
                  </th>
                  <th class="text-center">
                    <i class="bi bi-diagram-2-fill matrix-icon"></i>
                    Izaje
                  </th>
                  <th class="text-center">
                    <i class="bi bi-gear-wide-connected matrix-icon"></i>
                    Tecles
                  </th>
                  <th class="text-center">
                    <i class="bi bi-link-45deg matrix-icon"></i>
                    Polipastos
                  </th>
                  <th class="text-center">
                    <i class="bi bi-person-badge-fill matrix-icon"></i>
                    Inducción Minera
                  </th>
                  <th class="text-center pe-3">
                    <i class="bi bi-card-image matrix-icon"></i>
                    Constancia
                  </th>
                </tr>
              </thead>
              <tbody id="workersTableBody" class="matrix-tbody small bg-white">
                <tr>
                  <td colspan="12" class="text-center py-5 text-muted">
                    <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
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

      <!-- VISTA 2: PERFIL INDIVIDUAL CONSOLIDADO DEL TRABAJADOR (ISEM + INDUSTRY/ADMIN) -->
      <div id="workerDetailView" class="container d-none">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
          <button type="button" class="btn btn-outline-dark btn-sm fw-semibold rounded-pill px-3" onclick="volverAlListado()">
            <i class="bi bi-arrow-left me-1"></i>Volver a la matriz de personal
          </button>

          <div class="d-flex align-items-center gap-3 flex-wrap">
            <button type="button" class="btn btn-success btn-sm fw-semibold rounded-pill px-3 shadow-sm" onclick="generarConstanciaImagen(selectedWorkerDni)">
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

        <!-- ALERTA AUTOMÁTICA DE CAPACITACIONES VENCIDAS / POR VENCER (ISEM + EMO + INDUSTRY) -->
        <div id="workerExpiredAlertBox" class="d-none mb-4"></div>

        <!-- Tarjeta Cabecera del Trabajador -->
        <div class="card border-0 shadow-sm rounded-3 mb-4 border-start border-primary border-4">
          <div class="card-body p-3 p-md-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
              <div class="d-flex align-items-center gap-3">
                <div class="position-relative flex-shrink-0">
                  <img id="detailPhoto" src="" alt="Foto trabajador"
                       class="rounded-3 border shadow-sm worker-avatar-lg d-none"
                       title="Clic para ampliar fotografía">
                  <div id="detailPhotoFallback"
                       class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center shadow-sm"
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

        <!-- Barra de Buscador Unificado dentro de la Ficha -->
        <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
          <div class="card-body py-2 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="small fw-semibold text-secondary">
              <i class="bi bi-funnel-fill text-primary me-1"></i>Filtrar todas las capacitaciones de este trabajador (ISEM, Industry/Admin y Faltantes):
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

        <!-- BLOQUE 1: Capacitaciones Registradas (ISEM) -->
        <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4">
          <div class="card-header bg-white py-3 px-3 px-md-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-patch-check-fill text-success fs-5"></i>
              <div>
                <h5 class="mb-0 fw-bold text-dark fs-6">Capacitaciones Registradas (ISEM)</h5>
                <small class="text-muted">Certificados oficiales ISEM con respaldo PDF descargable</small>
              </div>
            </div>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3" id="detailCompletedCount">
              0 cursos
            </span>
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

        <!-- BLOQUE 2: Capacitaciones Industry / Administración (Cruce Consolidado SharePoint) -->
        <div class="card border-0 shadow-sm rounded-3 overflow-hidden mb-4 border-start border-info border-4">
          <div class="card-header bg-white py-3 px-3 px-md-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-award-fill text-info-emphasis fs-5"></i>
              <div>
                <h5 class="mb-0 fw-bold text-dark fs-6">Capacitaciones Industry / Administración (SharePoint)</h5>
                <small class="text-muted">Cruce automático por DNI con la hoja CUADRO de Administración / Industry</small>
              </div>
            </div>
            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle rounded-pill px-3" id="detailIndustryCount">
              0 cursos
            </span>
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

        <!-- BLOQUE 3: Capacitaciones No Llevadas (Catálogo ISEM) -->
        <div class="card border-0 shadow-sm rounded-3 overflow-hidden">
          <div class="card-header bg-white py-3 px-3 px-md-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-exclamation-diamond-fill text-warning-emphasis fs-5"></i>
              <div>
                <h5 class="mb-0 fw-bold text-dark fs-6">Capacitaciones No Llevadas / Pendientes del Catálogo ISEM</h5>
                <small class="text-muted">Comparado contra el catálogo general de cursos ISEM registrados en el sistema</small>
              </div>
            </div>
            <span class="badge bg-secondary-subtle text-dark border rounded-pill px-3" id="detailMissingCount">
              0 faltantes
            </span>
          </div>
          <div class="card-body p-3 p-md-4" id="detailMissingContainer"></div>
        </div>
      </div>

    </div>

    <!-- =================================================================== -->
    <!-- MÓDULO 2: CAPACITACIONES INDUSTRY / ADMINISTRACIÓN (SHAREPOINT)     -->
    <!-- =================================================================== -->
    <div id="moduleIndustry" class="container d-none">

      <div class="card border-0 shadow-sm rounded-3 mb-4 bg-white">
        <div class="card-body p-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
          <div class="d-flex align-items-center gap-3">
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
            <button type="button" class="btn btn-success btn-sm fw-semibold" onclick="descargarReporteExcelIndustry()" title="Descargar tabla filtrada en Excel (.xlsx)">
              <i class="bi bi-file-earmark-excel-fill me-1"></i>Descargar Excel
            </button>
          </div>
        </div>
      </div>

      <div class="alert alert-warning d-none shadow-sm border-0 rounded-3" id="indWarningBox"></div>

      <!-- KPIs Industry -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
          <div class="card border-0 shadow-sm rounded-3 h-100 border-start border-primary border-4 stat-card" onclick="filtrarIndustryTarjeta('')">
            <div class="card-body d-flex align-items-center justify-content-between p-3">
              <div>
                <div class="text-uppercase text-muted fw-bold" style="font-size: 0.72rem;">Total Registros</div>
                <div class="fs-3 fw-bold text-dark mt-1" id="indStatTotal">-</div>
                <small class="text-muted" id="indStatWorkers">- trabajadores</small>
              </div>
              <div class="bg-primary bg-opacity-10 text-primary rounded-3 p-2 p-md-3">
                <i class="bi bi-journal-check fs-4"></i>
              </div>
            </div>
          </div>
        </div>

        <div class="col-6 col-lg-3">
          <div class="card border-0 shadow-sm rounded-3 h-100 border-start border-success border-4 stat-card" onclick="filtrarIndustryTarjeta('VIGENTE')">
            <div class="card-body d-flex align-items-center justify-content-between p-3">
              <div>
                <div class="text-uppercase text-muted fw-bold" style="font-size: 0.72rem;">Vigentes</div>
                <div class="fs-3 fw-bold text-success mt-1" id="indStatVigentes">-</div>
                <small class="text-muted">Más de 30 días restantes</small>
              </div>
              <div class="bg-success bg-opacity-10 text-success rounded-3 p-2 p-md-3">
                <i class="bi bi-check-circle-fill fs-4"></i>
              </div>
            </div>
          </div>
        </div>

        <div class="col-6 col-lg-3">
          <div class="card border-0 shadow-sm rounded-3 h-100 border-start border-warning border-4 stat-card" onclick="filtrarIndustryTarjeta('POR_VENCER')">
            <div class="card-body d-flex align-items-center justify-content-between p-3">
              <div>
                <div class="text-uppercase text-muted fw-bold" style="font-size: 0.72rem;">Por Vencer (≤30d)</div>
                <div class="fs-3 fw-bold text-warning-emphasis mt-1" id="indStatPorVencer">-</div>
                <small class="text-muted">Próximos a caducar</small>
              </div>
              <div class="bg-warning bg-opacity-10 text-warning-emphasis rounded-3 p-2 p-md-3">
                <i class="bi bi-exclamation-triangle-fill fs-4"></i>
              </div>
            </div>
          </div>
        </div>

        <div class="col-6 col-lg-3">
          <div class="card border-0 shadow-sm rounded-3 h-100 border-start border-danger border-4 stat-card" onclick="filtrarIndustryTarjeta('VENCIDO')">
            <div class="card-body d-flex align-items-center justify-content-between p-3">
              <div>
                <div class="text-uppercase text-muted fw-bold" style="font-size: 0.72rem;">Vencidos</div>
                <div class="fs-3 fw-bold text-danger mt-1" id="indStatVencidos">-</div>
                <small class="text-muted">Plazo expirado</small>
              </div>
              <div class="bg-danger bg-opacity-10 text-danger rounded-3 p-2 p-md-3">
                <i class="bi bi-x-octagon-fill fs-4"></i>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Filtros Industry -->
      <div class="card border-0 shadow-sm rounded-3 mb-4">
        <div class="card-body p-3 p-md-4">
          <div class="row g-3 align-items-end">
            <div class="col-12 col-lg-4">
              <label for="indSearchInput" class="form-label fw-semibold small text-secondary">
                Buscar por DNI o Apellidos y Nombres
              </label>
              <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                <input type="text" class="form-control" id="indSearchInput" placeholder="Ej. 41775553 o ESPINOZA..." autocomplete="off">
              </div>
            </div>

            <div class="col-12 col-md-4 col-lg-3">
              <label for="indCourseFilter" class="form-label fw-semibold small text-secondary">
                Tipo de Capacitación
              </label>
              <select class="form-select" id="indCourseFilter">
                <option value="">Todas las capacitaciones</option>
              </select>
            </div>

            <div class="col-6 col-md-4 col-lg-3">
              <label for="indCompanyFilter" class="form-label fw-semibold small text-secondary">
                Empresa Certificadora
              </label>
              <select class="form-select" id="indCompanyFilter">
                <option value="">Todas las empresas</option>
              </select>
            </div>

            <div class="col-6 col-md-4 col-lg-2">
              <label for="indStatusFilter" class="form-label fw-semibold small text-secondary">
                Vigencia Fecha
              </label>
              <select class="form-select" id="indStatusFilter">
                <option value="">Todos</option>
                <option value="VIGENTE">Vigentes</option>
                <option value="POR_VENCER">Por vencer (≤30d)</option>
                <option value="VENCIDO">Vencidos</option>
              </select>
            </div>
          </div>

          <hr class="my-3 text-muted opacity-25">

          <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="form-check form-switch">
              <input class="form-check-input" type="checkbox" role="switch" id="indOnlyActiveSwitch">
              <label class="form-check-label small fw-medium text-dark" for="indOnlyActiveSwitch">
                Ocultar personal <code>RETIRADO</code> en hoja Excel
              </label>
            </div>

            <button type="button" class="btn btn-outline-secondary btn-sm fw-semibold px-3" id="indBtnClear">
              <i class="bi bi-eraser-fill me-1"></i>Limpiar
            </button>
          </div>
        </div>
      </div>

      <!-- Tabla Industry -->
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
              <tr>
                <td colspan="9" class="text-center py-5 text-muted">
                  Selecciona esta pestaña para cargar las capacitaciones de SharePoint...
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="d-flex justify-content-end mt-3 text-muted small">
        <span>Mostrando <strong id="indStatFiltered">0</strong> registros</span>
      </div>

    </div>

  </main>

  <!-- Modal Visor de PDF Integrado -->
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
              <button type="button" class="btn btn-outline-light" id="btnPrevPdf" title="Anterior">
                <i class="bi bi-chevron-left"></i>
              </button>
              <button type="button" class="btn btn-outline-light" id="btnNextPdf" title="Siguiente">
                <i class="bi bi-chevron-right"></i>
              </button>
            </div>
            <a href="#" id="modalDownloadBtn" download class="btn btn-primary btn-sm fw-semibold">
              <i class="bi bi-download me-1"></i>Descargar
            </a>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
        </div>
        <div class="modal-body p-0 bg-dark">
          <iframe id="pdfIframe" class="pdf-frame" src=""></iframe>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Visor de Fotografía -->
  <div class="modal fade" id="photoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
        <div class="modal-header bg-dark text-white py-2 px-3">
          <h6 class="modal-title mb-0 text-truncate small" id="photoModalTitle">Fotografía</h6>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body p-2 bg-light text-center">
          <img id="photoModalImg" src="" alt="Fotografía ampliada" class="img-fluid rounded-3 shadow-sm">
        </div>
        <div class="modal-footer py-2 px-3 bg-white justify-content-between">
          <small class="text-muted font-monospace" id="photoModalDni"></small>
          <a id="photoModalDownload" href="#" download class="btn btn-primary btn-sm">
            <i class="bi bi-download me-1"></i>Descargar
          </a>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Constancia en Imagen (Alto Riesgo - Sin EMO) -->
  <div class="modal fade" id="constanciaModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
        <div class="modal-header bg-dark text-white py-2 px-3">
          <div class="d-flex align-items-center gap-2 text-truncate">
            <i class="bi bi-card-image text-success fs-5"></i>
            <h6 class="modal-title mb-0 text-truncate" id="constanciaModalTitle">Constancia de Capacitaciones de Alto Riesgo</h6>
          </div>
          <div class="d-flex align-items-center gap-2 ms-auto">
            <a id="constanciaDownloadBtn" href="#" download="Constancia.png" class="btn btn-success btn-sm fw-semibold">
              <i class="bi bi-download me-1"></i>Descargar Imagen (PNG)
            </a>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
        </div>
        <div class="modal-body p-3 bg-secondary bg-opacity-10 text-center">
          <div id="constanciaSpinner" class="py-5 text-muted">
            <div class="spinner-border text-primary mb-2" role="status"></div>
            <div class="small">Generando imagen de constancia...</div>
          </div>
          <img id="constanciaPreviewImg" src="" alt="Constancia de Alto Riesgo" class="img-fluid rounded-3 shadow border d-none" style="max-height: 75vh;">
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
  <script>
    const BASE_URL = "https://systemsft.com/CERTIFICADOS%20ISEM/";
    const PHOTO_BASE_URL = "FOTOGRAFIAS/";
    const PHOTO_EXTENSIONS = ["jpg", "jpeg", "png", "webp", "JPG", "JPEG", "PNG"];
    const MESES_CORTOS = ["ene", "feb", "mar", "abr", "may", "jun", "jul", "ago", "sep", "oct", "nov", "dic"];

    let rawRecords = [];
    let personalMap = {};
    let personalListaUnidad2Map = {};
    let emoMap = {};
    let workersList = [];
    let currentFilteredWorkers = [];
    let catalogFamilies = new Map();
    let selectedWorkerDni = null;
    let detailVisibleRecords = [];
    let currentModalIndex = -1;
    const resolvedPhotoCache = {};

    let industryLoaded = false;
    let industryLoadingPromise = null;
    let industryRecords = [];
    let currentFilteredIndustry = [];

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

    function switchModule(moduleName) {
      const modIsem = document.getElementById("moduleIsem");
      const modInd  = document.getElementById("moduleIndustry");
      const btnIsem = document.getElementById("navBtnIsem");
      const btnInd  = document.getElementById("navBtnIndustry");

      if (moduleName === "industry") {
        modIsem.classList.add("d-none");
        modInd.classList.remove("d-none");
        btnIsem.classList.remove("active");
        btnInd.classList.add("active");
        if (!industryLoaded) {
          loadIndustryData(false);
        }
      } else {
        modInd.classList.add("d-none");
        modIsem.classList.remove("d-none");
        btnInd.classList.remove("active");
        btnIsem.classList.add("active");
      }
    }

    function showModalSafe(modalId, fallbackUrl) {
      const el = document.getElementById(modalId);
      if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(el).show();
      } else if (fallbackUrl) {
        window.open(fallbackUrl, "_blank");
      }
    }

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

    // =========================================================================
    // GENERADOR DE CONSTANCIA EN IMAGEN (CAPACITACIONES DE ALTO RIESGO - SIN EMO)
    // =========================================================================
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
      if (resolvedPhotoCache[dni]) {
        return await loadImageSafe(resolvedPhotoCache[dni]);
      }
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
      const W = 920;
      const H = 1140;
      canvas.width = W;
      canvas.height = H;
      const ctx = canvas.getContext("2d");

      ctx.fillStyle = "#f8fafc";
      ctx.fillRect(0, 0, W, H);

      ctx.strokeStyle = "#cbd5e1";
      ctx.lineWidth = 3;
      ctx.strokeRect(12, 12, W - 24, H - 24);

      ctx.fillStyle = "#0f172a";
      ctx.fillRect(12, 12, W - 24, 155);

      ctx.fillStyle = "#b91c48";
      ctx.fillRect(12, 162, W - 24, 7);

      ctx.save();
      ctx.fillStyle = "#ffffff";
      ctx.beginPath();
      ctx.arc(88, 88, 46, 0, Math.PI * 2);
      ctx.fill();
      if (logoImg) {
        ctx.drawImage(logoImg, 48, 48, 80, 80);
      }
      ctx.restore();

      ctx.fillStyle = "#ffffff";
      ctx.font = "bold 25px 'Segoe UI', Arial, sans-serif";
      ctx.fillText("MANTENIMIENTO Y SUPERVISIÓN S.A.", 155, 74);

      ctx.fillStyle = "#93c5fd";
      ctx.font = "bold 18px 'Segoe UI', Arial, sans-serif";
      ctx.fillText("CONSTANCIA DE CAPACITACIONES DE ALTO RIESGO (ISEM)", 155, 106);

      const fechaEmisionHoy = new Date().toLocaleDateString("es-PE", {
        day: "2-digit", month: "2-digit", year: "numeric"
      });
      ctx.fillStyle = "#cbd5e1";
      ctx.font = "14px 'Segoe UI', Arial, sans-serif";
      ctx.fillText(`Control de Habilitaciones • Fecha de consulta: ${fechaEmisionHoy}`, 155, 134);

      drawRoundedRect(ctx, 36, 192, W - 72, 148, 14);
      ctx.fillStyle = "#ffffff";
      ctx.fill();
      ctx.strokeStyle = "#e2e8f0";
      ctx.lineWidth = 2;
      ctx.stroke();

      ctx.fillStyle = "#2563eb";
      ctx.fillRect(36, 206, 6, 120);

      ctx.save();
      drawRoundedRect(ctx, 58, 208, 108, 116, 10);
      ctx.clip();
      if (workerPhoto) {
        ctx.drawImage(workerPhoto, 58, 208, 108, 116);
      } else {
        ctx.fillStyle = "#1e293b";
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
      ctx.fillStyle = "#0f172a";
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

        let fechaText = "-";
        let statusLabel = "NO REGISTRADO";
        let pillBg = "#f1f5f9";
        let pillText = "#64748b";

        if (item.course) {
          fechaText = formatMatrixDate(item.course.v || item.course.f, true);
          const code = item.course._estado.code;
          if (code === "VIGENTE") {
            vigentesTotal++;
            statusLabel = "VIGENTE";
            pillBg = "#dcfce7";
            pillText = "#15803d";
          } else if (code === "POR_VENCER") {
            vigentesTotal++;
            statusLabel = `POR VENCER (${item.course._estado.dias}d)`;
            pillBg = "#fef3c7";
            pillText = "#b45309";
          } else if (code === "VENCIDO") {
            statusLabel = "VENCIDO";
            pillBg = "#fee2e2";
            pillText = "#b91c1c";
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
      ctx.fillStyle = "#0f172a";
      ctx.fill();

      ctx.fillStyle = "#ffffff";
      ctx.font = "bold 16px 'Segoe UI', Arial, sans-serif";
      ctx.fillText(`RESUMEN: ${vigentesTotal} de ${highRiskItems.length} capacitaciones de alto riesgo vigentes`, 58, footerY + 30);

      ctx.fillStyle = "#94a3b8";
      ctx.font = "13px 'Segoe UI', Arial, sans-serif";
      ctx.fillText("Documento informativo generado desde el Portal de Capacitaciones M&S (No incluye EMO).", 58, footerY + 52);

      const dataUrl = canvas.toDataURL("image/png");
      const safeName = worker.nombre.replace(/\s+/g, "_");
      dlBtn.href = dataUrl;
      dlBtn.setAttribute("download", `Constancia_AltoRiesgo_${worker.dni}_${safeName}.png`);

      previewImg.src = dataUrl;
      spinner.classList.add("d-none");
      previewImg.classList.remove("d-none");
    }

    function normalizeText(str) {
      return (str || "")
        .toString()
        .normalize("NFD")
        .replace(/[\u0300-\u036f]/g, "")
        .toLowerCase();
    }

    function normalizarDniJs(valor) {
      const digits = (valor || "").toString().replace(/\D/g, "");
      if (!digits) return "";
      const padded = digits.padStart(8, "0");
      return padded === "00000000" ? "" : padded;
    }

    function extraerMapaUnidad2DesdePersonalJson(jsonData) {
      const mapa = {};
      if (!jsonData) return mapa;

      const procesarRegistro = (dniRaw, item) => {
        const dni = normalizarDniJs(dniRaw || (item && (item.DNI || item.dni || item.d)));
        if (!dni || !item || typeof item !== "object") return;

        let u2 = "";
        for (const [k, v] of Object.entries(item)) {
          const kClean = normalizeText(k).replace(/[\s_]+/g, "");
          if (kClean === "unidad2") {
            u2 = (v || "").toString().trim().toUpperCase();
            break;
          }
        }
        if (u2) {
          mapa[dni] = u2;
        }
      };

      if (Array.isArray(jsonData)) {
        jsonData.forEach(item => procesarRegistro(null, item));
      } else if (typeof jsonData === "object") {
        if (Array.isArray(jsonData.personal)) {
          jsonData.personal.forEach(item => procesarRegistro(null, item));
        }
        if (jsonData.personal_map && typeof jsonData.personal_map === "object") {
          Object.entries(jsonData.personal_map).forEach(([k, v]) => procesarRegistro(k, v));
        }
        if (!Array.isArray(jsonData.personal) && !jsonData.personal_map) {
          Object.entries(jsonData).forEach(([k, v]) => procesarRegistro(k, v));
        }
      }
      return mapa;
    }

    function formatTitleCase(str) {
      if (!str) return "";
      return str
        .toLowerCase()
        .split(" ")
        .filter(Boolean)
        .map(w => w.charAt(0).toUpperCase() + w.slice(1))
        .join(" ");
    }

    function formatMatrixDate(fechaStr, fullYear = false) {
      if (!fechaStr || fechaStr === "-") return "";
      const parts = fechaStr.split("-");
      if (parts.length !== 3) return fechaStr;
      const dd = parts[0].padStart(2, "0");
      const mmIdx = Number(parts[1]) - 1;
      const mes = MESES_CORTOS[mmIdx] || parts[1];
      const yy = fullYear ? parts[2] : parts[2].slice(-2);
      return `${dd}-${mes}-${yy}`;
    }

    function getCourseFamily(courseName) {
      return normalizeText(courseName)
        .replace(/\s*-\s*revalidacion/g, "")
        .replace(/\s+revalidacion/g, "")
        .replace(/\s+/g, " ")
        .trim();
    }

    function getCleanCatalogLabel(courseName) {
      return (courseName || "")
        .replace(/\s*-\s*REVALIDACI[ÓO]N/gi, "")
        .replace(/\s+REVALIDACI[ÓO]N/gi, "")
        .replace(/\s+/g, " ")
        .trim();
    }

    function parseFechaToTimestamp(fechaStr) {
      if (!fechaStr) return 0;
      const parts = fechaStr.split("-");
      if (parts.length === 3) {
        return new Date(Number(parts[2]), Number(parts[1]) - 1, Number(parts[0])).getTime();
      }
      if (/^\d{4}$/.test(fechaStr)) {
        return new Date(Number(fechaStr), 11, 31).getTime();
      }
      return 0;
    }

    function getMesesVigenciaPorCurso(courseName) {
      const nombreNorm = normalizeText(courseName);

      if (nombreNorm.includes("aislamiento") || nombreNorm.includes("lototo") || nombreNorm.includes("bloqueo")) {
        return 12;
      }

      if (
        nombreNorm.includes("induccion general") ||
        nombreNorm.includes("seguridad y salud en el trabajo") ||
        nombreNorm.includes("caliente") ||
        nombreNorm.includes("confinado") ||
        nombreNorm.includes("altura") ||
        nombreNorm.includes("carga") ||
        nombreNorm.includes("izaje")
      ) {
        return 24;
      }

      return 12;
    }

    function resolverVencimientoIsem(record) {
      const meses = getMesesVigenciaPorCurso(record.t);

      if (!record.f) {
        return { m: meses, v: "-", vi: "" };
      }

      const parts = record.f.split("-");
      if (parts.length !== 3) {
        return { m: meses, v: "-", vi: "" };
      }

      const dia = Number(parts[0]);
      const mes = Number(parts[1]) - 1;
      const anio = Number(parts[2]);

      const fechaVenc = new Date(anio, mes + meses, dia);
      const yyyy = fechaVenc.getFullYear();
      const mm = String(fechaVenc.getMonth() + 1).padStart(2, "0");
      const dd = String(fechaVenc.getDate()).padStart(2, "0");

      return {
        m: meses,
        v: `${dd}-${mm}-${yyyy}`,
        vi: `${yyyy}-${mm}-${dd}`
      };
    }

    function calcularEstado(vencIso) {
      if (!vencIso) {
        return { code: "SIN_FECHA", label: "Sin fecha", badgeClass: "bg-secondary-subtle text-secondary", dias: null };
      }
      const hoy = new Date();
      hoy.setHours(0, 0, 0, 0);

      const [y, m, d] = vencIso.split("-").map(Number);
      const vencDate = new Date(y, m - 1, d);
      const diffDias = Math.round((vencDate - hoy) / (1000 * 60 * 60 * 24));

      if (diffDias < 0) {
        return {
          code: "VENCIDO",
          label: `Vencido (${Math.abs(diffDias)}d)`,
          badgeClass: "bg-danger-subtle text-danger border border-danger-subtle",
          dias: diffDias
        };
      }
      if (diffDias <= 30) {
        return {
          code: "POR_VENCER",
          label: diffDias === 0 ? "Vence hoy" : `Vence en ${diffDias}d`,
          badgeClass: "bg-warning-subtle text-warning-emphasis border border-warning-subtle",
          dias: diffDias
        };
      }
      return {
        code: "VIGENTE",
        label: `Vigente (${diffDias}d)`,
        badgeClass: "bg-success-subtle text-success border border-success-subtle",
        dias: diffDias
      };
    }

    function deduplicateRecords(records) {
      const latestMap = new Map();
      records.forEach(r => {
        const key = `${r.d}|${r._family}`;
        const existing = latestMap.get(key);
        if (!existing || r._ts >= existing._ts) {
          latestMap.set(key, r);
        }
      });
      return Array.from(latestMap.values());
    }

    function getMatrixCourseForWorker(courses, keywords, excludeKeywords = []) {
      return courses.find(c => {
        const fam = c._family;
        const matches = keywords.some(kw => fam.includes(kw));
        const excluded = excludeKeywords.some(ex => fam.includes(ex));
        return matches && !excluded;
      }) || null;
    }

    function renderDotByEstado(estado) {
      if (!estado) return "";
      if (estado.code === "VIGENTE") {
        return `<span class="matrix-status-dot matrix-dot-vigente" title="${estado.label}"><i class="bi bi-check-lg"></i></span>`;
      }
      if (estado.code === "POR_VENCER") {
        return `<span class="matrix-status-dot matrix-dot-porvencer" title="${estado.label}"><i class="bi bi-exclamation-lg"></i></span>`;
      }
      if (estado.code === "VENCIDO") {
        return `<span class="matrix-status-dot matrix-dot-vencido" title="${estado.label}"><i class="bi bi-x-lg"></i></span>`;
      }
      return "";
    }

    function renderMatrixEmoCell(emoInfo) {
      if (!emoInfo || !emoInfo.venc) {
        return `<td class="text-center text-muted">-</td>`;
      }
      const dotHtml = renderDotByEstado(emoInfo._estado);
      const tooltip = `EMO (${emoInfo.tipo || "Examen"}) • Emisión: ${emoInfo.emision} • Vence: ${emoInfo.venc} (${emoInfo._estado.label})`;
      return `<td class="text-center matrix-cell-date" title="${tooltip}">${emoInfo.venc}${dotHtml}</td>`;
    }

    function renderMatrixCourseCell(course, showDot = true, fullYear = false, extraClass = "") {
      if (!course) {
        return `<td class="text-center text-muted ${extraClass}">-</td>`;
      }
      const dateText = formatMatrixDate(course.v || course.f, fullYear);
      if (!showDot) {
        return `<td class="text-center matrix-cell-date ${extraClass}">${dateText}</td>`;
      }
      return `<td class="text-center matrix-cell-date ${extraClass}">${dateText}${renderDotByEstado(course._estado)}</td>`;
    }

    function populateUnidad2FilterDropdown() {
      unidad2Filter.innerHTML = `<option value="">Todas las unidades</option>`;
      const unidades = [...new Set(
        workersList.map(w => w.unidad2).filter(Boolean)
      )].sort((a, b) => a.localeCompare(b));

      unidades.forEach(u => {
        const opt = document.createElement("option");
        opt.value = u;
        opt.textContent = u;
        unidad2Filter.appendChild(opt);
      });

      if (workersList.some(w => !w.unidad2)) {
        const optSin = document.createElement("option");
        optSin.value = "__SIN_UNIDAD2__";
        optSin.textContent = "SIN UNIDAD 2";
        unidad2Filter.appendChild(optSin);
      }
    }

    function populateCatalogFilterDropdown() {
      courseCatalogFilter.innerHTML = `<option value="">Todas las capacitaciones</option>`;
      const sortedCatalog = Array.from(catalogFamilies.values()).sort((a, b) =>
        a.label.localeCompare(b.label)
      );
      sortedCatalog.forEach(item => {
        const opt = document.createElement("option");
        opt.value = item.family;
        opt.textContent = item.label;
        courseCatalogFilter.appendChild(opt);
      });
    }

    function buildWorkersAndCatalog() {
      catalogFamilies.clear();
      rawRecords.forEach(r => {
        if (!catalogFamilies.has(r._family)) {
          catalogFamilies.set(r._family, {
            family: r._family,
            label: getCleanCatalogLabel(r.t),
            months: r.m
          });
        }
      });

      populateCatalogFilterDropdown();

      const latestAll = deduplicateRecords(rawRecords);
      const byDni = new Map();

      latestAll.forEach(r => {
        if (!byDni.has(r.d)) {
          byDni.set(r.d, {
            dni: r.d,
            nombre: r.n,
            latestCourses: [],
            allCourses: []
          });
        }
        byDni.get(r.d).latestCourses.push(r);
      });

      rawRecords.forEach(r => {
        if (byDni.has(r.d)) {
          byDni.get(r.d).allCourses.push(r);
        }
      });

      const totalCatalogCount = catalogFamilies.size;

      workersList = Array.from(byDni.values()).map(w => {
        const dniNorm = normalizarDniJs(w.dni);
        const p = personalMap[w.dni] || personalMap[dniNorm] || {};
        const rawEmo = emoMap[w.dni] || emoMap[dniNorm] || null;
        const emoInfo = rawEmo
          ? { ...rawEmo, _estado: calcularEstado(rawEmo.vencIso) }
          : null;

        const vig = w.latestCourses.filter(c => c._estado.code === "VIGENTE").length;
        const porV = w.latestCourses.filter(c => c._estado.code === "POR_VENCER").length;
        const venc = w.latestCourses.filter(c => c._estado.code === "VENCIDO").length;

        const completedFamilies = new Set(w.latestCourses.map(c => c._family));
        const missingCourses = [];
        catalogFamilies.forEach((catItem, famKey) => {
          if (!completedFamilies.has(famKey)) {
            missingCourses.push(catItem);
          }
        });
        missingCourses.sort((a, b) => a.label.localeCompare(b.label));

        const unidad2Val = (
          personalListaUnidad2Map[dniNorm] ||
          personalListaUnidad2Map[w.dni] ||
          p.unidad2 ||
          p.UNIDAD2 ||
          p.Unidad2 ||
          p.unidad_2 ||
          ""
        ).toString().trim().toUpperCase();

        return {
          ...w,
          emo: emoInfo,
          unidad2: unidad2Val,
          cargo: p.cargo || "",
          especialidad: p.especialidad || "",
          linea: p.linea || "",
          ot: p.ot || "",
          celular: p.celular || "",
          sangre: p.sangre || "",
          vigencia: p.vigencia || "",
          vigentesCount: vig,
          porVencerCount: porV,
          vencidosCount: venc,
          completedFamiliesCount: completedFamilies.size,
          totalCatalogCount,
          missingCourses,
          matrixCols: {
            induccionGeneral: getMatrixCourseForWorker(w.latestCourses, ["induccion general", "seguridad y salud en el trabajo"]),
            lototo: getMatrixCourseForWorker(w.latestCourses, ["aislamiento", "lototo", "bloqueo"]),
            altura: getMatrixCourseForWorker(w.latestCourses, ["altura"]),
            ec: getMatrixCourseForWorker(w.latestCourses, ["confinado"]),
            caliente: getMatrixCourseForWorker(w.latestCourses, ["caliente"]),
            izaje: getMatrixCourseForWorker(w.latestCourses, ["izaje", "carga"]),
            tecles: getMatrixCourseForWorker(w.latestCourses, ["tecle"]),
            polipastos: getMatrixCourseForWorker(w.latestCourses, ["polipasto"]),
            induccionMinera: getMatrixCourseForWorker(w.latestCourses, ["induccion minera", "minera"])
          }
        };
      }).sort((a, b) => a.nombre.localeCompare(b.nombre));

      populateUnidad2FilterDropdown();

      const emoCount = Object.keys(emoMap).length;
      document.getElementById("catalogInfoNote").textContent =
        `Catálogo ISEM: ${totalCatalogCount} capacitaciones • Base EMO cargada: ${emoCount} trabajadores.`;
    }

    function updateDirectoryKPIs(filteredWorkers) {
      let totalCerts = 0, totalVig = 0, totalPorV = 0, totalVenc = 0;
      filteredWorkers.forEach(w => {
        totalCerts += w.latestCourses.length;
        totalVig += w.vigentesCount;
        totalPorV += w.porVencerCount;
        totalVenc += w.vencidosCount;
      });

      document.getElementById("statWorkers").textContent = filteredWorkers.length.toLocaleString("es-PE");
      document.getElementById("statTotal").textContent = `${totalCerts.toLocaleString("es-PE")} certificados activos`;
      document.getElementById("statVigentes").textContent = totalVig.toLocaleString("es-PE");
      document.getElementById("statPorVencer").textContent = totalPorV.toLocaleString("es-PE");
      document.getElementById("statVencidos").textContent = totalVenc.toLocaleString("es-PE");
    }

    function filtrarPorTarjeta(filtro) {
      workerStatusFilter.value = filtro;
      renderWorkersDirectory();
    }

    function renderWorkersDirectory() {
      const query = normalizeText(searchInput.value.trim());
      const selectedUnidad2 = unidad2Filter.value;
      const selectedCourseFamily = courseCatalogFilter.value;
      const statusMode = workerStatusFilter.value;
      const onlyActiveTareo = switchActiveWorkers.checked;

      const filtered = workersList.filter(w => {
        if (onlyActiveTareo && w.vigencia !== "SI") return false;

        if (selectedUnidad2) {
          if (selectedUnidad2 === "__SIN_UNIDAD2__") {
            if (w.unidad2) return false;
          } else if (w.unidad2 !== selectedUnidad2) {
            return false;
          }
        }

        if (selectedCourseFamily) {
          const courseMatch = w.latestCourses.find(c => c._family === selectedCourseFamily);
          if (!courseMatch) return false;
          if (statusMode === "ALL_VIGENTE" && courseMatch._estado.code !== "VIGENTE") return false;
          if (statusMode === "HAS_POR_VENCER" && courseMatch._estado.code !== "POR_VENCER") return false;
          if (statusMode === "HAS_VENCIDO" && courseMatch._estado.code !== "VENCIDO") return false;
        } else {
          if (statusMode === "ALL_VIGENTE" && (w.vencidosCount > 0 || w.porVencerCount > 0)) return false;
          if (statusMode === "HAS_POR_VENCER" && w.porVencerCount === 0) return false;
          if (statusMode === "HAS_VENCIDO" && w.vencidosCount === 0) return false;
          if (statusMode === "HAS_EMO_VENCIDO" && (!w.emo || (w.emo._estado.code !== "VENCIDO" && w.emo._estado.code !== "POR_VENCER"))) return false;
          if (statusMode === "HAS_MISSING" && w.missingCourses.length === 0) return false;
        }

        if (!query) return true;
        return w.dni.includes(query) ||
               normalizeText(w.nombre).includes(query) ||
               normalizeText(w.cargo).includes(query) ||
               normalizeText(w.unidad2).includes(query);
      });

      currentFilteredWorkers = filtered;
      updateDirectoryKPIs(filtered);
      document.getElementById("statFilteredWorkers").textContent = filtered.length.toLocaleString("es-PE");

      if (filtered.length === 0) {
        workersTableBody.innerHTML = `
          <tr>
            <td colspan="12" class="text-center py-5 text-muted">
              <i class="bi bi-person-x fs-3 d-block mb-2"></i>
              No se encontraron trabajadores con los filtros seleccionados.
            </td>
          </tr>`;
        return;
      }

      workersTableBody.innerHTML = filtered.map(w => {
        const cols = w.matrixCols;
        const tooltipUnidad = w.unidad2 ? ` • Unidad 2: ${w.unidad2}` : "";
        return `
          <tr class="worker-row" onclick="abrirPerfilTrabajador('${w.dni}')" title="DNI: ${w.dni}${tooltipUnidad} • Clic para abrir ficha consolidada y PDFs">
            <td class="ps-3 fw-medium text-dark text-nowrap">${formatTitleCase(w.nombre)}</td>
            ${renderMatrixEmoCell(w.emo)}
            ${renderMatrixCourseCell(cols.induccionGeneral, true, false)}
            ${renderMatrixCourseCell(cols.lototo, true, false)}
            ${renderMatrixCourseCell(cols.altura, true, false)}
            ${renderMatrixCourseCell(cols.ec, true, false)}
            ${renderMatrixCourseCell(cols.caliente, true, false)}
            ${renderMatrixCourseCell(cols.izaje, true, false)}
            ${renderMatrixCourseCell(cols.tecles, true, false)}
            ${renderMatrixCourseCell(cols.polipastos, true, false)}
            ${renderMatrixCourseCell(cols.induccionMinera, true, false)}
            <td class="text-center pe-3">
              <button type="button" class="btn btn-outline-success btn-sm py-0 px-2"
                      onclick="event.stopPropagation(); generarConstanciaImagen('${w.dni}')"
                      title="Generar Constancia de Alto Riesgo en Imagen">
                <i class="bi bi-card-image"></i>
              </button>
            </td>
          </tr>
        `;
      }).join("");
    }

    // =========================================================================
    // DESCARGA DE REPORTE EN EXCEL (.XLSX)
    // =========================================================================
    function formatExcelCourseCell(course) {
      if (!course) return "-";
      const fecha = formatMatrixDate(course.v || course.f, true);
      const code = course._estado ? course._estado.code : "";
      if (code === "VENCIDO") return `${fecha} (VENCIDO)`;
      if (code === "POR_VENCER") return `${fecha} (POR VENCER)`;
      return fecha;
    }

    function descargarReporteExcelIsem() {
      if (typeof XLSX === "undefined") {
        alert("No se pudo cargar la librería de Excel. Verifica tu conexión a internet.");
        return;
      }
      if (!currentFilteredWorkers || currentFilteredWorkers.length === 0) {
        alert("No hay trabajadores visibles para exportar con los filtros actuales.");
        return;
      }

      const rows = currentFilteredWorkers.map((w, index) => {
        const cols = w.matrixCols;
        return {
          "N°": index + 1,
          "DNI": w.dni,
          "APELLIDOS Y NOMBRES": w.nombre,
          "UNIDAD 2": w.unidad2 || "SIN UNIDAD2",
          "CARGO": w.cargo || "-",
          "ESPECIALIDAD": w.especialidad || "-",
          "VIGENCIA TAREO": w.vigencia || "-",
          "EMO VENCIMIENTO": w.emo ? w.emo.venc : "-",
          "EMO ESTADO": w.emo ? w.emo._estado.label : "-",
          "INDUCCIÓN GENERAL": formatExcelCourseCell(cols.induccionGeneral),
          "LOTOTO": formatExcelCourseCell(cols.lototo),
          "ALTURA": formatExcelCourseCell(cols.altura),
          "ESPACIOS CONFINADOS": formatExcelCourseCell(cols.ec),
          "TRABAJOS EN CALIENTE": formatExcelCourseCell(cols.caliente),
          "IZAJE": formatExcelCourseCell(cols.izaje),
          "TECLES": formatExcelCourseCell(cols.tecles),
          "POLIPASTOS": formatExcelCourseCell(cols.polipastos),
          "INDUCCIÓN MINERA": formatExcelCourseCell(cols.induccionMinera),
          "CURSOS VIGENTES": w.vigentesCount,
          "CURSOS POR VENCER": w.porVencerCount,
          "CURSOS VENCIDOS": w.vencidosCount
        };
      });

      const wb = XLSX.utils.book_new();
      const ws = XLSX.utils.json_to_sheet(rows);
      ws["!cols"] = [
        { wch: 5 },  // N°
        { wch: 11 }, // DNI
        { wch: 36 }, // Nombre
        { wch: 26 }, // Unidad 2
        { wch: 26 }, // Cargo
        { wch: 20 }, // Especialidad
        { wch: 15 }, // Vigencia
        { wch: 16 }, // EMO Venc
        { wch: 18 }, // EMO Estado
        { wch: 22 }, // Ind. General
        { wch: 22 }, // LOTOTO
        { wch: 22 }, // Altura
        { wch: 22 }, // E. Confin
        { wch: 22 }, // Caliente
        { wch: 22 }, // Izaje
        { wch: 22 }, // Tecles
        { wch: 22 }, // Polipastos
        { wch: 22 }, // Ind. Minera
        { wch: 16 }, // Vigentes
        { wch: 18 }, // Por Vencer
        { wch: 16 }  // Vencidos
      ];

      XLSX.utils.book_append_sheet(wb, ws, "Matriz_Capacitaciones");

      const hoy = new Date();
      const fechaTag = `${hoy.getFullYear()}${String(hoy.getMonth() + 1).padStart(2, "0")}${String(hoy.getDate()).padStart(2, "0")}`;
      const unidadTag = unidad2Filter.value
        ? "_" + unidad2Filter.value.replace(/[^A-Za-z0-9_-]+/g, "_")
        : "";

      XLSX.writeFile(wb, `Reporte_Capacitaciones_MYS${unidadTag}_${fechaTag}.xlsx`);
    }

    function descargarReporteExcelIndustry() {
      if (typeof XLSX === "undefined") {
        alert("No se pudo cargar la librería de Excel. Verifica tu conexión a internet.");
        return;
      }
      if (!currentFilteredIndustry || currentFilteredIndustry.length === 0) {
        alert("No hay registros visibles para exportar.");
        return;
      }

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
      ws["!cols"] = [
        { wch: 5 },
        { wch: 11 },
        { wch: 36 },
        { wch: 34 },
        { wch: 18 },
        { wch: 26 },
        { wch: 14 },
        { wch: 16 },
        { wch: 18 },
        { wch: 15 }
      ];

      XLSX.utils.book_append_sheet(wb, ws, "Industry_Admin");
      const hoy = new Date();
      const fechaTag = `${hoy.getFullYear()}${String(hoy.getMonth() + 1).padStart(2, "0")}${String(hoy.getDate()).padStart(2, "0")}`;
      XLSX.writeFile(wb, `Reporte_Industry_Admin_MYS_${fechaTag}.xlsx`);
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

      if (
        expiredList.length === 0 && expiringList.length === 0 &&
        !emoExpired && !emoExpiring &&
        indExpired.length === 0 && indExpiring.length === 0
      ) {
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
                <div class="fw-bold fs-6 mb-1">
                  Atención: Este trabajador presenta habilitaciones VENCIDAS
                </div>
                <ul class="mb-0 ps-3 small">
                  ${emoExpired ? `
                    <li class="mb-1">
                      <strong>Examen Médico Ocupacional (EMO)</strong> — Venció el <strong>${worker.emo.venc}</strong>
                      <span class="badge bg-danger ms-1">Hace ${Math.abs(worker.emo._estado.dias)} día(s)</span>
                    </li>` : ""}
                  ${expiredList.map(c => `
                    <li class="mb-1">
                      <strong>[ISEM] ${c.t}</strong> — Venció el <strong>${c.v || "-"}</strong>
                      <span class="badge bg-danger ms-1">Hace ${Math.abs(c._estado.dias)} día(s)</span>
                    </li>
                  `).join("")}
                  ${indExpired.map(c => `
                    <li class="mb-1">
                      <strong>[Industry/Admin] ${c.t}</strong> — Venció el <strong>${c.v || "-"}</strong>
                      <span class="badge bg-danger ms-1">Hace ${Math.abs(c._estado.dias)} día(s)</span>
                    </li>
                  `).join("")}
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
                <div class="fw-bold small mb-1">
                  Próximas a vencer (≤ 30 días):
                </div>
                <ul class="mb-0 ps-3 small">
                  ${emoExpiring ? `
                    <li>
                      <strong>Examen Médico Ocupacional (EMO)</strong> — Vence el <strong>${worker.emo.venc}</strong> (${worker.emo._estado.label})
                    </li>` : ""}
                  ${expiringList.map(c => `
                    <li>
                      <strong>[ISEM] ${c.t}</strong> — Vence el <strong>${c.v || "-"}</strong> (${c._estado.label})
                    </li>
                  `).join("")}
                  ${indExpiring.map(c => `
                    <li>
                      <strong>[Industry/Admin] ${c.t}</strong> — Vence el <strong>${c.v || "-"}</strong> (${c._estado.label})
                    </li>
                  `).join("")}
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
      const indVig = indCourses.filter(c => c._estado.code === "VIGENTE").length;
      const indPorV = indCourses.filter(c => c._estado.code === "POR_VENCER").length;
      const indVenc = indCourses.filter(c => c._estado.code === "VENCIDO").length;

      const totalVig = worker.vigentesCount + indVig;
      const totalPorV = worker.porVencerCount + indPorV;
      const totalVenc = worker.vencidosCount + indVenc;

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

      directoryView.classList.add("d-none");
      workerDetailView.classList.remove("d-none");
      window.scrollTo({ top: 0, behavior: "smooth" });

      document.getElementById("detailName").textContent = worker.nombre;
      document.getElementById("detailDni").textContent = `DNI: ${worker.dni}`;

      const u2Badge = document.getElementById("detailUnidad2Badge");
      u2Badge.innerHTML = worker.unidad2
        ? `<span class="badge bg-primary-subtle text-primary border border-primary-subtle">${worker.unidad2}</span>`
        : "";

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
      if (worker.vigencia === "SI") {
        vigBadge.innerHTML = `<span class="badge bg-success-subtle text-success border border-success-subtle">VIGENTE EN OBRA</span>`;
      } else if (worker.vigencia === "NO") {
        vigBadge.innerHTML = `<span class="badge bg-secondary-subtle text-secondary border">CESADO / NO VIGENTE</span>`;
      } else {
        vigBadge.innerHTML = "";
      }

      document.getElementById("detailJobInfo").textContent = worker.cargo
        ? `${worker.cargo}${worker.especialidad ? " • " + worker.especialidad : ""}${worker.linea ? " (" + worker.linea + ")" : ""}`
        : "Sin datos adicionales en lista de Tareo";

      const extras = [];
      if (worker.emo) {
        extras.push(`<span><i class="bi bi-heart-pulse-fill text-danger me-1"></i>EMO Vence: <strong>${worker.emo.venc}</strong> <span class="badge ${worker.emo._estado.badgeClass} ms-1">${worker.emo._estado.label}</span></span>`);
      }
      if (worker.ot && worker.ot !== "0") extras.push(`<span><i class="bi bi-briefcase-fill text-primary me-1"></i>OT: <strong>${worker.ot}</strong></span>`);
      if (worker.celular) extras.push(`<span><i class="bi bi-telephone-fill text-success me-1"></i>Cel: <strong>${worker.celular}</strong></span>`);
      if (worker.sangre) extras.push(`<span><i class="bi bi-droplet-fill text-danger me-1"></i>Grupo: <strong>${worker.sangre}</strong></span>`);
      document.getElementById("detailExtraInfo").innerHTML = extras.join("");

      renderWorkerExpirationAlert(worker);
      updateDetailSummaryPills(worker);
      renderWorkerDetailCourses();
      renderWorkerIndustryCourses(worker);
      renderWorkerMissingCourses(worker);

      if (!industryLoaded) {
        document.getElementById("detailIndustryBody").innerHTML = `
          <tr>
            <td colspan="6" class="text-center py-4 text-muted">
              <div class="spinner-border spinner-border-sm text-info me-2"></div>
              Consultando registros en módulo Industry / Administración...
            </td>
          </tr>`;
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

      const baseRecords = switchDetailLatestOnly.checked
        ? [...worker.latestCourses]
        : [...worker.allCourses];

      detailVisibleRecords = courseQuery
        ? baseRecords.filter(r => normalizeText(r.t).includes(courseQuery))
        : baseRecords;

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
            <td class="ps-3">
              <div class="fw-semibold text-dark">${r.t}</div>
              <small class="text-muted">Duración: ${r.m} meses</small>
            </td>
            <td class="text-nowrap text-secondary">${r.f}</td>
            <td class="text-nowrap fw-medium text-dark">${r.v || "-"}</td>
            <td class="text-nowrap">
              <span class="badge ${est.badgeClass} rounded-pill px-2 py-1 fw-semibold">${est.label}</span>
            </td>
            <td class="text-center">
              <span class="badge bg-light text-dark border rounded-pill px-2 py-1 fw-bold">${r.p}</span>
            </td>
            <td class="text-end pe-3 text-nowrap">
              <div class="btn-group btn-group-sm" role="group">
                <button type="button" class="btn btn-primary fw-medium" onclick="openPdfModal(${idx})" title="Vista rápida">
                  <i class="bi bi-eye-fill me-1"></i>Ver
                </button>
                <a class="btn btn-outline-secondary fw-medium" href="${url}" download="${r.a}" title="Descargar PDF">
                  <i class="bi bi-download"></i>
                </a>
              </div>
            </td>
          </tr>
        `;
      }).join("");
    }

    function renderWorkerIndustryCourses(worker) {
      const tbody = document.getElementById("detailIndustryBody");
      const countBadge = document.getElementById("detailIndustryCount");
      const courseQuery = normalizeText(detailCourseSearchInput.value.trim());

      const allInd = getWorkerIndustryCourses(worker.dni);
      const filteredInd = courseQuery
        ? allInd.filter(r =>
            normalizeText(r.t).includes(courseQuery) ||
            normalizeText(r.empresa).includes(courseQuery) ||
            normalizeText(r.isem).includes(courseQuery)
          )
        : allInd;

      const priority = { VENCIDO: 1, POR_VENCER: 2, VIGENTE: 3, SIN_FECHA: 4 };
      filteredInd.sort((a, b) => (priority[a._estado.code] || 9) - (priority[b._estado.code] || 9));

      countBadge.textContent = `${filteredInd.length} curso(s)`;

      if (allInd.length === 0) {
        tbody.innerHTML = `
          <tr>
            <td colspan="6" class="text-center py-4 text-muted">
              Este trabajador no registra capacitaciones adicionales en el cuadro de Industry / Administración.
            </td>
          </tr>`;
        return;
      }

      if (filteredInd.length === 0) {
        tbody.innerHTML = `
          <tr>
            <td colspan="6" class="text-center py-4 text-muted">
              No se encontraron capacitaciones Industry / Admin que coincidan con la búsqueda.
            </td>
          </tr>`;
        return;
      }

      tbody.innerHTML = filteredInd.map(r => {
        const est = r._estado;
        return `
          <tr>
            <td class="ps-3 fw-semibold text-primary-emphasis">${r.t}</td>
            <td class="text-secondary">${r.empresa || "-"}</td>
            <td>${r.isem ? `<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">${r.isem}</span>` : `<span class="text-muted">-</span>`}</td>
            <td class="text-nowrap text-secondary">${r.f || "-"}</td>
            <td class="text-nowrap fw-medium text-dark">${r.v || "-"}</td>
            <td class="text-nowrap pe-3">
              <span class="badge ${est.badgeClass} rounded-pill px-2 py-1 fw-semibold">${est.label}</span>
            </td>
          </tr>
        `;
      }).join("");
    }

    function renderWorkerMissingCourses(worker) {
      const container = document.getElementById("detailMissingContainer");
      const courseQuery = normalizeText(detailCourseSearchInput.value.trim());
      const missing = courseQuery
        ? worker.missingCourses.filter(item => normalizeText(item.label).includes(courseQuery))
        : worker.missingCourses;

      document.getElementById("detailMissingCount").textContent = `${missing.length} faltante(s)`;

      if (worker.missingCourses.length === 0) {
        container.innerHTML = `
          <div class="alert alert-success mb-0 d-flex align-items-center gap-2">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div><strong>¡Catálogo completo!</strong> Este trabajador cuenta con todas las capacitaciones registradas en el sistema.</div>
          </div>`;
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
                  <div>
                    <div class="fw-semibold text-dark small">${item.label}</div>
                    <small class="text-muted">Vigencia estándar: ${item.months} meses</small>
                  </div>
                </div>
                <span class="badge bg-light text-secondary border text-nowrap">No llevado</span>
              </div>
            </div>
          `).join("")}
        </div>
      `;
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

    document.getElementById("btnPrevPdf").addEventListener("click", () => openPdfModal(currentModalIndex - 1));
    document.getElementById("btnNextPdf").addEventListener("click", () => openPdfModal(currentModalIndex + 1));

    async function loadIndustryData(forceSync = false, silent = false) {
      if (industryLoadingPromise && !forceSync) {
        return industryLoadingPromise;
      }

      const btnSync = document.getElementById("btnSyncSharePoint");
      const statusEl = document.getElementById("indSyncStatus");
      const warnBox = document.getElementById("indWarningBox");
      const tbody = document.getElementById("indTableBody");

      btnSync.disabled = true;
      btnSync.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>Sincronizando...`;
      warnBox.classList.add("d-none");

      if (!industryLoaded) {
        tbody.innerHTML = `<tr><td colspan="9" class="text-center py-5 text-muted">
          <div class="spinner-border spinner-border-sm text-primary me-2"></div>Descargando datos desde SharePoint...
        </td></tr>`;
      }

      industryLoadingPromise = (async () => {
        try {
          const action = forceSync ? "sync" : "get";
          const res = await fetch(`sync_sharepoint.php?action=${action}&v=${Date.now()}`, { credentials: "same-origin" });
          const data = await res.json();

          if (!res.ok || data.error) {
            throw new Error(data.error || `HTTP ${res.status}`);
          }

          if (data.warning) {
            warnBox.textContent = `Aviso de sincronización: ${data.warning} (Mostrando última copia guardada).`;
            warnBox.classList.remove("d-none");
          }

          industryRecords = (data.registros || []).map(r => ({
            ...r,
            _estado: calcularEstado(r.vi)
          }));

          industryLoaded = true;
          statusEl.textContent = `Actualizado: ${data.actualizado} (${data.fuente}) • ${industryRecords.length} registros`;

          populateIndustryFilters(industryRecords);
          renderIndustryTable();
        } catch (err) {
          if (!silent) {
            tbody.innerHTML = `<tr><td colspan="9" class="text-center py-4 text-danger">
              <i class="bi bi-exclamation-octagon-fill me-1"></i> ${err.message}
            </td></tr>`;
          } else if (selectedWorkerDni) {
            document.getElementById("detailIndustryBody").innerHTML = `
              <tr>
                <td colspan="6" class="text-center py-3 text-muted small">
                  No se pudo conectar con SharePoint en este momento (${err.message}).
                </td>
              </tr>`;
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

      const base = hideRet
        ? industryRecords.filter(r => r.estado_excel !== "RETIRADO")
        : industryRecords;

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
          </tr>
        `;
      }).join("");
    }

    document.getElementById("manualXlsxInput").addEventListener("change", async (e) => {
      const file = e.target.files[0];
      if (!file) return;
      const formData = new FormData();
      formData.append("excel_file", file);

      const btnSync = document.getElementById("btnSyncSharePoint");
      btnSync.disabled = true;
      btnSync.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>Procesando Excel...`;

      try {
        const res = await fetch("sync_sharepoint.php", {
          method: "POST",
          body: formData,
          credentials: "same-origin"
        });
        const data = await res.json();
        if (!res.ok || data.error) throw new Error(data.error || "Error al procesar Excel");

        industryRecords = (data.registros || []).map(r => ({ ...r, _estado: calcularEstado(r.vi) }));
        industryLoaded = true;
        document.getElementById("indSyncStatus").textContent = `Actualizado: ${data.actualizado} (${data.fuente}) • ${industryRecords.length} registros`;
        document.getElementById("indWarningBox").classList.add("d-none");
        populateIndustryFilters(industryRecords);
        renderIndustryTable();
      } catch (err) {
        alert("Error: " + err.message);
      } finally {
        btnSync.disabled = false;
        btnSync.innerHTML = `<i class="bi bi-arrow-repeat me-1"></i>Sincronizar ahora`;
        e.target.value = "";
      }
    });

    async function init() {
      try {
        const [resIsem, resEmo, resPersonalLista] = await Promise.all([
          fetch(`datos_protegidos.php?v=${Date.now()}`, { credentials: "same-origin" }),
          fetch(`emo_data.php?v=${Date.now()}`, { credentials: "same-origin" }).catch(() => null),
          fetch(`personal_lista.json?v=${Date.now()}`, { credentials: "same-origin" }).catch(() => null)
        ]);

        if (resIsem.status === 403 || resIsem.status === 401) {
          window.location.href = "login.php";
          return;
        }
        if (!resIsem.ok) throw new Error(`HTTP ${resIsem.status}`);
        const data = await resIsem.json();

        if (resEmo && resEmo.ok) {
          const emoJson = await resEmo.json();
          emoMap = emoJson.emo_map || {};
        }

        if (resPersonalLista && resPersonalLista.ok) {
          const pListaJson = await resPersonalLista.json();
          personalListaUnidad2Map = extraerMapaUnidad2DesdePersonalJson(pListaJson);
        }

        personalMap = data.personal_map || {};
        rawRecords = (data.registros || []).map(r => {
          const vencInfo = resolverVencimientoIsem(r);
          return {
            ...r,
            m: vencInfo.m,
            v: vencInfo.v,
            vi: vencInfo.vi,
            _estado: calcularEstado(vencInfo.vi),
            _family: getCourseFamily(r.t),
            _ts: parseFechaToTimestamp(r.f)
          };
        });

        document.getElementById("badgeUpdate").innerHTML = `<i class="bi bi-clock-history"></i> Actualizado: ${data.actualizado || "OK"}`;

        buildWorkersAndCatalog();
        renderWorkersDirectory();
      } catch (err) {
        workersTableBody.innerHTML = `
          <tr>
            <td colspan="12" class="text-center py-4 text-danger">
              <i class="bi bi-exclamation-octagon-fill me-1"></i> Error: ${err.message}
            </td>
          </tr>`;
      }
    }

    searchInput.addEventListener("input", renderWorkersDirectory);
    unidad2Filter.addEventListener("change", renderWorkersDirectory);
    courseCatalogFilter.addEventListener("change", renderWorkersDirectory);
    workerStatusFilter.addEventListener("change", renderWorkersDirectory);
    switchActiveWorkers.addEventListener("change", renderWorkersDirectory);
    switchDetailLatestOnly.addEventListener("change", renderWorkerDetailCourses);

    detailCourseSearchInput.addEventListener("input", () => {
      renderWorkerDetailCourses();
      const worker = workersList.find(w => w.dni === selectedWorkerDni);
      if (worker) {
        renderWorkerIndustryCourses(worker);
        renderWorkerMissingCourses(worker);
      }
    });

    btnClearDetailSearch.addEventListener("click", () => {
      detailCourseSearchInput.value = "";
      renderWorkerDetailCourses();
      const worker = workersList.find(w => w.dni === selectedWorkerDni);
      if (worker) {
        renderWorkerIndustryCourses(worker);
        renderWorkerMissingCourses(worker);
      }
    });

    btnClear.addEventListener("click", () => {
      searchInput.value = "";
      unidad2Filter.value = "";
      courseCatalogFilter.value = "";
      workerStatusFilter.value = "";
      switchActiveWorkers.checked = false;
      renderWorkersDirectory();
    });

    document.getElementById("indSearchInput").addEventListener("input", renderIndustryTable);
    document.getElementById("indCourseFilter").addEventListener("change", renderIndustryTable);
    document.getElementById("indCompanyFilter").addEventListener("change", renderIndustryTable);
    document.getElementById("indStatusFilter").addEventListener("change", renderIndustryTable);
    document.getElementById("indOnlyActiveSwitch").addEventListener("change", renderIndustryTable);
    document.getElementById("indBtnClear").addEventListener("click", () => {
      document.getElementById("indSearchInput").value = "";
      document.getElementById("indCourseFilter").value = "";
      document.getElementById("indCompanyFilter").value = "";
      document.getElementById("indStatusFilter").value = "";
      document.getElementById("indOnlyActiveSwitch").checked = false;
      renderIndustryTable();
    });

    init();
  </script>
</body>
</html>