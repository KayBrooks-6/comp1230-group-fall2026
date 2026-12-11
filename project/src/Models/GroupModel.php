<?php
// src/Models/GroupModel.php

namespace App\Models;

use PDO;

class GroupModel
{
    public function __construct(private PDO $pdo) {}

    public function allWithPlacesLeft(): array
    {
        $stmt = $this->pdo->query("
            SELECT
                study_groups.*,
                users.display_name AS owner_name,
                COUNT(memberships.user_id) AS member_count,
                (study_groups.capacity - COUNT(memberships.user_id)) AS places_left
            FROM study_groups
            LEFT JOIN users ON study_groups.owner_id = users.id
            LEFT JOIN memberships ON study_groups.id = memberships.group_id
            GROUP BY
                study_groups.id,
                users.display_name
            ORDER BY study_groups.meets_at ASC, study_groups.id ASC
        ");

        return $stmt->fetchAll();
    }

    public function findWithOwnerAndCounts(int $groupId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
                study_groups.*,
                users.display_name AS owner_name,
                COUNT(memberships.user_id) AS member_count,
                (study_groups.capacity - COUNT(memberships.user_id)) AS places_left
            FROM study_groups
            LEFT JOIN users ON study_groups.owner_id = users.id
            LEFT JOIN memberships ON study_groups.id = memberships.group_id
            WHERE study_groups.id = ?
            GROUP BY study_groups.id, users.display_name
        ");
        $stmt->execute([$groupId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function members(int $groupId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT users.display_name
            FROM memberships
            JOIN users ON memberships.user_id = users.id
            WHERE memberships.group_id = ?
            ORDER BY users.display_name ASC
        ");
        $stmt->execute([$groupId]);

        return $stmt->fetchAll();
    }

    public function membersWithJoinedAt(int $groupId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT users.display_name, memberships.joined_at
            FROM memberships
            JOIN users ON memberships.user_id = users.id
            WHERE memberships.group_id = ?
            ORDER BY memberships.joined_at ASC, users.display_name ASC
        ");
        $stmt->execute([$groupId]);

        return $stmt->fetchAll();
    }

    public function isMember(int $groupId, int $userId): bool
    {
        $stmt = $this->pdo->prepare("
            SELECT 1
            FROM memberships
            WHERE group_id = ? AND user_id = ?
            LIMIT 1
        ");
        $stmt->execute([$groupId, $userId]);

        return (bool) $stmt->fetchColumn();
    }

    public function validate(array $input): array
    {
        $errors = [];

        $courseCode = trim((string) ($input['course_code'] ?? ''));
        $title      = trim((string) ($input['title'] ?? ''));
        $meetsAt    = trim((string) ($input['meets_at'] ?? ''));
        $location   = trim((string) ($input['location'] ?? ''));
        $capacity   = filter_var($input['capacity'] ?? null, FILTER_VALIDATE_INT);

        if ($courseCode === '') {
            $errors['course_code'] = 'Course code is required.';
        }
        if ($title === '') {
            $errors['title'] = 'Title is required.';
        }
        if ($meetsAt === '') {
            $errors['meets_at'] = 'Meeting time is required.';
        }
        if ($location === '') {
            $errors['location'] = 'Location is required.';
        }
        if ($capacity === false || $capacity < 1) {
            $errors['capacity'] = 'Capacity must be at least 1.';
        }

        return $errors;
    }

    public function create(int $ownerId, array $data): int
    {
        $this->pdo->beginTransaction();

        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO study_groups (owner_id, course_code, title, description, meets_at, location, capacity)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $ownerId,
                trim((string) $data['course_code']),
                trim((string) $data['title']),
                trim((string) ($data['description'] ?? '')),
                trim((string) $data['meets_at']),
                trim((string) $data['location']),
                (int) $data['capacity'],
            ]);

            $groupId = (int) $this->pdo->lastInsertId();

            $memberStmt = $this->pdo->prepare("
                INSERT INTO memberships (user_id, group_id)
                VALUES (?, ?)
            ");
            $memberStmt->execute([$ownerId, $groupId]);

            $this->pdo->commit();
            return $groupId;
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $groupId, int $ownerId, array $data): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE study_groups
            SET course_code = ?, title = ?, description = ?, meets_at = ?, location = ?, capacity = ?
            WHERE id = ? AND owner_id = ?
        ");

        return $stmt->execute([
            trim((string) $data['course_code']),
            trim((string) $data['title']),
            trim((string) ($data['description'] ?? '')),
            trim((string) $data['meets_at']),
            trim((string) $data['location']),
            (int) $data['capacity'],
            $groupId,
            $ownerId,
        ]);
    }

    public function delete(int $groupId, int $ownerId): bool
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM study_groups
            WHERE id = ? AND owner_id = ?
        ");

        return $stmt->execute([$groupId, $ownerId]);
    }

    public function addMember(int $groupId, int $userId): bool
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO memberships (user_id, group_id)
            VALUES (?, ?)
        ");

        return $stmt->execute([$userId, $groupId]);
    }

    public function removeMember(int $groupId, int $userId): bool
    {
        $stmt = $this->pdo->prepare("
            DELETE FROM memberships
            WHERE group_id = ? AND user_id = ?
        ");

        return $stmt->execute([$groupId, $userId]);
    }

    public function upcoming(): array
    {
        $stmt = $this->pdo->query("
            SELECT
                study_groups.id,
                study_groups.course_code,
                study_groups.title,
                study_groups.meets_at,
                study_groups.location,
                study_groups.capacity,
                (study_groups.capacity - COUNT(memberships.user_id)) AS places_left,
                users.display_name AS owner
            FROM study_groups
            JOIN users ON study_groups.owner_id = users.id
            LEFT JOIN memberships ON study_groups.id = memberships.group_id
            WHERE study_groups.meets_at > NOW()
            GROUP BY
                study_groups.id,
                study_groups.course_code,
                study_groups.title,
                study_groups.meets_at,
                study_groups.location,
                study_groups.capacity,
                users.display_name
            ORDER BY study_groups.meets_at ASC
        ");

        return $stmt->fetchAll();
    }
}
