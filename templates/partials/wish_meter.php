<?php

declare(strict_types=1);

/** @var int $count Households that picked this wish. */
/** @var int|null $limit Maximum number of households, null = unlimited. */
/** @var int $percent Fill level 0-100. */
/** @var bool $full */
?>
<div class="wish-meter<?= $full ? ' is-full' : '' ?><?= $limit === null ? ' is-unlimited' : '' ?>">
    <?php if ($limit !== null): ?>
    <div class="wish-meter-track" role="progressbar" aria-label="Vergebene Plätze" aria-valuemin="0" aria-valuemax="<?= (int) $limit ?>" aria-valuenow="<?= (int) min($count, $limit) ?>" aria-valuetext="<?= h(household_label($count, $limit)) ?>">
        <span class="wish-meter-fill" style="width: <?= (int) $percent ?>%"></span>
    </div>
    <?php endif; ?>
    <p class="reservation-capacity"><?= h(household_label($count, $limit)) ?><?= $full ? ' · vergeben' : '' ?></p>
</div>
