<?php

namespace App\Services;

/**
 * AdminModuleWriteService - validated writes for the Admin Module Engine.
 *
 * Takes a raw PDO (not the Database singleton) so a CLI test can wrap a write
 * in a transaction and roll it back - no business row is ever left behind by
 * testing.
 *
 * The registry (config/admin_modules.php) declares the form fields; this
 * service only accepts those fields, validates their type/range/options and
 * writes them with placeholders. Table/column names never come from a request.
 */
class AdminModuleWriteService
{
    private \PDO $pdo;

    /** @var array<string, array<string, array{nullable: bool, default: mixed}>> */
    private array $tableInfoCache = [];

    public function __construct(\PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Validates request input against the registry form fields.
     *
     * @param array<string, array<string, mixed>> $formFields name => descriptor
     * @param array<string, mixed> $input
     * @return array{0: array<string, mixed>, 1: array<string, string>} [clean, fieldErrors]
     */
    public function validate(array $formFields, array $input): array
    {
        $clean = [];
        $errors = [];
        foreach ($formFields as $name => $field) {
            $type = (string)($field['type'] ?? 'text');
            $required = (bool)($field['required'] ?? false);
            $label = (string)($field['label'] ?? $name);
            $raw = $input[$name] ?? null;

            if (is_array($raw) || is_object($raw)) {
                $errors[$name] = "{$label} must be a single value";
                continue;
            }
            $value = $raw === null ? '' : trim((string)$raw);

            if ($value === '') {
                if ($required) {
                    $errors[$name] = "{$label} is required";
                }
                // Optional empties are omitted: DB defaults apply on insert,
                // and the column stays unchanged on edit.
                continue;
            }

            switch ($type) {
                case 'int':
                    if (!preg_match('/^-?\d+$/', $value)) {
                        $errors[$name] = "{$label} must be a number";
                        break;
                    }
                    $intValue = (int)$value;
                    if (isset($field['min']) && is_numeric($field['min']) && $intValue < (int)$field['min']) {
                        $errors[$name] = "{$label} must be at least " . (int)$field['min'];
                        break;
                    }
                    if (isset($field['max']) && is_numeric($field['max']) && $intValue > (int)$field['max']) {
                        $errors[$name] = "{$label} must be at most " . (int)$field['max'];
                        break;
                    }
                    $clean[$name] = $intValue;
                    break;
                case 'decimal':
                    if (!preg_match('/^\d{1,12}(\.\d{1,4})?$/', $value)) {
                        $errors[$name] = "{$label} must be a number";
                        break;
                    }
                    $decimalValue = (float)$value;
                    if (isset($field['min']) && is_numeric($field['min']) && $decimalValue < (float)$field['min']) {
                        $errors[$name] = "{$label} must be at least " . $field['min'];
                        break;
                    }
                    if (isset($field['max']) && is_numeric($field['max']) && $decimalValue > (float)$field['max']) {
                        $errors[$name] = "{$label} must be at most " . $field['max'];
                        break;
                    }
                    $clean[$name] = $decimalValue;
                    break;
                case 'select':
                    $options = is_array($field['options'] ?? null) ? $field['options'] : [];
                    if (!array_key_exists($value, $options)) {
                        $errors[$name] = "{$label} has an invalid value";
                        break;
                    }
                    $clean[$name] = $value;
                    break;
                case 'email':
                    if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[$name] = "{$label} must be a valid email";
                        break;
                    }
                    $clean[$name] = $value;
                    break;
                case 'date':
                    $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);
                    if (!$date || $date->format('Y-m-d') !== $value) {
                        $errors[$name] = "{$label} must be a date (YYYY-MM-DD)";
                        break;
                    }
                    $clean[$name] = $value;
                    break;
                default: // text, textarea
                    if (isset($field['max']) && is_numeric($field['max']) && mb_strlen($value) > (int)$field['max']) {
                        $errors[$name] = "{$label} must be at most " . (int)$field['max'] . ' characters';
                        break;
                    }
                    // TEXT columns cap at 64 KB in bytes; catch it here instead
                    // of a MySQL 1406 -> generic 500 (multibyte content).
                    if (strlen($value) > 60000) {
                        $errors[$name] = "{$label} is too long (max 60 KB)";
                        break;
                    }
                    $clean[$name] = $value;
            }
        }
        return [$clean, $errors];
    }

    /**
     * Inserts a validated row. Tenant id is always forced from the caller.
     *
     * @param array<string, mixed> $values already-validated field values
     * @param array<int, mixed> $whereParams tenant/soft-delete predicate params
     * @return array<string, mixed> the created row (safe columns only)
     */
    public function create(
        string $table,
        string $pk,
        array $values,
        int $tenantId,
        string $whereSql,
        array $whereParams,
        array $readColumns
    ): array {
        $info = $this->tableInfo($table);
        $columns = ['tenant_id'];
        $params = [$tenantId];
        foreach ($values as $name => $value) {
            if (!isset($info[$name])) {
                throw new \RuntimeException("Registry form field missing from table: {$name}");
            }
            $columns[] = $name;
            $params[] = $value;
        }
        $quotedTable = $this->quote($table);
        $colSql = implode(', ', array_map([$this, 'quote'], $columns));
        $ph = implode(', ', array_fill(0, count($columns), '?'));
        // Write + read-back in one transaction: a failed read-back must not
        // leave an unaudited row behind (review MEDIUM-2). The caller's
        // transaction (tests) is never committed or rolled back here.
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }
        try {
            $stmt = $this->pdo->prepare("INSERT INTO {$quotedTable} ({$colSql}) VALUES ({$ph})");
            $stmt->execute($params);
            $id = (int)$this->pdo->lastInsertId();
            $row = $this->readBack($table, $pk, $id, $whereSql, $whereParams, $readColumns);
            if ($ownsTransaction) {
                $this->pdo->commit();
            }
            return $row;
        } catch (\Throwable $e) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Updates whitelisted fields on one row inside the caller's predicate.
     *
     * @return array{row: array<string, mixed>|null, changed: bool}
     */
    public function update(
        string $table,
        string $pk,
        int $id,
        array $values,
        string $whereSql,
        array $whereParams,
        array $readColumns
    ): array {
        $info = $this->tableInfo($table);
        $sets = [];
        $params = [];
        foreach ($values as $name => $value) {
            if (!isset($info[$name])) {
                throw new \RuntimeException("Registry form field missing from table: {$name}");
            }
            $sets[] = $this->quote($name) . ' = ?';
            $params[] = $value;
        }
        if ($sets === []) {
            throw new \RuntimeException('Nothing to update');
        }
        if (isset($info['updated_at'])) {
            $sets[] = '`updated_at` = NOW()';
        }
        $quotedTable = $this->quote($table);
        $where = "({$whereSql}) AND " . $this->quote($pk) . ' = ?';
        $whereParamsWithId = array_merge($whereParams, [$id]);

        // Pre-read: distinguish "not found" and "no actual change" from a real
        // update. updated_at = NOW() would otherwise always report a change.
        $currentCols = array_map([$this, 'quote'], array_keys($values));
        $currentStmt = $this->pdo->prepare(
            'SELECT ' . implode(', ', $currentCols) . " FROM {$quotedTable} WHERE {$where} LIMIT 1"
        );
        $currentStmt->execute($whereParamsWithId);
        $current = $currentStmt->fetch(\PDO::FETCH_ASSOC);
        if (!$current) {
            return ['row' => null, 'changed' => false];
        }
        $differs = false;
        foreach ($values as $name => $value) {
            if ((string)($current[$name] ?? '') !== (string)$value) {
                $differs = true;
                break;
            }
        }
        if (!$differs) {
            return [
                'row' => $this->readBack($table, $pk, $id, $whereSql, $whereParams, $readColumns),
                'changed' => false,
            ];
        }

        $allParams = array_merge($params, $whereParams, [$id]);
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }
        try {
            $stmt = $this->pdo->prepare("UPDATE {$quotedTable} SET " . implode(', ', $sets) . " WHERE {$where}");
            $stmt->execute($allParams);
            $changed = $stmt->rowCount() > 0;
            $row = $this->readBack($table, $pk, $id, $whereSql, $whereParams, $readColumns);
            if ($ownsTransaction) {
                $this->pdo->commit();
            }
            return ['row' => $row, 'changed' => $changed];
        } catch (\Throwable $e) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /** @param array<int, string> $readColumns */
    private function readBack(
        string $table,
        string $pk,
        int $id,
        string $whereSql,
        array $whereParams,
        array $readColumns
    ): array {
        $cols = [];
        // The pk is always returned (callers audit by it).
        foreach (array_values(array_unique(array_merge([$pk], $readColumns))) as $col) {
            if (!preg_match('/^[a-z0-9_]+$/', (string)$col)) {
                throw new \RuntimeException('Invalid read column');
            }
            $cols[] = $this->quote((string)$col);
        }
        $sql = 'SELECT ' . implode(', ', $cols) . ' FROM ' . $this->quote($table)
            . " WHERE ({$whereSql}) AND " . $this->quote($pk) . ' = ? LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(array_merge($whereParams, [$id]));
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            throw new \RuntimeException('Written row could not be read back');
        }
        return $row;
    }

    /** @return array<string, array{nullable: bool, default: mixed}> */
    private function tableInfo(string $table): array
    {
        if (isset($this->tableInfoCache[$table])) {
            return $this->tableInfoCache[$table];
        }
        if (!preg_match('/^[a-z0-9_]+$/', $table)) {
            throw new \RuntimeException('Invalid table');
        }
        $stmt = $this->pdo->prepare(
            'SELECT column_name, is_nullable, column_default, extra
             FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ?'
        );
        $stmt->execute([$table]);
        $info = [];
        foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
            $info[(string)$row['column_name']] = [
                'nullable' => strtoupper((string)$row['is_nullable']) === 'YES',
                'default' => $row['column_default'],
            ];
        }
        if ($info === []) {
            throw new \RuntimeException('Unknown table');
        }
        return $this->tableInfoCache[$table] = $info;
    }

    private function quote(string $ident): string
    {
        if (!preg_match('/^[a-z0-9_]+$/', $ident)) {
            throw new \RuntimeException('Invalid identifier');
        }
        return '`' . $ident . '`';
    }
}
