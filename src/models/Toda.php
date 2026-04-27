<?php
class Toda {
    private $conn;
    private $table = 'todas';

    // Toda properties
    public $id;
    public $name;
    public $description;
    public $address;
    public $contact_person;
    public $contact_number;
    public $email;
    public $status;
    public $created_at;
    public $updated_at;

    // Constructor with DB
    public function __construct($db) {
        $this->conn = $db;
    }

    // Create a new TODA
    public function create() {
        $query = 'INSERT INTO ' . $this->table . ' 
                  SET name = :name,
                      address = :address,
                      contact_number = :contact_number,
                      email = :email,
                      status = :status';

        $stmt = $this->conn->prepare($query);

        // Clean data
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->address = htmlspecialchars(strip_tags($this->address));
        $this->contact_number = htmlspecialchars(strip_tags($this->contact_number));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->status = htmlspecialchars(strip_tags($this->status));

        // Bind data
        $stmt->bindParam(':name', $this->name);
        $stmt->bindParam(':address', $this->address);
        $stmt->bindParam(':contact_number', $this->contact_number);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':status', $this->status);

        // Execute query
        if ($stmt->execute()) {
            return true;
        }

        return false;
    }

    // Get all TODAs
    public function getAll() {
        $query = 'SELECT * FROM ' . $this->table . ' ORDER BY name ASC';
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get Toda by ID
    public function getById($id) {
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
    
    // Update Toda
    public function update($id) {
        $query = 'UPDATE ' . $this->table . ' 
                  SET name = :name,
                      address = :address,
                      contact_number = :contact_number,
                      email = :email,
                      status = :status,
                      updated_at = CURRENT_TIMESTAMP
                  WHERE id = :id';

        $stmt = $this->conn->prepare($query);

        // Clean data
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->address = htmlspecialchars(strip_tags($this->address));
        $this->contact_number = htmlspecialchars(strip_tags($this->contact_number));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->status = htmlspecialchars(strip_tags($this->status));

        // Bind data
        $stmt->bindParam(':name', $this->name);
        $stmt->bindParam(':address', $this->address);
        $stmt->bindParam(':contact_number', $this->contact_number);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':status', $this->status);
        $stmt->bindParam(':id', $id);

        // Execute query
        return $stmt->execute();
    }
    
    // Delete Toda
    public function delete($id) {
        $query = 'DELETE FROM ' . $this->table . ' WHERE id = ?';

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);

        return $stmt->execute();
    }
    
    // Get pending TODAs
    public function getPending() {
        $query = 'SELECT * FROM ' . $this->table . ' WHERE status = "pending" ORDER BY created_at DESC';
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Update Toda status
    public function updateStatus($id, $status) {
        $query = 'UPDATE ' . $this->table . ' SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id';
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':id', $id);
        
        return $stmt->execute();
    }
}
?>