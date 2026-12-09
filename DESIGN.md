# DESIGN.md — Design notes

## 1. What was discovered while writing the code (and was not in the analysis)

| #   | Discovery                                                                                                                                                          | What was done                                                                                                                                                 |
| --- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------- |
| 1   | **A permission alone cannot know who owns an appointment.** A patient with `appointments.cancel-own` could cancel another patient's appointment if he knew its id. | Added `AppointmentPolicy`. Every action has two layers: the permission middleware on the route, then `Gate::authorize` in the controller.                     |
| 2   | **`patients.view` is shared by reception and patients**, but a patient must see only himself.                                                                      | The scope is decided in code: a user who can book for any patient sees all patients; everyone else sees only his own row.                                     |
| 3   | **Deleting a doctor or a specialty with only old appointments fails** because the foreign keys restrict it. Silent history loss would be worse.                    | The record is deactivated (`is_active = false`) instead of deleted. Upcoming appointments block it completely (`HAS_UPCOMING_APPOINTMENTS`).                  |
| 4   | **A schedule change needs the list of conflicts**, not only an error.                                                                                              | `BusinessRuleException` got an optional `details` array, returned in the `errors` field of the response.                                                      |
| 5   | **A reception booking is a different case from a patient booking**: the patient is chosen, the status starts `confirmed`, the restriction does not apply.          | One `AppointmentBookingService`; the `patient_id` field exists only in the validation rules of users who may book for others, so a patient can never send it. |
| 6   | **The policy answer must not depend on whether a record exists.** Returning 404 before checking ownership would tell a stranger that a record exists.              | `MedicalRecordPolicy` receives the appointment, not the record. Authorization runs first; the 404 comes after.                                                |
| 7   | **Spatie registers its own `Gate::before`** that checks permission names.                                                                                          | Policy method names (`view`, `cancel`, `confirm`...) are never equal to a permission name, so the two systems do not interfere.                               |
| 8   | **Laravel's base controller has no `authorize()` helper** in current versions.                                                                                     | `Gate::authorize()` is used inside the controllers.                                                                                                           |
| 9   | **An empty schedule list is a valid request** (the doctor stops working), but the `required` rule rejects empty arrays.                                            | The rule is `present                                                                                                                                          | array`for the`schedules` field. |
| 10  | **The route `appointments/mine` is shadowed by `appointments/{appointment}`** if it is declared after it.                                                          | The fixed route is declared first.                                                                                                                            |
| 11  | **Sessions and cache tables are not needed** for an API, and the default `database` drivers caused errors.                                                         | `SESSION_DRIVER=array`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`.                                                                                          |
| 12  | **Two time zones would cause wrong results** (stored times, `now()`, Carbon, and the database each using its own).                                                 | One setting, `APP_TIMEZONE`, is the clinic time zone for everything.                                                                                          |
| 13  | **The development server handles one request at a time on Windows.**                                                                                               | The race condition cannot be reproduced there, so the safety is proven by design (lock + unique index) and explained, not only by a test.                     |

---

## 2. Two design decisions and why

### Decision 1 — Protect routes by permissions, then check ownership with policies (never by role names)

**What:** every route has its own permission (`permission:appointments.cancel-own|appointments.cancel-any`). The controller then calls a policy to check that the appointment really belongs to the user. Role names are not used in any authorization check. `Gate::before` and policy `before()` are not used to let the admin pass.

**Why:**

- The client wants to create roles (for example an accountant) and move permissions around from the API. If code checked `role === 'admin'`, every new role would need a code change.
- A scenario that proves it: the admin creates a role `accountant` with `patients.view` and `appointments.view-all`, assigns it to a staff member, and that person can use those two routes immediately, and nothing else. No deployment was needed.
- The admin must **not** read medical records. A "super admin bypasses everything" shortcut would break this. With explicit permissions, the admin simply does not have `medical-records.*`.
- Two layers protect the records: the route permission, and the policy that checks the doctor of the appointment (or the patient after completion). Even if someone gives `medical-records.view` to the wrong role by mistake, the policy still blocks that role.

### Decision 2 — Prevent double booking with a row lock plus a unique index on a generated column

**What:** booking runs inside a transaction that locks the doctor's row (`lockForUpdate`), then locks the patient's row, re-checks all rules, and inserts. The table has a stored generated column `active_start` that equals `starts_at` for active appointments and `NULL` for cancelled and no-show appointments, with `unique(doctor_id, active_start)` and `unique(patient_id, active_start)`.

**Why this and not the alternatives:**

| Alternative                                   | Problem                                                                                                                                                                      |
| --------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Check "is the slot free?" in PHP, then insert | Two requests can both pass the check before either inserts (a race). This is exactly the old system's bug.                                                                   |
| `unique(doctor_id, starts_at)`                | A cancelled appointment would block that time forever.                                                                                                                       |
| Lock the whole table                          | Correct but blocks every doctor for every booking.                                                                                                                           |
| Only the unique index                         | Safe, but it gives a database error that must be translated, and cannot express the overlap rule (an appointment starting at 11:15 overlapping one at 11:00 for 30 minutes). |

The lock serialises requests for the **same doctor only** and lets the application check overlaps with fresh data. The unique index is the last line of defence: if the check is ever bypassed, the database refuses the second row, and the code turns that error into the same `409` response. The `NULL` trick means a cancelled appointment releases its time at once, with no cleanup job.

The lock order is always doctor first, then patient. A fixed order prevents deadlocks.

---

## 3. Where the booking and time validation logic lives, and why

| Layer                                                                                                                                    | Responsibility                                                                        | Not allowed to                                               |
| ---------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------- | ------------------------------------------------------------ |
| **FormRequest**                                                                                                                          | Shape of the input: required fields, formats, existing ids                            | Know anything about doctors' schedules or other appointments |
| **Policy**                                                                                                                               | Ownership: whose appointment or record is it                                          | Check dates, slots or statuses                               |
| **Service** (`AppointmentBookingService`, `SlotService`, `AppointmentLifecycleService`, `MedicalRecordService`, `DoctorScheduleService`) | **All business rules** (R1–R27), the transactions and the locks                       | Read the HTTP request or build the HTTP response             |
| **Controller**                                                                                                                           | Receive the request, call the policy and the service, return a Resource               | Contain rules                                                |
| **Model**                                                                                                                                | Relations, casts, query scopes (`active`, `upcoming`, `overlapping`), the status enum | Contain rules that need several tables                       |
| **Resource**                                                                                                                             | Shape of the response, hiding private data                                            | Query the database                                           |

**The booking rules live in `AppointmentBookingService`** (and the slot calculation in `SlotService`) for these reasons:

1. **One place for two entry points.** A patient booking for himself and reception booking for a patient run exactly the same code. Only two small differences are decided inside the service: who the patient is, and the starting status.
2. **The rules need the lock.** They must run **inside** the transaction after the doctor row is locked. A FormRequest runs before the transaction, so a check there would be out of date by the time the insert happens.
3. **Reuse.** `SlotService::allSlots()` is used by the slots endpoint (to show free times) and by booking (to check that the requested time is on the slot grid), so the endpoint can never offer a time that booking refuses.
4. **Testable and readable.** A business rule can be read and changed without touching routing, validation or JSON formatting.

---

## 4. Other notes

- **N+1 queries:** lists load their relations once with selected columns (`patient:id,name,phone`, `doctor.user:id,name`, `specialty:id,name`), and Resources use `whenLoaded`. The medical record is loaded only for the patient's own list and the single-appointment endpoint of the patient.
- **Privacy through Resources:** `MedicalRecordResource` returns internal notes only to the owner doctor; `AppointmentResource` returns treatment details only to the patient of a completed appointment; reception lists never load the medical record.
- **Unified responses:** all errors, including 401, 403, 404, 405, validation, business rules and unexpected errors, use the same JSON structure. Every `api/*` route is rendered as JSON, so a redirect to a login page cannot happen.
- **Configuration:** business numbers (60 days ahead, 6 hours, 2 no-shows, 60-day window, 14-day restriction) are in `config/clinic.php`, not hard-coded in the services.
