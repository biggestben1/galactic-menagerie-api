# Postman Testing Guide

Base URL: `http://backend.test/api`

## Endpoints Overview

### Enclosures
- `GET /api/enclosures` - List all enclosures
- `POST /api/enclosures` - Create a new enclosure
- `GET /api/enclosures/{id}` - Get a specific enclosure

### Animals
- `GET /api/animals` - List all animals
- `POST /api/animals` - Create a new animal
- `GET /api/animals/{id}` - Get a specific animal
- `POST /api/animals/{id}/assign` - Assign animal to enclosure
- `POST /api/animals/{id}/transfer` - Transfer animal between enclosures

## Step-by-Step Testing

### 1. Create an Enclosure

**Request:**
- Method: `POST`
- URL: `http://backend.test/api/enclosures`
- Headers:
  - `Content-Type: application/json`
  - `Accept: application/json`
- Body (raw JSON):
```json
{
  "name": "Volcanic Dome",
  "type": "Volcanic",
  "capacity": 5
}
```

**Expected Response:** 201 Created
```json
{
  "id": 1,
  "name": "Volcanic Dome",
  "type": "Volcanic",
  "capacity": 5,
  "created_at": "...",
  "updated_at": "..."
}
```

**Save the `id` from the response - you'll need it for later steps!**

### 2. Create Another Enclosure (for testing transfers)

**Request:**
- Method: `POST`
- URL: `http://backend.test/api/enclosures`
- Body:
```json
{
  "name": "Ice Dome",
  "type": "Tundra",
  "capacity": 3
}
```

**Save this enclosure ID too!**

### 3. List All Enclosures

**Request:**
- Method: `GET`
- URL: `http://backend.test/api/enclosures`
- Headers:
  - `Accept: application/json`

**Expected Response:** 200 OK (array of enclosures)

### 4. Get a Specific Enclosure

**Request:**
- Method: `GET`
- URL: `http://backend.test/api/enclosures/1` (replace 1 with your enclosure ID)
- Headers:
  - `Accept: application/json`

### 5. Create an Animal

**Request:**
- Method: `POST`
- URL: `http://backend.test/api/animals`
- Headers:
  - `Content-Type: application/json`
  - `Accept: application/json`
- Body:
```json
{
  "species": "Magma-Crab",
  "preferred_environment": "Volcanic",
  "name": "Flamey"
}
```

**Expected Response:** 201 Created
```json
{
  "id": 1,
  "species": "Magma-Crab",
  "preferred_environment": "Volcanic",
  "name": "Flamey",
  "enclosure_id": null,
  "created_at": "...",
  "updated_at": "..."
}
```

**Save the animal `id`!**

### 6. List All Animals

**Request:**
- Method: `GET`
- URL: `http://backend.test/api/animals`
- Headers:
  - `Accept: application/json`

### 7. Assign Animal to Enclosure (Happy Path)

**Request:**
- Method: `POST`
- URL: `http://backend.test/api/animals/1/assign` (replace 1 with your animal ID)
- Headers:
  - `Content-Type: application/json`
  - `Accept: application/json`
- Body:
```json
{
  "enclosure_id": 1
}
```
(Use the Volcanic enclosure ID you created in step 1)

**Expected Response:** 200 OK
The animal should now have `enclosure_id` set to the enclosure ID.

### 8. Test Business Rule #1: Wrong Environment (Should Fail)

**Request:**
- Method: `POST`
- URL: `http://backend.test/api/animals/1/assign` (your animal ID)
- Body:
```json
{
  "enclosure_id": 2
}
```
(Use the Tundra enclosure ID from step 2 - this should fail because Magma-Crab needs Volcanic)

**Expected Response:** 422 Unprocessable Entity
```json
{
  "message": "Animal cannot survive in this enclosure type.",
  "errors": {
    "enclosure_type": [
      "The animal's preferred environment (Volcanic) does not match the enclosure type (Tundra)."
    ]
  }
}
```

### 9. Test Business Rule #2: Capacity Exceeded (Should Fail)

First, create a small enclosure:
```json
{
  "name": "Small Volcanic Dome",
  "type": "Volcanic",
  "capacity": 1
}
```

Then create two Volcanic animals and try to assign both to this small enclosure. The second one should fail.

**Request:**
- Method: `POST`
- URL: `http://backend.test/api/animals/2/assign`
- Body:
```json
{
  "enclosure_id": 3
}
```
(Assuming enclosure 3 is the small one with capacity 1, and animal 1 is already in it)

**Expected Response:** 422 Unprocessable Entity
```json
{
  "message": "Enclosure is at maximum capacity.",
  "errors": {
    "capacity": [
      "The enclosure has reached its maximum capacity of 1 animals."
    ]
  }
}
```

### 10. Transfer Animal Between Enclosures

**Request:**
- Method: `POST`
- URL: `http://backend.test/api/animals/1/transfer` (your animal ID)
- Headers:
  - `Content-Type: application/json`
  - `Accept: application/json`
- Body:
```json
{
  "target_enclosure_id": 4
}
```
(Use another Volcanic enclosure ID)

**Expected Response:** 200 OK
The animal should now be in the new enclosure.

## Quick Test Scenario

Here's a complete flow you can follow:

1. **Create Volcanic Enclosure** → Save ID (e.g., `1`)
2. **Create Tundra Enclosure** → Save ID (e.g., `2`)
3. **Create Magma-Crab** (preferred_environment: "Volcanic") → Save ID (e.g., `1`)
4. **Assign Magma-Crab to Volcanic Enclosure** → Should succeed ✅
5. **Try to assign Magma-Crab to Tundra Enclosure** → Should fail with 422 ❌
6. **Transfer Magma-Crab to another Volcanic Enclosure** → Should succeed ✅

## Common Issues

### Getting 404 Not Found?
- Make sure you're using `/api/` prefix in the URL
- Check that the server is running

### Getting 422 Validation Errors?
- Make sure `Content-Type: application/json` header is set
- Check that your JSON is valid
- Verify required fields are present

### Getting 500 Server Error?
- Check server logs
- Make sure database migrations have run: `php artisan migrate`

## Postman Collection JSON

You can import this into Postman:

```json
{
  "info": {
    "name": "Galactic Menagerie API",
    "schema": "https://schema.getpostman.com/json/collection/v2.1.0/collection.json"
  },
  "item": [
    {
      "name": "Enclosures",
      "item": [
        {
          "name": "List Enclosures",
          "request": {
            "method": "GET",
            "header": [{"key": "Accept", "value": "application/json"}],
            "url": {"raw": "http://backend.test/api/enclosures"}
          }
        },
        {
          "name": "Create Enclosure",
          "request": {
            "method": "POST",
            "header": [
              {"key": "Content-Type", "value": "application/json"},
              {"key": "Accept", "value": "application/json"}
            ],
            "body": {
              "mode": "raw",
              "raw": "{\n  \"name\": \"Volcanic Dome\",\n  \"type\": \"Volcanic\",\n  \"capacity\": 5\n}"
            },
            "url": {"raw": "http://backend.test/api/enclosures"}
          }
        },
        {
          "name": "Get Enclosure",
          "request": {
            "method": "GET",
            "header": [{"key": "Accept", "value": "application/json"}],
            "url": {"raw": "http://backend.test/api/enclosures/1"}
          }
        }
      ]
    },
    {
      "name": "Animals",
      "item": [
        {
          "name": "List Animals",
          "request": {
            "method": "GET",
            "header": [{"key": "Accept", "value": "application/json"}],
            "url": {"raw": "http://backend.test/api/animals"}
          }
        },
        {
          "name": "Create Animal",
          "request": {
            "method": "POST",
            "header": [
              {"key": "Content-Type", "value": "application/json"},
              {"key": "Accept", "value": "application/json"}
            ],
            "body": {
              "mode": "raw",
              "raw": "{\n  \"species\": \"Magma-Crab\",\n  \"preferred_environment\": \"Volcanic\",\n  \"name\": \"Flamey\"\n}"
            },
            "url": {"raw": "http://backend.test/api/animals"}
          }
        },
        {
          "name": "Get Animal",
          "request": {
            "method": "GET",
            "header": [{"key": "Accept", "value": "application/json"}],
            "url": {"raw": "http://backend.test/api/animals/1"}
          }
        },
        {
          "name": "Assign Animal to Enclosure",
          "request": {
            "method": "POST",
            "header": [
              {"key": "Content-Type", "value": "application/json"},
              {"key": "Accept", "value": "application/json"}
            ],
            "body": {
              "mode": "raw",
              "raw": "{\n  \"enclosure_id\": 1\n}"
            },
            "url": {"raw": "http://backend.test/api/animals/1/assign"}
          }
        },
        {
          "name": "Transfer Animal",
          "request": {
            "method": "POST",
            "header": [
              {"key": "Content-Type", "value": "application/json"},
              {"key": "Accept", "value": "application/json"}
            ],
            "body": {
              "mode": "raw",
              "raw": "{\n  \"target_enclosure_id\": 2\n}"
            },
            "url": {"raw": "http://backend.test/api/animals/1/transfer"}
          }
        }
      ]
    }
  ]
}
```

To import:
1. Open Postman
2. Click "Import" button
3. Paste the JSON above
4. Click "Import"
