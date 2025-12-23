<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <title>Flight booking system</title>

    <link rel="stylesheet" href="css/passengerRegister.css">
</head>
<body>
    <div class="container">
        <div class="header">
          <h1>Flight Booking</h1>
       </div>
       <p class="headline">please continue to become a passanger</p>
     <form method="POST"
      action="../backend/auth/register.php"
      enctype="multipart/form-data" id="login-form">

    <input type="hidden" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
    <input type="hidden" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
    <input type="hidden" name="password" value="<?= htmlspecialchars($_POST['password'] ?? '') ?>">
    <input type="hidden" name="tel" value="<?= htmlspecialchars($_POST['tel'] ?? '') ?>">
    <input type="hidden" name="type" value="passenger">

    <label>Upload photo</label>
    <input type="file" name="photo" accept=".jpg,.jpeg,.png" required>

    <label>Upload passport</label>
    <input type="file" name="passport" accept=".jpg,.jpeg,.png"  required>

    <input type="submit" value="Complete Registration" class="submit">
</form>


    <p class="register">want to register again with new details? <a href="http://localhost/Flight-Booking/frontend/register.php">Register</a></p>
    </div>
</body>
</html>
