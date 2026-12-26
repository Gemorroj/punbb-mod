<?php

// Make sure no one attempts to run this script "directly"
if (!\defined('PUN')) {
    exit;
}

final class DBResult
{
    /**
     * @var array<int, array<int, mixed>>
     */
    private array $rows;

    /**
     * @var array<int, string>
     */
    private array $columns;

    private int $position = 0;

    /**
     * @param array<int, array<int, mixed>> $rows
     * @param array<int, string>            $columns
     */
    public function __construct(array $rows, array $columns)
    {
        $this->rows = $rows;
        $this->columns = $columns;
    }

    public function fetch_assoc(): ?array
    {
        $row = $this->fetch_row();
        if (null === $row) {
            return null;
        }

        $assoc = [];
        foreach ($this->columns as $index => $column) {
            $assoc[$column] = $row[$index] ?? null;
        }

        return $assoc;
    }

    public function fetch_row(): ?array
    {
        if (!\array_key_exists($this->position, $this->rows)) {
            return null;
        }

        return $this->rows[$this->position++];
    }

    public function num_rows(): int
    {
        return \count($this->rows);
    }

    public function result(int $row = 0): mixed
    {
        if (!\array_key_exists($row, $this->rows)) {
            return false;
        }

        $this->position = $row + 1;

        return $this->rows[$row][0] ?? false;
    }

    public function free(): void
    {
        $this->rows = [];
        $this->position = 0;
    }
}

class DBLayer
{
    public ?string $prefix = null;
    private ?PDO $link_id = null;
    private int $last_error_no = 0;
    private string $last_error_msg = '';
    private int $affected_rows = 0;
    /**
     * @var array<int, array{0: string, 1: int|float}>
     */
    private array $saved_queries = [];
    private int $num_queries = 0;

    public function __construct(string $db_host, string $db_username, string $db_password, string $db_name)
    {
        $this->link_id = new PDO(
            self::build_dsn($db_host, $db_name),
            $db_username,
            $db_password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_NUM,
                PDO::ATTR_STRINGIFY_FETCHES => true,
                PDO::ATTR_EMULATE_PREPARES => true,
            ]
        );
    }

    private static function build_dsn(string $db_host, string $db_name): string
    {
        $host = $db_host;
        $port = null;
        if (1 === \substr_count($db_host, ':')) {
            [$candidate_host, $candidate_port] = \explode(':', $db_host, 2);
            if (\ctype_digit($candidate_port)) {
                $host = $candidate_host;
                $port = $candidate_port;
            }
        }

        $dsn = 'mysql:host='.$host;
        if (null !== $port) {
            $dsn .= ';port='.$port;
        }

        return $dsn.';dbname='.$db_name.';charset=utf8mb4';
    }

    public function query(string $sql): bool|DBResult
    {
        $stat = \defined('PUN_SHOW_QUERIES');
        if ($stat) {
            $q_start = \microtime(true);
        }

        $this->last_error_no = 0;
        $this->last_error_msg = '';
        $this->affected_rows = 0;

        try {
            $statement = $this->link_id->query($sql);
            if (!$statement) {
                if ($stat) {
                    $this->saved_queries[] = [$sql, 0];
                }

                return false;
            }

            $column_count = $statement->columnCount();
            if ($column_count > 0) {
                $columns = [];
                for ($i = 0; $i < $column_count; ++$i) {
                    $meta = $statement->getColumnMeta($i);
                    $columns[] = \is_array($meta) && isset($meta['name']) ? (string) $meta['name'] : (string) $i;
                }
                $rows = $statement->fetchAll(PDO::FETCH_NUM);
                $this->affected_rows = \count($rows);
                $result = new DBResult($rows, $columns);
            } else {
                $this->affected_rows = $statement->rowCount();
                $result = true;
            }
        } catch (PDOException $e) {
            $this->set_pdo_error($e);

            if ($stat) {
                $this->saved_queries[] = [$sql, 0];
            }

            return false;
        }

        if ($stat) {
            $this->saved_queries[] = [$sql, \sprintf('%.5f', \microtime(true) - $q_start)];
        }

        ++$this->num_queries;

        return $result;
    }

    public function result(?DBResult $query_id, int $row = 0): mixed
    {
        if ($query_id && $query_id->num_rows()) {
            return $query_id->result($row);
        }

        return false;
    }

    public function fetch_assoc(?DBResult $query_id): ?array
    {
        return $query_id ? $query_id->fetch_assoc() : null;
    }

    public function fetch_row(?DBResult $query_id): ?array
    {
        return $query_id ? $query_id->fetch_row() : null;
    }

    public function num_rows(?DBResult $query_id): ?int
    {
        return $query_id ? $query_id->num_rows() : null;
    }

    public function affected_rows(): ?int
    {
        return $this->link_id ? $this->affected_rows : null;
    }

    public function insert_id(): ?int
    {
        return $this->link_id ? (int) $this->link_id->lastInsertId() : null;
    }

    public function get_num_queries(): int
    {
        return $this->num_queries;
    }

    /**
     * @return array<int, array{0: string, 1: int|float}>
     */
    public function get_saved_queries(): array
    {
        return $this->saved_queries;
    }

    public function free_result(?DBResult $query_id): void
    {
        if ($query_id) {
            $query_id->free();
        }
    }

    public function begin_transaction(): bool
    {
        if (!$this->link_id) {
            return false;
        }

        try {
            return $this->link_id->beginTransaction();
        } catch (PDOException $e) {
            $this->set_pdo_error($e);

            return false;
        }
    }

    public function commit(): bool
    {
        if (!$this->link_id) {
            return false;
        }

        try {
            return $this->link_id->commit();
        } catch (PDOException $e) {
            $this->set_pdo_error($e);

            return false;
        }
    }

    public function rollback(): bool
    {
        if (!$this->link_id) {
            return false;
        }

        try {
            return $this->link_id->rollBack();
        } catch (PDOException $e) {
            $this->set_pdo_error($e);

            return false;
        }
    }

    public function escape(string $str): string
    {
        if (!$this->link_id) {
            throw new RuntimeException('Database connection is closed');
        }

        $quoted = $this->link_id->quote($str, PDO::PARAM_STR);
        if (false === $quoted) {
            throw new RuntimeException('Unable to escape string');
        }

        return \substr($quoted, 1, -1);
    }

    /**
     * @return array{error_sql: string, error_no: int, error_msg: string}
     */
    public function error(): array
    {
        $saved_queries = $this->get_saved_queries();
        $last_query = \end($saved_queries);
        if ($last_query) {
            $last_query = \current($last_query);
        }

        return [
            'error_sql' => $last_query ?: '',
            'error_no' => $this->link_id ? $this->last_error_no : 0,
            'error_msg' => $this->link_id ? $this->last_error_msg : '',
        ];
    }

    public function close(): bool
    {
        if ($this->link_id) {
            $this->link_id = null;

            return true;
        }

        return false;
    }

    private function set_pdo_error(PDOException $e): void
    {
        $error_info = $e->errorInfo;
        $this->last_error_no = isset($error_info[1]) ? (int) $error_info[1] : (int) $e->getCode();
        $this->last_error_msg = $error_info[2] ?? $e->getMessage();
    }
}

// Create the database adapter object (and open/connect to/select db)
$db = new DBLayer($db_host, $db_username, $db_password, $db_name);
