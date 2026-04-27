<?php
class AuditLog {
    private $conn;
    private $table = 'audit_logs';

    // Audit Log properties
    public $id;
    public $admin_id;
    public $action;
    public $table_name;
    public $record_id;
    public $old_values;
    public $new_values;
    public $ip_address;
    public $user_agent;
    public $created_at;

    // Constructor with DB
    public function __construct($db) {
        $this->conn = $db;
    }

    // Create a new audit log entry
    public function create() {
        $query = 'INSERT INTO ' . $this->table . ' 
                  SET admin_id = :admin_id,
                      action = :action,
                      table_name = :table_name,
                      record_id = :record_id,
                      old_values = :old_values,
                      new_values = :new_values,
                      ip_address = :ip_address,
                      user_agent = :user_agent';

        $stmt = $this->conn->prepare($query);

        // Clean data
        $this->admin_id = htmlspecialchars(strip_tags($this->admin_id));
        $this->action = htmlspecialchars(strip_tags($this->action));
        $this->table_name = htmlspecialchars(strip_tags($this->table_name));
        $this->record_id = htmlspecialchars(strip_tags($this->record_id));
        $this->ip_address = htmlspecialchars(strip_tags($this->ip_address));
        $this->user_agent = htmlspecialchars(strip_tags($this->user_agent));

        // Bind data
        $stmt->bindParam(':admin_id', $this->admin_id);
        $stmt->bindParam(':action', $this->action);
        $stmt->bindParam(':table_name', $this->table_name);
        $stmt->bindParam(':record_id', $this->record_id);
        $stmt->bindParam(':old_values', $this->old_values);
        $stmt->bindParam(':new_values', $this->new_values);
        $stmt->bindParam(':ip_address', $this->ip_address);
        $stmt->bindParam(':user_agent', $this->user_agent);

        // Execute query
        if ($stmt->execute()) {
            return true;
        }

        return false;
    }

    // Get all audit logs
    public function getAll($limit = 50) {
        $query = 'SELECT al.*, a.full_name as admin_name 
                  FROM ' . $this->table . ' al
                  LEFT JOIN admins a ON al.admin_id = a.id
                  ORDER BY al.created_at DESC
                  LIMIT ' . intval($limit);
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get audit logs by admin
    public function getByAdmin($admin_id, $limit = 50) {
        $query = 'SELECT al.*, a.full_name as admin_name 
                  FROM ' . $this->table . ' al
                  LEFT JOIN admins a ON al.admin_id = a.id
                  WHERE al.admin_id = ?
                  ORDER BY al.created_at DESC
                  LIMIT ' . intval($limit);

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $admin_id);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get audit logs by action
    public function getByAction($action, $limit = 50) {
        $query = 'SELECT al.*, a.full_name as admin_name 
                  FROM ' . $this->table . ' al
                  LEFT JOIN admins a ON al.admin_id = a.id
                  WHERE al.action LIKE ?
                  ORDER BY al.created_at DESC
                  LIMIT ' . intval($limit);

        $stmt = $this->conn->prepare($query);
        $action_search = "%$action%";
        $stmt->bindParam(1, $action_search);
        $stmt->execute();
        
        return $stmt;
    }
    
    // Get audit logs by date range
    public function getByDateRange($start_date, $end_date, $limit = 50) {
        $query = 'SELECT al.*, a.full_name as admin_name 
                  FROM ' . $this->table . ' al
                  LEFT JOIN admins a ON al.admin_id = a.id
                  WHERE al.created_at BETWEEN ? AND ?
                  ORDER BY al.created_at DESC
                  LIMIT ' . intval($limit);

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $start_date);
        $stmt->bindParam(2, $end_date);
        $stmt->execute();
        
        return $stmt;
    }
}
?>