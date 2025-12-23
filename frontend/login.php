<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <title>Flight booking system</title>

    <link rel="stylesheet" href="css/login.css">
</head>
<body>
    <div class="container">
        <div class="header">
          <h1>Flight Booking</h1>
          <p class="welcome-back">Welcome back</p>
       </div>
       <p class="headline">please input your email and password to login</p>
      <form method="POST" action="http://localhost\Flight-Booking\backend\auth\login.php" id="login-form">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" placeholder="Enter your email" required>

    <label for="password">Password</label>
    <input type="password" id="password" name="password" placeholder="Enter your password" required>

    <input type="submit" class="submit" value="login">
</form>

    <p class="register">dont have an account? <a href="http://localhost/Flight-Booking/frontend/register.php">Register</a></p>
    </div>
</body>
</html>
