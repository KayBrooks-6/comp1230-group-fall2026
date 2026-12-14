<?php
$username = (string) ($username ?? '');
$error = $error ?? null;
$errors = $errors ?? [];
if (is_string($error) && $error !== '') {
    array_unshift($errors, $error);
}
?>

<main class="container py-2" style="max-width: 480px;">
    <section class="card shadow-sm">
        <header class="card-header bg-white">
            <h1 class="h3 mb-0">Login</h1>
        </header>

        <section class="card-body">
            <aside class="alert alert-secondary small" aria-label="Test accounts">
                <p class="fw-bold mb-1">Test Accounts:</p>
                <p class="mb-1">Username: <code>tester1</code> | Password: <code>Study-1230</code></p>
                <p class="mb-0">Username: <code>tester2</code> | Password: <code>Study-1230</code></p>
            </aside>

            <?php if (!empty($errors)): ?>
                <section class="error alert alert-danger py-2" role="alert">
                    <?php foreach ($errors as $err): ?>
                        <?php if (is_string($err)): ?>
                            <p class="mb-0"><?= e($err) ?></p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>

            <form action="<?= e(url('/login')) ?>" method="POST">
                <?= csrfField() ?>

                <p class="mb-3">
                    <label for="username" class="form-label">Username:</label>
                    <input
                        type="text"
                        id="username"
                        name="username"
                        class="form-control"
                        value="<?= e($username) ?>"
                        required
                    >
                </p>

                <p class="mb-3">
                    <label for="password" class="form-label">Password:</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        required
                    >
                </p>
                <button type="submit" class="btn btn-primary w-100">Log In</button>
            </form>
            
            <p class="mt-3 mb-0 text-center text-secondary">
                Don't have an account?
                <a href="<?= e(url('/register')) ?>" class="ms-1">Register here</a>
            </p>
        </section>
    </section>
</main>