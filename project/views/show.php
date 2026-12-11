<?php
$group = $group ?? [];
$members = $members ?? [];
$currentUserId = $currentUserId ?? null;
$isOwner = (bool) ($isOwner ?? false);
$isMember = (bool) ($isMember ?? false);
$placesLeft = max(0, (int) ($placesLeft ?? 0));
$success = $success ?? null;
$error = $error ?? null;
$groupId = (int) ($group['id'] ?? 0);
$ownerName = (string) ($group['owner_name'] ?? $group['display_name'] ?? '');
?>

<main class="container py-2">
    <article class="card shadow-sm mb-4">
        <header class="card-header bg-white">
            <h1 class="h3 mb-1"><?= e((string) ($group['title'] ?? '')) ?></h1>
            <p class="mb-0 text-secondary"><strong>Course:</strong> <?= e((string) ($group['course_code'] ?? '')) ?></p>
        </header>

        <section class="card-body">
            <p class="mb-3"><?= e((string) ($group['description'] ?? '')) ?></p>

            <ul class="list-group list-group-flush mb-4">
                <li class="list-group-item px-0"><strong>Owner:</strong> <?= e($ownerName) ?></li>
                <li class="list-group-item px-0"><strong>Time:</strong> <?= e((string) ($group['meets_at'] ?? '')) ?></li>
                <li class="list-group-item px-0"><strong>Place:</strong> <?= e((string) ($group['location'] ?? '')) ?></li>
                <li class="list-group-item px-0"><strong>Capacity:</strong> <?= (int) ($group['capacity'] ?? 0) ?></li>
                <li class="list-group-item px-0"><strong>Places left:</strong> <?= $placesLeft ?></li>
            </ul>

            <section aria-labelledby="members-heading" class="mb-4">
                <h2 id="members-heading" class="h5">Members List</h2>
                <?php if (empty($members)): ?>
                    <p class="text-secondary mb-0">No members</p>
                <?php else: ?>
                    <ul class="list-group">
                        <?php foreach ($members as $member): ?>
                            <li class="list-group-item"><?= e((string) ($member['display_name'] ?? '')) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>

            <?php if (!empty($success)): ?>
                <p class="alert alert-success" role="status"><?= e((string) $success) ?></p>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <p class="error alert alert-danger" role="alert"><?= e((string) $error) ?></p>
            <?php endif; ?>

            <section aria-label="Membership actions">
                <?php if ($currentUserId !== null): ?>
                    <?php if ($isOwner): ?>
                        <p class="mb-0 text-secondary"><strong>Owner of the group</strong></p>
                    <?php elseif ($isMember): ?>
                        <form action="<?= e(url('/groups/' . $groupId . '/leave')) ?>" method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <button type="submit" class="btn btn-warning">Leave</button>
                        </form>
                    <?php elseif ($placesLeft > 0): ?>
                        <form action="<?= e(url('/groups/' . $groupId . '/join')) ?>" method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <button type="submit" class="btn btn-success">Join</button>
                        </form>
                    <?php else: ?>
                        <p class="error alert alert-danger mb-0" role="alert">This study group is full.</p>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="mb-0"><a href="<?= e(url('/login')) ?>" class="btn btn-primary btn-sm">Log in</a></p>
                <?php endif; ?>
            </section>
        </section>
    </article>
</main>