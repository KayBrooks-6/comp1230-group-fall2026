<?php
$fields = $fields ?? [
    'username'     => '',
    'display_name' => '',
];
$errors = $errors ?? [];
?>

<main class="container py-2" style="max-width: 520px;">
    <article class="card shadow-sm">
        <header class="card-header bg-white">
            <h1 class="h3 mb-0">Register</h1>
        </header>

        <section class="card-body">
            <?php if (!empty($errors)): ?>
                <aside class="error alert alert-danger py-2" role="alert">
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e((string) $err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </aside>
            <?php endif; ?>

            <form action="<?= e(url('/register')) ?>" method="POST">
                <?= csrfField() ?>

                <section class="mb-3">
                    <label for="username" class="form-label">Username:</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control"
                        value="<?= e((string) ($fields['username'] ?? '')) ?>"
                        minlength="3"
                        maxlength="20"
                        pattern="[a-z0-9_]+"
                        required
                    >
                </section>

                <section class="mb-3">
                    <label for="display_name" class="form-label">Display Name:</label>
                    <input
                        type="text"
                        id="display_name"
                        name="display_name"
                        class="form-control"
                        value="<?= e((string) ($fields['display_name'] ?? '')) ?>"
                        maxlength="50"
                        required
                    >
                </section>

                <section class="mb-3">
                    <label for="password" class="form-label">Password:</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        minlength="8"
                        required
                    >
                </section>

                <section class="mb-3">
                    <label for="password_confirm" class="form-label">Confirm Password:</label>
                    <input
                        type="password"
                        id="password_confirm"
                        name="password_confirm"
                        class="form-control"
                        minlength="8"
                        required
                    >
                </section>

                <button type="submit" class="btn btn-primary w-100">Submit</button>
            </form>
        </section>
    </article>
</main>