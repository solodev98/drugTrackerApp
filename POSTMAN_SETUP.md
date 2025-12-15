# Postman Setup Guide

This guide will help you import and use the Postman collection to test the Drug Tracker API.

## Step 1: Start Your Laravel Server

Before testing in Postman, make sure your Laravel server is running:

```bash
cd /home/dev/Desktop/Drug-Tracker
php artisan serve
```

The API will be available at `http://localhost:8000`

## Step 2: Import the Postman Collection

1. **Open Postman** (Desktop App or Web)

2. **Import the Collection:**
   - Click **"Import"** button (top left)
   - Click **"Upload Files"** or **"File"** tab
   - Navigate to `/home/dev/Desktop/Drug-Tracker/`
   - Select `Drug-Tracker.postman_collection.json`
   - Click **"Import"**

   OR

   - Drag and drop the `Drug-Tracker.postman_collection.json` file into Postman

3. **Verify Import:**
   - You should see "Drug Tracker API" collection in the left sidebar
   - It should contain 3 folders: Authentication, Drug Search, and Medications

## Step 3: Configure Collection Variables

The collection uses variables that are already set up, but you can verify/modify them:

1. **Right-click** on "Drug Tracker API" collection
2. Select **"Edit"**
3. Go to **"Variables"** tab
4. Verify these variables:
   - `base_url`: `http://localhost:8000` (default)
   - `auth_token`: (empty initially, will be auto-filled after login)

5. If your server runs on a different port, update `base_url` accordingly

## Step 4: Test the API Endpoints

### Testing Flow:

#### 1. Register a New User (Optional)
- Open **Authentication** → **Register User**
- Click **"Send"**
- **Response will appear in the bottom panel:**
  - Status: `201 Created`
  - Body: JSON with user info and token
  - **Note:** The token is automatically saved to `auth_token` variable!

#### 2. Login (If you already have an account)
- Open **Authentication** → **Login User**
- Click **"Send"**
- **Response will appear in the bottom panel:**
  - Status: `200 OK`
  - Body: JSON with user info and token
  - **Note:** The token is automatically saved!

#### 3. Search for Drugs (Public - No Auth Required)
- Open **Drug Search** → **Search Drugs**
- You can modify the `drug_name` parameter in the URL
- Click **"Send"**
- **Response will appear in the bottom panel:**
  - Status: `200 OK`
  - Body: JSON with search results

#### 4. Add Drug to Medication List (Requires Auth)
- Open **Medications** → **Add Drug**
- Update the `rxcui` in the request body (use a valid rxcui from search results)
- Click **"Send"**
- **Response will appear in the bottom panel:**
  - Status: `201 Created` (if successful)
  - Body: JSON with drug information

#### 5. Get User Medications (Requires Auth)
- Open **Medications** → **Get User Drugs**
- Click **"Send"**
- **Response will appear in the bottom panel:**
  - Status: `200 OK`
  - Body: JSON array with all user's medications

#### 6. Delete Drug (Requires Auth)
- Open **Medications** → **Delete Drug**
- Update the `rxcui` in the URL (replace `123456` with actual rxcui)
- Click **"Send"**
- **Response will appear in the bottom panel:**
  - Status: `200 OK` (if successful)
  - Body: JSON with success message

## Understanding Postman Response Panel

When you click **"Send"**, the response appears in the bottom panel with:

1. **Status Code**: HTTP status (200, 201, 401, 404, etc.)
2. **Time**: How long the request took
3. **Size**: Response size
4. **Body Tab**: The actual JSON response
5. **Headers Tab**: Response headers
6. **Cookies Tab**: Any cookies set

### Viewing JSON Responses:

- Click on the **"Body"** tab
- The response is automatically formatted if it's JSON
- You can click **"Pretty"** for better formatting
- Use **"Raw"** to see the raw response
- Use **"Preview"** to see a rendered view

## Troubleshooting

### Issue: "Unauthenticated" Error
**Solution:** 
- Make sure you've run Login or Register first
- The token should be automatically saved
- Check collection variables: Right-click collection → Edit → Variables → Verify `auth_token` has a value

### Issue: "Could not get response"
**Solution:**
- Verify Laravel server is running: `php artisan serve`
- Check `base_url` variable is correct
- Check the URL in the request matches your server

### Issue: Token Not Auto-Saving
**Solution:**
- Manually copy the token from Login/Register response
- Go to Collection → Edit → Variables
- Paste token into `auth_token` variable
- Click "Save"

### Issue: "Validation Error"
**Solution:**
- Check the request body matches the required format
- Look at the error message in the response for specific field issues
- Ensure all required fields are provided

### Issue: "Invalid rxcui provided"
**Solution:**
- **IMPORTANT:** You must first search for drugs using the Search Drugs endpoint to get valid rxcui values
- The rxcui must come from the search results - you cannot make up your own rxcui values
- Use the `rxcui` field from the search results response
- See "Valid RxCUI Examples" section below for real-world examples you can test with

## Quick Test Sequence

1. **Register User** → Copy token if needed
2. **Search Drugs** → Find a valid rxcui (e.g., search for "aspirin")
3. **Add Drug** → Use rxcui from search results
4. **Get User Drugs** → Verify drug was added
5. **Delete Drug** → Remove the drug using its rxcui

## Tips

- **Save Responses:** Right-click on a request → "Save Response" → "Save as Example"
- **Duplicate Requests:** Right-click → "Duplicate" to create variations
- **Environment Variables:** For different environments (dev, staging, prod), create Postman Environments
- **Collection Runner:** Use "Run Collection" to test all endpoints automatically
- **Console:** View → Show Postman Console (to see auto-saved token messages)

## Example Response Formats

### Successful Registration/Login:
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

### Search Results:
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

### Error Response:
```json
{
    "message": "The email has already been taken.",
    "errors": {
        "email": ["The email has already been taken."]
    }
}
```

## Valid RxCUI Examples

**Important:** You must use rxcui values from the drug search endpoint. However, here are some real-world RxNorm rxcui values you can test with (these are actual valid identifiers from the RxNorm database):

### Aspirin Examples:
- `243670` - Aspirin 325 MG Oral Tablet
- `259255` - Aspirin 81 MG Oral Tablet
- `314376` - Aspirin 325 MG Oral Tablet [Bayer]

### Ibuprofen Examples:
- `310965` - Ibuprofen 200 MG Oral Tablet
- `197805` - Ibuprofen 400 MG Oral Tablet
- `197806` - Ibuprofen 600 MG Oral Tablet
- `197807` - Ibuprofen 800 MG Oral Tablet

### How to Get Valid RxCUIs:

1. **Use the Search Endpoint First:**
   ```
   GET /api/drugs/search?drug_name=aspirin
   ```

2. **Copy the rxcui from the response:**
   ```json
   {
       "message": "Search completed",
       "results": [
           {
               "rxcui": "243670",  ← Use this value!
               "drug_name": "Aspirin 325 MG Oral Tablet",
               "ingredient_base_names": ["Aspirin"],
               "dosage_form": ["Oral Tablet"]
           }
       ]
   }
   ```

3. **Use that rxcui in the Add Drug request:**
   ```json
   {
       "rxcui": "243670"
   }
   ```

**Note:** The rxcui values above are real RxNorm identifiers and should work, but the best practice is to always search first to get the most current and accurate rxcui values.

Happy Testing! 🚀

