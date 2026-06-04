<?php
require_once 'includes/config.php';

// Get today's flights for display
$today_flights_result = $conn->query("
    SELECT * FROM flights 
    WHERE departure_date = CURDATE() AND status = 'Active' 
    ORDER BY departure_time
");

// Fetch all flights into an array to reuse
$today_flights = [];
if ($today_flights_result && $today_flights_result->num_rows > 0) {
    while ($row = $today_flights_result->fetch_assoc()) {
        $today_flights[] = $row;
    }
}

// Get available discounts
$discounts = $conn->query("
    SELECT * FROM discounts 
    WHERE is_active = 1 
    AND valid_from <= CURDATE() 
    AND valid_to >= CURDATE()
    ORDER BY discount_percentage DESC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Book Flight Tickets Online</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Header -->
    <header class="bg-primary text-white">
        <div class="container">
            <nav class="navbar navbar-expand-lg navbar-dark">
                <a class="navbar-brand" href="index.php">
                    <i class="fas fa-plane"></i> <?php echo SITE_NAME; ?>
                </a>
                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav ml-auto">
                        <li class="nav-item active">
                            <a class="nav-link" href="index.php">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="search.php">Search Flights</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="booking-status.php">Booking Status</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="contact.php">Contact</a>
                        </li>
                    </ul>
                </div>
            </nav>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero-section bg-primary text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <h1 class="display-4 font-weight-bold">Welcome to <?php echo SITE_NAME; ?></h1>
                    <p class="lead">Book your flight tickets online with ease. Find the best deals and enjoy comfortable travel.</p>
                    <a href="search.php" class="btn btn-light btn-lg">
                        <i class="fas fa-search"></i> Search Flights
                    </a>
                </div>
                <div class="col-md-6">
                    <img src="images/plane-hero.jpg" alt="Airplane" class="img-fluid rounded">
                </div>
            </div>
        </div>
    </section>

    <!-- Quick Search -->
    <section class="py-4 bg-light">
        <div class="container">
            <div class="card shadow">
                <div class="card-body">
                    <h5 class="card-title mb-4">Quick Flight Search</h5>
                    <form action="search.php" method="GET">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="source">From</label>
                                    <select class="form-control" id="source" name="source" required>
                                        <option value="">Select City</option>
                                        <?php
                                        $cities = $conn->query("SELECT DISTINCT source FROM flights UNION SELECT DISTINCT destination FROM flights");
                                        while ($city = $cities->fetch_assoc()) {
                                            $city_name = $city['source'] ?? $city['destination'];
                                            echo "<option value='$city_name'>$city_name</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="destination">To</label>
                                    <select class="form-control" id="destination" name="destination" required>
                                        <option value="">Select City</option>
                                        <?php
                                        $cities->data_seek(0);
                                        while ($city = $cities->fetch_assoc()) {
                                            $city_name = $city['source'] ?? $city['destination'];
                                            echo "<option value='$city_name'>$city_name</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="date">Date</label>
                                    <input type="date" class="form-control" id="date" name="date" required>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="passengers">Passengers</label>
                                    <select class="form-control" id="passengers" name="passengers">
                                        <option value="1">1</option>
                                        <option value="2">2</option>
                                        <option value="3">3</option>
                                        <option value="4">4</option>
                                        <option value="5">5+</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="submit" class="btn btn-primary btn-block">Search</button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <!-- Today's Flights -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-4">Today's Flights</h2>
            <div class="row">
                <?php if (!empty($today_flights)): ?>
                    <?php foreach ($today_flights as $flight): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100 shadow-sm flight-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h5 class="card-title"><?php echo htmlspecialchars($flight['flight_number']); ?></h5>
                                        <p class="text-muted mb-0"><?php echo htmlspecialchars($flight['flight_name']); ?></p>
                                    </div>
                                    <span class="badge badge-<?php echo $flight['class_type'] == 'Economy' ? 'primary' : ($flight['class_type'] == 'Business' ? 'warning' : 'danger'); ?>"><?php echo htmlspecialchars($flight['class_type']); ?></span>
                                </div>
                                
                                <div class="flight-route mb-3">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div class="text-center">
                                            <h6 class="font-weight-bold"><?php echo htmlspecialchars($flight['source']); ?></h6>
                                            <small class="text-muted"><?php echo date('h:i A', strtotime($flight['departure_time'])); ?></small>
                                        </div>
                                        <div class="flex-grow-1 px-3">
                                            <div class="flight-line"></div>
                                            <i class="fas fa-plane text-primary"></i>
                                        </div>
                                        <div class="text-center">
                                            <h6 class="font-weight-bold"><?php echo htmlspecialchars($flight['destination']); ?></h6>
                                            <small class="text-muted"><?php echo date('h:i A', strtotime($flight['arrival_time'])); ?></small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="text-muted">Available Seats:</span>
                                        <span class="font-weight-bold"><?php echo $flight['available_seats']; ?>/<?php echo $flight['total_seats']; ?></span>
                                    </div>
                                    <div class="text-right">
                                        <h5 class="text-primary mb-0"><?php echo format_currency($flight['base_price']); ?></h5>
                                        <small class="text-muted">per person</small>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent">
                                <a href="book-flight.php?id=<?php echo $flight['id']; ?>" class="btn btn-primary btn-block">Book Now</a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-info text-center">
                            <i class="fas fa-info-circle"></i> No flights available for today. Please check tomorrow's flights.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Special Offers -->
    <section class="py-5 bg-light">
        <div class="container">
            <h2 class="text-center mb-4">Special Offers & Discounts</h2>
            <div class="row">
                <?php if ($discounts->num_rows > 0): ?>
                    <?php while ($discount = $discounts->fetch_assoc()): ?>
                    <div class="col-md-4 mb-3">
                        <div class="card border-success">
                            <div class="card-body text-center">
                                <i class="fas fa-tag fa-2x text-success mb-2"></i>
                                <h5 class="card-title"><?php echo $discount['discount_code']; ?></h5>
                                <p class="card-text">
                                    Get <?php echo $discount['discount_percentage']; ?>% OFF
                                    <?php if ($discount['min_amount']): ?>
                                        on minimum booking of <?php echo format_currency($discount['min_amount']); ?>
                                    <?php endif; ?>
                                </p>
                                <small class="text-muted">Valid until <?php echo date('M d, Y', strtotime($discount['valid_to'])); ?></small>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="alert alert-warning text-center">
                            <i class="fas fa-exclamation-triangle"></i> No special offers available at this time.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section class="py-5">
        <div class="container">
            <h2 class="text-center mb-4">Why Choose Us</h2>
            <div class="row">
                <div class="col-md-4 text-center mb-4">
                    <i class="fas fa-shield-alt fa-3x text-primary mb-3"></i>
                    <h4>Safe & Secure</h4>
                    <p>Your personal information and payment details are protected with advanced security measures.</p>
                </div>
                <div class="col-md-4 text-center mb-4">
                    <i class="fas fa-clock fa-3x text-primary mb-3"></i>
                    <h4>24/7 Support</h4>
                    <p>Our customer service team is available round the clock to assist you with any queries.</p>
                </div>
                <div class="col-md-4 text-center mb-4">
                    <i class="fas fa-dollar-sign fa-3x text-primary mb-3"></i>
                    <h4>Best Prices</h4>
                    <p>We offer competitive prices and special discounts to make your travel affordable.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-dark text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><?php echo SITE_NAME; ?></h5>
                    <p>Your trusted partner for flight bookings. Travel with confidence.</p>
                </div>
                <div class="col-md-6 text-right">
                    <p>&copy; 2026 <?php echo SITE_NAME; ?>. All rights reserved.</p>
                    <p>
                        <a href="admin/login.php" class="text-white">Admin Login</a>
                    </p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set minimum date to today
        document.getElementById('date').min = new Date().toISOString().split('T')[0];
        document.getElementById('date').value = new Date().toISOString().split('T')[0];
    </script>
</body>
</html>
