# API overview

All endpoints are served from the same Laravel origin under `/api`. Successful list/search endpoints return JSON.

## Public endpoints

- `GET /api/faculty?q=&university_id=&department_id=&expertise=&page=` — paginated faculty search (10 per page).
- `GET /api/faculty/{id}` — faculty profile.
- `GET /api/universities` — universities.
- `GET /api/departments?university_id=` — departments, optionally filtered by university.
- `GET /api/courses?university_id=` — courses, optionally filtered by university.

## Authentication

- `GET /api/me` — current admin session.
- `POST /api/login` — JSON body: `username`, `password`.
- `POST /api/logout` — end current session.

The frontend must use the same origin and include credentials. Laravel's web middleware issues and validates the CSRF token.

## Admin-only endpoints

- `POST /api/faculty`
- `POST /api/faculty/{id}` with `_method=PUT` for multipart updates
- `DELETE /api/faculty/{id}`
- `POST|PUT|DELETE /api/universities[/{id}]`
- `POST|PUT|DELETE /api/departments[/{id}]`
- `POST|PUT|DELETE /api/courses[/{id}]`

Faculty create/update fields: `full_name`, `email`, `title`, `expertise`, `department_id`, optional `course_ids[]`, optional `photo` (JPG/PNG, maximum 1 MB). `remove_photo=1` removes the current photo.

Validation errors return HTTP 422 with `message` and `errors`. Unauthenticated admin writes return 401. Deletion blocked by linked records returns 409.
