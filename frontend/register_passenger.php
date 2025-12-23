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
      <form method="POST" id="login-form">
         <label for="photo">Upload photo</label>
         <input type="file" name="photo" id="photo">
         <label for="imgpassport">Upload passport image</label>
         <input type="file" name="imgpassport" id="imgpassport">
         <input type="submit" class="submit" value="register">
    </form>
    <p class="register">want to register again with new details? <a href="http://localhost/Flight-Booking/frontend/register.php">Register</a></p>
    </div>
</body>
</html>
