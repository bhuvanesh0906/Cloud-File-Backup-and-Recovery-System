
<?php
session_start();
require_once "config/database.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($name === "" || $email === "" || $password === "") {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Enter a valid email address.";
    } elseif (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";
    } else {

        $check = $conn->prepare(
            "SELECT id FROM users WHERE email = ?"
        );

        $check->bind_param("s", $email);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            $error = "Email already registered.";
        } else {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users (name, email, password)
                 VALUES (?, ?, ?)"
            );

            $stmt->bind_param(
                "sss",
                $name,
                $email,
                $hashedPassword
            );

            if ($stmt->execute()) {
                $success = "Registration successful! You can now login.";
            } else {
                $error = "Registration failed. Please try again.";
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

<title>Create Account | Cloud Backup</title>

<style>
* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg, #172554, #2563eb);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.container {
    width: 100%;
    max-width: 420px;
    background: white;
    padding: 35px;
    border-radius: 15px;
}

h1 {
    text-align: center;
    color: #172554;
    margin-bottom: 10px;
}

.subtitle {
    text-align: center;
    color: #64748b;
    margin-bottom: 25px;
}

label {
    display: block;
    margin-bottom: 7px;
    font-weight: bold;
}

input {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    margin-bottom: 18px;
}

button {
    width: 100%;
    background: #2563eb;
    color: white;
    padding: 13px;
    border: none;
    border-radius: 7px;
    cursor: pointer;
    font-size: 16px;
}

.error {
    background: #fee2e2;
    color: #b91c1c;
    padding: 12px;
    margin-bottom: 15px;
    border-radius: 7px;
}

.success {
    background: #dcfce7;
    color: #166534;
    padding: 12px;
    margin-bottom: 15px;
    border-radius: 7px;
}

.login {
    text-align: center;
    margin-top: 20px;
}

a {
    color: #2563eb;
    text-decoration: none;
}
</style>
</head>

<body>

<div class="container">

<h1>☁ Create Account</h1>

<p class="subtitle">Join Cloud File Backup System</p>

<?php if ($error): ?>
<div class="error">
    <?php echo htmlspecialchars($error); ?>
</div>
<?php endif; ?>

<?php if ($success): ?>
<div class="success">
    <?php echo htmlspecialchars($success); ?>
</div>
<?php endif; ?>

<form method="POST">

<label>Full Name</label>
<input type="text" name="name"
       placeholder="Enter your name" required>

<label>Email Address</label>
<input type="email" name="email"
       placeholder="Enter your email" required>

<label>Password</label>
<input type="password" name="password"
       placeholder="Minimum 8 characters"
       minlength="8" required>

<button type="submit">Create Account</button>

</form>

<div class="login">
Already have an account?
<a href="login.php">Login here</a>
</div>

</div>

</body>
</html>
