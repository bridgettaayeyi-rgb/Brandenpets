<?php

require_once __DIR__ . '/../core/base_class.php';

class ContentClass extends BaseClass
{
    // ==========================================
    // WEBSITE PAGE CONTENT
    // ==========================================

    public function getSection($page, $section)
    {
        return $this->fetchOne(
            "SELECT * FROM site_content
             WHERE page_name = ?
             AND section_key = ?
             AND is_active = 1",
            'ss',
            [$page, $section]
        );
    }

    public function getPageContent($page)
    {
        $records = $this->fetchAll(
            "SELECT * FROM site_content
             WHERE page_name = ?
             AND is_active = 1
             ORDER BY sort_order ASC, id ASC",
            's',
            [$page]
        );

        $sections = [];

        foreach ($records as $record) {
            $sections[$record['section_key']] = $record;
        }

        return $sections;
    }

    public function findSection($id)
    {
        return $this->fetchOne(
            "SELECT * FROM site_content WHERE id = ?",
            'i',
            [$id]
        );
    }

    public function getAllSections($page = null)
    {
        if ($page !== null) {
            return $this->fetchAll(
                "SELECT * FROM site_content
                 WHERE page_name = ?
                 ORDER BY sort_order ASC, id ASC",
                's',
                [$page]
            );
        }

        return $this->fetchAll(
            "SELECT * FROM site_content
             ORDER BY page_name ASC,
                      sort_order ASC,
                      id ASC"
        );
    }

    // Create or update a page section
    public function saveSection($data, $staffId = null)
    {
        return $this->modify(
            "INSERT INTO site_content
             (
                 page_name,
                 section_key,
                 heading,
                 subheading,
                 content,
                 image,
                 video,
                 button_text,
                 button_url,
                 sort_order,
                 is_active,
                 updated_by
             )
             VALUES (
                 ?, ?, ?, ?, ?, ?, ?, ?, ?,
                 ?, ?, ?
             )

             ON DUPLICATE KEY UPDATE
                 heading = VALUES(heading),
                 subheading = VALUES(subheading),
                 content = VALUES(content),
                 image = VALUES(image),
                 video = VALUES(video),
                 button_text = VALUES(button_text),
                 button_url = VALUES(button_url),
                 sort_order = VALUES(sort_order),
                 is_active = VALUES(is_active),
                 updated_by = VALUES(updated_by)",
            'sssssssssiii',
            [
                $data['page_name'],
                $data['section_key'],
                $data['heading'] ?? null,
                $data['subheading'] ?? null,
                $data['content'] ?? null,
                $data['image'] ?? null,
                $data['video'] ?? null,
                $data['button_text'] ?? null,
                $data['button_url'] ?? null,
                $data['sort_order'] ?? 0,
                $data['is_active'] ?? 0,
                $staffId
            ]
        );
    }

    public function setSectionActive(
        $id,
        $active,
        $staffId = null
    ) {
        return $this->modify(
            "UPDATE site_content
             SET is_active = ?,
                 updated_by = ?
             WHERE id = ?",
            'iii',
            [$active ? 1 : 0, $staffId, $id]
        );
    }

    public function deleteSection($id)
    {
        return $this->modify(
            "DELETE FROM site_content
             WHERE id = ?
             AND is_active = 0",
            'i',
            [$id]
        ) === 1;
    }

    // ==========================================
    // HERO SLIDESHOW
    // ==========================================

    public function createHeroSlide($data)
    {
        $alignment = $data['text_alignment'] ?? 'left';

        if (!in_array(
            $alignment,
            ['left', 'center', 'right'],
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid hero text alignment.'
            );
        }

        $duration = max(
            3000,
            min(
                15000,
                (int) ($data['display_duration_ms'] ?? 5000)
            )
        );

        return $this->insert(
            "INSERT INTO hero_slides
             (
                 headline,
                 description,
                 image,
                 mobile_image,
                 primary_button_text,
                 primary_button_url,
                 secondary_button_text,
                 secondary_button_url,
                 text_alignment,
                 sort_order,
                 display_duration_ms,
                 is_active
             )
             VALUES (
                 ?, ?, ?, ?, ?, ?, ?, ?, ?,
                 ?, ?, ?
             )",
            'sssssssssiii',
            [
                $data['headline'],
                $data['description'] ?? null,
                $data['image'],
                $data['mobile_image'] ?? null,
                $data['primary_button_text'] ?? null,
                $data['primary_button_url'] ?? null,
                $data['secondary_button_text'] ?? null,
                $data['secondary_button_url'] ?? null,
                $alignment,
                $data['sort_order'] ?? 0,
                $duration,
                $data['is_active'] ?? 0
            ]
        );
    }

    public function findHeroSlide($id)
    {
        return $this->fetchOne(
            "SELECT * FROM hero_slides WHERE id = ?",
            'i',
            [$id]
        );
    }

    public function getHeroSlides($activeOnly = true)
    {
        $sql = "SELECT * FROM hero_slides";

        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }

        $sql .= " ORDER BY sort_order ASC, id ASC";

        return $this->fetchAll($sql);
    }

    public function updateHeroSlide($id, $data)
    {
        $alignment = $data['text_alignment'] ?? 'left';

        if (!in_array(
            $alignment,
            ['left', 'center', 'right'],
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid hero text alignment.'
            );
        }

        $duration = max(
            3000,
            min(
                15000,
                (int) ($data['display_duration_ms'] ?? 5000)
            )
        );

        return $this->modify(
            "UPDATE hero_slides

             SET headline = ?,
                 description = ?,
                 image = ?,
                 mobile_image = ?,
                 primary_button_text = ?,
                 primary_button_url = ?,
                 secondary_button_text = ?,
                 secondary_button_url = ?,
                 text_alignment = ?,
                 sort_order = ?,
                 display_duration_ms = ?,
                 is_active = ?

             WHERE id = ?",
            'sssssssssiiii',
            [
                $data['headline'],
                $data['description'] ?? null,
                $data['image'],
                $data['mobile_image'] ?? null,
                $data['primary_button_text'] ?? null,
                $data['primary_button_url'] ?? null,
                $data['secondary_button_text'] ?? null,
                $data['secondary_button_url'] ?? null,
                $alignment,
                $data['sort_order'] ?? 0,
                $duration,
                $data['is_active'] ?? 0,
                $id
            ]
        );
    }

    public function setHeroActive($id, $active)
    {
        return $this->modify(
            "UPDATE hero_slides
             SET is_active = ?
             WHERE id = ?",
            'ii',
            [$active ? 1 : 0, $id]
        );
    }

    public function updateHeroOrder($id, $sortOrder)
    {
        return $this->modify(
            "UPDATE hero_slides
             SET sort_order = ?
             WHERE id = ?",
            'ii',
            [$sortOrder, $id]
        );
    }

    public function deleteHeroSlide($id)
    {
        return $this->modify(
            "DELETE FROM hero_slides
             WHERE id = ?
             AND is_active = 0",
            'i',
            [$id]
        ) === 1;
    }

    // ==========================================
    // TEAM MEMBERS
    // ==========================================

    public function createTeamMember($data)
    {
        return $this->insert(
            "INSERT INTO team_members
             (
                 user_id,
                 full_name,
                 job_title,
                 biography,
                 qualifications,
                 specialisation,
                 photo,
                 email,
                 linkedin_url,
                 sort_order,
                 is_active
             )
             VALUES (
                 ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
             )",
            'issssssssii',
            [
                $data['user_id'] ?? null,
                $data['full_name'],
                $data['job_title'],
                $data['biography'] ?? null,
                $data['qualifications'] ?? null,
                $data['specialisation'] ?? null,
                $data['photo'] ?? null,
                $data['email'] ?? null,
                $data['linkedin_url'] ?? null,
                $data['sort_order'] ?? 0,
                $data['is_active'] ?? 0
            ]
        );
    }

    public function findTeamMember($id)
    {
        return $this->fetchOne(
            "SELECT * FROM team_members WHERE id = ?",
            'i',
            [$id]
        );
    }

    public function getTeamMembers($activeOnly = true)
    {
        if ($activeOnly) {
            return $this->fetchAll(
                "SELECT id,
                        full_name,
                        job_title,
                        biography,
                        qualifications,
                        specialisation,
                        photo,
                        linkedin_url,
                        sort_order

                 FROM team_members
                 WHERE is_active = 1
                 ORDER BY sort_order ASC, id ASC"
            );
        }

        return $this->fetchAll(
            "SELECT * FROM team_members
             ORDER BY sort_order ASC, id ASC"
        );
    }

    public function updateTeamMember($id, $data)
    {
        return $this->modify(
            "UPDATE team_members

             SET user_id = ?,
                 full_name = ?,
                 job_title = ?,
                 biography = ?,
                 qualifications = ?,
                 specialisation = ?,
                 photo = ?,
                 email = ?,
                 linkedin_url = ?,
                 sort_order = ?,
                 is_active = ?

             WHERE id = ?",
            'issssssssiii',
            [
                $data['user_id'] ?? null,
                $data['full_name'],
                $data['job_title'],
                $data['biography'] ?? null,
                $data['qualifications'] ?? null,
                $data['specialisation'] ?? null,
                $data['photo'] ?? null,
                $data['email'] ?? null,
                $data['linkedin_url'] ?? null,
                $data['sort_order'] ?? 0,
                $data['is_active'] ?? 0,
                $id
            ]
        );
    }

    public function setTeamMemberActive($id, $active)
    {
        return $this->modify(
            "UPDATE team_members
             SET is_active = ?
             WHERE id = ?",
            'ii',
            [$active ? 1 : 0, $id]
        );
    }

    public function deleteTeamMember($id)
    {
        return $this->modify(
            "DELETE FROM team_members
             WHERE id = ?
             AND is_active = 0",
            'i',
            [$id]
        ) === 1;
    }

    // ==========================================
    // WEBSITE SETTINGS
    // ==========================================

    public function getSetting($key, $default = null)
    {
        $record = $this->fetchOne(
            "SELECT setting_value
             FROM site_settings
             WHERE setting_key = ?",
            's',
            [$key]
        );

        return $record
            ? $record['setting_value']
            : $default;
    }

    public function getSettings($group = null)
    {
        if ($group !== null) {
            $records = $this->fetchAll(
                "SELECT setting_key, setting_value
                 FROM site_settings
                 WHERE setting_group = ?
                 ORDER BY setting_key ASC",
                's',
                [$group]
            );
        } else {
            $records = $this->fetchAll(
                "SELECT setting_key, setting_value
                 FROM site_settings
                 ORDER BY setting_key ASC"
            );
        }

        $settings = [];

        foreach ($records as $record) {
            $settings[$record['setting_key']] =
                $record['setting_value'];
        }

        return $settings;
    }

    public function getAllSettingsAdmin()
    {
        return $this->fetchAll(
            "SELECT * FROM site_settings
             ORDER BY setting_group ASC,
                      setting_key ASC"
        );
    }

    public function getPublicSettings()
    {
        $allowed = [
            'business_name',
            'business_slogan',
            'currency',
            'contact_email',
            'contact_phone',
            'whatsapp_number',
            'business_address',
            'business_hours',
            'google_maps_embed_url',
            'google_maps_directions_url',
            'instagram_url',
            'facebook_url',
            'tiktok_url',
            'delivery_enabled',
            'pickup_enabled',
            'default_delivery_fee',
            'appointment_confirmation_time',
            'holiday_deals_enabled'
        ];

        return array_intersect_key(
            $this->getSettings(),
            array_flip($allowed)
        );
    }

    public function settingEnabled($key)
    {
        return $this->getSetting($key, '0') === '1';
    }

    private function validateSetting($key, $value)
    {
        $allowedSettings = [
            'business_name',
            'business_slogan',
            'currency',
            'contact_email',
            'contact_phone',
            'whatsapp_number',
            'business_address',
            'business_hours',
            'google_maps_embed_url',
            'google_maps_directions_url',
            'instagram_url',
            'facebook_url',
            'tiktok_url',
            'delivery_enabled',
            'pickup_enabled',
            'default_delivery_fee',
            'appointment_confirmation_time',
            'holiday_deals_enabled',
            'maintenance_mode'
        ];

        if (!in_array($key, $allowedSettings, true)) {
            throw new InvalidArgumentException(
                'Unsupported website setting.'
            );
        }
        $booleanSettings = [
            'delivery_enabled',
            'pickup_enabled',
            'holiday_deals_enabled',
            'maintenance_mode'
        ];

        if (!is_scalar($value) && $value !== null) {
            throw new InvalidArgumentException(
                'Invalid setting value.'
            );
        }

        $value = trim((string) $value);

                // Validate the business name
                if (
                    $key === 'business_name' &&
                    (
                        $value === '' ||
                        mb_strlen($value) > 150
                    )
                ) {
                    throw new InvalidArgumentException(
                        'A valid business name is required.'
                    );
                }
        
                // Validate contact and WhatsApp numbers
                if (
                    in_array(
                        $key,
                        ['contact_phone', 'whatsapp_number'],
                        true
                    ) &&
                    $value !== '' &&
                    !preg_match(
                        '/^\+?[0-9]{9,15}$/D',
                        $value
                    )
                ) {
                    throw new InvalidArgumentException(
                        'Invalid contact number.'
                    );
                }

        if (in_array($key, $booleanSettings, true)) {
            if (!in_array($value, ['0', '1'], true)) {
                throw new InvalidArgumentException(
                    'Invalid boolean setting.'
                );
            }
        }

        if ($key === 'currency' && $value !== 'GHS') {
            throw new InvalidArgumentException(
                'Only GHS is currently supported.'
            );
        }

        if (
            $key === 'default_delivery_fee' &&
            $value !== '' &&
            !preg_match(
                '/^\d{1,10}(\.\d{1,2})?$/',
                $value
            )
        ) {
            throw new InvalidArgumentException(
                'Invalid delivery fee.'
            );
        }

        if (
            $key === 'contact_email' &&
            $value !== '' &&
            !filter_var($value, FILTER_VALIDATE_EMAIL)
        ) {
            throw new InvalidArgumentException(
                'Invalid contact email.'
            );
        }

        $urlSettings = [
            'google_maps_embed_url',
            'google_maps_directions_url',
            'instagram_url',
            'facebook_url',
            'tiktok_url'
        ];

        if (
            in_array($key, $urlSettings, true) &&
            $value !== ''
        ) {
            if (
                !filter_var($value, FILTER_VALIDATE_URL) ||
                parse_url($value, PHP_URL_SCHEME) !== 'https'
            ) {
                throw new InvalidArgumentException(
                    'A valid HTTPS URL is required.'
                );
            }
        }

        if (
            $key === 'google_maps_embed_url' &&
            $value !== ''
        ) {
            $host = strtolower(
                parse_url($value, PHP_URL_HOST) ?? ''
            );

            $path = parse_url($value, PHP_URL_PATH) ?? '';

            if (
                !in_array(
                    $host,
                    ['www.google.com', 'google.com'],
                    true
                ) ||
                strpos($path, '/maps/embed') !== 0
            ) {
                throw new InvalidArgumentException(
                    'A Google Maps embed URL is required.'
                );
            }
        }

        return $value;
    }

    public function updateSetting(
        $key,
        $value,
        $staffId = null
    ) {
        $existing = $this->fetchOne(
            "SELECT id FROM site_settings
             WHERE setting_key = ?",
            's',
            [$key]
        );

        if (!$existing) {
            throw new RuntimeException(
                'Unknown website setting.'
            );
        }

        $value = $this->validateSetting($key, $value);

        return $this->modify(
            "UPDATE site_settings

             SET setting_value = ?,
                 updated_by = ?

             WHERE setting_key = ?",
            'sis',
            [$value, $staffId, $key]
        );
    }

    // Save multiple settings atomically
    public function updateSettings(
        $settings,
        $staffId = null
    ) {
        $this->beginTransaction();

        try {
            foreach ($settings as $key => $value) {
                $this->updateSetting(
                    $key,
                    $value,
                    $staffId
                );
            }

            $this->commit();

            return true;

        } catch (Throwable $e) {
            $this->rollback();
            throw $e;
        }
    }

    // ==========================================
    // AUDIT LOGS
    // ==========================================

    public function recordAudit(
        $userId,
        $action,
        $module,
        $recordId = null,
        $description = null,
        $oldValues = null,
        $newValues = null
    ) {
        // Only explicitly selected, non-sensitive
        // values should be supplied by the caller.

        return $this->insert(
            "INSERT INTO audit_logs
             (
                 user_id,
                 action,
                 module,
                 record_id,
                 description,
                 old_values,
                 new_values
             )
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            'ississs',
            [
                $userId,
                $action,
                $module,
                $recordId,
                $description,
                $oldValues === null
                    ? null
                    : json_encode(
                        $oldValues,
                        JSON_THROW_ON_ERROR
                    ),
                $newValues === null
                    ? null
                    : json_encode(
                        $newValues,
                        JSON_THROW_ON_ERROR
                    )
            ]
        );
    }

    public function getAuditLogs(
        $filters = [],
        $limit = 50,
        $offset = 0
    ) {
        $sql = "SELECT a.*,
                       u.name AS user_name

                FROM audit_logs a

                LEFT JOIN users u
                    ON a.user_id = u.id

                WHERE 1 = 1";

        $types = '';
        $params = [];

        foreach (['module', 'action'] as $field) {
            if (!empty($filters[$field])) {
                $sql .= " AND a." . $field . " = ?";
                $types .= 's';
                $params[] = $filters[$field];
            }
        }

        if (!empty($filters['user_id'])) {
            $sql .= " AND a.user_id = ?";
            $types .= 'i';
            $params[] = $filters['user_id'];
        }

        $sql .= " ORDER BY a.created_at DESC,
                           a.id DESC
                  LIMIT ? OFFSET ?";

        $types .= 'ii';

        $params[] = max(1, min(100, (int) $limit));
        $params[] = max(0, (int) $offset);

        return $this->fetchAll(
            $sql,
            $types,
            $params
        );
    }

    public function getStatistics()
    {
        return $this->fetchOne(
            "SELECT
                (
                    SELECT COUNT(*)
                    FROM site_content
                ) AS total_sections,

                (
                    SELECT COUNT(*)
                    FROM hero_slides
                    WHERE is_active = 1
                ) AS active_hero_slides,

                (
                    SELECT COUNT(*)
                    FROM team_members
                    WHERE is_active = 1
                ) AS active_team_members,

                (
                    SELECT COUNT(*)
                    FROM site_settings
                ) AS total_settings"
        );
    }
}
