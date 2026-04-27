<?php
class Admin {
    private $conn;
    private $table = 'admins';

    // Admin properties
    public $id;
    public $full_name;
    public $email;
    public $password;
    public $role;
    public $status;
    public $created_at;
    public $updated_at;

    // Constructor with DB
    public function __construct($db) {
        $this->conn = $db;
    }

    // Register admin
    public function register() {
        // Create query
        $query = 'INSERT INTO ' . $this->table . ' 
                  SET full_name = :full_name,
                      email = :email,
                      password = :password,
                      role = :role,
                      status = :status';

        // Prepare statement
        $stmt = $this->conn->prepare($query);

        // Clean data
        $this->full_name = htmlspecialchars(strip_tags($this->full_name));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->role = htmlspecialchars(strip_tags($this->role));
        $this->status = htmlspecialchars(strip_tags($this->status));

        // Bind data
        $stmt->bindParam(':full_name', $this->full_name);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':password', $this->password);
        $stmt->bindParam(':role', $this->role);
        $stmt->bindParam(':status', $this->status);

        // Execute query
        if ($stmt->execute()) {
            return true;
        }

        return false;
    }

    // Check if email exists
    public function emailExists() {
        $query = 'SELECT id FROM ' . $this->table . ' WHERE email = ? LIMIT 0,1';

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->email);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return true;
        }

        return false;
    }

    // Get admin data by email
    public function getAdminByEmail() {
        $query = 'SELECT * FROM ' . $this->table . ' WHERE email = ? LIMIT 0,1';

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->email);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row;
        }

        return false;
    }

    // Get admin by ID
    public function getAdminById($id) {
        $query = 'SELECT * FROM ' . $this->table . ' WHERE id = ? LIMIT 0,1';

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row;
        }

        return false;
    }

    // Validate password strength
    public function validatePassword($password) {
        // Check if password is at least 8 characters
        if (strlen($password) < 8) {
            return false;
        }

        // Check if password contains at least one uppercase letter, one lowercase letter, and one number
        if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            return false;
        }

        return true;
    }
    
    // Get all admins
    public function getAllAdmins() {
        $query = 'SELECT id, full_name, email, role, status, created_at, updated_at FROM ' . $this->table . ' ORDER BY created_at DESC';
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Update admin status
    public function updateStatus($id, $status) {
        $query = 'UPDATE ' . $this->table . ' SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id';
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
}
?>