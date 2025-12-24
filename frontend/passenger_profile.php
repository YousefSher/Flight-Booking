<?php
// frontend/passenger_profile.php
session_start();

// Check authentication
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'passenger') {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Travelio</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f8fafc; color: #1e293b; line-height: 1.5; }
        .container { max-width: 1050px; margin: 0 auto; padding: 0 20px; }

        .main-header { background: #006ce4; color: white; padding: 12px 0; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .main-header .container { display: flex; justify-content: space-between; align-items: center; }
        .logo-area { display: flex; align-items: center; gap: 12px; }
        .brand-name { font-weight: 700; font-size: 1.3rem; letter-spacing: -0.5px; }
        
        .nav-links ul { list-style: none; display: flex; gap: 20px; }
        .nav-links a { color: rgba(255,255,255,0.9); text-decoration: none; font-size: 0.9rem; font-weight: 500; }
        .nav-links a:hover { color: #fff; text-decoration: underline; }

        .dashboard-header { padding: 40px 0 20px 0; }
        .dashboard-header h1 { font-size: 1.8rem; color: #0f172a; margin-bottom: 5px; }
        .dashboard-header p { color: #64748b; font-size: 1rem; }

        .content-grid { display: grid; grid-template-columns: 1fr 2fr; gap: 20px; margin-top: 20px; }
        
        .content-card { background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1); }
        .card-header { padding: 24px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #f1f5f9; }
        .card-header h2 { font-size: 1.25rem; font-weight: 600; }
        .card-body { padding: 24px; }

        .profile-photo-section { text-align: center; padding: 30px 20px; }
        .profile-photo { width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid #e2e8f0; margin-bottom: 15px; }
        .profile-name { font-size: 1.2rem; font-weight: 600; color: #0f172a; margin-bottom: 5px; }
        .profile-email { color: #64748b; font-size: 0.9rem; }

        .balance-card { background: linear-gradient(135deg, #006ce4 0%, #0056b3 100%); color: white; padding: 20px; border-radius: 10px; margin: 20px; }
        .balance-label { font-size: 0.85rem; opacity: 0.9; margin-bottom: 5px; }
        .balance-amount { font-size: 2rem; font-weight: 700; margin-bottom: 10px; }
        .balance-btn { background: rgba(255,255,255,0.2); color: white; border: 1px solid rgba(255,255,255,0.3); padding: 8px 16px; border-radius: 6px; cursor: pointer; font-size: 0.85rem; font-weight: 600; transition: all 0.2s; }
        .balance-btn:hover { background: rgba(255,255,255,0.3); }

        .info-section { margin-top: 20px; }
        .info-row { display: flex; justify-content: space-between; padding: 15px 20px; border-bottom: 1px solid #f1f5f9; }
        .info-row:last-child { border-bottom: none; }
        .info-label { color: #64748b; font-size: 0.9rem; font-weight: 500; }
        .info-value { color: #0f172a; font-weight: 600; }

        .document-preview { display: inline-block; margin-top: 8px; }
        .document-preview img { max-width: 80px; max-height: 80px; border-radius: 4px; border: 2px solid #e2e8f0; cursor: pointer; transition: transform 0.2s; }
        .document-preview img:hover { transform: scale(1.05); }
        .document-preview a { color: #006ce4; text-decoration: none; font-size: 0.85rem; }
        .document-preview a:hover { text-decoration: underline; }

        .btn-edit { background: #006ce4; color: #fff; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-size: 0.85rem; font-weight: 600; transition: background 0.2s; border: none; cursor: pointer; width: 100%; }
        .btn-edit:hover { background: #0056b3; }

        .table-container { width: 100%; overflow-x: auto; }
        .booking-table { width: 100%; border-collapse: collapse; }
        .booking-table th { background: #f8fafc; text-align: left; padding: 16px; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; border-bottom: 2px solid #f1f5f9; }
        .booking-table td { padding: 16px; border-bottom: 1px solid #f1f5f9; font-size: 0.9rem; vertical-align: middle; }

        .badge { padding: 4px 12px; border-radius: 50px; font-size: 0.75rem; font-weight: 600; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-registered { background: #dbeafe; color: #1e40af; }
        .status-completed { background: #dcfce7; color: #166534; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }

        /* Modal Styles */
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); }
        .modal-content { background-color: #fff; margin: 5% auto; padding: 0; border-radius: 12px; width: 90%; max-width: 500px; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3); }
        .modal-header { padding: 20px 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; }
        .modal-header h3 { font-size: 1.1rem; font-weight: 600; }
        .modal-body { padding: 24px; }
        .close { color: #64748b; font-size: 28px; font-weight: bold; cursor: pointer; line-height: 20px; }
        .close:hover { color: #0f172a; }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; color: #334155; font-size: 0.9rem; }
        .form-group input, .form-group textarea { width: 100%; padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 0.95rem; transition: border 0.2s; }
        .form-group input:focus, .form-group textarea:focus { outline: none; border-color: #006ce4; }
        .form-group input[type="file"] { padding: 8px; }

        .btn-submit { background: #006ce4; color: white; padding: 12px 24px; border: none; border-radius: 8px; font-size: 0.95rem; font-weight: 600; cursor: pointer; width: 100%; transition: background 0.2s; }
        .btn-submit:hover { background: #0056b3; }

        .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 0.9rem; }
        .alert-success { background: #dcfce7; color: #166534; border: 1px solid #bbf7d0; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }

        .clickable-row { cursor: pointer; transition: background 0.15s ease; }
        .clickable-row:hover { background: #f1f5f9; }

        @media (max-width: 768px) {
            .content-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="main-header">
    <div class="container">
        <div class="logo-area">
            <span class="brand-name">Travelio</span>
        </div>
        <div class="nav-links">
            <ul>
                <li><a href="passenger_home.php">Home</a></li>
                <li><a href="search.php">Search Flights</a></li>
                <li><a href="messages.php">Messages</a></li>
                <li><a href="../backend/auth/logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="container">
    <div class="dashboard-header">
        <h1>My Profile</h1>
        <p>Manage your personal information and view your bookings</p>
    </div>

    <div class="content-grid">
        <!-- Left Column: Profile Info -->
        <div>
            <div class="content-card">
                <div class="profile-photo-section">
                    <img id="profile-photo" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='120' height='120'%3E%3Crect fill='%23e2e8f0' width='120' height='120'/%3E%3Ctext fill='%2364748b' font-family='Arial' font-size='48' x='50%25' y='50%25' text-anchor='middle' dy='.3em'%3E?%3C/text%3E%3C/svg%3E" alt="Profile Photo" class="profile-photo">
                    <div class="profile-name" id="profile-name">Loading...</div>
                    <div class="profile-email" id="profile-email">Loading...</div>
                </div>

                <div class="balance-card">
                    <div class="balance-label">Account Balance</div>
                    <div class="balance-amount" id="balance-amount">$0.00</div>
                    <button class="balance-btn" onclick="openBalanceModal()">+ Add Funds</button>
                </div>

                <div class="info-section">
                    <div class="info-row">
                        <span class="info-label">Telephone</span>
                        <span class="info-value" id="profile-tel">-</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Total Bookings</span>
                        <span class="info-value" id="total-bookings">0</span>
                    </div>
                    <div class="info-row" style="display: block;">
                        <span class="info-label">Passport Document</span>
                        <div class="document-preview" id="passport-preview">
                            <span style="color: #64748b; font-size: 0.85rem;">No document uploaded</span>
                        </div>
                    </div>
                </div>

                <div style="padding: 20px;">
                    <button class="btn-edit" onclick="openEditModal()">Edit Profile</button>
                </div>
            </div>
        </div>

        <!-- Right Column: Bookings -->
        <div>
            <div class="content-card">
                <div class="card-header">
                    <h2>My Bookings</h2>
                </div>

                <div class="table-container">
                    <table class="booking-table">
                        <thead>
                            <tr>
                                <th>Flight</th>
                                <th>Route</th>
                                <th>Departure</th>
                                <th>Fee</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody id="bookings-table-body">
                            <tr><td colspan="5" style="text-align:center;">Loading...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Edit Profile Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Edit Profile</h3>
            <span class="close" onclick="closeEditModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div id="edit-alert"></div>
            <form id="editForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="name" id="edit-name" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="edit-email" required>
                </div>
                <div class="form-group">
                    <label>Telephone</label>
                    <input type="tel" name="tel" id="edit-tel" required>
                </div>
                <div class="form-group">
                    <label>Profile Photo</label>
                    <input type="file" name="photo" accept="image/*">
                    <small style="color: #64748b;">Leave empty to keep current photo</small>
                </div>
                <div class="form-group">
                    <label>Passport Document</label>
                    <input type="file" name="passport" accept="image/*,.pdf">
                    <small style="color: #64748b;">Leave empty to keep current document</small>
                </div>
                <button type="submit" class="btn-submit">Update Profile</button>
            </form>
        </div>
    </div>
</div>

<!-- Add Balance Modal -->
<div id="balanceModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add Funds to Account</h3>
            <span class="close" onclick="closeBalanceModal()">&times;</span>
        </div>
        <div class="modal-body">
            <div id="balance-alert"></div>
            <form id="balanceForm">
                <div class="form-group">
                    <label>Amount ($)</label>
                    <input type="number" name="amount" min="1" step="0.01" required>
                </div>
                <button type="submit" class="btn-submit">Add Funds</button>
            </form>
        </div>
    </div>
</div>

<script>
let profileData = null;

$(document).ready(function() {
    loadProfileData();
});

function loadProfileData() {
    $.ajax({
        url: '../backend/profile/get_profile.php',
        type: 'GET',
        dataType: 'json',
        success: function(response) {
            console.log('Profile data received:', response);
            
            if (response.success) {
                profileData = response.passenger;
                const bookings = response.bookings;

                // Update profile info
                $('#profile-name').text(profileData.name);
                $('#profile-email').text(profileData.email);
                $('#profile-tel').text(profileData.telephone);
                
                // Update profile photo (without ..)
                if (profileData.photo_url) {
                    $('#profile-photo').attr('src', profileData.photo_url);
                }

                // Update passport preview (without ..)
                if (profileData.passport_url) {
                    const passportExt = profileData.passport_url.split('.').pop().toLowerCase();
                    if (passportExt === 'pdf') {
                        $('#passport-preview').html(
                            '<a href="' + profileData.passport_url + '" target="_blank">📄 View PDF Document</a>'
                        );
                    } else {
                        $('#passport-preview').html(
                            '<img src="' + profileData.passport_url + '" alt="Passport" onclick="window.open(\'' + profileData.passport_url + '\', \'_blank\')">'
                        );
                    }
                }

                // Update balance
                const balance = parseFloat(profileData.balance || 0).toFixed(2);
                $('#balance-amount').text('$' + balance);

                // Update bookings count
                $('#total-bookings').text(bookings.length);

                // Populate bookings table
                let bookingsHtml = '';
                if (bookings.length === 0) {
                    bookingsHtml = '<tr><td colspan="5" style="text-align:center;">No bookings found</td></tr>';
                } else {
                    $.each(bookings, function(i, booking) {
                        const statusClass = 'status-' + booking.status;
                        const statusLabel = booking.status.charAt(0).toUpperCase() + booking.status.slice(1);
                        const fee = parseFloat(booking.fee_per_passenger).toFixed(2);
                        const departureDate = booking.departure_time ? new Date(booking.departure_time).toLocaleDateString() : 'N/A';

                        bookingsHtml += `
                            <tr class="clickable-row" data-id="${booking.flight_id}">
                                <td><strong>${booking.flight_name}</strong><br><small style="color: #64748b;">${booking.flight_code}</small></td>
                                <td>${booking.route || 'N/A'}</td>
                                <td>${departureDate}</td>
                                <td>$${fee}</td>
                                <td><span class="badge ${statusClass}">${statusLabel}</span></td>
                            </tr>`;
                    });
                }
                $('#bookings-table-body').html(bookingsHtml);
            } else {
                console.error('Error loading profile:', response.message);
                $('#profile-name').text('Error loading profile');
                $('#bookings-table-body').html('<tr><td colspan="5" style="text-align:center; color: #991b1b;">Error: ' + response.message + '</td></tr>');
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', status, error);
            console.error('Response:', xhr.responseText);
            alert('Failed to load profile data. Check console for details.');
            $('#bookings-table-body').html('<tr><td colspan="5" style="text-align:center; color: #991b1b;">Failed to load data</td></tr>');
        }
    });
}

function openEditModal() {
    if (profileData) {
        $('#edit-name').val(profileData.name);
        $('#edit-email').val(profileData.email);
        $('#edit-tel').val(profileData.telephone);
        $('#edit-alert').html('');
        $('#editModal').show();
    }
}

function closeEditModal() {
    $('#editModal').hide();
}

function openBalanceModal() {
    $('#balance-alert').html('');
    $('#balanceForm')[0].reset();
    $('#balanceModal').show();
}

function closeBalanceModal() {
    $('#balanceModal').hide();
}

$('#editForm').on('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    $.ajax({
        url: '../backend/profile/update_profile.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function(response) {
            console.log('Update response:', response);
            if (response.success) {
                $('#edit-alert').html('<div class="alert alert-success">' + response.message + '</div>');
                setTimeout(function() {
                    closeEditModal();
                    loadProfileData();
                }, 1500);
            } else {
                $('#edit-alert').html('<div class="alert alert-error">' + response.message + '</div>');
            }
        },
        error: function(xhr, status, error) {
            console.error('Update error:', status, error);
            console.error('Response:', xhr.responseText);
            $('#edit-alert').html('<div class="alert alert-error">Update failed. Check console for details.</div>');
        }
    });
});

$('#balanceForm').on('submit', function(e) {
    e.preventDefault();
    
    $.ajax({
        url: '../backend/profile/update_balance.php',
        type: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function(response) {
            console.log('Balance response:', response);
            if (response.success) {
                $('#balance-alert').html('<div class="alert alert-success">' + response.message + '</div>');
                $('#balance-amount').text('$' + parseFloat(response.new_balance).toFixed(2));
                setTimeout(function() {
                    closeBalanceModal();
                }, 1500);
            } else {
                $('#balance-alert').html('<div class="alert alert-error">' + response.message + '</div>');
            }
        },
        error: function(xhr, status, error) {
            console.error('Balance error:', status, error);
            console.error('Response:', xhr.responseText);
            $('#balance-alert').html('<div class="alert alert-error">Transaction failed. Check console for details.</div>');
        }
    });
});

$(document).on('click', '.clickable-row', function() {
    const id = $(this).data('id');
    window.location.href = `flight_info.php?id=${id}`;
});

// Close modals when clicking outside
window.onclick = function(event) {
    if (event.target.className === 'modal') {
        event.target.style.display = 'none';
    }
}
</script>

</body>
</html>