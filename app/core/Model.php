<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - Base Model
 * Provides shared PDO database access and safe CRUD helpers for all models.
 */
abstract class Model
{
    protected Database $db;
    protected string $table = '';
    protected string $primaryKey = 'id';

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    /**
     * Find a single record by primary key.
     */
    public function find(int $id): ?array
    {
        $table = $this->assertSafeIdentifier($this->table);
        $pk = $this->assertSafeIdentifier($this->primaryKey);

        $sql = "SELECT * FROM `{$table}` WHERE `{$pk}` = :id LIMIT 1";
        return $this->db->fetch($sql, ['id' => $id]);
    }

    /**
     * Find a single record by a specific column value.
     */
    public function findBy(string $column, mixed $value): ?array
    {
        $table = $this->assertSafeIdentifier($this->table);
        $col = $this->assertSafeIdentifier($column);

        $sql = "SELECT * FROM `{$table}` WHERE `{$col}` = :value LIMIT 1";
        return $this->db->fetch($sql, ['value' => $value]);
    }

    /**
     * Fetch all records from the model's table.
     */
    public function all(string $orderBy = 'id DESC'): array
    {
        $table = $this->assertSafeIdentifier($this->table);
        $safeOrder = $this->assertSafeOrderBy($orderBy);

        $sql = "SELECT * FROM `{$table}` ORDER BY {$safeOrder}";
        return $this->db->fetchAll($sql);
    }

    /**
     * Count total records in the model's table.
     */
    public function countAll(): int
    {
        $table = $this->assertSafeIdentifier($this->table);
        $row = $this->db->fetch("SELECT COUNT(*) AS total FROM `{$table}`");
        return (int) ($row['total'] ?? 0);
    }

    /**
     * Delete a record by primary key.
     */
    public function deleteById(int $id): int
    {
        $table = $this->assertSafeIdentifier($this->table);
        $pk = $this->assertSafeIdentifier($this->primaryKey);

        $sql = "DELETE FROM `{$table}` WHERE `{$pk}` = :id";
        return $this->db->execute($sql, ['id' => $id]);
    }

    /**
     * Transaction wrappers.
     */
    public function beginTransaction(): bool
    {
        return $this->db->beginTransaction();
    }

    public function commit(): bool
    {
        return $this->db->commit();
    }

    public function rollBack(): bool
    {
        return $this->db->rollBack();
    }

    /**
     * Validate SQL table/column identifiers to prevent SQL injection.
     */
    protected function assertSafeIdentifier(string $identifier): string
    {
        if ($identifier === '' || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identifier)) {
            throw new InvalidArgumentException('Invalid SQL identifier: ' . $identifier);
        }

        return $identifier;
    }

    /**
     * Validate simple ORDER BY clauses such as "created_at DESC".
     */
    protected function assertSafeOrderBy(string $orderBy): string
    {
        $trimmed = trim($orderBy);
        if (!preg_match('/^([a-zA-Z_][a-zA-Z0-9_]*)(?:\s+(ASC|DESC))?$/i', $trimmed, $matches)) {
            throw new InvalidArgumentException('Invalid ORDER BY clause: ' . $orderBy);
        }

        $column = $matches[1];
        $direction = isset($matches[2]) ? strtoupper($matches[2]) : 'ASC';

        return "`{$column}` {$direction}";
    }
}