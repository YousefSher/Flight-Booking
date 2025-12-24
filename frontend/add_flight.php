<?php
require_once __DIR__ . '/../backend/middleware/auth_check.php';
checkCompanyAuth();

if(session_id() == ''){ session_start();}
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'company') {
    header("Location: login.php");
    exit;
}

$success = isset($_GET['success']) ? $_GET['success'] : '';
$error   = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Flight | Travelio</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8fafc; color: #1e293b; line-height: 1.5; }
        .container { max-width: 1050px; margin: 0 auto; padding: 0 20px; }

        .main-header { background: #006ce4; color: white; padding: 12px 0; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .main-header .container { display: flex; justify-content: space-between; align-items: center; }
        .logo-area { display: flex; align-items: center; gap: 12px; }
        .company-logo { height: 40px; width: 40px; border-radius: 6px; object-fit: cover; background: #fff; }
        .brand-name { font-weight: 700; font-size: 1.3rem; letter-spacing: -0.5px; }

        .nav-links ul { list-style: none; display: flex; gap: 20px; }
        .nav-links a { color: rgba(255,255,255,0.9); text-decoration: none; font-size: 0.9rem; font-weight: 500; }
        .nav-links a:hover { color: #fff; text-decoration: underline; }

        .dashboard-header { padding: 40px 0 20px 0; }
        .dashboard-header h1 { font-size: 1.8rem; color: #0f172a; margin-bottom: 5px; }
        .dashboard-header p { color: #64748b; font-size: 1rem; }

        .content-card { background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; margin-top: 20px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .card-header { padding: 24px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; }
        .card-header h2 { font-size: 1.25rem; font-weight: 600; }

        .btn-add { background: #006ce4; color: #fff; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-size: 0.85rem; font-weight: 600; transition: background 0.2s; border: none; cursor: pointer; }
        .btn-add:hover { background: #0056b3; }

        .btn-light { background: rgba(0,108,228,0.12); color: #006ce4; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-size: 0.85rem; font-weight: 700; }
        .btn-light:hover { background: rgba(0,108,228,0.18); }

        .card-body { padding: 24px; }

        .alert { padding: 14px 16px; border-radius: 10px; margin-bottom: 16px; font-weight: 600; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 18px; }
        .form-group { display: flex; flex-direction: column; gap: 8px; }
        label { font-size: 0.9rem; font-weight: 700; color: #334155; }
        input { padding: 12px 14px; border: 1px solid #e2e8f0; border-radius: 10px; outline: none; font-size: 0.95rem; }
        input:focus { border-color: #006ce4; box-shadow: 0 0 0 3px rgba(0,108,228,0.12); }

        .segments-box { border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; }
        .segments-header { background: #f8fafc; padding: 16px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; }
        .segments-header .hint { color: #64748b; font-size: 0.95rem; }

        .seg-row { display: grid; grid-template-columns: 1fr 1fr 1fr 1fr auto; gap: 12px; padding: 16px; border-bottom: 1px solid #f1f5f9; align-items: end; }
        .seg-row:last-child { border-bottom: none; }

        .mini-label { font-size: 0.75rem; font-weight: 800; color: #64748b; margin-bottom: 6px; display: block; }

        .btn-remove { background: #fee2e2; color: #b91c1c; border: none; padding: 10px 12px; border-radius: 10px; cursor: pointer; font-weight: 800; }
        .btn-remove:hover { background: #fecaca; }

        .actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 18px; }

        @media (max-width: 900px) {
            .form-grid { grid-template-columns: 1fr; }
            .seg-row { grid-template-columns: 1fr; }
            .actions { flex-direction: column; }
            .actions a, .actions button { width: 100%; text-align: center; }
        }
    </style>
</head>
<body>

<div class="main-header">
    <div class="container">
        <div class="logo-area">
            <img src="uploads/logo.jpeg" alt="Travelio Logo" class="company-logo">
            <span class="brand-name">Travelio Business</span>
        </div>
        <div class="nav-links">
            <ul>
                <li><a href="company_home.php">Dashboard</a></li>
                <li><a href="messages.php">Messages</a></li>
                <li><a href="company_profile.php">Profile</a></li>
                <li><a href="backend/auth/logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="container">
    <div class="dashboard-header">
        <h1>Add New Flight</h1>
        <p>Create a flight and set its journey segments.</p>
    </div>

    <div class="content-card">
        <div class="card-header">
            <h2>Flight Setup</h2>
            <a href="company_home.php" class="btn-light">← Back</a>
        </div>

        <div class="card-body">
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form action="../backend/flights/create_flight.php" method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Flight Name</label>
                        <input type="text" name="name" placeholder="e.g., Cairo to Paris Express" required>
                    </div>
                    <div class="form-group">
                        <label>Flight Code</label>
                        <input type="text" name="flight_code" placeholder="e.g., TR-0001" required>
                    </div>
                    <div class="form-group">
                        <label>Fee per Passenger</label>
                        <input type="number" step="0.01" min="0" name="fee_per_passenger" placeholder="e.g., 299.99" required>
                    </div>
                    <div class="form-group">
                        <label>Max Passengers</label>
                        <input type="number" min="1" name="max_passengers" placeholder="e.g., 150" required>
                    </div>
                </div>

                <div class="segments-box">
                    <div class="segments-header">
                        <div class="hint">Segments (Direct flight = 1 segment)</div>
                        <button type="button" id="add-seg" class="btn-add">+ Add Segment</button>
                    </div>

                    <div id="segments-body">
                        <div class="seg-row">
                            <div>
                                <span class="mini-label">From</span>
                                <input type="text" name="city_from[]" placeholder="Departure City" required>
                            </div>
                            <div>
                                <span class="mini-label">To</span>
                                <input type="text" name="city_to[]" placeholder="Arrival City" required>
                            </div>
                            <div>
                                <span class="mini-label">Departure</span>
                                <input type="datetime-local" name="start_datetime[]" required>
                            </div>
                            <div>
                                <span class="mini-label">Arrival</span>
                                <input type="datetime-local" name="end_datetime[]" required>
                            </div>
                            <div></div>
                        </div>
                    </div>
                </div>

                <div class="actions">
                    <a href="company_home.php" class="btn-light">Cancel</a>
                    <button type="submit" class="btn-add">Create Flight</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(document).ready(function () {
    $('#add-seg').on('click', function () {
        const row = `
            <div class="seg-row">
                <div>
                    <span class="mini-label">From</span>
                    <input type="text" name="city_from[]" placeholder="Departure City" required>
                </div>
                <div>
                    <span class="mini-label">To</span>
                    <input type="text" name="city_to[]" placeholder="Arrival City" required>
                </div>
                <div>
                    <span class="mini-label">Departure</span>
                    <input type="datetime-local" name="start_datetime[]" required>
                </div>
                <div>
                    <span class="mini-label">Arrival</span>
                    <input type="datetime-local" name="end_datetime[]" required>
                </div>
                <div>
                    <button type="button" class="btn-remove remove-seg">Remove</button>
                </div>
            </div>
        `;
        $('#segments-body').append(row);
    });

    $(document).on('click', '.remove-seg', function () {
        $(this).closest('.seg-row').remove();
    });
});
</script>

</body>
</html>
