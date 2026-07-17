<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\Database;
use PDO;

class Task
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnection();
    }

    /**
     * Get all tasks with optional search, sort, and pagination.
     */
    public function getAll(
        ?string $search = null,
        ?string $sort = null,
        string $order = 'ASC',
        ?int $page = null,
        ?int $perPage = null
    ): array {
        $sql = 'SELECT * FROM tasks';
        $params = [];
        $conditions = [];

        if ($search !== null && $search !== '') {
            $conditions[] = 'title LIKE :search';
            $params[':search'] = '%' . $search . '%';
        }

        if (!empty($conditions)) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }

        // Sorting
        $allowedSorts = ['due_date', 'created_at'];
        $sortField = in_array($sort, $allowedSorts) ? $sort : null;

        if ($sortField !== null) {
            $orderUpper = strtoupper($order) === 'DESC' ? 'DESC' : 'ASC';
            $sql .= " ORDER BY {$sortField} {$orderUpper} NULLS LAST";
        } else {
            $sql .= ' ORDER BY id DESC';
        }

        // Pagination
        if ($page !== null && $perPage !== null) {
            $offset = ($page - 1) * $perPage;
            $sql .= ' LIMIT :limit OFFSET :offset';
            $params[':limit'] = $perPage;
            $params[':offset'] = $offset;
        }

        $stmt = $this->db->prepare($sql);

        foreach ($params as $key => $value) {
            if ($key === ':limit' || $key === ':offset') {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value, PDO::PARAM_STR);
            }
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Count total tasks (for pagination metadata), with optional search filter.
     */
    public function countAll(?string $search = null): int
    {
        $sql = 'SELECT COUNT(*) FROM tasks';
        $params = [];

        if ($search !== null && $search !== '') {
            $sql .= ' WHERE title LIKE :search';
            $params[':search'] = '%' . $search . '%';
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Get a single task by ID.
     */
    public function getById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM tasks WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $task = $stmt->fetch();

        return $task ?: null;
    }

    /**
     * Create a new task. Returns the new task's ID.
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare('
            INSERT INTO tasks (title, description, due_date, created_at, status, priority, category)
            VALUES (:title, :description, :due_date, :created_at, :status, :priority, :category)
        ');

        $stmt->execute([
            ':title'       => $data['title'],
            ':description' => $data['description'] ?? '',
            ':due_date'    => $data['due_date'] ?? null,
            ':created_at'  => $data['created_at'] ?? date('Y-m-d\TH:i:s'),
            ':status'      => $data['status'] ?? 'pending',
            ':priority'    => $data['priority'] ?? 'medium',
            ':category'    => $data['category'] ?? '',
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Update an existing task. Returns true if a row was updated.
     */
    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = [':id' => $id];

        $allowed = ['title', 'description', 'due_date', 'created_at', 'status', 'priority', 'category'];

        foreach ($allowed as $field) {
            if (array_key_exists($field, $data)) {
                $fields[] = "{$field} = :{$field}";
                $params[":{$field}"] = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $sql = 'UPDATE tasks SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->rowCount() > 0;
    }

    /**
     * Delete a task by ID. Returns true if a row was deleted.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM tasks WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }
}
