<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages | Travelio</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Segoe UI', sans-serif; background-color: #f8fafc; color: #1e293b; height: 100vh; display: flex; flex-direction: column; }
        .container { max-width: 1100px; margin: 0 auto; padding: 0 20px; width: 100%; }

        .main-header { background: #006ce4; color: white; padding: 12px 0; }
        .main-header .container { display: flex; justify-content: space-between; align-items: center; }
        .logo-area { display: flex; align-items: center; gap: 12px; }
        .company-logo { height: 35px; width: 35px; border-radius: 4px; background: white; }
        .brand-name { font-weight: 700; font-size: 1.2rem; }
        .nav-links ul { list-style: none; display: flex; gap: 20px; }
        .nav-links a { color: white; text-decoration: none; font-size: 0.9rem; }

        .messaging-wrapper { display: flex; margin: 20px auto; background: white; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px rgba(0,0,0,0.05); height: 80vh; }

        .inbox-sidebar { width: 320px; border-right: 1px solid #f1f5f9; display: flex; flex-direction: column; background: #fff; }
        .inbox-header { padding: 20px 20px 0; font-weight: 700; font-size: 18px; }
        
        .tabs-container { display: flex; gap: 5px; padding: 15px 20px 0; border-bottom: 2px solid #f1f5f9; }
        .tab { padding: 8px 16px; background: transparent; border: none; border-bottom: 3px solid transparent; cursor: pointer; font-weight: 600; font-size: 0.9rem; color: #64748b; transition: all 0.3s; }
        .tab:hover { color: #006ce4; background: #f8fafc; }
        .tab.active { color: #006ce4; border-bottom-color: #006ce4; }
        .contact-list { overflow-y: auto; flex: 1; }
        .contact-item { padding: 15px 20px; border-bottom: 1px solid #f8fafc; cursor: pointer; transition: background 0.2s; display: flex; justify-content: space-between; align-items: center; }
        .contact-item:hover { background: #f1f5f9; }
        .contact-item.active { background: #eff6ff; border-left: 4px solid #006ce4; }
        .contact-name { font-weight: 600; font-size: 15px; display: block; }
        .contact-type { font-size: 0.75rem; color: #64748b; margin-top: 2px; }
        .unread-badge { background: #ef4444; color: white; font-size: 0.7rem; padding: 2px 8px; border-radius: 10px; font-weight: 700; }

        .chat-area { flex: 1; display: flex; flex-direction: column; background: #fff; }
        .chat-header { padding: 15px 20px; border-bottom: 1px solid #f1f5f9; font-weight: 600;  gap: 10px; }
        .messages-display { flex: 1; padding: 20px; overflow-y: auto; background: #f8fafc; display: flex; flex-direction: column; gap: 10px; }

        .message-bubble { max-width: 70%; padding: 10px 15px; border-radius: 15px; font-size: 15.5px; line-height: 1.4; }
        .message-sent { align-self: flex-end; background: #006ce4; color: white;}
        .message-received { align-self: flex-start; background: #e2e8f0; color: #1e293b;}

        .chat-input-area { padding: 20px; border-top: 1px solid #f1f5f9; display: flex; gap: 10px; }
        .chat-input { flex: 1; padding: 10px 15px; border: 1px solid #e2e8f0; border-radius: 8px; outline: none}
        .chat-input:focus { border-color: #006ce4; }
        .btn-send { background: #006ce4; color: white; border: none; padding: 0 20px; border-radius: 8px; font-weight: 600; cursor: pointer; }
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
                <li><a href="company_home.php">Dashboard</a></li>
                <li><a href="backend/auth/logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="container">
    <div class="messaging-wrapper">
        <div class="inbox-sidebar">
            <div class="inbox-header">Messages</div>
            
            <div class="tabs-container">
                <button class="tab active" data-filter="all">All</button>
                <button class="tab" data-filter="company">Companies</button>
                <button class="tab" data-filter="passenger">Passengers</button>
            </div>
            
            <div class="contact-list" id="contact-list">
                <!-- Contacts loaded via AJAX -->
            </div>
        </div>

        <div class="chat-area" id="chat-window">
            <div class="chat-header">
                
            </div>
            
            <div class="messages-display" id="messages-display">
                
            </div>

            <div class="chat-input-area">
                <input type="text" id="message-input" class="chat-input" placeholder="Type your message here...">
                <button id="send-btn" class="btn-send">Send</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    let currentReceiverId = null;
    let allContacts = [];
    let currentFilter = 'all';

    function loadContacts() {
        $.ajax({
            url: '../backend/messages/fetch_contacts.php',
            type: 'GET',
            dataType: 'json',
            success: function(contacts) {
                allContacts = contacts;
                renderContacts();
            }
        });
    }

    function renderContacts() {
        let filtered = allContacts;
        
        if (currentFilter !== 'all') {
            filtered = allContacts.filter(user => user.user_type === currentFilter);
        }
        
        let listHtml = '';
        if (filtered.length === 0) {
            listHtml = '<div style="padding: 20px; text-align: center; color: #64748b;">No conversations yet</div>';
        } else {
            $.each(filtered, function(i, user) {
                const userTypeLabel = user.user_type === 'company' ? 'Company' : 'Passenger';
                const unreadBadge = user.unread_count > 0 ? `<span class="unread-badge">${user.unread_count}</span>` : '';
                
                listHtml += `
                    <div class="contact-item" data-user-id="${user.id}" data-user-type="${user.user_type}">
                        <div>
                            <span class="contact-name">${user.name}</span>
                            <div class="contact-type">${userTypeLabel}</div>
                        </div>
                        ${unreadBadge}
                    </div>`;
            });
        }
        $('#contact-list').html(listHtml);
    }

    function loadChat(partnerId) {
        $.ajax({
            url: '../backend/messages/fetch_chat_history.php',
            type: 'GET',
            data: { partner_id: partnerId },
            dataType: 'json',
            success: function(messages) {
                let chatHtml = '';
                $.each(messages, function(i, msg) {
                    const sideClass = msg.sent_by_me ? 'message-sent' : 'message-received';
                    chatHtml += `<div class="message-bubble ${sideClass}">${msg.content}</div>`;
                });
                $('#messages-display').html(chatHtml);
                
                const display = $('#messages-display');
                display.scrollTop(display[0].scrollHeight);
            }
        });
    }

    loadContacts();

    // Tab switching
    $('.tab').on('click', function() {
        $('.tab').removeClass('active');
        $(this).addClass('active');
        currentFilter = $(this).data('filter');
        renderContacts();
    });

    $('#send-btn').on('click', function() {
        const content = $('#message-input').val().trim();
        
        if (content === "" || !currentReceiverId) {
            alert("Select a contact and type a message");
            return;
        }

        if (content.length > 200) {
            alert("Message too long! Max 200 characters");
            return;
        }

        $.ajax({
            url: '../backend/messages/send_message.php',
            type: 'POST',
            data: {
                to_id: currentReceiverId,
                content: content
            },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    $('#messages-display').append(`<div class="message-bubble message-sent">${content}</div>`);
                    $('#message-input').val("");
                    
                    const display = $('#messages-display');
                    display.scrollTop(display[0].scrollHeight);
                } else {
                    alert("Error: " + response.message);
                }
            }
        });
    });

    $(document).on('click', '.contact-item', function() {
        $('.contact-item').removeClass('active');
        $(this).addClass('active');
        
        currentReceiverId = $(this).data('user-id');
        const contactName = $(this).find('.contact-name').text();
        $('.chat-header').text(contactName);
        
        // Remove unread badge
        $(this).find('.unread-badge').remove();
        
        loadChat(currentReceiverId);
    });
});
</script>

</body>
</html>