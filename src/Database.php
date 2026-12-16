<?php

final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $c = $GLOBALS['config']['db'];
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                $c['host'],
                $c['port'] ?? 3306,
                $c['name'],
                $c['charset'] ?? 'utf8mb4'
            );
            self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            self::migrate(self::$pdo);
        }
        return self::$pdo;
    }

    private static function migrate(PDO $pdo): void
    {
        $col = $pdo->query("SHOW COLUMNS FROM brands LIKE 'logo'")->fetch();
        if (!$col) {
            $pdo->exec('ALTER TABLE brands ADD COLUMN logo VARCHAR(190) NULL AFTER name_en');
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS settings (
                setting_key VARCHAR(64) NOT NULL,
                setting_value VARCHAR(255) NOT NULL DEFAULT \'\',
                PRIMARY KEY (setting_key)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        $pdo->exec(
            "INSERT IGNORE INTO settings (setting_key, setting_value) VALUES ('contact_email', '')"
        );

        $rename = $pdo->prepare('UPDATE brands SET name_en = ? WHERE name_ar = ? OR name_en = ?');
        $rename->execute(['M DEE', 'ام دي', 'MD']);
        $rename->execute(['KIB', 'كيب', 'KIP']);
        $rename->execute(['MLT', 'ملت', 'Malt']);

        $dir = PUBLIC_PATH . '/uploads/brands';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $seeds = [
            'M DEE' => 'md.jpg',
            'KIB' => 'kib.jpg',
            'MLT' => 'mlt.jpg',
        ];
        $stmt = $pdo->prepare(
            'SELECT id FROM brands WHERE name_en = ? AND logo IS NULL LIMIT 1'
        );
        $upd = $pdo->prepare('UPDATE brands SET logo = ? WHERE id = ?');
        foreach ($seeds as $en => $file) {
            $src = PUBLIC_PATH . '/assets/img/brands/' . $file;
            if (!is_file($src)) {
                continue;
            }
            $stmt->execute([$en]);
            $row = $stmt->fetch();
            if (!$row) {
                continue;
            }
            $destName = 'seed-' . $file;
            $dest = $dir . '/' . $destName;
            if (!is_file($dest)) {
                copy($src, $dest);
            }
            $upd->execute([$destName, (int) $row['id']]);
        }

        self::migrateSurveySchema($pdo);
    }

    public static function migrateSurveySchema(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS branches (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                brand_id INT UNSIGNED NOT NULL,
                region_id INT UNSIGNED NOT NULL,
                name_ar VARCHAR(120) NOT NULL,
                name_en VARCHAR(120) NOT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (id),
                KEY idx_branches_brand (brand_id),
                KEY idx_branches_region (region_id),
                CONSTRAINT fk_branches_brand FOREIGN KEY (brand_id) REFERENCES brands (id),
                CONSTRAINT fk_branches_region FOREIGN KEY (region_id) REFERENCES regions (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS questions (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                title_ar VARCHAR(255) NOT NULL,
                title_en VARCHAR(255) NOT NULL,
                question_type VARCHAR(32) NOT NULL DEFAULT \'text\',
                options_json TEXT NULL,
                sort_order INT NOT NULL DEFAULT 0,
                is_required TINYINT(1) NOT NULL DEFAULT 1,
                is_active TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $typeCol = $pdo->query("SHOW COLUMNS FROM questions LIKE 'question_type'")->fetch();
        if (!$typeCol) {
            $pdo->exec("ALTER TABLE questions ADD COLUMN question_type VARCHAR(32) NOT NULL DEFAULT 'text' AFTER title_en");
        }
        $optCol = $pdo->query("SHOW COLUMNS FROM questions LIKE 'options_json'")->fetch();
        if (!$optCol) {
            $pdo->exec('ALTER TABLE questions ADD COLUMN options_json TEXT NULL AFTER question_type');
        }

        $kindCol = $pdo->query("SHOW COLUMNS FROM survey_images LIKE 'kind'")->fetch();
        if (!$kindCol) {
            $pdo->exec("ALTER TABLE survey_images ADD COLUMN kind VARCHAR(32) NOT NULL DEFAULT 'notes' AFTER original_name");
        }

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS survey_answers (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                survey_id INT UNSIGNED NOT NULL,
                question_id INT UNSIGNED NOT NULL,
                answer_text TEXT NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_survey_question (survey_id, question_id),
                KEY idx_answers_question (question_id),
                CONSTRAINT fk_answers_survey FOREIGN KEY (survey_id) REFERENCES surveys (id) ON DELETE CASCADE,
                CONSTRAINT fk_answers_question FOREIGN KEY (question_id) REFERENCES questions (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $branchCol = $pdo->query("SHOW COLUMNS FROM surveys LIKE 'branch_id'")->fetch();
        if (!$branchCol) {
            $pdo->exec('ALTER TABLE surveys ADD COLUMN branch_id INT UNSIGNED NULL AFTER region_id');
            $pdo->exec('ALTER TABLE surveys ADD KEY idx_surveys_branch (branch_id)');
            $pdo->exec(
                'ALTER TABLE surveys ADD CONSTRAINT fk_surveys_branch FOREIGN KEY (branch_id) REFERENCES branches (id)'
            );
        }

        foreach ([
            'rating_welcome', 'rating_staff', 'rating_speed',
            'rating_product', 'rating_clean', 'rating_overall', 'nps',
        ] as $colName) {
            $info = $pdo->query("SHOW COLUMNS FROM surveys LIKE " . $pdo->quote($colName))->fetch();
            if ($info && strtoupper((string) $info['Null']) === 'NO') {
                $pdo->exec("ALTER TABLE surveys MODIFY `$colName` TINYINT UNSIGNED NULL");
            }
        }

        if ((int) $pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn() === 0) {
            $ins = $pdo->prepare(
                'INSERT INTO questions (title_ar, title_en, question_type, options_json, sort_order, is_required, is_active)
                 VALUES (?, ?, ?, ?, ?, 1, 1)'
            );
            $n = 1;
            foreach (self::defaultQuestions() as $row) {
                $ins->execute([
                    $row[0],
                    $row[1],
                    $row[2] ?? 'text',
                    $row[3] ?? null,
                    $n++,
                ]);
            }
        }

        self::upgradeChoiceQuestions($pdo);
        self::seedUfuqBranches($pdo);
    }

    public static function defaultQuestions(): array
    {
        return [
            ['تعامل الموظفين ولياقاتهم', 'Staff conduct and courtesy'],
            ['سرعة استلام الطلب', 'Order receiving speed'],
            ['مدى معرفة الموظفين بالمنتجات', 'Staff product knowledge'],
            ['هل تم تقديم المنتج مع كامل الملحقات والإضافات', 'Was the product served with all add-ons and extras'],
            ['مدى اهتمام الموظفين بالعميل ومتابعته وحل المشكلات', 'Staff attention, follow-up, and problem solving'],
            ['نظافة الفرع والطاولات والأرضيات ومنطقة الخدمة', 'Cleanliness of the branch, tables, floors, and service area'],
            ['نظافة وترتيب الواجهة الخارجية ومدى الاهتمام بمظهر الفرع', 'Exterior cleanliness, order, and branch appearance'],
            ['كم استغرق من الوقت تجهيز طلبك واستلامه؟', 'How long did it take to prepare and receive your order?'],
            ['تقييم جودة المنتج', 'Product quality'],
            [
                'هل لاحظت وجود أي إزعاج أثناء الزيارة؟',
                'Did you notice any inconvenience during the visit?',
                'choice',
                self::inconvenienceOptionsJson(),
            ],
            [
                'هل توجد أي ملاحظات أخرى؟',
                'Are there any other notes?',
                'choice',
                self::otherNotesOptionsJson(),
            ],
        ];
    }

    public static function inconvenienceOptionsJson(): string
    {
        return json_encode([
            [
                'value' => 'نعم',
                'label_ar' => 'نعم',
                'label_en' => 'Yes',
                'has_extra' => true,
                'extra_required' => false,
                'extra_options' => [
                    ['value' => 'الموظفين', 'label_ar' => 'الموظفين', 'label_en' => 'Staff'],
                    ['value' => 'مناديب التوصيل', 'label_ar' => 'مناديب التوصيل', 'label_en' => 'Delivery representatives'],
                    ['value' => 'اخرى', 'label_ar' => 'اخرى', 'label_en' => 'Other', 'has_extra' => true],
                ],
            ],
            ['value' => 'لا', 'label_ar' => 'لا', 'label_en' => 'No', 'has_extra' => false],
        ], JSON_UNESCAPED_UNICODE);
    }

    public static function otherNotesOptionsJson(): string
    {
        return json_encode([
            ['value' => 'نعم', 'label_ar' => 'نعم', 'label_en' => 'Yes', 'has_extra' => true],
            ['value' => 'لا', 'label_ar' => 'لا', 'label_en' => 'No', 'has_extra' => false],
        ], JSON_UNESCAPED_UNICODE);
    }

    private static function upgradeChoiceQuestions(PDO $pdo): void
    {
        $upd = $pdo->prepare(
            'UPDATE questions SET title_ar = ?, title_en = ?, question_type = ?, options_json = ?
             WHERE title_ar LIKE ? OR title_en LIKE ?'
        );
        $upd->execute([
            'هل لاحظت وجود أي إزعاج أثناء الزيارة؟',
            'Did you notice any inconvenience during the visit?',
            'choice',
            self::inconvenienceOptionsJson(),
            '%إزعاج%',
            '%inconvenience%',
        ]);
        $upd->execute([
            'هل توجد أي ملاحظات أخرى؟',
            'Are there any other notes?',
            'choice',
            self::otherNotesOptionsJson(),
            '%ملاحظات أخرى%',
            '%other notes%',
        ]);
        $pdo->prepare(
            'UPDATE questions SET title_ar = ?, title_en = ? WHERE title_ar LIKE ? OR title_en LIKE ?'
        )->execute([
            'كم استغرق من الوقت تجهيز طلبك واستلامه؟',
            'How long did it take to prepare and receive your order?',
            '%وقت تجهيز الطلب%',
            '%prep time after receiving%',
        ]);
    }

    /** @return list<array{0:string,1:string,2:string,3:string}> brand_en, region_en, name_ar, name_en */
    public static function ufuqBranchSeeds(): array
    {
        $enLoc = [
            'السليمانية' => 'Al Sulimaniyah',
            'الربيع 1' => 'Al Rabie 1',
            'الربيع 2' => 'Al Rabie 2',
            'الياسمين' => 'Al Yasmin',
            'العارض' => 'Al Aarid',
            'السالم' => 'Al Salem',
            'الصفاء' => 'Al Safa',
            'خريص' => 'Khurais',
            'القادسية' => 'Al Qadisiyah',
            'لبن' => 'Laban',
            'السويدي الغربي' => 'West Suwaidi',
            'السويدي' => 'Al Suwaidi',
            'حي لبن' => 'Laban District',
            'اشبيلية' => 'Ishbiliyah',
            'اليرموك' => 'Al Yarmouk',
            'طويق' => 'Tuwaiq',
            'التعاون' => 'Al Taawun',
            'الثمامه' => 'Al Thumamah',
            'الاندلس' => 'Al Andalus',
            'النظيم' => 'Al Nazim',
            'العزيزية' => 'Al Aziziyah',
            'التخصصي' => 'Al Takhassusi',
            'المونسية' => 'Al Munsiyah',
            'الشهداء' => 'Al Shuhada',
            'السعادة' => 'Al Saadah',
            'الشفاء' => 'Al Shifa',
            'الريان' => 'Al Rayyan',
            'البخاري' => 'Al Bukhari',
            'المنار (ادريس)' => 'Al Manar (Idris)',
            'المنتزه (ادريس)' => 'Al Muntazah (Idris)',
            'البساتين' => 'Al Basatin',
            'أبو بكر' => 'Abu Bakr',
            'الصفراء' => 'Al Safra',
            'الملك فهد' => 'King Fahd',
            'عمر بن الخطاب (جديد)' => 'Umar ibn al-Khattab (new)',
        ];
        $cityRegion = [
            'الرياض' => 'Riyadh',
            'بريدة' => 'Qassim',
            'الرس' => 'Qassim',
            'عنيزة' => 'Qassim',
        ];
        $brandMap = ['MDEE' => 'M DEE', 'MLT' => 'MLT', 'KIB' => 'KIB'];
        $branch = 'فرع';
        $kiosk = 'كشك';
        $drive = 'درايف ثرو';
        $locations = [
            ['الرياض', 'السليمانية', ['MDEE', 'MLT'], $branch],
            ['الرياض', 'الربيع 1', ['MDEE'], $branch],
            ['الرياض', 'الربيع 2', ['MLT'], $branch],
            ['الرياض', 'الياسمين', ['MDEE'], $kiosk],
            ['الرياض', 'العارض', ['MDEE'], $kiosk],
            ['الرياض', 'السالم', ['MDEE', 'MLT'], $branch],
            ['الرياض', 'الصفاء', ['MDEE'], $kiosk],
            ['الرياض', 'خريص', ['MDEE'], $kiosk],
            ['الرياض', 'القادسية', ['MDEE'], $kiosk],
            ['الرياض', 'لبن', ['MDEE'], $kiosk],
            ['الرياض', 'السويدي الغربي', ['MDEE'], $drive],
            ['الرياض', 'السويدي', ['MDEE', 'MLT'], $branch],
            ['الرياض', 'حي لبن', ['MDEE', 'MLT'], $branch],
            ['الرياض', 'اشبيلية', ['MDEE'], $kiosk],
            ['الرياض', 'اليرموك', ['MDEE', 'MLT'], $branch],
            ['الرياض', 'طويق', ['MDEE', 'MLT'], $branch],
            ['الرياض', 'التعاون', ['MDEE'], $kiosk],
            ['الرياض', 'الثمامه', ['MDEE'], $kiosk],
            ['الرياض', 'الاندلس', ['MDEE'], $kiosk],
            ['الرياض', 'النظيم', ['MDEE'], $kiosk],
            ['الرياض', 'العزيزية', ['MDEE'], $kiosk],
            ['الرياض', 'التخصصي', ['KIB'], $branch],
            ['الرياض', 'المونسية', ['MDEE'], $drive],
            ['الرياض', 'الشهداء', ['MDEE'], $kiosk],
            ['الرياض', 'السعادة', ['MDEE'], $drive],
            ['الرياض', 'الشفاء', ['MDEE'], $drive],
            ['الرياض', 'العزيزية', ['MDEE', 'MLT', 'KIB'], $branch],
            ['الرياض', 'الريان', ['MDEE'], $kiosk],
            ['الرياض', 'طويق', ['MDEE'], $drive],
            ['الرياض', 'النظيم', ['MDEE', 'MLT'], $branch],
            ['بريدة', 'البخاري', ['MDEE'], $branch],
            ['بريدة', 'المنار (ادريس)', ['MDEE'], $kiosk],
            ['بريدة', 'المنتزه (ادريس)', ['MDEE'], $drive],
            ['بريدة', 'البساتين', ['MDEE'], $branch],
            ['بريدة', 'أبو بكر', ['MLT'], $branch],
            ['بريدة', 'الصفراء', ['MDEE'], $branch],
            ['الرس', 'الملك فهد', ['MDEE'], $branch],
            ['عنيزة', 'عمر بن الخطاب (جديد)', ['MDEE', 'MLT'], $branch],
        ];
        $rows = [];
        foreach ($locations as [$city, $location, $codes, $type]) {
            $suffixAr = $type === $branch ? '' : " ({$type})";
            $suffixEn = $type === $kiosk ? ' (Kiosk)' : ($type === $drive ? ' (Drive-thru)' : '');
            $nameAr = $location . $suffixAr;
            $nameEn = ($enLoc[$location] ?? $location) . $suffixEn;
            $regionEn = $cityRegion[$city] ?? 'Riyadh';
            foreach ($codes as $code) {
                $rows[] = [$brandMap[$code], $regionEn, $nameAr, $nameEn];
            }
        }
        return $rows;
    }

    private static function seedUfuqBranches(PDO $pdo): void
    {
        $brands = [];
        foreach ($pdo->query('SELECT id, name_en FROM brands')->fetchAll() as $row) {
            $brands[(string) $row['name_en']] = (int) $row['id'];
        }
        $regions = [];
        foreach ($pdo->query('SELECT id, name_en FROM regions')->fetchAll() as $row) {
            $regions[(string) $row['name_en']] = (int) $row['id'];
        }
        if (!$brands || !$regions) {
            return;
        }
        $exists = $pdo->prepare('SELECT id FROM branches WHERE brand_id = ? AND name_ar = ? LIMIT 1');
        $ins = $pdo->prepare(
            'INSERT INTO branches (brand_id, region_id, name_ar, name_en, sort_order, is_active)
             VALUES (?, ?, ?, ?, ?, 1)'
        );
        $n = 1;
        foreach (self::ufuqBranchSeeds() as $row) {
            [$brandEn, $regionEn, $nameAr, $nameEn] = $row;
            $brandId = $brands[$brandEn] ?? null;
            $regionId = $regions[$regionEn] ?? null;
            if (!$brandId || !$regionId) {
                continue;
            }
            $exists->execute([$brandId, $nameAr]);
            if ($exists->fetch()) {
                $n++;
                continue;
            }
            $ins->execute([$brandId, $regionId, $nameAr, $nameEn, $n]);
            $n++;
        }
    }
}
