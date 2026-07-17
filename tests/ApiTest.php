<?php

declare(strict_types=1);

namespace Tests;

use App\Config\Database;
use App\Controllers\TaskController;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for TaskController.
 * Uses SQLite :memory: for fast, isolated tests.
 */
class ApiTest extends TestCase
{
    private TaskController $controller;

    protected function setUp(): void
    {
        Database::resetInstance();
        putenv('DB_PATH=:memory:');
        $this->controller = new TaskController();
    }

    // ── CREATE ──────────────────────────────────────────────────

    public function testCreateTask(): void
    {
        $result = $this->controller->create([
            'title'       => 'Тестовая задача',
            'description' => 'Описание',
            'priority'    => 'high',
            'category'    => 'Работа',
        ]);

        $this->assertFalse($result['error']);
        $this->assertArrayHasKey('id', $result);
        $this->assertIsInt($result['id']);
        $this->assertEquals('Task created successfully', $result['message']);
    }

    public function testCreateTaskWithRussianStatusAndPriority(): void
    {
        $result = $this->controller->create([
            'title'    => 'Задача на русском',
            'status'   => 'не выполнена',
            'priority' => 'высокий',
        ]);

        $this->assertFalse($result['error']);

        $task = $this->controller->show($result['id']);
        $this->assertEquals('pending', $task['status']);
        $this->assertEquals('high', $task['priority']);
    }

    public function testCreateTaskWithoutTitleFails(): void
    {
        $result = $this->controller->create([
            'description' => 'Без названия',
        ]);

        $this->assertTrue($result['error']);
        $this->assertStringContainsString('title', $result['messages'][0]);
    }

    public function testCreateTaskTitleTooLongFails(): void
    {
        $result = $this->controller->create([
            'title' => str_repeat('A', 256),
        ]);

        $this->assertTrue($result['error']);
    }

    // ── READ ────────────────────────────────────────────────────

    public function testGetAllTasks(): void
    {
        $this->controller->create(['title' => 'Задача 1']);
        $this->controller->create(['title' => 'Задача 2']);

        $result = $this->controller->index([]);

        $this->assertIsArray($result);
        $this->assertCount(2, $result);
    }

    public function testGetTaskById(): void
    {
        $created = $this->controller->create(['title' => 'Найти меня']);
        $task = $this->controller->show($created['id']);

        $this->assertNotNull($task);
        $this->assertEquals('Найти меня', $task['title']);
    }

    public function testGetNonexistentTaskReturnsNull(): void
    {
        $task = $this->controller->show(9999);
        $this->assertNull($task);
    }

    // ── SEARCH ──────────────────────────────────────────────────

    public function testSearchByTitle(): void
    {
        $this->controller->create(['title' => 'Купить молоко']);
        $this->controller->create(['title' => 'Написать код']);
        $this->controller->create(['title' => 'Купить хлеб']);

        $result = $this->controller->index(['search' => 'Купить']);

        $this->assertCount(2, $result);
        foreach ($result as $task) {
            $this->assertStringContainsString('Купить', $task['title']);
        }
    }

    public function testSearchNoResults(): void
    {
        $this->controller->create(['title' => 'Тест']);

        $result = $this->controller->index(['search' => 'Несуществующее']);
        $this->assertCount(0, $result);
    }

    // ── SORT ────────────────────────────────────────────────────

    public function testSortByDueDate(): void
    {
        $this->controller->create(['title' => 'Позже',  'due_date' => '2025-12-31T10:00:00']);
        $this->controller->create(['title' => 'Раньше', 'due_date' => '2025-01-01T10:00:00']);

        $result = $this->controller->index(['sort' => 'due_date', 'order' => 'ASC']);

        $this->assertEquals('Раньше', $result[0]['title']);
        $this->assertEquals('Позже', $result[1]['title']);
    }

    public function testSortByCreatedAt(): void
    {
        $this->controller->create(['title' => 'Вторая']);
        $this->controller->create(['title' => 'Первая']);

        $result = $this->controller->index(['sort' => 'created_at', 'order' => 'ASC']);

        // First created should come first
        $this->assertEquals('Вторая', $result[0]['title']);
    }

    // ── PAGINATION ──────────────────────────────────────────────

    public function testPagination(): void
    {
        for ($i = 1; $i <= 15; $i++) {
            $this->controller->create(['title' => "Задача {$i}"]);
        }

        $result = $this->controller->index(['page' => '2', 'per_page' => '5']);

        $this->assertArrayHasKey('data', $result);
        $this->assertArrayHasKey('pagination', $result);
        $this->assertCount(5, $result['data']);
        $this->assertEquals(2, $result['pagination']['page']);
        $this->assertEquals(15, $result['pagination']['total']);
        $this->assertEquals(3, $result['pagination']['total_pages']);
    }

    public function testPaginationFirstPage(): void
    {
        for ($i = 1; $i <= 3; $i++) {
            $this->controller->create(['title' => "Задача {$i}"]);
        }

        $result = $this->controller->index(['page' => '1', 'per_page' => '10']);

        $this->assertCount(3, $result['data']);
        $this->assertEquals(1, $result['pagination']['page']);
        $this->assertEquals(1, $result['pagination']['total_pages']);
    }

    // ── UPDATE ──────────────────────────────────────────────────

    public function testUpdateTask(): void
    {
        $created = $this->controller->create(['title' => 'Старое название']);

        $result = $this->controller->update($created['id'], [
            'title'    => 'Новое название',
            'priority' => 'high',
        ]);

        $this->assertFalse($result['error']);

        $task = $this->controller->show($created['id']);
        $this->assertEquals('Новое название', $task['title']);
        $this->assertEquals('high', $task['priority']);
    }

    public function testUpdateTaskStatus(): void
    {
        $created = $this->controller->create(['title' => 'Задача']);

        $result = $this->controller->update($created['id'], [
            'status' => 'completed',
        ]);

        $this->assertFalse($result['error']);

        $task = $this->controller->show($created['id']);
        $this->assertEquals('completed', $task['status']);
    }

    public function testUpdateNonexistentTaskFails(): void
    {
        $result = $this->controller->update(9999, ['title' => 'Нет']);

        $this->assertTrue($result['error']);
    }

    public function testUpdateValidationFails(): void
    {
        $created = $this->controller->create(['title' => 'Тест']);

        $result = $this->controller->update($created['id'], [
            'status' => 'invalid_status',
        ]);

        $this->assertTrue($result['error']);
    }

    // ── DELETE ──────────────────────────────────────────────────

    public function testDeleteTask(): void
    {
        $created = $this->controller->create(['title' => 'Удалить']);

        $result = $this->controller->delete($created['id']);

        $this->assertFalse($result['error']);
        $this->assertNull($this->controller->show($created['id']));
    }

    public function testDeleteNonexistentTaskFails(): void
    {
        $result = $this->controller->delete(9999);

        $this->assertTrue($result['error']);
    }

    // ── Edge cases ──────────────────────────────────────────────

    public function testCreateMinimalTask(): void
    {
        $result = $this->controller->create(['title' => 'Минимальная']);

        $this->assertFalse($result['error']);

        $task = $this->controller->show($result['id']);
        $this->assertEquals('Минимальная', $task['title']);
        $this->assertEquals('', $task['description']);
        $this->assertEquals('pending', $task['status']);
        $this->assertEquals('medium', $task['priority']);
    }

    public function testInvalidPriorityFails(): void
    {
        $result = $this->controller->create([
            'title'    => 'Тест',
            'priority' => 'критический',
        ]);

        $this->assertTrue($result['error']);
    }
}
