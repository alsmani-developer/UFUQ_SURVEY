<?php

final class SurveyService
{
    public static function brands(bool $activeOnly = true): array
    {
        $sql = 'SELECT * FROM brands';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY sort_order, id';
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function regions(bool $activeOnly = true): array
    {
        $sql = 'SELECT * FROM regions';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY sort_order, id';
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function branches(bool $activeOnly = true): array
    {
        $sql = 'SELECT br.*, b.name_ar AS brand_ar, b.name_en AS brand_en,
                       r.name_ar AS region_ar, r.name_en AS region_en
                FROM branches br
                JOIN brands b ON b.id = br.brand_id
                JOIN regions r ON r.id = br.region_id';
        if ($activeOnly) {
            $sql .= ' WHERE br.is_active = 1 AND b.is_active = 1 AND r.is_active = 1';
        }
        $sql .= ' ORDER BY br.sort_order, br.id';
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function paginateBranches(bool $activeOnly, int $page, int $perPage = 15): array
    {
        $where = $activeOnly ? ' WHERE br.is_active = 1 AND b.is_active = 1 AND r.is_active = 1' : '';
        $pdo = Database::pdo();
        $countSql = "SELECT COUNT(*) FROM branches br
                     JOIN brands b ON b.id = br.brand_id
                     JOIN regions r ON r.id = br.region_id $where";
        $total = (int) $pdo->query($countSql)->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;
        $sql = "SELECT br.*, b.name_ar AS brand_ar, b.name_en AS brand_en,
                       r.name_ar AS region_ar, r.name_en AS region_en
                FROM branches br
                JOIN brands b ON b.id = br.brand_id
                JOIN regions r ON r.id = br.region_id
                $where
                ORDER BY br.sort_order, br.id
                LIMIT $perPage OFFSET $offset";
        return [
            'rows' => $pdo->query($sql)->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public static function findBranch(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT br.*, b.name_ar AS brand_ar, b.name_en AS brand_en,
                    r.name_ar AS region_ar, r.name_en AS region_en
             FROM branches br
             JOIN brands b ON b.id = br.brand_id
             JOIN regions r ON r.id = br.region_id
             WHERE br.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function questions(bool $activeOnly = true): array
    {
        $sql = 'SELECT * FROM questions';
        if ($activeOnly) {
            $sql .= ' WHERE is_active = 1';
        }
        $sql .= ' ORDER BY sort_order, id';
        return Database::pdo()->query($sql)->fetchAll();
    }

    public static function localizedName(array $row, string $ar = 'name_ar', string $en = 'name_en'): string
    {
        return I18n::locale() === 'en' ? (string) $row[$en] : (string) $row[$ar];
    }

    public static function localizedQuestion(array $row): string
    {
        return I18n::locale() === 'en' ? (string) $row['title_en'] : (string) $row['title_ar'];
    }

    public static function formatAnswer(array $question, string $text): string
    {
        $text = trim($text);
        if ($text === '' || self::questionType($question) === 'text') {
            return $text;
        }

        $parsed = self::parseAnswer($question, $text);
        $choiceLabel = $parsed['choice'];
        foreach (self::questionOptions($question) as $option) {
            if ((string) ($option['value'] ?? '') === $parsed['choice']) {
                $choiceLabel = self::optionLabel($option);
                break;
            }
        }

        $parts = [$choiceLabel];
        if ($parsed['follow'] !== '') {
            $followLabel = $parsed['follow'];
            foreach (self::extraOptions($question, $parsed['choice']) as $option) {
                if ((string) ($option['value'] ?? '') === $parsed['follow']) {
                    $followLabel = self::optionLabel($option);
                    break;
                }
            }
            $parts[] = $followLabel;
        }
        if ($parsed['extra'] !== '') {
            $parts[] = $parsed['extra'];
        }

        return implode(' · ', array_filter($parts, static fn ($part) => $part !== ''));
    }

    public static function questionType(array $question): string
    {
        $type = (string) ($question['question_type'] ?? 'text');
        return $type !== '' ? $type : 'text';
    }

    public static function questionOptions(array $question): array
    {
        $raw = (string) ($question['options_json'] ?? '');
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function optionLabel(array $option): string
    {
        return I18n::locale() === 'en'
            ? (string) ($option['label_en'] ?? $option['value'] ?? '')
            : (string) ($option['label_ar'] ?? $option['value'] ?? '');
    }

    public static function composeAnswer(array $question, string $choice, string $extra, string $follow = ''): string
    {
        $choice = trim($choice);
        $extra = trim($extra);
        $follow = trim($follow);
        if ($choice === '') {
            return '';
        }
        if ($follow !== '') {
            if ($extra !== '') {
                return $choice . ': ' . $follow . ': ' . $extra;
            }
            return $choice . ': ' . $follow;
        }
        if (self::choiceNeedsExtra($question, $choice) && $extra !== '') {
            return $choice . ': ' . $extra;
        }
        return $choice;
    }

    public static function parseAnswer(array $question, string $text): array
    {
        $text = trim($text);
        $choice = $text;
        $follow = '';
        $extra = '';
        $rest = '';
        foreach (self::questionOptions($question) as $option) {
            $value = (string) ($option['value'] ?? '');
            if ($value === '') {
                continue;
            }
            if ($text === $value) {
                $choice = $value;
                break;
            }
            $prefix = $value . ': ';
            if (str_starts_with($text, $prefix)) {
                $choice = $value;
                $rest = trim(substr($text, strlen($prefix)));
                break;
            }
        }
        $extraOptions = self::extraOptions($question, $choice);
        if ($extraOptions && $rest !== '') {
            foreach ($extraOptions as $option) {
                $value = (string) ($option['value'] ?? '');
                if ($value === '') {
                    continue;
                }
                if ($rest === $value) {
                    $follow = $value;
                    break;
                }
                $prefix = $value . ': ';
                if (str_starts_with($rest, $prefix)) {
                    $follow = $value;
                    $extra = trim(substr($rest, strlen($prefix)));
                    break;
                }
            }
            if ($follow === '') {
                $extra = $rest;
            }
        } else {
            $extra = $rest;
        }
        return ['choice' => $choice, 'follow' => $follow, 'extra' => $extra];
    }

    public static function postedAnswers(array $post, array $questions): array
    {
        $raw = is_array($post['answers'] ?? null) ? $post['answers'] : [];
        $extras = is_array($post['answers_extra'] ?? null) ? $post['answers_extra'] : [];
        $follows = is_array($post['answers_follow'] ?? null) ? $post['answers_follow'] : [];
        $answers = [];
        foreach ($questions as $question) {
            $qid = (int) $question['id'];
            $choice = trim((string) ($raw[$qid] ?? $raw[(string) $qid] ?? ''));
            $extra = trim((string) ($extras[$qid] ?? $extras[(string) $qid] ?? ''));
            $follow = trim((string) ($follows[$qid] ?? $follows[(string) $qid] ?? ''));
            if (self::questionType($question) === 'text') {
                $answers[$qid] = $choice;
                continue;
            }
            $answers[$qid] = self::composeAnswer($question, $choice, $extra, $follow);
        }
        return $answers;
    }

    public static function choiceNeedsExtra(array $question, string $choice): bool
    {
        foreach (self::questionOptions($question) as $option) {
            if ((string) ($option['value'] ?? '') === $choice) {
                return !empty($option['has_extra']);
            }
        }
        return false;
    }

    public static function extraOptions(array $question, string $choice = ''): array
    {
        foreach (self::questionOptions($question) as $option) {
            $opts = $option['extra_options'] ?? null;
            if (!is_array($opts) || $opts === []) {
                continue;
            }
            if ($choice === '' || (string) ($option['value'] ?? '') === $choice) {
                return $opts;
            }
        }
        return [];
    }

    public static function extraIsRequired(array $question, string $choice): bool
    {
        foreach (self::questionOptions($question) as $option) {
            if ((string) ($option['value'] ?? '') !== $choice) {
                continue;
            }
            if (empty($option['has_extra'])) {
                return false;
            }
            if (array_key_exists('extra_required', $option)) {
                return !empty($option['extra_required']);
            }
            if (!empty($option['extra_options']) && is_array($option['extra_options'])) {
                return false;
            }
            return true;
        }
        return false;
    }

    public static function followNeedsExtra(array $extraOptions, string $follow): bool
    {
        foreach ($extraOptions as $option) {
            if ((string) ($option['value'] ?? '') === $follow) {
                return !empty($option['has_extra']);
            }
        }
        return false;
    }

    public static function validate(array $data, array $brandIds, array $regionIds, array $branches, array $questions): array
    {
        $errors = [];
        $int = static function ($v): ?int {
            if ($v === '' || $v === null) {
                return null;
            }
            if (!is_numeric($v)) {
                return null;
            }
            return (int) $v;
        };

        $brandId = $int($data['brand_id'] ?? null);
        $regionId = $int($data['region_id'] ?? null);
        $branchId = $int($data['branch_id'] ?? null);
        if (!$brandId || !in_array($brandId, $brandIds, true)) {
            $errors['brand_id'] = t('required');
        }
        if (!$regionId || !in_array($regionId, $regionIds, true)) {
            $errors['region_id'] = t('required');
        }

        $branchOk = false;
        if ($branchId) {
            foreach ($branches as $branch) {
                if ((int) $branch['id'] === $branchId
                    && (int) $branch['brand_id'] === (int) $brandId
                    && (int) $branch['region_id'] === (int) $regionId
                ) {
                    $branchOk = true;
                    break;
                }
            }
        }
        if (!$branchOk) {
            $errors['branch_id'] = t('required');
        }

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            $errors['name'] = t('required');
        }

        $phone = preg_replace('/\s+/', '', (string) ($data['phone'] ?? '')) ?? '';
        if (!preg_match('/^05\d{8}$/', $phone)) {
            $errors['phone'] = t('invalid_phone');
        }

        $date = (string) ($data['visit_date'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
            $errors['visit_date'] = t('required');
        }
        $time = (string) ($data['visit_time'] ?? '');
        if (!preg_match('/^\d{2}:\d{2}/', $time)) {
            $errors['visit_time'] = t('required');
        }

        $answers = is_array($data['answers'] ?? null) ? $data['answers'] : [];
        foreach ($questions as $question) {
            $qid = (int) $question['id'];
            $text = trim((string) ($answers[$qid] ?? $answers[(string) $qid] ?? ''));
            $parsed = self::parseAnswer($question, $text);
            $required = !empty($question['is_required']);
            if ($required && $parsed['choice'] === '') {
                $errors['answers'][$qid] = t('required');
                continue;
            }
            if ($parsed['choice'] !== '' && self::extraIsRequired($question, $parsed['choice']) && $parsed['extra'] === '') {
                $errors['answers_extra'][$qid] = t('required');
            }
        }

        return $errors;
    }

    public static function create(array $data, array $images, array $questions): int
    {
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO surveys (
                    brand_id, region_id, branch_id, name, phone, visit_date, visit_time,
                    had_issue, comments, locale
                ) VALUES (
                    :brand_id, :region_id, :branch_id, :name, :phone, :visit_date, :visit_time,
                    0, NULL, :locale
                )'
            );
            $time = (string) $data['visit_time'];
            if (preg_match('/^\d{2}:\d{2}$/', $time)) {
                $time .= ':00';
            }
            $stmt->execute([
                ':brand_id' => (int) $data['brand_id'],
                ':region_id' => (int) $data['region_id'],
                ':branch_id' => (int) $data['branch_id'],
                ':name' => mb_substr(trim((string) $data['name']), 0, 160),
                ':phone' => preg_replace('/\s+/', '', (string) $data['phone']),
                ':visit_date' => $data['visit_date'],
                ':visit_time' => $time,
                ':locale' => I18n::locale(),
            ]);
            $id = (int) $pdo->lastInsertId();

            $ans = $pdo->prepare(
                'INSERT INTO survey_answers (survey_id, question_id, answer_text) VALUES (?, ?, ?)'
            );
            $posted = is_array($data['answers'] ?? null) ? $data['answers'] : [];
            foreach ($questions as $question) {
                $qid = (int) $question['id'];
                $text = trim((string) ($posted[$qid] ?? $posted[(string) $qid] ?? ''));
                if ($text === '') {
                    continue;
                }
                $ans->execute([$id, $qid, $text]);
            }

            $img = $pdo->prepare(
                'INSERT INTO survey_images (survey_id, filename, original_name, kind) VALUES (?, ?, ?, ?)'
            );
            foreach ($images as $file) {
                $kind = (string) ($file['kind'] ?? 'notes');
                if ($kind !== 'invoice') {
                    $kind = 'notes';
                }
                $img->execute([$id, $file['filename'], $file['original_name'], $kind]);
            }
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function stats(array $filters): array
    {
        [$where, $params] = self::where($filters, false);
        $pdo = Database::pdo();
        $row = $pdo->prepare("SELECT COUNT(*) AS total FROM surveys s $where");
        $row->execute($params);
        $s = $row->fetch() ?: [];
        $total = (int) ($s['total'] ?? 0);

        $photos = $pdo->prepare(
            "SELECT COUNT(DISTINCT s.id) FROM surveys s
             INNER JOIN survey_images i ON i.survey_id = s.id $where"
        );
        $photos->execute($params);

        $month = $pdo->query(
            "SELECT COUNT(*) FROM surveys
             WHERE created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')
               AND created_at < DATE_FORMAT(DATE_ADD(CURDATE(), INTERVAL 1 MONTH), '%Y-%m-01')"
        );

        return [
            'total' => $total,
            'with_photos' => (int) $photos->fetchColumn(),
            'this_month' => (int) $month->fetchColumn(),
        ];
    }

    public static function list(array $filters, int $page, int $perPage): array
    {
        [$where, $params] = self::where($filters, true);
        $pdo = Database::pdo();
        $count = $pdo->prepare("SELECT COUNT(*) FROM surveys s $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $sql = "SELECT s.*, b.name_ar AS brand_ar, b.name_en AS brand_en, b.logo AS brand_logo,
                       r.name_ar AS region_ar, r.name_en AS region_en,
                       br.name_ar AS branch_ar, br.name_en AS branch_en,
                       (SELECT COUNT(*) FROM survey_images i WHERE i.survey_id = s.id) AS photo_count
                FROM surveys s
                JOIN brands b ON b.id = s.brand_id
                JOIN regions r ON r.id = s.region_id
                LEFT JOIN branches br ON br.id = s.branch_id
                $where
                ORDER BY s.created_at DESC, s.id DESC
                LIMIT $perPage OFFSET $offset";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return [
            'rows' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public static function exportRows(array $filters): array
    {
        [$where, $params] = self::where($filters, true);
        $stmt = Database::pdo()->prepare(
            "SELECT s.*, b.name_ar AS brand_ar, b.name_en AS brand_en, b.logo AS brand_logo,
                    r.name_ar AS region_ar, r.name_en AS region_en,
                    br.name_ar AS branch_ar, br.name_en AS branch_en,
                    (SELECT COUNT(*) FROM survey_images i WHERE i.survey_id = s.id) AS photo_count
             FROM surveys s
             JOIN brands b ON b.id = s.brand_id
             JOIN regions r ON r.id = s.region_id
             LEFT JOIN branches br ON br.id = s.branch_id
             $where
             ORDER BY s.created_at DESC, s.id DESC"
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        $ids = array_map(static fn ($r) => (int) $r['id'], $rows);
        $answers = self::answersBySurveyIds($ids);
        foreach ($rows as &$row) {
            $row['answers'] = $answers[(int) $row['id']] ?? [];
        }
        unset($row);
        return $rows;
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT s.*, b.name_ar AS brand_ar, b.name_en AS brand_en, b.logo AS brand_logo,
                    r.name_ar AS region_ar, r.name_en AS region_en,
                    br.name_ar AS branch_ar, br.name_en AS branch_en
             FROM surveys s
             JOIN brands b ON b.id = s.brand_id
             JOIN regions r ON r.id = s.region_id
             LEFT JOIN branches br ON br.id = s.branch_id
             WHERE s.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $imgs = Database::pdo()->prepare('SELECT * FROM survey_images WHERE survey_id = ? ORDER BY id');
        $imgs->execute([$id]);
        $all = $imgs->fetchAll();
        $row['images'] = $all;
        $row['invoice_images'] = array_values(array_filter($all, static fn ($img) => ($img['kind'] ?? 'notes') === 'invoice'));
        $row['note_images'] = array_values(array_filter($all, static fn ($img) => ($img['kind'] ?? 'notes') !== 'invoice'));
        $row['answers'] = self::answersForSurvey($id);
        return $row;
    }

    public static function answersForSurvey(int $surveyId): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT a.question_id, a.answer_text, q.title_ar, q.title_en, q.question_type, q.options_json, q.sort_order
             FROM survey_answers a
             JOIN questions q ON q.id = a.question_id
             WHERE a.survey_id = ?
             ORDER BY q.sort_order, q.id'
        );
        $stmt->execute([$surveyId]);
        return $stmt->fetchAll();
    }

    public static function answersBySurveyIds(array $ids): array
    {
        if (!$ids) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = Database::pdo()->prepare(
            "SELECT a.survey_id, a.question_id, a.answer_text
             FROM survey_answers a
             WHERE a.survey_id IN ($placeholders)"
        );
        $stmt->execute($ids);
        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['survey_id']][(int) $row['question_id']] = (string) $row['answer_text'];
        }
        return $map;
    }

    public static function thumbnails(int $surveyId, int $limit = 3): array
    {
        $stmt = Database::pdo()->prepare(
            'SELECT filename FROM survey_images WHERE survey_id = ? ORDER BY id LIMIT ' . (int) $limit
        );
        $stmt->execute([$surveyId]);
        return $stmt->fetchAll();
    }

    public static function savePlace(string $table, array $data, ?int $id = null): int
    {
        if (!in_array($table, ['brands', 'regions'], true)) {
            throw new InvalidArgumentException('Invalid table');
        }
        $payload = [
            'name_ar' => mb_substr(trim((string) $data['name_ar']), 0, 120),
            'name_en' => mb_substr(trim((string) $data['name_en']), 0, 120),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => !empty($data['is_active']) ? 1 : 0,
        ];
        $pdo = Database::pdo();
        if ($id) {
            $stmt = $pdo->prepare(
                "UPDATE $table SET name_ar = :name_ar, name_en = :name_en, sort_order = :sort_order, is_active = :is_active WHERE id = :id"
            );
            $payload['id'] = $id;
            $stmt->execute($payload);
            return $id;
        }
        $stmt = $pdo->prepare(
            "INSERT INTO $table (name_ar, name_en, sort_order, is_active) VALUES (:name_ar, :name_en, :sort_order, :is_active)"
        );
        $stmt->execute($payload);
        return (int) $pdo->lastInsertId();
    }

    public static function saveBranch(array $data, ?int $id = null): int
    {
        $payload = [
            'brand_id' => (int) $data['brand_id'],
            'region_id' => (int) $data['region_id'],
            'name_ar' => mb_substr(trim((string) $data['name_ar']), 0, 120),
            'name_en' => mb_substr(trim((string) $data['name_en']), 0, 120),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => !empty($data['is_active']) ? 1 : 0,
        ];
        $pdo = Database::pdo();
        if ($id) {
            $stmt = $pdo->prepare(
                'UPDATE branches SET brand_id = :brand_id, region_id = :region_id, name_ar = :name_ar,
                 name_en = :name_en, sort_order = :sort_order, is_active = :is_active WHERE id = :id'
            );
            $payload['id'] = $id;
            $stmt->execute($payload);
            return $id;
        }
        $stmt = $pdo->prepare(
            'INSERT INTO branches (brand_id, region_id, name_ar, name_en, sort_order, is_active)
             VALUES (:brand_id, :region_id, :name_ar, :name_en, :sort_order, :is_active)'
        );
        $stmt->execute($payload);
        return (int) $pdo->lastInsertId();
    }

    public static function saveQuestion(array $data, ?int $id = null): int
    {
        $payload = [
            'title_ar' => mb_substr(trim((string) $data['title_ar']), 0, 255),
            'title_en' => mb_substr(trim((string) $data['title_en']), 0, 255),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_required' => !empty($data['is_required']) ? 1 : 0,
            'is_active' => !empty($data['is_active']) ? 1 : 0,
        ];
        $pdo = Database::pdo();
        if ($id) {
            $stmt = $pdo->prepare(
                'UPDATE questions SET title_ar = :title_ar, title_en = :title_en, sort_order = :sort_order,
                 is_required = :is_required, is_active = :is_active WHERE id = :id'
            );
            $payload['id'] = $id;
            $stmt->execute($payload);
            return $id;
        }
        $stmt = $pdo->prepare(
            'INSERT INTO questions (title_ar, title_en, sort_order, is_required, is_active)
             VALUES (:title_ar, :title_en, :sort_order, :is_required, :is_active)'
        );
        $stmt->execute($payload);
        return (int) $pdo->lastInsertId();
    }

    public static function setBrandLogo(int $id, ?string $filename): void
    {
        $stmt = Database::pdo()->prepare('SELECT logo FROM brands WHERE id = ?');
        $stmt->execute([$id]);
        $old = $stmt->fetchColumn();
        if (is_string($old) && $old !== '' && $old !== $filename) {
            UploadService::deleteBrandLogo($old);
        }
        $upd = Database::pdo()->prepare('UPDATE brands SET logo = ? WHERE id = ?');
        $upd->execute([$filename, $id]);
    }

    public static function deletePlace(string $table, int $id): bool
    {
        if (!in_array($table, ['brands', 'regions'], true)) {
            return false;
        }
        $col = $table === 'brands' ? 'brand_id' : 'region_id';
        $check = Database::pdo()->prepare("SELECT COUNT(*) FROM surveys WHERE $col = ?");
        $check->execute([$id]);
        if ((int) $check->fetchColumn() > 0) {
            return false;
        }
        $linked = Database::pdo()->prepare("SELECT COUNT(*) FROM branches WHERE $col = ?");
        $linked->execute([$id]);
        if ((int) $linked->fetchColumn() > 0) {
            return false;
        }
        if ($table === 'brands') {
            $logo = Database::pdo()->prepare('SELECT logo FROM brands WHERE id = ?');
            $logo->execute([$id]);
            UploadService::deleteBrandLogo((string) ($logo->fetchColumn() ?: ''));
        }
        $stmt = Database::pdo()->prepare("DELETE FROM $table WHERE id = ?");
        $stmt->execute([$id]);
        return true;
    }

    public static function deleteBranch(int $id): bool
    {
        $check = Database::pdo()->prepare('SELECT COUNT(*) FROM surveys WHERE branch_id = ?');
        $check->execute([$id]);
        if ((int) $check->fetchColumn() > 0) {
            return false;
        }
        $stmt = Database::pdo()->prepare('DELETE FROM branches WHERE id = ?');
        $stmt->execute([$id]);
        return true;
    }

    public static function deleteQuestion(int $id): bool
    {
        $check = Database::pdo()->prepare('SELECT COUNT(*) FROM survey_answers WHERE question_id = ?');
        $check->execute([$id]);
        if ((int) $check->fetchColumn() > 0) {
            return false;
        }
        $stmt = Database::pdo()->prepare('DELETE FROM questions WHERE id = ?');
        $stmt->execute([$id]);
        return true;
    }

    public static function deleteResponse(int $id): bool
    {
        if ($id < 1) {
            return false;
        }

        $pdo = Database::pdo();
        $exists = $pdo->prepare('SELECT id FROM surveys WHERE id = ?');
        $exists->execute([$id]);
        if (!$exists->fetchColumn()) {
            return false;
        }

        $images = $pdo->prepare('SELECT filename FROM survey_images WHERE survey_id = ?');
        $images->execute([$id]);
        $files = array_column($images->fetchAll(), 'filename');

        $pdo->beginTransaction();
        try {
            $pdo->prepare('DELETE FROM survey_answers WHERE survey_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM survey_images WHERE survey_id = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM surveys WHERE id = ?')->execute([$id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        foreach ($files as $filename) {
            UploadService::deleteSurveyImage((string) $filename);
        }

        return true;
    }

    private static function where(array $filters, bool $includePhotos): array
    {
        $parts = ['1=1'];
        $params = [];
        $surveyId = trim((string) ($filters['id'] ?? ''));
        if ($surveyId !== '' && ctype_digit($surveyId) && (int) $surveyId > 0) {
            $parts[] = 's.id = :id';
            $params[':id'] = (int) $surveyId;
        }
        if (!empty($filters['brand_id'])) {
            $parts[] = 's.brand_id = :brand_id';
            $params[':brand_id'] = (int) $filters['brand_id'];
        }
        if (!empty($filters['region_id'])) {
            $parts[] = 's.region_id = :region_id';
            $params[':region_id'] = (int) $filters['region_id'];
        }
        if (!empty($filters['branch_id'])) {
            $parts[] = 's.branch_id = :branch_id';
            $params[':branch_id'] = (int) $filters['branch_id'];
        }
        if (!empty($filters['from'])) {
            $parts[] = 's.visit_date >= :from';
            $params[':from'] = $filters['from'];
        }
        if (!empty($filters['to'])) {
            $parts[] = 's.visit_date <= :to';
            $params[':to'] = $filters['to'];
        }
        if ($includePhotos && ($filters['has_photos'] ?? '') === '1') {
            $parts[] = 'EXISTS (SELECT 1 FROM survey_images i WHERE i.survey_id = s.id)';
        }
        return ['WHERE ' . implode(' AND ', $parts), $params];
    }
}
