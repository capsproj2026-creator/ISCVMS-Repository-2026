# FILE MAP — where this file lives and which classes it connects to
# Location : scripts/revise_manuscript_diagrams.py
# Type: script outside the website (run in a terminal, not in the browser).
# The web app lives in app/ and routes/. Camera and RFID hardware live in hardware/.
"""Redraw ISCVMS Chapter 3 and 4 diagrams that no longer match the system,
then write a revised copy of the manuscript.
"""

from __future__ import annotations

import math
import shutil
import zipfile
from pathlib import Path

from PIL import Image, ImageDraw, ImageFont
from lxml import etree

SRC = Path(r"c:\Users\LIZZIE\Downloads\New Manu.docx")
OUT = Path(r"c:\Users\LIZZIE\Downloads\New Manu - revised diagrams.docx")
DIAG = Path(__file__).resolve().parent.parent / "docs" / "diagrams" / "manuscript"

NAVY = (15, 45, 90)
INK = (30, 41, 59)
LINE = (51, 65, 85)
WHITE = (255, 255, 255)
PALE = (239, 246, 255)
PALE2 = (236, 253, 245)
PALE3 = (255, 247, 237)
PALE4 = (245, 243, 255)
GOLD = (180, 130, 40)
TEAL = (15, 118, 110)
ORANGE = (180, 83, 9)
PURPLE = (109, 40, 217)
RED = (185, 28, 28)
BLUE = (29, 78, 216)

W_NS = "http://schemas.openxmlformats.org/wordprocessingml/2006/main"
A_NS = "http://schemas.openxmlformats.org/drawingml/2006/main"
R_NS = "http://schemas.openxmlformats.org/officeDocument/2006/relationships"
WP_NS = "http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"
PIC_NS = "http://schemas.openxmlformats.org/drawingml/2006/picture"


# font — a function in this file, not a class method.
# Font.

def font(size: int, bold: bool = False):
    windir = Path(r"C:\Windows\Fonts")
    names = ["segoeuib.ttf", "arialbd.ttf"] if bold else ["segoeui.ttf", "arial.ttf"]
    for name in names:
        path = windir / name
        if path.exists():
            return ImageFont.truetype(str(path), size)
    return ImageFont.load_default()


# wrap — a function in this file, not a class method.
# Wrap.

def wrap(draw, text, fnt, max_w):
    words = str(text).split()
    lines, cur = [], ""
    for word in words:
        trial = f"{cur} {word}".strip()
        if draw.textlength(trial, font=fnt) <= max_w:
            cur = trial
        else:
            if cur:
                lines.append(cur)
            cur = word
    if cur:
        lines.append(cur)
    return lines or [str(text)]


# text_lines — a function in this file, not a class method.
# Text lines.

def text_lines(draw, text, fnt, max_w):
    lines = []
    for para in str(text).split("\n"):
        lines.extend(wrap(draw, para, fnt, max_w) if para.strip() else [""])
    return lines


# text_center — a function in this file, not a class method.
# Text center.

def text_center(draw, box, text, fnt, fill=INK, pad=12, line_gap=4):
    x, y, w, h = box
    lines = text_lines(draw, text, fnt, w - pad * 2)
    heights = []
    for line in lines:
        bbox = draw.textbbox((0, 0), line or " ", font=fnt)
        heights.append(bbox[3] - bbox[1])
    total = sum(heights) + line_gap * (len(lines) - 1)
    ty = y + max(4, (h - total) / 2)
    for line, lh in zip(lines, heights):
        tw = draw.textlength(line, font=fnt) if line else 0
        draw.text((x + (w - tw) / 2, ty), line, fill=fill, font=fnt)
        ty += lh + line_gap


# rect — a function in this file, not a class method.
# Rect.

def rect(draw, box, fill, outline=NAVY, width=2, radius=12):
    draw.rounded_rectangle(box, radius=radius, fill=fill, outline=outline, width=width)


# arrow — a function in this file, not a class method.
# Arrow.

def arrow(draw, x1, y1, x2, y2, color=LINE, width=3, head=14):
    draw.line((x1, y1, x2, y2), fill=color, width=width)
    ang = math.atan2(y2 - y1, x2 - x1)
    draw.polygon(
        [
            (x2, y2),
            (x2 - head * math.cos(ang - 0.4), y2 - head * math.sin(ang - 0.4)),
            (x2 - head * math.cos(ang + 0.4), y2 - head * math.sin(ang + 0.4)),
        ],
        fill=color,
    )


# label — a function in this file, not a class method.
# Label.

def label(draw, x, y, text, fnt=None, fill=INK):
    fnt = fnt or font(18)
    tw = draw.textlength(text, font=fnt)
    bbox = draw.textbbox((0, 0), text, font=fnt)
    th = bbox[3] - bbox[1]
    draw.rectangle((x - 4, y - 2, x + tw + 4, y + th + 4), fill=WHITE)
    draw.text((x, y), text, fill=fill, font=fnt)


# save — a function in this file, not a class method.
# Save.

def save(img, name):
    DIAG.mkdir(parents=True, exist_ok=True)
    path = DIAG / name
    img.save(path, "PNG")
    return path


# fig_agile — a function in this file, not a class method.
# Fig agile.

def fig_agile():
    w, h = 1400, 980
    img = Image.new("RGB", (w, h), WHITE)
    d = ImageDraw.Draw(img)
    phases = [
        ("1", "Plan"),
        ("2", "Design"),
        ("3", "Develop"),
        ("4", "Test"),
        ("5", "Deploy"),
        ("6", "Review"),
    ]
    colors = [RED, ORANGE, GOLD, BLUE, TEAL, (22, 163, 74)]
    cx, cy, r_out, r_in = 700, 470, 360, 168
    for i, ((num, name), color) in enumerate(zip(phases, colors)):
        a0 = -90 + i * 60
        a1 = a0 + 56
        d.pieslice((cx - r_out, cy - r_out, cx + r_out, cy + r_out), a0, a1, fill=color)
        mid = math.radians((a0 + a1) / 2)
        tx = cx + math.cos(mid) * 265
        ty = cy + math.sin(mid) * 265
        d.text((tx - 18, ty - 28), num, fill=WHITE, font=font(28, True))
        tw = d.textlength(name, font=font(26, True))
        d.text((tx - tw / 2, ty + 4), name, fill=WHITE, font=font(26, True))
    d.ellipse((cx - r_in, cy - r_in, cx + r_in, cy + r_in), fill=WHITE)
    text_center(d, (cx - 120, cy - 50, 240, 100), "AGILE", font(40, True), NAVY)
    d.text((360, 900), "The cycle returns to Plan after Review.", fill=INK, font=font(22))
    return save(img, "fig01_agile.png")


# fig_arch_ch3 — a function in this file, not a class method.
# Fig arch ch3.

def fig_arch_ch3():
    w, h = 1800, 920
    img = Image.new("RGB", (w, h), WHITE)
    d = ImageDraw.Draw(img)
    cols = [
        (40, "CLIENT LAYER", PALE, [
            "Admin, Guard, Student/Staff, and Visitor web portals",
            "ESP32 entry and exit gates with RC522 readers",
            "Entry boom: 12 V linear actuator (BTS7960)",
            "Three Dahua IP cameras (Duran Front, Acad 1 Front)",
        ]),
        (620, "APPLICATION SERVER", PALE2, [
            "Laravel 12 web application and REST API",
            "RFID validation, registration, visitors, violations",
            "Python YOLOv9 parking service and EasyOCR",
            "Laravel Reverb for live gate updates",
        ]),
        (1200, "DATABASE SERVER", PALE4, [
            "MongoDB Atlas",
            "Users, vehicles, and RFID assignments",
            "Gate logs, visitors, and parking records",
            "Violations, notifications, and settings",
        ]),
    ]
    for x, title, fill, items in cols:
        rect(d, (x, 80, x + 540, 820), fill, NAVY, 3, 16)
        d.rectangle((x, 80, x + 540, 160), fill=NAVY)
        text_center(d, (x, 80, 540, 80), title, font(28, True), WHITE)
        y = 200
        for item in items:
            rect(d, (x + 30, y, x + 510, y + 120), WHITE, LINE, 2, 10)
            text_center(d, (x + 30, y, 480, 120), item, font(22), INK, 16)
            y += 145
    arrow(d, 590, 450, 610, 450, NAVY, 5, 18)
    arrow(d, 1170, 450, 1190, 450, NAVY, 5, 18)
    return save(img, "fig02_architecture.png")


# fig_pie — a function in this file, not a class method.
# Fig pie.

def fig_pie():
    w, h = 1600, 900
    img = Image.new("RGB", (w, h), WHITE)
    d = ImageDraw.Draw(img)
    slices = [
        ("RFID Gate Access", 30, NAVY),
        ("AI-Powered Parking Monitoring", 28, TEAL),
        ("Violation Tracking", 16, ORANGE),
        ("User Management", 14, PURPLE),
        ("Vehicle Registration", 12, GOLD),
    ]
    box = (80, 120, 820, 860)
    start = -90
    for name, pct, color in slices:
        sweep = pct / 100 * 360
        d.pieslice(box, start, start + sweep, fill=color, outline=WHITE)
        mid = math.radians(start + sweep / 2)
        cx, cy = 450, 490
        lx = cx + math.cos(mid) * 230
        ly = cy + math.sin(mid) * 230
        label_txt = f"{pct}%"
        tw = d.textlength(label_txt, font=font(26, True))
        d.text((lx - tw / 2, ly - 16), label_txt, fill=WHITE, font=font(26, True))
        start += sweep
    y = 180
    for name, pct, color in slices:
        d.rounded_rectangle((980, y, 1040, y + 40), radius=6, fill=color)
        d.text((1060, y + 4), f"{name}  ({pct}%)", fill=INK, font=font(24))
        y += 90
    d.text((980, 720), "Shares follow the five modules", fill=LINE, font=font(20))
    d.text((980, 752), "named in this section. RFID gate", fill=LINE, font=font(20))
    d.text((980, 784), "access and AI parking are the", fill=LINE, font=font(20))
    d.text((980, 816), "largest development shares.", fill=LINE, font=font(20))
    return save(img, "fig03_pie.png")


# fig_arch_ch4 — a function in this file, not a class method.
# Fig arch ch4.

def fig_arch_ch4():
    w, h = 1800, 1100
    img = Image.new("RGB", (w, h), WHITE)
    d = ImageDraw.Draw(img)
    rect(d, (40, 40, 1760, 250), PALE, NAVY, 3, 14)
    d.text((60, 55), "PRESENTATION", fill=NAVY, font=font(22, True))
    portals = ["Admin portal", "Guard portal", "Student/Staff portal", "Visitor pre-registration"]
    for i, name in enumerate(portals):
        x = 70 + i * 420
        rect(d, (x, 110, x + 380, 210), WHITE, NAVY, 2, 10)
        text_center(d, (x, 110, 380, 100), name, font(22, True), NAVY)
    arrow(d, 900, 250, 900, 310, NAVY, 4, 16)
    rect(d, (40, 310, 1160, 760), PALE2, TEAL, 3, 14)
    d.text((60, 325), "APPLICATION  —  Laravel 12 on the server PC", fill=TEAL, font=font(22, True))
    modules = [
        "Authentication and user management",
        "Vehicle registration and RFID assignment",
        "RFID gate decision and gate logs",
        "Visitor management",
        "Violation tracking and endorsements",
        "Parking, notifications, reports, Reverb, YOLOv9",
    ]
    for i, name in enumerate(modules):
        x = 70 + (i % 2) * 540
        y = 380 + (i // 2) * 110
        rect(d, (x, y, x + 500, y + 90), WHITE, TEAL, 2, 10)
        text_center(d, (x, y, 500, 90), name, font(20), INK)
    rect(d, (1200, 310, 1760, 760), PALE3, ORANGE, 3, 14)
    d.text((1220, 325), "GATE AND CAMERAS", fill=ORANGE, font=font(22, True))
    edges = [
        "ESP32 entry + RC522 + BTS7960 actuator",
        "ESP32 exit + RC522 (shared boom)",
        "Dahua cameras: Duran Front and Acad 1",
        "Cameras feed the YOLOv9 service",
        "Gates call the Laravel RFID API",
    ]
    for i, name in enumerate(edges):
        rect(d, (1220, 380 + i * 70, 1740, 440 + i * 70), WHITE, ORANGE, 2, 8)
        text_center(d, (1220, 380 + i * 70, 520, 60), name, font(18), INK)
    arrow(d, 1160, 520, 1200, 520, ORANGE, 4, 16)
    arrow(d, 900, 760, 900, 820, NAVY, 4, 16)
    rect(d, (40, 820, 1760, 1060), PALE4, PURPLE, 3, 14)
    d.text((60, 840), "DATA  —  one MongoDB Atlas database", fill=PURPLE, font=font(22, True))
    text_center(
        d,
        (70, 900, 1660, 130),
        "Collections: users, user vehicles, visitor RFID cards, gate logs, visitors, parking areas and slots, violations, notifications, and settings.",
        font(24),
        INK,
    )
    return save(img, "fig04_architecture.png")


# fig_hardware — a function in this file, not a class method.
# Fig hardware.

def fig_hardware():
    w, h = 1900, 1200
    img = Image.new("RGB", (w, h), WHITE)
    d = ImageDraw.Draw(img)
    rect(d, (30, 30, 980, 430), PALE, NAVY, 3, 12)
    d.text((50, 45), "GATE LAYER", fill=NAVY, font=font(24, True))
    rect(d, (50, 100, 500, 400), WHITE, NAVY, 2, 10)
    text_center(d, (50, 110, 450, 50), "Entry gate  GATE-IN-1", font(22, True), NAVY)
    text_center(d, (70, 170, 410, 200), "ESP32 DevKit\nRC522 reader (SPI)\nBTS7960 driver\n12 V linear actuator\nShared boom", font(22), INK)
    rect(d, (530, 100, 950, 400), WHITE, NAVY, 2, 10)
    text_center(d, (530, 110, 420, 50), "Exit gate  GATE-OUT-1", font(22, True), NAVY)
    text_center(d, (550, 180, 380, 180), "ESP32 DevKit\nRC522 reader (SPI)\nNo actuator on this board\nExit grant tells GATE-IN-1\nto move the shared boom", font(22), INK)
    rect(d, (1010, 30, 1870, 430), PALE3, ORANGE, 3, 12)
    d.text((1030, 45), "SENSING LAYER  —  Dahua IP cameras", fill=ORANGE, font=font(24, True))
    cams = [("CAM-1", "Duran Front"), ("CAM-2", "Acad 1 Front 2"), ("CAM-3", "Acad 1 Front 1")]
    for i, (cid, place) in enumerate(cams):
        x = 1040 + i * 270
        rect(d, (x, 120, x + 250, 380), WHITE, ORANGE, 2, 10)
        text_center(d, (x, 150, 250, 180), f"{cid}\n{place}\nRTSP video", font(22, True), INK)
    rect(d, (30, 470, 1870, 560), (226, 232, 240), LINE, 2, 8)
    text_center(d, (30, 470, 1840, 90), "Wi-Fi / campus LAN", font(28, True), NAVY)
    arrow(d, 270, 400, 270, 470, NAVY, 3, 12)
    arrow(d, 740, 400, 740, 470, NAVY, 3, 12)
    arrow(d, 1440, 400, 1440, 470, ORANGE, 3, 12)
    rect(d, (30, 600, 500, 1160), PALE, NAVY, 3, 12)
    d.text((50, 620), "USER DEVICES", fill=NAVY, font=font(22, True))
    for i, name in enumerate(["Admin  —  PC", "Guard  —  PC / tablet", "Student/Staff  —  phone or PC", "Visitor  —  phone"]):
        rect(d, (55, 680 + i * 110, 470, 770 + i * 110), WHITE, NAVY, 2, 8)
        text_center(d, (55, 680 + i * 110, 415, 90), name, font(22), INK)
    rect(d, (530, 600, 1870, 900), PALE2, TEAL, 3, 12)
    d.text((550, 615), "SERVER PC", fill=TEAL, font=font(22, True))
    for i, name in enumerate(["AI parking service\nYOLOv9 + EasyOCR", "Laravel web server\nportals and gate API", "Laravel Reverb\nreal-time gate events"]):
        x = 560 + i * 420
        rect(d, (x, 670, x + 390, 860), WHITE, TEAL, 2, 10)
        text_center(d, (x, 670, 390, 190), name, font(22), INK)
    rect(d, (530, 930, 1870, 1160), PALE4, PURPLE, 3, 12)
    d.text((550, 945), "CLOUD SERVICES", fill=PURPLE, font=font(22, True))
    for i, name in enumerate(["MongoDB Atlas\none database", "Brevo\nemail", "Google OAuth\nsign-in"]):
        x = 560 + i * 420
        rect(d, (x, 1000, x + 390, 1120), WHITE, PURPLE, 2, 10)
        text_center(d, (x, 1000, 390, 120), name, font(22), INK)
    return save(img, "fig05_hardware.png")


# stick — a function in this file, not a class method.
# Stick.

def stick(d, x, y, name):
    """Draw a figure whose name sits on the same line as y."""
    d.ellipse((x - 14, y - 78, x + 14, y - 48), outline=INK, width=3)
    d.line((x, y - 48, x, y - 8), fill=INK, width=3)
    d.line((x - 22, y - 32, x + 22, y - 32), fill=INK, width=3)
    d.line((x, y - 8, x - 18, y + 28), fill=INK, width=3)
    d.line((x, y - 8, x + 18, y + 28), fill=INK, width=3)
    tw = d.textlength(name, font=font(18, True))
    d.text((x - tw / 2, y + 34), name, fill=INK, font=font(18, True))


# fig_usecase — a function in this file, not a class method.
# Fig usecase.

def fig_usecase():
    w, h = 1700, 1280
    img = Image.new("RGB", (w, h), WHITE)
    d = ImageDraw.Draw(img)
    rect(d, (180, 20, 1520, 1240), WHITE, NAVY, 3, 16)
    text_center(d, (180, 30, 1340, 50), "Integrated Smart Campus Vehicle Management System", font(26, True), NAVY)
    rows = [
        (110, "STUDENT / STAFF", ["Register and verify account", "Submit vehicle and documents", "View parking, history, violations"]),
        (280, "VISITOR", ["Pre-register visit and vehicle"]),
        (430, "GUARD", ["Check in visitor and assign RFID", "Monitor gate and parking", "Record violation and look up plate"]),
        (600, "ADMIN", ["Approve registration", "Manage users and RFID cards", "Configure parking and reports"]),
        (770, "VPAF", ["Review third-strike endorsement"]),
        (930, "ESP32 GATE", ["Send RFID scan and apply decision"]),
        (1080, "AI PARKING", ["Update occupancy and plate reads"]),
    ]
    actors = [
        (90, 160, "Student/Staff"),
        (90, 330, "Visitor"),
        (90, 500, "Guard"),
        (90, 670, "Admin"),
        (90, 840, "VPAF"),
        (90, 1000, "ESP32"),
        (90, 1150, "AI service"),
    ]
    for x, y, name in actors:
        stick(d, x, y, name)
    for y, title, cases in rows:
        d.text((220, y), title, fill=NAVY, font=font(18, True))
        for i, case in enumerate(cases):
            x = 220 + i * 420
            rect(d, (x, y + 36, x + 390, y + 110), PALE, NAVY, 2, 40)
            text_center(d, (x, y + 36, 390, 74), case, font(18), INK)
    return save(img, "fig07_usecase.png")


# fig_circuit — a function in this file, not a class method.
# Fig circuit.

def fig_circuit():
    w, h = 2000, 1280
    img = Image.new("RGB", (w, h), WHITE)
    d = ImageDraw.Draw(img)
    d.text((40, 20), "ENTRY GATE  (GATE-IN-1)", fill=NAVY, font=font(26, True))
    rect(d, (40, 70, 430, 430), PALE, NAVY, 2, 10)
    text_center(d, (40, 80, 390, 40), "RC522  13.56 MHz", font(22, True), NAVY)
    pins = "SDA   GPIO 5\nSCK   GPIO 18\nMOSI  GPIO 23\nMISO  GPIO 19\nRST   GPIO 22\n3.3 V and GND\nIRQ left open"
    text_center(d, (55, 130, 350, 280), pins, font(22), INK)
    rect(d, (470, 70, 980, 520), WHITE, NAVY, 3, 10)
    text_center(d, (470, 85, 510, 40), "ESP32 DevKit V1", font(24, True), NAVY)
    text_center(
        d,
        (490, 140, 470, 350),
        "SPI to the RC522\nRPWM  GPIO 33  extend\nLPWM  GPIO 32  retract\nGreen LED   GPIO 25\nRed LED     GPIO 26\nBuzzer      GPIO 27\nStop sense  GPIO 13\n5 V from the buck\nWi-Fi to Laravel",
        font(22),
        INK,
    )
    rect(d, (1020, 70, 1500, 360), PALE3, ORANGE, 3, 10)
    text_center(d, (1020, 85, 480, 40), "BTS7960  (HW-039)", font(22, True), ORANGE)
    text_center(
        d,
        (1040, 140, 440, 200),
        "VCC, R_EN, L_EN from 3.3 V\nGND common with ESP32\nR_IS and L_IS left open\nB+ and B- from 12 V",
        font(20),
        INK,
    )
    rect(d, (1540, 70, 1960, 280), (254, 226, 226), RED, 3, 10)
    text_center(d, (1540, 80, 420, 180), "12 V linear actuator\nM+ red wire\nM- black wire\nShared boom", font(22, True), RED)
    arrow(d, 980, 220, 1020, 220, ORANGE, 4, 14)
    arrow(d, 1500, 180, 1540, 180, RED, 4, 14)
    rect(d, (1020, 390, 1960, 560), (255, 251, 235), GOLD, 2, 10)
    text_center(
        d,
        (1040, 400, 880, 145),
        "12 V supply, then 10 A fuse, then the stop contact, then B+.\nSupply negative goes to B- only.\nThe buck, taken after the fuse, makes 5 V for the ESP32.",
        font(20),
        INK,
    )
    d.text((40, 580), "EXIT GATE  (GATE-OUT-1)", fill=NAVY, font=font(26, True))
    rect(d, (40, 630, 900, 980), WHITE, NAVY, 2, 10)
    text_center(
        d,
        (60, 650, 820, 300),
        "ESP32 + RC522 on the same SPI pins (SDA is GPIO 5).\nNo motor driver and no actuator on this board.\nA granted exit is sent to Laravel. Laravel tells GATE-IN-1,\non the next heartbeat, to move the shared boom.",
        font(22),
        INK,
    )
    rect(d, (960, 630, 1960, 1220), PALE2, TEAL, 3, 12)
    d.text((980, 650), "CAMERAS AND SERVER", fill=TEAL, font=font(24, True))
    for i, name in enumerate(["CAM-1  Duran Front", "CAM-2  Acad 1 Front 2", "CAM-3  Acad 1 Front 1"]):
        rect(d, (990 + i * 310, 710, 1280 + i * 310, 820), WHITE, TEAL, 2, 8)
        text_center(d, (990 + i * 310, 710, 290, 110), name + "\nDahua RTSP", font(18, True), INK)
    rect(d, (1100, 880, 1500, 1000), WHITE, LINE, 2, 8)
    text_center(d, (1100, 880, 400, 120), "Campus LAN / Wi-Fi router", font(22, True), NAVY)
    rect(d, (1100, 1040, 1820, 1180), WHITE, TEAL, 2, 8)
    text_center(d, (1100, 1040, 720, 140), "Server PC\nLaravel API  ·  YOLOv9 + EasyOCR  ·  Reverb", font(22), INK)
    arrow(d, 1440, 820, 1300, 880, TEAL, 3, 12)
    arrow(d, 1300, 1000, 1400, 1040, TEAL, 3, 12)
    d.text((40, 1040), "GPIO 5 is the RC522 select pin.", fill=RED, font=font(22, True))
    d.text((40, 1080), "The boom signal is GPIO 33 and GPIO 32.", fill=RED, font=font(22, True))
    d.text((40, 1140), "Solid line = wire. The ESP32 never receives 12 V.", fill=LINE, font=font(20))
    return save(img, "fig08_circuit.png")


# store_box — a function in this file, not a class method.
# Store box.

def store_box(d, box, code, name):
    x, y, x2, y2 = box
    d.rectangle(box, fill=(255, 251, 235), outline=NAVY, width=2)
    d.line((x + 18, y, x + 18, y2), fill=NAVY, width=2)
    d.line((x + 26, y, x + 26, y2), fill=NAVY, width=2)
    text_center(d, (x + 30, y, (x2 - x) - 36, y2 - y), f"{code}  {name}", font(20, True), NAVY)


# process_box — a function in this file, not a class method.
# Process box.

def process_box(d, box, code, name):
    rect(d, box, PALE, NAVY, 2, 12)
    x, y, x2, y2 = box
    d.rectangle((x, y, x2, y + 36), fill=NAVY)
    text_center(d, (x, y, x2 - x, 36), code, font(18, True), WHITE)
    text_center(d, (x + 8, y + 40, x2 - x - 16, y2 - y - 48), name, font(20, True), NAVY)


# entity_box — a function in this file, not a class method.
# Entity box.

def entity_box(d, box, name):
    x, y, x2, y2 = box
    d.rectangle(box, fill=WHITE, outline=INK, width=3)
    text_center(d, (x, y, x2 - x, y2 - y), name, font(18, True), INK)


# fig_dfd_level0 — a function in this file, not a class method.
# Fig dfd level0.

def fig_dfd_level0():
    rows = [
        ("1.0", "Manage Users", ["Admin", "Student/Staff", "Guard"], ["D1 Users"], "Accounts in. Profile and verification results out."),
        ("2.0", "Manage Vehicle Registration", ["Student/Staff", "Admin"], ["D2 Vehicles"], "Registration in. Approval and status out."),
        ("3.0", "RFID Gate Access", ["ESP32", "Student/Staff", "Visitor", "Guard", "Admin"], ["D1 Users", "D3 Gate Logs", "D4 Visitors"], "Scan in. Decision out. Logs and visitor status stored."),
        ("4.0", "Manage Visitors", ["Visitor", "Guard", "Admin"], ["D4 Visitors"], "Pre-registration and temporary RFID stay with the visitor record."),
        ("5.0", "Monitor Parking", ["AI Camera", "Admin", "Guard", "Student/Staff"], ["D7 Parking", "D5 Violations"], "Occupancy and plates in. Availability out. Violations forwarded."),
        ("6.0", "Manage Violations", ["Guard", "Admin", "Student/Staff"], ["D5 Violations", "D1 Users", "D6 Notifications"], "Citation in. Strikes updated. Alert sent onward."),
        ("7.0", "Manage Notifications", ["Admin", "Guard", "Student/Staff"], ["D6 Notifications"], "Notices and alerts in. Read status out."),
        ("8.0", "Reports and Access Logs", ["Admin", "Guard", "Student/Staff"], ["D3 Gate Logs", "D5 Violations", "D7 Parking"], "Filters in. History and exported reports out."),
    ]
    w = 1900
    heights = []
    for *_, entities, stores, _note in rows:
        ent_rows = (len(entities) + 2) // 3
        heights.append(max(ent_rows * 78, len(stores) * 64, 150) + 56)
    h = 70 + sum(heights)
    img = Image.new("RGB", (w, h), WHITE)
    d = ImageDraw.Draw(img)
    d.text((30, 18), "An external entity or data store drawn again is the same entity or store.", fill=LINE, font=font(18))
    y = 56
    for (code, name, entities, stores, note), row_h in zip(rows, heights):
        d.line((20, y + row_h - 6, w - 20, y + row_h - 6), fill=(226, 232, 240), width=2)
        for j, ent in enumerate(entities):
            col, row = j % 3, j // 3
            ex, ey = 24 + col * 175, y + 14 + row * 74
            entity_box(d, (ex, ey, ex + 165, ey + 58), ent)
        process_box(d, (620, y + 20, 1040, y + 130), code, name)
        right_of_entities = 24 + min(3, len(entities)) * 175
        arrow(d, min(right_of_entities, 560), y + 70, 620, y + 75, NAVY, 3, 12)
        for j, store in enumerate(stores):
            sy = y + 16 + j * 62
            store_box(d, (1120, sy, 1840, sy + 52), store.split()[0], " ".join(store.split()[1:]))
            arrow(d, 1040, y + 70, 1120, sy + 26, NAVY, 3, 12)
        d.text((30, y + row_h - 36), note, fill=LINE, font=font(18))
        y += row_h
    return save(img, "fig09_dfd_level0.png")


# level1 — a function in this file, not a class method.
# Level1.

def level1(filename, code, title, left, procs, right, notes):
    n = max(len(left), len(procs), len(right), 3)
    h = 160 + n * 200
    w = 1800
    img = Image.new("RGB", (w, h), WHITE)
    d = ImageDraw.Draw(img)
    rect(d, (300, 40, 1180, h - 40), WHITE, NAVY, 3, 8)
    text_center(d, (300, 48, 880, 36), f"{code}   {title}", font(22, True), NAVY)
    for i, (name, flows) in enumerate(left):
        y = 110 + i * (h - 180) / max(len(left), 1)
        entity_box(d, (30, y, 270, y + 80), name)
        arrow(d, 270, y + 30, 340, y + 50, NAVY, 3, 12)
        arrow(d, 340, y + 70, 270, y + 55, NAVY, 3, 12)
        d.text((30, y + 86), flows, fill=LINE, font=font(15))
    for i, (pcode, pname) in enumerate(procs):
        y = 110 + i * ((h - 180) / max(len(procs), 1))
        process_box(d, (360, y, 1120, y + 120), pcode, pname)
        if i < len(procs) - 1:
            arrow(d, 740, y + 120, 740, y + (h - 180) / max(len(procs), 1) - 4, TEAL, 3, 12)
    for i, (scode, sname, flows) in enumerate(right):
        y = 110 + i * ((h - 180) / max(len(right), 1))
        store_box(d, (1240, y, 1760, y + 70), scode, sname)
        arrow(d, 1120, min(y + 40, h - 160), 1240, y + 35, NAVY, 3, 12)
        d.text((1240, y + 76), flows, fill=LINE, font=font(15))
    if notes:
        d.text((30, h - 36), notes, fill=LINE, font=font(16))
    return save(img, filename)


# fig_context — a function in this file, not a class method.
# Fig context.

def fig_context():
    w, h = 1600, 1100
    img = Image.new("RGB", (w, h), WHITE)
    d = ImageDraw.Draw(img)
    rect(d, (560, 430, 1040, 650), PALE, NAVY, 3, 16)
    text_center(d, (560, 430, 480, 220), "ISCVMS", font(36, True), NAVY)
    nodes = [
        ((60, 60, 380, 170), "Admin", (380, 115), (560, 470), "approvals, RFID, settings in\nreports and dashboard out"),
        ((1220, 60, 1540, 170), "Guard", (1220, 115), (1040, 470), "visitors and violations in\ngate status and records out"),
        ((40, 470, 300, 590), "ESP32 Gate", (300, 530), (560, 540), "RFID scan in\naccess decision out"),
        ((1280, 470, 1560, 590), "AI Camera", (1280, 530), (1040, 540), "occupancy and plates in\nslot status out"),
        ((60, 860, 380, 980), "Student/Staff", (380, 900), (620, 640), "registration in\nstatus, history, parking out"),
        ((1220, 860, 1540, 980), "Visitor", (1220, 900), (980, 640), "pre-registration in\naccess status out"),
    ]
    for box, name, _a, _b, _label in nodes:
        entity_box(d, box, name)
    for _box, _name, (x1, y1), (x2, y2), text in nodes:
        arrow(d, x1, y1, x2, y2, NAVY, 3, 14)
        arrow(d, x2, y2 + 18, x1, y1 + 18, TEAL, 3, 14)
        label(d, (x1 + x2) / 2 - 110, (y1 + y2) / 2 - 36, text.split("\n")[0], font(16), NAVY)
    return save(img, "fig18_context.png")


# fig_deployment — a function in this file, not a class method.
# Fig deployment.

def fig_deployment():
    w, h = 1800, 1100
    img = Image.new("RGB", (w, h), WHITE)
    d = ImageDraw.Draw(img)
    rect(d, (30, 40, 420, 700), PALE, NAVY, 3, 12)
    d.text((50, 55), "User devices", fill=NAVY, font=font(22, True))
    for i, name in enumerate(["Admin", "Guard", "Student / Staff", "Visitor"]):
        rect(d, (60, 120 + i * 130, 380, 220 + i * 130), WHITE, NAVY, 2, 8)
        text_center(d, (60, 120 + i * 130, 320, 100), name, font(22, True), NAVY)
    rect(d, (30, 740, 420, 1060), PALE3, ORANGE, 3, 12)
    d.text((50, 755), "Edge", fill=ORANGE, font=font(22, True))
    text_center(d, (50, 810, 350, 220), "ESP32 entry and exit\nThree Dahua cameras", font(22), INK)
    arrow(d, 420, 360, 500, 360, NAVY, 4, 14)
    arrow(d, 420, 880, 560, 620, ORANGE, 4, 14)
    rect(d, (500, 80, 1180, 980), PALE2, TEAL, 3, 12)
    d.text((520, 100), "Server PC", fill=TEAL, font=font(24, True))
    blocks = [
        (540, 170, "Laravel 12 application"),
        (540, 300, "RFID, registration, visitors, violations"),
        (540, 430, "Python AI parking service"),
        (540, 560, "Laravel Reverb"),
        (540, 690, "Web pages for the four portals"),
    ]
    for x, y, name in blocks:
        rect(d, (x, y, 1140, y + 100), WHITE, TEAL, 2, 8)
        text_center(d, (x, y, 600, 100), name, font(22), INK)
    arrow(d, 1180, 400, 1280, 400, NAVY, 4, 14)
    rect(d, (1280, 80, 1760, 620), PALE4, PURPLE, 3, 12)
    d.text((1300, 100), "MongoDB Atlas", fill=PURPLE, font=font(24, True))
    text_center(
        d,
        (1300, 180, 430, 400),
        "One database.\nCollections hold users, vehicles, gate logs, visitors, violations, parking, notifications, and settings.",
        font(22),
        INK,
    )
    rect(d, (1280, 680, 1760, 980), WHITE, GOLD, 3, 12)
    text_center(d, (1300, 700, 430, 250), "Brevo email\nGoogle OAuth", font(24, True), INK)
    arrow(d, 1180, 760, 1280, 800, GOLD, 3, 12)
    return save(img, "fig19_deployment.png")


# fig_flowchart — a function in this file, not a class method.
# Fig flowchart.

def fig_flowchart():
    w, h = 1720, 1500
    img = Image.new("RGB", (w, h), WHITE)
    d = ImageDraw.Draw(img)
    # term — a function in this file, not a class method.
    # Term.

    def term(x, y, text):
        d.rounded_rectangle((x, y, x + 280, y + 70), radius=35, fill=PALE4, outline=PURPLE, width=3)
        text_center(d, (x, y, 280, 70), text, font(22, True), PURPLE)
    # step — a function in this file, not a class method.
    # Step.

    def step(x, y, text, wbox=340, hbox=80):
        rect(d, (x, y, x + wbox, y + hbox), WHITE, NAVY, 2, 10)
        text_center(d, (x, y, wbox, hbox), text, font(20), INK)
        return x + wbox / 2, y, x + wbox / 2, y + hbox
    # dia — a function in this file, not a class method.
    # Dia.

    def dia(x, y, text):
        cx, cy = x + 170, y + 55
        pts = [(cx, y), (x + 340, cy), (cx, y + 110), (x, cy)]
        d.polygon(pts, fill=PALE3, outline=ORANGE)
        text_center(d, (x + 40, y + 25, 260, 60), text, font(18, True), ORANGE)
    d.text((80, 20), "Portal access", fill=NAVY, font=font(24, True))
    d.text((900, 20), "Gate access", fill=NAVY, font=font(24, True))
    term(120, 70, "Start")
    step(90, 180, "User submits email and password")
    dia(90, 300, "Account verified?")
    step(90, 460, "Open the dashboard for that role")
    step(90, 580, "Admin, Guard, or Student/Staff uses only that role's functions")
    term(120, 720, "End")
    arrow(d, 260, 140, 260, 180, NAVY, 3, 12)
    arrow(d, 260, 260, 260, 300, NAVY, 3, 12)
    arrow(d, 260, 410, 260, 460, NAVY, 3, 12)
    d.text((270, 415), "Yes", fill=TEAL, font=font(18, True))
    arrow(d, 260, 540, 260, 580, NAVY, 3, 12)
    arrow(d, 260, 660, 260, 720, NAVY, 3, 12)
    step(500, 300, "Deny access and explain why", 280, 90)
    arrow(d, 430, 355, 500, 345, RED, 3, 12)
    d.text((440, 320), "No", fill=RED, font=font(18, True))
    term(980, 70, "Vehicle at gate")
    step(900, 180, "RC522 reads the card UID")
    step(900, 300, "Laravel checks the UID, account, strikes, and entry state")
    dia(900, 430, "Access granted?")
    step(900, 590, "Log the grant.\nEntry board moves the boom.")
    term(980, 760, "End")
    step(1280, 430, "Log the denial.\nBoom stays down.", 280, 110)
    arrow(d, 1120, 140, 1070, 180, NAVY, 3, 12)
    arrow(d, 1070, 260, 1070, 300, NAVY, 3, 12)
    arrow(d, 1070, 380, 1070, 430, NAVY, 3, 12)
    arrow(d, 1070, 540, 1070, 590, TEAL, 3, 12)
    d.text((1080, 545), "Yes", fill=TEAL, font=font(18, True))
    arrow(d, 1240, 485, 1280, 485, RED, 3, 12)
    d.text((1242, 452), "No", fill=RED, font=font(18, True))
    arrow(d, 1070, 670, 1070, 760, NAVY, 3, 12)
    term(1310, 600, "End")
    arrow(d, 1420, 540, 1450, 600, RED, 3, 12)
    d.text((80, 1380), "A violation is recorded only when a guard or the parking monitor files one. It is not a step on every gate tap.", fill=LINE, font=font(20))
    return save(img, "fig20_flowchart.png")


# build_all — a function in this file, not a class method.
# Build all.

def build_all():
    paths = {
        "image10.png": fig_agile(),
        "image11.png": fig_arch_ch3(),
        "image12.png": fig_pie(),
        "image13.png": fig_arch_ch4(),
        "image14.png": fig_hardware(),
        "image16.png": fig_usecase(),
        "image17.png": fig_circuit(),
        "image18.png": fig_dfd_level0(),
        "image22.png": level1(
            "fig13_visitors_dfd.png",
            "4.0",
            "Manage Visitors",
            [
                ("Visitor", "Details in / status out"),
                ("Guard", "Check-in and RFID assignment"),
                ("Admin", "Record request / records out"),
            ],
            [
                ("4.1", "Pre-register Visitor"),
                ("4.2", "Check In / Out Visitor"),
                ("4.3", "Assign Temporary RFID"),
                ("4.4", "Provide Visitor Records"),
            ],
            [
                ("D4", "Visitors", "Visitor record and temporary RFID"),
            ],
            "Temporary RFID is stored with the visitor record in D4.",
        ),
        "image23.png": level1(
            "fig14_parking_dfd.png",
            "5.0",
            "Monitor Parking",
            [
                ("Admin", "Zone setup / parking info"),
                ("AI Camera", "Detections in"),
                ("Guard", "Plate correction / status"),
                ("Student/Staff", "Availability request"),
            ],
            [
                ("5.1", "Configure Parking Zones"),
                ("5.2", "Detect Slot Occupancy"),
                ("5.3", "Identify Plates and Violations"),
                ("5.4", "Provide Parking Availability"),
            ],
            [
                ("D7", "Parking", "Zones, slots, occupancy"),
                ("D5", "Violations", "Detected violation forwarded to 6.0"),
            ],
            "5.3 sends a detected violation to process 6.0.",
        ),
        "image24.png": level1(
            "fig15_violations_dfd.png",
            "6.0",
            "Manage Violations",
            [
                ("Guard", "Citation and evidence in"),
                ("Student/Staff", "Record request / records out"),
                ("Admin", "Type settings / records out"),
            ],
            [
                ("6.1", "Record Violation"),
                ("6.2", "Apply Strikes and Sanctions"),
                ("6.3", "Provide Violation Records"),
                ("6.4", "Administer Violations"),
            ],
            [
                ("D5", "Violations", "Citation records"),
                ("D1", "Users", "Strike and access status"),
                ("D6", "Notifications", "Alert passed to 7.0"),
            ],
            "6.2 updates D1 and sends the alert data to 7.0.",
        ),
        "image26.png": level1(
            "fig16_notifications_dfd.png",
            "7.0",
            "Manage Notifications",
            [
                ("Admin", "Campus notice in"),
                ("Processes 2.0–6.0", "Notification triggers"),
                ("Guard", "Read status / alerts"),
                ("Student/Staff", "Read status / notices"),
            ],
            [
                ("7.1", "Publish Campus Notices"),
                ("7.2", "Generate Notifications"),
                ("7.3", "Deliver User Notifications"),
            ],
            [("D6", "Notifications", "Stored notices and alerts")],
            "7.2 is fed by registration, gate, visitor, parking, and violation processes.",
        ),
        "image27.png": fig_context(),
        "image28.png": fig_deployment(),
        "image29.png": fig_flowchart(),
    }
    return paths


REPLACEMENTS = [
    (
        "with the Entry Gate controlling the servo-operated boom barrier. The Sensing Layer includes three IP cameras located at ACAD 1 Building, Duran Hall, and the Administration Building.",
        "with the Entry Gate driving a 12 V linear actuator through a BTS7960 motor driver. The Exit Gate has a reader only, because both gates share that boom. The Sensing Layer includes three Dahua IP cameras: CAM-1 at Duran Front, and CAM-2 and CAM-3 at Acad 1 Front.",
    ),
    (
        "It shows interfacing of RFID reader, IP camera, server, servo motor and ESP32 microcontroller for automatic gate access and parking space monitoring.",
        "It shows the interfacing of the RFID readers, IP cameras, server, 12 V linear actuator, and ESP32 microcontrollers for automatic gate access and parking monitoring.",
    ),
    (
        "After the access is approved, the respective command is sent to the entry gate to control the servo motor and the working of the gate barrier.",
        "After access is approved, the command is sent to the entry gate. The BTS7960 driver then extends or retracts the linear actuator and moves the boom.",
    ),
    (
        "illustrating the connections between the ESP32 microcontrollers, RC522 RFID readers, servo motor, IP cameras, and server.",
        "illustrating the connections between the ESP32 microcontrollers, RC522 RFID readers, BTS7960 driver, 12 V linear actuator, IP cameras, and server.",
    ),
    (
        "The Entry Gate also controls the servo-operated boom barrier. Additionally, three RTSP IP cameras provide video feeds for YOLOv9c vehicle detection and EasyOCR license plate recognition to support parking monitoring.",
        "The Entry Gate drives the shared boom through a BTS7960 driver: GPIO 33 (RPWM) extends the arm and GPIO 32 (LPWM) retracts it. GPIO 5 is the RC522 chip-select pin, not the motor signal. A normally closed stop contact breaks the 12 V path to the driver. The Exit Gate has no actuator. Three Dahua RTSP cameras, one at Duran Front and two at Acad 1 Front, provide video for YOLOv9 vehicle detection and EasyOCR plate recognition.",
    ),
    (
        "Visitors.Transaction (3.3) stores entry and exit records in D3 – Gate Logs and updates visitor status in D4 – Visitors. Manage RFID Tags (3.4) handles RFID assignments",
        "Visitors. Control Gate and Record Transaction (3.2) stores entry and exit records in D3 – Gate Logs and updates visitor status in D4 – Visitors. Manage RFID Tags (3.3) handles RFID assignments",
    ),
    (
        "The AI Parking Service identifies vehicles, refreshes parking occupancy data and delivers observations on vehicle plates to facilitate parking monitoring activities. In general, the UML Use Case Diagram",
        "The AI Parking Service identifies vehicles, refreshes parking occupancy data and delivers observations on vehicle plates to facilitate parking monitoring activities. The Vice President for Administration and Finance (VPAF) reviews a third-strike endorsement and approves or rejects revocation of parking privileges. In general, the UML Use Case Diagram",
    ),
    (
        "Visitors also have the option to pre-register by submitting their personal and vehicle information to receive the information necessary for temporary campus access.",
        "Visitors also have the option to pre-register by submitting their personal and vehicle information to receive the information necessary for temporary campus access. The ESP32 gate submits each RFID scan and receives the access decision. The AI parking cameras submit occupancy and plate observations.",
    ),
    (
        "The Data Store Layer is the set of databases to store and manage the information that is created and processed by the system. These are Users Database, Vehicles Database, Gate Logs Database, Visitors Database, Violations Database, Parking Database, Notifications Database, and Settings Database. Each database stores data on the system component it belongs to. The Users Database is where user account information is stored, while the Vehicles Database is where registered vehicle records are stored. The Gate Logs Database contains logs of vehicles entering and exiting the Violations Database contains recorded violations. The Visitors Database contains data about the visitors and the Parking Database contains data about parking. The Notifications Database contains notification logs, and the Settings Database stores system settings. Such an organization helps orderly storage, retrieval and update of data throughout the system.",
        "The data store is one MongoDB Atlas database. Separate collections hold users, vehicles, gate logs, visitors, violations, parking, notifications, and settings. The users collection stores account information, and the vehicle collections store registered vehicles. Gate logs record entry and exit. Visitor, violation, parking, notification, and settings collections store the records of those functions. Using one database keeps retrieval and updates in a single store.",
    ),
    (
        "As depicted in the diagram, the deployment architecture of the Integrated Smart Campus Vehicle Management System (ISCVMS) consists of three main layers: the User Device Layer, Application Server Layer, and Data Store Layer.",
        "As depicted in the diagram, the deployment architecture of the Integrated Smart Campus Vehicle Management System (ISCVMS) consists of user devices, edge hardware, the server PC, and one MongoDB store.",
    ),
    (
        "The hardware consisted of ESP32 microcontrollers, RC522 RFID readers at 13.56 MHz, RFID cards that matched the readers, a servo-controlled gate barrier, IP cameras, and network hardware.",
        "The hardware consisted of ESP32 microcontrollers, RC522 RFID readers at 13.56 MHz, RFID cards that matched the readers, a 12 V linear actuator and BTS7960 driver on the shared boom, Dahua IP cameras at Duran Front and Acad 1 Front, and network hardware.",
    ),
    ("Servo Motor", "12 V linear actuator (BTS7960)"),
]


# replace_text — a function in this file, not a class method.
# Replace text.

def replace_text(root):
    changed = 0
    for paragraph in root.iter(f"{{{W_NS}}}p"):
        nodes = list(paragraph.iter(f"{{{W_NS}}}t"))
        if not nodes:
            continue
        joined = "".join(node.text or "" for node in nodes)
        updated = joined
        for old, new in REPLACEMENTS:
            if old in updated:
                updated = updated.replace(old, new)
                changed += 1
        if updated == joined:
            continue
        nodes[0].text = updated
        for node in nodes[1:]:
            node.text = ""
    return changed


# replace_images — a function in this file, not a class method.
# Replace images.

def replace_images(docx_path: Path, images: dict[str, Path]):
    tmp = docx_path.with_suffix(".tmp.docx")
    with zipfile.ZipFile(docx_path, "r") as zin, zipfile.ZipFile(tmp, "w") as zout:
        for item in zin.infolist():
            data = zin.read(item.filename)
            name = Path(item.filename).name
            if item.filename.startswith("word/media/") and name in images and name != "_by_rid":
                data = images[name].read_bytes()
            if item.filename == "word/document.xml":
                root = etree.fromstring(data)
                count = replace_text(root)
                resize_drawings(root, images)
                data = etree.tostring(root, xml_declaration=True, encoding="UTF-8", standalone=True)
                print("text replacements", count)
            zout.writestr(item, data)
    tmp.replace(docx_path)


# resize_drawings — a function in this file, not a class method.
# Resize drawings.

def resize_drawings(root, images):
    by_rid = images.get("_by_rid", {})
    sizes = {
        name: Image.open(path).size
        for name, path in images.items()
        if name != "_by_rid"
    }
    max_cx = int(6.4 * 914400)
    for blip in root.iter(f"{{{A_NS}}}blip"):
        rid = blip.get(f"{{{R_NS}}}embed")
        if rid not in by_rid:
            continue
        width, height = sizes[by_rid[rid]]
        inline = blip
        while inline is not None and not inline.tag.endswith("inline") and not inline.tag.endswith("anchor"):
            inline = inline.getparent()
        if inline is None:
            continue
        cx = max_cx
        cy = int(cx * height / width)
        max_cy = int(8.6 * 914400)
        if cy > max_cy:
            cy = max_cy
            cx = int(cy * width / height)
        for ext in inline.iter():
            if ext.tag.endswith("extent") or ext.tag.endswith("ext"):
                if ext.get("cx") and ext.get("cy"):
                    ext.set("cx", str(cx))
                    ext.set("cy", str(cy))


# load_rid_map — a function in this file, not a class method.
# Load rid map.

def load_rid_map(docx_path: Path):
    with zipfile.ZipFile(docx_path) as z:
        rels = etree.fromstring(z.read("word/_rels/document.xml.rels"))
    out = {}
    for rel in rels:
        target = rel.get("Target", "")
        name = Path(target).name
        out[rel.get("Id")] = name
    return out


# main — a function in this file, not a class method.
# Starts the program. Follow the lines below from top to bottom.

def main():
    images = build_all()
    if OUT.exists():
        OUT.unlink()
    shutil.copyfile(SRC, OUT)
    rid_to_name = load_rid_map(OUT)
    by_rid = {rid: name for rid, name in rid_to_name.items() if name in images}
    images["_by_rid"] = by_rid
    replace_images(OUT, images)
    print("wrote", OUT)


if __name__ == "__main__":
    main()
