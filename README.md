# Airline Reservation System

A comprehensive PHP-based airline reservation system that allows customers to search, book, and manage flight tickets online. The system includes an admin panel for managing flights, bookings, and discounts.

## Features

### Customer Features
- **Flight Search**: Search flights by source, destination, date, and number of passengers
- **Online Booking**: Complete booking process with seat selection
- **Booking Management**: Check booking status and view booking confirmations
- **Discount System**: Apply discount codes during booking
- **Responsive Design**: Mobile-friendly interface using Bootstrap

### Admin Features
- **Dashboard**: Overview of flights, bookings, and revenue
- **Flight Management**: Add, edit, and delete flights
- **Booking Management**: View and manage all bookings
- **Discount Management**: Create and manage discount codes
- **Secure Login**: Admin authentication system

## Technology Stack

### Frontend
- **HTML5**: Semantic markup
- **CSS3**: Styling and animations
- **Bootstrap 4.5.2**: Responsive framework
- **Font Awesome**: Icons
- **JavaScript**: Interactive features

### Backend
- **PHP 7.4+**: Server-side scripting
- **MySQL**: Database management
- **MySQLi**: Database connectivity

## Installation Requirements

### Software Requirements
- XAMPP/WAMP/MAMP/LAMP Server
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache Web Server
- Modern web browser (Chrome, Firefox, Safari, Edge)

## Installation Steps

### 1. Download and Setup
1. Download the project files
2. Extract the zip file
3. Copy the `Airline Reservation System` folder to your server's web root:
   - For XAMPP: `C:/xampp/htdocs/`
   - For WAMP: `C:/wamp/www/`
   - For MAMP: `Applications/MAMP/htdocs/`

### 2. Database Setup
1. Open your web browser and go to `http://localhost/phpmyadmin`
2. Create a new database named `airlines`
3. Import the database file:
   - Click on the `airlines` database
   - Click on "Import" tab
   - Choose the `database/airlines.sql` file from the project folder
   - Click "Go" to import

### 3. Configuration
1. Open the `includes/config.php` file
2. Update the database credentials if needed:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'airlines');
   ```

### 4. Access the Application
1. Open your web browser
2. Navigate to: `http://localhost/Airlines/`
3. The system should now be running

## Admin Login

- **URL**: `http://localhost/Airlines/admin/`
- **Username**: `admin`
- **Password**: `12345`

## Project Structure

```
Airline Reservation System/
├── admin/                   # Admin panel files
│   ├── login.php           # Admin login page
│   ├── dashboard.php       # Admin dashboard
│   ├── flights.php         # Flight management
│   ├── bookings.php        # Booking management
│   ├── discounts.php       # Discount management
│   └── logout.php          # Admin logout
├── css/                    # Stylesheets
│   └── style.css          # Main stylesheet
├── js/                     # JavaScript files
├── images/                 # Image assets
├── includes/              # PHP includes
│   └── config.php         # Database configuration
├── database/              # Database files
│   └── airlines.sql       # Database schema
├── index.php              # Homepage
├── search.php             # Flight search
├── book-flight.php        # Booking page
├── booking-confirmation.php # Booking confirmation
├── booking-status.php     # Booking status checker
├── contact.php            # Contact page
└── README.md              # This file
```

## Database Schema

### Main Tables
- **flights**: Flight information and schedules
- **bookings**: Customer booking records
- **passengers**: Passenger details
- **seats**: Seat allocation and pricing
- **discounts**: Discount codes and offers
- **admin**: Administrator accounts

## Usage Guide

### For Customers
1. **Search Flights**: Use the search form on the homepage
2. **Select Flight**: Choose from available flights
3. **Book Seats**: Select seats and enter passenger details
4. **Apply Discounts**: Enter discount codes if available
5. **Confirm Booking**: Complete the booking process
6. **Check Status**: Use booking reference to check status

### For Administrators
1. **Login**: Access admin panel with credentials
2. **Manage Flights**: Add/edit flight schedules
3. **View Bookings**: Monitor all customer bookings
4. **Manage Discounts**: Create promotional codes
5. **View Dashboard**: Monitor system statistics

## Security Features

- **Input Validation**: All user inputs are sanitized
- **SQL Injection Prevention**: Using prepared statements
- **Session Management**: Secure admin authentication
- **XSS Protection**: Output escaping and validation

## Customization

### Adding New Features
1. Create new PHP files in appropriate directories
2. Update the database schema if needed
3. Modify the navigation in header files
4. Update the CSS for styling

### Modifying Design
1. Edit `css/style.css` for custom styling
2. Update Bootstrap classes in HTML files
3. Add custom JavaScript in `js/` directory

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check MySQL server is running
   - Verify database credentials in `config.php`
   - Ensure database `airlines` exists

2. **404 Not Found Error**
   - Check if files are in correct directory
   - Verify Apache configuration
   - Check URL spelling

3. **Permission Issues**
   - Ensure proper file permissions
   - Check Apache user permissions

### Error Messages
- **"Connection failed"**: Database connection issue
- **"Flight not found"**: Invalid flight ID
- **"Not enough seats"**: Insufficient seat availability

## Support

For technical support or queries:
- Email: support@airlines.com
- Phone: +91 98765 43210

## License

This project is for educational purposes. Feel free to modify and use it according to your needs.

## Version History

- **v1.0.0**: Initial release with core features
  - Flight search and booking
  - Admin panel
  - Database integration
  - Responsive design

---

**Note**: This is a demonstration project. For production use, additional security measures and optimizations are recommended.
