<?php
$ownedGroups = $ownedGroups ?? [];
$joinedGroups = $joinedGroups ?? [];
?>

<main class="container py-2">
    <h1 class="h3 mb-4">My Study Groups Dashboard</h1>

    <section class="mb-4" aria-labelledby="owned-groups-heading">
        <article class="card shadow-sm">
            <header class="card-header bg-white">
                <h2 id="owned-groups-heading" class="h5 mb-0">Groups I Own</h2>
            </header>
            <section class="card-body">
                <?php if (empty($ownedGroups)): ?>
                    <p class="mb-0 text-secondary">You don't own any study groups yet.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($ownedGroups as $g): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <a href="<?= e(url('/groups/' . (int) ($g['id'] ?? 0))) ?>" class="text-decoration-none fw-semibold">
                                    <?= e((string) ($g['title'] ?? '')) ?>
                                </a>
                                <strong class="text-secondary"><?= e((string) ($g['course_code'] ?? '')) ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </article>
    </section>

    <section aria-labelledby="joined-groups-heading">
        <article class="card shadow-sm">
            <header class="card-header bg-white">
                <h2 id="joined-groups-heading" class="h5 mb-0">Groups I Joined</h2>
            </header>
            <section class="card-body">
                <?php if (empty($joinedGroups)): ?>
                    <p class="mb-0 text-secondary">You haven't joined any study groups yet.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($joinedGroups as $g): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <a href="<?= e(url('/groups/' . (int) ($g['id'] ?? 0))) ?>" class="text-decoration-none fw-semibold">
                                    <?= e((string) ($g['title'] ?? '')) ?>
                                </a>
                                <strong class="text-secondary"><?= e((string) ($g['course_code'] ?? '')) ?></strong>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </article>
    </section>
</main>