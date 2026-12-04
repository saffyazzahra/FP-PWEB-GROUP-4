# Campus Lost & Found

A web platform for reporting, browsing, and claiming lost or found items on campus with location pinning, role-based access, and a secured public API.

## Features

**Student**
- Register/login
- Post a lost or found item (with photo, category, and map location)
- Browse items by category or on an interactive map
- Submit a claim with proof of ownership

**Admin**
- Manage categories
- Review and approve/reject claims
- Manage users

## Tech Stack
- Backend: [Go]
- Database: [MySQL], relational schema: `users`, `items`, `categories`, `claims`
- External API: [TBC] for geocoding

## Security Measures
- Password hashing
- Role-based access control (admin vs student)
- CSRF protection on all state-changing forms
- File upload validation (type, size, extension) on claim evidence photos
- Authorization checks preventing users from editing others' items or approving their own claims (IDOR prevention)
- Public API secured with [API key / rate limiting]

## API
`GET /api/items` — returns active items, requires an API key in the `X-API-Key` header.

## Divided Work
- Safiya Nadira Az-zahra — Auth, Roles & Security
- Rozan Hakim Abyandhono — Items & Claims Workflow
- Keshav Bhardwaj — Geocoding, Map & Public API
