<?php
// src/Controllers/GroupController.php

namespace App\Controllers;

use App\Models\GroupModel;
use App\View;

class GroupController
{
    public function __construct(
        private GroupModel $groups,
        private View $view
    ) {}

    // GET /
    public function index(): void
    {
        $groups = $this->groups->allWithPlacesLeft();

        $this->view->show('index', [
            'title'  => 'Study Groups',
            'groups' => $groups,
        ]);
    }

    // GET /groups/add
    public function createForm(): void
    {
        if (!isset($_SESSION['user']['id'])) {
            redirect('/login');
        }

        $this->view->show('group', [
            'title' => 'Create Study Group',
        ]);
    }

    // POST /groups/add
    public function create(): void
    {
        if (!isset($_SESSION['user']['id'])) {
            redirect('/login');
        }

        $errors = $this->groups->validate($_POST);
        if ($errors !== []) {
            $this->view->show('group', [
                'title'  => 'Create Study Group',
                'errors' => $errors,
                'old'    => $_POST,
            ]);
            return;
        }

        $this->groups->create((int) $_SESSION['user']['id'], $_POST);
        $_SESSION['success'] = 'Study group created.';
        redirect('/');
    }

    // GET /groups/{id}
    public function show(int $id): void
    {
        $group = $this->groups->findWithOwnerAndCounts($id);
        if (!$group) {
            notFound('Group not found.');
        }

        $members = $this->groups->members($id);
        $currentUserId = isset($_SESSION['user']['id']) ? (int) $_SESSION['user']['id'] : null;
        $isOwner = $currentUserId !== null && (int) $group['owner_id'] === $currentUserId;
        $isMember = $currentUserId !== null && $this->groups->isMember($id, $currentUserId);
        $placesLeft = max(0, (int) $group['places_left']);

        $success = $_SESSION['success'] ?? null;
        $error = $_SESSION['error'] ?? null;
        unset($_SESSION['success'], $_SESSION['error']);

        $this->view->show('show', [
            'title'         => $group['title'] . ' - Study Group',
            'group'         => $group,
            'members'       => $members,
            'currentUserId' => $currentUserId,
            'isOwner'       => $isOwner,
            'isMember'      => $isMember,
            'placesLeft'    => $placesLeft,
            'success'       => $success,
            'error'         => $error,
        ]);
    }

    // GET /groups/{id}/edit
    public function editForm(int $id): void
    {
        if (!isset($_SESSION['user']['id'])) {
            redirect('/login');
        }

        $group = $this->groups->findWithOwnerAndCounts($id);
        if (!$group) {
            notFound('Group not found.');
        }

        if ((int) $group['owner_id'] !== (int) $_SESSION['user']['id']) {
            http_response_code(403);
            exit('You can only edit your own study groups.');
        }

        $this->view->show('group-edit', [
            'title' => 'Edit Study Group',
            'group' => $group,
        ]);
    }

    // POST /groups/{id}/edit
    public function update(int $id): void
    {
        if (!isset($_SESSION['user']['id'])) {
            redirect('/login');
        }

        $group = $this->groups->findWithOwnerAndCounts($id);
        if (!$group) {
            notFound('Group not found.');
        }

        $userId = (int) $_SESSION['user']['id'];
        if ((int) $group['owner_id'] !== $userId) {
            http_response_code(403);
            exit('You can only edit your own study groups.');
        }

        $errors = $this->groups->validate($_POST);
        if ($errors !== []) {
            $this->view->show('group-edit', [
                'title'  => 'Edit Study Group',
                'group'  => array_merge($group, $_POST),
                'errors' => $errors,
            ]);
            return;
        }

        $this->groups->update($id, $userId, $_POST);
        $_SESSION['success'] = 'Study group updated.';
        redirect('/');
    }

    // POST /groups/{id}/delete
    public function delete(int $id): void
    {
        if (!isset($_SESSION['user']['id'])) {
            redirect('/login');
        }

        $group = $this->groups->findWithOwnerAndCounts($id);
        if (!$group) {
            notFound('Group not found.');
        }

        $userId = (int) $_SESSION['user']['id'];
        if ((int) $group['owner_id'] !== $userId) {
            http_response_code(403);
            exit('You can only delete your own study groups.');
        }

        $this->groups->delete($id, $userId);
        $_SESSION['success'] = 'Study group deleted.';
        redirect('/');
    }

    // POST /groups/{id}/join
    public function join(int $id): void
    {
        if (!isset($_SESSION['user']['id'])) {
            redirect('/login');
        }

        $group = $this->groups->findWithOwnerAndCounts($id);
        if (!$group) {
            notFound('Group not found.');
        }

        $userId = (int) $_SESSION['user']['id'];
        $placesLeft = (int) $group['places_left'];

        if ($this->groups->isMember($id, $userId)) {
            redirect('/groups/' . $id);
        }

        if ($placesLeft <= 0) {
            $_SESSION['error'] = 'This study group is full.';
            redirect('/groups/' . $id);
        }

        $this->groups->addMember($id, $userId);
        $_SESSION['success'] = 'You joined the study group.';
        redirect('/groups/' . $id);
    }

    // POST /groups/{id}/leave
    public function leave(int $id): void
    {
        if (!isset($_SESSION['user']['id'])) {
            redirect('/login');
        }

        $group = $this->groups->findWithOwnerAndCounts($id);
        if (!$group) {
            notFound('Group not found.');
        }

        $userId = (int) $_SESSION['user']['id'];
        if ((int) $group['owner_id'] !== $userId && $this->groups->isMember($id, $userId)) {
            $this->groups->removeMember($id, $userId);
            $_SESSION['success'] = 'You left the study group.';
        }

        redirect('/groups/' . $id);
    }

    // GET /groups/{id}/members.csv
    public function membersCsv(int $id): void
    {
        if (!isset($_SESSION['user']['id'])) {
            redirect('/login');
        }

        $group = $this->groups->findWithOwnerAndCounts($id);
        if (!$group) {
            notFound('Group not found.');
        }

        $userId = (int) $_SESSION['user']['id'];
        if ((int) $group['owner_id'] !== $userId) {
            http_response_code(403);
            exit('You can only change your own study groups.');
        }

        $rows = $this->groups->membersWithJoinedAt($id);

        http_response_code(200);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="group-' . $id . '-members.csv"');

        $out = fopen('php://output', 'w');
        fputcsv($out, ['display_name', 'joined_at']);

        foreach ($rows as $row) {
            fputcsv($out, [
                (string) $row['display_name'],
                (string) $row['joined_at'],
            ]);
        }

        fclose($out);
        exit;
    }

    // GET /my-groups
    public function myGroups(): void
    {
        if (!isset($_SESSION['user']['id'])) {
            redirect('/login');
        }

        $userId = (int) $_SESSION['user']['id'];
        $allGroups = $this->groups->allWithPlacesLeft();

        $ownedGroups = array_values(array_filter(
            $allGroups,
            static fn(array $g): bool => (int) ($g['owner_id'] ?? 0) === $userId
        ));

        $joinedGroups = array_values(array_filter(
            $allGroups,
            fn(array $g): bool => (int) ($g['owner_id'] ?? 0) !== $userId
                && $this->groups->isMember((int) ($g['id'] ?? 0), $userId)
        ));

        $this->view->show('my-groups', [
            'title'        => 'My Study Groups',
            'ownedGroups'  => $ownedGroups,
            'joinedGroups' => $joinedGroups,
        ]);
    }

    // GET /api/groups/upcoming
    public function upcomingJson(): void
    {
        $rows = $this->groups->upcoming();
        $data = [];

        foreach ($rows as $row) {
            $data[] = [
                'id'          => (int) $row['id'],
                'course_code' => (string) $row['course_code'],
                'title'       => (string) $row['title'],
                'meets_at'    => (string) $row['meets_at'],
                'location'    => (string) $row['location'],
                'capacity'    => (int) $row['capacity'],
                'places_left' => max(0, (int) $row['places_left']),
                'owner'       => (string) $row['owner'],
            ];
        }

        http_response_code(200);
        header('Content-Type: application/json');
        echo json_encode(['data' => $data]);
        exit;
    }
}
