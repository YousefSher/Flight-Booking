<?php
require_once __DIR__ . '/../backend/middleware/auth_check.php';
checkCompanyAuth();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Company Home | Travelio</title>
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

        .btn-add { background: #006ce4; color: #fff; padding: 10px 20px; border-radius: 8px; text-decoration: none; font-size: 0.85rem; font-weight: 600; transition: background 0.2s; }
        .btn-add:hover { background: #0056b3; }

        .table-container { width: 100%; overflow-x: auto; }
        .flight-table { width: 100%; border-collapse: collapse; }
        .flight-table th { background: #f8fafc; text-align: left; padding: 16px; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; color: #64748b; border-bottom: 2px solid #f1f5f9; }
        .flight-table td { padding: 16px; border-bottom: 1px solid #f1f5f9; font-size: 0.95rem; vertical-align: middle; }

        .clickable-row { cursor: pointer; transition: background 0.15s ease; }
        .clickable-row:hover { background: #f1f5f9; }

        .badge { padding: 4px 12px; border-radius: 50px; font-size: 0.75rem; font-weight: 600; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-completed { background: #dcfce7; color: #166534; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
    </style>
</head>
<body>

<div class="main-header">
    <div class="container">
        <div class="logo-area">
            <img id="company-logo-img" src="uploads/logo.jpeg" alt="Company Logo" class="company-logo">
            <span class="brand-name">Travelio Business</span>
        </div>
        <div class="nav-links">
            <ul>
                <li><a href="messages.php">Messages</a></li> 
                <li><a href="company_profile.php">Profile</a></li> 
                <li><a href="../backend/auth/logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="container">
    <div class="dashboard-header">
        <h1>Company Dashboard</h1>
        <p>Monitor your active flights and manage passenger bookings.</p>
    </div>

    <div class="content-card">
        <div class="card-header">
            <h2>Active Flights</h2>
            <a href="add_flight.php" class="btn-add">+ Add New Flight</a>
        </div>

        <div class="table-container">
            <table class="flight-table">
                <thead>
                    <tr>
                        <th>Flight ID</th>
                        <th>Name</th>
                        <th>Itinerary</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody id="flight-table-body">
                    <tr><td colspan="4" style="text-align:center;">Loading flights...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    function loadTableData() {
        $.ajax({
            url: '../backend/flights/list_flights.php',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                let htmlRows = '';
                
                if (data.error) {
                    htmlRows = '<tr><td colspan="4" style="text-align:center; color: #ef4444;">Error loading flights</td></tr>';
                } else if (data.length === 0) {
                    htmlRows = '<tr><td colspan="4" style="text-align:center;">No flights found.</td></tr>';
                } else {
                    $.each(data, function(i, flight) {
                        let statusClass, statusLabel;
                        
                        if (flight.is_cancelled == 1) {
                            statusClass = 'status-cancelled';
                            statusLabel = 'Cancelled';
                        } else if (flight.is_completed == 1) {
                            statusClass = 'status-completed';
                            statusLabel = 'Completed';
                        } else {
                            statusClass = 'status-pending';
                            statusLabel = 'Upcoming';
                        }
                        
                        htmlRows += `
                            <tr class="clickable-row" data-id="${flight.id}">
                                <td>#${flight.id}</td>
                                <td>${flight.name}</td>
                                <td>${flight.itinerary ? flight.itinerary : 'Direct Flight'}</td>
                                <td><span class="badge ${statusClass}">${statusLabel}</span></td>
                            </tr>`;
                    });
                }
                $('#flight-table-body').html(htmlRows);
            },
            error: function() {
                $('#flight-table-body').html('<tr><td colspan="4" style="text-align:center; color: #ef4444;">Failed to load flights</td></tr>');
            }
        });
    }

    function loadCompanyData() {
        $.ajax({
            url: '../backend/profile/company.php',
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                if (data.logo) {
                    $('#company-logo-img').attr('src', data.logo);
                }
            },
            error: function() {
                console.error('Failed to load company data');
            }
        });
    }

    loadCompanyData();
    loadTableData();

    $(document).on('click', '.clickable-row', function() {
        const id = $(this).data('id');
        window.location.href = `flight_info.php?id=${id}`;
    });
});
</script>

</body>
</html>