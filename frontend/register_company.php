<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <title>Flight booking system</title>

    <link rel="stylesheet" href="css/companyRegister.css">
</head>
<body>
    <div class="container">
        <div class="header">
          <h1>Flight Booking</h1>
       </div>
       <p class="headline">please continue to become a company</p>
      <form method="POST" id="login-form">
         <label for="address">Address</label>
         <input type="text" id="address" placeholder="Enter your address" required>    
         <label for="location">location(optional)</label>
         <input type="text" id="location" placeholder="Enter your location">
         <label for="bio">Bio</label>
        <textarea
            id="bio"
            name="bio"
            rows="4"
            placeholder="Tell us about yourself..."
        ></textarea>
            <label for="imglogo">Upload logo</label>
            <input type="file" name="imglogo" id="imglogo">
         <input type="submit" class="submit" value="register">   
    </form>
    <p class="register">want to register again with new details? <a href="register.php">Register</a></p>
    </div>
</body>
</html>
