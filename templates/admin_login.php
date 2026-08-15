<section class="admin-login watercolor-frame">
    <div class="login-card reveal-up">
        <p class="eyebrow">Privater Bereich</p>
        <h1>Brautpaar</h1>
        <form action="/brautpaar" method="post">
            <input type="hidden" name="_csrf" value="<?= h(Csrf::token()) ?>">
            <label for="couple-password">Passwort</label>
            <input id="couple-password" name="password" type="password" required autocomplete="current-password">
            <button class="button button-primary" type="submit">Anmelden</button>
        </form>
        <a class="couple-link" href="/">Zur Hochzeitsseite</a>
    </div>
</section>
