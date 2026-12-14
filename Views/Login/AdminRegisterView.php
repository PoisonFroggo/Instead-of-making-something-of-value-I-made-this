<?php require_once(__DIR__ . '/../../Config/bootstrap.php'); ?>
<?php include(HEADER1); ?>
<?php
    $registerError = $registerError ?? "";
    $username = $username ?? "";
?>

<header>
    <h1>CREATE ADMIN</h1>
</header>
<main>
    <nav>
        <p><a href=".?action=account_login">User login</a></p>
        <p><a href=".?action=admin_login">Admin login</a></p>
        <p><a href=".?action=admin_register">Create admin</a></p>
    </nav>
    <div1>
    <form action="." method="post" autocomplete="off">
        <input type="hidden" name="action" value="admin_register_submit">

        <label for="registration_key">Admin registration key</label>
        <input type="password" id="registration_key" name="registration_key" required
            autocomplete="off">

        <br><br>

        <label for="username">Admin username</label>
        <input type="text" id="username" name="username" maxlength="50" required
            pattern="[A-Za-z0-9_.\-]{3,50}" autocomplete="username"
            value="<?= htmlspecialchars($username) ?>">

        <br><br>

        <label for="password">Password (12+ characters)</label>
        <input type="password" id="password" name="password" minlength="12" maxlength="72" required
            autocomplete="new-password">

        <br><br>

        <label for="confirm_password">Confirm password</label>
        <input type="password" id="confirm_password" name="confirm_password" minlength="12" maxlength="72"
            required autocomplete="new-password">

        <br><br>
        <?php if (!empty($registerError)): ?>
            <p style="color:red;"><?= htmlspecialchars($registerError) ?></p>
        <?php endif; ?>
        <button type="submit">Create admin account</button>
    </form>
    </div1>
</main>

<?php include(FOOTER1); ?>
