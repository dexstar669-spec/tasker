<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\TestCase;

/**
 * Integration tests — hit the API over HTTP using Guzzle.
 * Requires the local server to be running on http://localhost:80/tasker/api.
 */
class IntegrationTest extends TestCase
{
    private string $baseUrl = 'http://localhost:80/tasker/api';

    private function getClient(): \GuzzleHttp\Client
    {
        return new \GuzzleHttp\Client([
            'base_uri' => $this->baseUrl,
            'http_errors' => false,
            'headers' => ['Content-Type' => 'application/json'],
        ]);
    }

    public function testCreateAndGetTask(): void
    {
        $client = $this->getClient();

        // Create
        $res = $client->post('/tasks', [
            'json' => [
                'title'       => 'Интеграционная задача',
                'description' => 'Тестовое описание',
                'priority'    => 'high',
                'category'    => 'Тест',
            ],
        ]);

        $this->assertEquals(200, $res->getStatusCode());
        $body = json_decode((string) $res->getBody(), true);
        $this->assertFalse($body['error']);
        $id = $body['id'];

        // Get
        $res = $client->get("/tasks/{$id}");
        $this->assertEquals(200, $res->getStatusCode());
        $task = json_decode((string) $res->getBody(), true);
        $this->assertEquals('Интеграционная задача', $task['title']);
        $this->assertEquals('high', $task['priority']);

        // Cleanup
        $client->delete("/tasks/{$id}");
    }

    public function testSearchAndSort(): void
    {
        $client = $this->getClient();

        // Create two tasks
        $client->post('/tasks', ['json' => ['title' => 'Alpha задача', 'due_date' => '2025-06-01T10:00:00']]);
        $client->post('/tasks', ['json' => ['title' => 'Beta задача',  'due_date' => '2025-01-01T10:00:00']]);

        // Search
        $res = $client->get('/tasks', ['query' => ['search' => 'Alpha']]);
        $tasks = json_decode((string) $res->getBody(), true);
        $this->assertGreaterThanOrEqual(1, count($tasks));
        $this->assertEquals('Alpha задача', $tasks[0]['title']);

        // Sort
        $res = $client->get('/tasks', ['query' => ['sort' => 'due_date', 'order' => 'ASC']]);
        $tasks = json_decode((string) $res->getBody(), true);
        $this->assertGreaterThan(0, count($tasks));

        // Cleanup
        foreach ($tasks as $t) {
            $client->delete("/tasks/{$t['id']}");
        }
    }

    public function testPagination(): void
    {
        $client = $this->getClient();
        $ids = [];

        // Create 12 tasks
        for ($i = 1; $i <= 12; $i++) {
            $res = $client->post('/tasks', ['json' => ['title' => "Пагинация {$i}"]]);
            $body = json_decode((string) $res->getBody(), true);
            $ids[] = $body['id'];
        }

        // Get page 1
        $res = $client->get('/tasks', ['query' => ['page' => 1, 'per_page' => 5]]);
        $data = json_decode((string) $res->getBody(), true);
        $this->assertArrayHasKey('data', $data);
        $this->assertCount(5, $data['data']);
        $this->assertEquals(12, $data['pagination']['total']);
        $this->assertEquals(3, $data['pagination']['total_pages']);

        // Cleanup
        foreach ($ids as $id) {
            $client->delete("/tasks/{$id}");
        }
    }

    public function testUpdateAndDelete(): void
    {
        $client = $this->getClient();

        // Create
        $res = $client->post('/tasks', ['json' => ['title' => 'Обновить']]);
        $body = json_decode((string) $res->getBody(), true);
        $id = $body['id'];

        // Update
        $res = $client->put("/tasks/{$id}", ['json' => ['title' => 'Обновлено', 'status' => 'completed']]);
        $body = json_decode((string) $res->getBody(), true);
        $this->assertFalse($body['error']);

        // Verify update
        $res = $client->get("/tasks/{$id}");
        $task = json_decode((string) $res->getBody(), true);
        $this->assertEquals('Обновлено', $task['title']);
        $this->assertEquals('completed', $task['status']);

        // Delete
        $res = $client->delete("/tasks/{$id}");
        $body = json_decode((string) $res->getBody(), true);
        $this->assertFalse($body['error']);

        // Verify deletion
        $res = $client->get("/tasks/{$id}");
        $this->assertEquals(404, $res->getStatusCode());
    }

    public function testCreateWithoutTitleReturns400(): void
    {
        $client = $this->getClient();

        $res = $client->post('/tasks', ['json' => ['description' => 'Без заголовка']]);
        $body = json_decode((string) $res->getBody(), true);
        $this->assertTrue($body['error']);
    }

    public function testGetNonexistentReturns404(): void
    {
        $client = $this->getClient();
        $res = $client->get('/tasks/99999');
        $this->assertEquals(404, $res->getStatusCode());
    }
}
