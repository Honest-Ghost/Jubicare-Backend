# Database schema

Every table in the Jubicare MySQL database, grouped by area, with Mermaid ER diagrams.

> [!NOTE]
> **TL;DR:** 34 tables in MySQL 8 (TiDB on the test server). The schema is plain SQL in `database/sql/schema.mysql.sql`, loaded by the first Laravel migration; later migrations add columns and tables. Every row belongs to a partner (tenant), and field data hangs off a village so the API can filter by the caller's village scope. Regenerate this page with `python3 docs/tools/gen_schema_docs.py . docs/database` (backend repo).

## How to read the diagrams

- Each box is a table. `PK` = primary key, `FK` = foreign key, `UK` = part of a unique key.
- A line `A ||--o{ B` means one A has many B (B holds the foreign key).
- Only key columns and a few important fields are drawn; the column list under each diagram is complete.
- Times are stored in UTC (`DATETIME(3)`), business "today" is Asia/Kolkata. IDs are `BIGINT UNSIGNED` and travel as strings in JSON.

## Tenancy & branding

```mermaid
erDiagram
  partners {
    bigint id PK
    varchar name
    varchar short_name
    varchar legal_name
    varchar logo_url
  }
  sponsors {
    bigint id PK
    bigint partner_id FK
    varchar name
    varchar logo_url
    varchar tagline
  }
  partners ||--o{ sponsors : "partner_id"
```

<details>
<summary><code>partners</code> (9 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `name` | varchar |  |
| `short_name` | varchar |  |
| `legal_name` | varchar |  |
| `logo_url` | varchar | nullable |
| `tech_partner_name` | varchar | default 'Technology Partner' |
| `primary_color` | char | default '#0B4F9E' |
| `is_active` | tinyint | default 1 |
| `created_at` | datetime |  |

</details>

<details>
<summary><code>sponsors</code> (5 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `partner_id` | bigint | → `partners` |
| `name` | varchar |  |
| `logo_url` | varchar | nullable |
| `tagline` | varchar | nullable |

</details>

## Identity

```mermaid
erDiagram
  users {
    bigint id PK
    bigint partner_id FK,UK
    enum role
    varchar username UK
    varchar password_hash
    tinyint is_active
    smallint failed_login_count
  }
  refresh_tokens {
    bigint id PK
    bigint user_id FK
    char token_hash UK
    datetime expires_at
    datetime revoked_at
    datetime created_at
  }
  captcha_challenges {
    char id PK
    char answer_hash
    datetime expires_at
    datetime used_at
  }
  personal_access_tokens {
    bigint id PK
    varchar tokenable_type
    bigint tokenable_id
    varchar name
    varchar token UK
    text abilities
  }
  users ||--o{ refresh_tokens : "user_id"
```

<details>
<summary><code>users</code> (12 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `partner_id` | bigint | → `partners` |
| `role` | enum | one of `ADMIN`,`COUNSELLOR`,`DOCTOR`,`PHARMACIST` |
| `username` | varchar |  |
| `password_hash` | varchar |  |
| `is_active` | tinyint | default 1 |
| `failed_login_count` | smallint | default 0 |
| `locked_until` | datetime | nullable |
| `last_login_at` | datetime | nullable |
| `created_at` | datetime |  |
| `updated_at` | datetime |  |
| `terms_accepted_at` | DATETIME(3) |  |

Unique: (partner_id, username)

Also references: `partners`

</details>

<details>
<summary><code>refresh_tokens</code> (6 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `user_id` | bigint | → `users` |
| `token_hash` | char |  |
| `expires_at` | datetime |  |
| `revoked_at` | datetime | nullable |
| `created_at` | datetime |  |

Unique: (token_hash)

</details>

<details>
<summary><code>captcha_challenges</code> (4 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | char | primary key |
| `answer_hash` | char |  |
| `expires_at` | datetime |  |
| `used_at` | datetime | nullable |

</details>

<details>
<summary><code>personal_access_tokens</code> (8 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `tokenable_type` | varchar |  |
| `tokenable_id` | bigint |  |
| `name` | varchar |  |
| `token` | varchar |  |
| `abilities` | text |  |
| `last_used_at` | timestamp |  |
| `expires_at` | timestamp |  |

Unique: (token)

</details>

## Geography (master)

```mermaid
erDiagram
  states {
    bigint id PK
  }
  districts {
    bigint id PK
    varchar name UK
  }
  blocks {
    bigint id PK
    bigint district_id FK,UK
    varchar name UK
  }
  villages {
    bigint id PK
    bigint district_id FK
    bigint block_id FK,UK
    varchar name UK
  }
  states ||--o{ districts : "state_id"
  states ||--o{ blocks : "state_id"
  districts ||--o{ blocks : "district_id"
  states ||--o{ villages : "state_id"
  districts ||--o{ villages : "district_id"
  blocks ||--o{ villages : "block_id"
```

<details>
<summary><code>states</code> (1 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |

Unique: (name)

</details>

<details>
<summary><code>districts</code> (2 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `name` | varchar |  |

Unique: (state_id, name)

</details>

<details>
<summary><code>blocks</code> (3 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `district_id` | bigint | → `districts` |
| `name` | varchar |  |

Unique: (district_id, name)

</details>

<details>
<summary><code>villages</code> (4 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `district_id` | bigint | → `districts` |
| `block_id` | bigint | → `blocks` |
| `name` | varchar |  |

Unique: (block_id, name)

</details>

## Clinical masters

```mermaid
erDiagram
  diseases {
    bigint id PK
  }
  symptoms {
    bigint id PK
  }
  medicines {
    bigint id PK
    varchar name UK
  }
```

<details>
<summary><code>diseases</code> (1 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |

Unique: (name)

</details>

<details>
<summary><code>symptoms</code> (1 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |

Unique: (name)

</details>

<details>
<summary><code>medicines</code> (2 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `name` | varchar |  |

Unique: (name)

</details>

## Files

```mermaid
erDiagram
  attachments {
    bigint id PK
    bigint partner_id FK
    enum kind
    varchar storage_key
    varchar mime
    int size_bytes
    bigint uploaded_by FK
  }
  stored_files {
    varchar path PK
    longblob contents
    int size_bytes
    datetime created_at
    datetime updated_at
  }
```

<details>
<summary><code>attachments</code> (10 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `partner_id` | bigint | → `partners` |
| `kind` | enum | one of `PROFILE_IMAGE`,`SIGNATURE`,`PRESCRIPTION`,`ACTIVITY_PHOTO`,`ATTENDANCE_PHOTO` |
| `storage_key` | varchar |  |
| `mime` | varchar |  |
| `size_bytes` | int |  |
| `uploaded_by` | bigint | → `users` |
| `activity_id` | bigint | nullable |
| `attendance_id` | bigint | nullable |
| `created_at` | datetime |  |

Also references: `partners`, `users`

</details>

<details>
<summary><code>stored_files</code> (5 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `path` | varchar | primary key |
| `contents` | longblob |  |
| `size_bytes` | int |  |
| `created_at` | datetime |  |
| `updated_at` | datetime |  |

</details>

## Staff

```mermaid
erDiagram
  staff_profiles {
    bigint id PK
    bigint user_id FK,UK
    bigint partner_id FK,UK
    enum role
    varchar full_name
    varchar registration_no UK
    enum applicable
    bigint state_id FK
    bigint district_id FK
    bigint block_id FK
    bigint village_id FK
    varchar degree
    bigint profile_image_id FK
    bigint signature_image_id FK
  }
  staff_block_access {
    bigint staff_id FK
    bigint block_id FK
  }
  staff_village_access {
    bigint staff_id FK
    bigint village_id FK
  }
  staff_profiles ||--o{ staff_block_access : "staff_id"
  staff_profiles ||--o{ staff_village_access : "staff_id"
```

<details>
<summary><code>staff_profiles</code> (18 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `user_id` | bigint | → `users` |
| `partner_id` | bigint | → `partners` |
| `role` | enum | one of `COUNSELLOR`,`DOCTOR`,`PHARMACIST` |
| `full_name` | varchar |  |
| `registration_no` | varchar |  |
| `applicable` | enum | one of `BOTH`,`WEB`,`MOBILE`; default 'BOTH' |
| `state_id` | bigint | → `states` |
| `district_id` | bigint | → `districts` |
| `block_id` | bigint | → `blocks`; nullable |
| `village_id` | bigint | → `villages`; nullable |
| `degree` | varchar | nullable |
| `description` | text | nullable |
| `status` | enum | one of `ACTIVE`,`INACTIVE`; default 'ACTIVE' |
| `profile_image_id` | bigint | → `attachments`; nullable |
| `signature_image_id` | bigint | → `attachments`; nullable |
| `created_at` | datetime |  |
| `updated_at` | datetime |  |

Unique: (user_id) · (partner_id, registration_no)

Also references: `attachments`, `blocks`, `districts`, `partners`, `states`, `users`, `villages`

</details>

<details>
<summary><code>staff_block_access</code> (2 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `staff_id` | bigint | → `staff_profiles` |
| `block_id` | bigint | → `blocks` |

Also references: `blocks`

</details>

<details>
<summary><code>staff_village_access</code> (2 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `staff_id` | bigint | → `staff_profiles` |
| `village_id` | bigint | → `villages` |

Also references: `villages`

</details>

## Families & patients

```mermaid
erDiagram
  families {
    bigint id PK
    bigint partner_id FK,UK
    varchar code_root UK
    smallint total_members
    varchar employment
    bigint village_id FK
    bigint block_id FK
    bigint district_id FK
    bigint state_id FK
    bigint registered_by FK
    datetime created_at
  }
  patients {
    bigint id PK
    bigint family_id FK
    smallint member_no
    varchar unique_code UK
    enum gender
    smallint age_years
    tinyint age_months
    bigint village_id FK
    bigint block_id FK
    bigint district_id FK
    bigint state_id FK
    bigint registered_by FK
  }
  families ||--o{ patients : "family_id"
```

<details>
<summary><code>families</code> (11 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `partner_id` | bigint | → `partners` |
| `code_root` | varchar |  |
| `total_members` | smallint |  |
| `employment` | varchar |  |
| `village_id` | bigint | → `villages` |
| `block_id` | bigint | → `blocks` |
| `district_id` | bigint | → `districts` |
| `state_id` | bigint | → `states` |
| `registered_by` | bigint | → `staff_profiles` |
| `created_at` | datetime |  |

Unique: (partner_id, code_root)

Also references: `blocks`, `districts`, `partners`, `staff_profiles`, `states`, `villages`

</details>

<details>
<summary><code>patients</code> (24 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `family_id` | bigint | → `families`; nullable |
| `member_no` | smallint | nullable |
| `unique_code` | varchar |  |
| `gender` | enum | one of `MALE`,`FEMALE`,`OTHER` |
| `age_years` | smallint | nullable |
| `age_months` | tinyint | nullable |
| `dob` | date | nullable |
| `contact_no` | varchar | nullable |
| `blood_group` | varchar | nullable |
| `height_cm` | decimal | nullable |
| `weight_kg` | decimal | nullable |
| `category` | enum | nullable; one of `GENERAL`,`OBC`,`SC`,`ST`,`NA` |
| `is_pwd` | tinyint | nullable |
| `pin_code` | char | nullable |
| `address` | varchar | nullable |
| `national_id_enc` | varbinary | nullable |
| `village_id` | bigint | → `villages` |
| `block_id` | bigint | → `blocks` |
| `district_id` | bigint | → `districts` |
| `state_id` | bigint | → `states` |
| `registered_by` | bigint | → `staff_profiles` |
| `created_at` | datetime |  |
| `updated_at` | datetime |  |

Unique: (unique_code)

Also references: `blocks`, `districts`, `partners`, `staff_profiles`, `states`, `villages`

</details>

## Appointment / Case

```mermaid
erDiagram
  appointments {
    bigint id PK
    bigint partner_id FK
    bigint patient_id FK
    bigint village_id FK
    bigint block_id FK
    bigint district_id FK
    bigint state_id FK
    date appointment_date
    bigint counsellor_id FK
    bigint doctor_id FK
    smallint bp_high
    decimal sugar_mgdl
    decimal temperature_f
    bigint previous_prescription_id FK
  }
  appointment_symptoms {
    bigint appointment_id FK
    bigint symptom_id FK
  }
  appointment_diseases {
    bigint appointment_id FK
    bigint disease_id FK
  }
  prescription_items {
    bigint id PK
    bigint appointment_id FK,UK
    bigint medicine_id FK,UK
    smallint quantity
  }
  appointments ||--o{ appointment_symptoms : "appointment_id"
  appointments ||--o{ appointment_diseases : "appointment_id"
  appointments ||--o{ prescription_items : "appointment_id"
```

<details>
<summary><code>appointments</code> (29 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `partner_id` | bigint | → `partners` |
| `patient_id` | bigint | → `patients` |
| `village_id` | bigint | → `villages` |
| `block_id` | bigint | → `blocks` |
| `district_id` | bigint | → `districts` |
| `state_id` | bigint | → `states` |
| `appointment_date` | date |  |
| `counsellor_id` | bigint | → `staff_profiles` |
| `doctor_id` | bigint | → `staff_profiles`; nullable |
| `bp_high` | smallint | nullable |
| `sugar_mgdl` | decimal | nullable |
| `temperature_f` | decimal | nullable |
| `spo2` | tinyint | nullable |
| `pulse_bpm` | smallint | nullable |
| `hemoglobin` | decimal | nullable |
| `send_prescription` | tinyint | default 0 |
| `taking_medication` | tinyint | nullable |
| `fee_type` | enum | one of `PAID`,`FREE` |
| `paid_amount` | int | nullable |
| `previous_prescription_id` | bigint | → `attachments`; nullable |
| `patient_remarks` | varchar | nullable |
| `case_status` | enum | one of `PENDING`,`ATTENDED`; default 'PENDING' |
| `attended_at` | datetime | nullable |
| `doctor_remarks` | varchar | nullable |
| `delivery_status` | enum | one of `NONE`,`NOT_REQUIRED`,`PENDING`,`DELIVERED`; default 'NONE' |
| `delivered_at` | datetime | nullable |
| `created_at` | datetime |  |
| `updated_at` | datetime |  |

Also references: `attachments`, `blocks`, `districts`, `partners`, `patients`, `staff_profiles`, `states`, `villages`

</details>

<details>
<summary><code>appointment_symptoms</code> (2 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `appointment_id` | bigint | → `appointments` |
| `symptom_id` | bigint | → `symptoms` |

Also references: `symptoms`

</details>

<details>
<summary><code>appointment_diseases</code> (2 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `appointment_id` | bigint | → `appointments` |
| `disease_id` | bigint | → `diseases` |

Also references: `diseases`

</details>

<details>
<summary><code>prescription_items</code> (4 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `appointment_id` | bigint | → `appointments` |
| `medicine_id` | bigint | → `medicines` |
| `quantity` | smallint |  |

Unique: (appointment_id, medicine_id)

Also references: `medicines`

</details>

## Maternal health

```mermaid
erDiagram
  pregnant_records {
    bigint id PK
    bigint partner_id FK
    bigint patient_id FK,UK
    enum trimester
    date lmp_date
    tinyint is_active
    datetime created_at
  }
  pregnant_calls {
    bigint id PK
    bigint record_id FK
    bigint called_by FK
    datetime called_at
    enum outcome
  }
  pregnant_records ||--o{ pregnant_calls : "record_id"
```

<details>
<summary><code>pregnant_records</code> (7 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `partner_id` | bigint | → `partners` |
| `patient_id` | bigint | → `patients` |
| `trimester` | enum | one of `FIRST`,`SECOND`,`THIRD` |
| `lmp_date` | date | nullable |
| `is_active` | tinyint | default 1 |
| `created_at` | datetime |  |

Unique: (patient_id)

Also references: `partners`, `patients`

</details>

<details>
<summary><code>pregnant_calls</code> (5 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `record_id` | bigint | → `pregnant_records` |
| `called_by` | bigint | → `staff_profiles`; nullable |
| `called_at` | datetime |  |
| `outcome` | enum | one of `NOT_CALLED`,`CONNECTED`,`NO_ANSWER`,`SWITCHED_OFF`,`WRONG_NUMBER` |

Also references: `staff_profiles`

</details>

## Field operations

```mermaid
erDiagram
  activities {
    bigint id PK
    bigint partner_id FK
    bigint created_by FK
    varchar type
    bigint village_id FK
    bigint district_id FK
    bigint state_id FK
    int total_male
    int total_female
    enum status
  }
  attendance_logs {
    bigint id PK
    bigint partner_id FK
    bigint counsellor_id FK,UK
    date log_date UK
    tinyint doctor_present
    tinyint pharmacist_present
    tinyint driver_present
    bigint district_id FK
    bigint village_id FK
    decimal total_collection
  }
  device_reports {
    bigint id PK
    bigint partner_id FK
    bigint counsellor_id FK,UK
    date report_date UK
    enum bp_machine
    enum sugar_machine
    enum hemoglobin_machine
    enum weight_machine
  }
  staff_checkins {
    bigint id PK
    bigint partner_id FK
    bigint user_id FK,UK
    date check_date UK
    datetime checked_in_at
    bigint photo_attachment_id FK
    decimal latitude
    decimal longitude
  }
```

<details>
<summary><code>activities</code> (12 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `partner_id` | bigint | → `partners` |
| `created_by` | bigint | → `staff_profiles` |
| `type` | varchar |  |
| `village_id` | bigint | → `villages` |
| `district_id` | bigint | → `districts` |
| `state_id` | bigint | → `states` |
| `total_male` | int |  |
| `total_female` | int |  |
| `status` | enum | one of `DRAFT`,`SUBMITTED`; default 'DRAFT' |
| `created_at` | datetime |  |
| `venue` | VARCHAR(200) |  |

Also references: `districts`, `partners`, `staff_profiles`, `states`, `villages`

</details>

<details>
<summary><code>attendance_logs</code> (14 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `partner_id` | bigint | → `partners` |
| `counsellor_id` | bigint | → `staff_profiles` |
| `log_date` | date |  |
| `doctor_present` | tinyint | default 0 |
| `pharmacist_present` | tinyint | default 0 |
| `driver_present` | tinyint | default 0 |
| `district_id` | bigint | → `districts` |
| `village_id` | bigint | → `villages` |
| `total_collection` | decimal |  |
| `mmu_start_km` | decimal |  |
| `mmu_end_km` | decimal |  |
| `total_run_km` | decimal |  |
| `created_at` | datetime |  |

Unique: (counsellor_id, log_date)

Also references: `districts`, `partners`, `staff_profiles`, `villages`

</details>

<details>
<summary><code>device_reports</code> (9 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `partner_id` | bigint | → `partners` |
| `counsellor_id` | bigint | → `staff_profiles` |
| `report_date` | date |  |
| `bp_machine` | enum | one of `WORKING`,`NOT_WORKING`,`NA`,`PURCHASE_REQUESTED` |
| `sugar_machine` | enum | one of `WORKING`,`NOT_WORKING`,`NA`,`PURCHASE_REQUESTED` |
| `hemoglobin_machine` | enum | one of `WORKING`,`NOT_WORKING`,`NA`,`PURCHASE_REQUESTED` |
| `weight_machine` | enum | one of `WORKING`,`NOT_WORKING`,`NA`,`PURCHASE_REQUESTED` |
| `created_at` | datetime |  |

Unique: (counsellor_id, report_date)

Also references: `partners`, `staff_profiles`

</details>

<details>
<summary><code>staff_checkins</code> (8 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `partner_id` | bigint | → `partners` |
| `user_id` | bigint | → `users` |
| `check_date` | date |  |
| `checked_in_at` | datetime |  |
| `photo_attachment_id` | bigint | → `attachments`; nullable |
| `latitude` | decimal | nullable |
| `longitude` | decimal | nullable |

Unique: (user_id, check_date)

Also references: `attachments`, `partners`, `users`

</details>

## Medicine supply

```mermaid
erDiagram
  medicine_stock {
    bigint id PK
    bigint pharmacist_id FK,UK
    bigint medicine_id FK,UK
    int quantity
    datetime updated_at
  }
  medicine_requests {
    bigint id PK
    bigint partner_id FK
    varchar code UK
    bigint district_id FK
    enum status
    datetime requested_at
    datetime dispatched_at
    datetime delivered_at
  }
  medicine_request_items {
    bigint id PK
    bigint request_id FK
    bigint medicine_id FK
    int quantity
    VARCHAR(100) custom_medicine_name
    VARCHAR(20) dosage_form
    DECIMAL(9,2) dosage_mg
  }
  medicine_request_history {
    bigint id PK
    bigint request_id FK
    enum from_status
    enum to_status
    bigint changed_by FK
    datetime changed_at
  }
  medicine_requests ||--o{ medicine_request_items : "request_id"
  medicine_requests ||--o{ medicine_request_history : "request_id"
```

<details>
<summary><code>medicine_stock</code> (5 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `pharmacist_id` | bigint | → `staff_profiles` |
| `medicine_id` | bigint | → `medicines` |
| `quantity` | int | default 0 |
| `updated_at` | datetime |  |

Unique: (pharmacist_id, medicine_id)

Also references: `medicines`, `staff_profiles`

</details>

<details>
<summary><code>medicine_requests</code> (8 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `partner_id` | bigint | → `partners` |
| `code` | varchar |  |
| `district_id` | bigint | → `districts` |
| `status` | enum | one of `REQUESTED`,`DISPATCHED`,`DELIVERED`; default 'REQUESTED' |
| `requested_at` | datetime |  |
| `dispatched_at` | datetime | nullable |
| `delivered_at` | datetime | nullable |

Unique: (code)

Also references: `districts`, `partners`, `states`, `users`

</details>

<details>
<summary><code>medicine_request_items</code> (7 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `request_id` | bigint | → `medicine_requests` |
| `medicine_id` | bigint | → `medicines` |
| `quantity` | int |  |
| `custom_medicine_name` | VARCHAR(100) |  |
| `dosage_form` | VARCHAR(20) |  |
| `dosage_mg` | DECIMAL(9,2) |  |

Also references: `medicines`

</details>

<details>
<summary><code>medicine_request_history</code> (6 columns)</summary>

| Column | Type | Notes |
| --- | --- | --- |
| `id` | bigint | primary key |
| `request_id` | bigint | → `medicine_requests` |
| `from_status` | enum | nullable; one of `REQUESTED`,`DISPATCHED`,`DELIVERED` |
| `to_status` | enum | one of `REQUESTED`,`DISPATCHED`,`DELIVERED` |
| `changed_by` | bigint | → `users` |
| `changed_at` | datetime |  |

Also references: `users`

</details>

## Rules the database enforces

- Foreign keys are real InnoDB constraints; a few circular ones are added at the end of the SQL file.
- Usernames are unique per partner; refresh tokens and captcha answers are stored only as SHA-256 hashes.
- `patients.national_id_enc` holds the Aadhaar number encrypted with AES-256-GCM (key in `NATIONAL_ID_KEY`); only the last 4 digits are stored in clear for display.
- Business rules that span tables (case submit, delivery, stock deduction, medicine-request transitions) run inside DB transactions in `app/Services`, and are idempotent.

## Migrations

| File | What it does |
| --- | --- |
| `2026_12_01_000001_create_jubicare_schema.php` | Loads `database/sql/schema.mysql.sql` (all core tables) |
| `2026_12_01_000002_create_personal_access_tokens_table.php` | Sanctum access tokens |
| `2026_12_02_000001_add_old_app_parity.php` | Terms acceptance, activity venue, requisition dosage and custom medicine, `staff_checkins` |
| `2026_12_03_000001_create_stored_files_table.php` | `stored_files` for `UPLOADS_DISK=database` (hosts with a wiped disk) |

