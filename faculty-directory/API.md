# API contract (Laravel)

The front end calls only these endpoints (see `js/api.js`). All responses are JSON.
Field names match the database columns in SRS section 6.1.

## Setup
1. Copy the HTML files, `css/` and `js/` into Laravel's `public/` folder (same origin, so no CORS).
2. Add `Route::get('/', fn () => redirect('/index.html'));` in `routes/web.php`.
3. Define the routes below in `routes/web.php` under the `api` prefix (they need the session and CSRF
   middleware). Do not use `routes/api.php`, which is stateless by default.
4. In `js/config.js` set `USE_MOCK: false`. Then delete `js/mock.js` and its `<script>` tags.
   `API_BASE` is `/api`; change it if the app is not at the domain root.

## Auth (FR9 to FR12)
| Method | Path | Body | Success |
|---|---|---|---|
| GET | /api/me | | 200 `{"username"}` or 401 |
| POST | /api/login | `{"username","password"}` | 200 `{"username"}`; wrong details: 401 with one general message |
| POST | /api/logout | | 204 |

- Do not put the `auth` middleware on `/api/me`; return the 401 yourself, so the CSRF cookie is still set on first visit.
- The front end reads the `XSRF-TOKEN` cookie and sends `X-XSRF-TOKEN`.
- Login uses `username` against the `admin` table with `password_hash` (override `getAuthPassword()`).
- `SESSION_LIFETIME=30` (NFR7).

## Public (GET)
- `/api/universities` → `[{university_id, name, city, website}]`
- `/api/departments?university_id=` → `[{department_id, name, university_id}]`
- `/api/courses?university_id=` → `[{course_id, code, name, university_id}]`
- `/api/faculty?q=&university_id=&department_id=&expertise=&page=` → 10 per page.
  `q` matches faculty name, course name or course code. `expertise` is a partial match.
  `{"data":[Faculty], "current_page":1, "last_page":2, "total":12}`
  (Laravel's `paginate(10)` already returns these keys.)
- `/api/faculty/{id}` → `Faculty`, or 404 with a `message`

```json
{
  "faculty_id": 1, "full_name": "...", "email": "...", "title": "Lecturer",
  "expertise": "Databases", "photo_url": null, "department_id": 1,
  "department": {"department_id": 1, "name": "...", "university_id": 1},
  "university": {"university_id": 1, "name": "..."},
  "courses": [{"course_id": 1, "code": "CS101", "name": "..."}]
}
```
`university` must be added to the response (it comes through the department).
`photo_url` must be a URL the browser can open (`Storage::url(...)`), or null.

## Admin only (401 if not logged in)
| Method | Path | Body |
|---|---|---|
| POST | /api/faculty | multipart |
| PUT | /api/faculty/{id} | multipart, sent as POST with `_method=PUT` |
| DELETE | /api/faculty/{id} | |
| POST, PUT, DELETE | /api/universities[/{id}] | `{name, city, website}` |
| POST, PUT, DELETE | /api/departments[/{id}] | `{name, university_id}` |
| POST, PUT, DELETE | /api/courses[/{id}] | `{code, name, university_id}` |

Faculty fields: `full_name, email, title, expertise, department_id, course_ids[], photo` (file), `remove_photo`.
If no `course_ids[]` is sent, the faculty member has no courses (`sync([])`).

## Errors
| Code | When | Body |
|---|---|---|
| 401 / 419 | session ended or CSRF expired | `{"message"}` |
| 404 | record not found | `{"message"}` |
| 409 | delete blocked (FR22, BR6) | `{"message"}` |
| 422 | validation | `{"message", "errors": {"email": ["..."]}}` (Laravel default) |

## The server must enforce
The front end checks are for convenience only. Anyone can call the API directly.
- Admin-only writes (FR11, BR1)
- Required fields, email format and unique email (FR16, BR4)
- Courses belong to the faculty member's university, and moves that would break this are rejected (BR5)
- Unique university name, department name per university, course code per university
- Block deleting a university or department with linked records (FR22, BR6)
- Delete course links with a faculty member or course (FR18)
- Photo: validate type and size (the front end allows JPG/PNG up to 1 MB)
