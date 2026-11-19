# FILE MAP — where this file lives and which classes it connects to
# Location : scripts/build_revision_pack.py
# Type: script outside the website (run in a terminal, not in the browser).
# The web app lives in app/ and routes/. Camera and RFID hardware live in hardware/.
"""Build a Word file that holds only the ISCVMS figures and sentences to revise."""

from pathlib import Path

from docx import Document
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.shared import Inches, Pt, RGBColor
from docx.oxml.ns import qn

DIAG = Path(__file__).resolve().parent.parent / "docs" / "diagrams" / "manuscript"
OUT = Path(r"c:\Users\LIZZIE\Downloads\ISCVMS - Diagrams to Revise.docx")
NAVY = RGBColor(15, 45, 90)


# set_run_font — a function in this file, not a class method.
# Set run font.

def set_run_font(run, size=12, bold=False, color=None):
    run.font.name = "Times New Roman"
    run._element.rPr.rFonts.set(qn("w:eastAsia"), "Times New Roman")
    run.font.size = Pt(size)
    run.bold = bold
    if color is not None:
        run.font.color.rgb = color


# add_heading_text — a function in this file, not a class method.
# Add heading text.

def add_heading_text(doc, text, size=16):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(16)
    p.paragraph_format.space_after = Pt(6)
    run = p.add_run(text)
    set_run_font(run, size, True, NAVY)
    return p


# add_body — a function in this file, not a class method.
# Add body.

def add_body(doc, text):
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.JUSTIFY
    p.paragraph_format.space_after = Pt(8)
    p.paragraph_format.line_spacing = 1.15
    run = p.add_run(text)
    set_run_font(run, 12)
    return p


# add_label — a function in this file, not a class method.
# Add label.

def add_label(doc, text):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(8)
    p.paragraph_format.space_after = Pt(2)
    run = p.add_run(text)
    set_run_font(run, 12, True, NAVY)
    return p


# add_caption — a function in this file, not a class method.
# Add caption.

def add_caption(doc, text):
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before = Pt(2)
    p.paragraph_format.space_after = Pt(10)
    run = p.add_run(text)
    set_run_font(run, 11, True)
    return p


# add_figure — a function in this file, not a class method.
# Add figure.

def add_figure(doc, filename, caption, width=6.3):
    path = DIAG / filename
    p = doc.add_paragraph()
    p.alignment = WD_ALIGN_PARAGRAPH.CENTER
    p.paragraph_format.space_before = Pt(6)
    run = p.add_run()
    run.add_picture(str(path), width=Inches(width))
    add_caption(doc, caption)


# build — a function in this file, not a class method.
# Build.

def build():
    doc = Document()
    section = doc.sections[0]
    section.top_margin = Inches(0.8)
    section.bottom_margin = Inches(0.8)
    section.left_margin = Inches(0.8)
    section.right_margin = Inches(0.8)
    normal = doc.styles["Normal"]
    normal.font.name = "Times New Roman"
    normal.font.size = Pt(12)

    title = doc.add_paragraph()
    title.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = title.add_run("ISCVMS\nDiagrams and passages to revise")
    set_run_font(run, 18, True, NAVY)

    sub = doc.add_paragraph()
    sub.alignment = WD_ALIGN_PARAGRAPH.CENTER
    run = sub.add_run("Chapters 3 and 4  ·  for New Manu.docx")
    set_run_font(run, 12, False, NAVY)

    add_body(
        doc,
        "Use this file as the revision pack. Each item below is one picture or one sentence to replace in the manuscript. "
        "The screen captures (Figures 21 to 66), the database diagram (Figure 6), and the data-flow diagrams for users, vehicle registration, RFID gate access, and reports (Figures 10, 11, 12, and 17) already match the system and can stay.",
    )

    add_heading_text(doc, "What to replace", 14)
    rows = [
        ("Figure 1", "Chapter 3", "Replace the Agile picture."),
        ("Figure 2", "Chapter 3", "Replace the architecture picture. It still says MySQL."),
        ("Figure 3", "Chapter 3", "Replace the pie chart so the slices match the five modules."),
        ("Figure 4", "Chapter 4", "Replace the system architecture picture."),
        ("Figure 5", "Chapter 4", "Replace the hardware picture and the paragraph under it."),
        ("Figure 7", "Chapter 4", "Replace the use case picture and add the VPAF sentence."),
        ("Figure 8", "Chapter 4", "Replace the circuit picture and the servo sentences."),
        ("Figure 9", "Chapter 4", "Replace the Level 0 data-flow picture."),
        ("Figure 13", "Chapter 4", "Replace the visitor data-flow picture."),
        ("Figure 14", "Chapter 4", "Replace the parking data-flow picture."),
        ("Figure 15", "Chapter 4", "Replace the violation data-flow picture."),
        ("Figure 16", "Chapter 4", "Replace the notification data-flow picture."),
        ("Figure 18", "Chapter 4", "Replace the context picture and add the hardware sentence."),
        ("Figure 19", "Chapter 4", "Replace the deployment picture and the database paragraph."),
        ("Figure 20", "Chapter 4", "Replace the system flowchart."),
        ("Table 8", "Chapter 3", "Change Gate Control from Servo Motor to the linear actuator."),
        ("Chapter 5", "Summary", "Change the servo sentence in the hardware summary."),
        ("Figure 12 text", "Chapter 4", "Renumber processes 3.3 and 3.4 so they match the diagram."),
    ]
    table = doc.add_table(rows=1, cols=3)
    table.style = "Table Grid"
    hdr = table.rows[0].cells
    for cell, text in zip(hdr, ("Item", "Where", "What to do")):
        cell.text = ""
        p = cell.paragraphs[0]
        run = p.add_run(text)
        set_run_font(run, 11, True, NAVY)
    for item, where, action in rows:
        cells = table.add_row().cells
        for cell, text in zip(cells, (item, where, action)):
            cell.text = ""
            run = cell.paragraphs[0].add_run(text)
            set_run_font(run, 11)

    # ----- Chapter 3 -----
    add_heading_text(doc, "Chapter 3")
    add_body(doc, "Replace the picture only for Figures 1, 2, and 3. The paragraphs under Figures 1 and 2 can stay. Figure 3 already names these five modules.")

    add_label(doc, "Figure 1. Agile Development Methodology")
    add_body(doc, "Delete the old wheel and insert this picture. The six phases match the Plan, Design, Develop, Test, Deploy, and Review discussion in Section 3.2.1.")
    add_figure(doc, "fig01_agile.png", "Figure 1. Agile Development Methodology")

    add_label(doc, "Figure 2. System Architecture")
    add_body(doc, "Delete the picture that says MySQL/MariaDB and insert this one. The client layer, Laravel application, and MongoDB database match the paragraph already written under Figure 2.")
    add_figure(doc, "fig02_architecture.png", "Figure 2. System Architecture")

    add_label(doc, "Figure 3. Pie Chart of System Components")
    add_body(
        doc,
        "Delete the old pie chart. Its slices (Vehicle Identification, Object Detection, Administrative Dashboard, Data Reporting, and System Configuration) do not match the paragraph. "
        "Insert this chart. The two largest shares are RFID Gate Access and AI-Powered Parking Monitoring, as that paragraph already says. "
        "These percentages follow that written ranking. They are not a measured count of program code or survey answers.",
    )
    add_figure(doc, "fig03_pie.png", "Figure 3. Pie Chart of System Components")

    add_label(doc, "Table 8. Hardware Development Stack")
    add_body(doc, "In the Gate Control row, replace the technology cell.")
    add_body(doc, "Old: Servo Motor")
    add_body(doc, "New: 12 V linear actuator (BTS7960)")

    # ----- Chapter 4 pictures and text -----
    add_heading_text(doc, "Chapter 4")

    add_label(doc, "Figure 4. System Architecture of the ISCVMS")
    add_body(doc, "Replace the picture. The old drawing placed the web layer between the application and the database. This drawing keeps the portals on top, Laravel in the middle, MongoDB underneath, and the gates and cameras at the side.")
    add_figure(doc, "fig04_architecture.png", "Figure 4. System Architecture of the ISCVMS")

    add_label(doc, "Figure 5. Hardware Architecture of the ISCVMS")
    add_body(doc, "Replace the picture, then replace this sentence in the paragraph under the figure.")
    add_figure(doc, "fig05_hardware.png", "Figure 5. Hardware Architecture of the ISCVMS", 6.4)
    add_label(doc, "Replace this sentence")
    add_body(
        doc,
        "Old: with the Entry Gate controlling the servo-operated boom barrier. The Sensing Layer includes three IP cameras located at ACAD 1 Building, Duran Hall, and the Administration Building.",
    )
    add_body(
        doc,
        "New: with the Entry Gate driving a 12 V linear actuator through a BTS7960 motor driver. The Exit Gate has a reader only, because both gates share that boom. The Sensing Layer includes three Dahua IP cameras: CAM-1 at Duran Front, and CAM-2 and CAM-3 at Acad 1 Front.",
    )

    add_label(doc, "Figure 7. UML Use Case Diagram of the ISCVMS")
    add_body(doc, "Replace the picture so VPAF is included. Then insert the new sentence after the sentence about the AI Parking Service.")
    add_figure(doc, "fig07_usecase.png", "Figure 7. UML Use Case Diagram of the ISCVMS", 6.2)
    add_label(doc, "Add this sentence")
    add_body(
        doc,
        "The Vice President for Administration and Finance (VPAF) reviews a third-strike endorsement and approves or rejects revocation of parking privileges.",
    )

    add_label(doc, "Figure 8. Circuit Diagram of the ISCVMS")
    add_body(doc, "Replace the picture. The old circuit used a servo and treated GPIO 5 as the motor signal. GPIO 5 is the RC522 select pin. The boom uses GPIO 33 and GPIO 32.")
    add_figure(doc, "fig08_circuit.png", "Figure 8. Circuit Diagram of the ISCVMS", 6.4)
    add_label(doc, "Replace these sentences")
    add_body(doc, "Old: It shows interfacing of RFID reader, IP camera, server, servo motor and ESP32 microcontroller for automatic gate access and parking space monitoring.")
    add_body(doc, "New: It shows the interfacing of the RFID readers, IP cameras, server, 12 V linear actuator, and ESP32 microcontrollers for automatic gate access and parking monitoring.")
    add_body(doc, "Old: After the access is approved, the respective command is sent to the entry gate to control the servo motor and the working of the gate barrier.")
    add_body(doc, "New: After access is approved, the command is sent to the entry gate. The BTS7960 driver then extends or retracts the linear actuator and moves the boom.")
    add_body(doc, "Old: illustrating the connections between the ESP32 microcontrollers, RC522 RFID readers, servo motor, IP cameras, and server.")
    add_body(doc, "New: illustrating the connections between the ESP32 microcontrollers, RC522 RFID readers, BTS7960 driver, 12 V linear actuator, IP cameras, and server.")
    add_body(doc, "Old: The Entry Gate also controls the servo-operated boom barrier. Additionally, three RTSP IP cameras provide video feeds for YOLOv9c vehicle detection and EasyOCR license plate recognition to support parking monitoring.")
    add_body(
        doc,
        "New: The Entry Gate drives the shared boom through a BTS7960 driver: GPIO 33 (RPWM) extends the arm and GPIO 32 (LPWM) retracts it. GPIO 5 is the RC522 chip-select pin, not the motor signal. A normally closed stop contact breaks the 12 V path to the driver. The Exit Gate has no actuator. Three Dahua RTSP cameras, one at Duran Front and two at Acad 1 Front, provide video for YOLOv9 vehicle detection and EasyOCR plate recognition.",
    )

    add_label(doc, "Figure 9. Data Flow Diagram (Level 0)")
    add_body(doc, "Replace the picture. The processes and data stores are the same ones already named in the paragraph. Repeated boxes are the same entity or the same store, drawn again so the lines stay readable.")
    add_figure(doc, "fig09_dfd_level0.png", "Figure 9. Data Flow Diagram (Level 0)", 6.4)

    add_label(doc, "Figure 12 text only — RFID Gate Access")
    add_body(doc, "Keep the existing Figure 12 picture. Fix the process numbers in the paragraph so they match that picture: 3.1 Validate RFID Scan, 3.2 Control Gate and Record Transaction, and 3.3 Manage RFID Tags.")
    add_body(doc, "Old: Transaction (3.3) stores entry and exit records in D3 – Gate Logs and updates visitor status in D4 – Visitors. Manage RFID Tags (3.4) handles RFID assignments")
    add_body(doc, "New: Control Gate and Record Transaction (3.2) stores entry and exit records in D3 – Gate Logs and updates visitor status in D4 – Visitors. Manage RFID Tags (3.3) handles RFID assignments")

    add_label(doc, "Figure 13. Data Flow Diagram (Level 1) – 4.0 Manage Visitors")
    add_body(doc, "Replace the picture so it shows 4.1, 4.2, 4.3, and 4.4, which is how the paragraph numbers them. Temporary RFID stays in D4 Visitors.")
    add_figure(doc, "fig13_visitors_dfd.png", "Figure 13. Data Flow Diagram (Level 1) – 4.0 Manage Visitors", 6.3)

    add_label(doc, "Figure 14. Data Flow Diagram (Level 1) – 5.0 Monitor Parking")
    add_body(doc, "Replace the picture so it shows 5.1 Configure Parking Zones, 5.2 Detect Slot Occupancy, 5.3 Identify Plates and Violations, and 5.4 Provide Parking Availability.")
    add_figure(doc, "fig14_parking_dfd.png", "Figure 14. Data Flow Diagram (Level 1) – 5.0 Monitor Parking", 6.3)

    add_label(doc, "Figure 15. Data Flow Diagram (Level 1) – 6.0 Manage Violation")
    add_body(doc, "Replace the picture so it shows 6.1 Record Violation, 6.2 Apply Strikes and Sanctions, 6.3 Provide Violation Records, and 6.4 Administer Violations.")
    add_figure(doc, "fig15_violations_dfd.png", "Figure 15. Data Flow Diagram (Level 1) – 6.0 Manage Violation", 6.3)

    add_label(doc, "Figure 16. Data Flow Diagram (Level 1) – 7.0 Manage Notification")
    add_body(doc, "Replace the picture so it shows 7.1 Publish Campus Notices, 7.2 Generate Notifications, and 7.3 Deliver User Notifications.")
    add_figure(doc, "fig16_notifications_dfd.png", "Figure 16. Data Flow Diagram (Level 1) – 7.0 Manage Notification", 6.3)

    add_label(doc, "Figure 18. Context Diagram of the ISCVMS")
    add_body(doc, "Replace the picture so the ESP32 gate and the AI cameras are included. Add the new sentence after the sentence about visitor pre-registration.")
    add_figure(doc, "fig18_context.png", "Figure 18. Context Diagram of the ISCVMS", 6.2)
    add_label(doc, "Add this sentence")
    add_body(doc, "The ESP32 gate submits each RFID scan and receives the access decision. The AI parking cameras submit occupancy and plate observations.")

    add_label(doc, "Figure 19. Deployment Diagram of the ISCVMS")
    add_body(doc, "Replace the picture. The system uses one MongoDB database, not eight separate databases. Then replace the two passages below.")
    add_figure(doc, "fig19_deployment.png", "Figure 19. Deployment Diagram of the ISCVMS", 6.3)
    add_label(doc, "Replace the opening sentence")
    add_body(doc, "Old: As depicted in the diagram, the deployment architecture of the Integrated Smart Campus Vehicle Management System (ISCVMS) consists of three main layers: the User Device Layer, Application Server Layer, and Data Store Layer.")
    add_body(doc, "New: As depicted in the diagram, the deployment architecture of the Integrated Smart Campus Vehicle Management System (ISCVMS) consists of user devices, edge hardware, the server PC, and one MongoDB store.")
    add_label(doc, "Replace the data-store paragraph")
    add_body(
        doc,
        "New: The data store is one MongoDB Atlas database. Separate collections hold users, vehicles, gate logs, visitors, violations, parking, notifications, and settings. The users collection stores account information, and the vehicle collections store registered vehicles. Gate logs record entry and exit. Visitor, violation, parking, notification, and settings collections store the records of those functions. Using one database keeps retrieval and updates in a single store.",
    )

    add_label(doc, "Figure 20. System Flowchart of the ISCVMS")
    add_body(doc, "Replace the picture. Portal login and the gate decision are separate paths. A denied tap is logged and the boom stays down. A violation is recorded only when a guard or the parking monitor files one.")
    add_figure(doc, "fig20_flowchart.png", "Figure 20. System Flowchart of the ISCVMS", 6.3)

    add_heading_text(doc, "Chapter 5")
    add_label(doc, "Hardware summary sentence")
    add_body(doc, "Old: a servo-controlled gate barrier, IP cameras, and network hardware.")
    add_body(doc, "New: a 12 V linear actuator and BTS7960 driver on the shared boom, Dahua IP cameras at Duran Front and Acad 1 Front, and network hardware.")

    add_heading_text(doc, "Leave these as they are")
    add_body(
        doc,
        "Figures 6, 10, 11, 12, and 17, and the screen captures in Figures 21 to 72, do not need a new diagram. "
        "The MySQL sentences in Chapter 2 describe other studies, so those citations stay.",
    )

    doc.save(OUT)
    print(OUT)


if __name__ == "__main__":
    build()
