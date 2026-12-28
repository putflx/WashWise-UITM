
<?php
require_once "config/database.php";

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $confirm_password = $_POST["confirm_password"];

    if (empty($name) || empty($email) ||
        empty($password) || empty($confirm_password)) {

        $message = "Please fill in all fields.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email.";
        $messageType = "error";

    } elseif ($password !== $confirm_password) {

        $message = "Passwords do not match.";
        $messageType = "error";

    } elseif (strlen($password) < 8) {

        $message = "Password must be at least 8 characters.";
        $messageType = "error";

    } else {

        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ?"
        );
        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $message = "Email already registered.";
            $messageType = "error";

        } else {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $role = "student";

            $stmt = $conn->prepare(
                "INSERT INTO users (name, email, password, role)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $name,
                $email,
                $hashedPassword,
                $role
            );

            if ($stmt->execute()) {
                $message = "Registration successful! You can now login.";
                $messageType = "success";
            } else {
                $message = "Registration failed. Please try again.";
                $messageType = "error";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Register | WASHWISE@UITM</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #eee9ff, #faf9ff);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 25px;
}

.register-box {
    background: white;
    width: 100%;
    max-width: 450px;
    padding: 40px;
    border-radius: 18px;
    box-shadow: 0 8px 35px rgba(80,60,140,0.12);
}

.logo img {
    width: 180px;
    height: 120px;
    object-fit: contain;
    display: block;
    margin: auto;
}

h2 {
    text-align: center;
    color: #292442;
    margin-bottom: 10px;
}

.subtitle {
    text-align: center;
    color: #888;
    font-size: 13px;
    margin-bottom: 30px;
}

label {
    display: block;
    margin-bottom: 8px;
    color: #514b65;
    font-size: 13px;
    font-weight: bold;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #ddd;
    border-radius: 8px;
    margin-bottom: 20px;
    outline: none;
}

input:focus {
    border-color: #7055c9;
}

button {
    width: 100%;
    padding: 14px;
    background: #7055c9;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #5940ad;
}

.message {
    padding: 12px;
    margin-bottom: 20px;
    border-radius: 8px;
    font-size: 13px;
}

.success {
    background: #e5f8eb;
    color: #237a40;
}

.error {
    background: #ffe9e9;
    color: #b52b2b;
}

.footer {
    text-align: center;
    margin-top: 25px;
    font-size: 13px;
    color: #888;
}

.footer a {
    color: #7055c9;
    text-decoration: none;
    font-weight: bold;
}

.back {
    display: block;
    text-align: center;
    margin-top: 18px;
    color: #7055c9;
    text-decoration: none;
    font-size: 13px;
}
</style>
</head>

<body>

<div class="register-box">

    <div class="logo">
    <img src="assets/image/washwise-logo.webp"
         alt="WASHWISE AI Logo">
    </div>

    <h2>Create Account</h2>

    <p class="subtitle">
        Join WASHWISE@UITM and manage your laundry smarter.
    </p>

    <?php if (!empty($message)): ?>
        <div class="message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <label>Full Name</label>
        <input
            type="text"
            name="name"
            placeholder="Enter your full name"
            maxlength="100"
            required
        >

        <label>Email Address</label>
        <input
            type="email"
            name="email"
            placeholder="Enter your email"
            maxlength="150"
            required
        >

        <label>Password</label>
        <input
            type="password"
            name="password"
            placeholder="Minimum 8 characters"
            minlength="8"
            required
        >

        <label>Confirm Password</label>
        <input
            type="password"
            name="confirm_password"
            placeholder="Confirm your password"
            minlength="8"
            required
        >

        <button type="submit">
            Create Account
        </button>

    </form>

    <div class="footer">
        Already have an account?
        <a href="login.php">Login here</a>
    </div>

    <a href="index.php" class="back">
        ← Back to Home
    </a>

</div>

</body>
</html>
