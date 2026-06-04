<?php
require_once '../includes/config.php';
require_admin_login();

// Handle flight operations
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action == 'add') {
        // Add new flight
        $flight_number = clean_input($_POST['flight_number']);
        $flight_name = clean_input($_POST['flight_name']);
        $source = clean_input($_POST['source']);
        $destination = clean_input($_POST['destination']);
        $departure_time = $_POST['departure_time'];
        $arrival_time = $_POST['arrival_time'];
        $departure_date = $_POST['departure_date'];
        $arrival_date = $_POST['arrival_date'];
        $total_seats = (int)$_POST['total_seats'];
        $base_price = (float)$_POST['base_price'];
        $class_type = $_POST['class_type'];
        $status = $_POST['status'];
        
        $sql = "INSERT INTO flights (flight_number, flight_name, source, destination, departure_time, arrival_time, 
                departure_date, arrival_date, total_seats, available_seats, base_price, class_type, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssiidsss", $flight_number, $flight_name, $source, $destination, 
                         $departure_time, $arrival_time, $departure_date, $arrival_date, $total_seats, 
                         $total_seats, $base_price, $class_type, $status);
        
        if ($stmt->execute()) {
            set_flash_message('success', 'Flight added successfully');
            
            // Generate seats for the new flight
            $flight_id = $conn->insert_id;
            $seat_price = $base_price;
            
            for ($row = 1; $row <= ceil($total_seats / 6); $row++) {
                for ($col = 1; $col <= 6; $col++) {
                    $seat_number = $row . chr(64 + $col);
                    if (($row - 1) * 6 + $col <= $total_seats) {
                        $seat_sql = "INSERT INTO seats (flight_id, seat_number, seat_class, is_available, price) 
                                   VALUES (?, ?, ?, TRUE, ?)";
                        $seat_stmt = $conn->prepare($seat_sql);
                        $seat_stmt->bind_param("issd", $flight_id, $seat_number, $class_type, $seat_price);
                        $seat_stmt->execute();
                    }
                }
            }
        } else {
            set_flash_message('error', 'Failed to add flight');
        }
        $stmt->close();
        
    } elseif ($action == 'edit') {
        // Edit existing flight
        $flight_id = (int)$_POST['flight_id'];
        $flight_number = clean_input($_POST['flight_number']);
        $flight_name = clean_input($_POST['flight_name']);
        $source = clean_input($_POST['source']);
        $destination = clean_input($_POST['destination']);
        $departure_time = $_POST['departure_time'];
        $arrival_time = $_POST['arrival_time'];
        $departure_date = $_POST['departure_date'];
        $arrival_date = $_POST['arrival_date'];
        $total_seats = (int)$_POST['total_seats'];
        $base_price = (float)$_POST['base_price'];
        $class_type = $_POST['class_type'];
        $status = $_POST['status'];
        
        $sql = "UPDATE flights SET flight_number = ?, flight_name = ?, source = ?, destination = ?, 
                departure_time = ?, arrival_time = ?, departure_date = ?, arrival_date = ?, 
                total_seats = ?, base_price = ?, class_type = ?, status = ? WHERE id = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssiidssi", $flight_number, $flight_name, $source, $destination, 
                         $departure_time, $arrival_time, $departure_date, $arrival_date, $total_seats, 
                         $base_price, $class_type, $status, $flight_id);
        
        if ($stmt->execute()) {
            set_flash_message('success', 'Flight updated successfully');
        } else {
            set_flash_message('error', 'Failed to update flight');
        }
        $stmt->close();
        
    } elseif ($action == 'delete') {
        // Delete flight
        $flight_id = (int)$_POST['flight_id'];
        
        $sql = "DELETE FROM flights WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $flight_id);
        
        if ($stmt->execute()) {
            set_flash_message('success', 'Flight deleted successfully');
        } else {
            set_flash_message('error', 'Failed to delete flight');
        }
        $stmt->close();
    }
    
    redirect('flights.php');
}

// Get all flights
$flights = $conn->query("SELECT * FROM flights ORDER BY departure_date, departure_time");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Flights - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.1/css/all.min.css" rel="stylesheet">
    <link href="../css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-plane"></i> <?php echo SITE_NAME; ?>
            </a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mr-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item active">
                        <a class="nav-link" href="flights.php">Flights</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="bookings.php">Bookings</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="discounts.php">Discounts</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-toggle="dropdown">
                            <i class="fas fa-user"></i> <?php echo $_SESSION['admin_username']; ?>
                        </a>
                        <div class="dropdown-menu">
                            <a class="dropdown-item" href="profile.php">Profile</a>
                            <a class="dropdown-item" href="logout.php">Logout</a>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- Flash Messages -->
        <?php if (get_flash_message('success')): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo get_flash_message('success'); ?>
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            </div>
        <?php endif; ?>
        
        <?php if (get_flash_message('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo get_flash_message('error'); ?>
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            </div>
        <?php endif; ?>

        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Manage Flights</h2>
            <button class="btn btn-primary" data-toggle="modal" data-target="#addFlightModal">
                <i class="fas fa-plus"></i> Add New Flight
            </button>
        </div>

        <!-- Flights Table -->
        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Flight Number</th>
                                <th>Flight Name</th>
                                <th>Route</th>
                                <th>Date & Time</th>
                                <th>Class</th>
                                <th>Seats</th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($flight = $flights->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $flight['flight_number']; ?></td>
                                <td><?php echo $flight['flight_name']; ?></td>
                                <td><?php echo $flight['source'] . ' - ' . $flight['destination']; ?></td>
                                <td>
                                    <?php echo date('M d, Y', strtotime($flight['departure_date'])); ?><br>
                                    <?php echo date('h:i A', strtotime($flight['departure_time'])); ?>
                                </td>
                                <td><?php echo $flight['class_type']; ?></td>
                                <td><?php echo $flight['available_seats']; ?>/<?php echo $flight['total_seats']; ?></td>
                                <td><?php echo format_currency($flight['base_price']); ?></td>
                                <td><?php echo get_flight_status_badge($flight['status']); ?></td>
                                <td>
                                    <button class="btn btn-sm btn-info" onclick="editFlight(<?php echo $flight['id']; ?>)">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteFlight(<?php echo $flight['id']; ?>)">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Flight Modal -->
    <div class="modal fade" id="addFlightModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Add New Flight</h5>
                    <button type="button" class="close" data-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <form method="POST" action="">
                    <input type="hidden" name="action" value="add">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="flight_number">Flight Number</label>
                                    <input type="text" class="form-control" name="flight_number" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="flight_name">Flight Name</label>
                                    <input type="text" class="form-control" name="flight_name" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="source">Source</label>
                                    <input type="text" class="form-control" name="source" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="destination">Destination</label>
                                    <input type="text" class="form-control" name="destination" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="departure_date">Departure Date</label>
                                    <input type="date" class="form-control" name="departure_date" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="departure_time">Departure Time</label>
                                    <input type="time" class="form-control" name="departure_time" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="arrival_date">Arrival Date</label>
                                    <input type="date" class="form-control" name="arrival_date" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="arrival_time">Arrival Time</label>
                                    <input type="time" class="form-control" name="arrival_time" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="total_seats">Total Seats</label>
                                    <input type="number" class="form-control" name="total_seats" min="1" max="300" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="base_price">Base Price</label>
                                    <input type="number" class="form-control" name="base_price" min="0" step="0.01" required>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="class_type">Class Type</label>
                                    <select class="form-control" name="class_type" required>
                                        <option value="Economy">Economy</option>
                                        <option value="Business">Business</option>
                                        <option value="First Class">First Class</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="status">Status</label>
                                    <select class="form-control" name="status" required>
                                        <option value="Active">Active</option>
                                        <option value="Cancelled">Cancelled</option>
                                        <option value="Delayed">Delayed</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Add Flight</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function editFlight(flightId) {
            // This would load flight data and show edit modal
            alert('Edit functionality would be implemented here');
        }
        
        function deleteFlight(flightId) {
            if (confirm('Are you sure you want to delete this flight?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="delete"><input type="hidden" name="flight_id" value="' + flightId + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
