# TriGO - Tricycle Booking System

TriGO is a comprehensive tricycle booking system designed for Mamburao, Philippines. This system connects passengers with tricycle drivers through a user-friendly interface with real-time location tracking.

## Features

### Passenger Features
- Real-time tricycle location tracking on interactive map
- One-tap booking with automatic fare calculation
- Driver name display when clicking on map markers
- Active booking status tracking
- Booking history

### Driver Features
- Real-time location tracking and status updates
- Ride request notifications
- Accept/decline ride requests
- Mark rides as completed
- Booking history and earnings tracking

### Admin Features
- User account management
- Driver verification and approval
- Service area management
- System settings configuration
- Booking monitoring and management

### Chairman Features
- Invitation code generation for new chairmen
- Driver document verification
- Driver account management
- Feedback and appeals review
- Service area oversight

## Technical Implementation

### Database Structure
- Users table with roles (passenger, driver, admin, chairman)
- Rides table for tracking bookings
- Locations table for real-time position tracking
- Feedback and complaints system

### APIs
- Real-time location updates
- Nearby driver discovery
- Ride request creation and management
- Driver assignment and status updates

### Real-time Communication
- Firebase Realtime Database for real-time location tracking
- Instant driver location updates without polling
- Efficient broadcasting to subscribed passengers

### Security
- Role-based access control
- Session management
- Data validation and sanitization
- Secure password handling

## Recent Updates

### Real-time Location Tracking
- Drivers' locations are updated in real-time using Firebase
- Passengers can see nearby available drivers on the map instantly
- Click on driver markers to see driver names
- Firebase implementation for efficient real-time updates

### Firebase Integration
- Integrated with Firebase project "trigo-238af"
- Using Firebase Realtime Database in Asia-Southeast1 region
- Configured with provided API keys and project settings
- Real-time synchronization across all connected clients

### WebSocket Server
- Real-time communication between clients and server
- Eliminates need for continuous HTTP polling
- Reduced latency for location updates
- Better scalability for handling multiple connections

### Ride Request System
- Passengers can create ride requests with pickup/dropoff locations
- Drivers receive real-time notifications for nearby ride requests
- Drivers can accept, decline, or complete rides

### Status Tracking
- Real-time booking status updates for passengers
- Driver ride history and earnings tracking
- System-wide ride monitoring

## Installation

1. Clone the repository
2. Set up the database using the provided SQL files
3. Configure database connection in `src/config/database.php`
4. Set up web server with PHP support
5. Run database migrations

## Usage

### For Passengers
1. Register/Login to the passenger portal
2. View nearby drivers on the map
3. Select pickup and dropoff locations
4. Submit ride request
5. Track ride status in real-time

### For Drivers
1. Register/Login to the driver portal
2. Go online to start receiving ride requests
3. Accept ride requests from nearby passengers
4. Navigate to pickup location
5. Mark ride as completed after dropoff

### For Admins
1. Login to admin dashboard
2. Manage user accounts and driver verifications
3. Monitor active bookings and system performance
4. Configure system settings

### For Chairmen
1. Use invitation code to register
2. Verify driver documents
3. Review driver feedback and appeals
4. Manage service areas

## API Endpoints

### Location Services
- `POST /src/api/update_location.php` - Update user location
- `POST /src/api/get_nearby_drivers.php` - Get nearby available drivers

### Ride Services
- `POST /src/api/book_ride.php` - Create a new ride request
- `POST /src/api/get_ride_requests.php` - Get nearby ride requests for drivers
- `POST /src/api/update_ride_status.php` - Update ride status (accept, complete)

### User Services
- `POST /src/api/get_recent_bookings.php` - Get user booking history
- `POST /src/api/get_driver_details.php` - Get driver information

## Contributing

1. Fork the repository
2. Create your feature branch
3. Commit your changes
4. Push to the branch
5. Create a new Pull Request

## License

This project is proprietary and confidential. All rights reserved.