# Social App (PHP + MySQL)

Production-style MVC scaffold implementing:

- Secure authentication (`password_hash` / `password_verify`, session regeneration)
- Feed, post creation, comments, reactions, moderation queue
- Fulltext search with relevance ranking
- NSFW filtering based on user preference
- CSRF middleware and upload hardening

## Setup

1. Create database and tables:
   - Import `sql/schema.sql`
2. Point your web server to `social-app/public`
   - Open `/` in the browser for the starter main page (includes register/login forms).
3. Set DB env vars if needed:
   - `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`
4. Ensure PHP session flags are enabled in `php.ini`:
   - `session.cookie_httponly = 1`
   - `session.cookie_secure = 1`
   - `session.use_strict_mode = 1`

## Endpoints

- `GET /` (main page with starter register/login forms)
- `GET /csrf`
- `POST /register`
- `POST /login`
- `POST /logout`
- `POST /post`
- `GET /feed`
- `GET /search?q=...`
- `POST /comment`
- `POST /admin/post/delete`
- `GET /admin/reports`

## Security Notes

- Uses prepared statements (`PDO`)
- Uploads validated by MIME + size and random filenames
- Upload execution disabled via `public/uploads/.htaccess`
- CSP and `X-Frame-Options` headers in front controller
