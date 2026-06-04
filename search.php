<?php
require_once 'includes/config.php';

// Initialize variables
$search_results = [];
$search_params = [
    'source' => '',
    'destination' => '',
    'date' => '',
    'passengers' => 1
];

// Handle search
if ($_SERVER['REQUEST_METHOD'] == 'GET' && isset($_GET['source'])) {
    $search_params['source'] = clean_input($_GET['source']);
    $search_params['destination'] = clean_input($_GET['destination']);
    $search_params['date'] = clean_input($_GET['date']);
    $search_params['passengers'] = (int)$_GET['passengers'];
    
    // Validate inputs
    if (empty($search_params['source']) || empty($search_params['destination']) || empty($search_params['date'])) {
        set_flash_message('error', 'Please fill in all search fields');
    } else {
        // Search flights
        $sql = "SELECT * FROM flights 
                WHERE source = ? AND destination = ? AND departure_date = ? AND status = 'Active'
                AND available_seats >= ?
                ORDER BY departure_time";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssi", $search_params['source'], $search_params['destination'], $search_params['date'], $search_params['passengers']);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $search_results[] = $row;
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
    <title>Search Flights - <?php echo SITE_NAME; ?></title>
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
                        <li class="nav-item active">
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

    <!-- Search Section -->
    <section class="py-4 bg-light">
        <div class="container">
            <div class="card shadow">
                <div class="card-body">
                    <h5 class="card-title mb-4">Search Flights</h5>
                    <form method="GET" action="search.php">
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
                                            $selected = ($search_params['source'] == $city_name) ? 'selected' : '';
                                            echo "<option value='$city_name' $selected>$city_name</option>";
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
                                            $selected = ($search_params['destination'] == $city_name) ? 'selected' : '';
                                            echo "<option value='$city_name' $selected>$city_name</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="date">Date</label>
                                    <input type="date" class="form-control" id="date" name="date" required 
                                           value="<?php echo $search_params['date']; ?>">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="passengers">Passengers</label>
                                    <select class="form-control" id="passengers" name="passengers">
                                        <?php for ($i = 1; $i <= 9; $i++): ?>
                                            <option value="<?php echo $i; ?>" <?php echo ($search_params['passengers'] == $i) ? 'selected' : ''; ?>>
                                                <?php echo $i; ?>
                                            </option>
                                        <?php endfor; ?>
                                        <option value="10" <?php echo ($search_params['passengers'] >= 10) ? 'selected' : ''; ?>>10+</option>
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

    <!-- Search Results -->
    <section class="py-5">
        <div class="container">
            <?php if ($_SERVER['REQUEST_METHOD'] == 'GET' && !empty($_GET['source'])): ?>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Search Results</h2>
                    <span class="text-muted">
                        <?php echo count($search_results); ?> flights found
                    </span>
                </div>
                
                <?php if (get_flash_message('error')): ?>
                    <div class="alert alert-danger">
                        <?php echo get_flash_message('error'); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($search_results)): ?>
                    <?php foreach ($search_results as $flight): ?>
                    <div class="card mb-3 search-result-card fade-in">
                        <div class="card-body">
                            <div class="row align-items-center">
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
                                                <small class="text-muted d-block mt-1">
                                                    <?php
                                                    $departure = new DateTime($flight['departure_time']);
                                                    $arrival = new DateTime($flight['arrival_time']);
                                                    $duration = $departure->diff($arrival);
                                                    echo $duration->format('%h hrs %i mins');
                                                    ?>
                                                </small>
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
                                        <span class="text-muted">Available Seats:</span>
                                        <span class="font-weight-bold"><?php echo $flight['available_seats']; ?>/<?php echo $flight['total_seats']; ?></span>
                                    </div>
                                    <div class="mb-3">
                                        <h4 class="text-primary mb-0"><?php echo format_currency($flight['base_price']); ?></h4>
                                        <small class="text-muted">per person</small>
                                    </div>
                                    <a href="book-flight.php?id=<?php echo $flight['id']; ?>&passengers=<?php echo $search_params['passengers']; ?>" 
                                       class="btn btn-primary">
                                        Book Now
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="alert alert-info text-center">
                        <i class="fas fa-info-circle fa-2x mb-3"></i>
                        <h4>No Flights Found</h4>
                        <p>We couldn't find any flights matching your search criteria. Please try different dates or routes.</p>
                        <a href="search.php" class="btn btn-primary mt-3">New Search</a>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <div class="text-center py-5">
                    <i class="fas fa-search fa-3x text-muted mb-3"></i>
                    <h3>Search for Flights</h3>
                    <p class="text-muted">Use the search form above to find available flights for your journey.</p>
                </div>
            <?php endif; ?>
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
                </div>
            </div>
        </div>
    </footer>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Set minimum date to today
        document.getElementById('date').min = new Date().toISOString().split('T')[0];
        
        // Auto-submit form when source changes to avoid same city selections
        document.getElementById('source').addEventListener('change', function() {
            const destination = document.getElementById('destination');
            if (destination.value === this.value) {
                destination.value = '';
            }
        });
        
        document.getElementById('destination').addEventListener('change', function() {
            const source = document.getElementById('source');
            if (source.value === this.value) {
                source.value = '';
            }
        });
    </script>
</body>
</html>
