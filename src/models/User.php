<?php
class User {
    private $conn;
    private $table = 'users';

    // User properties
    public $id;
    public $full_name;
    public $email;
    public $password;
    public $role;
    public $status;
    public $toda_number;
    public $home_address;
    public $valid_id_upload;
    public $invitation_code;
    public $passenger_home_address;
    public $passenger_profile_picture;
    public $created_at;

    // Constructor with DB
    public function __construct($db) {
        $this->conn = $db;
    }

    // Register user
    public function register() {
        // Create query
        $query = 'INSERT INTO ' . $this->table . ' 
                  SET full_name = :full_name,
                      email = :email,
                      password = :password,
                      role = :role,
                      status = :status';

        // Add TODA number only if it's not null
        if ($this->toda_number !== null) {
            $query .= ', todanumber = :toda_number';
        }

        // Add role-specific fields
        if ($this->role == 'driver') {
            $query .= ', home_address = :home_address, valid_id_upload = :valid_id_upload';
        } else if ($this->role == 'chairman') {
            $query .= ', invitation_code = :invitation_code';
        } else if ($this->role == 'passenger') {
            $query .= ', home_address = :passenger_home_address';
            if ($this->passenger_profile_picture !== null) {
                $query .= ', valid_id_upload = :passenger_profile_picture';
            }
        }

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

        // Bind TODA number only if it's not null
        if ($this->toda_number !== null) {
            $this->toda_number = htmlspecialchars(strip_tags($this->toda_number));
            $stmt->bindParam(':toda_number', $this->toda_number);
        }

        // Bind role-specific data
        if ($this->role == 'driver') {
            $this->home_address = htmlspecialchars(strip_tags($this->home_address));
            $stmt->bindParam(':home_address', $this->home_address);
            $stmt->bindParam(':valid_id_upload', $this->valid_id_upload);
        } else if ($this->role == 'chairman') {
            $this->invitation_code = htmlspecialchars(strip_tags($this->invitation_code));
            $stmt->bindParam(':invitation_code', $this->invitation_code);
        } else if ($this->role == 'passenger') {
            $this->passenger_home_address = htmlspecialchars(strip_tags($this->passenger_home_address));
            $stmt->bindParam(':passenger_home_address', $this->passenger_home_address);
            if ($this->passenger_profile_picture !== null) {
                $stmt->bindParam(':passenger_profile_picture', $this->passenger_profile_picture);
            }
        }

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

    // Get user data by email
    public function getUserByEmail() {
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

    // Validate password strength
    public function validatePassword($password) {
        // Check if password is at least 6 characters
        if (strlen($password) < 6) {
            return false;
        }

        // Check if password contains at least one letter and one special character
        if (!preg_match('/[a-zA-Z]/', $password) || !preg_match('/[^a-zA-Z0-9]/', $password)) {
            return false;
        }

        return true;
    }
    
    // Send verification email
    public function sendVerificationEmail() {
        // In a real implementation, this would send an email with a verification link
        // For now, we'll just return true to indicate the function exists
        return true;
    }
}
?>