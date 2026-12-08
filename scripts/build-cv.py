"""Build Niroj's two-page CV from reviewed public portfolio facts.

Original navy/white single-column layout and supplied portrait are retained.
Created with AI assistance; no employment, model-training, or impact claims added.
Run with the bundled Python runtime containing reportlab and pypdf.
"""
from pathlib import Path
from shutil import copy2
from xml.sax.saxutils import escape

from reportlab.lib import colors
from reportlab.lib.enums import TA_LEFT
from reportlab.lib.pagesizes import A4
from reportlab.lib.styles import ParagraphStyle
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.pdfgen import canvas
from reportlab.platypus import Paragraph
from pypdf import PdfReader

ROOT = Path(__file__).resolve().parents[1]
OUT = ROOT / "output" / "pdf" / "Niroj_Gautam_CV.pdf"
OUT.parent.mkdir(parents=True, exist_ok=True)
for name, filename in [("Calibri", "calibri.ttf"), ("Calibri-Bold", "calibrib.ttf"), ("Calibri-Italic", "calibrii.ttf")]:
    pdfmetrics.registerFont(TTFont(name, Path("C:/Windows/Fonts") / filename))
pdfmetrics.registerFontFamily("Calibri", normal="Calibri", bold="Calibri-Bold", italic="Calibri-Italic", boldItalic="Calibri-Bold")

NAVY = colors.HexColor("#203352")
TEXT = colors.HexColor("#24313F")
MUTED = colors.HexColor("#50657E")
LINE = colors.HexColor("#B3C1D1")
LINK = colors.HexColor("#2058A5")
W, H = A4
M = 36
CW = W - 2 * M
c = canvas.Canvas(str(OUT), pagesize=A4)
c.setTitle("Niroj Gautam | Software Development, ML & AI, ICT Infrastructure & Cybersecurity")
c.setAuthor("Niroj Gautam")
c.setSubject("Professional CV - December 2026")

body = ParagraphStyle("body", fontName="Calibri", fontSize=10.4, leading=13.1, textColor=TEXT, spaceAfter=0)
small = ParagraphStyle("small", parent=body, fontSize=9.4, leading=12.1, textColor=MUTED)
project_title = ParagraphStyle("project", parent=body, fontName="Calibri-Bold", fontSize=11.2, leading=14.1, textColor=NAVY)
section_style = ParagraphStyle("section", parent=body, fontName="Calibri-Bold", fontSize=11.6, leading=14, textColor=NAVY)
y = H - M
page = 1
positions = []


def p(text, style=body, gap=5, x=M, width=CW):
    global y
    para = Paragraph(text, style)
    _, height = para.wrap(width, 900)
    if y - height < 37:
        raise RuntimeError(f"Page {page} overflows at: {text[:80]}")
    para.drawOn(c, x, y - height)
    positions.append((page, y, y - height, text[:60]))
    y -= height + gap


def section(title):
    global y
    y -= 9
    p(title.upper(), section_style, gap=5)
    c.setStrokeColor(LINE)
    c.setLineWidth(0.6)
    c.line(M, y + 1, W - M, y + 1)
    y -= 7


def project(name, subtitle, text, stack, url, live_url=None, live_label="Open live app"):
    p(f'<link href="{escape(url)}" color="#203352">{escape(name)}</link> <font name="Calibri" color="#50657E">| {escape(subtitle)}</font>', project_title, gap=4)
    p(text, body, gap=4)
    resources = escape(stack)
    if live_url:
        resources += f' | <link href="{escape(live_url)}" color="#2058A5">{escape(live_label)}</link>'
    p(resources, small, gap=11)


def footer():
    c.setStrokeColor(LINE)
    c.setLineWidth(0.5)
    c.line(M, 29, W - M, 29)
    c.setFillColor(MUTED)
    c.setFont("Calibri", 8.3)
    footer_text = "Niroj Gautam | nirojgautam.com.np" if page == 1 else "Portfolio: nirojgautam.com.np"
    c.drawString(M, 17, footer_text)
    c.linkURL("https://nirojgautam.com.np/", (M, 15, M + pdfmetrics.stringWidth(footer_text, "Calibri", 8.3), 26), relative=0)
    c.drawRightString(W - M, 17, f"December 2026 | {page} / 2")


def next_page():
    global page, y
    footer()
    c.showPage()
    page += 1
    y = H - M


# Page 1: retain the original upper-right portrait and navy contact header.
c.setFillColor(NAVY)
c.setFont("Calibri-Bold", 25)
c.drawString(M, H - 56, "NIROJ GAUTAM")
c.setFillColor(MUTED)
c.setFont("Calibri-Bold", 9.5)
c.drawString(M, H - 74, "SOFTWARE DEVELOPMENT | ML & AI SOFTWARE DEVELOPMENT")
c.drawString(M, H - 87, "ICT INFRASTRUCTURE | CYBERSECURITY")
c.drawImage(str(ROOT / "content" / "cv-portrait.jpg"), W - M - 65, H - 119, width=65, height=90, mask="auto", preserveAspectRatio=True, anchor="c")
y = H - 100
p('Helsinki, Finland | <link href="tel:+358413676867" color="#24313F">+358 41 367 6867</link><br/><link href="mailto:gautamniroj28@gmail.com" color="#2058A5">gautamniroj28@gmail.com</link>', body, gap=6, width=CW - 85)
p('<link href="https://nirojgautam.com.np" color="#2058A5">nirojgautam.com.np</link> | <link href="https://github.com/NirojG" color="#2058A5">GitHub: NirojG</link> | <link href="https://fi.linkedin.com/in/nirojgautam" color="#2058A5">LinkedIn: nirojgautam</link>', small, gap=9, width=CW - 85)
y = min(y, H - 149)
section("Profile")
p("I develop web and mobile applications, connect AI agents to tools and model APIs, and work with the infrastructure that supports them. My background includes IT support and project coordination, alongside current Information Technology studies at Haaga-Helia. I practise network security, system hardening and vulnerability assessment in authorized labs, and am developing these skills further as AI changes security work. Open to software development, ML/AI, ICT infrastructure and cybersecurity opportunities.", gap=8)

section("Technical skills")
for label, text in [
    ("Software", "Python, JavaScript, TypeScript, React, React Native, PHP, Java, HTML/CSS and SQL."),
    ("AI & ML applications", "LLM API integration, agent workflows, MCP tools, FastAPI; MLflow and Kubeflow coursework."),
    ("Infrastructure", "Linux, AWS, Docker, OpenShift/CSC Rahti, cPanel, WHM, Bash and PowerShell."),
    ("Cybersecurity", "Kali Linux, network security, system hardening and vulnerability assessment; defensive and offensive practice in authorized labs."),
    ("Data", "MySQL, SQLite, relational databases and SQL Server Management Studio (SSMS)."),
    ("Engineering workflow", "Git/GitHub, API integration, input validation, testing, troubleshooting and deployment documentation."),
]:
    p(f"<b>{label}:</b> {text}", gap=4)

section("My Projects")
project("Unify", "Application development & deployment",
    "Built and deployed a mobile-friendly platform combining jobs, community services, accounts and private messaging. Implemented an AI assistant that retrieves selected public jobs and community posts with source links, while keeping private messages outside AI context.",
    "JavaScript | PHP | MySQL | LLM APIs",
    "https://github.com/NirojG/Unify", "https://unify.nirojgautam.com.np/", "unify.nirojgautam.com.np")
project("Predictive Maintenance AI Assistant", "Agent & MCP development | team project",
    "Implemented the AI agent and MCP integration in an end-to-end predictive-maintenance system. The team pipeline spans Gradient Boosting model training, MLflow/Kubeflow experiments, FastAPI inference and deployment on CSC Rahti/OpenShift. I built multi-turn measurement collection, input validation, model-tool calls and maintenance-priority explanations from model results, working with ML/backend and frontend teammates. The synthetic AI4I dataset is used for educational purposes.",
    "Python | scikit-learn | MLflow | Kubeflow | FastAPI | MCP | Docker | OpenShift / CSC Rahti",
    "https://github.com/MLnAISWDevelopment-SOF019AS3AE-3001/exercise-5-Predictive-Maintenance-AI-Assistant", "https://exercise-5-web-ml-ai-niroj-104.2.rahtiapp.fi/", "Open app (login required)")
project("CutOff Rehearse", "Frontend & interaction development | Team NSI",
    "Built crisis-response desk and municipality rehearsal screens, and improved mobile panels and touch navigation for a CASSINI Hackathon project. Connected frontend workflows to the team's geospatial backend and made hypothetical scenarios visibly distinct from observed events.",
    "React | TypeScript | Vite | Cesium | FastAPI integration",
    "https://github.com/Team-NSI/Cutoff", "https://cutoff-rehearse.vercel.app/", "Open live app")

next_page()
section("My Projects")
project("Track Expenses", "Mobile application | in development",
    "Built local-first text expense entry with review before saving, editable history, search and spending summaries. Working storage and parser flows are separate from receipt and voice previews.",
    "React Native | Expo | TypeScript | SQLite",
    "https://github.com/NirojG/Track-expenses-app/tree/development")
project("Scheduler", "Full-stack group scheduling",
    "Built account and guest workflows, touch/keyboard availability selection, ranked meeting times, organizer confirmation and an email outbox, using server-side authorization and expiring tokens.",
    "PHP | JavaScript | MySQL | SMTP",
    "https://github.com/NirojG/Scheduler")
project("Niroj JobFlow", "Python automation & local dashboard",
    "Created a vacancy collection and review dashboard with filters, English/Finnish drafts and explicit batch approval before email delivery. SQLite completion records help prevent duplicate applications.",
    "Python | JavaScript | SQLite | PowerShell",
    "https://github.com/NirojG/Job-Bot")
p('<b>Other work</b> | <link href="https://github.com/NirojG" color="#2058A5">github.com/NirojG</link><br/><link href="https://github.com/NirojG/AnyFind-Desktop" color="#2058A5">AnyFind</link> (offline desktop search); <link href="https://github.com/NirojG/Fight-AI-hallucinations" color="#2058A5">Fight Hallucination</link> (AI reply checks); <link href="https://github.com/Momo-Junction/RecruitiFi" color="#2058A5">TalentMatch/RecruitiFi</link> (team matching demo); <link href="https://fin-care-lyart.vercel.app/" color="#2058A5">FinCare</link> (team project); <link href="https://niroos.nirojgautam.com.np" color="#2058A5">Niro_OS</link> (browser-based AI desktop).', small, gap=5)

section("Professional experience & team activities")
p('<b>Project Coordinator & IT helpdesk</b> | Origami Technology, Kathmandu<br/><font color="#50657E">July 2020 - December 2024</font>', gap=4)
p('Provided hardware/software troubleshooting and technical support. Coordinated mobile-app, e-commerce and digital-marketing projects.', gap=8)
p('<b>Customer Service Representative</b> | Nordic Business Forum, Helsinki<br/><font color="#50657E">September 2026</font>', gap=4)
p('Supported business-event attendees and worked with a diverse service team.', gap=8)
p('<b>Maria 01 AI Solution Sprint</b> | Team OneMind | September 2026<br/>First-place team, working on a voice/chat assistant concept for Rollyy\'s autonomous charging service.', gap=5)

section("Education")
for title, dates, school in [
    ("Information Technology - bachelor's studies", "January 2025 - present", "Haaga-Helia University of Applied Sciences, Helsinki | ICT Infrastructure and Cloud Services"),
    ("Level 7 Diploma: Networking Technology Management", "May 2015 - June 2016", "Cornell Institute of Business and Technology, Auckland, New Zealand"),
    ("Level 5 Diploma: Information Technology", "June 2014 - July 2015", "National Technology Institute, Tauranga, New Zealand"),
    ("High School Diploma (HSEB)", "August 2011 - December 2013", "Capital College And Research Center, Kathmandu, Nepal"),
]:
    p(f'<b>{escape(title)}</b> <font color="#50657E">| {dates}</font><br/>{escape(school)}', small, gap=7)

section("Languages")
p('<b>English</b> fluent | <b>Nepali</b> native | <b>Hindi</b> fluent<br/><b>Finnish</b> A2/B1, actively developing', small, gap=0)
footer()
c.save()

reader = PdfReader(str(OUT))
assert len(reader.pages) == 2, "Expected two pages"
text = "\n\n".join(page.extract_text() for page in reader.pages)
for required in ["Unify", "Predictive Maintenance", "CutOff Rehearse", "Track Expenses", "Scheduler", "Niroj JobFlow", "Nordic Business Forum", "July 2020", "2011", "MCP", "AnyFind", "Niro_OS"]:
    assert required in text, f"Missing CV content: {required}"
assert "\ufffd" not in text, "Unexpected missing glyph"
(ROOT / "content" / "cv-context.txt").write_text(text, encoding="utf-8")
copy2(OUT, ROOT / "site" / "NG_CV.pdf")
print(f"Created {OUT} ({len(reader.pages)} pages; {len(text)} extracted characters)")
print(f"Lowest body position: {min(pos[2] for pos in positions):.1f} pt")
