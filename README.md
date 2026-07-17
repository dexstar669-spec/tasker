# Task Manager REST API

REST API для управления списком задач на PHP + SQLite.

## Структура проекта

```
tasker/
├── api/                    # API маршруты
│   ├── index.php           # API front controller
│   └── .htaccess           # URL rewriting
├── src/                    # Источники приложения
│   ├── Config/
│   │   └── Database.php    # Подключение к SQLite
│   ├── Controllers/
│   │   └── TaskController.php  # Логика CRUD
│   └── Models/
│       └── Task.php        # Модель задачи (работа с БД)
├── public/                 # Фронтенд
│   ├── index.html          # UI на jQuery
│   ├── css/style.css
│   ├── js/app.js
│   └── swagger/            # Swagger UI
│       └── index.html
├── docs/
│   └── swagger.json        # OpenAPI 3.0 спецификация
├── tests/                  # PHPUnit тесты
│   ├── ApiTest.php         # Unit-тесты контроллера
│   └── IntegrationTest.php # Интеграционные тесты (HTTP)
├── data/                   # Директория для SQLite (создаётся автоматически)
├── composer.json
├── phpunit.xml
├── Dockerfile
├── docker-compose.yml
└── .htaccess
```

## Установка и запуск

### Вариант 1: Локально (XAMPP / Apache)

1. Убедитесь, что Apache и модуль `mod_rewrite` включены.
2. Поместите проект в `htdocs/tasker`.
3. Установите зависимости:
   ```bash
   php composer.phar install
   ```
4. Откройте в браузере: `http://localhost/tasker/`
5. API доступен по адресу: `http://localhost/tasker/api/tasks`
6. Swagger UI: `http://localhost/tasker/swagger/`

### Вариант 2: Docker

```bash
docker-compose up -d
```

Приложение будет доступно на `http://localhost:8080`.

## API Endpoints

| Метод | URL | Описание |
|-------|-----|----------|
| GET | `/api/tasks` | Список задач (search, sort, page, per_page) |
| POST | `/api/tasks` | Создать задачу |
| GET | `/api/tasks/{id}` | Получить задачу по ID |
| PUT | `/api/tasks/{id}` | Обновить задачу |
| DELETE | `/api/tasks/{id}` | Удалить задачу |

### Параметры запроса (GET /api/tasks)

| Параметр | Описание | Пример |
|----------|----------|--------|
| `search` | Поиск по названию | `?search=Задача` |
| `sort` | Сортировка (due_date, created_at) | `?sort=due_date` |
| `order` | Порядок сортировки (ASC/DESC) | `?order=DESC` |
| `page` | Номер страницы | `?page=2` |
| `per_page` | Записей на страницу (max 100) | `?per_page=20` |

### Примеры запросов

**Создание задачи:**
```json
POST /api/tasks
{
  "title": "Задача1",
  "description": "Описание задачи",
  "due_date": "2025-01-20T15:00:00",
  "priority": "высокий",
  "category": "Работа",
  "status": "не выполнена"
}
```

**Ответ:**
```json
{
  "error": false,
  "id": 1,
  "message": "Task created successfully"
}
```

**Постраничный вывод:**
```
GET /api/tasks?page=1&per_page=10
```

## Тестирование

### Unit-тесты

```bash
php vendor/bin/phpunit
```

Запускает 21 unit-тест используя SQLite :memory: для изоляции.

### Интеграционные тесты

Требуется запущенный сервер. В `tests/IntegrationTest.php` используются HTTP-запросы через Guzzle.

```bash
# Сначала запустите сервер, затем:
php vendor/bin/phpunit --testsuite "Integration"
```

### Ручное тестирование

- **Браузер**: откройте `http://localhost/tasker/` — полноценный UI с формой, фильтрами и пагинацией
- **Swagger UI**: откройте `http://localhost/tasker/swagger/` — интерактивная документация
- **curl**: команды для быстрой проверки:

```bash
# Создание
curl -X POST http://localhost/tasker/api/tasks \
  -H "Content-Type: application/json" \
  -d '{"title":"Тест","priority":"high","category":"Работа"}'

# Список с пагинацией
curl "http://localhost/tasker/api/tasks?page=1&per_page=5"

# Поиск
curl "http://localhost/tasker/api/tasks?search=Тест"

# Сортировка
curl "http://localhost/tasker/api/tasks?sort=due_date&order=ASC"
```

## Инструменты тестирования

- **PHPUnit 11** — unit и интеграционные тесты
- **Guzzle** — HTTP-клиент для интеграционных тестов
- **Swagger UI** — интерактивная документация и тестирование API
- **jQuery** — фронтенд UI для ручного тестирования
- **curl** — быстрая проверка из командной строки

## Технологии

- **PHP 8.2+**
- **SQLite** (через PDO)
- **jQuery 3.7**
- **Swagger UI 5.x**
- **PHPUnit 11**
- **Docker** (php:8.3-apache)
