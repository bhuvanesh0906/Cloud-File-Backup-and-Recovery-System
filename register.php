
<?php
session_start();
require_once "config/database.php";

$error = "";
$success = "";

$name = "";
$email = "";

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
                $name = "";
                $email = "";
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

<title>Create Account | Cloud Backup System</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    min-height: 100vh;
    background: #f1f5f9;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.register-wrapper {
    width: 100%;
    max-width: 950px;
    min-height: 560px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: white;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 15px 45px rgba(15, 23, 42, 0.12);
}

.register-left {
    background: linear-gradient(145deg, #172554, #2563eb);
    color: white;
    padding: 55px 40px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.logo {
    font-size: 55px;
    margin-bottom: 25px;
}

.register-left h1 {
    font-size: 32px;
    margin-bottom: 18px;
    line-height: 1.3;
}

.register-left p {
    color: #dbeafe;
    font-size: 15px;
    line-height: 1.8;
}

.features {
    margin-top: 35px;
}

.features div {
    margin-bottom: 15px;
    color: #eff6ff;
    font-size: 14px;
}

.register-right {
    padding: 50px 45px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.register-right h2 {
    color: #172554;
    font-size: 28px;
    margin-bottom: 10px;
}

.subtitle {
    color: #64748b;
    font-size: 14px;
    margin-bottom: 25px;
}

label {
    display: block;
    color: #334155;
    font-weight: bold;
    font-size: 14px;
    margin-bottom: 8px;
}

input {
    width: 100%;
    padding: 14px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    margin-bottom: 20px;
    font-size: 14px;
    outline: none;
}

input:focus {
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

button {
    width: 100%;
    padding: 14px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
    transition: 0.2s;
}

button:hover {
    background: #1d4ed8;
}

.error {
    background: #fee2e2;
    color: #b91c1c;
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 14px;
}

.success {
    background: #dcfce7;
    color: #166534;
    padding: 13px;
    border-radius: 8px;
    margin-bottom: 18px;
    font-size: 14px;
}

.login {
    text-align: center;
    margin-top: 22px;
    color: #64748b;
    font-size: 14px;
}

.login a {
    color: #2563eb;
    text-decoration: none;
    font-weight: bold;
}

.login a:hover {
    text-decoration: underline;
}

.footer {
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
    margin-top: 25px;
}

@media (max-width: 700px) {

    .register-wrapper {
        grid-template-columns: 1fr;
    }

    .register-left {
        padding: 35px 25px;
    }

    .register-left h1 {
        font-size: 25px;
    }

    .features {
        margin-top: 20px;
    }

    .register-right {
        padding: 35px 25px;
    }
}

</style>

</head>

<body>

<div class="register-wrapper">

    <div class="register-left">

        <div class="logo">☁</div>

        <h1>Join Our Cloud Backup System</h1>

        <p>
            Create your account and manage your important
            files with secure backup and recovery features.
        </p>

        <div class="features">
            <div>✓ Secure File Storage</div>
            <div>✓ Automatic Backup</div>
            <div>✓ Easy File Recovery</div>
            <div>✓ Backup Integrity Verification</div>
        </div>

    </div>

    <div class="register-right">

        <h2>Create Account</h2>

        <p class="subtitle">
            Register to access your cloud backup dashboard.
        </p>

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

            <label for="name">Full Name</label>

            <input
                type="text"
                id="name"
                name="name"
                placeholder="Enter your full name"
                value="<?php echo htmlspecialchars($name); ?>"
                autocomplete="name"
                required
            >

            <label for="email">Email Address</label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your email"
                value="<?php echo htmlspecialchars($email); ?>"
                autocomplete="email"
                required
            >

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Minimum 8 characters"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <button type="submit">Create Account</button>

        </form>

        <div class="login">
            Already have an account?
            <a href="login.php">Login here</a>
        </div>

        <div class="footer">
            Cloud File Backup and Recovery System
        </div>

    </div>

</div>

</body>
</html>
