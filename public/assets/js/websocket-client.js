// WebSocket Client for Real-time Location Tracking
class WebSocketClient {
    constructor(userId, role, serverUrl) {
        this.userId = userId;
        this.role = role;
        this.serverUrl = serverUrl;
        this.websocket = null;
        this.isConnected = false;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 5;
        this.reconnectDelay = 1000; // 1 second
        this.onDriverLocationUpdate = null;
        this.onConnectionStatusChange = null;
    }

    connect() {
        try {
            this.websocket = new WebSocket(this.serverUrl);
            
            this.websocket.onopen = (event) => {
                console.log('WebSocket connection opened');
                this.isConnected = true;
                this.reconnectAttempts = 0;
                
                // Register user with the server
                this.send({
                    type: 'register',
                    user_id: this.userId,
                    role: this.role
                });
                
                if (this.onConnectionStatusChange) {
                    this.onConnectionStatusChange(true);
                }
            };
            
            this.websocket.onmessage = (event) => {
                const data = JSON.parse(event.data);
                
                switch (data.type) {
                    case 'driver_location_update':
                        if (this.onDriverLocationUpdate) {
                            this.onDriverLocationUpdate(data);
                        }
                        break;
                }
            };
            
            this.websocket.onclose = (event) => {
                console.log('WebSocket connection closed');
                this.isConnected = false;
                
                if (this.onConnectionStatusChange) {
                    this.onConnectionStatusChange(false);
                }
                
                // Attempt to reconnect
                if (this.reconnectAttempts < this.maxReconnectAttempts) {
                    this.reconnectAttempts++;
                    setTimeout(() => {
                        console.log(`Reconnecting... Attempt ${this.reconnectAttempts}`);
                        this.connect();
                    }, this.reconnectDelay * this.reconnectAttempts);
                }
            };
            
            this.websocket.onerror = (error) => {
                console.error('WebSocket error:', error);
            };
        } catch (error) {
            console.error('Failed to create WebSocket connection:', error);
        }
    }
    
    disconnect() {
        if (this.websocket) {
            this.websocket.close();
        }
    }
    
    send(data) {
        if (this.isConnected && this.websocket) {
            this.websocket.send(JSON.stringify(data));
        }
    }
    
    updateLocation(lat, lng) {
        this.send({
            type: 'update_location',
            user_id: this.userId,
            lat: lat,
            lng: lng
        });
    }
    
    subscribeToNearbyDrivers(lat, lng) {
        this.send({
            type: 'subscribe_nearby_drivers',
            passenger_id: this.userId,
            lat: lat,
            lng: lng
        });
    }
}