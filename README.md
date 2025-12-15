# Drug Tracker API

A Laravel-based API service for drug information search and user-specific medication tracking. This service integrates with the National Library of Medicine's RxNorm APIs for drug data.

## Features

- **User Authentication**: Register and login endpoints with Laravel Sanctum
- **Drug Search**: Public endpoint to search for drugs using RxNorm API
- **Medication Management**: Add, delete, and retrieve user-specific medications
- **Rate Limiting**: Protection against API abuse on public endpoints
- **Caching**: Optimized performance with caching layer for RxNorm API requests
- **Comprehensive Testing**: Unit and feature tests with high coverage

## Requirements

- PHP >= 8.2
- Composer
- MySQL/PostgreSQL/SQLite
- Laravel 12.x

## Installation

1. Clone the repository:
```bash
git clone <repository-url>
cd Drug-Tracker
```

2. Install dependencies:
```bash
composer install
```

3. Copy environment file:
```bash
cp .env.example .env
```

4. Generate application key:
```bash
php artisan key:generate
```

5. Configure your database in `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=drug_tracker
DB_USERNAME=root
DB_PASSWORD=
```

6. Run migrations:
```bash
php artisan migrate
```

7. Start the development server:
```bash
php artisan serve
```

The API will be available at `http://localhost:8000`

## API Endpoints

### Authentication Endpoints

#### Register User
- **URL**: `POST /api/register`
- **Authentication**: Not required
- **Request Body**:
```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123"
}
```
- **Response** (201):
```json
{
    "message": "User registered successfully",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com"
    },
    "token": "1|..."
}
```

#### Login User
- **URL**: `POST /api/login`
- **Authentication**: Not required
- **Request Body**:
```json
{
    "email": "john@example.com",
    "password": "password123"
}
```
- **Response** (200):
```json
{
    "message": "Login successful",
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com"
    },
    "token": "1|..."
}
```

#### Logout User
- **URL**: `POST /api/logout`
- **Authentication**: Required (Bearer token)
- **Response** (200):
```json
{
    "message": "Logged out successfully"
}
```

### Public Search Endpoint

#### Search Drugs
- **URL**: `GET /api/drugs/search?drug_name=aspirin`
- **Authentication**: Not required
- **Rate Limit**: 60 requests per minute
- **Query Parameters**:
  - `drug_name` (required): Drug name to search for
- **Response** (200):
```json
{
    "message": "Search completed",
    "results": [
        {
            "rxcui": "123456",
            "drug_name": "Aspirin 325 MG Oral Tablet",
            "ingredient_base_names": ["Aspirin"],
            "dosage_form": ["Oral Tablet"]
        }
    ]
}
```

### Medication Endpoints (Authenticated)

#### Add Drug
- **URL**: `POST /api/medications`
- **Authentication**: Required (Bearer token)
- **Request Body**:
```json
{
    "rxcui": "123456"
}
```
- **Response** (201):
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

#### Get User Drugs
- **URL**: `GET /api/medications`
- **Authentication**: Required (Bearer token)
- **Response** (200):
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
        }
    ]
}
```

#### Delete Drug
- **URL**: `DELETE /api/medications/{rxcui}`
- **Authentication**: Required (Bearer token)
- **Response** (200):
```json
{
    "message": "Drug deleted successfully"
}
```

## Testing

Run the test suite:

```bash
php artisan test
```

To run with coverage:

```bash
php artisan test --coverage
```

The test suite includes:
- Authentication tests (register, login, logout)
- Drug search tests with rate limiting
- Medication management tests
- RxNorm service unit tests

## Postman Collection

A Postman collection is included in the repository (`Drug-Tracker.postman_collection.json`). Import it into Postman to test all endpoints.

### Setup Postman Variables:
1. Import the collection
2. Set the `base_url` variable to your API URL (default: `http://localhost:8000`)
3. After logging in, copy the token from the response and set it as the `auth_token` variable

## Architecture

### Services
- **RxNormService**: Handles all interactions with the RxNorm API, including caching

### Models
- **User**: User model with Sanctum authentication
- **UserDrug**: User's medication list with relationships

### Controllers
- **AuthController**: Handles user registration, login, and logout
- **DrugSearchController**: Public drug search endpoint
- **MedicationController**: User medication management

## Features Implementation

### Rate Limiting
The public search endpoint is rate-limited to 60 requests per minute per IP address to prevent abuse.

### Caching
All RxNorm API requests are cached for 1 hour to improve performance and reduce redundant API calls. Cache keys are based on the request parameters.

### Error Handling
Comprehensive error handling with appropriate HTTP status codes:
- 200: Success
- 201: Created
- 401: Unauthorized
- 404: Not Found
- 409: Conflict (duplicate resource)
- 422: Validation Error
- 429: Too Many Requests (rate limit exceeded)

## Database Schema

### users
- id
- name
- email
- password
- email_verified_at
- created_at
- updated_at

### user_drugs
- id
- user_id (foreign key)
- rxcui
- drug_name
- base_names (JSON)
- dose_form_group_names (JSON)
- created_at
- updated_at

## Security

- Passwords are hashed using Laravel's bcrypt
- API authentication via Laravel Sanctum tokens
- CSRF protection for stateful requests
- Input validation on all endpoints
- SQL injection protection via Eloquent ORM

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Write tests
5. Submit a pull request

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## References

- [RxNorm API Documentation](https://lhncbc.nlm.nih.gov/RxNav/APIs/RxNormAPIs.html)
- [Laravel Documentation](https://laravel.com/docs)
- [Laravel Sanctum Documentation](https://laravel.com/docs/sanctum)
