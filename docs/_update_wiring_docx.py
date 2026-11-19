from docx import Document

path = r"C:\Users\LIZZIE\AppData\Local\Temp\Entry-Gate-Wiring-copy.docx"
d = Document(path)


def set_para(paragraph, text):
    runs = [r for r in paragraph.runs if r.text]
    if not runs:
        paragraph.add_run(text)
        return
    runs[0].text = text
    for r in runs[1:]:
        r.text = ""


def set_cell(cell, text):
    runs = [r for r in cell.paragraphs[0].runs if r.text]
    if not runs:
        cell.paragraphs[0].add_run(text)
        return
    runs[0].text = text
    for r in runs[1:]:
        r.text = ""


for para in d.paragraphs:
    t = para.text
    if t.startswith("The red stop cap stays up"):
        set_para(
            para,
            "The red stop cap stays up. The green block is terminals 23 and 24. "
            "The fuse from the supply +V is on 23, and 24 goes to driver B+. "
            "That pair stays closed, so the driver has 12 V until someone presses the button. "
            "The red block is terminals 11 and 12. Those two screws are empty now, and they are wired in section 3.",
        )
    elif t.startswith("Use the red block"):
        set_para(
            para,
            "Use red terminals 11 and 12. That pair is open while the red cap is up and closes when the cap is pressed. "
            "Do not use green terminals 23 and 24 for this. 23 stays on the fuse and 24 stays on driver B+. "
            "Terminal 11 goes to D13. Terminal 12 goes to GND.",
        )
    elif t.startswith("Pressing the cap"):
        set_para(
            para,
            "Pressing the cap opens green terminals 23 and 24, so the motor loses 12 V, and it also joins "
            "red terminals 11 and 12, so D13 is connected to GND and the program stops both directions. "
            "Letting the cap up does not start the motor again. The next granted tap starts a new full open.",
        )

for table in d.tables:
    for row in table.rows:
        for cell in row.cells:
            if cell.text == "Red block, one screw":
                set_cell(cell, "Red terminal 11")
            elif cell.text == "Red block, other screw":
                set_cell(cell, "Red terminal 12")

d.save(path)
print("saved")
