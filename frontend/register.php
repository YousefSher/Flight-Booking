<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <title>Flight booking system</title>

    <link rel="stylesheet" href="css/register.css">
</head>
<body>
    <div class="container">
        <div class="header">
          <h1>Flight Booking</h1>
       </div>
       <p class="headline">please input the following information to register</p>
      <form method="POST" id="registerform" action="register_passenger.php">
         <label for="email">Email</label>
         <input type="email" id="email" placeholder="Enter your email" name="email" required>
         <label for="name">Name</label>
         <input type="text" id="name" placeholder="Enter your name" name="name" required>
         <label for="password">Password</label>
         <input type="password" id="password" placeholder="Enter your password" name="password" required>
         <label for="tel">Tel</label>
         <input type="tel" id="tel" placeholder="Enter your telephone" name="tel" required>
                <div class="radio-group">
                        <label>
                    <input type="radio" name="type" value="passenger" onchange="setAction(this.value)" checked>
                    Passenger
                </label>

                <label>
                    <input type="radio" name="type" value="company" onchange="setAction(this.value)">
                    Company
                </label>
            </div>


         <input type="submit" class="submit" value="register">
    </form>
    <p class="register">already have an account? <a href="login.php">Log in</a></p>
    </div>
            <script>
        function setAction(type) {
            const form = document.getElementById("registerform");
            form.action = type === "passenger"
                ?"register_passenger.php"
                : "register_company.php";
        }
        </script>

</body>
</html>
