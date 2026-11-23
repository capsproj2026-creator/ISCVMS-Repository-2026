# ISCVMS CCTV Admin Manual

This manual is for administrators who watch and check the campus cameras in ISCVMS. It is not a wiring diagram and it does not ask you to change camera passwords in the website.

The cameras are closed-circuit. Their pictures stay on the campus network and on the ISCVMS screens for administrators and guards. Students and visitors do not have a camera page.

Sign in at **https://iscvms.com** with an administrator account. On the operations computer, the same site may be open at **http://127.0.0.1:8001**.

---

## 1. What the cameras are for

ISCVMS uses the cameras for three jobs:

- **Live view.** A clean picture of the lane or lot, with no detection boxes drawn on it.
- **Parking watch.** A second view, used by guards, that draws boxes around vehicles and tries to read plates.
- **Incident clips.** A short saved recording a guard can keep, and an administrator can play later.

The boom and the RFID readers keep working when a camera is offline. A dead camera is not a reason to leave the gate open, and it is not proof of a violation.

The campus set has three cameras. The names on the screen come from the campus computer’s configuration. The usual names are:

| Camera ID | Usual name | Kind of camera |
|-----------|------------|----------------|
| CAM-AI-1 | ACAD 1 Building (Front) | Wired Dahua camera |
| CAM-AI-2 | Prototype 2 | Tapo camera |
| CAM-AI-3 | The third lot camera named in the campus configuration | Tapo camera |

Each camera is tied to one parking area. Opening that camera’s parking link shows the slots for that area.

---

## 2. What an administrator can do

| Task | Menu |
|------|------|
| Watch the clean live pictures | Live Cameras |
| See how many cameras are online | Live Cameras, the three counters at the top |
| Open the parking area for that camera | The parking link on the camera tile |
| Play a saved incident clip | Clips |
| See whether the camera service and each camera answer | System Health |
| Change slot status for the lot a camera watches | Parking |

An administrator does **not** type the camera password into ISCVMS. Passwords stay in the campus computer’s configuration file. A technician changes an address, a password, or which camera is enabled, then restarts the camera service.

Guards have two extra actions administrators do not use on these pages:

- **AI Parking Monitor**, the picture with detection boxes and plate text.
- **Save incident clip**, the button on a live tile.

Plate corrections are also a guard action. If a plate on the AI screen is wrong, ask the guard on duty to use **Add/Edit plate**. Administrators still see the corrected plate on the vehicle record after it is saved.

---

## 3. Before you rely on a picture

The pictures are produced on the **campus operations computer**, not inside the website by itself. That computer must be turned on, and the ISCVMS start window must still be open.

Check these before a shift that depends on video:

1. The operations computer is on and signed in.
2. The ISCVMS window that was started for the day is still running. Closing it stops the camera service even if the website is still up.
3. Each camera has power. A wired camera also needs its network cable seated. A Tapo camera needs the campus Wi-Fi.
4. You can open **System Health** and see the AI parking service online.

If you open Live Cameras from a phone or from a computer that is not the operations PC, the page still loads. The video reaches you through the website’s camera path. You do not connect to the camera’s own address, and you never need the camera password in the browser.

---

## 4. Live Cameras

Open **Live Cameras**. The page title is **Live Camera Feeds**. The subtitle says the feeds are clean CCTV, with no AI overlay. That is intentional. This page is for seeing the scene. The guard’s AI Parking Monitor is the page that draws boxes.

### The three counters

| Counter | Meaning |
|---------|---------|
| Total Cameras | How many cameras the system is set to show |
| Online | How many of those have a live picture right now |
| Offline | How many are enabled but have no picture |

A camera that was turned off in the campus configuration is not counted as a failure on this page. System Health lists it as **disabled**.

### The badge on each tile

| Badge | What to do |
|-------|------------|
| LIVE | The picture is moving. You can use this view. |
| CONNECTING | The page is still opening the stream. Wait. Do not refresh over and over. |
| RECONNECTING | The stream dropped. The page is trying again. Wait one minute. |
| OFFLINE | This camera has no picture. Follow section 7. Do not treat the tile as evidence. |

A tile can say LIVE on the operations computer and OFFLINE on another computer when the campus camera service is down. Trust **System Health** if the two screens disagree.

### What each tile shows

- The camera name and where it is mounted.
- The live picture, or the words **Camera Offline**.
- A link into the parking area that camera watches.

Use the parking link when a vehicle is in the picture and you need the slot list for that lot. Use **Users** or **Registered plates** when you need the owner. The live page does not assign RFID cards and it does not open the boom.

---

## 5. How this differs from the guard AI screen

| | Live Cameras | AI Parking Monitor |
|--|--------------|--------------------|
| Who uses it most | Administrator and guard | Guard |
| Picture | Clean | Boxes around vehicles, plate text when a plate is read |
| Plate correction | No | Yes, Add/Edit plate |
| Save a clip from the tile | No | The guard live page can save a clip |
| Gate boom | Not controlled here | Not controlled here |

**Parked** or **Scanning** on the AI screen means the system is still reading a plate. **Unregistered** means a plate was read and it is not in the campus vehicle list. **Unknown** means the owner lookup has not finished. Those words are not camera faults.

An amber **Server offline** banner on the AI screen means the website cannot be reached. The camera service on the campus PC may still be running. Check the website first, then System Health.

---

## 6. Clips

Open **Clips**.

The page lists saved incident clips, newest first. The counters are:

| Counter | Meaning |
|---------|---------|
| Total | Every saved clip |
| AI | Clips the parking service stored |
| Manual | Clips a guard saved from a live tile |

### Play a clip

1. Open **Clips**.
2. Find the row by time, camera, and location.
3. Choose **Play**.

The clip opens in the browser. It is a file ISCVMS already stored. It does not go back to the camera to re-record that moment. If the camera was offline when the event happened, there is no clip to play.

### Ask a guard to save one

Administrators review clips. Guards save them from the live tile with **Save incident clip**.

Tell the guard:

1. Open **Live Cameras** while the scene is still on screen.
2. On that camera’s tile, choose **Save incident clip**.
3. You will then see it under **Clips** as a manual clip.

Do not ask a guard to film with a phone if a clip can be saved from the tile. The saved clip stays on the system and keeps the camera name and time.

---

## 7. When a camera is offline

Work down this list. Stop when the picture returns.

1. Look at the tile badge. If it says CONNECTING or RECONNECTING, wait one minute and look again.
2. Open **System Health**. Read the AI parking service row and the row for that camera ID.
3. If System Health says the AI parking service is offline, the campus operations computer or its ISCVMS window has stopped. Turn the computer on if it is off, and start ISCVMS the way the technician left it. Do not start a second copy if one is already running.
4. If only one camera is offline, check that camera’s power. For the Dahua camera, check the network cable. For a Tapo camera, check that it is still on the campus Wi-Fi.
5. Look at the other two cameras. If all three fail together, the fault is the campus computer or the network, not one camera.
6. After power and the network are restored, wait for the badge to return to LIVE. The service reconnects on its own. You do not restart each camera from the website.
7. If the tile stays OFFLINE, leave it for the technician. Tell them the camera ID, the time you looked, and whether System Health said the service was online.

### What not to do

- Do not unplug a camera and plug it into a different port to “try it.”
- Do not share a camera password, a picture of the configuration file, or a link that contains a password.
- Do not publish the camera’s own network address on the internet. Staff watch video through ISCVMS.
- Do not write a violation from an OFFLINE tile or from a frozen frame. Use a LIVE picture or a saved clip, and have the guard confirm the vehicle.

---

## 8. System Health

Open **System Health** when Live Cameras and the real scene disagree, or at the start of a day when video matters.

Read these rows:

| Row | Healthy result | If it is not healthy |
|-----|----------------|----------------------|
| AI parking service | Online, and it reports the cameras it knows | The campus camera program is stopped. The website can still be up. RFID can still work. |
| Each camera | Online | That camera’s picture will be OFFLINE on Live Cameras. |
| A camera marked disabled | Disabled in configuration | It is turned off on purpose. It is not a broken camera until someone enables it. |

System Health does not aim the camera, change the zone lines, or store a clip. It only reports whether the service and the cameras answer.

---

## 9. Parking areas and the picture

Each camera watches one parking area. The area name is on the camera tile.

When a slot must be closed, reserved, or marked out of use:

1. Open **Parking**.
2. Open the area linked from that camera.
3. Set the slot status and save.

Changing a slot does not move the camera and does not redraw the zone lines on the AI picture. Zone lines are drawn once, on the campus computer, by a technician with the calibration tool. If cars are detected in the wrong place after a camera is bumped, tell the technician which camera ID moved. Do not try to drag boxes on the live page. That page does not edit zones.

---

## 10. A daily check

Do this once at the start of the day, and again if a guard reports a black tile.

1. Sign in as an administrator.
2. Open **Live Cameras**.
3. Confirm Total Cameras matches the number you expect, usually 3.
4. Confirm each tile you depend on is LIVE, not OFFLINE.
5. Open **System Health** and confirm the AI parking service is online.
6. Open **Clips** only if someone reported an incident. Play the clip and note the camera and time.
7. Sign out when you leave the office computer.

Write down any camera that stays OFFLINE: the camera ID, the clock time, and whether the other cameras were LIVE. That note is what the technician needs.

---

## 11. Privacy and who may watch

- Only administrators and guards use the camera pages.
- Do not leave Live Cameras open on a screen the public can see.
- Do not send a clip to a personal chat. If another office needs it, an administrator plays it from **Clips** while that person is authorized to see it, or the technician exports it through the system backup process.
- A clip and a live view can show people who are not the driver. Treat them as campus records.
- Students can see their own violations and the evidence attached to those violations. They cannot open Live Cameras.

---

## 12. What to hand a technician

You do not edit the camera program from the admin pages. Hand the technician this, and stop:

- Camera ID, such as CAM-AI-1.
- LIVE, CONNECTING, RECONNECTING, or OFFLINE.
- Whether System Health says the AI parking service is online.
- Whether the other cameras are LIVE.
- The time the picture failed, and whether a clip exists for that time.
- Anything that changed in the room: a moved camera, a power cut, a new Wi-Fi name.

The technician owns camera addresses, passwords, zone files, and restarting the campus service. After they finish, repeat the daily check in section 10 before you rely on the picture again.
