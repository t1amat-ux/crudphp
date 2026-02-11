# Todo API (PHP + SQLite)

Простое REST API для управления задачами (To-Do List) на чистом PHP с использованием SQLite.


### Функционал:
- Создание задачи (POST /tasks)
- Просмотр всех задач (GET /tasks)
- Просмотр одной задачи (GET /tasks/{id})
- Обновление задачи (PUT /tasks/{id})
- Удаление задачи (DELETE /tasks/{id})
- Валидация данных
- SQLite база данных
- Веб-интерфейс для тестирования
- Подробная обработка ошибок

## 🚀 Быстрый старт

### Требования
- PHP 7.4 или выше
- SQLite3 (расширение php_pdo_sqlite)
- Composer (опционально)

### Установка

```bash
# 1. Клонировать репозиторий
git clone https://github.com/t1amat-ux/crudphp.git
cd todo-api

# 2. Инициализировать базу данных
php init_db.php

# 3. Запустить сервер
php -S localhost:8000 server.php

# 4. Открыть в браузере
http://localhost:8000