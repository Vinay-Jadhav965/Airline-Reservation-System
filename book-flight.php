<?php
require_once 'includes/config.php';

// Check if flight ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    redirect('search.php');
}

$flight_id = (int)$_GET['id'];
$passengers = isset($_GET['passengers']) ? (int)$_GET['passengers'] : 1;

// Get flight details
$sql = "SELECT * FROM flights WHERE id = ? AND status = 'Active'";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $flight_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    set_flash_message('error', 'Flight not found or not available');
    redirect('search.php');
}

$flight = $result->fetch_assoc();

// Check if enough seats are available
if ($flight['available_seats'] < $passengers) {
    set_flash_message('error', 'Not enough seats available on this flight');
    redirect('search.php');
}

// Get available seats for this flight
$seats_sql = "SELECT * FROM seats WHERE flight_id = ? AND is_available = TRUE ORDER BY seat_number";
$seats_stmt = $conn->prepare($seats_sql);
$seats_stmt->bind_param("i", $flight_id);
$seats_stmt->execute();
$seats_result = $seats_stmt->get_result();

$available_seats = [];
while ($seat = $seats_result->fetch_assoc()) {
    $available_seats[] = $seat;
}

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $passenger_name = clean_input($_POST['passenger_name']);
    $passenger_email = clean_input($_POST['passenger_email']);
    $passenger_phone = clean_input($_POST['passenger_phone']);
    $passenger_age = (int)$_POST['passenger_age'];
    $passenger_gender = clean_input($_POST['passenger_gender']);
    $selected_seats = $_POST['selected_seats'] ?? [];
    $discount_code = clean_input($_POST['discount_code'] ?? '');
    
    // Validate inputs
    $errors = [];
    
    if (empty($passenger_name)) $errors[] = 'Passenger name is required';
    if (empty($passenger_email)) $errors[] = 'Email is required';
    if (!filter_var($passenger_email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email format';
    if (empty($passenger_phone)) $errors[] = 'Phone number is required';
    if ($passenger_age < 1 || $passenger_age > 120) $errors[] = 'Invalid age';
    if (empty($passenger_gender)) $errors[] = 'Gender is required';
    if (empty($selected_seats) || count($selected_seats) != $passengers) {
        $errors[] = 'Please select exactly ' . $passengers . ' seat(s)';
    }
    
    if (empty($errors)) {
        // Calculate total amount
        $total_amount = $flight['base_price'] * $passengers;
        
        // Apply discount if valid
        $discount_amount = 0;
        if (!empty($discount_code)) {
            $discount_sql = "SELECT * FROM discounts WHERE discount_code = ? AND is_active = 1 
                           AND valid_from <= CURDATE() AND valid_to >= CURDATE() 
                           AND current_usage < max_usage";
            $discount_stmt = $conn->prepare($discount_sql);
            $discount_stmt->bind_param("s", $discount_code);
            $discount_stmt->execute();
            $discount_result = $discount_stmt->get_result();
            
            if ($discount_result->num_rows > 0) {
                $discount = $discount_result->fetch_assoc();
                if (!$discount['min_amount'] || $total_amount >= $discount['min_amount']) {
                    $discount_amount = ($total_amount * $discount['discount_percentage']) / 100;
                    $total_amount -= $discount_amount;
                    
                    // Update discount usage
                    $update_discount = "UPDATE discounts SET current_usage = current_usage + 1 WHERE id = ?";
                    $update_stmt = $conn->prepare($update_discount);
                    $update_stmt->bind_param("i", $discount['id']);
                    $update_stmt->execute();
                }
            }
        }
        
        // Generate booking reference
        $booking_reference = generate_booking_reference();
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Insert booking
            $booking_sql = "INSERT INTO bookings (booking_reference, flight_id, passenger_name, passenger_email, 
                           passenger_phone, passenger_age, passenger_gender, seat_numbers, number_of_seats, 
                           total_amount, booking_status, payment_status) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Confirmed', 'Paid')";
            
            $seat_numbers_str = implode(', ', $selected_seats);
            $booking_stmt = $conn->prepare($booking_sql);
            $booking_stmt->bind_param("sisssisssd", $booking_reference, $flight_id, $passenger_name, 
                                     $passenger_email, $passenger_phone, $passenger_age, $passenger_gender, 
                                     $seat_numbers_str, $passengers, $total_amount);
            $booking_stmt->execute();
            $booking_id = $conn->insert_id;
            
            // Update flight available seats
            $update_flight = "UPDATE flights SET available_seats = available_seats - ? WHERE id = ?";
            $update_stmt = $conn->prepare($update_flight);
            $update_stmt->bind_param("ii", $passengers, $flight_id);
            $update_stmt->execute();
            
            // Update seat availability
            foreach ($selected_seats as $seat_number) {
                $update_seat = "UPDATE seats SET is_available = FALSE WHERE flight_id = ? AND seat_number = ?";
                $seat_stmt = $conn->prepare($update_seat);
                $seat_stmt->bind_param("is", $flight_id, $seat_number);
                $seat_stmt->execute();
            }
            
            $conn->commit();
            
            // Redirect to booking confirmation
            redirect('booking-confirmation.php?ref=' . $booking_reference);
            
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = 'Booking failed. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Flight - <?php echo SITE_NAME; ?></title>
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
        <!-- Flight Summary -->
        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="fas fa-info-circle"></i> Flight Details</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-8">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="mb-1"><?php echo $flight['flight_number']; ?></h5>
                                <p class="text-muted mb-0"><?php echo $flight['flight_name']; ?></p>
                            </div>
                            <?php echo get_flight_class_badge($flight['class_type']); ?>
                        </div>
                        
                        <div class="flight-route">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="text-center">
                                    <h6 class="font-weight-bold"><?php echo $flight['source']; ?></h6>
                                    <h5 class="text-primary"><?php echo date('h:i A', strtotime($flight['departure_time'])); ?></h5>
                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($flight['departure_date'])); ?></small>
                                </div>
                                <div class="flex-grow-1 px-4">
                                    <div class="flight-line"></div>
                                    <i class="fas fa-plane text-primary"></i>
                                </div>
                                <div class="text-center">
                                    <h6 class="font-weight-bold"><?php echo $flight['destination']; ?></h6>
                                    <h5 class="text-primary"><?php echo date('h:i A', strtotime($flight['arrival_time'])); ?></h5>
                                    <small class="text-muted"><?php echo date('M d, Y', strtotime($flight['arrival_date'])); ?></small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-4 text-right">
                        <div class="mb-2">
                            <span class="text-muted">Passengers:</span>
                            <span class="font-weight-bold"><?php echo $passengers; ?></span>
                        </div>
                        <div class="mb-2">
                            <span class="text-muted">Base Price:</span>
                            <span class="font-weight-bold"><?php echo format_currency($flight['base_price']); ?></span>
                        </div>
                        <div>
                            <h4 class="text-primary mb-0" id="total-price"><?php echo format_currency($flight['base_price'] * $passengers); ?></h4>
                            <small class="text-muted">total amount</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Booking Form -->
        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-user"></i> Passenger Information</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    <?php foreach ($errors as $error): ?>
                                        <li><?php echo $error; ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>
                        
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="passenger_name">Full Name *</label>
                                        <input type="text" class="form-control" id="passenger_name" name="passenger_name" 
                                               value="<?php echo $_POST['passenger_name'] ?? ''; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="passenger_email">Email Address *</label>
                                        <input type="email" class="form-control" id="passenger_email" name="passenger_email" 
                                               value="<?php echo $_POST['passenger_email'] ?? ''; ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="passenger_phone">Phone Number *</label>
                                        <input type="tel" class="form-control" id="passenger_phone" name="passenger_phone" 
                                               value="<?php echo $_POST['passenger_phone'] ?? ''; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="passenger_age">Age *</label>
                                        <input type="number" class="form-control" id="passenger_age" name="passenger_age" 
                                               value="<?php echo $_POST['passenger_age'] ?? ''; ?>" min="1" max="120" required>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="passenger_gender">Gender *</label>
                                        <select class="form-control" id="passenger_gender" name="passenger_gender" required>
                                            <option value="">Select</option>
                                            <option value="Male" <?php echo (($_POST['passenger_gender'] ?? '') == 'Male') ? 'selected' : ''; ?>>Male</option>
                                            <option value="Female" <?php echo (($_POST['passenger_gender'] ?? '') == 'Female') ? 'selected' : ''; ?>>Female</option>
                                            <option value="Other" <?php echo (($_POST['passenger_gender'] ?? '') == 'Other') ? 'selected' : ''; ?>>Other</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="discount_code">Discount Code (Optional)</label>
                                <input type="text" class="form-control" id="discount_code" name="discount_code" 
                                       value="<?php echo $_POST['discount_code'] ?? ''; ?>" placeholder="Enter discount code">
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-check"></i> Confirm Booking
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="fas fa-chair"></i> Select Seats</h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted mb-3">Select <?php echo $passengers; ?> seat(s)</p>
                        
                        <div class="seat-map">
                            <?php foreach ($available_seats as $seat): ?>
                                <div class="seat <?php echo strtolower(str_replace(' ', '-', $seat['seat_class'])); ?> available" 
                                     data-seat="<?php echo $seat['seat_number']; ?>" 
                                     data-price="<?php echo $seat['price']; ?>">
                                    <?php echo $seat['seat_number']; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="mt-3">
                            <div class="d-flex align-items-center mb-2">
                                <div class="seat available mr-2" style="width: 20px; height: 20px;"></div>
                                <small>Available</small>
                            </div>
                            <div class="d-flex align-items-center mb-2">
                                <div class="seat selected mr-2" style="width: 20px; height: 20px;"></div>
                                <small>Selected</small>
                            </div>
                            <div class="d-flex align-items-center">
                                <div class="seat occupied mr-2" style="width: 20px; height: 20px;"></div>
                                <small>Occupied</small>
                            </div>
                        </div>
                        
                        <input type="hidden" name="selected_seats" id="selected_seats" value="">
                        
                        <div class="alert alert-info mt-3">
                            <small>
                                <i class="fas fa-info-circle"></i> 
                                Selected seats: <span id="seat-count">0</span>/<?php echo $passengers; ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let selectedSeats = [];
        const maxSeats = <?php echo $passengers; ?>;
        const basePrice = <?php echo $flight['base_price']; ?>;
        
        // Seat selection
        $('.seat.available').click(function() {
            const seat = $(this);
            const seatNumber = seat.data('seat');
            
            if (seat.hasClass('selected')) {
                // Deselect seat
                seat.removeClass('selected');
                selectedSeats = selectedSeats.filter(s => s !== seatNumber);
            } else if (selectedSeats.length < maxSeats) {
                // Select seat
                seat.addClass('selected');
                selectedSeats.push(seatNumber);
            } else {
                alert('You can only select ' + maxSeats + ' seats');
            }
            
            updateSeatInfo();
        });
        
        function updateSeatInfo() {
            $('#selected_seats').val(selectedSeats.join(','));
            $('#seat-count').text(selectedSeats.length);
            
            // Update total price
            const totalPrice = basePrice * maxSeats;
            $('#total-price').text('₹' + totalPrice.toFixed(2));
        }
        
        // Form validation
        $('form').submit(function(e) {
            if (selectedSeats.length !== maxSeats) {
                e.preventDefault();
                alert('Please select exactly ' + maxSeats + ' seats');
                return false;
            }
        });
    </script>
</body>
</html>
