# ISCVMS User Guide

Integrated Smart Campus Vehicle Management System (ISCVMS) is the Camarines Sur Polytechnic Colleges gate and parking system. A registered driver taps an RFID card at the gate. The website records the trip, and the entry boom opens. Guards watch the gate and the parking cameras. Administrators approve accounts and assign cards.

Open the website at **https://iscvms.com**. On the campus operations computer, the same site may be open at **http://127.0.0.1:8001**.

Sign in with the email and password from registration, or with a school Google account (`@my.cspc.edu.ph`) after the account already exists. Google sign-in does not create a new account.

---

## 1. Students and staff

### Create an account

1. Open **Register**.
2. Enter your school email, name, ID number, and password.
3. Photograph or upload your campus ID. You can also upload your driver’s license and the vehicle’s OR/CR.
4. Enter the plate number of the vehicle you will bring on campus.
5. Submit the form and open the verification email. Click the link in that email.
6. Wait for an administrator to approve the registration. You can sign in after approval. Until then the dashboard tells you the account is still pending.

If a document is rejected, open **Fix registration**, replace the file, and submit it again.

### After you are approved

| Page | What it is for |
|------|----------------|
| Dashboard | Account status and shortcuts |
| Entry and exit | Your own gate history |
| Parking | Where campus parking stands |
| Violations | Any parking or access violation on your account |
| Overnight parking | A request to leave a vehicle overnight, and the proof the guard asked for |
| Notifications | Approval, denial, and gate messages |
| Campus policy | The rules you agreed to |
| Profile | Your name, password, and contact details |

### Get an RFID card

A card does not work until an administrator assigns it to your account.

1. Bring the card to the gate office.
2. The administrator opens **RFID Assignment**, reads the card, and saves it on your user record.
3. Keep that card with you. One card belongs to one person. Do not lend it. A tap is recorded under your name and your plate.

### Enter campus

1. Drive up to the **Entry** lane. The reader is the small panel at the boom.
2. Hold the card about 1 cm above the reader for about one second. Do not wave it past.
3. A granted tap opens the boom. Wait until the arm is fully up, then drive through.
4. The arm stays up for about 10 seconds, then it closes on its own. Do not stop under it.

The website records the entry. Your **Entry and exit** page shows the time.

### Leave campus

1. Use the **Exit** lane and the exit reader. Do not tap the exit reader with a card that has not entered.
2. A granted exit tap opens the **same** boom at the entry gate. The arm stays up for about 15 seconds, then it closes.
3. The website records the exit. The card can be used to enter again after that.

### When a tap is refused

The boom stays down. The gate screen and the guard’s monitor show the reason.

| Message | What to do |
|---------|------------|
| Card not registered | Ask an administrator to assign the card to your account. |
| Already inside | You are still marked inside. Tap the **exit** reader, not the entry reader. |
| Already outside | Tap the **entry** reader first. Exit is refused until there is an entry. |
| Account not approved | Wait for the administrator, or open your dashboard and finish any document they sent back. |
| No beep and no record | Hold the card closer and flatter. If it still does nothing, tell the guard. The reader or the network may be down. |

A second tap of the same card within about one second is ignored. Lift the card off the reader, then tap again.

---

## 2. Visitors

### Before you arrive

1. Open **Visitor pre-registration** on the website.
2. Enter the visitor’s name, the plate number, who they are visiting, and the date.
3. Keep the confirmation. The guard can see the pre-registration when you arrive.

A pre-registration is not a campus ID. The guard still checks you at the gate.

### At the gate

1. Stop at the guard.
2. The guard opens **Register visitor**, checks your pre-registration or types a walk-in visit, and may hand you a temporary RFID card.
3. Tap that card on the entry reader. The boom opens the same way it does for a student.
4. When you leave, tap the same card on the exit reader, then return the card to the guard. The guard marks the visit exited and returns the card to the spare pile.

A visitor card that was not returned can be refused on the next visit until the guard clears it.

### Deliveries

1. Open **Delivery** on the website before the vehicle arrives, or tell the guard at the lane.
2. The guard checks the delivery in.
3. On the way out, the guard uses **Delivery return** so the vehicle is not left marked inside.

---

## 3. At the boom

The boom is a linear actuator on the entry gate. The exit reader does not have its own arm. An allowed exit tap tells the entry gate to open.

### Normal cycle

1. Granted entry tap: the arm runs out for up to 30 seconds.
2. It stays open for about 10 seconds.
3. It runs back for up to 30 seconds.

An exit tap uses the same arm and a hold of about 15 seconds. Do not follow another vehicle through. Each vehicle needs its own granted tap.

### Stop button

The red cap on the stop button is the emergency stop.

- Cap **up**: the arm is allowed to move.
- Cap **pressed**: motor power is cut and the arm stops.
- Cap released: the arm continues the move it had started.

Press the cap if a person or a vehicle is in the path of the arm. Hold it until the path is clear, then let it up. Do not hold the cap down during an ordinary tap. The arm will not travel while the cap is pressed.

Only a guard or a technician should open the button housing. The green screws on that switch are the signal to the controller. The red screws carry the actuator’s 12 V. Do not move those wires.

### What the guard sees

On **Live Gate Monitor** a granted tap shows the person’s name, ID number, plate, and direction (Entry or Exit). A denied tap shows the reason and does not open the boom. The monitor also shows whether the entry and exit controllers are online.

If the monitor says the entry controller is offline, taps may still be read at the reader but the boom will not open. Check that the entry board has power and that the operations computer is on.

---

## 4. Guards

Sign in with the guard account. The home page is the guard dashboard.

### Start of shift

1. Sign in.
2. Open **Live Gate Monitor**. Confirm the entry controller is online.
3. Open **AI Parking Monitor** if the cameras are in use. A camera tile marked offline means that camera is not streaming. The gate can still work.
4. Check **Active visitors** for anyone still marked inside from the previous shift.

### During the shift

| Task | Where |
|------|--------|
| Watch taps and open the boom manually if the procedure allows | Live Gate Monitor |
| Look up a student or staff member | User Monitor |
| Register a walk-in visitor and assign a temporary card | Register visitor |
| See who is still on campus | Active visitors |
| Mark a visitor out and take the card back | Active visitors |
| Search a plate | Plate Lookup |
| Correct a plate the camera misread | AI Parking Monitor, Add/Edit plate |
| Review a refused tap or a past trip | Access logs |
| Record a violation | Violations |
| Check a vehicle left overnight | Overnight check |
| Record a stalled vehicle | Stalled vehicles |
| Save or play a camera clip | Clips |

### Manual open

On **Live Gate Monitor**, **Open** raises the entry boom without a card. Use it when a guard has already identified the driver and the reader or the card has failed. Each manual open is recorded. Do not leave the boom open.

### A tap that does not match the driver

1. Open **User Monitor** or **Plate Lookup**.
2. Compare the name and plate on the screen with the vehicle in the lane.
3. If the card belongs to someone else, refuse entry and tell an administrator. Do not assign that card to a second person at the lane.

### End of shift

1. Confirm active visitors who are still inside are real, or mark the finished visits exited and collect their cards.
2. Sign out.

---

## 5. Administrators

Sign in with an administrator account.

| Task | Where |
|------|--------|
| Approve or decline a registration | Registrations |
| Send a user back to replace a document | Registrations, then the user opens Fix registration |
| Assign or change an RFID card | RFID Assignment |
| Look up a user and their documents | Users |
| See registered plates | Registered plates |
| Add a guard account | Guards |
| Review visitors | Visitors |
| Set parking areas and slot status | Parking |
| Open live cameras | Live cameras |
| Read violations, access logs, and reports | the matching menu item |
| Change campus rules and system settings | Settings |
| See whether the website, database, readers, and cameras are up | System Health |

### Approve a registration

1. Open **Registrations**.
2. Open the pending person and check the ID, license, OR/CR, and plate.
3. **Approve** to let them sign in and use the gate after a card is assigned.
4. **Decline** if the documents do not match. The user is notified.

Approving an account does not assign a card. Do both.

### Assign a card

1. Open **RFID Assignment**.
2. Tap the card on the enrollment reader, or type the card number shown on the gate monitor.
3. Attach it to the approved user and save.
4. Ask the user to tap the entry reader once while you watch **Live Gate Monitor**. The boom should open and the log should show their name.

### Revoke access

Open the user and remove the card, or revoke the approval. The next tap is denied. Take the physical card back when you can.

---

## 6. VPAF

VPAF accounts review 3rd-offense endorsements from the GSU.

1. Sign in and open **Endorsements** (or a case from the **Dashboard**).
2. Open the case to see the person’s details, **all previous violations**, and **photo evidence**.
3. **Approve** (revokes parking privileges) or **Reject** (citation stays; no revocation). A note is required.
4. Use **Decision History** to search past decisions, filter by date/status, **export CSV**, or **reopen** a case back to pending.
5. A daily digest notification is sent when cases are still waiting.

---

## 7. When something fails

| What you see | What it usually means | What to do |
|--------------|----------------------|------------|
| Reader does nothing | The card is too far, or the reader has no power | Hold the card 1 cm above the panel. If the guard’s monitor is also blank for this lane, call the technician. |
| Reader beeps or the monitor shows a name, but the arm does not move | The controller accepted the card. The actuator is not getting power, or the stop cap is pressed | Let the stop cap up. If it still does not move, do not keep tapping. Use the guard’s manual open only if the arm is known to be free, or direct traffic until the technician checks the driver. |
| Arm starts and stops halfway | The stop cap was pressed, or something is in the way | Clear the lane and release the cap. The arm continues. |
| “Already inside” on a person who has left | The exit tap was missed | Tap the exit reader once. If the vehicle is already gone, an administrator or guard can correct the log. |
| Guard monitor says the controller is offline | The entry or exit board lost Wi-Fi, or the website is down | Confirm the operations computer is on and https://iscvms.com loads. Restart is a technician task: unplug that board’s USB power for a few seconds and plug it back in. |
| Camera tile offline | That camera stream is down | The gate and RFID still work. Report the camera. Do not use a dead camera as proof of a violation. |
| User cannot sign in | Email not verified, or registration not approved | Open the verification email, or wait for **Registrations**. |

Students and visitors should not open the controller box, the motor driver, or the stop-button terminals. Those carry the actuator supply.

---

## 8. Everyday rules

- One card, one person, one registered plate.
- Tap, wait for the arm to finish rising, drive through, and let it close.
- Do not tailgate.
- Return visitor cards before leaving the gate.
- Press the stop cap only to keep the arm from hitting someone.
- Guards record what they see. Administrators change cards and approvals.
