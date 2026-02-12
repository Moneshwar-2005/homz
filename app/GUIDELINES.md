# Developer Guidelines

Welcome to the ERP project! To keep our codebase clean and consistent, please follow these simple rules.

## 1. The 3-Tier Architecture
We separate code into three layers. Never skip a layer!

1.  **Repository** (`app/Repositories/`): Only used for database queries. Extend `BaseRepository` to use helpers like `all()`, `find()`, and `insert()`.
2.  **Service** (`app/Services/`): This is where the "Brain" of the app lives. All calculations, validation logic, and business rules go here.
3.  **Controller** (`app/Controllers/`): Handles user requests. It takes inputs, calls a Service, and renders a view or sends a JSON response. Extend `BaseController`.

## 2. Naming Conventions
- **Classes**: `PascalCase` (e.g., `EmployeeService`)
- **Variables/Methods**: `camelCase` (e.g., `$employeeId`, `getData()`)
- **Database Tables/Columns**: `snake_case` (e.g., `employee_id`, `created_at`)

## 3. Dependency Injection
Don't use `new ClassName()` inside your constructors or methods if you can avoid it. Instead, "type-hint" the dependency in the constructor:

```php
// GOOD
public function __construct(EmployeeRepository $repo) {
    $this->repo = $repo;
}

// BAD
public function __construct() {
    $this->repo = new EmployeeRepository();
}
```
Our `Container` will automatically give you the instance you need!

## 4. Helper Methods
- Use `$this->render('view.name', $data)` in Controllers.
- Use `$this->jsonResponse($data)` for Ajax calls.
- Use `$this->db` inside Repositories for custom PDO queries.

## 5. Security
- Always use prepared statements (placeholders `?` or `:name`) for SQL queries.
- Never trust user input; use the Service layer to validate data.
- Check permissions using `AuthMiddleware::check()` and `PermissionService`.

## 6. Session & Authentication
Avoid accessing `$_SESSION` directly in your code.
- **In Controllers**: Use `$this->userId()` or `$this->user()` to get authenticated info.
- **Everywhere else**: Use the `Auth` helper:
  - `Auth::id()` – Get current user ID.
  - `Auth::user()` – Get current User model instance.
  - `Auth::check()` – Check if a user is logged in.
- **Views**: The authenticated user is automatically passed to views in the `$auth` array (e.g., `$auth['id']`, `$auth['user']`).
