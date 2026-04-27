<?php
class SystemSetting {
    private $conn;
    private $table = 'system_settings';

    // Constructor with DB
    public function __construct($db) {
        $this->conn = $db;
    }

    // Get setting by key
    public function getByKey($key) {
        $query = 'SELECT * FROM ' . $this->table . ' WHERE setting_key = ? LIMIT 0,1';

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $key);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row;
        }

        return false;
    }

    // Update setting
    public function update($key, $value) {
        $query = 'UPDATE ' . $this->table . ' 
                  SET setting_value = :setting_value,
                      updated_at = CURRENT_TIMESTAMP
                  WHERE setting_key = :setting_key';

        $stmt = $this->conn->prepare($query);

        // Clean data
        $key = htmlspecialchars(strip_tags($key));
        $value = htmlspecialchars(strip_tags($value));

        // Bind data
        $stmt->bindParam(':setting_key', $key);
        $stmt->bindParam(':setting_value', $value);

        // Execute query
        return $stmt->execute();
    }
    
    // Create setting
    public function create($key, $value, $description = '') {
        $query = 'INSERT INTO ' . $this->table . ' 
                  SET setting_key = :setting_key,
                      setting_value = :setting_value,
                      description = :description';

        $stmt = $this->conn->prepare($query);

        // Clean data
        $key = htmlspecialchars(strip_tags($key));
        $value = htmlspecialchars(strip_tags($value));
        $description = htmlspecialchars(strip_tags($description));

        // Bind data
        $stmt->bindParam(':setting_key', $key);
        $stmt->bindParam(':setting_value', $value);
        $stmt->bindParam(':description', $description);

        // Execute query
        return $stmt->execute();
    }
    
    // Get service area barangays
    public function getServiceAreaBarangays() {
        $setting = $this->getByKey('service_area_barangays');
        if ($setting) {
            return explode(',', $setting['setting_value']);
        }
        return [];
    }
    
    // Update service area barangays
    public function updateServiceAreaBarangays($barangays) {
        $barangaysList = is_array($barangays) ? implode(',', $barangays) : $barangays;
        return $this->update('service_area_barangays', $barangaysList);
    }
    
    // Get base fare
    public function getBaseFare() {
        $setting = $this->getByKey('base_fare');
        return $setting ? floatval($setting['setting_value']) : 15.00;
    }
    
    // Get fare per km
    public function getFarePerKm() {
        $setting = $this->getByKey('fare_per_km');
        return $setting ? floatval($setting['setting_value']) : 10.00;
    }
    
    // Get max booking distance
    public function getMaxBookingDistance() {
        $setting = $this->getByKey('max_booking_distance');
        return $setting ? floatval($setting['setting_value']) : 5.00;
    }
}
?>