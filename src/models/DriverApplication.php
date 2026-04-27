<?php
class DriverApplication {
    private $conn;
    private $table = 'driver_applications';

    // Driver Application properties
    public $id;
    public $user_id;
    public $toda_id;
    public $driver_license_number;
    public $driver_license_expiry;
    public $driver_license_front;
    public $driver_license_back;
    public $or_cr_number;
    public $or_cr_expiry;
    public $or_cr_document;
    public $vehicle_make;
    public $vehicle_model;
    public $vehicle_year;
    public $vehicle_color;
    public $plate_number;
    public $vehicle_photo_front;
    public $vehicle_photo_back;
    public $vehicle_photo_left;
    public $vehicle_photo_right;
    public $status;
    public $remarks;
    public $submitted_at;
    public $reviewed_at;
    public $reviewed_by;

    // Constructor with DB
    public function __construct($db) {
        $this->conn = $db;
    }

    // Create a new driver application
    public function create() {
        $query = 'INSERT INTO ' . $this->table . ' 
                  SET user_id = :user_id,
                      toda_id = :toda_id,
                      driver_license_number = :driver_license_number,
                      driver_license_expiry = :driver_license_expiry,
                      driver_license_front = :driver_license_front,
                      driver_license_back = :driver_license_back,
                      or_cr_number = :or_cr_number,
                      or_cr_expiry = :or_cr_expiry,
                      or_cr_document = :or_cr_document,
                      vehicle_make = :vehicle_make,
                      vehicle_model = :vehicle_model,
                      vehicle_year = :vehicle_year,
                      vehicle_color = :vehicle_color,
                      plate_number = :plate_number,
                      vehicle_photo_front = :vehicle_photo_front,
                      vehicle_photo_back = :vehicle_photo_back,
                      vehicle_photo_left = :vehicle_photo_left,
                      vehicle_photo_right = :vehicle_photo_right,
                      status = :status';

        $stmt = $this->conn->prepare($query);

        // Clean data
        $this->user_id = htmlspecialchars(strip_tags($this->user_id));
        $this->toda_id = htmlspecialchars(strip_tags($this->toda_id));
        $this->driver_license_number = htmlspecialchars(strip_tags($this->driver_license_number));
        $this->driver_license_expiry = htmlspecialchars(strip_tags($this->driver_license_expiry));
        $this->driver_license_front = htmlspecialchars(strip_tags($this->driver_license_front));
        $this->driver_license_back = htmlspecialchars(strip_tags($this->driver_license_back));
        $this->or_cr_number = htmlspecialchars(strip_tags($this->or_cr_number));
        $this->or_cr_expiry = htmlspecialchars(strip_tags($this->or_cr_expiry));
        $this->or_cr_document = htmlspecialchars(strip_tags($this->or_cr_document));
        $this->vehicle_make = htmlspecialchars(strip_tags($this->vehicle_make));
        $this->vehicle_model = htmlspecialchars(strip_tags($this->vehicle_model));
        $this->vehicle_year = htmlspecialchars(strip_tags($this->vehicle_year));
        $this->vehicle_color = htmlspecialchars(strip_tags($this->vehicle_color));
        $this->plate_number = htmlspecialchars(strip_tags($this->plate_number));
        $this->vehicle_photo_front = htmlspecialchars(strip_tags($this->vehicle_photo_front));
        $this->vehicle_photo_back = htmlspecialchars(strip_tags($this->vehicle_photo_back));
        $this->vehicle_photo_left = htmlspecialchars(strip_tags($this->vehicle_photo_left));
        $this->vehicle_photo_right = htmlspecialchars(strip_tags($this->vehicle_photo_right));
        $this->status = htmlspecialchars(strip_tags($this->status));

        // Bind data
        $stmt->bindParam(':user_id', $this->user_id);
        $stmt->bindParam(':toda_id', $this->toda_id);
        $stmt->bindParam(':driver_license_number', $this->driver_license_number);
        $stmt->bindParam(':driver_license_expiry', $this->driver_license_expiry);
        $stmt->bindParam(':driver_license_front', $this->driver_license_front);
        $stmt->bindParam(':driver_license_back', $this->driver_license_back);
        $stmt->bindParam(':or_cr_number', $this->or_cr_number);
        $stmt->bindParam(':or_cr_expiry', $this->or_cr_expiry);
        $stmt->bindParam(':or_cr_document', $this->or_cr_document);
        $stmt->bindParam(':vehicle_make', $this->vehicle_make);
        $stmt->bindParam(':vehicle_model', $this->vehicle_model);
        $stmt->bindParam(':vehicle_year', $this->vehicle_year);
        $stmt->bindParam(':vehicle_color', $this->vehicle_color);
        $stmt->bindParam(':plate_number', $this->plate_number);
        $stmt->bindParam(':vehicle_photo_front', $this->vehicle_photo_front);
        $stmt->bindParam(':vehicle_photo_back', $this->vehicle_photo_back);
        $stmt->bindParam(':vehicle_photo_left', $this->vehicle_photo_left);
        $stmt->bindParam(':vehicle_photo_right', $this->vehicle_photo_right);
        $stmt->bindParam(':status', $this->status);

        // Execute query
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }

        return false;
    }

    // Get all driver applications
    public function getAll() {
        $query = 'SELECT da.*, u.full_name as driver_name, u.email as driver_email, t.name as toda_name 
                  FROM ' . $this->table . ' da
                  LEFT JOIN users u ON da.user_id = u.id
                  LEFT JOIN todas t ON da.toda_id = t.id
                  ORDER BY da.submitted_at DESC';
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get driver application by ID
    public function getById($id) {
        $query = 'SELECT da.*, u.full_name as driver_name, u.email as driver_email, t.name as toda_name 
                  FROM ' . $this->table . ' da
                  LEFT JOIN users u ON da.user_id = u.id
                  LEFT JOIN todas t ON da.toda_id = t.id
                  WHERE da.id = ? LIMIT 0,1';

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row;
        }

        return false;
    }
    
    // Get applications by status
    public function getByStatus($status) {
        $query = 'SELECT da.*, u.full_name as driver_name, u.email as driver_email, t.name as toda_name 
                  FROM ' . $this->table . ' da
                  LEFT JOIN users u ON da.user_id = u.id
                  LEFT JOIN todas t ON da.toda_id = t.id
                  WHERE da.status = ?
                  ORDER BY da.submitted_at DESC';

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $status);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Update driver application status
    public function updateStatus($id, $status, $remarks = null, $reviewed_by = null) {
        $query = 'UPDATE ' . $this->table . ' 
                  SET status = :status,
                      remarks = :remarks,
                      reviewed_at = CURRENT_TIMESTAMP,
                      reviewed_by = :reviewed_by
                  WHERE id = :id';

        $stmt = $this->conn->prepare($query);

        // Bind data
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':remarks', $remarks);
        $stmt->bindParam(':reviewed_by', $reviewed_by);
        $stmt->bindParam(':id', $id);

        // Execute query
        return $stmt->execute();
    }
    
    // Get pending applications
    public function getPending() {
        return $this->getByStatus('pending');
    }
    
    // Get approved applications
    public function getApproved() {
        return $this->getByStatus('approved');
    }
    
    // Get rejected applications
    public function getRejected() {
        return $this->getByStatus('rejected');
    }
    
    // Get suspended applications
    public function getSuspended() {
        return $this->getByStatus('suspended');
    }
}
?>