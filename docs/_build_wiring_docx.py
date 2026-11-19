"""One-off builder for the entry-gate wiring sheet. Deleted after the docx is written."""
from docx import Document
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Cm, Pt, RGBColor

OUT = r"c:\Users\LIZZIE\OneDrive\Desktop\capstone-project2026-main\capstone-project2026-main\docs\Entry-Gate-Wiring.docx"


def shade(cell, hex_color):
    tc = cell._tc
    tcPr = tc.get_or_add_tcPr()
    shd = OxmlElement("w:shd")
    shd.set(qn("w:fill"), hex_color)
    shd.set(qn("w:val"), "clear")
    tcPr.append(shd)


def set_run(run, size=11, bold=False, color=None):
    run.font.name = "Calibri"
    run._element.rPr.rFonts.set(qn("w:eastAsia"), "Calibri")
    run.font.size = Pt(size)
    run.bold = bold
    if color:
        run.font.color.rgb = RGBColor(*color)


def add_para(doc, text, size=11, bold=False, space_after=6, space_before=0):
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(space_after)
    p.paragraph_format.space_before = Pt(space_before)
    p.paragraph_format.line_spacing = 1.08
    run = p.add_run(text)
    set_run(run, size=size, bold=bold)
    return p


def add_heading_text(doc, text):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(14)
    p.paragraph_format.space_after = Pt(4)
    run = p.add_run(text)
    set_run(run, size=16, bold=True, color=(0x1F, 0x4E, 0x79))
    return p


def prevent_row_split(row):
    tr = row._tr
    trPr = tr.get_or_add_trPr()
    cant = OxmlElement("w:cantSplit")
    trPr.append(cant)


def add_table(doc, headers, rows, widths):
    table = doc.add_table(rows=1 + len(rows), cols=len(headers))
    table.style = "Table Grid"
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = False

    for i, header in enumerate(headers):
        cell = table.rows[0].cells[i]
        cell.text = ""
        p = cell.paragraphs[0]
        p.paragraph_format.space_after = Pt(0)
        p.paragraph_format.space_before = Pt(0)
        run = p.add_run(header)
        set_run(run, size=10, bold=True, color=(255, 255, 255))
        shade(cell, "1F4E79")
    prevent_row_split(table.rows[0])

    for r, row_data in enumerate(rows):
        for c, value in enumerate(row_data):
            cell = table.rows[r + 1].cells[c]
            cell.text = ""
            p = cell.paragraphs[0]
            p.paragraph_format.space_after = Pt(0)
            p.paragraph_format.space_before = Pt(0)
            run = p.add_run(value)
            set_run(run, size=10, bold=(c == 0))
            if r % 2 == 1:
                shade(cell, "F3F6F9")
        prevent_row_split(table.rows[r + 1])

    for row in table.rows:
        for i, width in enumerate(widths):
            row.cells[i].width = width
    return table


def main():
    doc = Document()
    section = doc.sections[0]
    section.page_width = Cm(21.0)
    section.page_height = Cm(29.7)
    section.left_margin = Cm(1.5)
    section.right_margin = Cm(1.5)
    section.top_margin = Cm(1.4)
    section.bottom_margin = Cm(1.4)

    title = doc.add_paragraph()
    title.paragraph_format.space_after = Pt(2)
    run = title.add_run("Entry gate wiring")
    set_run(run, size=22, bold=True, color=(0x1F, 0x4E, 0x79))

    sub = doc.add_paragraph()
    sub.paragraph_format.space_after = Pt(8)
    run = sub.add_run("ESP32  ·  HW-039 motor driver  ·  RC522 reader  ·  12 V linear actuator")
    set_run(run, size=11, color=(0x5B, 0x67, 0x70))

    add_para(
        doc,
        "Unplug the wall cord and the USB cable before you touch a screw or a soldering iron. "
        "18 AWG stays on the power screws. 22 AWG is soldered at both ends. "
        "Tick the Done box after each connection.",
    )

    add_heading_text(doc, "1. Screw these. No solder.")
    add_para(
        doc,
        "The red stop cap stays up. Terminals 23 and 24 are the closed pair, so the driver has 12 V until someone presses the button.",
    )
    add_table(
        doc,
        ["Done", "From", "To", "Wire"],
        [
            ["☐", "Wall plug", "Supply L and N", "Power cord, already on"],
            ["☐", "Supply −V", "Driver B−", "18 AWG black"],
            ["☐", "Supply +V", "Fuse", "18 AWG red"],
            ["☐", "Fuse", "Stop terminal 23", "18 AWG red"],
            ["☐", "Stop terminal 24", "Driver B+", "18 AWG red"],
            ["☐", "Actuator red", "Driver M+", "Actuator lead"],
            ["☐", "Actuator black", "Driver M−", "Actuator lead"],
        ],
        [Cm(1.6), Cm(4.2), Cm(4.6), Cm(7.4)],
    )

    add_heading_text(doc, "2. Solder these. 22 AWG, both ends.")
    add_para(
        doc,
        "Do one row at a time. Wires 1 to 4 share one solder joint on the ESP32 3V3 pin. "
        "Wires 5 and 6 share one solder joint on the GND pin beside 3V3. "
        "That is 15 solder joints in all: the 3V3 joint, the GND joint, and both ends of wires 7 to 13.",
    )
    add_para(
        doc,
        "Driver label, left to right. Top row: VCC, R_IS, R_EN, RPWM. Bottom row: GND, L_IS, L_EN, LPWM.",
        bold=True,
    )
    add_table(
        doc,
        ["Done", "Wire", "Solder end A", "Solder end B"],
        [
            ["☐", "1", "Driver VCC", "ESP32 3V3, shared joint"],
            ["☐", "2", "Driver R_EN", "ESP32 3V3, same joint"],
            ["☐", "3", "Driver L_EN", "ESP32 3V3, same joint"],
            ["☐", "4", "RC522 3.3V", "ESP32 3V3, same joint"],
            ["☐", "5", "Driver GND", "ESP32 GND beside 3V3, shared joint"],
            ["☐", "6", "RC522 GND", "ESP32 GND beside 3V3, same joint"],
            ["☐", "7", "Driver RPWM", "ESP32 D33"],
            ["☐", "8", "Driver LPWM", "ESP32 D32"],
            ["☐", "9", "RC522 SDA", "ESP32 D5"],
            ["☐", "10", "RC522 SCK", "ESP32 D18"],
            ["☐", "11", "RC522 MOSI", "ESP32 D23"],
            ["☐", "12", "RC522 MISO", "ESP32 D19"],
            ["☐", "13", "RC522 RST", "ESP32 D22"],
        ],
        [Cm(1.6), Cm(1.8), Cm(6.4), Cm(8.0)],
    )

    add_heading_text(doc, "3. Where to find the ESP32 pins")
    add_para(
        doc,
        "3V3 is the corner pin beside the USB socket, on the edge printed 3V3, GND, D15, D5, D18, D19, D22, D23. "
        "Use the GND pin printed right beside 3V3.",
    )
    add_para(
        doc,
        "D33 and D32 are on the other edge. From the VIN pin beside the USB socket, count D25, then D33, then D32.",
    )
    add_para(
        doc,
        "Keep the seven RC522 wires about 20 cm long. The driver signal wires can be longer. "
        "Cover every bare joint with heat shrink or tape.",
    )

    add_heading_text(doc, "4. Leave empty. No wire.")
    add_para(doc, "Driver R_IS.  Driver L_IS.  RC522 IRQ.  ESP32 VIN.  Supply earth screw.")

    doc.save(OUT)
    print(OUT)


if __name__ == "__main__":
    main()
