# Task Manager API

Тестовое задание: REST API для управления списком задач (To-Do). Реализовано на **Laravel 13** (PHP 8.4), с документацией **Swagger (OpenAPI 3)**, тестами **PHPUnit** и запуском через **Docker**.

## Функционал

- **Создание задачи** — `POST /api/tasks`
- **Список задач** — `GET /api/tasks` с поддержкой:
  - поиска по названию (`search`),
  - сортировки по сроку выполнения или дате создания (`sort`, `order`),
  - постраничного вывода (`page`, `per_page`)
- **Просмотр одной задачи** — `GET /api/tasks/{id}`
- **Редактирование задачи** (любое поле, частичное обновление) — `PUT /api/tasks/{id}`
- **Удаление задачи** — `DELETE /api/tasks/{id}`

Поля задачи: `title` (строка, обязательно, до 255 символов), `description` (текст, опционально), `due_date` (дата и время), `create_date` (дата и время, выставляется автоматически на сервере), `status` (выполнена / не выполнена), `priority` (низкий / средний / высокий), `category` (произвольная строка).

## Формат данных

- `status` принимает и возвращает значения `"не выполнена"` / `"выполнена"`.
- `priority` принимает `"низкий"` / `"средний"` / `"высокий"`.
- `create_date` всегда выставляется сервером (`created_at`) и не принимается от клиента — иначе теряется смысл поля как даты создания.
- Некорректное значение `status`/`priority` возвращает `422` с описанием ошибки.

## Стек

- PHP 8.4, Laravel 13
- MySQL 8 (Docker) / SQLite (тесты)
- `darkaonline/l5-swagger` — Swagger UI и генерация OpenAPI-спецификации из PHP-атрибутов
- PHPUnit — Feature-тесты API
- Docker / Docker Compose

## Запуск через Docker (рекомендуется)

Требуется только Docker и Docker Compose.

```bash
docker compose up -d --build
```

При первом старте контейнер `app`:
1. дожидается готовности MySQL (healthcheck),
2. создаёт `.env` из `.env.example`, если файла нет,
3. генерирует `APP_KEY`,
4. выполняет миграции (`php artisan migrate --force`),
5. генерирует Swagger-документацию,
6. поднимает встроенный сервер PHP на `0.0.0.0:8000`.

После запуска:
- API доступно на `http://localhost:8000/api/tasks`
- Swagger UI — `http://localhost:8000/api/documentation`
- Сырая OpenAPI-спецификация — `http://localhost:8000/docs`

Остановить и удалить контейнеры: `docker compose down` (данные MySQL сохраняются в volume `db_data`, добавьте `-v`, чтобы удалить и их).

## Запуск локально (без Docker)

Требуется PHP 8.3+, Composer.

```bash
composer install
cp .env.example .env   # затем поправьте DB_* под вашу локальную БД, либо
                        # оставьте DB_CONNECTION=sqlite и создайте database/database.sqlite
php artisan key:generate
php artisan migrate
php artisan l5-swagger:generate
php artisan serve
```

## Примеры запросов

```bash
# Создание задачи
curl -X POST http://localhost:8000/api/tasks \
  -H "Content-Type: application/json" \
  -d '{
        "title": "Задача1",
        "description": "Задача1 описание",
        "due_date": "2025-01-20T15:00:00",
        "priority": "высокий",
        "category": "Работа",
        "status": "не выполнена"
      }'

# Список задач: поиск + сортировка + пагинация
curl "http://localhost:8000/api/tasks?search=Задача1&sort=due_date&order=asc&page=1&per_page=10"

# Обновление (частичное)
curl -X PUT http://localhost:8000/api/tasks/1 \
  -H "Content-Type: application/json" \
  -d '{"status": "выполнена", "priority": "низкий"}'

# Удаление
curl -X DELETE http://localhost:8000/api/tasks/1
```

## Как тестировалось

1. **Автотесты (PHPUnit).** `tests/Feature/TaskApiTest.php` покрывает все эндпоинты: создание (успех + ошибки валидации по обязательному полю, длине названия и недопустимому значению приоритета), список с постраничным выводом, поиск по названию, сортировку по `due_date`, получение одной задачи (включая 404), обновление любого поля (включая 404), удаление (включая 404 при повторном обращении). Тесты используют SQLite in-memory (изолированная БД для тестового окружения, настроено в `phpunit.xml`) и `RefreshDatabase`, поэтому не требуют поднятого MySQL/Docker.

   Запуск:
   ```bash
   php artisan test
   ```

2. **Ручное тестирование через curl.** В процессе разработки каждый эндпоинт прогонялся вручную через `curl` — сначала на локальном `php artisan serve`, затем повторно на полностью поднятом Docker-стенде (`docker compose up`), чтобы убедиться, что миграции против MySQL, кодировка кириллицы и Swagger-документация работают одинаково в обоих окружениях.

3. **Swagger UI.** Использовался как для документирования, так и для ручной проверки — через `http://localhost:8000/api/documentation` можно выполнить любой запрос ("Try it out") и увидеть форму запроса/ответа, не открывая терминал.

## Структура API-документации (Swagger)

Аннотации OpenAPI оформлены PHP-атрибутами (`OA\Get`, `OA\Post` и т.д.) прямо над методами `app/Http/Controllers/Api/TaskController.php`, схемы данных — в `app/OpenApi/Schemas.php`. Спецификация генерируется командой:

```bash
php artisan l5-swagger:generate
```
