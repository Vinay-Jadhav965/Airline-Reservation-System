<?php
require_once 'includes/config.php';

$booking = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $booking_reference = clean_input($_POST['booking_reference']);
    $passenger_email = clean_input($_POST['passenger_email']);
    
    if (empty($booking_reference) || empty($passenger_email)) {
        $error = 'Please enter both booking reference and email address';
    } else {
        // Search for booking
        $sql = "SELECT b.*, f.flight_number, f.flight_name, f.source, f.destination, 
                f.departure_time, f.arrival_time, f.departure_date, f.arrival_date, f.class_type
                FROM bookings b 
                JOIN flights f ON b.flight_id = f.id 
                WHERE b.booking_reference = ? AND b.passenger_email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $booking_reference, $passenger_email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $booking = $result->fetch_assoc();
        } else {
            $error = 'No booking found with the provided details';
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Status - <?php echo SITE_NAME; ?></title>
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
                        <li class="nav-item">
                            <a class="nav-link" href="index.php">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="search.php">Search Flights</a>
                        </li>
                        <li class="nav-item active">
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

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <!-- Search Form -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-search"></i> Check Booking Status</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="form-group">
                                <label for="booking_reference">Booking Reference Number</label>
                                <input type="text" class="form-control" id="booking_reference" 
                                       name="booking_reference" placeholder="e.g., AIR123456789" required>
                                <small class="form-text text-muted">Enter your booking reference number (e.g., AIR123456789)</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="passenger_email">Email Address</label>
                                <input type="email" class="form-control" id="passenger_email" 
                                       name="passenger_email" placeholder="Enter your email address" required>
                                <small class="form-text text-muted">Enter the email address used for booking</small>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Check Status
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Booking Results -->
                <?php if ($booking): ?>
                    <div class="card fade-in">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="fas fa-check-circle"></i> Booking Found</h5>
                        </div>
                        <div class="card-body">
                            <!-- Booking Summary -->
                            <div class="row mb-4">
                                <div class="col-md-6">
                                    <h6 class="text-muted">Booking Reference</h6>
                                    <p class="font-weight-bold"><?php echo $booking['booking_reference']; ?></p>
                                    
                                    <h6 class="text-muted">Passenger Name</h6>
                                    <p><?php echo $booking['passenger_name']; ?></p>
                                    
                                    <h6 class="text-muted">Email Address</h6>
                                    <p><?php echo $booking['passenger_email']; ?></p>
                                </div>
                                
                                <div class="col-md-6">
                                    <h6 class="text-muted">Booking Status</h6>
                                    <p>
                                        <?php
                                        $status_class = $booking['booking_status'] == 'Confirmed' ? 'success' : 
                                                      ($booking['booking_status'] == 'Pending' ? 'warning' : 'danger');
                                        echo "<span class='badge badge-$status_class'>" . $booking['booking_status'] . "</span>";
                                        ?>
                                    </p>
                                    
                                    <h6 class="text-muted">Payment Status</h6>
                                    <p>
                                        <?php
                                        $payment_class = $booking['payment_status'] == 'Paid' ? 'success' : 
                                                       ($booking['payment_status'] == 'Unpaid' ? 'warning' : 'info');
                                        echo "<span class='badge badge-$payment_class'>" . $booking['payment_status'] . "</span>";
                                        ?>
                                    </p>
                                    
                                    <h6 class="text-muted">Booking Date</h6>
                                    <p><?php echo date('M d, Y h:i A', strtotime($booking['booking_date'])); ?></p>
                                </div>
                            </div>

                            <!-- Flight Details -->
                            <div class="border-top pt-3">
                                <h6 class="text-muted mb-3">Flight Information</h6>
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h5 class="mb-1"><?php echo $booking['flight_number']; ?></h5>
                                                <p class="text-muted mb-0"><?php echo $booking['flight_name']; ?></p>
                                            </div>
                                            <?php echo get_flight_class_badge($booking['class_type']); ?>
                                        </div>
                                        
                                        <div class="flight-route">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div class="text-center">
                                                    <h6 class="font-weight-bold"><?php echo $booking['source']; ?></h6>
                                                    <h5 class="text-primary"><?php echo date('h:i A', strtotime($booking['departure_time'])); ?></h5>
                                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($booking['departure_date'])); ?></small>
                                                </div>
                                                <div class="flex-grow-1 px-4">
                                                    <div class="flight-line"></div>
                                                    <i class="fas fa-plane text-primary"></i>
                                                </div>
                                                <div class="text-center">
                                                    <h6 class="font-weight-bold"><?php echo $booking['destination']; ?></h6>
                                                    <h5 class="text-primary"><?php echo date('h:i A', strtotime($booking['arrival_time'])); ?></h5>
                                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($booking['arrival_date'])); ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-4 text-right">
                                        <div class="mb-2">
                                            <span class="text-muted">Seats:</span>
                                            <span class="font-weight-bold"><?php echo $booking['seat_numbers']; ?></span>
                                        </div>
                                        <div>
                                            <span class="text-muted">Total Paid:</span>
                                            <span class="font-weight-bold text-primary"><?php echo format_currency($booking['total_amount']); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="text-center mt-4">
                                <button onclick="window.print()" class="btn btn-primary mr-2">
                                    <i class="fas fa-print"></i> Print
                                </button>
                                <a href="index.php" class="btn btn-secondary">
                                    <i class="fas fa-home"></i> Home
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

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
                </div>
            </div>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
