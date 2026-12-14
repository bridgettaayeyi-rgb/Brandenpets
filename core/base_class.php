<?php

require_once __DIR__ . '/database.php';

class BaseClass
{
    protected $db;

    public function __construct()
    {
        $this->db = Database::connect();
    }

    // Execute a prepared statement
    protected function execute($sql, $types = '', $params = [])
    {
        $stmt = $this->db->prepare($sql);

        if (!empty($params)) {
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();

        return $stmt;
    }

    // Retrieve multiple records
    protected function fetchAll($sql, $types = '', $params = [])
    {
        $stmt = $this->execute($sql, $types, $params);

        $result = $stmt->get_result();
        $data = $result->fetch_all(MYSQLI_ASSOC);

        $stmt->close();

        return $data;
    }

    // Retrieve a single record
    protected function fetchOne($sql, $types = '', $params = [])
    {
        $stmt = $this->execute($sql, $types, $params);

        $result = $stmt->get_result();
        $data = $result->fetch_assoc();

        $stmt->close();

        return $data;
    }

    // Insert a record and return its ID
    protected function insert($sql, $types = '', $params = [])
    {
        $stmt = $this->execute($sql, $types, $params);

        $id = $stmt->insert_id;

        $stmt->close();

        return $id;
    }

    // Update or delete records
    protected function modify($sql, $types = '', $params = [])
    {
        $stmt = $this->execute($sql, $types, $params);

        $affected = $stmt->affected_rows;

        $stmt->close();

        return $affected;
    }

    // Transaction methods
    protected function beginTransaction()
    {
        $this->db->begin_transaction();
    }

    protected function commit()
    {
        $this->db->commit();
    }

    protected function rollback()
    {
        $this->db->rollback();
    }
}
