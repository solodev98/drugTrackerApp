# API Documentation

## Base URL
```
http://localhost:8000/api
```

## Authentication

Most endpoints require authentication using Bearer tokens. After registering or logging in, you'll receive a token that should be included in the `Authorization` header:

```
Authorization: Bearer {your_token_here}
```

---

## Endpoints

### 1. Register User

**Endpoint:** `POST /api/register`

**Authentication:** Not required

**Request Body:**
```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123"
}
```

**Validation Rules:**
- `name`: required, string, max 255 characters
- `email`: required, valid email, unique, max 255 characters
- `password`: required, string, minimum 8 characters

**Success Response (201):**
```json
{
    "message": "User registered successfully",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com"
    },
    "token": "1|abcdef123456..."
}
```

**Error Response (422):**
```json
{
    "message": "The email has already been taken.",
    "errors": {
        "email": ["The email has already been taken."]
    }
}
```

---

### 2. Login User

**Endpoint:** `POST /api/login`

**Authentication:** Not required

**Request Body:**
```json
{
    "email": "john@example.com",
    "password": "password123"
}
```

**Validation Rules:**
- `email`: required, valid email
- `password`: required

**Success Response (200):**
```json
{
    "message": "Login successful",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com"
    },
    "token": "1|abcdef123456..."
}
```

**Error Response (422):**
```json
{
    "message": "The provided credentials are incorrect.",
    "errors": {
        "email": ["The provided credentials are incorrect."]
    }
}
```

---

### 3. Logout User

**Endpoint:** `POST /api/logout`

**Authentication:** Required

**Headers:**
```
Authorization: Bearer {token}
```

**Success Response (200):**
```json
{
    "message": "Logged out successfully"
}
```

**Error Response (401):**
```json
{
    "message": "Unauthenticated."
}
```

---

### 4. Search Drugs (Public)

**Endpoint:** `GET /api/drugs/search`

**Authentication:** Not required

**Rate Limit:** 60 requests per minute per IP

**Query Parameters:**
- `drug_name` (required): The drug name to search for

**Example:**
```
GET /api/drugs/search?drug_name=aspirin
```

**Success Response (200):**
```json
{
    "message": "Search completed",
    "results": [
        {
            "rxcui": "123456",
            "drug_name": "Aspirin 325 MG Oral Tablet",
            "ingredient_base_names": ["Aspirin"],
            "dosage_form": ["Oral Tablet"]
        },
        {
            "rxcui": "123457",
            "drug_name": "Aspirin 81 MG Oral Tablet",
            "ingredient_base_names": ["Aspirin"],
            "dosage_form": ["Oral Tablet"]
        }
    ]
}
```

**Error Response (422):**
```json
{
    "message": "The drug name field is required.",
    "errors": {
        "drug_name": ["The drug name field is required."]
    }
}
```

**Rate Limit Response (429):**
```json
{
    "message": "Too Many Attempts."
}
```

---

### 5. Add Drug to Medication List

**Endpoint:** `POST /api/medications`

**Authentication:** Required

**Headers:**
```
Authorization: Bearer {token}
```

**Request Body:**
```json
{
    "rxcui": "123456"
}
```

**Validation Rules:**
- `rxcui`: required, string, must be a valid RxNorm concept unique identifier

**Success Response (201):**
```json
{
    "message": "Drug added successfully",
    "drug": {
        "id": 1,
        "rxcui": "123456",
        "drug_name": "Aspirin 325 MG Oral Tablet",
        "base_names": ["Aspirin"],
        "dose_form_group_names": ["Oral Tablet"]
    }
}
```

**Error Responses:**

Invalid rxcui (422):
```json
{
    "message": "Invalid rxcui provided"
}
```

Duplicate drug (409):
```json
{
    "message": "Drug already exists in your medication list"
}
```

Unauthenticated (401):
```json
{
    "message": "Unauthenticated."
}
```

---

### 6. Get User Medications

**Endpoint:** `GET /api/medications`

**Authentication:** Required

**Headers:**
```
Authorization: Bearer {token}
```

**Success Response (200):**
```json
{
    "message": "Medication list retrieved successfully",
    "drugs": [
        {
            "id": 1,
            "rxcui": "123456",
            "drug_name": "Aspirin 325 MG Oral Tablet",
            "base_names": ["Aspirin"],
            "dose_form_group_names": ["Oral Tablet"]
        },
        {
            "id": 2,
            "rxcui": "789012",
            "drug_name": "Ibuprofen 200 MG Oral Tablet",
            "base_names": ["Ibuprofen"],
            "dose_form_group_names": ["Oral Tablet"]
        }
    ]
}
```

**Empty Response (200):**
```json
{
    "message": "Medication list retrieved successfully",
    "drugs": []
}
```

**Error Response (401):**
```json
{
    "message": "Unauthenticated."
}
```

---

### 7. Delete Drug from Medication List

**Endpoint:** `DELETE /api/medications/{rxcui}`

**Authentication:** Required

**Headers:**
```
Authorization: Bearer {token}
```

**URL Parameters:**
- `rxcui`: The RxNorm concept unique identifier of the drug to delete

**Example:**
```
DELETE /api/medications/123456
```

**Success Response (200):**
```json
{
    "message": "Drug deleted successfully"
}
```

**Error Responses:**

Drug not found (404):
```json
{
    "message": "Drug not found in your medication list"
}
```

Unauthenticated (401):
```json
{
    "message": "Unauthenticated."
}
```

---

## Error Codes

| Status Code | Description |
|------------|-------------|
| 200 | Success |
| 201 | Created |
| 401 | Unauthorized - Missing or invalid authentication token |
| 404 | Not Found - Resource doesn't exist |
| 409 | Conflict - Resource already exists |
| 422 | Validation Error - Invalid input data |
| 429 | Too Many Requests - Rate limit exceeded |
| 500 | Internal Server Error |

---

## Notes

1. **Token Expiration**: Tokens do not expire by default. To logout, use the logout endpoint which will invalidate the current token.

2. **Rate Limiting**: The public search endpoint is rate-limited to 60 requests per minute per IP address.

3. **Caching**: RxNorm API responses are cached for 1 hour to improve performance.

4. **RxNorm Integration**: The API integrates with the National Library of Medicine's RxNorm API. All drug data is fetched from this external service.

5. **Data Format**: 
   - `base_names`: Array of ingredient base names
   - `dose_form_group_names`: Array of dosage form group names
   - `rxcui`: RxNorm Concept Unique Identifier (string)

---

## Example Workflow

1. **Register a new user:**
```bash
POST /api/register
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123"
}
```

2. **Search for a drug:**
```bash
GET /api/drugs/search?drug_name=aspirin
```

3. **Add a drug to medication list (using token from step 1):**
```bash
POST /api/medications
Authorization: Bearer {token}
{
    "rxcui": "123456"
}
```

4. **View all medications:**
```bash
GET /api/medications
Authorization: Bearer {token}
```

5. **Delete a medication:**
```bash
DELETE /api/medications/123456
Authorization: Bearer {token}
```

