<?php
require_once __DIR__ . '/../backend/middleware/auth_check.php';
checkCompanyAuth();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Profile | Travelio</title>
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

        .btn-edit { background: #006ce4; color: #fff; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-size: 0.85rem; font-weight: 600; transition: background 0.2s; border: none; cursor: pointer; }
        .btn-edit:hover { background: #0056b3; }

        .btn-cancel { background: #64748b; color: #fff; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-size: 0.85rem; font-weight: 600; transition: background 0.2s; border: none; cursor: pointer; margin-right: 10px; }
        .btn-cancel:hover { background: #475569; }

        .card-body { padding: 24px; }

        .profile-section { display: flex; gap: 40px; margin-bottom: 30px; }
        .profile-image-section { flex-shrink: 0; }
        .profile-image { width: 150px; height: 150px; border-radius: 12px; object-fit: cover; background: #f1f5f9; border: 2px solid #e2e8f0; }
        .profile-info-section { flex: 1; }

        .account-balance { background: linear-gradient(135deg, #006ce4 0%, #0056b3 100%); color: white; padding: 20px; border-radius: 12px; margin-bottom: 20px; box-shadow: 0 4px 6px rgba(0,108,228,0.2); }
        .balance-label { font-size: 0.85rem; opacity: 0.9; margin-bottom: 4px; }
        .balance-amount { font-size: 2rem; font-weight: 700; }

        .info-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 30px; }
        .info-item { }
        .info-label { font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; margin-bottom: 4px; font-weight: 600; }
        .info-value { font-size: 1rem; color: #0f172a; }

        .bio-section { margin-bottom: 30px; }
        .bio-section .info-label { margin-bottom: 8px; }
        .bio-text { font-size: 0.95rem; color: #334155; line-height: 1.6; }

        .flights-section h3 { font-size: 1.1rem; font-weight: 600; margin-bottom: 15px; color: #0f172a; }
        .flights-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 15px; }
        .flight-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; transition: all 0.2s; }
        .flight-card:hover { border-color: #006ce4; box-shadow: 0 2px 4px rgba(0,108,228,0.1); }
        .flight-name { font-weight: 600; font-size: 1rem; color: #0f172a; margin-bottom: 8px; }
        .flight-info { font-size: 0.85rem; color: #64748b; margin-bottom: 4px; }
        .flight-status { display: inline-block; padding: 4px 12px; border-radius: 50px; font-size: 0.75rem; font-weight: 600; margin-top: 8px; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-completed { background: #dcfce7; color: #166534; }

        .no-flights { text-align: center; padding: 40px; color: #64748b; }

        /* Edit Mode Styles */
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; font-size: 0.85rem; font-weight: 600; color: #334155; margin-bottom: 6px; }
        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="tel"],
        .form-group textarea { width: 100%; padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 0.95rem; font-family: inherit; transition: border-color 0.2s; }
        .form-group input:focus,
        .form-group textarea:focus { outline: none; border-color: #006ce4; }
        .form-group textarea { resize: vertical; min-height: 100px; }
        .form-group input[type="file"] { padding: 8px; }
        .form-group.full-width { grid-column: 1 / -1; }

        .form-actions { display: flex; gap: 10px; margin-top: 30px; }

        .hidden { display: none; }
        
        .help-text { font-size: 0.8rem; color: #64748b; margin-top: 4px; }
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
                <li><a href="company_home.php">Home</a></li>
                <li><a href="messages.php">Messages</a></li> 
                <li><a href="company_profile.php">Profile</a></li> 
                <li><a href="../backend/auth/logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="container">
    <div class="dashboard-header">
        <h1>Company Profile</h1>
        <p>Manage your business information and settings.</p>
    </div>

    <div class="content-card">
        <div class="card-header">
            <h2>Profile Information</h2>
            <button class="btn-edit" id="edit-btn">Edit Profile</button>
        </div>

        <div class="card-body">
            <!-- View Mode -->
            <div id="view-mode">
                <div class="profile-section">
                    <div class="profile-image-section">
                        <img id="view-logo" src="" alt="Company Logo" class="profile-image">
                    </div>
                    <div class="profile-info-section">
                        <div class="account-balance">
                            <div class="balance-label">Account Balance</div>
                            <div class="balance-amount" id="view-balance">$0.00</div>
                        </div>
                        
                        <div class="info-grid">
                            <div class="info-item">
                                <div class="info-label">Company Name</div>
                                <div class="info-value" id="view-name"></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Username</div>
                                <div class="info-value" id="view-username"></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Email</div>
                                <div class="info-value" id="view-email"></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Telephone</div>
                                <div class="info-value" id="view-telephone"></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Address</div>
                                <div class="info-value" id="view-address"></div>
                            </div>
                            <div class="info-item">
                                <div class="info-label">Location</div>
                                <div class="info-value" id="view-location"></div>
                            </div>
                        </div>
                        <div class="bio-section">
                            <div class="info-label">About Company</div>
                            <div class="bio-text" id="view-bio"></div>
                        </div>
                    </div>
                </div>

                <div class="flights-section">
                    <h3>Company Flights</h3>
                    <div class="flights-grid" id="flights-container"></div>
                </div>
            </div>

            <!-- Edit Mode -->
            <div id="edit-mode" class="hidden">
                <form id="profile-form" enctype="multipart/form-data">
                    <div class="profile-section">
                        <div class="profile-image-section">
                            <img id="edit-logo-preview" src="" alt="Company Logo" class="profile-image">
                            <div class="form-group" style="margin-top: 15px;">
                                <label for="logo">Change Logo</label>
                                <input type="file" id="logo" name="logo" accept="image/*">
                                <div class="help-text">JPG, PNG or GIF (max 5MB)</div>
                            </div>
                        </div>
                        <div class="profile-info-section">
                            <div class="info-grid">
                                <div class="form-group">
                                    <label for="name">Company Name *</label>
                                    <input type="text" id="name" name="name" required>
                                </div>
                                <div class="form-group">
                                    <label for="username">Username *</label>
                                    <input type="text" id="username" name="username" required>
                                </div>
                                <div class="form-group">
                                    <label for="email">Email *</label>
                                    <input type="email" id="email" name="email" required>
                                </div>
                                <div class="form-group">
                                    <label for="telephone">Telephone</label>
                                    <input type="tel" id="telephone" name="telephone">
                                </div>
                                <div class="form-group full-width">
                                    <label for="address">Address</label>
                                    <input type="text" id="address" name="address">
                                </div>
                                <div class="form-group">
                                    <label for="latitude">Latitude</label>
                                    <input type="text" id="latitude" name="latitude" placeholder="e.g., 29.9792">
                                    <div class="help-text">Geographic coordinate</div>
                                </div>
                                <div class="form-group">
                                    <label for="longitude">Longitude</label>
                                    <input type="text" id="longitude" name="longitude" placeholder="e.g., 31.1342">
                                    <div class="help-text">Geographic coordinate</div>
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="bio">About Company</label>
                                <textarea id="bio" name="bio" placeholder="Tell us about your company..."></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="button" class="btn-cancel" id="cancel-btn">Cancel</button>
                        <button type="submit" class="btn-edit">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    let profileData = null;

    // Load profile data
    function loadProfile() {
        $.ajax({
            url: '../backend/profile/company.php',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                profileData = data;
                displayProfile();
            },
            error: function() {
                alert('Failed to load profile data');
            }
        });
    }

    function parseLocation(locationStr) {
        if (!locationStr || locationStr === 'N/A') return { lat: '', lng: '' };
        
        const match = locationStr.match(/POINT\(([-\d.]+)\s+([-\d.]+)\)/);
        if (match) {
            return { lat: match[2], lng: match[1] };
        }
        return { lat: '', lng: '' };
    }

    function formatCurrency(amount) {
        return '$' + parseFloat(amount || 0).toFixed(2);
    }

    function displayProfile() {
        const logoUrl = profileData.logo || '';
        $('#view-logo').attr('src', logoUrl);
        $('#edit-logo-preview').attr('src', logoUrl);
        
        $('#view-balance').text(formatCurrency(profileData.balance));
        $('#view-name').text(profileData.name || 'N/A');
        $('#view-username').text(profileData.username || 'N/A');
        $('#view-email').text(profileData.email || 'N/A');
        $('#view-telephone').text(profileData.telephone || 'N/A');
        $('#view-address').text(profileData.address || 'N/A');
        $('#view-location').text(profileData.location || 'N/A');
        $('#view-bio').text(profileData.bio || 'No description provided.');

        $('#name').val(profileData.name || '');
        $('#username').val(profileData.username || '');
        $('#email').val(profileData.email || '');
        $('#telephone').val(profileData.telephone || '');
        $('#address').val(profileData.address || '');
        $('#bio').val(profileData.bio || '');
        
        const coords = parseLocation(profileData.location);
        $('#latitude').val(coords.lat);
        $('#longitude').val(coords.lng);

        displayFlights(profileData.flights || []);
    }

    function displayFlights(flights) {
        const container = $('#flights-container');
        
        if (flights.length === 0) {
            container.html('<div class="no-flights">No flights available</div>');
            return;
        }

        let html = '';
        flights.forEach(function(flight) {
            const statusClass = flight.is_completed == 1 ? 'status-completed' : 'status-pending';
            const statusLabel = flight.is_completed == 1 ? 'Completed' : 'Upcoming';
            
            html += `
                <div class="flight-card">
                    <div class="flight-name">${flight.name}</div>
                    <div class="flight-info">Code: ${flight.flight_code || 'N/A'}</div>
                    <div class="flight-info">Fee: ${formatCurrency(flight.fee_per_passenger)}</div>
                    <div class="flight-info">Max Passengers: ${flight.max_passengers || 'N/A'}</div>
                    <span class="flight-status ${statusClass}">${statusLabel}</span>
                </div>
            `;
        });
        
        container.html(html);
    }

    $('#edit-btn').click(function() {
        $('#view-mode').addClass('hidden');
        $('#edit-mode').removeClass('hidden');
    });

    $('#cancel-btn').click(function() {
        $('#edit-mode').addClass('hidden');
        $('#view-mode').removeClass('hidden');
    });

    $('#logo').change(function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                $('#edit-logo-preview').attr('src', e.target.result);
            };
            reader.readAsDataURL(file);
        }
    });

    $('#profile-form').submit(function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        $.ajax({
            url: '../backend/profile/company_edit.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function() {
                alert('Profile updated successfully!');
                location.reload();
            },
            error: function() {
                alert('Failed to update profile');
            }
        });
    });

    loadProfile();
});
</script>

</body>
</html>