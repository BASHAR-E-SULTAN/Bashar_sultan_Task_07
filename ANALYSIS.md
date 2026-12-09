# ANALYSIS.md — Dental Clinic Appointments Management System (RESTful API)

## 1. The client and the problem

The client is the manager of a dental clinic complex with several specialties (orthodontics, maxillofacial surgery, implants, endodontics, cosmetic dentistry) and many doctors. A doctor has one specialty or more, a weekly working schedule, and a fixed appointment duration. The old system only hid buttons in the mobile app, so the server had no real protection: a patient edited a doctor's diagnosis with a direct request, and two people booked the same doctor at the same minute. The client needs a back-end only API (no screens) where every rule is enforced on the server, with flexible roles and permissions and one standard response format.

| Weakness of the old system                                                                  | Solution in the new system                                                                                                                                                                            |
| ------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Buttons were hidden in the app, but the URL was open (a direct request changed a diagnosis) | Every route is protected by an independent **permission middleware**, and by a **Policy** where ownership matters. Hiding a button never protects a URL.                                              |
| Two bookings for the same doctor in the same minute                                         | One **database transaction** with a **row lock** on the doctor, all rules checked again inside it, and a **unique index** as the last defence. The second request receives `409 SLOT_ALREADY_BOOKED`. |
| Errors and success messages had no standard                                                 | One JSON structure for every response (success, validation, 401, 403, 404, business rules, server errors), produced by one global exception handler. No HTML pages and no default framework errors.   |
| Patients who book and do not come                                                           | Automatic rule: two no-shows within 60 days restrict self-booking for 14 days. Reception and the admin can still book for the patient, and the admin can lift the restriction at any time.            |
| Roles were fixed in code                                                                    | Roles and permissions are data. The admin creates roles, adds or revokes permissions, and assigns roles through the API, and the change works immediately.                                            |

---

## 2. Requirements extracted from the client's words

### 2.1 Stated requirements

| #   | Requirement                                                                                                                                                             |
| --- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Q1  | Several specialties; a doctor has one or more specialties.                                                                                                              |
| Q2  | Each doctor has a weekly schedule (days and hours) and a fixed appointment duration (for example 30 or 45 minutes).                                                     |
| Q3  | A patient registers an account with a phone number and basic data, and never sees other patients' records.                                                              |
| Q4  | A patient chooses a specialty, sees the doctors, chooses a day, sees only the free times of that doctor, and books.                                                     |
| Q5  | A patient sees upcoming and past appointments, with the treatment details when an appointment is finished.                                                              |
| Q6  | No two appointments for one patient at the same time, none outside the doctor's working hours, none in the past.                                                        |
| Q7  | A patient may cancel at least 6 hours before the appointment; later, the patient must call reception.                                                                   |
| Q8  | Reception books for any patient (with an account, or registered by reception), cancels any appointment at any time, and records patient arrival.                        |
| Q9  | A doctor sees only his own schedule. After the visit the doctor writes the diagnosis, prescription and procedures, and the appointment becomes completed.               |
| Q10 | Only the doctor of the appointment edits the medical record. Reception sees appointments but never reads or edits the diagnosis.                                        |
| Q11 | Two no-shows within 60 days restrict the patient for two weeks. Reception or the admin can still book for him, and the admin can lift the restriction at any time.      |
| Q12 | The admin controls everything, with flexible roles and permissions managed through the API: add a role, give it permissions, revoke permissions, assign roles to staff. |
| Q13 | Every rule is enforced by the server itself, and all responses are standard and clear.                                                                                  |

### 2.2 Hidden conditions (not stated, but implied)

1. A cancelled appointment must free the time immediately, so the same time can be booked again.
2. Two simultaneous booking requests must never create two appointments (the "same minute" incident).
3. A restricted patient is blocked only from **self**-booking.
4. Changing a doctor's schedule must not silently break appointments that are already booked.
5. A doctor or specialty that has upcoming appointments must not be deleted.
6. The main admin role must not be editable or deletable, and the last admin must never lose the admin role.
7. A medical record is private: the admin and reception are also blocked, not only other patients.
8. A new role created by the admin must work immediately without any code change.
9. A patient registered by reception may have no email and no password yet.
10. Appointment statuses must follow a fixed flow (for example, a cancelled appointment cannot be confirmed again).

---

## 3. Roles and permissions matrix

| Operation                                          | Permission                      |                                    Admin                                    | Reception |                           Doctor                            |                                     Patient                                     |
| -------------------------------------------------- | ------------------------------- | :-------------------------------------------------------------------------: | :-------: | :---------------------------------------------------------: | :-----------------------------------------------------------------------------: |
| Register a patient account (public)                | none (no login)                 |                                   allowed                                   |  allowed  |                           allowed                           |                                     allowed                                     |
| Login / logout / my data (roles and permissions)   | `auth:api` only                 |                                   allowed                                   |  allowed  |                           allowed                           |                                     allowed                                     |
| List roles (search and filter)                     | `roles.view`                    |                                   allowed                                   | forbidden |                          forbidden                          |                                    forbidden                                    |
| List all permissions (search and filter)           | `permissions.view`              |                                   allowed                                   | forbidden |                          forbidden                          |                                    forbidden                                    |
| Permissions of one role                            | `roles.view`                    |                                   allowed                                   | forbidden |                          forbidden                          |                                    forbidden                                    |
| Create a role with its permissions                 | `roles.create`                  |                                   allowed                                   | forbidden |                          forbidden                          |                                    forbidden                                    |
| Update a role (replace its permissions)            | `roles.update`                  |              allowed with a condition not the main admin role               | forbidden |                          forbidden                          |                                    forbidden                                    |
| Delete a role                                      | `roles.delete`                  | allowed with a condition not the main admin role, not a role that has users | forbidden |                          forbidden                          |                                    forbidden                                    |
| Add permissions to a role                          | `roles.permissions.add`         |              allowed with a condition not the main admin role               | forbidden |                          forbidden                          |                                    forbidden                                    |
| Revoke permissions from a role                     | `roles.permissions.revoke`      |              allowed with a condition not the main admin role               | forbidden |                          forbidden                          |                                    forbidden                                    |
| Assign a role to a user                            | `users.assign-role`             | allowed with a condition the admin role is never taken from the last admin  | forbidden |                          forbidden                          |                                    forbidden                                    |
| List specialties                                   | `specialties.view`              |                                   allowed                                   |  allowed  |                           allowed                           |                                     allowed                                     |
| Manage specialties (create, update, delete)        | `specialties.manage`            |                                   allowed                                   | forbidden |                          forbidden                          |                                    forbidden                                    |
| List doctors (filter by specialty)                 | `doctors.view`                  |                                   allowed                                   |  allowed  |                           allowed                           |                                     allowed                                     |
| Manage doctors (create, update, delete)            | `doctors.manage`                |                                   allowed                                   | forbidden |                          forbidden                          |                                    forbidden                                    |
| Link a doctor to specialties                       | `doctors.sync-specialties`      |                                   allowed                                   | forbidden |                          forbidden                          |                                    forbidden                                    |
| Set a doctor's schedule and appointment duration   | `doctors.manage-schedule`       | allowed with a condition rejected if it conflicts with booked appointments  | forbidden |                          forbidden                          |                                    forbidden                                    |
| Available slots of a doctor on a day               | `slots.view`                    |                                   allowed                                   |  allowed  |                           allowed                           |                                     allowed                                     |
| List and search patients                           | `patients.view`                 |                                   allowed                                   |  allowed  |                          forbidden                          |                      allowed with a condition himself only                      |
| Register a new patient from reception              | `patients.create`               |                                   allowed                                   |  allowed  |                          forbidden                          |                                    forbidden                                    |
| Lift a patient's restriction                       | `patients.unrestrict`           |                                   allowed                                   | forbidden |                          forbidden                          |                                    forbidden                                    |
| Book for himself                                   | `appointments.book-own`         |                                  forbidden                                  | forbidden |                          forbidden                          |                 allowed with a condition only if not restricted                 |
| Book for any patient                               | `appointments.book-for-patient` |                                   allowed                                   |  allowed  |                          forbidden                          |                                    forbidden                                    |
| My appointments (upcoming and past, status filter) | `appointments.view-own`         |                                  forbidden                                  | forbidden |                          forbidden                          |                                     allowed                                     |
| Doctor's own schedule                              | `appointments.view-schedule`    |                                  forbidden                                  | forbidden |     allowed with a condition his own appointments only      |                                    forbidden                                    |
| All appointments                                   | `appointments.view-all`         |                                   allowed                                   |  allowed  |                          forbidden                          |                                    forbidden                                    |
| Confirm an appointment                             | `appointments.confirm`          |                                   allowed                                   |  allowed  |                          forbidden                          |                                    forbidden                                    |
| Cancel own appointment                             | `appointments.cancel-own`       |                                  forbidden                                  | forbidden |                          forbidden                          |           allowed with a condition at least 6 hours before the start            |
| Cancel any appointment at any time                 | `appointments.cancel-any`       |                                   allowed                                   |  allowed  |                          forbidden                          |                                    forbidden                                    |
| Record patient arrival                             | `appointments.check-in`         |                                   allowed                                   |  allowed  |                          forbidden                          |                                    forbidden                                    |
| Record patient no-show                             | `appointments.mark-no-show`     |                                   allowed                                   |  allowed  |                          forbidden                          |                                    forbidden                                    |
| Read the medical record                            | `medical-records.view`          |                                  forbidden                                  | forbidden |        allowed with a condition own appointment only        | allowed with a condition own completed appointment only, without internal notes |
| Write or edit the medical record                   | `medical-records.write`         |                                  forbidden                                  | forbidden | allowed with a condition the doctor of the appointment only |                                    forbidden                                    |

## 4. Entities, relationships and data structure

### 4.1 Diagram

```mermaid
erDiagram
    USERS ||--o| DOCTORS : "has doctor profile"
    DOCTORS }o--o{ SPECIALTIES : "doctor_specialty"
    DOCTORS ||--o{ DOCTOR_SCHEDULES : "weekly shifts"
    USERS ||--o{ APPOINTMENTS : "as patient"
    DOCTORS ||--o{ APPOINTMENTS : "serves"
    SPECIALTIES ||--o{ APPOINTMENTS : "booked for"
    USERS ||--o{ APPOINTMENTS : "created_by"
    APPOINTMENTS ||--o| MEDICAL_RECORDS : "has one"
    DOCTORS ||--o{ MEDICAL_RECORDS : "writes"
    USERS }o--o{ ROLES : "model_has_roles"
    ROLES }o--o{ PERMISSIONS : "role_has_permissions"

    USERS {
        bigint id PK
        string name
        string email UK "nullable"
        string phone UK
        string password "nullable"
        timestamp restricted_until "nullable"
        timestamp no_show_reset_at "nullable"
    }
    DOCTORS {
        bigint id PK
        bigint user_id FK,UK
        smallint appointment_duration "minutes"
        boolean is_active
    }
    DOCTOR_SCHEDULES {
        bigint doctor_id FK
        tinyint day_of_week "0=Sunday"
        time start_time
        time end_time
    }
    APPOINTMENTS {
        bigint id PK
        bigint patient_id FK
        bigint doctor_id FK
        bigint specialty_id FK
        bigint created_by FK
        datetime starts_at
        datetime ends_at
        string status
        datetime active_start "generated"
    }
    MEDICAL_RECORDS {
        bigint id PK
        bigint appointment_id FK,UK
        bigint doctor_id FK
        text diagnosis
        text prescription
        text procedures
        text notes
    }
```

### 4.2 Relationships and reasons

| Relationship                | Type                     | Reason                                                                                                                                                                                                                                                                                                                                                                                          |
| --------------------------- | ------------------------ | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| User ↔ Doctor               | 1:1                      | The doctor logs in with a normal `users` account (one login system). The `doctors` table holds professional data only (appointment duration, biography, active flag).                                                                                                                                                                                                                           |
| Doctor ↔ Specialty          | N:M (`doctor_specialty`) | A doctor has one or more specialties, and a specialty has many doctors.                                                                                                                                                                                                                                                                                                                         |
| Doctor → DoctorSchedule     | 1:N                      | **How the schedule is stored:** one row per working day (day number, start time, end time), not a JSON field. Rows can be queried, validated, and protected with `unique(doctor_id, day_of_week)`. The slot calculation reads one row for the requested weekday.                                                                                                                                |
| Patient → Appointment       | 1:N                      | The patient is a `users` row with the patient role.                                                                                                                                                                                                                                                                                                                                             |
| Doctor → Appointment        | 1:N                      | An appointment belongs to one doctor.                                                                                                                                                                                                                                                                                                                                                           |
| Specialty → Appointment     | 1:N                      | The appointment stores the specialty the patient chose, because a doctor may have several.                                                                                                                                                                                                                                                                                                      |
| Appointment → MedicalRecord | **1:1, separate entity** | **Is the medical record part of the appointments table? No.** (1) It has completely different permissions: reception sees the appointment but never the diagnosis. (2) A separate table prevents accidental leaks through `Appointment::with(...)`, list responses, or `SELECT *`. (3) A record exists only after the visit, so the appointments table does not carry empty, long text columns. |
| User ↔ Role ↔ Permission    | N:M (Spatie tables)      | Gives the required flexibility without fixing roles in the database structure.                                                                                                                                                                                                                                                                                                                  |

### 4.3 Design note: freeing a cancelled slot

A plain `unique(doctor_id, starts_at)` would keep blocking a time after its appointment is cancelled. The solution is a generated column `active_start`:

- it equals `starts_at` when the status is `pending`, `confirmed`, `arrived` or `completed`;
- it is `NULL` when the status is `cancelled` or `no_show`.

The unique indexes are placed on `(doctor_id, active_start)` and `(patient_id, active_start)`. `NULL` values never collide, so a cancelled appointment does not hold the time, and the index remains the last line of defence against two simultaneous bookings.

---

## 5. Database tables (summary)

| Table              | Main columns                                                                                                                                                                     | Keys and indexes                                                                                                                        |
| ------------------ | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------------------------------------------------------------------------- |
| `users`            | name, email (nullable), phone, date_of_birth, gender, password (nullable), is_active, restricted_at, restricted_until, no_show_reset_at                                          | unique email, unique phone                                                                                                              |
| `specialties`      | name, description, is_active                                                                                                                                                     | unique name                                                                                                                             |
| `doctors`          | user_id, bio, appointment_duration (minutes), is_active                                                                                                                          | unique user_id, FK to users (cascade)                                                                                                   |
| `doctor_specialty` | doctor_id, specialty_id                                                                                                                                                          | unique pair, both FKs cascade                                                                                                           |
| `doctor_schedules` | doctor_id, day_of_week (0 = Sunday), start_time, end_time                                                                                                                        | unique (doctor_id, day_of_week)                                                                                                         |
| `appointments`     | patient_id, doctor_id, specialty_id, created_by, starts_at, ends_at, status, checked_in_at, cancelled_at, cancelled_by, cancellation_reason, **active_start (stored generated)** | unique (doctor_id, active_start), unique (patient_id, active_start), indexes on (doctor_id, starts_at), (patient_id, starts_at), status |
| `medical_records`  | appointment_id, doctor_id, diagnosis, prescription, procedures, notes                                                                                                            | unique appointment_id                                                                                                                   |
| Spatie tables      | roles, permissions, model_has_roles, model_has_permissions, role_has_permissions                                                                                                 | created by the package                                                                                                                  |

Deleting rows that appointments depend on is restricted (`restrictOnDelete`), so appointment history is never lost silently.

---

## 6. Hard rules (never broken)

| #   | Rule                                                                                                                                                       | When checked                        |         HTTP          | `code`                       | Message                                                       |
| --- | ---------------------------------------------------------------------------------------------------------------------------------------------------------- | ----------------------------------- | :-------------------: | ---------------------------- | ------------------------------------------------------------- |
| R1  | No booking in a past date or time                                                                                                                          | On booking                          |          422          | `APPOINTMENT_IN_PAST`        | Cannot book an appointment in the past.                       |
| R2  | The time is inside the doctor's shift and on the slot grid (shift start + n × duration)                                                                    | On booking                          |          422          | `OUTSIDE_WORKING_HOURS`      | The selected time is outside the doctor's working hours.      |
| R3  | The doctor is free at that time                                                                                                                            | On booking (inside the transaction) |          409          | `SLOT_ALREADY_BOOKED`        | This time slot is no longer available.                        |
| R4  | The patient has no overlapping appointment                                                                                                                 | On booking (inside the transaction) |          409          | `PATIENT_TIME_CONFLICT`      | The patient already has an appointment at this time.          |
| R5  | The doctor works in the chosen specialty                                                                                                                   | On booking                          |          422          | `DOCTOR_SPECIALTY_MISMATCH`  | The doctor does not practice this specialty.                  |
| R6  | A restricted patient cannot book for himself (reception and admin are exempt)                                                                              | On self-booking                     |          403          | `ACCOUNT_RESTRICTED`         | Your account is restricted until {date}. Contact reception.   |
| R7  | A patient cancels at least 6 hours before the start (reception and admin: any time)                                                                        | On cancel                           |          422          | `CANCELLATION_WINDOW_CLOSED` | Cancellation is only allowed 6+ hours before the appointment. |
| R8  | Status changes follow the transition table                                                                                                                 | On every status change              |          409          | `INVALID_STATUS_TRANSITION`  | Cannot change status from {from} to {to}.                     |
| R9  | A patient cannot view or cancel another patient's appointment                                                                                              | Policy                              |          403          | `FORBIDDEN`                  | This action is unauthorized.                                  |
| R10 | A doctor cannot see another doctor's schedule or appointments                                                                                              | Policy and query scope              |          403          | `FORBIDDEN`                  | This action is unauthorized.                                  |
| R11 | Medical record: read and write only for the doctor of the appointment (the patient reads his own completed record)                                         | Permission and Policy               |          403          | `FORBIDDEN`                  | This action is unauthorized.                                  |
| R12 | A record is created only for an `arrived` appointment; saving it completes the appointment in the same transaction; the owner may edit it after completion | On save                             |          409          | `INVALID_STATUS_TRANSITION`  | Medical record requires an arrived appointment.               |
| R13 | The main admin role cannot be edited, deleted, or have its permissions changed                                                                             | Role management                     |          403          | `PROTECTED_ROLE`             | The main admin role cannot be modified or deleted.            |
| R14 | A role that has users cannot be deleted                                                                                                                    | Delete role                         |          409          | `ROLE_IN_USE`                | Role is assigned to users.                                    |
| R15 | The admin role is never taken from the last admin                                                                                                          | Assign role                         |          409          | `LAST_ADMIN`                 | At least one admin must remain.                               |
| R16 | Two no-shows within 60 days set `restricted_until = now + 14 days` automatically                                                                           | When recording a no-show            |         none          | side effect                  | none                                                          |
| R17 | A no-show can be recorded only after the appointment started                                                                                               | On no-show                          |          422          | `APPOINTMENT_NOT_STARTED`    | Cannot mark no-show before the appointment starts.            |
| R18 | A schedule change is rejected if upcoming active appointments fall outside the new schedule (the list is returned)                                         | On schedule update                  |          409          | `SCHEDULE_CONFLICT`          | Existing appointments fall outside the new schedule.          |
| R19 | A specialty or doctor with upcoming appointments cannot be deleted                                                                                         | On delete                           |          409          | `HAS_UPCOMING_APPOINTMENTS`  | Cannot delete: upcoming appointments exist.                   |
| R20 | Only the admin lifts a restriction; this resets the no-show counter                                                                                        | On lifting                          | 422 if not restricted | `NOT_RESTRICTED`             | Patient is not restricted.                                    |
| R21 | Invalid input (duplicate email or phone, missing fields)                                                                                                   | FormRequest                         |          422          | `VALIDATION_ERROR`           | The given data was invalid.                                   |
| R22 | Not logged in, or the token is missing, expired or invalid                                                                                                 | `auth:api`                          |          401          | `UNAUTHENTICATED`            | Unauthenticated.                                              |
| R23 | Resource not found                                                                                                                                         | Route model binding                 |          404          | `NOT_FOUND`                  | Resource not found.                                           |

Rules added while the code was written (see the change log):

| #   | Rule                                                        | HTTP | `code`                  | Message                                                 |
| --- | ----------------------------------------------------------- | :--: | ----------------------- | ------------------------------------------------------- |
| R24 | Booking is limited to 60 days ahead (configurable)          | 422  | `BOOKING_TOO_FAR_AHEAD` | Appointments can only be booked up to {n} days ahead.   |
| R25 | An inactive doctor cannot be booked                         | 422  | `DOCTOR_NOT_AVAILABLE`  | This doctor is not available for booking.               |
| R26 | Reception can book only for a user who has the patient role | 422  | `INVALID_PATIENT`       | The selected user is not a patient.                     |
| R27 | Check-in is allowed only on the day of the appointment      | 422  | `NOT_APPOINTMENT_DAY`   | Check-in is only allowed on the day of the appointment. |

Other standard error codes: `METHOD_NOT_ALLOWED` (405), `TOO_MANY_REQUESTS` (429), `DUPLICATE_ENTRY` (409, database unique violation), `INVALID_CREDENTIALS` (401), `SERVER_ERROR` (500).

---

## 7. Appointment statuses and transitions

```mermaid
stateDiagram-v2
    [*] --> pending
    pending --> confirmed
    pending --> cancelled
    pending --> no_show
    confirmed --> arrived
    confirmed --> cancelled
    confirmed --> no_show
    arrived --> completed
    completed --> [*]
    cancelled --> [*]
    no_show --> [*]
```

| From                          | To          | Who                                  | Condition                                                  |
| ----------------------------- | ----------- | ------------------------------------ | ---------------------------------------------------------- |
| (creation)                    | `pending`   | The patient (booking for himself)    | Not restricted, and all booking rules pass                 |
| (creation)                    | `confirmed` | Reception or admin                   | A booking made by reception is confirmed directly          |
| pending                       | confirmed   | Reception or admin                   | Permission `appointments.confirm`                          |
| pending or confirmed          | cancelled   | The patient who owns the appointment | At least 6 hours before the start                          |
| pending or confirmed          | cancelled   | Reception or admin                   | Any time                                                   |
| confirmed                     | arrived     | Reception or admin                   | On the day of the appointment                              |
| pending or confirmed          | no_show     | Reception or admin                   | After the start time; then the restriction rule is checked |
| arrived                       | completed   | The doctor of the appointment        | When the medical record is saved (same transaction)        |
| completed, cancelled, no_show | none        | none                                 | Final states                                               |

Any other change returns `409 INVALID_STATUS_TRANSITION`. Pending, confirmed, arrived and completed appointments hold the time slot; cancelled and no-show appointments release it.

---

## 8. Unified response structure

```json
{ "success": true,  "message": "Appointment booked successfully.", "data": { }, "meta": null }
{ "success": false, "message": "This time slot is no longer available.", "code": "SLOT_ALREADY_BOOKED", "errors": null }
{ "success": false, "message": "The given data was invalid.", "code": "VALIDATION_ERROR", "errors": { "email": ["..."] } }
```

List responses add pagination data in `meta` (`current_page`, `last_page`, `per_page`, `total`).

Implementation: an `ApiResponse` helper, a `BusinessRuleException(code, message, status, details)`, and the exception handling in `bootstrap/app.php`. The handler converts validation errors, authentication errors, authorization errors, missing models and routes, business rule errors, database unique violations, and any other error into the structure above. Every `api/*` route is rendered as JSON, so no redirect to a login page and no HTML error page can appear.

---

## 9. Available slots (algorithm)

Inputs: doctor id and date.

1. The date must be today or later, and not more than 60 days ahead (R1, R24).
2. Read the doctor's schedule row for that weekday. No row means the doctor does not work: the list is empty.
3. Split the shift into slots with `CarbonPeriod`, one every `appointment_duration` minutes. The last slot starts at (shift end − duration), so every slot ends inside the shift.
4. Read the doctor's **active** appointments of that day with one query.
5. Remove every slot that overlaps an active appointment: `slotStart < appointmentEnd` and `slotEnd > appointmentStart`.
6. Remove slots that have already started.
7. Slots are calculated on every request and never cached. When an appointment is cancelled its status changes, so its time is free again immediately.

---

## 10. Concurrency control for booking

```
DB transaction:
  1. lock the doctor row            (lockForUpdate)
  2. lock the patient row           (always in this order: doctor, then patient)
  3. check all rules again          (R1..R6, R24..R26) on fresh data
  4. check doctor overlap, then patient overlap (active statuses only)
  5. insert the appointment
catch a database duplicate-key error on the unique indexes
  -> SLOT_ALREADY_BOOKED (409) or PATIENT_TIME_CONFLICT (409)
```

Two patients send a request for the same doctor and time at the same moment: the first takes the lock and saves; the second waits, then re-checks and receives `409 SLOT_ALREADY_BOOKED`. If a check were ever bypassed, the unique index rejects the second insert with the same response.

Status changes (cancel, confirm, check-in, no-show) and medical record creation also run in a transaction that locks the appointment row first, so two actions on the same appointment cannot run together. A schedule change locks the doctor row, so a booking cannot slip in while conflicts are being checked.

---

## 11. Enforcing permissions in code

| Concept                                                       | Use in the project                                                                                                                                            |
| ------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Permission middleware (`permission:a\|b`)                     | Every route has its own permission; `a\|b` means at least one of the two.                                                                                     |
| Policies                                                      | `AppointmentPolicy` (view, cancel, confirm, check-in, no-show) and `MedicalRecordPolicy` (view, create, update) check **whose** appointment it is.            |
| `Gate::authorize()`                                           | Called inside the controller before the action.                                                                                                               |
| `before()` in a policy / `Gate::before`                       | Not used for the admin: nobody passes automatically.                                                                                                          |
| `givePermissionTo` / `revokePermissionTo` / `syncPermissions` | Add a permission / take a permission away / replace all permissions of a role. Each has its own endpoint.                                                     |
| Resources                                                     | Format every response and hide private data (internal notes are returned only to the owner doctor; treatment details only to the patient of the appointment). |

If a permission is edited directly in the database and the application does not see it, the cause is the permission cache. The fix is `php artisan permission:cache-reset`. Changes made through the API clear the cache automatically.

---

## 12. API overview

| Area                            | Routes                                                                                                                                                                                                                                                                  |
| ------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Auth                            | `POST /auth/register`, `POST /auth/login`, `POST /auth/logout`, `GET /auth/me`                                                                                                                                                                                          |
| Roles and permissions (admin)   | `GET /admin/roles`, `POST /admin/roles`, `PUT /admin/roles/{id}`, `DELETE /admin/roles/{id}`, `GET /admin/roles/{id}/permissions`, `POST /admin/roles/{id}/permissions`, `DELETE /admin/roles/{id}/permissions`, `GET /admin/permissions`, `PUT /admin/users/{id}/role` |
| Specialties and doctors (admin) | `POST /admin/specialties`, `PUT /admin/specialties/{id}`, `DELETE /admin/specialties/{id}`, `POST /admin/doctors`, `PUT /admin/doctors/{id}`, `DELETE /admin/doctors/{id}`, `PUT /admin/doctors/{id}/specialties`, `PUT /admin/doctors/{id}/schedule`                   |
| Browsing                        | `GET /specialties`, `GET /doctors`, `GET /doctors/{id}`, `GET /doctors/{id}/slots?date=`                                                                                                                                                                                |
| Patients                        | `GET /patients`, `POST /patients`, `POST /patients/{id}/unrestrict`                                                                                                                                                                                                     |
| Appointments                    | `POST /appointments`, `GET /appointments`, `GET /appointments/mine`, `GET /appointments/{id}`, `POST /appointments/{id}/confirm`, `/cancel`, `/check-in`, `/no-show`                                                                                                    |
| Doctor                          | `GET /doctor/appointments`                                                                                                                                                                                                                                              |
| Medical records                 | `GET`, `POST`, `PUT /appointments/{id}/medical-record`                                                                                                                                                                                                                  |

All paths start with `/api`. All routes except register and login need `Authorization: Bearer <token>`.

---

## 13. Demo data and accounts

All accounts use the password `Password@123`.

| Role      | Email                      | Notes                                                                                                                 |
| --------- | -------------------------- | --------------------------------------------------------------------------------------------------------------------- |
| Admin     | admin@clinic.test          |                                                                                                                       |
| Reception | reception@clinic.test      |                                                                                                                       |
| Doctor 1  | doctor.ortho@clinic.test   | Orthodontics and Cosmetic Dentistry, Sunday and Tuesday 10:00–16:00, 30 minutes                                       |
| Doctor 2  | doctor.implant@clinic.test | Implants and Maxillofacial Surgery, Monday, Wednesday, Thursday 09:00–15:00, 45 minutes                               |
| Patient 1 | patient1@clinic.test       | Regular; has a confirmed and a pending future appointment, and an arrived appointment waiting for the doctor's record |
| Patient 2 | patient2@clinic.test       | Regular; has a past completed appointment with a medical record                                                       |
| Patient 3 | patient3@clinic.test       | **Restricted** (two past no-shows)                                                                                    |

Seeders are idempotent. Order: permissions, four role seeders (one per role), then the demo data.

---

## 14. Environment and packages

- PHP 8.2 or newer, Composer, MySQL or MariaDB (InnoDB), Git, Postman.
- Packages: Laravel (API only, `install:api`), `tymon/jwt-auth` (guard `api`, `User implements JWTSubject`), `spatie/laravel-permission` (`HasRoles`, guard name `api`).
- Settings: sessions `array`, cache `file`, queue `sync`; `APP_TIMEZONE` is the clinic time zone; business settings (advance days, cancellation hours, no-show limit and window, restriction days) live in `config/clinic.php`.
- The real `.env`, `/vendor` and `/node_modules` are never committed; `.env.example` contains every needed key without secrets.

---

## 15. Questions for the client (with the assumption followed)

| #   | Question                                                                                                                                              | Assumption used in the code                                                                                                                            |
| --- | ----------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------ |
| 1   | Who confirms an appointment that the patient booked? Is confirmation mandatory?                                                                       | A patient booking starts as `pending` and reception or admin confirms it; a reception booking starts as `confirmed`. Both hold the time slot.          |
| 2   | May the admin read the medical diagnosis (read only)?                                                                                                 | No. Reception is forbidden by the request, and the record is confidential, so the admin has no `medical-records.*` permission.                         |
| 3   | What happens to booked appointments when a doctor's schedule is reduced?                                                                              | The change is rejected with `409` and the conflicting appointments are returned. The admin moves or cancels them first. Nothing is cancelled silently. |
| 4   | After a restriction is lifted, are old no-shows counted again? Is the 60 days counted from the appointment date or the date the no-show was recorded? | From the appointment date (`starts_at`). Lifting the restriction sets `no_show_reset_at`, so older no-shows are ignored.                               |
| 5   | Is there a maximum advance booking period or a minimum lead time?                                                                                     | Maximum 60 days ahead, configurable. No minimum lead time: any future time is allowed.                                                                 |
| 6   | What is the clinic's time zone?                                                                                                                       | One time zone for the whole system, set by `APP_TIMEZONE`. Times are stored in it and returned in ISO 8601 format.                                     |
| 7   | Does the patient log in with email or phone? What about a patient registered by reception without an email?                                           | Login uses email and password. A patient registered by reception has no password and cannot log in until an account is activated later.                |
| 8   | Can a doctor have more than one shift in a day (a break)?                                                                                             | One shift per day (`unique(doctor_id, day_of_week)`), which can be extended later.                                                                     |
| 9   | Can the doctor record a patient's no-show?                                                                                                            | No. Only reception and admin.                                                                                                                          |
| 10  | Can the patient see the doctor's internal notes?                                                                                                      | No. The patient sees the diagnosis, prescription and procedures only.                                                                                  |
| 11  | What happens to a doctor or specialty that has only past appointments when it is deleted?                                                             | It is deactivated instead of deleted, so the appointment history is kept.                                                                              |

---

## 16. Change log

| Stage                   | Change                                                                                                                                     | Reason                                                                                                      |
| ----------------------- | ------------------------------------------------------------------------------------------------------------------------------------------ | ----------------------------------------------------------------------------------------------------------- |
| Setup                   | XAMPP environment: MySQL/MariaDB, sessions `array`, cache `file`, queue `sync`; the unused Sanctum token migration was removed             | The project is an API with JWT; it needs no session, cache or queue tables                                  |
| Database                | `users.email` is nullable and `password` is nullable                                                                                       | A patient registered by reception may have neither                                                          |
| Seeders                 | A fixed role name enum (`RoleName`) and idempotent seeders                                                                                 | The seeders can be run again without duplicates                                                             |
| Authentication          | `register` requires a phone number and gives the patient role automatically; the response contains the user with roles and permissions     | The phone is required in the table, and the client wants roles and permissions in the current-user response |
| Responses               | `Spatie` middleware aliases and the JSON exception handling were moved into `bootstrap/app.php`; `BusinessRuleException` can carry details | The schedule conflict (R18) must return the list of conflicting appointments                                |
| Specialties and doctors | Deleting a doctor or specialty that only has history deactivates it                                                                        | The foreign keys restrict deleting rows used by appointments, and history must be kept                      |
| Specialties and doctors | A schedule update locks the doctor row and validates that each shift fits at least one appointment                                         | A booking must not slip in during the conflict check                                                        |
| Slots                   | Time zone setting changed from `CLINIC_TIMEZONE` to the framework's `APP_TIMEZONE`; business settings added in `config/clinic.php`         | One time zone for the framework, the database and Carbon avoids mismatches                                  |
| Booking                 | Added R24 to R26 (`BOOKING_TOO_FAR_AHEAD`, `DOCTOR_NOT_AVAILABLE`, `INVALID_PATIENT`)                                                      | They were implied by the "60 days" answer, inactive doctors, and booking by reception                       |
| Booking                 | The patient row is locked after the doctor row, always in this order                                                                       | Prevents deadlocks and double bookings for the same patient                                                 |
| Booking                 | The `patient_id` field is validated only for users who can book for patients                                                               | A patient can never book for someone else, because the field is dropped for him                             |
| Patients                | Added patient list (`patients.view`) and registration from reception (`patients.create`)                                                   | Reception needs to choose or create a patient before booking                                                |
| Life cycle              | Added R27 (`NOT_APPOINTMENT_DAY`); status changes lock the appointment row                                                                 | The analysis said only "on the day of the appointment"; the lock prevents cancel and check-in racing        |
| Life cycle              | `AppointmentPolicy` checks ownership for view and cancel                                                                                   | The permission alone cannot know whose appointment it is                                                    |
| Medical records         | `MedicalRecordPolicy` receives the appointment instead of the record                                                                       | The answer is the same whether a record exists or not, so no information leaks                              |
| Medical records         | The patient's own appointment list includes treatment details of completed appointments, without internal notes                            | The client asked to see treatment details after the visit                                                   |
| Seeders                 | Added one `arrived` appointment to the demo data                                                                                           | It lets the doctor write a medical record without changing the database by hand                             |
| Documentation           | Added `postman/` collection, `DESIGN.md`, `README.md`                                                                                      | Delivery requirements                                                                                       |
