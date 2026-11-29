# -*- coding: utf-8 -*-
"""
Genera el informe académico de BookManager en PDF (3 páginas).

Uso:
    python docs/generar_informe.py

Para actualizar las capturas del hosting, reemplaza las cajas reservadas
en la sección 11 o edita docs/informe.html y expórtalo a PDF.
"""

from pathlib import Path
import re

from reportlab.lib import colors
from reportlab.lib.enums import TA_CENTER, TA_LEFT
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.units import mm
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.platypus import (
    Flowable,
    Image,
    PageBreak,
    Paragraph,
    SimpleDocTemplate,
    Spacer,
    Table,
    TableStyle,
)

BASE = Path(__file__).resolve().parent
ROOT = BASE.parent
CAPTURES = BASE / "capturas"
OUTPUT = BASE / "BookManager_Informe.pdf"

INK = colors.HexColor("#0f172a")
MUTED = colors.HexColor("#64748b")
BORDER = colors.HexColor("#e2e8f0")
INDIGO = colors.HexColor("#4f46e5")
INDIGO_SOFT = colors.HexColor("#eef2ff")
DARK = colors.HexColor("#111827")
GREEN = colors.HexColor("#047857")
GREEN_SOFT = colors.HexColor("#ecfdf5")

# Tipografías con soporte para acentos y signos del español.
FONT_DIR = Path(r"C:\Windows\Fonts")
FONT_REGULAR = FONT_DIR / "arial.ttf"
FONT_BOLD = FONT_DIR / "arialbd.ttf"
FONT_ITALIC = FONT_DIR / "ariali.ttf"
FONT_BOLD_ITALIC = FONT_DIR / "arialbi.ttf"

if FONT_REGULAR.exists() and FONT_BOLD.exists():
    pdfmetrics.registerFont(TTFont("BM", str(FONT_REGULAR)))
    pdfmetrics.registerFont(TTFont("BM-Bold", str(FONT_BOLD)))
    if FONT_ITALIC.exists():
        pdfmetrics.registerFont(TTFont("BM-Italic", str(FONT_ITALIC)))
    else:
        pdfmetrics.registerFont(TTFont("BM-Italic", str(FONT_REGULAR)))
    if FONT_BOLD_ITALIC.exists():
        pdfmetrics.registerFont(TTFont("BM-BoldItalic", str(FONT_BOLD_ITALIC)))
    else:
        pdfmetrics.registerFont(TTFont("BM-BoldItalic", str(FONT_BOLD)))
    pdfmetrics.registerFontFamily(
        "BM", normal="BM", bold="BM-Bold", italic="BM-Italic", boldItalic="BM-BoldItalic"
    )
    FONT = "BM"
    FONT_B = "BM-Bold"
else:
    FONT = "Helvetica"
    FONT_B = "Helvetica-Bold"

styles = {
    "body": ParagraphStyle(
        "body", fontName=FONT, fontSize=8.9, leading=12.2, textColor=INK,
        alignment=TA_LEFT, spaceAfter=3,
    ),
    "small": ParagraphStyle(
        "small", fontName=FONT, fontSize=7.8, leading=10.2, textColor=MUTED,
    ),
    "h1": ParagraphStyle(
        "h1", fontName=FONT_B, fontSize=11.6, leading=14, textColor=INDIGO,
        spaceBefore=5, spaceAfter=3,
    ),
    "bullet": ParagraphStyle(
        "bullet", fontName=FONT, fontSize=8.8, leading=11.8, textColor=INK,
        leftIndent=11, bulletIndent=2, spaceAfter=1.8,
    ),
    "cell": ParagraphStyle(
        "cell", fontName=FONT, fontSize=7.9, leading=10.0, textColor=INK,
    ),
    "cell_bold": ParagraphStyle(
        "cell_bold", fontName=FONT_B, fontSize=7.9, leading=10.0, textColor=INK,
    ),
    "head": ParagraphStyle(
        "head", fontName=FONT_B, fontSize=7.6, leading=9.5, textColor=colors.white,
    ),
    "caption": ParagraphStyle(
        "caption", fontName=FONT, fontSize=7.2, leading=9.2, textColor=MUTED,
        alignment=TA_CENTER, spaceBefore=3,
    ),
}

USABLE = A4[0] - 40 * mm


class PlaceholderBox(Flowable):
    """Caja punteada para pegar una captura real del hosting."""

    def __init__(self, width: float, height: float, title: str, subtitle: str):
        super().__init__()
        self.width = width
        self.height = height
        self.title = title
        self.subtitle = subtitle

    def wrap(self, availWidth, availHeight):
        return self.width, self.height

    def draw(self):
        canvas = self.canv
        canvas.saveState()
        canvas.setStrokeColor(colors.HexColor("#94a3b8"))
        canvas.setLineWidth(0.9)
        canvas.setDash(5, 4)
        canvas.roundRect(0, 0, self.width, self.height, 7, stroke=1, fill=0)
        canvas.setFillColor(colors.HexColor("#64748b"))
        canvas.setFont(FONT_B, 8.2)
        canvas.drawCentredString(self.width / 2, self.height / 2 + 12, self.title)
        canvas.setFont(FONT, 7.1)
        canvas.drawCentredString(self.width / 2, self.height / 2 - 2, self.subtitle)
        canvas.drawCentredString(self.width / 2, self.height / 2 - 16, "Reemplazar por la captura real del hosting")
        canvas.restoreState()


def footer(canvas, doc):
    canvas.saveState()
    canvas.setTitle("BookManager · Informe académico")
    canvas.setAuthor("BookManager")
    canvas.setSubject("Proyecto académico de desarrollo web con PHP, MySQL y PDO")
    canvas.setFont(FONT, 7.2)
    canvas.setFillColor(MUTED)
    canvas.drawString(20 * mm, 10 * mm, "BookManager · Informe académico")
    canvas.drawRightString(A4[0] - 20 * mm, 10 * mm, f"Página {doc.page} de 3")
    canvas.setStrokeColor(BORDER)
    canvas.setLineWidth(0.5)
    canvas.line(20 * mm, 13.5 * mm, A4[0] - 20 * mm, 13.5 * mm)
    canvas.restoreState()


def section(number: str, title: str) -> Paragraph:
    return Paragraph(f"{number}. {title}", styles["h1"])


def bullet(text: str) -> Paragraph:
    return Paragraph(text, styles["bullet"], bulletText="•")


def data_table(rows, col_widths, header=True, font_size=None):
    table_data = []
    for row_index, row in enumerate(rows):
        cells = []
        for cell in row:
            if isinstance(cell, str):
                style = styles["head"] if (header and row_index == 0) else (
                    styles["cell_bold"] if row_index == 0 else styles["cell"]
                )
                cells.append(Paragraph(cell, style))
            else:
                cells.append(cell)
        table_data.append(cells)

    table = Table(table_data, colWidths=col_widths, repeatRows=1 if header else 0, hAlign="LEFT")
    style = [
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("LEFTPADDING", (0, 0), (-1, -1), 5),
        ("RIGHTPADDING", (0, 0), (-1, -1), 5),
        ("TOPPADDING", (0, 0), (-1, -1), 2.8),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 2.8),
        ("GRID", (0, 0), (-1, -1), 0.45, BORDER),
    ]
    if header:
        style += [
            ("BACKGROUND", (0, 0), (-1, 0), DARK),
            ("TEXTCOLOR", (0, 0), (-1, 0), colors.white),
        ]
        if len(rows) > 1:
            style.append(("BACKGROUND", (0, 1), (-1, -1), colors.white))
    table.setStyle(TableStyle(style))
    return table


story = []

# ---------------------------------------------------------------------
# Página 1
# ---------------------------------------------------------------------
banner_left = Paragraph(
    '<font size="24" color="#ffffff"><b>BookManager</b></font><br/>'
    '<font size="10" color="#c7d2fe">Sistema de gestión de librería</font><br/>'
    '<font size="7.6" color="#94a3b8">Informe académico · PHP 8.2 · MySQL 8 · PDO · Bootstrap 5</font>',
    ParagraphStyle("banner", fontName=FONT, leading=17),
)
banner_right = Paragraph(
    "PROYECTO<br/>ACADÉMICO<br/>2026",
    ParagraphStyle(
        "banner_right", fontName=FONT_B, fontSize=6.9, leading=9.4,
        textColor=colors.HexColor("#c7d2fe"), alignment=2,
    ),
)
banner = Table(
    [[banner_left, banner_right]],
    colWidths=[USABLE - 84, 84],
    style=TableStyle([
        ("BACKGROUND", (0, 0), (-1, -1), DARK),
        ("VALIGN", (0, 0), (-1, -1), "MIDDLE"),
        ("LEFTPADDING", (0, 0), (0, 0), 13),
        ("RIGHTPADDING", (0, 0), (0, 0), 6),
        ("LEFTPADDING", (1, 0), (1, 0), 0),
        ("RIGHTPADDING", (1, 0), (1, 0), 12),
        ("TOPPADDING", (0, 0), (-1, -1), 11),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 11),
    ]),
)
story.append(banner)
story.append(Spacer(1, 4))
story.append(Paragraph(
    "Repositorio: github.com/janluis204/bookmanager · Entorno local: http://localhost:8080",
    styles["small"],
))

story.append(section("1", "Descripción del proyecto"))
story.append(Paragraph(
    "BookManager es una aplicación web para la gestión administrativa de una librería. Centraliza el registro "
    "de tiendas, el catálogo de títulos y la relación de cada obra con su editorial, además de ofrecer "
    "indicadores de inventario, valor económico del stock y alertas de reposición. El sistema fue construido "
    "con PHP 8.2 bajo un enfoque de programación orientada a objetos, MySQL 8 como motor de datos, PDO para el "
    "acceso seguro y Bootstrap 5 para una interfaz responsive.",
    styles["body"],
))
story.append(Paragraph(
    "La aplicación se ejecuta localmente mediante Docker Compose (Apache, PHP, MySQL y phpMyAdmin) y queda "
    "preparada para desplegarse en InfinityFree. La arquitectura separa presentación, lógica de negocio, acceso "
    "a datos y configuración, lo que facilita el mantenimiento, las pruebas y la evolución del sistema.",
    styles["body"],
))

story.append(section("2", "Objetivos"))
for text in [
    "Implementar un panel administrativo moderno, minimalista y responsive para la operación diaria de la librería.",
    "Desarrollar los CRUD completos de tiendas y títulos, incluyendo búsqueda, filtros, paginación y confirmación de borrado.",
    "Aplicar buenas prácticas de seguridad: consultas preparadas, escape de salida, tokens CSRF y validación en servidor.",
]:
    story.append(bullet(text))

story.append(section("3", "Tecnologías utilizadas"))
story.append(data_table([
    ["Capa", "Tecnología y uso"],
    ["Backend", "PHP 8.2 orientado a objetos, PDO y sesiones seguras"],
    ["Base de datos", "MySQL 8, InnoDB, utf8mb4 y claves foráneas"],
    ["Frontend", "Bootstrap 5.3.3, Bootstrap Icons y CSS propio"],
    ["Infraestructura", "Docker Compose, Apache 2.4 e InfinityFree"],
], [34 * mm, USABLE - 34 * mm]))

story.append(section("4", "Arquitectura POO"))
story.append(Paragraph(
    "El backend se organiza en capas con responsabilidades definidas. Las vistas no ejecutan SQL: solicitan "
    "datos a los modelos, que reciben una conexión PDO compartida. Las validaciones y la seguridad se concentran "
    "en clases de apoyo reutilizables.",
    styles["body"],
))
story.append(data_table([
    ["Capa", "Componentes", "Responsabilidad"],
    ["Presentación", "index.php, tiendas/, titulos/, editoriales/, includes/", "Vistas Bootstrap, formularios, navegación y mensajes flash."],
    ["Lógica de negocio", "App\\Models, Validator, Security", "Reglas de negocio, validación, CSRF y operaciones CRUD."],
    ["Acceso a datos", "Database, Model, PDO", "Conexión única reutilizable y consultas preparadas."],
    ["Configuración", "config/, .env, .htaccess", "Entorno, credenciales y protección de archivos internos."],
], [28 * mm, 57 * mm, USABLE - 85 * mm]))

story.append(section("5", "Clases principales"))
story.append(data_table([
    ["Clase", "Ubicación", "Responsabilidad"],
    ["Database", "config/database.php", "Conexión PDO única, configuración y manejo de errores."],
    ["Model", "src/Models/Model.php", "Base común que inyecta la conexión PDO."],
    ["Tienda", "src/Models/Tienda.php", "CRUD, búsqueda, paginación y conteo de tiendas."],
    ["Titulo", "src/Models/Titulo.php", "CRUD, filtros, stock, valor de inventario y agregados."],
    ["Publicador", "src/Models/Publicador.php", "Editoriales, existencia y títulos por editorial."],
    ["Validator", "src/Support/Validator.php", "Validación de campos y mensajes en español."],
    ["Security", "src/Support/Security.php", "Generación y verificación de tokens CSRF."],
], [22 * mm, 48 * mm, USABLE - 70 * mm]))

story.append(PageBreak())

# ---------------------------------------------------------------------
# Página 2
# ---------------------------------------------------------------------
story.append(section("6", "Funcionalidades implementadas"))
for text in [
    "Dashboard con indicadores de tiendas, títulos, editoriales y stock; valor del inventario, títulos recientes, alertas de stock bajo y distribución por editorial.",
    "CRUD completo de tiendas con búsqueda, paginación, edición y eliminación con confirmación.",
    "CRUD completo de títulos con búsqueda por título, autor o editorial; filtro por editorial, ordenamiento y paginación.",
    "Selector dinámico de editoriales cargado desde la tabla <i>publicadores</i> y validado contra la base de datos.",
    "Formularios de creación y edición con validación en servidor y conservación de los datos ingresados ante errores.",
    "Mensajes flash de éxito y error, estados vacíos y confirmaciones de borrado con Bootstrap.",
    "Directorio de editoriales con cantidad de títulos y participación dentro del catálogo.",
    "Interfaz responsive con navegación lateral, tarjetas, tablas adaptables y componentes accesibles.",
]:
    story.append(bullet(text))

story.append(section("7", "Seguridad y protección de datos"))
for text in [
    "Todas las consultas usan <b>PDO con sentencias preparadas</b>; los filtros y el ordenamiento se validan contra listas permitidas.",
    "La salida HTML se escapa con <b>htmlspecialchars</b> mediante el helper <i>e()</i>, previniendo XSS almacenado y reflejado.",
    "Cada formulario POST incluye un <b>token CSRF</b> de 64 caracteres, verificado globalmente con <i>hash_equals</i>.",
    "Las sesiones usan cookies <b>HttpOnly</b> y <b>SameSite=Lax</b>; la cookie se marca <i>Secure</i> bajo HTTPS.",
    "Se envían cabeceras CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy y Permissions-Policy.",
    "El archivo <i>.htaccess</i> bloquea <i>.env</i>, <i>config/</i>, <i>src/</i>, <i>database/</i>, <i>tests/</i> y <i>docs/</i>; las credenciales viven en variables de entorno.",
]:
    story.append(bullet(text))

story.append(section("8", "Evidencias del sistema en entorno local"))
story.append(Paragraph(
    "Capturas reales tomadas en <b>http://localhost:8080</b> el 28 de noviembre de 2026, con la base de datos "
    "de demostración cargada (5 tiendas, 6 editoriales y 12 títulos).",
    styles["body"],
))

img_width = (USABLE - 12) / 2
dashboard_img = Image(str(CAPTURES / "pdf-dashboard.jpg"), width=img_width, height=img_width * 1000 / 985)
titles_img = Image(str(CAPTURES / "pdf-titulos.jpg"), width=img_width, height=img_width * 900 / 985)

evidence = Table(
    [
        [dashboard_img, titles_img],
        [
            Paragraph("Figura 1. Dashboard administrativo con indicadores y alertas de stock.", styles["caption"]),
            Paragraph("Figura 2. Catálogo de títulos con filtros, stock y acciones CRUD.", styles["caption"]),
        ],
    ],
    colWidths=[img_width, img_width],
    style=TableStyle([
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("LEFTPADDING", (0, 0), (-1, -1), 0),
        ("RIGHTPADDING", (0, 0), (-1, -1), 6),
        ("TOPPADDING", (0, 0), (-1, -1), 0),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 0),
    ]),
)
story.append(Spacer(1, 3))
story.append(evidence)

form_width = 92 * mm
form_img = Image(
    str(CAPTURES / "pdf-formulario.jpg"),
    width=form_width,
    height=form_width * 820 / 985,
)
form_block = Table(
    [[form_img], [Paragraph("Figura 3. Formulario de creación de títulos con selector dinámico de editoriales.", styles["caption"])]],
    colWidths=[USABLE],
    style=TableStyle([
        ("ALIGN", (0, 0), (-1, -1), "CENTER"),
        ("LEFTPADDING", (0, 0), (-1, -1), 0),
        ("RIGHTPADDING", (0, 0), (-1, -1), 0),
        ("TOPPADDING", (0, 0), (-1, -1), 0),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 0),
    ]),
)
story.append(Spacer(1, 8))
story.append(form_block)

story.append(PageBreak())

# ---------------------------------------------------------------------
# Página 3
# ---------------------------------------------------------------------
story.append(section("9", "Pruebas ejecutadas"))
story.append(Paragraph(
    "Las pruebas se ejecutaron dentro del contenedor <i>bookmanager_app</i>, contra la base MySQL real y el "
    "servidor Apache en funcionamiento. Los datos temporales se eliminaron al finalizar y se verificó que los "
    "conteos originales no cambiaran.",
    styles["body"],
))
story.append(data_table([
    ["Prueba", "Resultado obtenido"],
    ["Sintaxis PHP (php -l)", "31 archivos revisados sin errores"],
    ["Modelos y validaciones", "15/15 pruebas superadas"],
    ["Flujo HTTP de extremo a extremo", "20/20 pruebas superadas"],
    ["CRUD de tiendas", "Crear, editar, buscar y eliminar verificados"],
    ["CRUD de títulos", "Crear, editar, filtrar y eliminar verificados"],
    ["Inyección SQL", "Búsqueda maliciosa sin resultados"],
    ["XSS", "Nombre con script mostrado escapado en HTML"],
    ["CSRF", "POST sin token rechazado con HTTP 403"],
    ["Archivos internos", "HTTP 403 en config, database, tests y .env"],
], [55 * mm, USABLE - 55 * mm]))

story.append(section("10", "Preparación para InfinityFree"))
for text in [
    "Importar <i>database/infinityfree.sql</i> desde phpMyAdmin en la base creada por el hosting.",
    "Crear un <i>.env</i> de producción con el host <i>sqlXXX</i>, el nombre y usuario con prefijo <i>ifXXXXXXX_</i>, y <i>APP_DEBUG=false</i>.",
    "Subir a <i>htdocs</i> la aplicación, los assets, <i>config/</i>, <i>src/</i> e <i>includes/</i>; omitir Docker, pruebas y documentación.",
    "Activar HTTPS y ajustar <i>APP_URL</i> al dominio definitivo.",
    "Proteger el panel con autenticación básica de Apache antes de publicarlo, ya que el alcance no incluyó login de usuarios.",
]:
    story.append(bullet(text))

story.append(section("11", "Evidencias del hosting (espacios reservados)"))
story.append(Paragraph(
    "Estos espacios están destinados a las capturas reales que se tomarán después de publicar el sistema en "
    "InfinityFree. No se incluyen imágenes simuladas.",
    styles["body"],
))
box_width = (USABLE - 10) / 2
placeholders = Table(
    [
        [
            PlaceholderBox(box_width, 122, "ESPACIO PARA CAPTURA", "Dashboard en InfinityFree"),
            PlaceholderBox(box_width, 122, "ESPACIO PARA CAPTURA", "CRUD de títulos en InfinityFree"),
        ],
        [
            Paragraph("Figura 4. Panel en el hosting.", styles["caption"]),
            Paragraph("Figura 5. Formulario o listado en el hosting.", styles["caption"]),
        ],
    ],
    colWidths=[box_width, box_width],
    style=TableStyle([
        ("VALIGN", (0, 0), (-1, -1), "TOP"),
        ("LEFTPADDING", (0, 0), (-1, -1), 0),
        ("RIGHTPADDING", (0, 0), (-1, -1), 6),
        ("TOPPADDING", (0, 0), (-1, -1), 0),
        ("BOTTOMPADDING", (0, 0), (-1, -1), 0),
    ]),
)
story.append(placeholders)

story.append(section("12", "Conclusión"))
story.append(Paragraph(
    "BookManager queda funcional de principio a fin en el entorno local: el dashboard, los dos CRUD, el selector "
    "dinámico de editoriales, las validaciones, los mensajes y las medidas de seguridad fueron implementados y "
    "verificados con pruebas reales. La separación por capas y el uso de PDO facilitan el mantenimiento y reducen "
    "la superficie de error.",
    styles["body"],
))
story.append(Paragraph(
    "Para la entrega final solo resta publicar el proyecto en InfinityFree, cargar las credenciales reales en el "
    "archivo <i>.env</i>, activar HTTPS, proteger el panel y reemplazar las cajas reservadas de la sección 11 por "
    "las capturas del hosting. El informe y las instrucciones de despliegue acompañan el repositorio.",
    styles["body"],
))

doc = SimpleDocTemplate(
    str(OUTPUT),
    pagesize=A4,
    leftMargin=20 * mm,
    rightMargin=20 * mm,
    topMargin=16 * mm,
    bottomMargin=18 * mm,
    title="BookManager · Informe académico",
    author="BookManager",
    subject="Proyecto académico de desarrollo web con PHP, MySQL y PDO",
)

doc.build(story, onFirstPage=footer, onLaterPages=footer)

# Verificación básica de páginas.
raw = OUTPUT.read_bytes()
page_count = len(re.findall(rb"/Type\s*/Page[^s]", raw))
print(f"PDF generado: {OUTPUT}")
print(f"Páginas detectadas: {page_count}")
print(f"Tamaño: {OUTPUT.stat().st_size} bytes")
