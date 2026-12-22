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
  <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
  <style>
    :root {
      --mys-forest: #1b3b2b;
      --mys-forest-dark: #132a1e;
      --mys-green: #356f42;
      --mys-green-hover: #295834;
      --mys-mint-bg: #f0f7f2;
      --mys-mint-border: #c6e0cd;
      --mys-canvas: #f4f6f8;
    }

    body {
      background-color: var(--mys-canvas);
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      color: #1e293b;
    }

    /* Layout con Sidebar Corporativo Colapsable */
    .app-shell {
      display: flex;
      min-height: 100vh;
    }

    .app-sidebar {
      width: 255px;
      background: linear-gradient(180deg, var(--mys-forest) 0%, var(--mys-forest-dark) 100%);
      color: #ffffff;
      display: flex;
      flex-direction: column;
      flex-shrink: 0;
      position: sticky;
      top: 0;
      height: 100vh;
      z-index: 1030;
      box-shadow: 4px 0 20px rgba(0, 0, 0, 0.08);
      transition: width 0.24s cubic-bezier(0.4, 0, 0.2, 1);
      overflow-x: hidden;
    }

    .sidebar-brand {
      padding: 1.35rem 1.1rem 1.15rem;
      text-align: center;
      border-bottom: 1px solid rgba(255, 255, 255, 0.08);
      position: relative;
      transition: padding 0.24s ease;
    }

    .btn-sidebar-collapse {
      position: absolute;
      top: 0.75rem;
      right: 0.75rem;
      width: 30px;
      height: 30px;
      border-radius: 8px;
      border: 1px solid rgba(255, 255, 255, 0.16);
      background: rgba(255, 255, 255, 0.07);
      color: rgba(255, 255, 255, 0.85);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.95rem;
      cursor: pointer;
      transition: all 0.18s ease;
    }

    .btn-sidebar-collapse:hover {
      background: rgba(255, 255, 255, 0.18);
      color: #ffffff;
    }

    .sidebar-logo-wrap {
      width: 64px;
      height: 64px;
      background-color: #ffffff;
      border-radius: 50%;
      padding: 6px;
      margin: 0 auto 0.7rem;
      display: flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
      transition: all 0.24s ease;
    }

    .sidebar-logo-wrap img {
      width: 100%;
      height: 100%;
      object-fit: contain;
    }

    .sidebar-nav {
      padding: 1.15rem 0.8rem;
      display: flex;
      flex-direction: column;
      gap: 0.45rem;
      flex-grow: 1;
    }

    .nav-module-btn {
      border: none;
      border-radius: 10px;
      font-weight: 600;
      font-size: 0.88rem;
      padding: 0.72rem 0.9rem;
      text-align: left;
      display: flex;
      align-items: center;
      gap: 0.65rem;
      transition: all 0.18s ease;
      background: transparent;
      color: rgba(255, 255, 255, 0.78);
      width: 100%;
      white-space: nowrap;
    }

    .nav-module-btn:hover {
      background-color: rgba(255, 255, 255, 0.09);
      color: #ffffff;
    }

    .nav-module-btn.active {
      background-color: var(--mys-green);
      color: #ffffff;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    }

    .sidebar-footer {
      padding: 0.9rem;
      border-top: 1px solid rgba(255, 255, 255, 0.08);
      background-color: rgba(0, 0, 0, 0.15);
    }

    .user-box {
      background: rgba(255, 255, 255, 0.06);
      border: 1px solid rgba(255, 255, 255, 0.1);
      border-radius: 10px;
      padding: 0.65rem 0.75rem;
      margin-bottom: 0.6rem;
    }

    /* Estado Contraído / Oculto en Escritorio */
    @media (min-width: 992px) {
      .app-shell.sidebar-collapsed .app-sidebar {
        width: 72px;
      }

      .app-shell.sidebar-collapsed .sidebar-brand {
        padding: 1rem 0.5rem 0.85rem;
      }

      .app-shell.sidebar-collapsed .btn-sidebar-collapse {
        position: static;
        margin: 0 auto 0.65rem;
        width: 36px;
        height: 32px;
      }

      .app-shell.sidebar-collapsed .sidebar-logo-wrap {
        width: 42px;
        height: 42px;
        padding: 4px;
        margin-bottom: 0;
      }

      .app-shell.sidebar-collapsed .sidebar-brand-text,
      .app-shell.sidebar-collapsed .nav-btn-label,
      .app-shell.sidebar-collapsed .user-details-text,
      .app-shell.sidebar-collapsed .logout-label {
        display: none !important;
      }

      .app-shell.sidebar-collapsed .sidebar-nav {
        padding: 1rem 0.55rem;
        align-items: center;
      }

      .app-shell.sidebar-collapsed .nav-module-btn {
        justify-content: center;
        padding: 0.72rem 0;
        width: 48px;
        height: 46px;
      }

      .app-shell.sidebar-collapsed .sidebar-footer {
        padding: 0.75rem 0.55rem;
        display: flex;
        flex-direction: column;
        align-items: center;
      }

      .app-shell.sidebar-collapsed .user-box {
        padding: 0.55rem;
        width: 48px;
        display: flex;
        justify-content: center;
      }

      .app-shell.sidebar-collapsed .btn-logout-sidebar {
        width: 48px !important;
        padding-left: 0;
        padding-right: 0;
      }
    }

    .app-main {
      flex-grow: 1;
      min-width: 0;
      padding: 1.5rem 1.75rem 2.5rem;
    }

    /* Botones Corporativos */
    .btn-mys-green {
      background-color: var(--mys-green);
      border-color: var(--mys-green);
      color: #ffffff;
    }
    .btn-mys-green:hover, .btn-mys-green:focus {
      background-color: var(--mys-green-hover);
      border-color: var(--mys-green-hover);
      color: #ffffff;
    }

    /* Tarjetas KPI */
    .stat-card {
      cursor: pointer;
      border: 1px solid #e2e8f0 !important;
      border-top-width: 4px !important;
      border-radius: 12px !important;
      transition: transform 0.16s ease, box-shadow 0.16s ease;
      background: #ffffff;
    }
    .stat-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(15, 23, 42, 0.07) !important;
    }
    .stat-top-primary { border-top-color: #2563eb !important; }
    .stat-top-success { border-top-color: #16a34a !important; }
    .stat-top-warning { border-top-color: #f59e0b !important; }
    .stat-top-danger  { border-top-color: #dc2626 !important; }

    .kpi-icon-circle {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.25rem;
      flex-shrink: 0;
    }

    /* Bloque de Filtros Destacado */
    .filter-panel-highlighted {
      background: linear-gradient(180deg, var(--mys-mint-bg) 0%, #ffffff 100%);
      border: 1px solid var(--mys-mint-border);
      border-left: 5px solid var(--mys-green);
      border-radius: 12px;
      box-shadow: 0 4px 14px rgba(27, 59, 43, 0.06);
    }

    .filter-badge-title {
      background-color: #dcfce7;
      color: var(--mys-forest);
      border: 1px solid #bbf7d0;
      font-size: 0.72rem;
      font-weight: 700;
      letter-spacing: 0.04em;
      padding: 0.28rem 0.65rem;
      border-radius: 6px;
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
    }

    .active-filter-pill {
      background-color: #fef3c7;
      color: #92400e;
      border: 1px solid #fde68a;
      font-size: 0.76rem;
      font-weight: 600;
      padding: 0.24rem 0.65rem;
      border-radius: 999px;
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
    }

    .active-filter-pill button {
      background: none;
      border: none;
      padding: 0;
      line-height: 1;
      color: #92400e;
      font-weight: 700;
      cursor: pointer;
    }

    .filter-panel-highlighted .form-control:focus,
    .filter-panel-highlighted .form-select:focus {
      border-color: var(--mys-green);
      box-shadow: 0 0 0 0.2rem rgba(53, 111, 66, 0.2);
    }

    /* Tabla Matriz + Encabezados Interactivos con Orden y Filtro */
    .table > :not(caption) > * > * { vertical-align: middle; }
    .worker-row { cursor: pointer; transition: background-color 0.12s ease; }
    .worker-row:hover { background-color: #f8fafc !important; }

    .matrix-card {
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      overflow: visible;
      background: #ffffff;
    }

    .matrix-table-wrap {
      overflow-x: auto;
      overflow-y: visible;
      border-radius: 12px;
    }

    .matrix-thead th {
      background-color: #f5dde4 !important;
      color: #1e293b;
      font-weight: 700;
      font-size: 0.73rem;
      border-bottom: 2px solid #e5c3ce;
      white-space: nowrap;
      padding: 0.55rem 0.35rem;
      position: relative;
      user-select: none;
    }

    .th-interactive-btn {
      background: transparent;
      border: 1px solid transparent;
      border-radius: 6px;
      padding: 3px 5px;
      color: #1e293b;
      font-weight: 700;
      font-size: 0.73rem;
      display: inline-flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      transition: all 0.15s ease;
      cursor: pointer;
      width: 100%;
    }

    .th-interactive-btn:hover,
    .th-interactive-btn.has-active-col {
      background-color: rgba(255, 255, 255, 0.75);
      border-color: #d8a7b6;
    }

    .th-interactive-btn.has-active-col {
      background-color: #ffffff;
      border-color: var(--mys-green);
      box-shadow: 0 2px 5px rgba(53, 111, 66, 0.18);
    }

    .th-worker-btn {
      flex-direction: row;
      justify-content: flex-start;
      gap: 6px;
      padding: 5px 8px;
    }

    .th-label-row {
      display: inline-flex;
      align-items: center;
      gap: 3px;
    }

    .col-indicator-badge {
      font-size: 0.68rem;
      color: #64748b;
    }

    .has-active-col .col-indicator-badge {
      color: var(--mys-green);
    }

    /* Popover flotante de Ordenar y Filtrar */
    .col-popover-menu {
      position: fixed;
      z-index: 2050;
      width: 245px;
      background: #ffffff;
      border: 1px solid #cbd5e1;
      border-radius: 10px;
      box-shadow: 0 12px 28px rgba(15, 23, 42, 0.18);
      padding: 0.5rem 0;
      font-size: 0.8rem;
      text-align: left;
    }

    .col-popover-header {
      padding: 0.35rem 0.85rem;
      font-size: 0.68rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: #64748b;
    }

    .col-popover-item {
      display: flex;
      align-items: center;
      gap: 0.55rem;
      width: 100%;
      padding: 0.42rem 0.85rem;
      border: none;
      background: transparent;
      color: #1e293b;
      font-size: 0.8rem;
      text-align: left;
      cursor: pointer;
      transition: background-color 0.12s;
    }

    .col-popover-item:hover {
      background-color: #f1f5f9;
    }

    .col-popover-item.active {
      background-color: #ecfdf5;
      color: var(--mys-forest);
      font-weight: 600;
    }

    .col-check-box {
      width: 16px;
      height: 16px;
      border-radius: 4px;
      border: 1.5px solid #cbd5e1;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 0.7rem;
      flex-shrink: 0;
      background: #fff;
    }

    .col-popover-item.active .col-check-box {
      background-color: var(--mys-green);
      border-color: var(--mys-green);
      color: #ffffff;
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

    .pdf-frame { width: 100%; height: 75vh; border: none; background: #1e293b; }
    .worker-avatar-lg { width: 84px; height: 84px; object-fit: cover; cursor: pointer; }
    .missing-course-card { border-left: 3px solid #94a3b8; background-color: #f8fafc; transition: all 0.15s ease; }
    .missing-course-card:hover { background-color: #ffffff; border-left-color: var(--mys-green); box-shadow: 0 2px 6px rgba(0,0,0,0.05); }

    @media (max-width: 991.98px) {
      .app-shell { flex-direction: column; }
      .app-sidebar {
        width: 100%;
        height: auto;
        position: relative;
      }
      .btn-sidebar-collapse { display: none; }
      .sidebar-brand {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        text-align: left;
        padding: 0.85rem 1rem;
      }
      .sidebar-logo-wrap {
        width: 44px;
        height: 44px;
        margin: 0;
      }
      .sidebar-nav {
        flex-direction: row;
        flex-wrap: wrap;
        padding: 0.65rem 1rem;
      }
      .nav-module-btn { width: auto; }
      .sidebar-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.65rem 1rem;
      }
      .user-box { margin-bottom: 0; flex-grow: 1; }
      .app-main { padding: 1rem; }
    }
  </style>
</head>
<body>

<div class="app-shell" id="appShell">
  <!-- SIDEBAR CORPORATIVO VERDE M&S (COLAPSABLE) -->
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

    <!-- =================================================================== -->
    <!-- MÓDULO 1: CERTIFICADOS ISEM + EMO (MATRIZ + FICHA CONSOLIDADA)      -->
    <!-- =================================================================== -->
    <div id="moduleIsem">

      <!-- Cabecera Ejecutiva -->
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
        <div class="d-flex align-items-center gap-2">
          <button type="button" class="btn btn-white bg-white border shadow-sm d-none d-lg-inline-flex align-items-center justify-content-center" id="btnHeaderToggleSidebar" onclick="toggleSidebar()" title="Mostrar / ocultar menú lateral">
            <i class="bi bi-list fs-5"></i>
          </button>
          <div>
            <h1 class="h4 fw-bold text-dark mb-0">Panel de Control de Capacitaciones y Habilitaciones</h1>
            <small class="text-muted">M&S • Control de Habilitaciones de Personal</small>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2">
          <button class="btn btn-mys-green fw-semibold px-3 shadow-sm" type="button" onclick="descargarReporteExcelIsem()" title="Descargar reporte filtrado en Excel (.xlsx)">
            <i class="bi bi-file-earmark-excel-fill me-1"></i>Exportar Excel
          </button>
          <button class="btn btn-white bg-white border shadow-sm" type="button" onclick="init()" title="Recargar datos">
            <i class="bi bi-arrow-clockwise"></i>
          </button>
        </div>
      </div>

      <!-- VISTA 1: DIRECTORIO DE PERSONAL EN FORMATO MATRIZ -->
      <div id="directoryView">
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

        <!-- Tabla Matriz con Encabezados Interactivos (Ordenar + Filtrar) -->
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

      <!-- VISTA 2: PERFIL INDIVIDUAL CONSOLIDADO DEL TRABAJADOR (ISEM + INDUSTRY/ADMIN) -->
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

        <!-- ALERTA AUTOMÁTICA DE CAPACITACIONES VENCIDAS / POR VENCER -->
        <div id="workerExpiredAlertBox" class="d-none mb-4"></div>

        <!-- Tarjeta Cabecera del Trabajador -->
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

        <!-- Barra de Buscador Unificado dentro de la Ficha -->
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
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3" id="detailCompletedCount">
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

      <!-- Filtros Industry -->
      <div class="filter-panel-highlighted p-3 p-md-4 mb-4">
        <div class="row g-3 align-items-end">
          <div class="col-12 col-lg-4">
            <label for="indSearchInput" class="form-label fw-semibold small text-dark mb-1">
              Buscar por DNI o Apellidos y Nombres
            </label>
            <div class="input-group input-group-sm">
              <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
              <input type="text" class="form-control bg-white" id="indSearchInput" placeholder="Ej. 41775553 o ESPINOZA..." autocomplete="off">
            </div>
          </div>

          <div class="col-12 col-md-4 col-lg-3">
            <label for="indCourseFilter" class="form-label fw-semibold small text-dark mb-1">
              Tipo de Capacitación
            </label>
            <select class="form-select form-select-sm bg-white" id="indCourseFilter">
              <option value="">Todas las capacitaciones</option>
            </select>
          </div>

          <div class="col-6 col-md-4 col-lg-3">
            <label for="indCompanyFilter" class="form-label fw-semibold small text-dark mb-1">
              Empresa Certificadora
            </label>
            <select class="form-select form-select-sm bg-white" id="indCompanyFilter">
              <option value="">Todas las empresas</option>
            </select>
          </div>

          <div class="col-6 col-md-4 col-lg-2">
            <label for="indStatusFilter" class="form-label fw-semibold small text-dark mb-1">
              Vigencia Fecha
            </label>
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
            <label class="form-check-label small fw-semibold text-dark" for="indOnlyActiveSwitch">
              Ocultar personal <code>RETIRADO</code> en hoja Excel
            </label>
          </div>

          <button type="button" class="btn btn-outline-secondary btn-sm bg-white fw-semibold px-3" id="indBtnClear">
            <i class="bi bi-eraser-fill me-1"></i>Limpiar
          </button>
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
</div>

<!-- Popover Global Flotante para Ordenar y Filtrar Encabezados -->
<div id="columnPopoverMenu" class="col-popover-menu d-none" onclick="event.stopPropagation()"></div>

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
          <a id="constanciaDownloadBtn" href="#" download="Constancia.png" class="btn btn-mys-green btn-sm fw-semibold">
            <i class="bi bi-download me-1"></i>Descargar Imagen (PNG)
          </a>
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
<script>
  const BASE_URL = "https://systemsft.com/CERTIFICADOS%20ISEM/";
  const PHOTO_BASE_URL = "FOTOGRAFIAS/";
  const PHOTO_EXTENSIONS = ["jpg", "jpeg", "png", "webp", "JPG", "JPEG", "PNG"];
  const MESES_CORTOS = ["ene", "feb", "mar", "abr", "may", "jun", "jul", "ago", "sep", "oct", "nov", "dic"];

  const MATRIX_COLUMN_LABELS = {
    nombre: "Trabajador",
    emo: "EMO",
    induccionGeneral: "Inducción General",
    lototo: "LOTOTO",
    altura: "Altura",
    ec: "E. Confin.",
    caliente: "Caliente",
    izaje: "Izaje",
    tecles: "Tecles",
    polipastos: "Polipastos",
    induccionMinera: "Inducción Minera"
  };

  const STATUS_FILTER_LABELS = {
    VIGENTE: "Vigente (✓)",
    POR_VENCER: "Por vencer (!)",
    VENCIDO: "Vencido (✕)",
    SIN_REGISTRO: "Sin registro (-)"
  };

  let rawRecords = [];
  let personalMap = {};
  let emoMap = {};
  let workersList = [];
  let currentFilteredWorkers = [];
  let catalogFamilies = new Map();
  let selectedWorkerDni = null;
  let detailVisibleRecords = [];
  let currentModalIndex = -1;
  const resolvedPhotoCache = {};

  let matrixSort = { col: "nombre", dir: "asc" };
  let matrixColFilters = {};
  let activePopoverCol = null;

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
  const columnPopoverMenu = document.getElementById("columnPopoverMenu");

  // =========================================================================
  // MOSTRAR / OCULTAR SIDEBAR LATERAL
  // =========================================================================
  function applySidebarState(isCollapsed) {
    const shell = document.getElementById("appShell");
    const icon = document.getElementById("sidebarToggleIcon");
    const btn = document.getElementById("btnToggleSidebar");

    shell.classList.toggle("sidebar-collapsed", isCollapsed);
    if (icon) {
      icon.className = isCollapsed ? "bi bi-layout-sidebar" : "bi bi-layout-sidebar-inset";
    }
    if (btn) {
      btn.title = isCollapsed ? "Expandir menú lateral" : "Ocultar / contraer menú lateral";
    }
  }

  function toggleSidebar() {
    const shell = document.getElementById("appShell");
    const nextState = !shell.classList.contains("sidebar-collapsed");
    applySidebarState(nextState);
    try {
      localStorage.setItem("mys_sidebar_collapsed", nextState ? "1" : "0");
    } catch (e) {}
  }

  (function restoreSidebarPreference() {
    try {
      if (localStorage.getItem("mys_sidebar_collapsed") === "1") {
        applySidebarState(true);
      }
    } catch (e) {}
  })();

  function switchModule(moduleName) {
    const modIsem = document.getElementById("moduleIsem");
    const modInd  = document.getElementById("moduleIndustry");
    const btnIsem = document.getElementById("navBtnIsem");
    const btnInd  = document.getElementById("navBtnIndustry");

    closeColumnMenu();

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
  // MENÚ INTERACTIVO DE ORDENAR Y FILTRAR POR COLUMNA EN LA MATRIZ
  // =========================================================================
  function getWorkerColStateCode(worker, colKey) {
    if (colKey === "emo") {
      if (!worker.emo || !worker.emo.venc) return "SIN_REGISTRO";
      return worker.emo._estado ? worker.emo._estado.code : "SIN_REGISTRO";
    }
    const c = worker.matrixCols[colKey];
    if (!c) return "SIN_REGISTRO";
    return c._estado ? c._estado.code : "SIN_REGISTRO";
  }

  function getWorkerColTimestamp(worker, colKey) {
    if (colKey === "emo") {
      if (!worker.emo || !worker.emo.vencIso) return null;
      const [y, m, d] = worker.emo.vencIso.split("-").map(Number);
      return new Date(y, m - 1, d).getTime();
    }
    const c = worker.matrixCols[colKey];
    if (!c) return null;
    if (c.vi) {
      const [y, m, d] = c.vi.split("-").map(Number);
      return new Date(y, m - 1, d).getTime();
    }
    return c._ts || null;
  }

  function toggleColumnMenu(event, colKey) {
    event.stopPropagation();
    if (activePopoverCol === colKey && !columnPopoverMenu.classList.contains("d-none")) {
      closeColumnMenu();
      return;
    }

    activePopoverCol = colKey;
    const btn = event.currentTarget;
    const rect = btn.getBoundingClientRect();

    let html = `<div class="col-popover-header">Ordenar • ${MATRIX_COLUMN_LABELS[colKey]}</div>`;

    if (colKey === "nombre") {
      const isAsc = matrixSort.col === "nombre" && matrixSort.dir === "asc";
      const isDesc = matrixSort.col === "nombre" && matrixSort.dir === "desc";
      html += `
        <button type="button" class="col-popover-item ${isAsc ? "active" : ""}" onclick="applyColumnSort('nombre', 'asc')">
          <i class="bi bi-sort-alpha-down text-success"></i>
          <span>Ordenar: A → Z</span>
        </button>
        <button type="button" class="col-popover-item ${isDesc ? "active" : ""}" onclick="applyColumnSort('nombre', 'desc')">
          <i class="bi bi-sort-alpha-up text-success"></i>
          <span>Ordenar: Z → A</span>
        </button>
      `;
    } else {
      const isAsc = matrixSort.col === colKey && matrixSort.dir === "asc";
      const isDesc = matrixSort.col === colKey && matrixSort.dir === "desc";
      const currentFilter = matrixColFilters[colKey] || "";

      html += `
        <button type="button" class="col-popover-item ${isAsc ? "active" : ""}" onclick="applyColumnSort('${colKey}', 'asc')">
          <i class="bi bi-arrow-up text-success"></i>
          <span>Ordenar: Próximos a vencer</span>
        </button>
        <button type="button" class="col-popover-item ${isDesc ? "active" : ""}" onclick="applyColumnSort('${colKey}', 'desc')">
          <i class="bi bi-arrow-down text-success"></i>
          <span>Ordenar: Más vigentes / lejanos</span>
        </button>
        <hr class="my-1 opacity-25">
        <div class="col-popover-header">Filtrar por Estado</div>
        <button type="button" class="col-popover-item ${currentFilter === "" ? "active" : ""}" onclick="applyColumnFilter('${colKey}', '')">
          <span class="col-check-box">${currentFilter === "" ? '<i class="bi bi-check"></i>' : ""}</span>
          <span>Todos</span>
        </button>
        <button type="button" class="col-popover-item ${currentFilter === "VIGENTE" ? "active" : ""}" onclick="applyColumnFilter('${colKey}', 'VIGENTE')">
          <span class="col-check-box">${currentFilter === "VIGENTE" ? '<i class="bi bi-check"></i>' : ""}</span>
          <span>Vigente (✓)</span>
        </button>
        <button type="button" class="col-popover-item ${currentFilter === "POR_VENCER" ? "active" : ""}" onclick="applyColumnFilter('${colKey}', 'POR_VENCER')">
          <span class="col-check-box">${currentFilter === "POR_VENCER" ? '<i class="bi bi-check"></i>' : ""}</span>
          <span>Por vencer (!)</span>
        </button>
        <button type="button" class="col-popover-item ${currentFilter === "VENCIDO" ? "active" : ""}" onclick="applyColumnFilter('${colKey}', 'VENCIDO')">
          <span class="col-check-box">${currentFilter === "VENCIDO" ? '<i class="bi bi-check"></i>' : ""}</span>
          <span>Vencido (✕)</span>
        </button>
        <button type="button" class="col-popover-item ${currentFilter === "SIN_REGISTRO" ? "active" : ""}" onclick="applyColumnFilter('${colKey}', 'SIN_REGISTRO')">
          <span class="col-check-box">${currentFilter === "SIN_REGISTRO" ? '<i class="bi bi-check"></i>' : ""}</span>
          <span>Sin registro (-)</span>
        </button>
      `;
    }

    columnPopoverMenu.innerHTML = html;
    columnPopoverMenu.classList.remove("d-none");

    const popW = 245;
    let left = rect.left;
    if (left + popW > window.innerWidth - 12) {
      left = window.innerWidth - popW - 12;
    }
    if (left < 12) left = 12;

    let top = rect.bottom + 6;
    const popH = columnPopoverMenu.offsetHeight || 290;
    if (top + popH > window.innerHeight - 12) {
      top = Math.max(12, rect.top - popH - 6);
    }

    columnPopoverMenu.style.left = `${left}px`;
    columnPopoverMenu.style.top = `${top}px`;
  }

  function closeColumnMenu() {
    activePopoverCol = null;
    columnPopoverMenu.classList.add("d-none");
  }

  function applyColumnSort(colKey, dir) {
    matrixSort = { col: colKey, dir };
    closeColumnMenu();
    renderWorkersDirectory();
  }

  function applyColumnFilter(colKey, statusCode) {
    if (!statusCode) {
      delete matrixColFilters[colKey];
    } else {
      matrixColFilters[colKey] = statusCode;
    }
    closeColumnMenu();
    renderWorkersDirectory();
  }

  function updateMatrixHeaderIndicators() {
    Object.keys(MATRIX_COLUMN_LABELS).forEach(colKey => {
      const btn = document.getElementById(`thBtn_${colKey}`);
      const badge = document.getElementById(`thBadge_${colKey}`);
      if (!btn || !badge) return;

      const isSorted = matrixSort.col === colKey;
      const hasFilter = Boolean(matrixColFilters[colKey]);
      btn.classList.toggle("has-active-col", (isSorted && colKey !== "nombre") || hasFilter);

      let iconHtml = "";
      if (isSorted) {
        iconHtml += matrixSort.dir === "asc"
          ? `<i class="bi bi-arrow-up"></i> `
          : `<i class="bi bi-arrow-down"></i> `;
      }
      if (colKey !== "nombre") {
        iconHtml += hasFilter
          ? `<i class="bi bi-funnel-fill"></i>`
          : `<i class="bi bi-funnel"></i>`;
      }
      badge.innerHTML = iconHtml;
    });
  }

  function renderActiveFilterPills() {
    const container = document.getElementById("activeFilterPillsContainer");
    const pills = [];

    if (searchInput.value.trim()) {
      pills.push({
        label: `Búsqueda: "${searchInput.value.trim()}"`,
        clear: () => { searchInput.value = ""; }
      });
    }
    if (unidad2Filter.value) {
      const txt = unidad2Filter.options[unidad2Filter.selectedIndex]?.text || unidad2Filter.value;
      pills.push({
        label: `Unidad 2: ${txt}`,
        clear: () => { unidad2Filter.value = ""; }
      });
    }
    if (courseCatalogFilter.value) {
      const txt = courseCatalogFilter.options[courseCatalogFilter.selectedIndex]?.text || "";
      pills.push({
        label: `Curso: ${txt}`,
        clear: () => { courseCatalogFilter.value = ""; }
      });
    }
    if (workerStatusFilter.value) {
      const txt = workerStatusFilter.options[workerStatusFilter.selectedIndex]?.text || "";
      pills.push({
        label: `Situación: ${txt}`,
        clear: () => { workerStatusFilter.value = ""; }
      });
    }
    if (switchActiveWorkers.checked) {
      pills.push({
        label: "Solo Vigencia = SI",
        clear: () => { switchActiveWorkers.checked = false; }
      });
    }
    Object.entries(matrixColFilters).forEach(([colKey, stCode]) => {
      pills.push({
        label: `${MATRIX_COLUMN_LABELS[colKey]}: ${STATUS_FILTER_LABELS[stCode] || stCode}`,
        clear: () => { delete matrixColFilters[colKey]; }
      });
    });
    if (matrixSort.col !== "nombre" || matrixSort.dir !== "asc") {
      const dirLabel = matrixSort.col === "nombre"
        ? (matrixSort.dir === "desc" ? "Z → A" : "A → Z")
        : (matrixSort.dir === "asc" ? "Próximos a vencer" : "Más vigentes");
      pills.push({
        label: `Orden: ${MATRIX_COLUMN_LABELS[matrixSort.col]} (${dirLabel})`,
        clear: () => { matrixSort = { col: "nombre", dir: "asc" }; }
      });
    }

    if (pills.length === 0) {
      container.innerHTML = `<span class="text-muted small">Sin filtros activos (mostrando todo el personal)</span>`;
      return;
    }

    container.innerHTML = pills.map((p, idx) => `
      <span class="active-filter-pill">
        <span>${p.label}</span>
        <button type="button" onclick="removeFilterPill(${idx})" title="Quitar filtro">×</button>
      </span>
    `).join("");

    window._currentPillClearHandlers = pills.map(p => p.clear);
  }

  function removeFilterPill(idx) {
    if (window._currentPillClearHandlers && window._currentPillClearHandlers[idx]) {
      window._currentPillClearHandlers[idx]();
      renderWorkersDirectory();
    }
  }

  document.addEventListener("click", () => closeColumnMenu());
  window.addEventListener("scroll", () => closeColumnMenu(), true);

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

    ctx.fillStyle = "#1b3b2b";
    ctx.fillRect(12, 12, W - 24, 155);

    ctx.fillStyle = "#356f42";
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

    ctx.fillStyle = "#bbf7d0";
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
    ctx.fillStyle = "#1b3b2b";
    ctx.fill();

    ctx.fillStyle = "#ffffff";
    ctx.font = "bold 16px 'Segoe UI', Arial, sans-serif";
    ctx.fillText(`RESUMEN: ${vigentesTotal} de ${highRiskItems.length} capacitaciones de alto riesgo vigentes`, 58, footerY + 30);

    ctx.fillStyle = "#cbd5e1";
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
      const p = personalMap[w.dni] || {};
      const rawEmo = emoMap[w.dni] || null;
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

      for (const [colKey, requiredStatus] of Object.entries(matrixColFilters)) {
        const workerColStatus = getWorkerColStateCode(w, colKey);
        if (workerColStatus !== requiredStatus) return false;
      }

      if (!query) return true;
      return w.dni.includes(query) ||
             normalizeText(w.nombre).includes(query) ||
             normalizeText(w.cargo).includes(query) ||
             normalizeText(w.unidad2).includes(query);
    });

    filtered.sort((a, b) => {
      if (matrixSort.col === "nombre") {
        const cmp = a.nombre.localeCompare(b.nombre);
        return matrixSort.dir === "asc" ? cmp : -cmp;
      }

      const tsA = getWorkerColTimestamp(a, matrixSort.col);
      const tsB = getWorkerColTimestamp(b, matrixSort.col);

      if (tsA === null && tsB === null) return a.nombre.localeCompare(b.nombre);
      if (tsA === null) return 1;
      if (tsB === null) return -1;

      const diff = tsA - tsB;
      if (diff === 0) return a.nombre.localeCompare(b.nombre);
      return matrixSort.dir === "asc" ? diff : -diff;
    });

    currentFilteredWorkers = filtered;
    updateMatrixHeaderIndicators();
    renderActiveFilterPills();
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
      { wch: 5 },
      { wch: 11 },
      { wch: 36 },
      { wch: 26 },
      { wch: 26 },
      { wch: 20 },
      { wch: 15 },
      { wch: 16 },
      { wch: 18 },
      { wch: 22 },
      { wch: 22 },
      { wch: 22 },
      { wch: 22 },
      { wch: 22 },
      { wch: 22 },
      { wch: 22 },
      { wch: 22 },
      { wch: 22 },
      { wch: 16 },
      { wch: 18 },
      { wch: 16 }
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
    closeColumnMenu();

    directoryView.classList.add("d-none");
    workerDetailView.classList.remove("d-none");
    window.scrollTo({ top: 0, behavior: "smooth" });

    document.getElementById("detailName").textContent = worker.nombre;
    document.getElementById("detailDni").textContent = `DNI: ${worker.dni}`;

    const u2Badge = document.getElementById("detailUnidad2Badge");
    u2Badge.innerHTML = worker.unidad2
      ? `<span class="badge bg-success-subtle text-success border border-success-subtle">${worker.unidad2}</span>`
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
              <button type="button" class="btn btn-mys-green fw-medium" onclick="openPdfModal(${idx})" title="Vista rápida">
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
      const [resIsem, resEmo] = await Promise.all([
        fetch(`datos_protegidos.php?v=${Date.now()}`, { credentials: "same-origin" }),
        fetch(`emo_data.php?v=${Date.now()}`, { credentials: "same-origin" }).catch(() => null)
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

      document.getElementById("badgeUpdate").innerHTML = `<i class="bi bi-clock-history me-1"></i>Actualizado: ${data.actualizado || "OK"}`;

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
    matrixColFilters = {};
    matrixSort = { col: "nombre", dir: "asc" };
    closeColumnMenu();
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