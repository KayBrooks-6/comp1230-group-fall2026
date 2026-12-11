<?php
$errors = $errors ?? [];
$group = $group ?? [];
$id = (int) ($group['id'] ?? 0);
$courseCode = (string) ($group['course_code'] ?? '');
$titleValue = (string) ($group['title'] ?? '');
$description = (string) ($group['description'] ?? '');
$meetsAtRaw = (string) ($group['meets_at'] ?? '');
$meetsAt = str_contains($meetsAtRaw, 'T')
    ? substr($meetsAtRaw, 0, 16)
    : str_replace(' ', 'T', substr($meetsAtRaw, 0, 16));
$location = (string) ($group['location'] ?? '');
$capacity = (string) ($group['capacity'] ?? '');
?>

<main class="container py-2" style="max-width: 680px;">
    <article class="card shadow-sm">
        <header class="card-header bg-white">
            <h1 class="h3 mb-0">Edit Study Group</h1>
        </header>

        <section class="card-body">
            <?php if (!empty($errors)): ?>
                <section class="error alert alert-danger" role="alert">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e((string) $err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>

            <form action="<?= e(url('/groups/' . $id . '/edit')) ?>" method="POST">
                <?= csrfField() ?>

                <p class="mb-3">
                    <label for="course_code" class="form-label">Course Code:</label>
                    <input type="text" id="course_code" name="course_code" class="form-control" maxlength="8" value="<?= e($courseCode) ?>" required>
                </p>

                <p class="mb-3">
                    <label for="title" class="form-label">Title:</label>
                    <input type="text" id="title" name="title" class="form-control" minlength="3" maxlength="80" value="<?= e($titleValue) ?>" required>
                </p>

                <p class="mb-3">
                    <label for="description" class="form-label">Description:</label>
                    <textarea id="description" name="description" class="form-control" maxlength="1000" rows="5" required><?= e($description) ?></textarea>
                </p>

                <p class="mb-3">
                    <label for="meets_at" class="form-label">Meeting Date and Time:</label>
                    <input type="datetime-local" id="meets_at" name="meets_at" class="form-control" value="<?= e($meetsAt) ?>" required>
                </p>

                <p class="mb-3">
                    <label for="location" class="form-label">Location:</label>
                    <input type="text" id="location" name="location" class="form-control" maxlength="80" value="<?= e($location) ?>" required>
                </p>

                <p class="mb-4">
                    <label for="capacity" class="form-label">Capacity:</label>
                    <input type="number" id="capacity" name="capacity" class="form-control" min="2" max="10" step="1" value="<?= e($capacity) ?>" required>
                </p>

                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="<?= e(url('/')) ?>" class="btn btn-outline-secondary ms-2">Cancel</a>
            </form>
        </section>
    </article>
</main>