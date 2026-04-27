<?php
// WebSocket Server for Real-time Location Tracking
// This server handles driver/passenger location updates and broadcasts to interested parties

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;
use Ratchet\Server\IoServer;
use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;

require dirname(__DIR__) . '/../vendor/autoload.php';

class LocationTracker implements MessageComponentInterface {
    protected $clients;
    protected $locations;

    public function __construct() {
        $this->clients = new \SplObjectStorage;
        $this->locations = [];
    }

    public function onOpen(ConnectionInterface $conn) {
        // Store the new connection
        $this->clients->attach($conn);
        echo "New connection! ({$conn->resourceId})\n";
    }

    public function onMessage(ConnectionInterface $from, $msg) {
        $data = json_decode($msg, true);
        
        if (!$data) {
            return;
        }
        
        switch ($data['type']) {
            case 'register':
                // Register user connection
                $userId = $data['user_id'];
                $role = $data['role'];
                $this->locations[$userId] = [
                    'conn' => $from,
                    'role' => $role,
                    'lat' => null,
                    'lng' => null,
                    'updated_at' => null
                ];
                break;
                
            case 'update_location':
                // Update user location
                $userId = $data['user_id'];
                $lat = $data['lat'];
                $lng = $data['lng'];
                
                if (isset($this->locations[$userId])) {
                    $this->locations[$userId]['lat'] = $lat;
                    $this->locations[$userId]['lng'] = $lng;
                    $this->locations[$userId]['updated_at'] = time();
                    
                    // Broadcast location update to passengers interested in this driver
                    $this->broadcastToInterestedParties($userId, $lat, $lng);
                }
                break;
                
            case 'subscribe_nearby_drivers':
                // Passenger subscribes to nearby driver updates
                $passengerId = $data['passenger_id'];
                $lat = $data['lat'];
                $lng = $data['lng'];
                
                // Store subscription info
                if (isset($this->locations[$passengerId])) {
                    $this->locations[$passengerId]['subscription'] = [
                        'type' => 'nearby_drivers',
                        'lat' => $lat,
                        'lng' => $lng
                    ];
                }
                break;
                
            case 'ride_request':
                // Send ride request to a specific driver
                $driverId = $data['driver_id'];
                $rideData = $data['ride_data'];
                
                // Find the driver connection and send the request
                if (isset($this->locations[$driverId]) && $this->locations[$driverId]['role'] === 'driver') {
                    $this->locations[$driverId]['conn']->send(json_encode([
                        'type' => 'ride_request',
                        'ride_data' => $rideData
                    ]));
                }
                break;
        }
    }

    public function onClose(ConnectionInterface $conn) {
        // Remove connection when closed
        $this->clients->detach($conn);
        
        // Remove user from locations
        foreach ($this->locations as $userId => $info) {
            if ($info['conn'] === $conn) {
                unset($this->locations[$userId]);
                break;
            }
        }
        
        echo "Connection {$conn->resourceId} has disconnected\n";
    }

    public function onError(ConnectionInterface $conn, \Exception $e) {
        echo "An error has occurred: {$e->getMessage()}\n";
        $conn->close();
    }
    
    private function broadcastToInterestedParties($driverId, $lat, $lng) {
        // Find passengers subscribed to nearby drivers and send updates
        foreach ($this->locations as $userId => $info) {
            if ($info['role'] === 'passenger' && isset($info['subscription'])) {
                $sub = $info['subscription'];
                if ($sub['type'] === 'nearby_drivers') {
                    // Calculate distance
                    $distance = $this->calculateDistance(
                        $sub['lat'], $sub['lng'], 
                        $lat, $lng
                    );
                    
                    // If driver is within 5km, send update
                    if ($distance <= 5) {
                        $info['conn']->send(json_encode([
                            'type' => 'driver_location_update',
                            'driver_id' => $driverId,
                            'lat' => $lat,
                            'lng' => $lng,
                            'distance' => $distance
                        ]));
                    }
                }
            }
        }
    }
    
    private function calculateDistance($lat1, $lng1, $lat2, $lng2) {
        // Haversine formula to calculate distance between two points
        $earthRadius = 6371; // Earth's radius in kilometers
        
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lng2 - $lng1);
        
        $a = sin($dLat/2) * sin($dLat/2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon/2) * sin($dLon/2);
             
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        $distance = $earthRadius * $c;
        
        return $distance;
    }
}

// Run the server
$server = IoServer::factory(
    new HttpServer(
        new WsServer(
            new LocationTracker()
        )
    ),
    8080
);

$server->run();
?>