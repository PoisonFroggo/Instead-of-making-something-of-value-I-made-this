
<?php require_once(__DIR__ . '/../../Config/bootstrap.php'); ?>
<?php include(HEADER1); ?>
<?php
    $usernameError = $usernameError ?? "";
    $passwordError = $passwordError ?? "";
    $loginError = $loginError ?? "";
    $username = $username ?? "";
?>

<header>
    <h1>LOGIN</h1>
</header>
<main>
    <nav>
        <p><a href=".?action=account_login">Login</a></p>
        <p><a href=".?action=account_register">Register</a></p>
        <p><a href=".?action=admin_login">Admin</a></p>
    </nav>
    <div1>
    <form action="." method="post">
        <input type="hidden" name="action" value="login">

        <label for="username">
            Username
        </label>

        <input
            type="text"
            id="username"
            name="username"
            value="<?= htmlspecialchars($username) ?>">

        <?php if (!empty($usernameError)): ?>
            <span style="color:red;"><?= $usernameError ?></span>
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
            <span style="color:red;"><?= $passwordError ?></span>
        <?php endif; ?>

        <br><br>
            <?php if (!empty($loginError)): ?>
                <p style="color:red;"><?= $loginError ?></p>
            <?php endif; ?>
        <button type="submit">
            Login
        </button>

    </form>
    </div1>
</main>

<?php include(FOOTER1); ?>