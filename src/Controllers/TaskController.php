<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Task;

class TaskController
{
    private Task $model;

    public function __construct(?Task $model = null)
    {
        $this->model = $model ?? new Task();
    }

    /**
     * GET /api/tasks — list tasks with optional search, sort, pagination.
     */
    public function index(array $queryParams): array
    {
        $search = $queryParams['search'] ?? null;
        $sort   = $queryParams['sort']   ?? null;
        $order  = $queryParams['order']  ?? 'ASC';

        // Pagination params
        $page    = isset($queryParams['page'])    ? max(1, (int) $queryParams['page'])           : null;
        $perPage = isset($queryParams['per_page']) ? max(1, min(100, (int) $queryParams['per_page'])) : null;

        $tasks = $this->model->getAll($search, $sort, $order, $page, $perPage);

        // If pagination requested, return paginated envelope
        if ($page !== null && $perPage !== null) {
            $total = $this->model->countAll($search);
            $totalPages = (int) ceil($total / $perPage);

            return [
                'data'       => $tasks,
                'pagination' => [
                    'page'        => $page,
                    'per_page'    => $perPage,
                    'total'       => $total,
                    'total_pages' => $totalPages,
                ],
            ];
        }

        return $tasks;
    }

    /**
     * GET /api/tasks/{id} — get one task.
     */
    public function show(int $id): ?array
    {
        return $this->model->getById($id);
    }

    /**
     * POST /api/tasks — create a task.
     */
    public function create(array $body): array
    {
        $errors = $this->validate($body, true);
        if (!empty($errors)) {
            return ['error' => true, 'messages' => $errors];
        }

        // Map Russian status/priority to internal values
        $body = $this->mapStatusPriority($body);

        $id = $this->model->create($body);

        return ['error' => false, 'id' => $id, 'message' => 'Task created successfully'];
    }

    /**
     * PUT /api/tasks/{id} — update a task.
     */
    public function update(int $id, array $body): array
    {
        $existing = $this->model->getById($id);
        if ($existing === null) {
            return ['error' => true, 'messages' => ['Task not found']];
        }

        $errors = $this->validate($body, false);
        if (!empty($errors)) {
            return ['error' => true, 'messages' => $errors];
        }

        $body = $this->mapStatusPriority($body);

        $this->model->update($id, $body);

        return ['error' => false, 'message' => 'Task updated successfully'];
    }

    /**
     * DELETE /api/tasks/{id} — delete a task.
     */
    public function delete(int $id): array
    {
        $deleted = $this->model->delete($id);

        if (!$deleted) {
            return ['error' => true, 'messages' => ['Task not found']];
        }

        return ['error' => false, 'message' => 'Task deleted successfully'];
    }

    // ── Private helpers ──────────────────────────────────────────

    private function validate(array $data, bool $required): array
    {
        $errors = [];

        if ($required && empty($data['title'])) {
            $errors[] = 'Field "title" is required';
        } elseif (isset($data['title']) && strlen($data['title']) > 255) {
            $errors[] = 'Field "title" must not exceed 255 characters';
        }

        if (isset($data['status'])) {
            $allowed = ['pending', 'completed', 'не выполнена', 'выполнена'];
            if (!in_array($data['status'], $allowed, true)) {
                $errors[] = 'Field "status" must be: pending, completed, не выполнена, выполнена';
            }
        }

        if (isset($data['priority'])) {
            $allowed = ['low', 'medium', 'high', 'низкий', 'средний', 'высокий'];
            if (!in_array($data['priority'], $allowed, true)) {
                $errors[] = 'Field "priority" must be: low, medium, high, низкий, средний, высокий';
            }
        }

        return $errors;
    }

    /**
     * Map user-facing Russian strings to internal DB values.
     */
    private function mapStatusPriority(array $data): array
    {
        if (isset($data['status'])) {
            $map = [
                'не выполнена' => 'pending',
                'выполнена'    => 'completed',
            ];
            $data['status'] = $map[$data['status']] ?? $data['status'];
        }

        if (isset($data['priority'])) {
            $map = [
                'низкий'  => 'low',
                'средний' => 'medium',
                'высокий' => 'high',
            ];
            $data['priority'] = $map[$data['priority']] ?? $data['priority'];
        }

        return $data;
    }
}
