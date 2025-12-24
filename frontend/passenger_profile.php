<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'passenger') {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];

// Fallback data (page loads even لو db error)
$user = [
    'name' => $_SESSION['name'] ?? '',
    'email' => $_SESSION['email'] ?? '',
    'telephone' => '',
    'photo_url' => '',
    'passport_url' => ''
];

$bookings = [];
$db_error = false;

$success = isset($_GET['success']) ? $_GET['success'] : '';
$error   = isset($_GET['error']) ? $_GET['error'] : '';

try {
    require_once __DIR__ . '/../backend/config/db.php';
    $database = new Database();
    $db = $database->connect();

    if ($db) {
        $q = "SELECT u.name, u.email, u.telephone
              FROM users u
              WHERE u.id = ?";
        $stmt = $db->prepare($q);
        $stmt->execute([$user_id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $user['name'] = $row['name'] ?? $user['name'];
            $user['email'] = $row['email'] ?? $user['email'];
            $user['telephone'] = $row['telephone'] ?? '';
        }

        // bookings list
        $bq = "SELECT b.id as booking_id, b.status, b.booked_at,
                      f.id as flight_id, f.flight_code, f.name as flight_name,
                      fs_first.city_from as origin,
                      fs_last.city_to as destination
               FROM bookings b
               JOIN flights f ON f.id = b.flight_id
               LEFT JOIN flight_segments fs_first ON f.id = fs_first.flight_id AND fs_first.sequence_number = 1
               LEFT JOIN flight_segments fs_last ON f.id = fs_last.flight_id AND fs_last.sequence_number = (
                    SELECT MAX(sequence_number) FROM flight_segments WHERE flight_id = f.id
               )
               WHERE b.passenger_id = ?
               ORDER BY b.booked_at DESC";
        $stmt = $db->prepare($bq);
        $stmt->execute([$user_id]);
        $bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $db_error = true;
    }
} catch (Exception $e) {
    $db_error = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Passenger Profile | Travelio</title>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #f8fafc; color: #1e293b; line-height: 1.5; }
        .container { max-width: 1100px; margin: 0 auto; padding: 0 20px; }

        .main-header { background: #006ce4; color: white; padding: 12px 0; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .main-header .container { display: flex; justify-content: space-between; align-items: center; }
        .logo-area { display: flex; align-items: center; gap: 12px; }
        .company-logo { height: 40px; width: 40px; border-radius: 6px; object-fit: cover; background: #fff; }
        .brand-name { font-weight: 700; font-size: 1.3rem; letter-spacing: -0.5px; }

        .nav-links ul { list-style: none; display: flex; gap: 20px; align-items: center; }
        .nav-links a { color: rgba(255,255,255,0.9); text-decoration: none; font-size: 0.9rem; font-weight: 500; }
        .nav-links a:hover { color: #fff; text-decoration: underline; }

        .page-header { padding: 40px 0 20px 0; }
        .page-header h1 { font-size: 1.8rem; color: #0f172a; margin-bottom: 5px; }
        .page-header p { color: #64748b; font-size: 1rem; }

        .alert { padding: 14px 16px; border-radius: 10px; margin-bottom: 16px; font-weight: 600; display:none; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .alert-warn { background: #fff3cd; color: #856404; border: 1px solid #ffc107; display:block; }

        .grid { display: grid; grid-template-columns: 380px 1fr; gap: 20px; align-items: start; }
        @media (max-width: 980px) { .grid { grid-template-columns: 1fr; } }

        .content-card { background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .card-header { padding: 20px 22px; border-bottom: 1px solid #f1f5f9; }
        .card-header h2 { font-size: 1.15rem; font-weight: 700; }
        .card-body { padding: 22px; }

        .profile-top { display: flex; gap: 14px; align-items: center; margin-bottom: 14px; }
        .avatar { width: 70px; height: 70px; border-radius: 50%; background: #eff6ff; border: 2px solid #cfe3ff; overflow: hidden; display:flex; align-items:center; justify-content:center; color:#006ce4; font-weight:800; font-size:1.5rem; position: relative; }
        .avatar img { width:100%; height:100%; object-fit:cover; display:none; }
        .meta .name { font-weight:800; font-size:1.05rem; }
        .meta .email { color:#64748b; font-size:0.9rem; }

        .form-group { display:flex; flex-direction:column; gap:8px; margin-top:12px; }
        label { font-weight:700; font-size:0.9rem; color:#334155; }
        input { padding: 12px 14px; border: 1px solid #e2e8f0; border-radius: 10px; outline: none; font-size: 0.95rem; }
        input:focus { border-color: #006ce4; box-shadow: 0 0 0 3px rgba(0,108,228,0.12); }
        input[readonly] { background:#f8fafc; color:#64748b; }

        .btn-save { width:100%; background:#006ce4; color:#fff; border:none; padding:12px 16px; border-radius:10px; font-weight:800; cursor:pointer; margin-top:14px; }
        .btn-save:hover { background:#0056b3; }
        .btn-save:disabled { opacity:0.65; cursor:not-allowed; }

        .pill { background:#f1f5f9; border:1px solid #e2e8f0; padding:10px 12px; border-radius:10px; font-size:0.9rem; margin-top:12px; }
        .pill a { color:#006ce4; font-weight:800; text-decoration:none; }
        .pill a:hover { text-decoration:underline; }

        .table-container { width:100%; overflow-x:auto; }
        table { width:100%; border-collapse:collapse; }
        th { background:#f8fafc; text-align:left; padding:14px; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.05em; color:#64748b; border-bottom:2px solid #f1f5f9; }
        td { padding:14px; border-bottom:1px solid #f1f5f9; font-size:0.95rem; vertical-align:middle; }
        tr.clickable { cursor:pointer; }
        tr.clickable:hover { background:#f1f5f9; }

        .badge { padding:4px 12px; border-radius:50px; font-size:0.75rem; font-weight:800; display:inline-block; }
        
        .b-pending { background: #fef3c7; color: #92400e; }    /* Yellow - Needs Cash Payment */
    .b-registered { background: #dbeafe; color: #1d4ed8; } /* Blue - Paid/Confirmed */
    .b-completed { background: #dcfce7; color: #166534; }  /* Green - Flight Finished */
        
        .btn-cancel { background: #ef4444; color: white; border: none; padding: 8px 16px; border-radius: 8px; font-size: 0.85rem; font-weight: 600; cursor: pointer; transition: background 0.3s; }
        .btn-cancel:hover { background: #dc2626; }
        .btn-cancel:disabled { opacity: 0.5; cursor: not-allowed; }
        
    </style>
</head>
<body>

<div class="main-header">
    <div class="container">
        <div class="logo-area">
            <img src="uploads/logo.jpeg" alt="Logo" class="company-logo">
            <span class="brand-name">Travelio</span>
        </div>
        <div class="nav-links">
            <ul>
                <li><a href="index.php">Home</a></li>
                <li><a href="search.php">Search Flights</a></li>
                <li><a href="messages.php">Messages</a></li>
                <li><a href="../backend/auth/logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="container">
    <div class="page-header">
        <h1>Passenger Profile</h1>
        <p>Update your info and view your bookings.</p>
    </div>

    <!-- Dynamic alerts -->
    <div id="alertSuccess" class="alert alert-success"></div>
    <div id="alertError" class="alert alert-error"></div>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success" style="display:block;"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="alert alert-error" style="display:block;"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    <?php if ($db_error): ?>
        <div class="alert alert-warn">
            <strong>⚠️ Database Connection Error</strong><br>
            <small>Bookings may still load, but profile data will be refreshed using the profile API.</small>
        </div>
    <?php endif; ?>

    <div class="grid">
        <div class="content-card">
            <div class="card-header">
                <h2>My Details</h2>
            </div>
            <div class="card-body">
                <div class="profile-top">
                    <div class="avatar">
                        <img id="profile-photo" src="" alt="Photo">
                        <span id="avatar-letter"><?php echo strtoupper(substr($user['name'], 0, 1)); ?></span>
                    </div>
                    <div class="meta">
                        <div class="name" id="meta-name"><?php echo htmlspecialchars($user['name']); ?></div>
                        <div class="email" id="meta-email"><?php echo htmlspecialchars($user['email']); ?></div>
                    </div>
                </div>

                <!-- IMPORTANT: submit via AJAX (backend returns JSON) -->
                <form id="profileForm" action="../backend/profile/passenger.php" method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label>Telephone</label>
                        <input type="text" id="telephone" name="telephone" value="<?php echo htmlspecialchars($user['telephone']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label>Update Photo (jpg/png/webp)</label>
                        <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp,image/*">
                    </div>

                    <div class="pill">
                        Current Photo:
                        <span id="current-photo">
                            <?php if (!empty($user['photo_url'])): ?>
                                <a id="photo-link" href="<?php echo htmlspecialchars($user['photo_url']); ?>" target="_blank">View</a>
                            <?php else: ?>
                                <strong id="photo-none">None</strong>
                            <?php endif; ?>
                        </span>
                    </div>

                    <!-- انت لسه مش طالب passport من backend، بس سيبناه زي ما هو -->
                    <div class="form-group">
                        <label>Update Passport (pdf/jpg/png)</label>
                        <input type="file" name="passport" accept=".pdf,.jpg,.jpeg,.png">
                    </div>

                    <div class="pill">
                        Passport File:
                        <?php if (!empty($user['passport_url'])): ?>
                            <a href="<?php echo htmlspecialchars($user['passport_url']); ?>" target="_blank">View</a>
                        <?php else: ?>
                            <strong>None</strong>
                        <?php endif; ?>
                    </div>

                    <button type="submit" id="btnSave" class="btn-save">Save Changes</button>
                </form>
            </div>
        </div>

        <div class="content-card">
            <div class="card-header">
                <h2>My Bookings</h2>
            </div>
            <div class="card-body">
                <div class="table-container">
                    <table>
                        <thead>
                        <tr>
                            <th>Flight</th>
                            <th>Route</th>
                            <th>Status</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (count($bookings) === 0): ?>
                            <tr><td colspan="4" style="text-align:center; color:#64748b;">No bookings yet.</td></tr>
                        <?php else: ?>
                           <?php foreach ($bookings as $b): ?>
                        <?php
                        $status = $b['status'] ?? 'pending'; // Default to pending
                        
                        // Map ENUM to CSS classes
                        $badge = 'b-pending';
                        if ($status === 'registered') $badge = 'b-registered';
                        if ($status === 'completed') $badge = 'b-completed';

                        $route = htmlspecialchars(($b['origin'] ?? 'TBA') . " → " . ($b['destination'] ?? 'TBA'));
                        $date = isset($b['booked_at']) ? date('M d, Y', strtotime($b['booked_at'])) : 'N/A';
                        ?>
                        <tr>
                            <td class="clickable" onclick="window.location.href='flight_info.php?id=<?php echo (int)$b['flight_id']; ?>'" style="cursor:pointer;">
                                <strong><?php echo htmlspecialchars($b['flight_code'] ?? ''); ?></strong><br>
                                <small style="color:#64748b;"><?php echo htmlspecialchars($b['flight_name'] ?? ''); ?></small>
                            </td>
                            <td class="clickable" onclick="window.location.href='flight_info.php?id=<?php echo (int)$b['flight_id']; ?>'" style="cursor:pointer;"><?php echo $route; ?></td>
                            <td class="clickable" onclick="window.location.href='flight_info.php?id=<?php echo (int)$b['flight_id']; ?>'" style="cursor:pointer;">
                                <span class="badge <?php echo $badge; ?>">
                                    <?php echo ucfirst($status); ?>
                                </span>
                            </td>
                            <td class="clickable" onclick="window.location.href='flight_info.php?id=<?php echo (int)$b['flight_id']; ?>'" style="cursor:pointer;"><?php echo htmlspecialchars($date); ?></td>
                            <td>
                                <?php if ($status !== 'completed'): ?>
                                    <button class="btn-cancel" data-booking-id="<?php echo $b['booking_id']; ?>" data-status="<?php echo $status; ?>">
                                        <?php echo $status === 'registered' ? 'Cancel & Refund' : 'Cancel'; ?>
                                    </button>
                                <?php else: ?>
                                    <span style="color:#64748b;font-size:0.85rem;">Completed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div style="margin-top:10px; color:#64748b; font-size:0.9rem;">
                    Tip: click on any booking to open flight details.
                </div>
            </div>
        </div>
    </div>

</div>

<script>
$(document).ready(function () {

    function showSuccess(msg){
        $("#alertError").hide().text("");
        $("#alertSuccess").text(msg || "Updated successfully ✅").show();
        setTimeout(function(){ $("#alertSuccess").fadeOut(); }, 2500);
    }

    function showError(msg){
        $("#alertSuccess").hide().text("");
        $("#alertError").text(msg || "Update failed").show();
    }

    function setAvatar(photoUrl, name){
        const letter = (name && name.length > 0) ? name.substring(0,1).toUpperCase() : "U";
        $("#avatar-letter").text(letter);

        if (photoUrl && photoUrl.length > 0) {
            // cache bust
            $("#profile-photo").attr("src", photoUrl + "?t=" + Date.now()).show();
            $("#avatar-letter").hide();

            // update current photo link
            $("#current-photo").html('<a id="photo-link" href="'+ photoUrl +'" target="_blank">View</a>');
        } else {
            $("#profile-photo").attr("src","").hide();
            $("#avatar-letter").show();
            $("#current-photo").html('<strong id="photo-none">None</strong>');
        }
    }

    // Cancel booking handler
    $(document).on('click', '.btn-cancel', function(e) {
        e.stopPropagation();
        const bookingId = $(this).data('booking-id');
        const status = $(this).data('status');
        const isRegistered = status === 'registered';
        
        const confirmMsg = isRegistered 
            ? 'Cancel this booking? You will receive a full refund to your account balance.' 
            : 'Cancel this pending booking? No payment has been made yet.';
        
        if (!confirm(confirmMsg)) return;
        
        const btn = $(this);
        btn.prop('disabled', true).text('Canceling...');
        
        $.ajax({
            url: '../backend/bookings/cancel_booking.php',
            type: 'POST',
            data: { booking_id: bookingId },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    showSuccess(response.message || 'Booking cancelled successfully');
                    setTimeout(function() {
                        window.location.reload();
                    }, 1500);
                } else {
                    showError(response.message || 'Failed to cancel booking');
                    btn.prop('disabled', false).text(isRegistered ? 'Cancel & Refund' : 'Cancel');
                }
            },
            error: function() {
                showError('Connection error. Please try again.');
                btn.prop('disabled', false).text(isRegistered ? 'Cancel & Refund' : 'Cancel');
            }
        });
    });

    // 1) Load profile data from backend/profile/passenger.php (GET JSON)
    $.ajax({
        url: "../backend/profile/passenger.php",
        type: "GET",
        dataType: "json",
        success: function(res){
            if(res && res.status === "success" && res.data){
                $("#name").val(res.data.name || "");
                $("#telephone").val(res.data.telephone || "");
                $("#meta-name").text(res.data.name || "");
                $("#meta-email").text(res.data.email || $("#meta-email").text());

                setAvatar(res.data.photo_url || "", res.data.name || "");
            } else if (res && res.message) {
                // لو Unauthorized غالبًا
                if (res.message.toLowerCase().includes("unauthorized")) {
                    window.location.href = "login.php";
                }
            }
        }
    });

    // 2) Preview photo immediately on select
    $("#photo").on("change", function(){
        if(this.files && this.files[0]){
            const previewUrl = URL.createObjectURL(this.files[0]);
            $("#profile-photo").attr("src", previewUrl).show();
            $("#avatar-letter").hide();
        }
    });

    // 3) Submit update via AJAX (POST multipart)
    $("#profileForm").on("submit", function(e){
        e.preventDefault();

        $("#btnSave").prop("disabled", true).text("Saving...");

        const fd = new FormData(this);

        $.ajax({
            url: "../backend/profile/passenger.php",
            type: "POST",
            data: fd,
            processData: false,
            contentType: false,
            dataType: "json",
            success: function(res){
                if(res && res.status === "success" && res.data){
                    // update UI with returned data
                    $("#name").val(res.data.name || "");
                    $("#telephone").val(res.data.telephone || "");

                    $("#meta-name").text(res.data.name || "");
                    // email ثابت غالبًا
                    $("#meta-email").text(res.data.email || $("#meta-email").text());

                    setAvatar(res.data.photo_url || "", res.data.name || "");
                    showSuccess(res.message || "Profile updated ✅");
                } else {
                    showError((res && res.message) ? res.message : "Update failed");
                }
            },
            error: function(){
                showError("Request failed");
            },
            complete: function(){
                $("#btnSave").prop("disabled", false).text("Save Changes");
            }
        });
    });

});
</script>

</body>
</html>