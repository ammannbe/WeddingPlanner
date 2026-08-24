<section class="admin-login watercolor-frame">
    <div class="landing-inner reveal-up">
        <p class="eyebrow">Privater Bereich</p>
        <h1>Brautpaar</h1>
        <?php if (!$passwordConfigured): ?>
            <p class="login-hint">Es ist noch kein Passwort hinterlegt. Bitte einmalig in der Datenbank in <code>content_settings</code> unter <code><?= h(Settings::PASSWORD_KEY) ?></code> einen Hash setzen.</p>
        <?php endif; ?>
        <form class="login-card" action="/brautpaar" method="post">
            <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
            <label for="couple-password">Passwort</label>
            <div class="input-action">
                <input id="couple-password" name="password" type="password" required autocomplete="current-password">
                <button class="button button-primary" type="submit">Anmelden</button>
            </div>
        </form>
        <a class="couple-link" href="/">Zur Hochzeitsseite</a>
    </div>
</section>
