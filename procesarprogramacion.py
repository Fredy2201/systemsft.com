import os
import re
import json
import threading
import subprocess
import unicodedata
from datetime import datetime, date
import tkinter as tk
from tkinter import filedialog, messagebox
import fitz  # PyMuPDF

# ==============================================================================
# CONFIGURACIÓN INICIAL Y PERSISTENCIA DE RUTAS
# ==============================================================================
CARPETA_DEFAULT = r"C:\Users\MYSSAP15-UC\Documents\AUXILIAR DE TAREO\WEB"
ARCHIVO_CONFIG = os.path.join(os.path.dirname(os.path.abspath(__file__)), "config_auditor.json")

# Capacitaciones obligatorias a verificar (desde Inducción General hasta Izaje, sin EMO)
CURSOS_OBLIGATORIOS_HASTA_IZAJE = [
    ("IND. GENERAL", ["INDUCCION GENERAL", "SEGURIDAD Y SALUD EN EL TRABAJO"]),
    ("LOTOTO", ["AISLAMIENTO", "LOTOTO", "BLOQUEO"]),
    ("ALTURA", ["ALTURA"]),
    ("E. CONFIN.", ["CONFINADO"]),
    ("CALIENTE", ["CALIENTE"]),
    ("IZAJE", ["IZAJE", "CARGA"]),
]

# Cursos puntuales que NO deben evaluarse como vencimientos
CURSOS_IGNORADOS = [
    "PARADA",
]


def cargar_config_rutas() -> dict:
    defaults = {
        "pdf": "",
        "isem": os.path.join(CARPETA_DEFAULT, "datos_isem.json"),
        "personal": os.path.join(CARPETA_DEFAULT, "personal_lista.json"),
        "incluir_por_vencer": True
    }
    if os.path.exists(ARCHIVO_CONFIG):
        try:
            with open(ARCHIVO_CONFIG, "r", encoding="utf-8") as f:
                saved = json.load(f)
                defaults.update(saved)
        except Exception:
            pass
    return defaults


def guardar_config_rutas(cfg: dict):
    try:
        with open(ARCHIVO_CONFIG, "w", encoding="utf-8") as f:
            json.dump(cfg, f, ensure_ascii=False, indent=2)
    except Exception:
        pass


# ==============================================================================
# UTILIDADES DE TEXTO Y FECHAS (IDÉNTICAS AL PORTAL WEB)
# ==============================================================================
def normalizar_texto(texto: str) -> str:
    if not texto:
        return ""
    texto = unicodedata.normalize("NFD", str(texto))
    texto = "".join(c for c in texto if unicodedata.category(c) != "Mn")
    return re.sub(r"\s+", " ", texto).strip().upper()


def es_curso_ignorado(nombre_curso: str) -> bool:
    norm = normalizar_texto(nombre_curso)
    return any(ign in norm for ign in CURSOS_IGNORADOS)


def separar_nombre_y_horario(texto_linea: str) -> str:
    """Elimina horarios entre paréntesis o sueltos al final de la línea, ej: (22:00 - 6:00)."""
    sin_horario = re.sub(r"\(\s*\d{1,2}:\d{2}.*?\)", "", texto_linea)
    sin_horario = re.sub(r"\b\d{1,2}:\d{2}\s*(?:[-–]|a|A)\s*\d{1,2}:\d{2}\b", "", sin_horario)
    return re.sub(r"\s+", " ", sin_horario).strip()


def limpiar_familia_curso(nombre_curso: str) -> str:
    norm = normalizar_texto(nombre_curso)
    norm = re.sub(r"\s*-\s*REVALIDACION", "", norm)
    norm = re.sub(r"\s+REVALIDACION", "", norm)
    return norm.strip()


def nombre_corto_curso(nombre_curso: str) -> str:
    norm = normalizar_texto(nombre_curso)
    if "AISLAMIENTO" in norm or "LOTOTO" in norm or "BLOQUEO" in norm:
        return "LOTOTO"
    if "ALTURA" in norm:
        return "ALTURA"
    if "CONFINADO" in norm:
        return "E. CONFIN."
    if "CALIENTE" in norm:
        return "CALIENTE"
    if "IZAJE" in norm or "CARGA" in norm:
        return "IZAJE"
    if "TECLE" in norm:
        return "TECLES"
    if "POLIPASTO" in norm:
        return "POLIPASTOS"
    if "INDUCCION GENERAL" in norm or "SEGURIDAD Y SALUD EN EL TRABAJO" in norm:
        return "IND. GENERAL"
    if "INDUCCION MINERA" in norm or "MINERA" in norm:
        return "IND. MINERA"
    return limpiar_familia_curso(nombre_curso)[:18]


def meses_vigencia_curso(nombre_curso: str) -> int:
    norm = normalizar_texto(nombre_curso)
    # Aislamiento = 1 año (12 meses)
    if "AISLAMIENTO" in norm or "LOTOTO" in norm or "BLOQUEO" in norm:
        return 12
    # Inducción General, Caliente, Confinado, Altura e Izaje de Cargas = 2 años (24 meses)
    if any(k in norm for k in [
        "INDUCCION GENERAL",
        "SEGURIDAD Y SALUD EN EL TRABAJO",
        "CALIENTE",
        "CONFINADO",
        "ALTURA",
        "CARGA",
        "IZAJE"
    ]):
        return 24
    # Resto = 1 año (12 meses)
    return 12


def sumar_meses(fecha_dt: date, meses: int) -> date:
    anio = fecha_dt.year + (fecha_dt.month - 1 + meses) // 12
    mes = (fecha_dt.month - 1 + meses) % 12 + 1
    dias_mes = [
        31,
        29 if (anio % 4 == 0 and (anio % 100 != 0 or anio % 400 == 0)) else 28,
        31,
        30,
        31,
        30,
        31,
        31,
        30,
        31,
        30,
        31
    ][mes - 1]
    dia = min(fecha_dt.day, dias_mes)
    return date(anio, mes, dia)


def parsear_fecha(valor) -> date | None:
    if isinstance(valor, datetime):
        return valor.date()
    if isinstance(valor, date):
        return valor
    s = re.sub(r"[\s\xa0]+", "", str(valor or ""))
    if not s:
        return None

    for fmt in ("%d-%m-%Y", "%d/%m/%Y", "%d-%m-%y", "%d/%m/%y", "%Y-%m-%d"):
        try:
            dt = datetime.strptime(s, fmt).date()
            if dt.year < 100:
                dt = dt.replace(year=dt.year + 2000)
            return dt
        except ValueError:
            continue
    return None


# ==============================================================================
# CARGA DE ARCHIVOS SELECCIONADOS (SOLO ISEM Y LISTA DE PERSONAL)
# ==============================================================================
def cargar_personal_lista(ruta_json: str) -> dict:
    if not ruta_json or not os.path.exists(ruta_json):
        return {}

    with open(ruta_json, "r", encoding="utf-8") as f:
        data = json.load(f)

    personal_map = {}
    if isinstance(data, dict):
        if "personal_map" in data and isinstance(data["personal_map"], dict):
            data = data["personal_map"]
        for k, v in data.items():
            dni = re.sub(r"\D", "", str(k)).zfill(8)
            if isinstance(v, dict):
                personal_map[dni] = v
            else:
                personal_map[dni] = {"nombre": str(v)}
    elif isinstance(data, list):
        for item in data:
            if not isinstance(item, dict):
                continue
            raw_dni = item.get("dni") or item.get("DNI") or item.get("d") or ""
            dni = re.sub(r"\D", "", str(raw_dni)).zfill(8)
            if dni and dni != "00000000":
                personal_map[dni] = item

    return personal_map


def cargar_registros_isem(ruta_json: str) -> list:
    if not ruta_json or not os.path.exists(ruta_json):
        raise FileNotFoundError(f"No se encontró el archivo JSON de ISEM:\n{ruta_json}")

    with open(ruta_json, "r", encoding="utf-8") as f:
        data = json.load(f)

    if isinstance(data, dict):
        return data.get("registros", [])
    if isinstance(data, list):
        return data
    return []


def construir_indice_trabajadores(
    registros_isem: list,
    personal_map: dict,
    fecha_referencia: date,
    incluir_por_vencer: bool
) -> list:
    por_dni = {}

    for dni, p in personal_map.items():
        nombre_p = (
            p.get("nombre")
            or p.get("nombres")
            or p.get("trabajador")
            or p.get("APELLIDOS Y NOMBRES")
            or ""
        ).strip()
        if nombre_p:
            por_dni[dni] = {
                "dni": dni,
                "nombre": nombre_p,
                "nombre_norm": normalizar_texto(nombre_p),
                "tokens": set(normalizar_texto(nombre_p).split()),
                "cursos": {},
                "tiene_isem": False
            }

    for r in registros_isem:
        dni = re.sub(r"\D", "", str(r.get("d", ""))).zfill(8)
        nombre = str(r.get("n", "")).strip()
        curso = str(r.get("t", "")).strip()
        f_emision = parsear_fecha(r.get("f", ""))
        if not dni or dni == "00000000" or not curso or not f_emision:
            continue

        # Ignorar capacitaciones puntuales (ej. Inducción por Parada)
        if es_curso_ignorado(curso):
            continue

        if dni not in por_dni:
            if not nombre:
                continue
            por_dni[dni] = {
                "dni": dni,
                "nombre": nombre,
                "nombre_norm": normalizar_texto(nombre),
                "tokens": set(normalizar_texto(nombre).split()),
                "cursos": {},
                "tiene_isem": True
            }
        else:
            por_dni[dni]["tiene_isem"] = True
            if nombre and len(nombre) > len(por_dni[dni]["nombre"]):
                por_dni[dni]["nombre"] = nombre
                por_dni[dni]["nombre_norm"] = normalizar_texto(nombre)
                por_dni[dni]["tokens"] = set(normalizar_texto(nombre).split())

        familia = limpiar_familia_curso(curso)
        meses = meses_vigencia_curso(curso)
        f_venc = sumar_meses(f_emision, meses)

        actual = por_dni[dni]["cursos"].get(familia)
        if actual is None or f_emision >= actual["emision"]:
            por_dni[dni]["cursos"][familia] = {
                "titulo": curso,
                "familia": familia,
                "corto": nombre_corto_curso(curso),
                "emision": f_emision,
                "venc": f_venc
            }

    trabajadores = []
    for dni, info in por_dni.items():
        vencidos_raw = []
        por_vencer_raw = []
        faltantes = []

        familias_registradas = list(info["cursos"].keys())
        for c in info["cursos"].values():
            dias = (c["venc"] - fecha_referencia).days
            txt_fecha = c["venc"].strftime("%d/%m/%y")
            if dias < 0:
                vencidos_raw.append((dias, f"{c['corto']} ({txt_fecha})"))
            elif incluir_por_vencer and dias <= 30:
                por_vencer_raw.append((dias, f"{c['corto']} ({txt_fecha})"))

        vencidos_raw.sort(key=lambda x: x[0])
        por_vencer_raw.sort(key=lambda x: x[0])

        vencidos = [item[1] for item in vencidos_raw]
        por_vencer = [item[1] for item in por_vencer_raw]

        for etiqueta_curso, keywords in CURSOS_OBLIGATORIOS_HASTA_IZAJE:
            tiene_curso = any(
                any(kw in fam for kw in keywords)
                for fam in familias_registradas
            )
            if not tiene_curso:
                faltantes.append(etiqueta_curso)

        info["vencidos"] = vencidos
        info["por_vencer"] = por_vencer
        info["faltantes"] = faltantes
        trabajadores.append(info)

    return trabajadores


# ==============================================================================
# DIBUJO DE RESALTADOS EN EL PDF (RECORTANDO EL HORARIO)
# ==============================================================================
def resaltar_nombre_y_etiqueta(
    page: fitz.Page,
    bbox_nombre: fitz.Rect,
    bbox_linea_completa: fitz.Rect,
    texto_etiqueta: str,
    fill_nombre: tuple,
    border_nombre: tuple,
    fill_badge: tuple,
    text_badge: tuple,
    fontsize: float = 5.8
):
    rect_nombre = fitz.Rect(
        bbox_nombre.x0 - 2,
        bbox_nombre.y0 - 0.5,
        bbox_nombre.x1 + 2,
        bbox_nombre.y1 + 0.5
    )
    page.draw_rect(
        rect_nombre,
        color=border_nombre,
        fill=fill_nombre,
        width=0.5,
        fill_opacity=0.45
    )

    ancho_texto = fitz.get_text_length(texto_etiqueta, fontname="hebo", fontsize=fontsize)
    x_badge0 = bbox_linea_completa.x1 + 5
    y_badge0 = bbox_linea_completa.y0 - 0.5
    x_badge1 = x_badge0 + ancho_texto + 6
    y_badge1 = bbox_linea_completa.y1 + 0.8

    rect_badge = fitz.Rect(x_badge0, y_badge0, x_badge1, y_badge1)
    page.draw_rect(
        rect_badge,
        color=fill_badge,
        fill=fill_badge,
        width=0.4,
        radius=0.15
    )

    page.insert_text(
        fitz.Point(x_badge0 + 3, bbox_linea_completa.y1 - 1.3),
        texto_etiqueta,
        fontsize=fontsize,
        fontname="hebo",
        color=text_badge
    )


# ==============================================================================
# PROCESAMIENTO DEL PDF DE PROGRAMACIÓN
# ==============================================================================
def detectar_fecha_programacion(doc: fitz.Document) -> date:
    texto_p1 = doc[0].get_text("text")
    m = re.search(
        r"PROGRAMACI[ÓO]N\s*[-–]?\s*\(?(\d{2}[/-]\d{2}[/-]\d{4})\)?",
        texto_p1,
        re.IGNORECASE
    )
    if m:
        f = parsear_fecha(m.group(1))
        if f:
            return f
    return date.today()


def buscar_trabajador_en_linea(linea_norm: str, trabajadores: list) -> dict | None:
    if len(linea_norm) < 8:
        return None

    palabras_linea = set(linea_norm.split())
    if len(palabras_linea) < 2:
        return None

    mejor_match = None
    mejor_puntaje = 0

    for t in trabajadores:
        if t["nombre_norm"] == linea_norm:
            return t

        comunes = palabras_linea.intersection(t["tokens"])
        min_req = 2 if len(t["tokens"]) == 2 else 3
        if len(comunes) >= min_req and len(comunes) > mejor_puntaje:
            mejor_puntaje = len(comunes)
            mejor_match = t

    return mejor_match


def auditar_pdf_programacion(
    ruta_pdf_entrada: str,
    ruta_isem: str,
    ruta_personal: str,
    incluir_por_vencer: bool
):
    if not ruta_pdf_entrada or not os.path.exists(ruta_pdf_entrada):
        raise FileNotFoundError("Debes seleccionar un archivo PDF de programación válido.")

    doc = fitz.open(ruta_pdf_entrada)
    fecha_prog = detectar_fecha_programacion(doc)

    personal_map = cargar_personal_lista(ruta_personal)
    registros_isem = cargar_registros_isem(ruta_isem)

    trabajadores = construir_indice_trabajadores(
        registros_isem, personal_map, fecha_prog, incluir_por_vencer
    )

    total_encontrados = 0
    total_con_vencidos = 0
    total_con_faltantes = 0
    resumen_vencidos = []
    resumen_otros = []

    for num_pag, page in enumerate(doc, start=1):
        ancho_pag = page.rect.width
        x_min_personal = ancho_pag * 0.45
        x_max_personal = ancho_pag * 0.78

        data = page.get_text("dict")
        for block in data.get("blocks", []):
            if block.get("type") != 0:
                continue
            for line in block.get("lines", []):
                bbox_linea = fitz.Rect(line["bbox"])
                centro_x = (bbox_linea.x0 + bbox_linea.x1) / 2

                if not (x_min_personal <= centro_x <= x_max_personal):
                    continue

                texto_linea = " ".join(span["text"] for span in line["spans"]).strip()
                solo_nombre = separar_nombre_y_horario(texto_linea)
                linea_norm = normalizar_texto(solo_nombre)

                trabajador = buscar_trabajador_en_linea(linea_norm, trabajadores)
                if not trabajador:
                    continue

                if len(solo_nombre) < len(texto_linea) and len(texto_linea) > 0:
                    proporcion = len(solo_nombre) / len(texto_linea)
                    x1_nombre = bbox_linea.x0 + (bbox_linea.width * proporcion)
                    bbox_nombre = fitz.Rect(bbox_linea.x0, bbox_linea.y0, x1_nombre, bbox_linea.y1)
                else:
                    bbox_nombre = bbox_linea

                total_encontrados += 1
                vencidos = trabajador["vencidos"]
                por_vencer = trabajador["por_vencer"]
                faltantes = trabajador["faltantes"]

                if vencidos:
                    total_con_vencidos += 1
                    if faltantes:
                        total_con_faltantes += 1

                    partes = ["VENCIDO: " + ", ".join(vencidos)]
                    if por_vencer:
                        partes.append("POR VENCER: " + ", ".join(por_vencer))
                    if faltantes:
                        partes.append("FALTA: " + ", ".join(faltantes))

                    etiqueta = " | ".join(partes)
                    resaltar_nombre_y_etiqueta(
                        page=page,
                        bbox_nombre=bbox_nombre,
                        bbox_linea_completa=bbox_linea,
                        texto_etiqueta=etiqueta,
                        fill_nombre=(1.0, 0.78, 0.78),
                        border_nombre=(0.86, 0.12, 0.12),
                        fill_badge=(0.84, 0.10, 0.10),
                        text_badge=(1.0, 1.0, 1.0),
                        fontsize=5.8
                    )
                    resumen_vencidos.append(f"[Pág {num_pag}] {trabajador['nombre']} -> {etiqueta}")

                elif por_vencer:
                    if faltantes:
                        total_con_faltantes += 1
                    partes = ["POR VENCER: " + ", ".join(por_vencer)]
                    if faltantes:
                        partes.append("FALTA: " + ", ".join(faltantes))

                    etiqueta = " | ".join(partes)
                    resaltar_nombre_y_etiqueta(
                        page=page,
                        bbox_nombre=bbox_nombre,
                        bbox_linea_completa=bbox_linea,
                        texto_etiqueta=etiqueta,
                        fill_nombre=(1.0, 0.94, 0.65),
                        border_nombre=(0.85, 0.55, 0.0),
                        fill_badge=(0.98, 0.80, 0.15),
                        text_badge=(0.20, 0.12, 0.0),
                        fontsize=5.7
                    )
                    resumen_otros.append(f"[Pág {num_pag}] {trabajador['nombre']} -> {etiqueta}")

                elif faltantes:
                    total_con_faltantes += 1
                    etiqueta = "FALTA: " + ", ".join(faltantes)
                    resaltar_nombre_y_etiqueta(
                        page=page,
                        bbox_nombre=bbox_nombre,
                        bbox_linea_completa=bbox_linea,
                        texto_etiqueta=etiqueta,
                        fill_nombre=(0.82, 0.91, 1.0),
                        border_nombre=(0.15, 0.42, 0.85),
                        fill_badge=(0.84, 0.92, 1.0),
                        text_badge=(0.08, 0.25, 0.62),
                        fontsize=5.7
                    )
                    resumen_otros.append(f"[Pág {num_pag}] {trabajador['nombre']} -> {etiqueta}")

                else:
                    resaltar_nombre_y_etiqueta(
                        page=page,
                        bbox_nombre=bbox_nombre,
                        bbox_linea_completa=bbox_linea,
                        texto_etiqueta="OK (Completo)",
                        fill_nombre=(0.82, 0.97, 0.86),
                        border_nombre=(0.10, 0.62, 0.28),
                        fill_badge=(0.82, 0.97, 0.86),
                        text_badge=(0.06, 0.45, 0.18),
                        fontsize=5.7
                    )

    resumen_ordenado = resumen_vencidos + resumen_otros

    base, ext = os.path.splitext(ruta_pdf_entrada)
    ruta_pdf_salida = f"{base}_AUDITADO{ext}"
    doc.save(ruta_pdf_salida)
    doc.close()

    return ruta_pdf_salida, fecha_prog, total_encontrados, total_con_vencidos, total_con_faltantes, resumen_ordenado


def abrir_archivo_sin_bloquear(ruta: str):
    """Abre el PDF en Windows de forma totalmente asíncrona para no colgar Tkinter."""
    try:
        subprocess.Popen(["cmd", "/c", "start", "", os.path.normpath(ruta)], shell=False)
    except Exception:
        pass


# ==============================================================================
# INTERFAZ GRÁFICA CON PROCESAMIENTO EN HILO SECUNDARIO
# ==============================================================================
class AuditorApp(tk.Tk):
    def __init__(self):
        super().__init__()
        self.title("Auditor de Capacitaciones - Programación Diaria | MYS")
        self.geometry("760x470")
        self.resizable(False, False)
        self.configure(bg="#f1f5f9")

        cfg = cargar_config_rutas()

        self.var_pdf = tk.StringVar(value=cfg.get("pdf", ""))
        self.var_isem = tk.StringVar(value=cfg.get("isem", ""))
        self.var_personal = tk.StringVar(value=cfg.get("personal", ""))
        self.var_por_vencer = tk.BooleanVar(value=cfg.get("incluir_por_vencer", True))
        self.var_estado = tk.StringVar(value="Listo para procesar.")

        self._construir_ui()

    def _construir_ui(self):
        header = tk.Frame(self, bg="#0f172a", height=58)
        header.pack(fill="x")
        tk.Label(
            header,
            text="Auditoría de Capacitaciones Vencidas y Faltantes - Programación Diaria",
            bg="#0f172a",
            fg="white",
            font=("Segoe UI", 12, "bold")
        ).pack(side="left", padx=18, pady=14)

        body = tk.Frame(self, bg="#f1f5f9", padx=18, pady=14)
        body.pack(fill="both", expand=True)

        self._crear_fila_archivo(
            body,
            "1. PDF de Programación Diaria (obligatorio):",
            self.var_pdf,
            [("Archivos PDF", "*.pdf")],
            "Selecciona el PDF de Programación"
        )

        self._crear_fila_archivo(
            body,
            "2. Base Certificados ISEM (datos_isem.json):",
            self.var_isem,
            [("Archivos JSON", "*.json"), ("Todos los archivos", "*.*")],
            "Selecciona datos_isem.json"
        )

        self._crear_fila_archivo(
            body,
            "3. Lista de Personal Tareo (personal_lista.json - opcional):",
            self.var_personal,
            [("Archivos JSON", "*.json"), ("Todos los archivos", "*.*")],
            "Selecciona personal_lista.json"
        )

        chk_frame = tk.Frame(body, bg="#f1f5f9")
        chk_frame.pack(fill="x", pady=(6, 10))
        tk.Checkbutton(
            chk_frame,
            text="Mostrar también capacitaciones por vencer en los próximos 30 días (amarillo)",
            variable=self.var_por_vencer,
            bg="#f1f5f9",
            font=("Segoe UI", 9)
        ).pack(side="left")

        self.btn_run = tk.Button(
            body,
            text="PROCESAR PDF Y RESALTAR VENCIMIENTOS",
            command=self._iniciar_proceso,
            bg="#dc2626",
            fg="white",
            activebackground="#b91c1c",
            activeforeground="white",
            font=("Segoe UI", 10, "bold"),
            relief="flat",
            cursor="hand2",
            pady=9
        )
        self.btn_run.pack(fill="x", pady=(2, 8))

        tk.Label(
            body,
            textvariable=self.var_estado,
            bg="#f1f5f9",
            fg="#16a34a",
            font=("Segoe UI", 9, "bold")
        ).pack(anchor="w", pady=(0, 4))

        self.txt_log = tk.Text(
            body,
            height=8,
            font=("Consolas", 9),
            bg="white",
            fg="#0f172a",
            relief="solid",
            bd=1
        )
        self.txt_log.pack(fill="both", expand=True)

    def _crear_fila_archivo(self, parent, etiqueta, variable, filetypes, titulo_dialogo):
        frame = tk.Frame(parent, bg="#f1f5f9")
        frame.pack(fill="x", pady=4)

        tk.Label(
            frame,
            text=etiqueta,
            bg="#f1f5f9",
            fg="#1e293b",
            font=("Segoe UI", 9, "bold")
        ).pack(anchor="w")

        row = tk.Frame(frame, bg="#f1f5f9")
        row.pack(fill="x", pady=(2, 0))

        entry = tk.Entry(row, textvariable=variable, font=("Segoe UI", 9), relief="solid", bd=1)
        entry.pack(side="left", fill="x", expand=True, ipady=3)

        btn = tk.Button(
            row,
            text="Examinar...",
            font=("Segoe UI", 9, "bold"),
            bg="#e2e8f0",
            fg="#0f172a",
            relief="flat",
            padx=10,
            cursor="hand2",
            command=lambda: self._seleccionar(variable, filetypes, titulo_dialogo)
        )
        btn.pack(side="left", padx=(6, 0), ipady=2)

    def _seleccionar(self, variable: tk.StringVar, filetypes: list, titulo: str):
        actual = variable.get().strip()
        init_dir = os.path.dirname(actual) if actual and os.path.exists(os.path.dirname(actual)) else CARPETA_DEFAULT
        if not os.path.exists(init_dir):
            init_dir = os.path.expanduser("~")

        ruta = filedialog.askopenfilename(
            initialdir=init_dir,
            title=titulo,
            filetypes=filetypes
        )
        if ruta:
            variable.set(ruta)

    def _iniciar_proceso(self):
        pdf_path = self.var_pdf.get().strip()
        isem_path = self.var_isem.get().strip()
        personal_path = self.var_personal.get().strip()
        por_vencer = self.var_por_vencer.get()

        guardar_config_rutas({
            "pdf": pdf_path,
            "isem": isem_path,
            "personal": personal_path,
            "incluir_por_vencer": por_vencer
        })

        self.btn_run.config(state="disabled", text="PROCESANDO...")
        self.var_estado.set("Procesando PDF, por favor espera...")
        self.txt_log.delete("1.0", tk.END)

        hilo = threading.Thread(
            target=self._worker_auditoria,
            args=(pdf_path, isem_path, personal_path, por_vencer),
            daemon=True
        )
        hilo.start()

    def _worker_auditoria(self, pdf_path, isem_path, personal_path, por_vencer):
        try:
            resultado = auditar_pdf_programacion(pdf_path, isem_path, personal_path, por_vencer)
            self.after(0, self._on_exito, resultado)
        except Exception as err:
            self.after(0, self._on_error, str(err))

    def _on_exito(self, resultado):
        salida, fecha_prog, encontrados, con_vencidos, con_faltantes, resumen = resultado
        self.btn_run.config(state="normal", text="PROCESAR PDF Y RESALTAR VENCIMIENTOS")
        self.var_estado.set(
            f"Completado ({fecha_prog.strftime('%d/%m/%Y')}) | Detectados: {encontrados} | "
            f"Vencidos: {con_vencidos} | Faltantes: {con_faltantes}"
        )

        self.txt_log.insert(tk.END, f"Archivo generado: {salida}\n")
        self.txt_log.insert(tk.END, "-" * 72 + "\n")
        for linea in resumen:
            self.txt_log.insert(tk.END, linea + "\n")

        abrir_archivo_sin_bloquear(salida)

    def _on_error(self, mensaje_error):
        self.btn_run.config(state="normal", text="PROCESAR PDF Y RESALTAR VENCIMIENTOS")
        self.var_estado.set("Error al procesar el PDF.")
        messagebox.showerror("Error al procesar", mensaje_error)


if __name__ == "__main__":
    app = AuditorApp()
    app.mainloop()