// Firebase Client for Real-time Location Tracking
class FirebaseLocationClient {
    constructor(userId, role) {
        this.userId = userId;
        this.role = role;
        this.app = null;
        this.database = null;
        this.isConnected = false;
        this.driverLocationsRef = null;
        this.passengerSubscriptionsRef = null;
        this.onDriverLocationUpdate = null;
        this.onConnectionStatusChange = null;
    }

    async initialize() {
        try {
            console.log('Starting Firebase initialization...');
            // Dynamically load Firebase SDKs
            if (typeof firebase === 'undefined') {
                console.log('Loading Firebase SDKs...');
                await this.loadFirebaseSDKs();
            }

            console.log('Firebase SDKs loaded, initializing app...');
            // Initialize Firebase with the provided configuration
            const firebaseConfig = {
                apiKey: "AIzaSyD1xjghUdW2OR3P6x9ouRQkMfGLNlM3JXQ",
                authDomain: "trigo-238af.firebaseapp.com",
                databaseURL: "https://trigo-238af-default-rtdb.asia-southeast1.firebasedatabase.app",
                projectId: "trigo-238af",
                storageBucket: "trigo-238af.firebasestorage.app",
                messagingSenderId: "742034926924",
                appId: "1:742034926924:web:9854b3858b9b1edb6973e9"
            };

            if (!firebase.apps.length) {
                console.log('Creating new Firebase app...');
                this.app = firebase.initializeApp(firebaseConfig);
            } else {
                console.log('Using existing Firebase app...');
                this.app = firebase.app();
            }

            console.log('Getting Firebase database reference...');
            this.database = firebase.database();
            this.isConnected = true;

            // Initialize references
            console.log('Initializing Firebase references...');
            this.driverLocationsRef = this.database.ref('driver_locations');
            this.passengerSubscriptionsRef = this.database.ref('passenger_subscriptions');

            if (this.onConnectionStatusChange) {
                this.onConnectionStatusChange(true);
            }

            console.log('Firebase initialized successfully');
        } catch (error) {
            console.error('Failed to initialize Firebase:', error);
            this.isConnected = false;
            if (this.onConnectionStatusChange) {
                this.onConnectionStatusChange(false);
            }
        }
    }

    loadFirebaseSDKs() {
        return new Promise((resolve, reject) => {
            console.log('Checking if Firebase is already loaded...');
            // Check if Firebase is already loaded
            if (typeof firebase !== 'undefined' && firebase.initializeApp) {
                console.log('Firebase already loaded');
                resolve();
                return;
            }

            console.log('Loading Firebase core SDK...');
            // Load Firebase core
            const coreScript = document.createElement('script');
            coreScript.src = "https://www.gstatic.com/firebasejs/9.22.2/firebase-app.js";
            coreScript.onload = () => {
                console.log('Firebase core SDK loaded, loading database SDK...');
                // Load Realtime Database
                const dbScript = document.createElement('script');
                dbScript.src = "https://www.gstatic.com/firebasejs/9.22.2/firebase-database.js";
                dbScript.onload = () => {
                    console.log('Firebase database SDK loaded successfully');
                    resolve();
                };
                dbScript.onerror = (error) => {
                    console.error('Failed to load Firebase database SDK:', error);
                    reject(error);
                };
                document.head.appendChild(dbScript);
            };
            coreScript.onerror = (error) => {
                console.error('Failed to load Firebase core SDK:', error);
                reject(error);
            };
            document.head.appendChild(coreScript);
        });
    }

    // Update user location in Firebase
    updateLocation(lat, lng) {
        if (!this.isConnected || !this.database) {
            console.log('Cannot update location: Not connected or database not available');
            return;
        }

        try {
            console.log(`Updating ${this.role} location:`, lat, lng);
            const locationData = {
                lat: lat,
                lng: lng,
                updated_at: firebase.database.ServerValue.TIMESTAMP
            };

            if (this.role === 'driver') {
                // Update driver location
                console.log('Updating driver location in Firebase');
                this.driverLocationsRef.child(this.userId).set(locationData);
            } else if (this.role === 'passenger') {
                // Update passenger location
                console.log('Updating passenger location in Firebase');
                this.database.ref('passenger_locations').child(this.userId).set(locationData);
            }
        } catch (error) {
            console.error('Error updating location:', error);
        }
    }

    // Subscribe to nearby driver updates
    subscribeToNearbyDrivers(lat, lng) {
        if (!this.isConnected || !this.database) {
            console.log('Cannot subscribe to nearby drivers: Not connected or database not available');
            return;
        }

        try {
            console.log('Subscribing to nearby drivers for passenger at:', lat, lng);
            // Store passenger subscription
            const subscriptionData = {
                lat: lat,
                lng: lng,
                subscribed_at: firebase.database.ServerValue.TIMESTAMP
            };

            this.passengerSubscriptionsRef.child(this.userId).set(subscriptionData);

            // Listen for driver location updates
            this.driverLocationsRef.on('value', (snapshot) => {
                const drivers = snapshot.val();
                if (drivers) {
                    console.log('Received driver location updates:', Object.keys(drivers).length, 'drivers');
                    this.processNearbyDrivers(drivers, lat, lng);
                }
            });
        } catch (error) {
            console.error('Error subscribing to nearby drivers:', error);
        }
    }

    // Process nearby drivers and filter by distance
    processNearbyDrivers(drivers, passengerLat, passengerLng) {
        if (!this.onDriverLocationUpdate) {
            console.log('No driver location update handler set');
            return;
        }

        console.log('Processing nearby drivers for passenger at:', passengerLat, passengerLng);
        let nearbyDrivers = 0;

        for (const driverId in drivers) {
            if (drivers.hasOwnProperty(driverId)) {
                const driver = drivers[driverId];
                const distance = this.calculateDistance(
                    passengerLat, passengerLng,
                    driver.lat, driver.lng
                );

                // Only notify for drivers within 5km
                if (distance <= 5) {
                    console.log('Notifying about nearby driver:', driverId, 'at distance:', distance);
                    this.onDriverLocationUpdate({
                        driver_id: driverId,
                        lat: driver.lat,
                        lng: driver.lng,
                        distance: distance
                    });
                    nearbyDrivers++;
                }
            }
        }
        
        console.log('Processed', nearbyDrivers, 'nearby drivers');
    }

    // Calculate distance between two points (Haversine formula)
    calculateDistance(lat1, lng1, lat2, lng2) {
        const R = 6371; // Earth's radius in kilometers
        const dLat = this.toRadians(lat2 - lat1);
        const dLon = this.toRadians(lng2 - lng1);
        const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(this.toRadians(lat1)) * Math.cos(this.toRadians(lat2)) *
            Math.sin(dLon / 2) * Math.sin(dLon / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return R * c;
    }

    // Convert degrees to radians
    toRadians(degrees) {
        return degrees * (Math.PI / 180);
    }

    // Disconnect from Firebase
    disconnect() {
        console.log('Disconnecting from Firebase');
        if (this.driverLocationsRef) {
            console.log('Removing driver locations listener');
            this.driverLocationsRef.off();
        }
        this.isConnected = false;
        if (this.onConnectionStatusChange) {
            console.log('Notifying connection status change to disconnected');
            this.onConnectionStatusChange(false);
        }
    }
}