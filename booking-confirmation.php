<?php
require_once 'includes/config.php';

// Check if booking reference is provided
if (!isset($_GET['ref']) || empty($_GET['ref'])) {
    redirect('search.php');
}

$booking_reference = clean_input($_GET['ref']);

// Get booking details
$sql = "SELECT b.*, f.flight_number, f.flight_name, f.source, f.destination, 
        f.departure_time, f.arrival_time, f.departure_date, f.arrival_date, f.class_type
        FROM bookings b 
        JOIN flights f ON b.flight_id = f.id 
        WHERE b.booking_reference = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $booking_reference);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    set_flash_message('error', 'Booking not found');
    redirect('search.php');
}

$booking = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmation - <?php echo SITE_NAME; ?></title>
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

    <div class="container py-5">
        <!-- Success Message -->
        <div class="alert alert-success alert-dismissible fade show text-center" role="alert">
            <i class="fas fa-check-circle fa-3x mb-3"></i>
            <h4 class="alert-heading">Booking Confirmed!</h4>
            <p class="mb-0">Your flight booking has been successfully confirmed. Please save your booking details.</p>
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>

        <!-- Booking Details -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-ticket-alt"></i> Booking Details</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted">Booking Reference</h6>
                        <p class="font-weight-bold"><?php echo $booking['booking_reference']; ?></p>
                        
                        <h6 class="text-muted">Passenger Name</h6>
                        <p><?php echo $booking['passenger_name']; ?></p>
                        
                        <h6 class="text-muted">Email Address</h6>
                        <p><?php echo $booking['passenger_email']; ?></p>
                        
                        <h6 class="text-muted">Phone Number</h6>
                        <p><?php echo $booking['passenger_phone']; ?></p>
                    </div>
                    
                    <div class="col-md-6">
                        <h6 class="text-muted">Booking Date</h6>
                        <p><?php echo date('M d, Y h:i A', strtotime($booking['booking_date'])); ?></p>
                        
                        <h6 class="text-muted">Booking Status</h6>
                        <p><span class="badge badge-success">Confirmed</span></p>
                        
                        <h6 class="text-muted">Payment Status</h6>
                        <p><span class="badge badge-success">Paid</span></p>
                        
                        <h6 class="text-muted">Total Amount</h6>
                        <p class="font-weight-bold text-primary"><?php echo format_currency($booking['total_amount']); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Flight Details -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-plane"></i> Flight Details</h5>
            </div>
            <div class="card-body">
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
                            <span class="text-muted">Number of Seats:</span>
                            <span class="font-weight-bold"><?php echo $booking['number_of_seats']; ?></span>
                        </div>
                        <div>
                            <h6 class="text-muted">Seat Numbers:</h6>
                            <p class="font-weight-bold"><?php echo $booking['seat_numbers']; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Important Information -->
        <div class="card">
            <div class="card-header bg-warning text-dark">
                <h5 class="mb-0"><i class="fas fa-exclamation-triangle"></i> Important Information</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li class="mb-2">
                        <i class="fas fa-check text-success mr-2"></i>
                        Please arrive at the airport at least 2 hours before domestic flights and 3 hours before international flights.
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success mr-2"></i>
                        Carry a valid photo ID and this booking confirmation for check-in.
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success mr-2"></i>
                        Check-in counters close 45 minutes before departure time.
                    </li>
                    <li class="mb-2">
                        <i class="fas fa-check text-success mr-2"></i>
                        For any changes or cancellations, please contact customer service at least 24 hours before departure.
                    </li>
                    <li>
                        <i class="fas fa-check text-success mr-2"></i>
                        Save this booking reference for future reference: <strong><?php echo $booking['booking_reference']; ?></strong>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="text-center mt-4">
            <button onclick="window.print()" class="btn btn-primary mr-2">
                <i class="fas fa-print"></i> Print Confirmation
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-home"></i> Back to Home
            </a>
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
