
# Security Hardening Report
## Campus Lost and Found Portal

### 1. Authentication and Authorization
- Passwords are stored using secure password hashing.
- API requests require an X-API-Key header.
- API keys are stored as SHA-256 hashes.
- Revoked and invalid API keys are rejected.

### 2. Database Security
- Prepared SQL statements are used to prevent SQL injection.
- Database queries use parameter binding.
- Database errors are handled without exposing credentials.

### 3. API Security
- API rate limiting is implemented with a maximum of 60 requests per minute per API key.
- Invalid API requests receive HTTP 403.
- Missing API keys receive HTTP 401.
- Rate-limited requests receive HTTP 429.
- API responses use JSON format.

### 4. Location Security
- Latitude and longitude inputs are validated.
- Radius is restricted to a maximum of 100 km.
- Location filtering uses database coordinates.

### 5. Input Validation
- Category IDs are validated as integers.
- Dates are validated using YYYY-MM-DD format.
- Invalid parameters are rejected with HTTP 400.

### 6. Conclusion
The project implements authentication, API key hashing, prepared statements, input validation, rate limiting and secure API responses to improve application security.
