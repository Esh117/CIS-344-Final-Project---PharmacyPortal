<?php $pageTitle='Add User'; include __DIR__.'/_header.php'; ?>
<section class="panel"><h2>Create a User</h2>
<?php if (isset($_GET['created'])): ?><p class="notice">User created successfully. New user ID: <?= htmlspecialchars((string)$_GET['created'],ENT_QUOTES,'UTF-8') ?></p><?php endif; ?>
<form method="post" action="index.php?action=addUser"><label for="user_name">Username</label><input id="user_name" name="user_name" maxlength="45" required><label for="contact_info">Contact information</label><input id="contact_info" name="contact_info" maxlength="120" placeholder="Fictional email or phone"><label for="user_type">User role</label><select id="user_type" name="user_type"><option value="patient">Patient</option><option value="pharmacist">Pharmacist</option></select><button type="submit">Create User</button></form></section>
<?php include __DIR__.'/_footer.php'; ?>
