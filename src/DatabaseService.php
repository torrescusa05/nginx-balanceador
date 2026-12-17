<?php
class DatabaseService {
    private $db_host;
    private $db_name;
    private $db_user;
    private $db_password;
    private $connection = null;

    public function __construct() {
        $this->db_host     = getenv('DB_HOST') ?: 'mariadb';
        $this->db_name     = getenv('DB_NAME') ?: 'practica_db';
        $this->db_user     = getenv('DB_USER') ?: 'app_user';
        $this->db_password = getenv('DB_PASS') ?: '';
    }

    public function getConnection() {
        if ($this->connection == null) {
            $this->connection = new PDO(
                "mysql:host=$this->db_host;dbname=$this->db_name;charset=utf8mb4",
                $this->db_user,
                $this->db_password
            );
        }
        return $this->connection;
    }
}
