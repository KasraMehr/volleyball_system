from pathlib import Path
from docx import Document
from docx.shared import Cm, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_CELL_VERTICAL_ALIGNMENT
from docx.enum.section import WD_SECTION
from docx.oxml import OxmlElement
from docx.oxml.ns import qn

ROOT = Path(__file__).resolve().parent
SHOTS = ROOT / "screenshots-v0.12"
OUT = ROOT / "deliverables"
OUT.mkdir(exist_ok=True)
DOCX_PATH = OUT / "معرفی-سامانه-مدیریت-والیبال-نسخه-0.12.docx"

NAVY = "092143"
AMBER = "F4A51C"
INK = "172033"
MUTED = "5F6B7A"
PALE = "F4F7FA"
GRID = "D9D9D9"
GREEN = "16836C"


def set_rtl(paragraph, align=WD_ALIGN_PARAGRAPH.RIGHT):
    paragraph.alignment = align
    pPr = paragraph._p.get_or_add_pPr()
    bidi = pPr.find(qn("w:bidi"))
    if bidi is None:
        bidi = OxmlElement("w:bidi")
        pPr.append(bidi)
    bidi.set(qn("w:val"), "1")


def set_run_font(run, name="Vazirmatn", size=None, bold=None, color=None):
    run.font.name = name
    rPr = run._element.get_or_add_rPr()
    rFonts = rPr.find(qn("w:rFonts"))
    if rFonts is None:
        rFonts = OxmlElement("w:rFonts")
        rPr.insert(0, rFonts)
    for key in ("ascii", "hAnsi", "cs", "eastAsia"):
        rFonts.set(qn(f"w:{key}"), name)
    if size:
        run.font.size = Pt(size)
    if bold is not None:
        run.bold = bold
    if color:
        run.font.color.rgb = RGBColor.from_string(color)


def shade(cell, fill):
    tcPr = cell._tc.get_or_add_tcPr()
    shd = tcPr.find(qn("w:shd"))
    if shd is None:
        shd = OxmlElement("w:shd")
        tcPr.append(shd)
    shd.set(qn("w:fill"), fill)


def borders(table):
    tblPr = table._tbl.tblPr
    el = tblPr.find(qn("w:tblBorders"))
    if el is None:
        el = OxmlElement("w:tblBorders")
        tblPr.append(el)
    for edge in ("top", "left", "bottom", "right", "insideH", "insideV"):
        node = OxmlElement(f"w:{edge}")
        node.set(qn("w:val"), "single")
        node.set(qn("w:sz"), "4")
        node.set(qn("w:color"), GRID)
        el.append(node)


def set_cell_margin(cell, top=110, start=120, bottom=110, end=120):
    tc = cell._tc
    tcPr = tc.get_or_add_tcPr()
    tcMar = tcPr.first_child_found_in("w:tcMar")
    if tcMar is None:
        tcMar = OxmlElement("w:tcMar")
        tcPr.append(tcMar)
    for m, v in (("top", top), ("start", start), ("bottom", bottom), ("end", end)):
        node = tcMar.find(qn(f"w:{m}"))
        if node is None:
            node = OxmlElement(f"w:{m}")
            tcMar.append(node)
        node.set(qn("w:w"), str(v))
        node.set(qn("w:type"), "dxa")


def set_cell_text(cell, text, bold=False, color=INK, size=9.5, align=WD_ALIGN_PARAGRAPH.RIGHT):
    cell.text = ""
    p = cell.paragraphs[0]
    set_rtl(p, align)
    p.paragraph_format.space_after = Pt(0)
    r = p.add_run(text)
    set_run_font(r, size=size, bold=bold, color=color)
    cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER
    set_cell_margin(cell)


def add_title(doc, text, level=1):
    p = doc.add_paragraph(style=f"Heading {level}")
    set_rtl(p)
    p.paragraph_format.space_before = Pt(8 if level == 1 else 5)
    p.paragraph_format.space_after = Pt(7)
    r = p.add_run(text)
    set_run_font(r, size=18 if level == 1 else 13, bold=True, color="000000")
    return p


def add_body(doc, text, bold_lead=None):
    p = doc.add_paragraph()
    set_rtl(p)
    p.paragraph_format.line_spacing = 1.25
    p.paragraph_format.space_after = Pt(7)
    if bold_lead and text.startswith(bold_lead):
        r1 = p.add_run(bold_lead)
        set_run_font(r1, size=10.5, bold=True, color=INK)
        r2 = p.add_run(text[len(bold_lead):])
        set_run_font(r2, size=10.5, color=INK)
    else:
        r = p.add_run(text)
        set_run_font(r, size=10.5, color=INK)
    return p


def add_bullets(doc, items):
    for text in items:
        p = doc.add_paragraph()
        set_rtl(p)
        p.paragraph_format.right_indent = Cm(0.45)
        p.paragraph_format.first_line_indent = Cm(-0.25)
        p.paragraph_format.space_after = Pt(4)
        r = p.add_run("•  " + text)
        set_run_font(r, size=10.2, color=INK)


def add_table(doc, headers, rows, widths=None):
    table = doc.add_table(rows=1, cols=len(headers))
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = False
    borders(table)
    for i, h in enumerate(headers):
        set_cell_text(table.rows[0].cells[i], h, bold=True, color="FFFFFF", size=9.5, align=WD_ALIGN_PARAGRAPH.CENTER)
        shade(table.rows[0].cells[i], NAVY)
    for ridx, row in enumerate(rows):
        cells = table.add_row().cells
        for i, value in enumerate(row):
            set_cell_text(cells[i], str(value), size=9.2, align=WD_ALIGN_PARAGRAPH.RIGHT)
            if ridx % 2:
                shade(cells[i], PALE)
    if widths:
        for row in table.rows:
            for i, w in enumerate(widths):
                row.cells[i].width = Cm(w)
    doc.add_paragraph().paragraph_format.space_after = Pt(1)
    return table


def add_figure(doc, filename, caption, width=16.8):
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before = Pt(4)
    p.paragraph_format.space_after = Pt(3)
    p.add_run().add_picture(str(SHOTS / filename), width=Cm(width))
    cap = doc.add_paragraph()
    set_rtl(cap, WD_ALIGN_PARAGRAPH.CENTER)
    cap.paragraph_format.space_after = Pt(8)
    r = cap.add_run(caption)
    set_run_font(r, size=8.5, bold=True, color=MUTED)


def add_page_number(paragraph):
    set_rtl(paragraph, WD_ALIGN_PARAGRAPH.CENTER)
    run = paragraph.add_run("صفحه ")
    set_run_font(run, size=8.5, color=MUTED)
    fldChar1 = OxmlElement("w:fldChar")
    fldChar1.set(qn("w:fldCharType"), "begin")
    instrText = OxmlElement("w:instrText")
    instrText.set(qn("xml:space"), "preserve")
    instrText.text = "PAGE"
    fldChar2 = OxmlElement("w:fldChar")
    fldChar2.set(qn("w:fldCharType"), "end")
    run._r.append(fldChar1)
    run._r.append(instrText)
    run._r.append(fldChar2)


doc = Document()
sec = doc.sections[0]
sec.page_height = Cm(29.7)
sec.page_width = Cm(21)
sec.top_margin = Cm(1.55)
sec.bottom_margin = Cm(1.45)
sec.left_margin = Cm(1.7)
sec.right_margin = Cm(1.7)

styles = doc.styles
for style_name in ("Normal", "Title", "Subtitle", "Heading 1", "Heading 2"):
    style = styles[style_name]
    style.font.name = "Vazirmatn"
    style._element.rPr.rFonts.set(qn("w:ascii"), "Vazirmatn")
    style._element.rPr.rFonts.set(qn("w:hAnsi"), "Vazirmatn")
    style._element.rPr.rFonts.set(qn("w:cs"), "Vazirmatn")

# Cover
p = doc.add_paragraph()
p.paragraph_format.space_before = Pt(35)
set_rtl(p, WD_ALIGN_PARAGRAPH.CENTER)
r = p.add_run("سامانه مدیریت باشگاه والیبال")
set_run_font(r, size=27, bold=True, color="000000")

p = doc.add_paragraph()
set_rtl(p, WD_ALIGN_PARAGRAPH.CENTER)
p.paragraph_format.space_before = Pt(4)
p.paragraph_format.space_after = Pt(22)
r = p.add_run("معرفی نسخه قابل ارائه و امکانات پیاده سازی شده")
set_run_font(r, size=15, bold=True, color=NAVY)

add_figure(doc, "01-admin-dashboard.png", "نمای داشبورد مدیریتی سامانه", width=16.7)

p = doc.add_paragraph()
set_rtl(p, WD_ALIGN_PARAGRAPH.CENTER)
p.paragraph_format.space_before = Pt(10)
r = p.add_run("نسخه ۰٫۱۲٫۰  |  مهر ۱۴۰۵  |  ویژه ارائه به هیئت والیبال استان")
set_run_font(r, size=10.5, bold=True, color=AMBER)

p = doc.add_paragraph()
set_rtl(p, WD_ALIGN_PARAGRAPH.CENTER)
r = p.add_run("MVP عملیاتی برای اجرای پایلوت در یک باشگاه با چند مربی")
set_run_font(r, size=10, color=MUTED)

doc.add_page_break()

add_title(doc, "خلاصه مدیریتی")
add_body(doc, "نسخه حاضر یک سامانه تحت وب و واکنش گرا برای مدیریت روزمره باشگاه والیبال است. مدیر باشگاه، مربی، مسئول مالی، ورزشکار و والد می‌توانند هر کدام با دسترسی متناسب با نقش خود از سامانه استفاده کنند. هسته اصلی محصول شامل مدیریت ورزشکاران، حضور و غیاب، شهریه، ارزیابی عملکرد، برنامه تمرینی، گزارش‌ها و اعلان‌ها پیاده سازی شده و برای ارائه و اجرای پایلوت آماده است.")
add_body(doc, "پیشنهاد اجرایی این است که سامانه ابتدا در یک باشگاه و با داده‌های واقعی محدود راه اندازی شود. پس از تأیید جریان‌های کاری، اتصال درگاه پرداخت، پیامک واقعی، دامنه و زیرساخت پشتیبان گیری فعال می‌شود و محصول می‌تواند برای چند باشگاه در سطح استان توسعه یابد.")

add_title(doc, "دامنه نسخه فعلی", 2)
add_table(doc, ["حوزه", "وضعیت", "خروجی قابل ارائه"], [
    ["مدیریت اعضا", "پیاده سازی شده", "ورزشکار، مربی، والد و سطح دسترسی"],
    ["عملیات مربی", "پیاده سازی شده", "حضور و غیاب، ارزیابی و برنامه تمرینی"],
    ["مالی", "پیاده سازی شده", "صورتحساب، ثبت پرداخت و پیگیری بدهی"],
    ["تجربه ورزشکار", "پیاده سازی شده", "داشبورد شخصی، تمرین، پیشرفت و پیام‌ها"],
    ["گزارش مدیریتی", "پیاده سازی شده", "شاخص‌ها، فیلتر، چاپ و خروجی"],
    ["اتصال بیرونی", "آماده اتصال", "درگاه بانکی و پیامک با دریافت سرویس دهنده"],
], widths=[4.0, 3.6, 9.6])

add_title(doc, "مزیت برای هیئت و باشگاه", 2)
add_bullets(doc, [
    "کاهش ثبت‌های کاغذی و دسترسی سریع به وضعیت هر ورزشکار",
    "شفاف شدن شهریه‌های وصول شده، بدهی‌ها و پیگیری پرداخت خانواده‌ها",
    "دسترسی مربی فقط به ورزشکاران و تیم‌های مرتبط با خودش",
    "ثبت تاریخچه شاخص‌های والیبال مانند قد، پرش، توان اسپک و چابکی",
    "ایجاد تجربه ساده و قابل فهم برای ورزشکار و والد در تلفن همراه",
])

doc.add_page_break()
add_title(doc, "نقش‌ها و جریان استفاده")
add_table(doc, ["نقش", "دسترسی اصلی", "نتیجه"], [
    ["مدیر باشگاه", "کاربران، تیم‌ها، ورزشکاران، مالی، گزارش و تنظیمات", "کنترل کامل عملیات باشگاه"],
    ["مربی", "ورزشکاران خود، حضور و غیاب، ارزیابی و برنامه تمرینی", "مدیریت روزانه تیم"],
    ["مسئول مالی", "صورتحساب‌ها، پرداخت‌ها و بدهی‌ها", "پیگیری متمرکز شهریه"],
    ["ورزشکار", "برنامه تمرینی، وضعیت مالی، پیشرفت و پیام‌ها", "دسترسی شخصی و ساده"],
    ["والد", "اطلاعات فرزند یا فرزندان مرتبط", "پیگیری برنامه و شهریه"],
], widths=[3.0, 8.2, 6.0])

add_title(doc, "جریان کاری نمونه", 2)
add_bullets(doc, [
    "مدیر ورزشکار، مربی و تیم را ثبت و ارتباط‌ها را مشخص می‌کند.",
    "مربی جلسه حضور و غیاب را می‌سازد و وضعیت اعضای تیم را ثبت می‌کند.",
    "مربی برای تیم یا یک ورزشکار برنامه تمرینی تعریف و فعال می‌کند.",
    "ورزشکار تمرین‌ها را در پنل خود می‌بیند و انجام هر حرکت را ثبت می‌کند.",
    "مسئول مالی صورتحساب شهریه را صادر و پرداخت یا بدهی را پیگیری می‌کند.",
    "مدیر از گزارش‌های حضور، مالی و ارزیابی برای تصمیم گیری استفاده می‌کند.",
])

add_title(doc, "کنترل دسترسی", 2)
add_body(doc, "اطلاعات هر نقش بر اساس مجوزهای تعریف شده نمایش داده می‌شود. مربی فقط ورزشکاران و تیم‌های مرتبط با خود را می‌بیند و پنل ورزشکار یا والد روی اطلاعات شخصی و فرزندان متصل به حساب متمرکز است.")

doc.add_page_break()
add_title(doc, "مدیریت باشگاه و ورزشکاران")
add_figure(doc, "02-athletes.png", "فهرست ورزشکاران با جستجو، فیلتر، وضعیت و دسترسی به پرونده", width=17.0)
add_bullets(doc, [
    "ثبت پرونده ورزشکار و تصویر پروفایل",
    "اتصال ورزشکار به تیم و مربی",
    "مدیریت وضعیت فعال یا غیرفعال و مشاهده سریع اطلاعات",
    "ساختار مناسب برای توسعه بانک اطلاعات ورزشکاران استان",
])

doc.add_page_break()
add_title(doc, "شهریه و گزارش‌های مدیریتی")
add_figure(doc, "03-finance.png", "مدیریت صورتحساب‌ها، وضعیت پرداخت و مانده بدهی", width=16.3)
add_figure(doc, "04-reports.png", "گزارش‌های مدیریتی با شاخص‌ها، بازه زمانی و خروجی", width=16.3)

doc.add_page_break()
add_title(doc, "ابزار روزانه مربی")
add_figure(doc, "05-attendance.png", "مدیریت جلسه‌های حضور و غیاب و وضعیت اعضای تیم", width=16.3)
add_figure(doc, "06-training-plans.png", "برنامه‌های تمرینی تیمی یا اختصاصی با وضعیت پیشرفت", width=16.3)

doc.add_page_break()
add_title(doc, "تجربه ورزشکار و والد")
add_body(doc, "پنل اعضا با ساختاری سبک، خوانا و مناسب موبایل طراحی شده است. صفحه نخست وضعیت مهم ورزشکار را در یک نگاه نشان می‌دهد و مسیرهای اصلی مانند تمرین، پرداخت، پیشرفت و پیام‌ها همیشه در دسترس هستند.")
add_figure(doc, "07-athlete-dashboard.png", "داشبورد شخصی ورزشکار با تصویر، وضعیت تمرین و دسترسی‌های سریع", width=16.8)

doc.add_page_break()
add_title(doc, "برنامه تمرینی و ثبت پیشرفت")
add_figure(doc, "08-athlete-training.png", "مشاهده برنامه تمرینی و ثبت انجام حرکات توسط ورزشکار", width=16.2)
add_figure(doc, "09-athlete-performance.png", "نمای روند پیشرفت و رکوردهای مهم والیبال", width=16.2)

doc.add_page_break()
add_title(doc, "امکانات پیاده سازی شده")
add_table(doc, ["بخش", "قابلیت‌ها"], [
    ["کاربران و دسترسی", "حساب کاربری نقش محور برای مدیر، مربی، مالی، ورزشکار و والد"],
    ["تیم و ورزشکار", "پرونده، تصویر، وضعیت، تیم، مربی و ارتباط والد"],
    ["حضور و غیاب", "ایجاد جلسه، ثبت وضعیت اعضا و نهایی کردن جلسه"],
    ["مالی", "صدور صورتحساب، ثبت پرداخت دستی، پیگیری مانده و پرداخت آزمایشی آنلاین"],
    ["ارزیابی عملکرد", "ثبت و مقایسه شاخص‌های تخصصی والیبال و نمایش روند"],
    ["برنامه تمرینی", "برنامه تیمی یا فردی، حرکات، وضعیت انتشار، تکمیل و شدت تمرین"],
    ["گزارش", "شاخص‌های مدیریتی، فیلتر زمانی، چاپ و خروجی"],
    ["اعلان", "مرکز پیام و صف پیامک با سرویس آزمایشی"],
    ["تنظیمات", "فصل، سالن، اطلاعات باشگاه و تنظیمات پایه"],
    ["ثبت رویداد", "ثبت فعالیت‌های مهم برای پیگیری تغییرات سامانه"],
], widths=[4.2, 13.0])

add_title(doc, "ویژگی‌های تجربه کاربری", 2)
add_bullets(doc, [
    "رابط فارسی و راست چین با هویت بصری یکپارچه سرمه‌ای و کهربایی",
    "چیدمان واکنش گرا برای دسکتاپ، تبلت و تلفن همراه",
    "پنل جداگانه اعضا با تمرکز بر نیازهای ورزشکار و خانواده",
    "نمایش اطلاعات مهم در کارت‌های خلاصه و مسیرهای کوتاه برای کارهای پرتکرار",
])

doc.add_page_break()
add_title(doc, "معماری و وضعیت فنی")
add_table(doc, ["موضوع", "وضعیت نسخه فعلی"], [
    ["بستر نرم افزار", "Laravel 13، Vue و Inertia"],
    ["نوع محصول", "سامانه تحت وب واکنش گرا"],
    ["پایگاه داده", "ساختار داده برای باشگاه، کاربران، تیم‌ها، ورزشکاران و عملیات اصلی"],
    ["امنیت دسترسی", "احراز هویت و مجوزهای نقش محور"],
    ["پرداخت", "جریان پرداخت آزمایشی و آماده اتصال به درگاه واقعی"],
    ["پیامک", "صف ارسال و ارائه دهنده آزمایشی، آماده اتصال به سرویس واقعی"],
    ["نسخه", "۰٫۱۲٫۰"],
    ["مخزن کد", "GitHub با تاریخچه نسخه بندی و انتشار"],
], widths=[4.4, 12.8])

add_title(doc, "موارد لازم پیش از بهره برداری عمومی", 2)
add_bullets(doc, [
    "انتخاب درگاه بانکی و دریافت اطلاعات اتصال پذیرنده",
    "انتخاب ارائه دهنده پیامک و فعال سازی خط خدماتی",
    "راه اندازی دامنه، گواهی SSL و محیط سرور تولید",
    "فعال سازی نسخه پشتیبان زمان بندی شده و پایش خطاها",
    "افزودن بازیابی رمز عبور و سیاست‌های امنیتی نهایی",
    "بازبینی حریم خصوصی و تعیین سطح نگهداری اطلاعات ورزشکاران",
])

add_title(doc, "پیشنهاد ادامه پروژه", 2)
add_body(doc, "نسخه فعلی برای جلسه معرفی و آغاز پایلوت آماده است. پیشنهاد می‌شود یک باشگاه، چند مربی و گروه محدودی از ورزشکاران به مدت دو تا چهار هفته از سامانه استفاده کنند. بازخورد این دوره مبنای نهایی کردن درگاه، پیامک، تقویم جلسات و فرآیندهای مخصوص هیئت خواهد بود.")

# Header and footer
for section in doc.sections:
    hp = section.header.paragraphs[0]
    set_rtl(hp, WD_ALIGN_PARAGRAPH.RIGHT)
    hr = hp.add_run("سامانه مدیریت باشگاه والیبال  |  معرفی نسخه ۰٫۱۲٫۰")
    set_run_font(hr, size=8.5, bold=True, color=NAVY)
    add_page_number(section.footer.paragraphs[0])

doc.core_properties.title = "معرفی سامانه مدیریت باشگاه والیبال نسخه ۰٫۱۲٫۰"
doc.core_properties.subject = "امکانات پیاده سازی شده و وضعیت آمادگی برای پایلوت"
doc.core_properties.author = "تیم توسعه سامانه مدیریت والیبال"
doc.core_properties.keywords = "والیبال، مدیریت باشگاه، حضور و غیاب، شهریه، برنامه تمرینی"
doc.save(DOCX_PATH)
print(DOCX_PATH)
