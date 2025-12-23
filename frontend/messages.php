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

        .inbox-sidebar { width: 300px; border-right: 1px solid #f1f5f9; display: flex; flex-direction: column; background: #fff; }
        .inbox-header { padding: 20px; border-bottom: 1px solid #f1f5f9; font-weight: 700; font-size: 18px; }
        .contact-list { overflow-y: auto; flex: 1; }
        .contact-item { padding: 15px 20px; border-bottom: 1px solid #f8fafc; cursor: pointer; transition: background 0.2s; }
        .contact-item:hover { background: #f1f5f9; }
        .contact-item.active { background: #eff6ff; border-left: 4px solid #006ce4; }
        .contact-name { font-weight: 600; font-size: 16px; display: block; }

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
                <li><a href="profile.php">Profile</a></li>
                <li><a href="backend/auth/logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="container">
    <div class="messaging-wrapper">
        <div class="inbox-sidebar">
            <div class="inbox-header">Messages</div>
            <div class="contact-list" id="contact-list">
                <div class="contact-item active" data-user-id="5">
                    <span class="contact-name">John Doe (Passenger)</span>
                </div>
                <div class="contact-item" data-user-id="8">
                    <span class="contact-name">SkyHigh Airways</span>
                </div>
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

    function loadContacts() {
        $.ajax({
            url: '../backend/messages/fetch_contacts.php',
            type: 'GET',
            dataType: 'json',
            success: function(contacts) {
                let listHtml = '';
                $.each(contacts, function(i, user) {
                    listHtml += `
                        <div class="contact-item" data-user-id="${user.id}">
                            <span class="contact-name">${user.name}</span>
                        </div>`;
                });
                $('#contact-list').html(listHtml);
            }
        });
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
        $('#active-contact-name').text($(this).find('.contact-name').text());
        
        loadChat(currentReceiverId);
    });
});
</script>

</body>
</html>