# Dental Clinic Appointments API

## 1. Installation (after cloning)

```bash
# 1. Install the PHP libraries
composer install

# 2. Create the environment file
cp .env.example .env            # Windows (cmd): copy .env.example .env

# 3. Generate the application key
php artisan key:generate

# 4. Generate the JWT secret (written to .env as JWT_SECRET)
php artisan jwt:secret
```

5. Create an empty database (for example `dental_clinic`, collation `utf8mb4_unicode_ci`) and edit these lines of `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=dental_clinic
DB_USERNAME=root
DB_PASSWORD=

APP_TIMEZONE=UTC        # set the time zone of the clinic, for example Asia/Riyadh
```

6. Build the tables and load the permissions, roles and demo data:

```bash
php artisan migrate:fresh --seed
```

7. Start the server:

```bash
php artisan serve
```

The API is available at `http://127.0.0.1:8000/api`.

> Keep `SESSION_DRIVER=array`, `CACHE_STORE=file` and `QUEUE_CONNECTION=sync` (already in `.env.example`). The API needs no session, cache or queue tables.

## 3. Demo accounts

All accounts use the password `Password@123`.

| Role      | Email                      | Password     | Notes                                                                                   |
| --------- | -------------------------- | ------------ | --------------------------------------------------------------------------------------- |
| Admin     | admin@clinic.test          | Password@123 | Full control of roles, doctors and appointments; cannot read medical records            |
| Reception | reception@clinic.test      | Password@123 | Books for patients, confirms, cancels, records arrival and no-show                      |
| Doctor    | doctor.ortho@clinic.test   | Password@123 | Orthodontics and Cosmetic Dentistry; Sunday and Tuesday 10:00–16:00; 30 minutes         |
| Doctor    | doctor.implant@clinic.test | Password@123 | Implants and Maxillofacial Surgery; Monday, Wednesday, Thursday 09:00–15:00; 45 minutes |
| Patient   | patient1@clinic.test       | Password@123 | Regular; has future appointments and an arrived appointment                             |
| Patient   | patient2@clinic.test       | Password@123 | Regular; has a past completed appointment with a medical record                         |
| Patient   | patient3@clinic.test       | Password@123 | **Restricted** (cannot book for himself)                                                |

## 4. Using the API

Login, then send the token in every request:

```http
POST /api/auth/login
{ "email": "patient1@clinic.test", "password": "Password@123" }

Authorization: Bearer <token>
Accept: application/json
```

Every response, success or error, has the same structure:

```json
{ "success": true,  "message": "...", "data": {}, "meta": null }
{ "success": false, "message": "...", "code": "SLOT_ALREADY_BOOKED", "errors": null }
```

The list of routes and the permission of each is in section 12 of `ANALYSIS.md`.

## 5. Running the Postman collection (all tests at once)

The collection `postman/Dental-Clinic-API.postman_collection.json` has 47 requests in five folders (Auth, Roles and Permissions, Doctors and Slots, Appointments, Medical Records). Each request has test scripts and an example of the expected response.

1. Reset the data and start the server (from the project folder):
    ```bash
    php artisan migrate:fresh --seed
    php artisan serve
    ```
2. In Postman: **Import** → choose `postman/Dental-Clinic-API.postman_collection.json`.
3. Check the collection variable `base_url` (right click the collection → Edit → Variables). The default is `http://127.0.0.1:8000/api`.
4. Right click the collection → **Run collection** → leave all requests selected, keep the order → **Run Dental Clinic API**.
5. The result must show **47 requests, all tests passed**.

Notes:

- Run the collection on a freshly seeded database every time (step 1), because the requests change data and depend on the demo appointments.
- The dates (next Sunday, yesterday) are calculated automatically from today. Your computer clock and `APP_TIMEZONE` should be in the same time zone.
- The demo accounts are logged in automatically by the collection; you do not need to log in by hand.
- To run it from the command line instead: `npx newman run postman/Dental-Clinic-API.postman_collection.json`.

## 6. Business rules in short

- A patient books only inside the doctor's shift, on the slot grid, in the future (up to 60 days ahead), without overlapping his other appointments.
- Two requests for the same doctor and time can never both succeed: the second receives `409 SLOT_ALREADY_BOOKED`.
- A patient cancels at least 6 hours before the appointment; reception and admin cancel at any time.
- Two no-shows within 60 days restrict self-booking for 14 days. Reception and admin can still book, and the admin can lift the restriction.
- Changing a doctor's schedule is rejected if booked appointments would fall outside it.
- Only the doctor of an appointment writes its medical record; saving it completes the appointment. Reception and admin never read it. A patient reads his own completed record without the doctor's internal notes.

To try the automatic restriction by hand, create two past confirmed appointments for a patient with `php artisan tinker`, then call `POST /api/appointments/{id}/no-show` twice as reception; the second response shows `patient_restricted: true`.
