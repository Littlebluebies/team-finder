# Team Finder — Handoff (Day 1–5)

## อัปเดตหลัง Day 5 (2026-11-09 – 2026-12-01)

ส่วนนี้แทนที่ข้อมูลที่ขัดกันด้านล่าง (ด้านล่างคือสถานะ ณ Day 5)

- Notification: in-app (`/me/notifications` + badge), อีเมล และ LINE push สำหรับมีผู้สมัคร/ตอบรับ/ปฏิเสธ; เชื่อม LINE ผ่าน LINE Login; retry ด้วย `php yii notification/retry` (ข้ามแถวที่อายุไม่ถึง 2 นาที กันส่งซ้ำกับ request ต้นทาง) — spec/plan: `docs/superpowers/*/2026-11-09-notifications*`
- Rate limit (auth 5/นาที, อื่น 120/นาที ต่อ IP) และ `POST /api/auth/logout` revoke token ฝั่ง server; API รวม 21 endpoint ใน `docs/api.md`
- Deploy บน Railway แล้ว (branch `feat/deploy-railway`): `Dockerfile` + `docker/entrypoint.sh` (migrate, php-fpm, retry loop) + `docker/nginx.conf` (`YII_ENV=prod`, client IP จาก `X-Real-IP`) — ขั้นตอนและกับดักทั้งหมดอยู่ใน `docs/deploy.md`
- ตรวจบน production แล้ว: สมัคร, โพสต์, สมัครเข้าโพสต์, เชื่อม LINE, LINE push ส่งครั้งเดียวพร้อมลิงก์ถูกต้อง
- อีเมลบน Railway ใช้ไม่ได้ (plan ปิด SMTP) — ไม่ตั้ง `MAIL_DSN`; การส่งอีเมลมี timeout 5 วินาที จึงไม่ทำให้ request ค้าง
- Smoke tests รันต่อกันได้ (`helpers.php` ล้างตัวนับ rate limit; `post_smoke` ไม่พังเพราะโพสต์จริงใน DB); เพิ่ม `config_env_smoke.php`, `mail_timeout_smoke.php`
- ข้อจำกัดเดิมที่แก้แล้ว: logout ไม่ revoke token, ไม่มีแจ้งเตือน, ไม่มี rate limit, ยังไม่ deploy
- โปรไฟล์ มทร.ธัญบุรี: คณะเลือกจาก 12 คณะ (`backend/config/faculties.php`, `GET /api/faculties`), สาขาพิมพ์เองพร้อมคำแนะนำ, ชั้นปี 1–5 (5 = ปี 5 ขึ้นไป); เจ้าของโพสต์เห็นคณะ/สาขา/ชั้นปีของผู้สมัคร
- กฎใบสมัคร: ตอบรับเกิน `slots` ไม่ได้ (409, lock แถว post); ครบ `slots` แล้วใบสมัคร pending ที่เหลือถูก reject อัตโนมัติ
- Validation: รายละเอียดโพสต์ ≤ 5000, ข้อความใบสมัคร ≤ 1000, เดดไลน์ห้ามย้อนหลัง; test ใช้ `futureDate()` แทนวันที่ตายตัว
- topbar โหลดชื่อผู้ใช้จาก `/api/me` หลัง reload แล้ว
- Feed แบ่งหน้า (`?page=`, หน้าละ 20, ปุ่ม "โหลดเพิ่ม"); skills/accepted/pending ใช้ eager loading ไม่มี N+1 (`feed_queries_smoke.php`)
- ยืนยันอีเมลด้วยรหัส 6 หลัก (`services/EmailVerification.php`, `POST /api/me/email/code|verify`, หน้า `/verify-email`): ยังไม่ยืนยัน = ดูได้แต่โพสต์/สมัครไม่ได้ (403); บัญชีเดิมต้องยืนยันด้วย; ส่งผ่าน Brevo HTTPS API (`MAIL_DSN=brevo+api://...`)
- ยังเหลือ: แก้ไข/ลบโพสต์, ทดสอบกับผู้ใช้จริง 3–5 คน

วันที่ตรวจ: 2026-11-08  
ขอบเขต: เฉพาะสิ่งที่ implement และตรวจแล้วจริงถึง Day 5

## สิ่งที่ใช้งานได้

### API (14 endpoints)

| Method | Path | Auth | Success |
| --- | --- | --- | --- |
| POST | `/api/auth/register` | ไม่ต้อง | `201` + token + user |
| POST | `/api/auth/login` | ไม่ต้อง | `200` + token ใหม่ + user |
| GET | `/api/skills` | ไม่ต้อง | `200` + array 6 ทักษะ |
| POST | `/api/posts` | Bearer | `201` + post |
| GET | `/api/posts` | Bearer | `200` + feed (กรอง `skill/category/q`, `include_closed`) |
| GET | `/api/posts/{id}` | Bearer | `200` + post + `is_owner`/`viewer_application`, `404` ถ้าไม่พบ |
| POST | `/api/posts/{id}/applications` | Bearer | `201` + application, `409` ซ้ำ, `422` เงื่อนไขไม่ผ่าน |
| GET | `/api/posts/{id}/applications` | Bearer (owner) | `200` + รายการใบสมัคร, `403` ถ้าไม่ใช่ owner |
| PATCH | `/api/applications/{id}` | Bearer (owner) | `200` + application, `409` ถ้าประมวลผลแล้ว |
| PATCH | `/api/posts/{id}` | Bearer (owner) | `200` + post ที่ปิดรับแล้ว |
| GET | `/api/me` | Bearer | `200` + โปรไฟล์ตัวเอง |
| PUT | `/api/me` | Bearer | `200` + โปรไฟล์ที่แก้แล้ว |
| GET | `/api/me/posts` | Bearer | `200` + โพสต์ของฉัน + `pending_count` |
| GET | `/api/me/applications` | Bearer | `200` + ใบสมัครของฉัน |

Contract ฉบับเต็มอยู่ที่ [`docs/api.md`](api.md)

### Application flow

- สมัครได้ครั้งเดียวต่อโพสต์; `user_id` มาจาก token, client ส่งไม่ได้
- สมัครโพสต์ตัวเอง, โพสต์ที่ปิดแล้ว หรือโพสต์ที่เลย `deadline` ได้ `422`
- owner เห็นรายชื่อผู้สมัครและ accept/reject ได้เท่านั้น; คนอื่นได้ `403`
- accept แล้วจำนวน `accepted` ครบ `slots` → post เปลี่ยนเป็น `closed` ใน transaction เดียวกัน
- LINE ID: owner เห็น `applicant.line_id` เฉพาะ accepted; ผู้สมัครเห็น `owner.line_id` เฉพาะเมื่อใบสมัครตัวเอง accepted; pending/rejected ไม่มี key `line_id`
- Feed กรองด้วย `skill`, `category`, `q` และ `include_closed=1`; `accepted_count` ใช้แสดง "รับแล้ว x/y"

### Frontend routes

| Route | พฤติกรรม |
| --- | --- |
| `/` | feed + ตัวกรองทักษะ/ประเภท/คำค้น (ต้องมี token) |
| `/posts/new` | ฟอร์มสร้างโพสต์ (ต้องมี token) |
| `/posts/:id` | รายละเอียดโพสต์, ฟอร์มสมัคร, สถานะใบสมัคร; owner เห็นรายชื่อผู้สมัคร + accept/reject + ปิดรับ |
| `/me` | โปรไฟล์ของฉัน + แก้ไขโปรไฟล์/ทักษะ |
| `/me/posts` | โพสต์ของฉัน รวมที่ปิดแล้ว + จำนวนรอตอบ |
| `/me/applications` | ใบสมัครของฉัน + LINE ID เจ้าของเมื่อ accepted |
| `/login` | ฟอร์มเข้าสู่ระบบ, 401 แสดงข้อความไทยในฟอร์ม |
| `/register` | ฟอร์มสมัคร + เลือกทักษะจาก API จริง |
| อื่น ๆ | redirect ไป `/` หรือ `/login` ตามสถานะ token |

เมื่อมี token จะแสดง topbar พร้อมเมนูกระดาน/โพสต์ของฉัน/ใบสมัครของฉัน/โปรไฟล์ และปุ่มออกจากระบบ

### Production artifacts

- [`deploy/nginx.conf.example`](../deploy/nginx.conf.example) — Nginx 1 domain: SPA + `/api/` ไป PHP-FPM, HTTPS, SPA fallback
- [`docs/deploy.md`](deploy.md) — ขั้นตอนติดตั้ง, ตั้ง DB, build frontend, HTTPS, อัปเดต, backup และ checklist
- `backend/web/index.php` อ่าน `YII_ENV`/`YII_DEBUG` จาก `$_SERVER` หรือ environment แล้ว; production config ส่ง `prod` + `0` ผ่าน FastCGI

## สภาพแวดล้อมที่ตรวจ

- PHP 8.2.12 (CLI, `pdo_mysql` เปิด)
- Composer 2.10.2
- Yii 2.0.55
- MariaDB 10.4.32 ที่ `127.0.0.1:3306`
- Node 20.20.2, npm 10.8.2
- Backend ทำงานที่ `http://localhost:8080`
- Frontend dev server ใช้ Vite default `http://localhost:5173`

## Schema จริง — 6 ตาราง

ทุกตารางเป็น `InnoDB`, `utf8mb4`, `utf8mb4_unicode_ci` สร้างโดย `backend/migrations/m261107_000001_create_team_finder_schema.php` ไม่มีการเปลี่ยน schema ใน Day 2

### `user`

| Column | Type | Constraints |
| --- | --- | --- |
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT |
| `email` | VARCHAR(190) | NOT NULL, unique `uq_user_email` |
| `password_hash` | VARCHAR(255) | NOT NULL |
| `display_name` | VARCHAR(100) | NOT NULL |
| `faculty` | VARCHAR(150) | NOT NULL |
| `major` | VARCHAR(150) | NOT NULL |
| `year` | TINYINT UNSIGNED | NOT NULL, CHECK 1–8 (`ck_user_year`) |
| `line_id` | VARCHAR(50) | NOT NULL |
| `bio` | TEXT | NULL |
| `access_token_hash` | CHAR(64) | NULL, unique `uq_user_access_token_hash` |
| `access_token_expires_at` | DATETIME | NULL |
| `created_at` | DATETIME | NOT NULL, DEFAULT `CURRENT_TIMESTAMP` |

### `skill`

| Column | Type | Constraints |
| --- | --- | --- |
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT |
| `name` | VARCHAR(100) | NOT NULL, unique `uq_skill_name` |

Seed เรียงตาม `id`: 1 `ตัดต่อ`, 2 `เขียนเว็บ`, 3 `ถ่ายภาพ`, 4 `UI/UX`, 5 `เขียนคอนเทนต์`, 6 `วิเคราะห์ข้อมูล`

### `user_skill`

| Column | Type | Constraints |
| --- | --- | --- |
| `user_id` | INT UNSIGNED | NOT NULL, PK ร่วม |
| `skill_id` | INT UNSIGNED | NOT NULL, PK ร่วม |

- PK `(user_id, skill_id)`
- index `idx_user_skill_skill (skill_id)`
- FK `user_id` → `user.id` ON DELETE CASCADE ON UPDATE CASCADE
- FK `skill_id` → `skill.id` ON DELETE CASCADE ON UPDATE CASCADE

### `post`

| Column | Type | Constraints |
| --- | --- | --- |
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT |
| `owner_id` | INT UNSIGNED | NOT NULL, index `idx_post_owner` |
| `title` | VARCHAR(200) | NOT NULL |
| `description` | TEXT | NOT NULL |
| `category` | VARCHAR(20) | NOT NULL, CHECK `course` / `contest` / `personal` |
| `slots` | SMALLINT UNSIGNED | NOT NULL, CHECK > 0 |
| `deadline` | DATE | NOT NULL |
| `status` | VARCHAR(10) | NOT NULL, DEFAULT `open`, CHECK `open` / `closed` |
| `created_at` | DATETIME | NOT NULL, DEFAULT `CURRENT_TIMESTAMP` |

FK `owner_id` → `user.id` ON DELETE RESTRICT ON UPDATE CASCADE

### `post_skill`

| Column | Type | Constraints |
| --- | --- | --- |
| `post_id` | INT UNSIGNED | NOT NULL, PK ร่วม |
| `skill_id` | INT UNSIGNED | NOT NULL, PK ร่วม |

- PK `(post_id, skill_id)`
- index `idx_post_skill_skill (skill_id)`
- FK `post_id` → `post.id` CASCADE/CASCADE
- FK `skill_id` → `skill.id` CASCADE/CASCADE

### `application`

| Column | Type | Constraints |
| --- | --- | --- |
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT |
| `post_id` | INT UNSIGNED | NOT NULL |
| `user_id` | INT UNSIGNED | NOT NULL |
| `message` | TEXT | NOT NULL |
| `status` | VARCHAR(10) | NOT NULL, DEFAULT `pending`, CHECK `pending` / `accepted` / `rejected` |
| `created_at` | DATETIME | NOT NULL, DEFAULT `CURRENT_TIMESTAMP` |

- unique `uq_application_post_user (post_id, user_id)`
- index `idx_application_user (user_id)`
- FK `post_id` → `post.id` RESTRICT/CASCADE
- FK `user_id` → `user.id` RESTRICT/CASCADE

## Auth, token, password และ LINE ID

- Token ดิบ 64 ตัวอักษรจาก `Yii::$app->security->generateRandomString(64)`; เก็บเฉพาะ `hash('sha256', $token)` ใน `access_token_hash`
- อายุ 7 วัน = 604800 วินาที; คำนวณด้วย `date()` ของแอป timezone `Asia/Bangkok`
- Protected endpoint ใช้ `yii\filters\auth\HttpBearerAuth`; token หาย/ผิด/หมดอายุได้ `401`
- Register ใช้ `generatePasswordHash()` และ login ใช้ `validatePassword()`; ไม่มี plaintext password
- Login สำเร็จทุกครั้งออก token ใหม่ทับ token เดิม; token เดิมใช้ไม่ได้ทันที
- `POST /api/posts` derives `owner_id` จาก token; `POST /api/posts/{id}/applications` derives `user_id` จาก token; `PUT /api/me` แก้ได้เฉพาะ user ของ token
- Feed ไม่คืน `line_id` ของใครทั้งสิ้น
- Detail คืน `owner.line_id` เฉพาะเมื่อใบสมัครของผู้เรียกสถานะ `accepted`
- Owner list คืน `applicant.line_id` เฉพาะใบสมัครที่ `accepted`
- `GET /api/me` และ `PUT /api/me` คืน `line_id` ของเจ้าของบัญชีเท่านั้น
- `GET /api/me/applications` คืน `post.owner.line_id` เฉพาะใบสมัครที่ `accepted`
- Pending/rejected/ไม่มีใบสมัคร: ไม่มี key `line_id` เลย
- Response register/login คืน `line_id` ของเจ้าของบัญชีเท่านั้น
- Logout ฝั่งเว็บล้าง `localStorage` key `team_finder_token` เท่านั้น ไม่มี server-side revoke
- API เป็น stateless: `enableSession = false`, `enableCsrfCookie = false`

## คำสั่งที่รันจริงและผล

### Backend (จาก `backend`)

| Command | ผล |
| --- | --- |
| `php tests/schema_smoke.php` | PASS 6 บรรทัด: tables, seed, email uniqueness, application uniqueness, foreign keys, constraints; `Schema smoke test passed`; exit 0 |
| `php tests/auth_model_smoke.php` | `Auth model smoke test passed`; exit 0 |
| `php tests/api_smoke.php` | `API smoke test passed`; exit 0 |
| `php tests/post_smoke.php` | `Post smoke test passed`; exit 0 |
| `php tests/application_smoke.php` | `Application smoke test passed`; exit 0 |
| `php tests/me_smoke.php` | `Me smoke test passed`; exit 0 |
| `php -l` กับไฟล์ PHP 28 ไฟล์ใน `controllers`, `models`, `config`, `migrations`, `tests`, `web` | `No syntax errors detected` ทุกไฟล์; 0 failures |

`post_smoke.php` ตรวจ: 401 เมื่อไม่มี/ใช้ token ผิด, create 201 และ owner มาจาก token, `status=open`, title/deadline/skills ตรง, ไม่มี `owner.line_id` หลุด, 422 สำหรับ title หาย/category ผิด/slots 0/skill ซ้ำ, 400 สำหรับ JSON เสีย, feed 200 เรียงใหม่สุดก่อน, filter `category`/`skill`/`skill` ซ้ำ/`q`, `include_closed=1`, `accepted_count`, โพสต์เลย deadline ถือว่าปิดและสมัครไม่ได้, detail 200, 404 สำหรับ id ที่ไม่มี, 404 สำหรับ bare path `/post/index`, และ 404 สำหรับ `DELETE /api/posts`

`application_smoke.php` ตรวจ: 401 ทุก application endpoint, apply 201, duplicate 409, own post 422, message หาย 422, non-owner list/update 403, owner list 200, detail `is_owner`/`viewer_application`, pending ไม่มี `line_id`, accept 200 + auto-close เมื่อ slots ครบ, accepted เห็น `line_id` ทั้งสองฝั่ง, reject ไม่มี `line_id`, apply โพสต์ปิด 422, close post idempotent 200, unknown post/application 404, malformed JSON 400

`me_smoke.php` ตรวจ: 401 ทุก `/api/me*`, `GET /me` 200, `PUT /me` 200 + แทนที่ทักษะ, 422 year ผิด/display_name หาย/skill ไม่มีจริง, 400 JSON เสีย, `/me/posts` 200 + `pending_count` + โพสต์ปิดยังอยู่, `/me/applications` 200 + owner `line_id` เฉพาะ accepted และไม่หลุดตอน pending/rejected

### Frontend (จาก `frontend`)

| Command | ผล |
| --- | --- |
| `npm run lint` | `oxlint` ไม่มี error/warning; exit 0 |
| `npm run build` | Vite 8.3.6, 39 modules transformed, `built in 181ms`; `dist/index.html` 0.53 kB, CSS 5.84 kB, JS 290.37 kB; exit 0 |

### HTTP ที่ตรวจซ้ำในรอบ handoff

| Request | ผล |
| --- | --- |
| `GET /api/skills` | 200, JSON 6 ทักษะเรียงถูก |
| `GET /api/posts` ไม่มี token | 401 |
| `GET /skill/index` | 404 เพราะ `enableStrictParsing` เปิดแล้ว |
| `GET /api/posts/999999` ไม่มี token | 401 (auth ทำงานก่อนตรวจ resource) |
| `GET /api/posts/999999` พร้อม token | 404 (ตรวจใน `post_smoke.php`) |

หลังรัน smoke tests: `user` = 1 (demo account), `post` = 1 (โพสต์ที่ผู้ใช้สร้างเอง ไม่ใช่ข้อมูลจาก test), `application` = 0

### Secret และ source scan

- `frontend` มีเฉพาะ `.env.example`; ไม่มี `.env` จริง
- `backend/config/db-local.php` มีอยู่จริงแต่ SHA-256 เท่ากับ `db-local.example.php` (placeholder ไม่มี secret)
- ไม่พบ pattern `sk-*`, `AIza*`, `ghp_*`, `AKIA*`, private key หรือ registry token
- Source scan `backend/controllers`, `backend/models`, `backend/config`, `backend/migrations`, `backend/tests`, `backend/web`, `frontend/src` สำหรับ `console.log`, `console.debug`, `dangerouslySetInnerHTML`: ไม่พบ match
- `.gitignore` ยัง ignore `backend/config/db-local.php`, `.env`, `backend/vendor/`, `backend/runtime/*`, `frontend/node_modules/`, `frontend/dist/`

## Browser flows ที่เคยทดสอบจริง

Day 1 (Task 6 reviewer รัน Chromium จริงกับ backend + Vite dev server):

- routing ระหว่าง `/`, `/login`, `/register`
- เปิด `/` โดยไม่มี token → ไป `/login`
- Logout → ล้าง token → ไป `/login`
- Reload ขณะมี token → หน้า `/` แสดงสถานะล็อกอินแบบไม่ระบุชื่อ (เพราะยังไม่มี `/api/me`)
- Login รหัสผิด → 401 → ข้อความไทย `อีเมลหรือรหัสผ่านไม่ถูกต้อง` ไม่เกิด redirect loop
- สมัครด้วย email ซ้ำ → 422 → error แสดงใต้ช่อง email
- เดินด้วย keyboard ผ่าน controls ทั้งหมดได้ และมี focus ring
- ความกว้าง 375px → ไม่มี horizontal overflow

Day 2 frontend (feed/create/detail) ยังไม่ได้รัน browser flow ในรอบนี้; ตรวจด้วย `npm run lint`, `npm run build`, `post_smoke.php` และ HTTP จริงเท่านั้น

Day 3 (apply/owner list/accept/reject/close) ยังไม่ได้รัน browser flow เช่นกัน; ตรวจด้วย `application_smoke.php`, `npm run lint` และ `npm run build`

Day 4 (feed filter, `/me`, `/me/posts`, `/me/applications`) ยังไม่ได้รัน browser flow ในรอบนั้น; ตรวจด้วย `post_smoke.php`, `me_smoke.php`, `npm run lint` และ `npm run build`

Day 5 รัน browser flow จริงครบวงจรบน Chromium กับ backend `:8080` และ Vite `:5173` โดยใช้ผู้ใช้ชั่วคราว 2 บัญชีและโพสต์ชั่วคราว 2 โพสต์ (ลบข้อมูลทดสอบออกหลังจบ):

- register ผ่านฟอร์มจริง 2 บัญชี (owner + applicant) สำเร็จ และ topbar แสดงชื่อผู้ใช้
- feed โหลดโพสต์จริง, กรองด้วย `q` แล้วเหลือเฉพาะโพสต์ที่ตรง, คำค้นที่ไม่ตรงแสดง empty state, ปุ่มล้างตัวกรองกลับมาแสดงรายการปกติ
- สร้างโพสต์ผ่านฟอร์มจริง (category `contest`, 2 slots, deadline, 2 skills) → redirect ไป `/posts/44` พร้อมป้าย “โพสต์ของคุณ”
- applicant สมัครโพสต์ → detail แสดง “สถานะใบสมัครของคุณ: รอการตอบรับ”, `/me/applications` แสดงสถานะ pending และ **ไม่แสดง** LINE ID เจ้าของ
- owner เห็น “ผู้สมัคร (1)” พร้อมปุ่มตอบรับ/ปฏิเสธ และ **ไม่เห็น** LINE ID ผู้สมัครตอน pending; กดตอบรับแล้วเห็น `LINE: e2e.applicant.line`
- applicant เปิด `/me/applications` อีกครั้ง: ใบสมัคร accepted แสดง `LINE: e2e.owner.line`
- สร้างโพสต์ที่สอง → applicant สมัคร → owner กดปฏิเสธ → ทั้งฝั่ง owner และ `/me/applications` แสดง “ไม่ได้รับเลือก” และไม่มี LINE ID
- owner กด “ปิดรับสมัคร” → หลัง reload ป้ายเปลี่ยนเป็น “ปิดรับ”, ปุ่มปิดหาย, DB `post.status=closed`
- `/me` แสดงโปรไฟล์จริง, แก้ bio ผ่านฟอร์มแล้วบันทึกสำเร็จ; `/me/posts` แสดง `รอตอบ 1` และ `รับแล้ว 0/2`
- console ไม่มี error/warning; ข้อมูลทดสอบถูกลบจนเหลือ demo user 1 คน, post 22, application 0

## ไฟล์ที่เป็น local-only และไม่ควร commit

| Path | เหตุผล / ignore rule |
| --- | --- |
| `backend/config/db-local.php` | credential เครื่องตัวเอง; `.gitignore` บรรทัด `backend/config/db-local.php` |
| `backend/vendor/` | Composer dependencies |
| `backend/runtime/*` | runtime cache/log (ยกเว้น `.gitignore` ในโฟลเดอร์) |
| `backend/web/assets/*` | generated assets (ยกเว้น `.gitignore`) |
| `frontend/node_modules/` | npm dependencies |
| `frontend/dist/` | production build output |
| `.env`, `.env.*` | secrets; อนุญาตเฉพาะ `.env.example` |
| `*.log`, `.DS_Store`, `Thumbs.db` | local/system files |

ไฟล์ที่ commit ได้: `backend/config/db-local.example.php`, `frontend/.env.example` (placeholder เท่านั้น)

## ข้อจำกัดที่รู้อยู่

- `/api/me` มีแล้ว แต่ frontend ยังไม่เรียกตอนเริ่มแอป; หลัง reload topbar ยังไม่แสดงชื่อจนกว่าจะเปิดหน้า `/me`
- Token เก็บใน `localStorage`; ถ้า token หมดอายุระหว่างใช้งาน จะรู้เมื่อมี request ที่ใช้ token
- Logout ไม่ revoke token ฝั่ง server; token เดิมยังใช้ได้จนหมดอายุ 7 วัน
- ใบสมัครที่ rejected ไม่สามารถสมัครโพสต์เดิมซ้ำได้เพราะ unique constraint; ยังไม่มี flow ให้ owner เปลี่ยนคำตัดสิน
- ยังไม่มีการแจ้งเตือนเมื่อมีผู้สมัครหรือเมื่อใบสมัครถูกตอบรับ
- Feed มี filter `skill/category/q` และ `include_closed` แล้ว แต่ยังไม่มี pagination
- ยังไม่มีแก้ไข/ลบโพสต์; การปิดโพสต์ทำได้อย่างเดียว
- อ่าน feed/detail ต้องมี token; ยังไม่มี public read
- ไม่มี rate limit, lockout, email verification, password reset
- Validation message จาก backend เป็นภาษาอังกฤษและแสดงใต้ช่องตามที่ส่งมา; ข้อความระดับฟอร์มเป็นภาษาไทย
- ไม่มี CORS; development ใช้ Vite proxy และ production ใช้ Nginx origin เดียวกันตาม `docs/deploy.md`
- `YII_ENV`/`YII_DEBUG` อ่านจาก environment/FastCGI แล้ว ค่าเริ่มต้น development คือ `dev` + debug เปิด; production config ตั้ง `prod` + debug ปิด
- ยังไม่ได้ deploy บน server/domain จริง; มีเพียง config ตัวอย่างและคู่มือที่ยังไม่ผ่านการรันจริง (เครื่อง dev ไม่มี Nginx จึงยังไม่ได้รัน `nginx -t`)
- ยังไม่ได้ทดสอบกับผู้ใช้จริง 3–5 คน
- `enableStrictParsing` เปิดแล้ว: เฉพาะ path ใน `docs/api.md` เท่านั้น; bare controller path คืน 404
- Response เป็น JSON ตาม contract เมื่อ client ส่ง `Accept: application/json`; Yii ยัง negotiate เป็น XML สำหรับ `Accept: application/xml` หรือ Accept แบบ browser ซึ่ง XML ไม่อยู่ใน contract
- MariaDB session timezone เป็น `SYSTEM`; แอปใช้ `Asia/Bangkok` และเวลาที่ตรวจตรงกัน แต่ `created_at` มาจาก DB `CURRENT_TIMESTAMP` จึงควรระวังถ้าย้ายเครื่อง/ตั้ง DB timezone ต่าง
- `frontend/README.md` ยังเป็น template ของ Vite; ใช้ `README.md` ที่ root เป็นหลัก
- ไฟล์ template ที่ยังไม่ใช้ (`src/assets/hero.png`, `react.svg`, `vite.svg`, `public/icons.svg`) ยังอยู่
- มี demo user `demo@teamfinder.local` ใน local DB สำหรับลองใช้งาน (ไม่ใช่ seed ใน migration และไม่ควรใช้ใน production)

## สิ่งที่อยู่นอกรอบ Day 5

- Deploy จริงบน server/domain (ต้องมี server, domain และ credential จากผู้ใช้)
- ทดสอบกับผู้ใช้จริง 3–5 คน
- Notification, chat, admin, profile image
- Rate limit, lockout, email verification, password reset

## งานถัดไป

1. Deploy ตาม `docs/deploy.md` บน server จริง แล้วรัน smoke test และ browser flow ซ้ำบน HTTPS
2. ลบ demo user ออกจาก production และตั้ง backup ฐานข้อมูลรายวัน
3. ทดสอบกับผู้ใช้จริง 3–5 คน เก็บปัญหา UI/UX แล้วแก้รอบถัดไป
4. ถ้าเปิดสาธารณะ ควรเพิ่ม rate limit และ email verification ก่อน

## สถานะ Git

- Repository: `https://github.com/Littlebluebies/team-finder.git`
- Branch หลัก: `main`
- Day 4 commit: `9a761bd` (`feat: Day 4 feed filters, profile and my posts/applications`) push แล้ว
- Day 5 ยังไม่ commit
- ดู commit hash ล่าสุดได้จาก `git log --oneline -1` หรือหน้า repository
- การกระทำกับ Git ทุกชนิดหลังจากนี้ต้องได้รับการยืนยันใหม่จากผู้ใช้ก่อน
