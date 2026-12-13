<?php require_once(__DIR__ . '/../../Config/bootstrap.php'); ?>
<?php include(HEADER1); ?>

<?php
$usernameError = $usernameError ?? "";
$passwordError = $passwordError ?? "";
$registerError = $registerError ?? "";
$username = $username ?? "";
?>

<header>
<h1>REGISTER</h1>
</header>

<main>
    <nav>
        <p><a href=".?action=account_login">Login</a></p>
        <p><a href=".?action=account_register">Register</a></p>
        <p><a href=".?action=banking">BANK</a></p>
    </nav>

    <div1>
    <form action="." method="post">

        <input type="hidden" name="action" value="register">

        <label for="username">
            Username
        </label>

        <input
            type="text"
            id="username"
            name="username"
            value="<?= htmlspecialchars($username) ?>">

        <?php if (!empty($usernameError)): ?>
            <span style="color:red;">
                <?= htmlspecialchars($usernameError) ?>
            </span>
        <?php endif; ?>

        <?php if (!empty($registerError)): ?>
            <span style="color:red;">
                <?= htmlspecialchars($registerError) ?>
            </span>
        <?php endif; ?>

        <br><br>

        <label for="password">
            Password
        </label>

        <input
            type="password"
            id="password"
            name="password">

        <?php if (!empty($passwordError)): ?>
            <span style="color:red;">
                <?= htmlspecialchars($passwordError) ?>
            </span>
        <?php endif; ?>

        <br><br>

        <button type="submit">
            Register
        </button>

    </form>
    </div1>
</main>

<?php include(FOOTER1); ?>