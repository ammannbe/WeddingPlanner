<section class="page-heading reveal-up">
    <p class="eyebrow">Brautpaar-Bereich</p>
    <h1>Anmeldungen</h1>
    <p><a class="button button-secondary" href="/brautpaar/anmeldungen.csv">CSV exportieren</a></p>
</section>

<section class="table-wrap reveal-up">
    <table>
        <thead><tr><th>Haushalt / Person</th><th>Teilnahme</th><th>Menü</th><th>Allergene</th><th>Bemerkung</th><th>Eingang</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><strong><?= h($row['group_name']) ?></strong><br><span><?= h($row['guest_name']) ?></span></td>
                <td><?= $row['attendance'] === 'yes' ? 'Ja' : 'Nein' ?></td>
                <td><?= $row['menu_choice'] === 'meat' ? 'Fleisch' : ($row['menu_choice'] === 'vegetarian' ? 'Vegetarisch' : '–') ?></td>
                <td><?= $row['allergens'] ? nl2br(h($row['allergens'])) : '–' ?></td>
                <td><?= $row['note'] ? nl2br(h($row['note'])) : '–' ?></td>
                <td><?= h($row['submitted_at']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6">Noch keine Antworten vorhanden.</td></tr><?php endif; ?>
        </tbody>
    </table>
</section>

<?php if ($pendingGroups): ?>
<section class="notice-card reveal-up">
    <h2>Noch offen (<?= count($pendingGroups) ?>)</h2>
    <p><?= h(implode(' · ', array_column($pendingGroups, 'display_name'))) ?></p>
</section>
<?php endif; ?>
