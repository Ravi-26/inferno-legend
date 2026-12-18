<?php

session_start();

require_once __DIR__ . "/../config/database.php";


if (isset($_SESSION['user_id'])) {

    header("Location: ../index.php");

    exit;

}


$error = "";


// =====================================================
// LOGIN
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {


    $email =
        trim($_POST['email'] ?? '');

    $password =
        $_POST['password'] ?? '';


    if (
        $email === '' ||
        $password === ''
    ) {

        $error =
            "Please enter your email and password.";

    }

    else {


        $stmt =
            $conn->prepare(
                "SELECT
                    id,
                    full_name,
                    email,
                    mobile,
                    password,
                    role,
                    status
                 FROM users
                 WHERE email = ?
                 LIMIT 1"
            );


        $stmt->bind_param(
            "s",
            $email
        );


        $stmt->execute();


        $result =
            $stmt->get_result();


        if ($result->num_rows === 1) {


            $user =
                $result->fetch_assoc();


            // Check account status

            if ($user['status'] !== 'active') {

                $error =
                    "Your account is currently inactive.";

            }


            elseif (
                password_verify(
                    $password,
                    $user['password']
                )
            ) {


                // -------------------------------------------------
                // SECURITY
                // -------------------------------------------------

                session_regenerate_id(true);


                $_SESSION['user_id'] =
                    $user['id'];

                $_SESSION['user_name'] =
                    $user['full_name'];

                $_SESSION['user_email'] =
                    $user['email'];

                $_SESSION['user_role'] =
                    $user['role'];


                // -------------------------------------------------
                // ADMIN
                // -------------------------------------------------

                if (
                    $user['role'] === 'admin'
                ) {

                    header(
                        "Location: ../admin/index.php"
                    );

                }

                else {

                    header(
                        "Location: ../index.php"
                    );

                }


                exit;

            }

            else {

                $error =
                    "Incorrect email or password.";

            }

        }

        else {

            $error =
                "Incorrect email or password.";

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#07152d">
    <title>Login | INFERNO LEGEND</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <style>
        /* =========================================================
           INFERNO LEGEND — GLASS LOGIN PAGE
           Edit this section to change the login page appearance.
           Background image: ../assets/images/login-gaming-background.jpg
           ========================================================= */

        :root {
            --login-blue: #13b8ff;
            --login-blue-hover: #0099e8;
            --login-white: #f7fbff;
            --login-muted: #c1d2e7;
            --login-glass: rgba(5, 20, 42, 0.58);
            --login-border: rgba(205, 233, 255, 0.38);
        }

        * { box-sizing: border-box; }

        html, body { min-height: 100%; }

        body {
            margin: 0;
            min-height: 100vh;
            color: var(--login-white);
            font-family: Inter, "Segoe UI", Arial, sans-serif;
            background: #061329;
        }

        /* Full-screen game artwork and dark overlay for readability */
        .login-scene {
            position: relative;
            isolation: isolate;
            display: grid;
            place-items: center;
            min-height: 100vh;
            padding: 42px 20px;
            overflow: hidden;
            background:
                linear-gradient(115deg, rgba(2, 9, 24, .70), rgba(4, 18, 43, .34) 50%, rgba(2, 8, 22, .70)),
                url("../assets/images/login-3.jpg") center center / cover no-repeat,
                #07152d;
        }

        /* Extra vignette gives the glass panel more contrast */
        .login-scene::before {
            content: "";
            position: absolute;
            z-index: -1;
            inset: 0;
            pointer-events: none;
            background:
                radial-gradient(ellipse at 50% 45%, transparent 10%, rgba(1, 7, 19, .26) 72%, rgba(1, 5, 15, .62) 100%),
                linear-gradient(0deg, rgba(2, 8, 20, .45), transparent 30%, rgba(2, 8, 20, .15));
        }

        /* Centered glass card */
        .login-card {
            width: min(100%, 440px);
            padding: clamp(28px, 5vw, 42px);
            border: 1px solid var(--login-border);
            border-radius: 22px;
            background: var(--login-glass);
            -webkit-backdrop-filter: blur(0px) saturate(135%);
            backdrop-filter: blur(0px) saturate(135%);
            box-shadow:
                0 24px 70px rgba(0, 0, 0, .38),
                inset 0 1px 0 rgba(255, 255, 255, .13),
                0 0 35px rgba(0, 153, 255, .09);
        }

        .login-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 11px;
            margin-bottom: 25px;
        }

        .login-brand img {
            width: 43px;
            height: 43px;
            object-fit: contain;
            filter: drop-shadow(0 0 12px rgba(0, 174, 255, .45));
        }

        .login-brand-name {
            margin: 0;
            font-size: 19px;
            font-weight: 850;
            letter-spacing: .7px;
        }

        .login-brand-name span { color: var(--login-blue); }

        .login-heading {
            margin: 0 0 7px;
            text-align: center;
            font-size: clamp(27px, 4vw, 31px);
            font-weight: 800;
            letter-spacing: -.5px;
        }

        .login-subheading {
            margin: 0 0 27px;
            color: var(--login-muted);
            text-align: center;
            font-size: 14px;
            line-height: 1.6;
        }

        .login-field { margin-bottom: 19px; }

        .login-label {
            display: block;
            margin-bottom: 8px;
            color: #edf6ff;
            font-size: 13px;
            font-weight: 650;
            letter-spacing: .25px;
        }

        .login-input-wrap { position: relative; }

        .login-input {
            display: block;
            width: 100%;
            min-height: 49px;
            padding: 13px 15px;
            border: 1px solid rgba(207, 229, 255, .28);
            border-radius: 9px;
            outline: none;
            background: rgba(3, 13, 30, .43);
            color: #fff;
            font: inherit;
            font-size: 14px;
            transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
        }

        .login-input::placeholder { color: rgba(220, 235, 250, .62); }

        .login-input:focus {
            border-color: var(--login-blue);
            background: rgba(3, 13, 30, .62);
            box-shadow: 0 0 0 3px rgba(19, 184, 255, .16);
        }

        .login-input.has-toggle { padding-right: 48px; }

        .login-password-toggle {
            position: absolute;
            top: 50%;
            right: 7px;
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            transform: translateY(-50%);
            border: 0;
            border-radius: 7px;
            background: transparent;
            color: #d5e9fb;
            cursor: pointer;
        }

        .login-password-toggle:hover { background: rgba(255, 255, 255, .1); }

        .login-error {
            margin-bottom: 19px;
            padding: 12px 14px;
            border: 1px solid rgba(255, 112, 132, .45);
            border-radius: 9px;
            background: rgba(119, 17, 42, .28);
            color: #ffe1e7;
            font-size: 13px;
            line-height: 1.5;
        }

        .login-submit {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 49px;
            margin-top: 7px;
            border: 1px solid rgba(115, 220, 255, .65);
            border-radius: 9px;
            background: linear-gradient(135deg, #16c5ff, #087ce9);
            color: #fff;
            font-size: 15px;
            font-weight: 800;
            letter-spacing: .2px;
            box-shadow: 0 9px 24px rgba(0, 136, 255, .23);
            transition: transform .2s ease, filter .2s ease, box-shadow .2s ease;
        }

        .login-submit:hover {
            transform: translateY(-1px);
            filter: brightness(1.08);
            color: #fff;
            box-shadow: 0 12px 28px rgba(0, 136, 255, .32);
        }

        .login-submit:focus-visible,
        .login-password-toggle:focus-visible,
        .login-bottom a:focus-visible {
            outline: 2px solid #8be4ff;
            outline-offset: 3px;
        }

        .login-bottom {
            margin-top: 23px;
            color: var(--login-muted);
            text-align: center;
            font-size: 13px;
            line-height: 1.8;
        }

        .login-bottom a {
            color: #73d8ff;
            font-weight: 750;
            text-decoration: none;
        }

        .login-bottom a:hover { color: #fff; text-decoration: underline; }

        .login-home {
            display: block;
            width: fit-content;
            margin: 21px auto 0;
            color: rgba(232, 244, 255, .86);
            font-size: 12px;
            text-decoration: none;
        }

        .login-home:hover { color: #fff; }

        .login-home i { margin-right: 6px; }

        @media (max-width: 480px) {
            .login-scene { padding: 22px 14px; }
            .login-card { padding: 27px 22px; border-radius: 18px; }
            .login-brand { margin-bottom: 22px; }
            .login-brand-name { font-size: 17px; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                scroll-behavior: auto !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>

<body>
    <main class="login-scene">
        <section class="login-card" aria-labelledby="login-heading">
            <!-- Brand: the emblem image is optional; the text brand remains visible if absent. -->
            <div class="login-brand">
                <img src="../assets/images/inferno-legend-emblem.png" alt="" onerror="this.style.display='none'">
                <p class="login-brand-name">INFERNO <span>LEGEND</span></p>
            </div>

            <h1 class="login-heading" id="login-heading">Welcome Back</h1>
            <p class="login-subheading">Sign in to enter the arena and continue your journey.</p>

            <?php if ($error !== "") { ?>
                <div class="login-error" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
                    <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php } ?>

            <form method="POST" action="">
                <div class="login-field">
                    <label class="login-label" for="email">Email address</label>
                    <input
                        class="login-input"
                        type="email"
                        id="email"
                        name="email"
                        placeholder="you@example.com"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        autocomplete="username"
                        required>
                </div>

                <div class="login-field">
                    <label class="login-label" for="password">Password</label>
                    <div class="login-input-wrap">
                        <input
                            class="login-input has-toggle"
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required>
                        <button
                            class="login-password-toggle"
                            type="button"
                            id="toggle-password"
                            aria-label="Show password"
                            aria-pressed="false">
                            <i class="bi bi-eye" id="toggle-password-icon" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <button class="login-submit" type="submit">
                    <i class="bi bi-box-arrow-in-right me-2" aria-hidden="true"></i>Sign In
                </button>
            </form>

            <div class="login-bottom">
                Don't have an account?
                <a href="register.php">Create an account</a>
            </div>

            <a class="login-home" href="../index.php">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>Back to homepage
            </a>
        </section>
    </main>

    <script>
        // Toggle password visibility without affecting the login form submission.
        (function () {
            const toggle = document.getElementById('toggle-password');
            const password = document.getElementById('password');
            const icon = document.getElementById('toggle-password-icon');

            if (!toggle || !password || !icon) {
                return;
            }

            toggle.addEventListener('click', function () {
                const shouldShow = password.type === 'password';
                password.type = shouldShow ? 'text' : 'password';
                icon.className = shouldShow ? 'bi bi-eye-slash' : 'bi bi-eye';
                toggle.setAttribute('aria-label', shouldShow ? 'Hide password' : 'Show password');
                toggle.setAttribute('aria-pressed', shouldShow ? 'true' : 'false');
            });
        })();
    </script>
</body>
</html>
