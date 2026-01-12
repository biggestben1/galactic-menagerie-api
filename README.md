# The Galactic Menagerie API

A robust JSON API for managing enclosures and animals at the Nebula 9 Wildlife Preserve, ensuring species are only placed in environments where they can survive.

## Tech Stack

- PHP 8.3.6
- Laravel 12
- SQLite (default database)
- Pest 4 (testing framework)

## How to Run the App

### Prerequisites

Before you begin, make sure you have:
- **PHP 8.2 or higher** (this project uses PHP 8.3.6)
- **Composer** - for managing PHP dependencies
- **Node.js and npm** - for frontend assets (optional, only needed if you modify frontend)

### Step-by-Step Setup

1. **Clone or download the project** (if you haven't already)

2. **Install PHP dependencies:**
   ```bash
   composer install
   ```
   This installs Laravel and all required packages.

3. **Set up environment configuration:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   The `.env` file contains your application configuration. The key:generate command creates a unique encryption key for your app.

4. **Configure your database:**
   
   The project uses SQLite by default (no setup needed!). The database file is at `database/database.sqlite`.
   
   If you want to use a different database, edit `.env` and update the `DB_*` settings, then run migrations.

5. **Run database migrations:**
   ```bash
   php artisan migrate
   ```
   This creates the `enclosures` and `animals` tables in your database.

6. **Start the development server:**
   ```bash
   php artisan serve
   ```
   
   The API will be available at: **`http://localhost:8000/api`**
   
   Or use the full development environment (includes queue worker, logs, and Vite):
   ```bash
   composer run dev
   ```

### Testing the API

Once the server is running, you can test the API using:

- **Postman** - See `POSTMAN_GUIDE.md` for detailed instructions
- **cURL** - See `TESTING.md` for command examples
- **HTTPie** - See `TESTING.md` for examples

**Quick test:**
```bash
curl http://localhost:8000/api/enclosures
```

If you see an empty array `[]`, the API is working! You can now create enclosures and animals.

### Running Tests

```bash
php artisan test
```

To run specific test files:
```bash
php artisan test --filter=EnclosureTest
php artisan test --filter=AnimalTest
```

## API Endpoints

### Enclosures

- `GET /api/enclosures` - List all enclosures
- `POST /api/enclosures` - Create a new enclosure
- `GET /api/enclosures/{id}` - Show a specific enclosure

**Create Enclosure Request:**
```json
{
  "name": "Volcanic Dome",
  "type": "Volcanic",
  "capacity": 5
}
```

### Animals

- `GET /api/animals` - List all animals
- `POST /api/animals` - Create a new animal
- `GET /api/animals/{id}` - Show a specific animal
- `POST /api/animals/{id}/assign` - Assign an animal to an enclosure
- `POST /api/animals/{id}/transfer` - Transfer an animal between enclosures

**Create Animal Request:**
```json
{
  "species": "Magma-Crab",
  "preferred_environment": "Volcanic",
  "name": "Flamey"
}
```

**Assign Animal Request:**
```json
{
  "enclosure_id": 1
}
```

**Transfer Animal Request:**
```json
{
  "target_enclosure_id": 2
}
```

## Business Rules

### Rule #1: Survival
An animal cannot be placed in an enclosure if the enclosure's type does not match the animal's `preferred_environment`. This prevents disasters like placing Magma-Crabs in Ice-Domes.

**Error Response (422):**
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

### Rule #2: Capacity
An animal cannot be added to an enclosure if the enclosure is already at maximum capacity.

**Error Response (422):**
```json
{
  "message": "Enclosure is at maximum capacity.",
  "errors": {
    "capacity": [
      "The enclosure has reached its maximum capacity of 5 animals."
    ]
  }
}
```

## Architecture Decisions

### Why I Chose This Architecture

When building this API, I made several deliberate architectural choices to ensure the code is maintainable, testable, and follows Laravel best practices. Here's my reasoning:

### 1. **Service Layer (`App\Services\AnimalPlacementService`)**

**Why I used a Service class for transfers and assignments:**

I could have put all the business logic directly in the controller methods, but that would have made the code harder to maintain and test. Instead, I created `AnimalPlacementService` to handle the complex business rules around animal placement.

**The problem with putting it in controllers:**
- Controllers would become bloated with business logic
- Testing business rules would require full HTTP requests
- The same validation logic couldn't be reused elsewhere (like console commands or background jobs)
- If business rules changed, I'd have to hunt through multiple controller methods

**What the Service class gives me:**
- **Single source of truth**: All placement logic lives in one place. If the rules change (maybe we add a new rule about animal compatibility), I only update one file.
- **Easy testing**: I can test business logic without making HTTP requests. I can instantiate the service and test it directly.
- **Reusability**: If I later need to move animals via a console command or scheduled job, I can use the same service.
- **Clear separation**: Controllers handle HTTP (requests, responses, status codes), services handle business logic (rules, validation, data manipulation).

The service specifically handles:
- Checking if an animal can survive in an enclosure (environment matching)
- Checking if an enclosure has space (capacity validation)
- Actually performing the assignment or transfer
- Using database transactions for transfers to ensure data integrity

**Example of why this matters:**
If I had put the logic in the controller, the `transfer` method might look like:
```php
public function transfer(...) {
    // 20+ lines of validation and business logic mixed with HTTP handling
}
```

Instead, the controller is clean:
```php
public function transfer(...) {
    $this->placementService->transferAnimal($animal, $targetEnclosure);
    return response()->json($animal);
}
```

The controller stays focused on HTTP, the service handles the complexity.

### 2. **Form Request Classes**

**Why I used Form Request classes instead of inline validation:**

I could have done validation like this in the controller:
```php
$request->validate([
    'name' => 'required|string',
    'type' => 'required|string',
    // ...
]);
```

But that gets messy fast. Form Request classes give me:

- **Organization**: Each request type has its own validation file. Easy to find and modify.
- **Reusability**: If I need the same validation elsewhere, I just use the same Form Request.
- **Custom messages**: I can provide specific error messages for each rule.
- **Clean controllers**: Controllers just type-hint the Form Request and call `$request->validated()`. No validation clutter.

For example, `TransferAnimalRequest` ensures the `target_enclosure_id` exists in the database before we even try to transfer. If it doesn't exist, Laravel automatically returns a 422 with a clear error message - I don't have to write that logic myself.

### 3. **Thin Controllers**

**Why I kept controllers minimal:**

Controllers should be the "traffic directors" of the application - they receive requests and route them to the right place, but they shouldn't contain business logic.

**What controllers do:**
- Accept HTTP requests
- Validate input (via Form Requests)
- Call services to do the actual work
- Return JSON responses with appropriate status codes

**What controllers don't do:**
- Check business rules (that's the service's job)
- Perform complex calculations
- Directly manipulate models beyond simple CRUD

This makes controllers easy to read and understand. When I look at `AnimalController::transfer()`, I immediately see: "It takes a request, calls the service, and returns the result." I don't have to dig through 50 lines of business logic to understand what's happening.

### 4. **Model Helper Methods**

**Why I added methods like `isAtCapacity()` and `canSurviveIn()`:**

These aren't just convenience methods - they encapsulate domain concepts. Instead of writing:
```php
if ($enclosure->animals()->count() >= $enclosure->capacity) {
    // ...
}
```

I can write:
```php
if ($enclosure->isAtCapacity()) {
    // ...
}
```

**Benefits:**
- **Readability**: `isAtCapacity()` is self-documenting. Anyone reading the code immediately understands what's being checked.
- **Maintainability**: If the logic for "at capacity" changes (maybe we need to account for temporary holds), I only update it in one place.
- **Domain language**: The code speaks the language of the domain. We're not talking about database queries, we're talking about enclosures being full.

These methods belong on the models because they represent concepts inherent to the domain - an enclosure *has* a capacity, an animal *has* a preferred environment. The models should know about these concepts.

### 5. **Error Handling**

**Why I chose HTTP 422 for business rule violations:**

When an animal can't be placed in an enclosure, the request itself is perfectly valid - the JSON is correct, all required fields are present, the data types are right. The problem is that our business rules prevent the operation.

- **400 Bad Request** = "Your request is malformed" (wrong syntax, missing fields)
- **422 Unprocessable Entity** = "Your request is valid, but we can't process it due to business rules"

422 is the correct status code here because:
- The request syntax is valid
- The business logic prevents processing
- It's the standard for validation errors in REST APIs
- It clearly communicates: "I understood what you want, but I can't do it because of our rules"

The error responses also include structured error messages that tell the client exactly what went wrong and why, making debugging easier.

### 6. **Database Transactions**

**Why I wrapped the transfer in a transaction:**

When transferring an animal, we need to:
1. Validate the target enclosure exists
2. Check if the animal can survive there
3. Check if there's capacity
4. Update the animal's enclosure_id

If step 4 succeeds but something fails later, we'd have an animal in an invalid state. Transactions ensure that either all steps succeed, or none of them do - the operation is atomic.

This prevents edge cases like:
- Animal gets moved but validation fails after
- Database error mid-transfer leaving inconsistent state
- Race conditions where two transfers happen simultaneously

The transaction guarantees data integrity.

### 7. **Testing Strategy**

**Why I wrote comprehensive feature tests:**

The business rules are the core of this application - if they fail, animals die (in our scenario, at least). So I made sure to test:

- **Happy paths**: Does everything work when used correctly?
- **Business rule failures**: Can a Magma-Crab be placed in a Tundra? (It shouldn't!)
- **Capacity violations**: Can we exceed capacity? (We shouldn't!)
- **Edge cases**: What if we transfer to a full enclosure? What if the enclosure doesn't exist?

I used Pest 4 because it's expressive and makes tests readable. Tests like `it('prevents assigning an animal to an incompatible enclosure')` read like documentation.

The `RefreshDatabase` trait ensures each test starts with a clean database, so tests don't interfere with each other. This is crucial for reliable, repeatable tests.

## Code Quality

- **Type Hints**: All methods include explicit return types and parameter type hints
- **PSR-12**: Code follows PSR-12 coding standards (enforced by Laravel Pint)
- **PHPDoc**: Methods include PHPDoc blocks for better IDE support
- **Factory Pattern**: Models include factories for easy test data generation

## Future Enhancements

Potential improvements for production:
- API authentication/authorization
- Rate limiting
- Caching for frequently accessed data
- API versioning
- Pagination for list endpoints
- Filtering and sorting capabilities
- Event logging for animal movements
- Background jobs for complex operations

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
