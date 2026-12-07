<?php
/**
 * views/security_2fa.php
 * Expects: $user (UserModel), $errors (array), $csrfToken (string),
 *          $setup (array|null) -> ['secret' => string, 'uri' => string] when 2FA is disabled
 */
ob_start();
?>
<div class="container wide">
    <h1>Two-factor authentication</h1>

    <?php if (!empty($_GET['updated'])): ?>
        <div class="alert alert-success">Your two-factor settings were updated.</div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <?php foreach ($errors as $error): ?>
                <div><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($user->getTwoFactorEnabled()): ?>

        <p><span class="badge badge-user">2FA enabled</span></p>
        <p style="font-size:14px;">
            A code from your authenticator app is required each time you log in.
            To disable it, confirm your password.
        </p>

        <form method="POST" action="index.php?action=security_2fa">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="do" value="disable">

            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">

            <button type="submit">Disable two-factor authentication</button>
        </form>

    <?php else: ?>

        <p><span class="badge badge-admin">2FA disabled</span></p>
        <ol style="font-size:14px; line-height:1.7;">
            <li>Install an authenticator app (Google Authenticator, Microsoft Authenticator, Aegis...).</li>
            <li>Add a new account with <strong>manual entry</strong> using this key (time-based):</li>
        </ol>

        <table>
            <tr>
                <th>Secret key</th>
                <td><code><?= htmlspecialchars(trim(chunk_split($setup['secret'], 4, ' ')), ENT_QUOTES, 'UTF-8') ?></code></td>
            </tr>
            <tr>
                <th>Account</th>
                <td><?= htmlspecialchars($user->getEmail(), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
            <tr>
                <th>One-tap link (mobile)</th>
                <td><a href="<?= htmlspecialchars($setup['uri'], ENT_QUOTES, 'UTF-8') ?>">Open in my authenticator app</a></td>
            </tr>
        </table>

        <p style="font-size:14px;">3. Enter the 6-digit code shown by the app to confirm:</p>

        <form method="POST" action="index.php?action=security_2fa">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="do" value="enable">

            <label for="code">Verification code</label>
            <input type="text" id="code" name="code" required
                   inputmode="numeric" pattern="[0-9]{6}" maxlength="6"
                   autocomplete="one-time-code">

            <button type="submit">Enable two-factor authentication</button>
        </form>

    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
$title = 'Security - MyApp';
require __DIR__ . '/layout.php';
