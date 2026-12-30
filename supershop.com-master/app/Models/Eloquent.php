
<?php

class Eloquent
{
    private PDO $connection;

    /**
     * Database Connection
     */
    public function __construct()
    {
        $dsn = "mysql:host={$GLOBALS['DBHOST']};dbname={$GLOBALS['DBNAME']};charset=utf8mb4";

        $this->connection = new PDO(
            $dsn,
            $GLOBALS['DBUSER'],
            $GLOBALS['DBPASS'],
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]
        );
    }

    /**
     * Generate SET SQL and parameter bindings
     */
    private function buildSetQuery(array $data): array
    {
        $set = [];
        $params = [];

        foreach ($data as $column => $value) {
            $placeholder = ':set_' . $column;

            $set[] = "`{$column}` = {$placeholder}";
            $params[$placeholder] = $value;
        }

        return [
            'sql'    => implode(', ', $set),
            'params' => $params
        ];
    }

    /**
     * Generate WHERE SQL and parameter bindings
     */
    private function buildWhereQuery(array $conditions): array
    {
        $where = [];
        $params = [];

        foreach ($conditions as $column => $value) {
            $placeholder = ':where_' . $column;

            $where[] = "`{$column}` = {$placeholder}";
            $params[$placeholder] = $value;
        }

        return [
            'sql'    => implode(' AND ', $where),
            'params' => $params
        ];
    }

    /**
     * INSERT DATA
     */
    public function insertData($tableName, $columnValue)
    {
        try {
            $set = $this->buildSetQuery($columnValue);

            $sql = "INSERT INTO `{$tableName}` SET {$set['sql']}";

            $query = $this->connection->prepare($sql);
            $query->execute($set['params']);

            return [
                'NO_OF_ROW_INSERTED' => $query->rowCount(),
                'LAST_INSERT_ID'     => $this->connection->lastInsertId()
            ];

        } catch (PDOException $e) {
            return 0;
        }
    }

    /**
     * UPDATE DATA
     */
    public function updateData($tableName, $columnValue, $whereValue = 0)
    {
        try {
            if (empty($columnValue)) {
                return 0;
            }

            $set = $this->buildSetQuery($columnValue);

            $sql = "UPDATE `{$tableName}` SET {$set['sql']}";
            $params = $set['params'];

            if ($whereValue !== 0) {
                $where = $this->buildWhereQuery($whereValue);

                $sql .= " WHERE {$where['sql']}";
                $params = array_merge($params, $where['params']);
            }

            $query = $this->connection->prepare($sql);
            $query->execute($params);

            return $query->rowCount();

        } catch (PDOException $e) {
            return 0;
        }
    }

    /**
     * DELETE DATA
     */
    public function deleteData($tableName, $whereValue = 0)
    {
        try {
            $sql = "DELETE FROM `{$tableName}`";
            $params = [];

            if ($whereValue !== 0) {
                $where = $this->buildWhereQuery($whereValue);

                $sql .= " WHERE {$where['sql']}";
                $params = $where['params'];
            }

            $query = $this->connection->prepare($sql);
            $query->execute($params);

            return $query->rowCount();

        } catch (PDOException $e) {
            return 0;
        }
    }

    /**
     * SELECT DATA
     */
    public function selectData(
        $columnName,
        $tableName,
        $whereValue = 0,
        $inColumn = 0,
        $inValue = 0,
        $formatBy = 0,
        $paginate = 0
    ) {
        try {
            $columns = ($columnName === '*')
                ? '*'
                : implode(', ', array_map(
                    fn($column) => "`{$column}`",
                    $columnName
                ));

            $sql = "SELECT {$columns} FROM `{$tableName}`";
            $params = [];

            // WHERE CONDITIONS
            if ($whereValue !== 0 && !empty($whereValue)) {
                $where = $this->buildWhereQuery($whereValue);

                $sql .= " WHERE {$where['sql']}";
                $params = $where['params'];
            }

            // IN CONDITIONS
            elseif ($inValue !== 0 && !empty($inValue)) {
                $placeholders = [];

                foreach ($inValue as $index => $value) {
                    $placeholder = ":in_{$index}";

                    $placeholders[] = $placeholder;
                    $params[$placeholder] = $value;
                }

                $sql .= " WHERE `{$inColumn}` IN (" .
                    implode(', ', $placeholders) . ")";
            }

            // GROUP BY
            if (!empty($formatBy['GROUP'])) {
                $sql .= " GROUP BY `{$formatBy['GROUP']}`";
            }

            // ORDER BY
            if (!empty($formatBy['ASC'])) {
                $sql .= " ORDER BY `{$formatBy['ASC']}` ASC";
            } elseif (!empty($formatBy['DESC'])) {
                $sql .= " ORDER BY `{$formatBy['DESC']}` DESC";
            }

            // PAGINATION
            if ($paginate !== 0) {
                $sql .= " LIMIT " .
                    (int) $paginate['POINT'] . ", " .
                    (int) $paginate['LIMIT'];
            }

            $query = $this->connection->prepare($sql);
            $query->execute($params);

            return $query->fetchAll();

        } catch (PDOException $e) {
            return 0;
        }
    }

    /**
     * SELECT JOIN DATA
     */
    public function selectJoinData(
        $columnName,
        $tableName,
        $joinType = "INNER",
        $onCondition = [],
        $whereValue = 0,
        $formatBy = 0,
        $paginate = 0
    ) {
        try {
            $columns = ($columnName === '*')
                ? '*'
                : implode(', ', $columnName);

            $sql = "SELECT {$columns} FROM `{$tableName['MAIN']}`";

            // JOIN TABLES
            foreach ($onCondition as $key => $condition) {
                $sql .= " {$joinType} JOIN `{$tableName[$key]}`";
                $sql .= " ON {$condition[0]} = {$condition[1]}";
            }

            $params = [];

            // WHERE CONDITIONS
            if ($whereValue !== 0 && !empty($whereValue)) {
                $where = $this->buildWhereQuery($whereValue);

                $sql .= " WHERE {$where['sql']}";
                $params = $where['params'];
            }

            // ORDER BY
            if (!empty($formatBy['ASC'])) {
                $sql .= " ORDER BY {$formatBy['ASC']} ASC";
            } elseif (!empty($formatBy['DESC'])) {
                $sql .= " ORDER BY {$formatBy['DESC']} DESC";
            }

            // PAGINATION
            if ($paginate !== 0) {
                $sql .= " LIMIT " .
                    (int) $paginate['POINT'] . ", " .
                    (int) $paginate['LIMIT'];
            }

            $query = $this->connection->prepare($sql);
            $query->execute($params);

            return $query->fetchAll();

        } catch (PDOException $e) {
            return 0;
        }
    }
}

?>
