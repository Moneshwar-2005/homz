---
description: How to create a new module (Model, Repository, Service, Controller)
---

# Create a New Module Workflow

Follow these steps to ensure the new module follows the architecture. Use the templates below to save time.

## 1. Create the Model
- File: `app/Models/[Name].php`
- Extend `Model` class.

```php
<?php
class [Name] extends Model {
    protected $table = '[table_name]';
}
```

## 2. Create the Repository
- File: `app/Repositories/[Category]/[Name]Repository.php` (e.g., `Shared/NoteRepository.php`)
- Extend `BaseRepository`.

```php
<?php
class [Name]Repository extends BaseRepository {
    public function getAll() {
        return $this->all('[table_name]', 'created_at DESC');
    }

    public function getById($id) {
        return $this->find('[table_name]', $id);
    }
}
```

## 3. Create the Service
- File: `app/Services/[Category]/[Name]Service.php`

```php
<?php
class [Name]Service {
    private [Name]Repository $repo;

    public function __construct([Name]Repository $repo) {
        $this->repo = $repo;
    }

    public function getData() {
        return $this->repo->getAll();
    }
}
```

## 4. Create the Controller
- File: `app/Controllers/[Category]/[Name]Controller.php`
- Extend `BaseController`.

```php
<?php
class [Name]Controller extends BaseController {
    private [Name]Service $service;

    public function __construct([Name]Service $service) {
        $this->service = $service;
    }

    public function index() {
        AuthMiddleware::check();
        $data = $this->service->getData();
        $this->render('[folder].index', ['items' => $data]);
    }
}
```

## 5. Create the Views
- Folder: `views/[folder]/`
- Use partials for headers/footers.
