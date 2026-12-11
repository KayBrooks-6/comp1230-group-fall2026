<?php
$groups = $groups ?? [];
$currentUserId = isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
?>

<section class="card shadow-sm">
  <header class="card-header bg-white d-flex justify-content-between align-items-center">
    <h1 class="h3 mb-0">Available Study Groups</h1>
    <?php if ($currentUserId !== null): ?>
      <a href="<?= e(url('/groups/add')) ?>" class="btn btn-primary btn-sm">Create Group</a>
    <?php endif; ?>
  </header>

  <section class="card-body p-0">
    <?php if (empty($groups)): ?>
      <p class="p-4 mb-0 text-secondary">No study groups available right now.</p>
    <?php else: ?>
      <section class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
          <thead class="table-dark">
            <tr>
              <th scope="col">Course</th>
              <th scope="col">Title</th>
              <th scope="col">When</th>
              <th scope="col">Where</th>
              <th scope="col">Capacity</th>
              <th scope="col">Places left</th>
              <th scope="col">Created by</th>
              <?php if ($currentUserId !== null): ?>
                <th scope="col">Actions</th>
              <?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($groups as $group): ?>
              <?php
              $id = (int) ($group['id'] ?? 0);
              $isOwner = ($currentUserId !== null && (int) ($group['owner_id'] ?? 0) === $currentUserId);
              $placesLeft = max(0, (int) ($group['places_left'] ?? 0));
              $ownerName = (string) ($group['owner_name'] ?? $group['display_name'] ?? '');
              ?>
              <tr>
                <td class="fw-semibold"><?= e((string) ($group['course_code'] ?? '')) ?></td>
                <td>
                  <a href="<?= e(url('/groups/' . $id)) ?>" class="text-decoration-none fw-semibold">
                    <?= e((string) ($group['title'] ?? '')) ?>
                  </a>
                </td>
                <td><?= e((string) ($group['meets_at'] ?? '')) ?></td>
                <td><?= e((string) ($group['location'] ?? '')) ?></td>
                <td><?= (int) ($group['capacity'] ?? 0) ?></td>
                <td><?= $placesLeft ?></td>
                <td><?= e($ownerName) ?></td>

                <?php if ($currentUserId !== null): ?>
                  <td>
                    <?php if ($isOwner): ?>
                      <nav aria-label="Group actions" class="d-inline-flex gap-1">
                        <a href="<?= e(url('/groups/' . $id . '/edit')) ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                        <form action="<?= e(url('/groups/' . $id . '/delete')) ?>" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this group?');">
                          <?= csrfField() ?>
                          <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                        </form>
                      </nav>
                    <?php endif; ?>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </section>
    <?php endif; ?>
  </section>
</section>