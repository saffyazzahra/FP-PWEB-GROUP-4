# Campus Lost & Found

A peer-to-peer web platform for reporting, browsing, and claiming lost or found items on campus — with location pinning, in-app messaging, and a secured public API.

## Features

**User (all registered users)**
- Register/login
- Post a lost or found item (description, category, photo, interactive map location)
- Browse/filter items in the web UI by keyword, type (`lost`/`found`), category, and status (`open`/`claimed`/`resolved`); view open pinned items on an interactive campus map (`map.php`)
- Edit or delete your own posted items
- Submit a claim with proof/evidence photo on someone else's open item
- Message the other party **through the platform only** — phone/email/home address are never exposed directly; users verify ownership details and arrange handover themselves in-chat
- As the original poster of an item: review pending claims submitted on it, message the claimant to verify, and approve or reject the claim
- Report a listing (e.g. suspected fraud, scam, inappropriate content) for admin review

**Admin**
- Manage categories (`manage_categories.php`)
- Manage users — suspend or ban accounts (`manage_users.php`)
- Handle reports — review reported listings/users and remove items or suspend/ban accounts (`manage_reports.php`)
- Can also review pending claims on items when needed (cannot approve their own claims), without editing or deleting other users' posts directly

## Tech Stack
- Backend: PHP 8 (`mysqli` prepared statements)
- Database: MySQL — relational schema: `users`, `items`, `categories`, `claims`, `messages`, `reports`, `api_keys`
- External API & Maps: OpenStreetMap Nominatim (`https://nominatim.openstreetmap.org`) for geocoding, with Leaflet & OpenStreetMap tiles for interactive maps

## Security Measures
- Password hashing (`password_hash` / `password_verify`)
- Role-based access control (`admin` vs `user`)
- CSRF protection on all state-changing forms
- File upload validation (MIME inspection via `finfo`, 2MB size limit, extension allowlist, randomized filenames) on item/claim photos
- Authorization & IDOR protection: users can only edit/delete their own items, cannot claim or report their own items, and cannot approve their own claims
- Rate limiting on claim submissions, messages, reports, and the public API
- In-app messaging never exposes personal contact info; threads are scoped to a specific claim and accessible only to the claimant and the item's poster
- Public API secured with SHA-256 hashed `X-API-Key` validation, revocation checks, and rate limiting (60 requests/minute per key)

## Public API

### Endpoint
`GET /api/items.php` — returns open items in JSON format.

### Authentication
Requests require an `X-API-Key` header.

### Supported Filters
- `category`: Category ID
- `date_from`: Start date (`YYYY-MM-DD`)
- `date_to`: End date (`YYYY-MM-DD`)
- `lat`: Latitude
- `lng`: Longitude
- `radius`: Search radius in kilometres (1–100)

### Security
- SHA-256 hashed API keys
- Revoked key validation
- 60 requests per minute per API key
- Prepared SQL statements
- Input validation

### Example
`GET /api/items.php?lat=-7.2817&lng=112.7947&radius=10`

## Divided Work
- Safiya Nadira Az-zahra — Auth, Roles & Security
- Rozan Hakim Abyandhono — Items & Claims Workflow
- Keshav Bhardwaj — Geocoding, Map & Public API
