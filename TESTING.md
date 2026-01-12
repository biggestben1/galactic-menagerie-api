# Testing Guide

This guide covers both automated testing and manual API testing.

## Automated Testing (Pest)

### Run All Tests
```bash
php artisan test
```

### Run Specific Test Files
```bash
# Test enclosures
php artisan test --filter=EnclosureTest

# Test animals
php artisan test --filter=AnimalTest
```

### Run Specific Test Cases
```bash
# Run a specific test by name
php artisan test --filter="can create an enclosure"
```

### Run Tests with Verbose Output
```bash
php artisan test --compact
```

## Manual API Testing

### 1. Start the Development Server

```bash
php artisan serve
```

The API will be available at: `http://localhost:8000/api`

### 2. Test with cURL

#### Create an Enclosure
```bash
curl -X POST http://localhost:8000/api/enclosures \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Volcanic Dome",
    "type": "Volcanic",
    "capacity": 5
  }'
```

#### List All Enclosures
```bash
curl http://localhost:8000/api/enclosures \
  -H "Accept: application/json"
```

#### Get a Specific Enclosure
```bash
curl http://localhost:8000/api/enclosures/1 \
  -H "Accept: application/json"
```

#### Create an Animal
```bash
curl -X POST http://localhost:8000/api/animals \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "species": "Magma-Crab",
    "preferred_environment": "Volcanic",
    "name": "Flamey"
  }'
```

#### List All Animals
```bash
curl http://localhost:8000/api/animals \
  -H "Accept: application/json"
```

#### Assign Animal to Enclosure
```bash
curl -X POST http://localhost:8000/api/animals/1/assign \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "enclosure_id": 1
  }'
```

#### Transfer Animal Between Enclosures
```bash
curl -X POST http://localhost:8000/api/animals/1/transfer \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "target_enclosure_id": 2
  }'
```

### 3. Test Business Rules

#### Test Rule #1: Survival (Should Fail)
Try to place a Magma-Crab (Volcanic) in a Tundra enclosure:

```bash
# First, create a Tundra enclosure
curl -X POST http://localhost:8000/api/enclosures \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Ice Dome",
    "type": "Tundra",
    "capacity": 3
  }'

# Then try to assign a Volcanic animal to it (should fail with 422)
curl -X POST http://localhost:8000/api/animals/1/assign \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "enclosure_id": 2
  }'
```

Expected response:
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

#### Test Rule #2: Capacity (Should Fail)
Fill an enclosure to capacity, then try to add one more:

```bash
# Create a small enclosure (capacity: 1)
curl -X POST http://localhost:8000/api/enclosures \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Small Volcanic Dome",
    "type": "Volcanic",
    "capacity": 1
  }'

# Add first animal (should succeed)
curl -X POST http://localhost:8000/api/animals/1/assign \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "enclosure_id": 3
  }'

# Try to add second animal (should fail with 422)
curl -X POST http://localhost:8000/api/animals/2/assign \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "enclosure_id": 3
  }'
```

Expected response:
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

### 4. Test with HTTPie (Alternative to cURL)

If you have HTTPie installed:

```bash
# Install HTTPie (if needed)
# macOS: brew install httpie
# Linux: sudo apt install httpie

# Create enclosure
http POST localhost:8000/api/enclosures \
  name="Volcanic Dome" \
  type="Volcanic" \
  capacity:=5

# Create animal
http POST localhost:8000/api/animals \
  species="Magma-Crab" \
  preferred_environment="Volcanic" \
  name="Flamey"

# Assign animal
http POST localhost:8000/api/animals/1/assign enclosure_id:=1
```

### 5. Test with Postman or Insomnia

1. Import the following collection or create requests manually:

**Base URL**: `http://localhost:8000/api`

**Endpoints**:
- `GET /enclosures` - List enclosures
- `POST /enclosures` - Create enclosure
- `GET /enclosures/{id}` - Get enclosure
- `GET /animals` - List animals
- `POST /animals` - Create animal
- `GET /animals/{id}` - Get animal
- `POST /animals/{id}/assign` - Assign animal to enclosure
- `POST /animals/{id}/transfer` - Transfer animal

**Headers**:
- `Content-Type: application/json`
- `Accept: application/json`

### 6. Complete Test Scenario

Here's a complete scenario that tests the happy path:

```bash
# 1. Create a Volcanic enclosure
ENCLOSURE1=$(curl -s -X POST http://localhost:8000/api/enclosures \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Volcanic Dome",
    "type": "Volcanic",
    "capacity": 3
  }' | jq -r '.id')

echo "Created enclosure ID: $ENCLOSURE1"

# 2. Create a Magma-Crab
ANIMAL1=$(curl -s -X POST http://localhost:8000/api/animals \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "species": "Magma-Crab",
    "preferred_environment": "Volcanic",
    "name": "Flamey"
  }' | jq -r '.id')

echo "Created animal ID: $ANIMAL1"

# 3. Assign the animal to the enclosure
curl -X POST http://localhost:8000/api/animals/$ANIMAL1/assign \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d "{\"enclosure_id\": $ENCLOSURE1}"

# 4. Create another Volcanic enclosure
ENCLOSURE2=$(curl -s -X POST http://localhost:8000/api/enclosures \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{
    "name": "Volcanic Dome 2",
    "type": "Volcanic",
    "capacity": 5
  }' | jq -r '.id')

echo "Created enclosure ID: $ENCLOSURE2"

# 5. Transfer the animal
curl -X POST http://localhost:8000/api/animals/$ANIMAL1/transfer \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d "{\"target_enclosure_id\": $ENCLOSURE2}"

# 6. Verify the transfer
curl http://localhost:8000/api/animals/$ANIMAL1 \
  -H "Accept: application/json" | jq
```

## Quick Test Script

Save this as `test-api.sh`:

```bash
#!/bin/bash

BASE_URL="http://localhost:8000/api"

echo "🧪 Testing Galactic Menagerie API"
echo "================================"
echo ""

# Create Volcanic enclosure
echo "1. Creating Volcanic enclosure..."
ENCLOSURE=$(curl -s -X POST $BASE_URL/enclosures \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"name":"Volcanic Dome","type":"Volcanic","capacity":5}')

ENCLOSURE_ID=$(echo $ENCLOSURE | jq -r '.id')
echo "✅ Created enclosure ID: $ENCLOSURE_ID"
echo ""

# Create animal
echo "2. Creating Magma-Crab..."
ANIMAL=$(curl -s -X POST $BASE_URL/animals \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"species":"Magma-Crab","preferred_environment":"Volcanic","name":"Flamey"}')

ANIMAL_ID=$(echo $ANIMAL | jq -r '.id')
echo "✅ Created animal ID: $ANIMAL_ID"
echo ""

# Assign animal
echo "3. Assigning animal to enclosure..."
ASSIGN=$(curl -s -X POST $BASE_URL/animals/$ANIMAL_ID/assign \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d "{\"enclosure_id\":$ENCLOSURE_ID}")

if echo $ASSIGN | jq -e '.enclosure_id' > /dev/null; then
  echo "✅ Animal assigned successfully"
else
  echo "❌ Assignment failed"
  echo $ASSIGN | jq
fi
echo ""

# Test failure: wrong environment
echo "4. Testing business rule: wrong environment..."
curl -s -X POST $BASE_URL/enclosures \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"name":"Ice Dome","type":"Tundra","capacity":3}' > /dev/null

ERROR=$(curl -s -X POST $BASE_URL/animals/$ANIMAL_ID/assign \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"enclosure_id":2}')

if echo $ERROR | jq -e '.message' > /dev/null; then
  echo "✅ Correctly rejected: $(echo $ERROR | jq -r '.message')"
else
  echo "❌ Should have rejected assignment"
fi
echo ""

echo "🎉 Testing complete!"
```

Make it executable and run:
```bash
chmod +x test-api.sh
./test-api.sh
```
