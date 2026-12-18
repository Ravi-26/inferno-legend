<?php

session_start();

require_once "../config/database.php";


// If already logged in

if (isset($_SESSION['user_id'])) {

    header("Location: ../index.php");

    exit;

}


$error = "";
$success = "";


// =====================================================
// PROCESS REGISTRATION
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {


    $name =
        trim($_POST['name'] ?? '');

    $email =
        trim($_POST['email'] ?? '');

    $mobile =
        trim($_POST['mobile'] ?? '');

    $password =
        $_POST['password'] ?? '';

    $confirm_password =
        $_POST['confirm_password'] ?? '';


    // -------------------------------------------------
    // VALIDATION
    // -------------------------------------------------

    if (
        $name === '' ||
        $email === '' ||
        $mobile === '' ||
        $password === ''
    ) {

        $error =
            "Please fill all required fields.";

    }


    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error =
            "Please enter a valid email address.";

    }


    elseif (strlen($password) < 6) {

        $error =
            "Password must contain at least 6 characters.";

    }


    elseif ($password !== $confirm_password) {

        $error =
            "Passwords do not match.";

    }


    else {


        // -------------------------------------------------
        // CHECK EXISTING EMAIL
        // -------------------------------------------------

        $check =
            $conn->prepare(
                "SELECT id
                 FROM users
                 WHERE email = ?
                 LIMIT 1"
            );


        $check->bind_param(
            "s",
            $email
        );


        $check->execute();


        $result =
            $check->get_result();


        if ($result->num_rows > 0) {

            $error =
                "An account with this email already exists.";

        }

        else {


            // -------------------------------------------------
            // HASH PASSWORD
            // -------------------------------------------------

            $hashed_password =
                password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );


            // -------------------------------------------------
            // CREATE USER
            // -------------------------------------------------

            $role = "user";

            $status = "active";


            $stmt =
                $conn->prepare(
                    "INSERT INTO users
                    (
                        full_name,
                        email,
                        mobile,
                        password,
                        role,
                        status
                    )
                    VALUES (?, ?, ?, ?, ?, ?)"
                );


            $stmt->bind_param(
                "ssssss",
                $name,
                $email,
                $mobile,
                $hashed_password,
                $role,
                $status
            );


            if ($stmt->execute()) {

                $success =
                    "Registration successful! You can now login.";

            }

            else {

                $error =
                    "Registration failed. Please try again.";

            }

        }

    }

}

?>

<!DOCTYPE html>

<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0">

    <title>
        Register | INFERNO LEGEND
    </title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="../assets/css/style.css">

</head>


<body class="auth-page">


<div class="auth-container">


    <!-- BRAND -->

    <div class="auth-brand">

        <div class="auth-fire">
            🔥
        </div>

        <h1>
            INFERNO LEGEND
        </h1>

        <p>
            Create Your Player Account
        </p>

    </div>


    <!-- FORM CARD -->

    <div class="auth-card">


        <h2>
            Create Account
        </h2>

        <p class="auth-subtitle">
            Join the battlefield and become a legend.
        </p>


        <?php if ($error !== "") { ?>

            <div class="alert alert-danger">

                <?php
                echo htmlspecialchars($error);
                ?>

            </div>

        <?php } ?>


        <?php if ($success !== "") { ?>

            <div class="alert alert-success">

                <?php
                echo htmlspecialchars($success);
                ?>

            </div>

        <?php } ?>


        <form
            method="POST"
            action="">


            <!-- NAME -->

            <div class="mb-3">

                <label class="form-label">
                    Full Name
                </label>

                <input
                    type="text"
                    name="name"
                    class="form-control inferno-input"
                    placeholder="Enter your name"
                    required>

            </div>


            <!-- EMAIL -->

            <div class="mb-3">

                <label class="form-label">
                    Email Address
                </label>

                <input
                    type="email"
                    name="email"
                    class="form-control inferno-input"
                    placeholder="Enter your email"
                    required>

            </div>


            <!-- MOBILE -->

            <div class="mb-3">

                <label class="form-label">
                    Mobile Number
                </label>

                <input
                    type="tel"
                    name="mobile"
                    class="form-control inferno-input"
                    placeholder="+91 XXXXX XXXXX"
                    required>

            </div>


            <!-- PASSWORD -->

            <div class="mb-3">

                <label class="form-label">
                    Password
                </label>

                <input
                    type="password"
                    name="password"
                    class="form-control inferno-input"
                    placeholder="Minimum 6 characters"
                    required>

            </div>


            <!-- CONFIRM PASSWORD -->

            <div class="mb-4">

                <label class="form-label">
                    Confirm Password
                </label>

                <input
                    type="password"
                    name="confirm_password"
                    class="form-control inferno-input"
                    placeholder="Confirm your password"
                    required>

            </div>


            <button
                type="submit"
                class="btn btn-inferno w-100">

                <i class="bi bi-person-plus-fill"></i>

                Create Account

            </button>


        </form>


        <div class="auth-footer">

            Already have an account?

            <a href="login.php">
                Login
            </a>

        </div>


    </div>

</div>


</body>

</html>