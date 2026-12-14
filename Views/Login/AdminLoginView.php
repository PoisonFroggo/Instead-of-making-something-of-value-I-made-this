<?php require_once(__DIR__ . '/../../Config/bootstrap.php'); ?>
<?php include(HEADER1); ?>
<?php
    $loginError = $loginError ?? "";
    $loginMessage = $loginMessage ?? "";
    $username = $username ?? "";
?>

<header>
    <h1>ADMIN LOGIN</h1>
</header>
<main>
    <nav>
        <p><a href=".?action=account_login">User login</a></p>
        <p><a href=".?action=admin_login">Admin login</a></p>
        <p><a href=".?action=admin_register">Create admin</a></p>
    </nav>
    <div1>
    <form action="." method="post" autocomplete="off">
        <input type="hidden" name="action" value="admin_login_submit">

        <?php if (!empty($loginMessage)): ?>
            <p style="color:green;"><?= htmlspecialchars($loginMessage) ?></p>
        <?php endif; ?>

        <label for="username">Admin username</label>
        <input type="text" id="username" name="username" maxlength="50" required
            autocomplete="username" value="<?= htmlspecialchars($username) ?>">

        <br><br>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" maxlength="72" required
            autocomplete="current-password">

        <br><br>
        <?php if (!empty($loginError)): ?>
            <p style="color:red;"><?= htmlspecialchars($loginError) ?></p>
        <?php endif; ?>
        <button type="submit">Log in as admin</button>
    </form>
    </div1>
</main>

<?php include(FOOTER1); ?>
