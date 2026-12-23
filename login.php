
<?php
session_start();
require_once "config/database.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {
        $error = "Please enter your email and password.";
    } else {

        $stmt = $conn->prepare(
            "SELECT id, name, email, password
             FROM users
             WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            if (password_verify($password, $user["password"])) {

                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["id"];
                $_SESSION["name"] = $user["name"];
                $_SESSION["email"] = $user["email"];

                header("Location: index.php");
                exit;

            } else {
                $error = "Incorrect email or password.";
            }

        } else {
            $error = "Incorrect email or password.";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Login | Cloud Backup System</title>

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

.login-wrapper {
    width: 100%;
    max-width: 950px;
    min-height: 540px;
    display: grid;
    grid-template-columns: 1fr 1fr;
    background: white;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 15px 45px rgba(15, 23, 42, 0.12);
}

.login-left {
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

.login-left h1 {
    font-size: 32px;
    margin-bottom: 18px;
    line-height: 1.3;
}

.login-left p {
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

.login-right {
    padding: 55px 45px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.login-right h2 {
    color: #172554;
    font-size: 28px;
    margin-bottom: 10px;
}

.subtitle {
    color: #64748b;
    font-size: 14px;
    margin-bottom: 30px;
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
    margin-bottom: 22px;
    font-size: 14px;
    outline: none;
    transition: 0.2s;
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
    margin-bottom: 20px;
    font-size: 14px;
}

.register {
    text-align: center;
    margin-top: 25px;
    color: #64748b;
    font-size: 14px;
}

.register a {
    color: #2563eb;
    text-decoration: none;
    font-weight: bold;
}

.register a:hover {
    text-decoration: underline;
}

.footer {
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
    margin-top: 30px;
}

@media (max-width: 700px) {
    .login-wrapper {
        grid-template-columns: 1fr;
    }

    .login-left {
        padding: 35px 25px;
    }

    .login-left h1 {
        font-size: 25px;
    }

    .features {
        margin-top: 20px;
    }

    .login-right {
        padding: 35px 25px;
    }
}
</style>
</head>

<body>

<div class="login-wrapper">

    <div class="login-left">

        <div class="logo">☁</div>

        <h1>Cloud File Backup & Recovery System</h1>

        <p>
            Securely store, manage and recover your important files
            with our cloud backup management system.
        </p>

        <div class="features">
            <div>✓ Secure File Storage</div>
            <div>✓ Automatic Backup</div>
            <div>✓ File Recovery</div>
            <div>✓ Backup Integrity Verification</div>
        </div>

    </div>

    <div class="login-right">

        <h2>Welcome Back!</h2>

        <p class="subtitle">
            Sign in to access your backup dashboard.
        </p>

        <?php if ($error): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label for="email">Email Address</label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="Enter your email"
                autocomplete="email"
                required
            >

            <label for="password">Password</label>

            <input
                type="password"
                id="password"
                name="password"
                placeholder="Enter your password"
                autocomplete="current-password"
                required
            >

            <button type="submit">Login to Dashboard</button>

        </form>

        <div class="register">
            Don't have an account?
            <a href="register.php">Create an account</a>
        </div>

        <div class="footer">
            Cloud File Backup and Recovery System
        </div>

    </div>

</div>

</body>
</html>
