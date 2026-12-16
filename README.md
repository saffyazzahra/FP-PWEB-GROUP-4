# Campus Lost & Found

A peer-to-peer web platform for reporting, browsing, and claiming lost or found items on campus — with location pinning, in-app messaging, and a secured public API.

## Features

**User (all registered user)**
- Register/login
- Post a lost or found item (description, category, photo, map location)
- Browse/filter items by category, date range, and location radius; view items on an interactive map
- Submit a claim on someone else's posted item
- Message the other party **through the platform only** — phone/email/home address are never exposed directly; users verify ownership details and arrange handover themselves, in-chat
- As the original poster of an item: review claims submitted on it, message the claimant to verify, and mark the claim approved or rejected yourself
- Report a listing or a user (e.g. suspected fraud, scam claim, inappropriate content)

**Admin**
- Manage categories
- Manage users (suspend/ban accounts)
- Handle reports: review reported listings/users and take action (remove listing, ban account)
- Steps in only on disputes/abuse, not routine claim approval, which is handled directly between users

## Tech Stack
- Backend: PHP
- Database: MySQL — relational schema: `users`, `items`, `categories`, `claims`, `messages`, `reports`
- External API: [TBC] for geocoding

## Security Measures
- Password hashing
- Role-based access control (admin vs user)
- CSRF protection on all state-changing forms
- File upload validation (type, size, extension) on item/claim photos
- Authorization checks: a user can only edit/delete their own items, only the item's original poster can approve/reject a claim on it (and can't approve a claim on someone else's item), preventing IDOR
- In-app messaging never auto-fills or displays real contact info; messages are scoped to a specific item/claim and visible only to the two parties plus admins (for dispute review)
- Public API secured with [API key / rate limiting]

## API
`GET /api/items` — returns active items, requires an API key in the `X-API-Key` header.
Supports filtering: `?category=`, `?date_from=`, `?date_to=`, `?lat=&lng=&radius=`

## Divided Work
- Safiya Nadira Az-zahra — Auth, Roles & Security
- Rozan Hakim Abyandhono — Items & Claims Workflow
- Keshav Bhardwaj — Geocoding, Map & Public API


## Public API

### Endpoint
GET `/api/items.php`

### Authentication
Requests require an `X-API-Key` header.

### Supported filters
- `category`: Category ID
- `date_from`: Start date (YYYY-MM-DD)
- `date_to`: End date (YYYY-MM-DD)
- `lat`: Latitude
- `lng`: Longitude
- `radius`: Search radius in kilometres (maximum 100)

### Security
- SHA-256 hashed API keys
- Revoked key validation
- 60 requests per minute per API key
- Prepared SQL statements
- Input validation

### Example
`GET /api/items.php?lat=-7.2817&lng=112.7947&radius=10`
