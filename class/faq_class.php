<?php

require_once __DIR__ . '/../core/base_class.php';

class FaqClass extends BaseClass
{
    // Create FAQ
    public function create($data)
    {
        return $this->insert(
            "INSERT INTO faqs
             (
                 category,
                 question,
                 answer,
                 sort_order,
                 is_featured,
                 is_active
             )
             VALUES (?, ?, ?, ?, ?, ?)",
            'sssiii',
            [
                $data['category'],
                $data['question'],
                $data['answer'],
                $data['sort_order'] ?? 0,
                $data['is_featured'] ?? 0,
                $data['is_active'] ?? 0
            ]
        );
    }

    // Retrieve FAQ by ID
    public function findById($id)
    {
        return $this->fetchOne(
            "SELECT * FROM faqs WHERE id = ?",
            'i',
            [$id]
        );
    }

    // Retrieve public FAQ
    public function findPublic($id)
    {
        return $this->fetchOne(
            "SELECT * FROM faqs
             WHERE id = ?
             AND is_active = 1",
            'i',
            [$id]
        );
    }

    // Build reusable FAQ filters
    private function buildFilters(
        $filters,
        $admin = false
    ) {
        $conditions = $admin
            ? ['1 = 1']
            : ['is_active = 1'];

        $types = '';
        $params = [];

        if (!empty($filters['category'])) {
            $conditions[] = 'category = ?';
            $types .= 's';
            $params[] = $filters['category'];
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $conditions[] = "(
                question LIKE ?
                OR answer LIKE ?
                OR category LIKE ?
            )";

            $types .= 'sss';

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        if (!empty($filters['featured'])) {
            $conditions[] = 'is_featured = 1';
        }

        if (
            $admin &&
            isset($filters['is_active']) &&
            $filters['is_active'] !== ''
        ) {
            $conditions[] = 'is_active = ?';
            $types .= 'i';
            $params[] = (int) $filters['is_active'];
        }

        return [
            'where' => implode(' AND ', $conditions),
            'types' => $types,
            'params' => $params
        ];
    }

    // Retrieve active FAQs
    public function getFaqs(
        $filters = [],
        $limit = 30,
        $offset = 0
    ) {
        $query = $this->buildFilters($filters);

        $sql = "SELECT * FROM faqs

                WHERE " . $query['where'] . "

                ORDER BY sort_order ASC, id ASC

                LIMIT ? OFFSET ?";

        $params = $query['params'];

        $params[] = max(1, min(100, (int) $limit));
        $params[] = max(0, (int) $offset);

        return $this->fetchAll(
            $sql,
            $query['types'] . 'ii',
            $params
        );
    }

    // Count active FAQs
    public function countFaqs($filters = [])
    {
        $query = $this->buildFilters($filters);

        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM faqs
             WHERE " . $query['where'],
            $query['types'],
            $query['params']
        );

        return (int) $result['total'];
    }

    // Retrieve homepage FAQs
    public function getFeatured($limit = 4)
    {
        return $this->getFaqs(
            ['featured' => true],
            $limit
        );
    }

    // Search FAQ content
    public function search($keyword, $limit = 20)
    {
        if (trim($keyword) === '') {
            return [];
        }

        return $this->getFaqs(
            ['search' => trim($keyword)],
            $limit
        );
    }

    // Retrieve FAQ categories
    public function getCategories()
    {
        $records = $this->fetchAll(
            "SELECT DISTINCT category
             FROM faqs

             WHERE is_active = 1
             AND category IS NOT NULL
             AND category != ''

             ORDER BY category ASC"
        );

        return array_column($records, 'category');
    }

    // Group FAQs by category
    public function getGroupedFaqs($filters = [])
    {
        $grouped = [];
        $offset = 0;

        do {
            $records = $this->getFaqs(
                $filters,
                100,
                $offset
            );

            foreach ($records as $record) {
                $category = $record['category']
                    ?: 'General';

                $grouped[$category][] = $record;
            }

            $offset += count($records);

        } while (count($records) === 100);

        return $grouped;
    }

    // ==========================================
    // ADMIN FAQ MANAGEMENT
    // ==========================================

    public function getAllAdmin(
        $filters = [],
        $limit = 30,
        $offset = 0
    ) {
        $query = $this->buildFilters($filters, true);

        $sql = "SELECT * FROM faqs

                WHERE " . $query['where'] . "

                ORDER BY category ASC,
                         sort_order ASC,
                         id ASC

                LIMIT ? OFFSET ?";

        $params = $query['params'];

        $params[] = max(1, min(100, (int) $limit));
        $params[] = max(0, (int) $offset);

        return $this->fetchAll(
            $sql,
            $query['types'] . 'ii',
            $params
        );
    }

    // Update FAQ
    public function update($id, $data)
    {
        return $this->modify(
            "UPDATE faqs

             SET category = ?,
                 question = ?,
                 answer = ?,
                 sort_order = ?,
                 is_featured = ?,
                 is_active = 0

             WHERE id = ?",
            'sssiii',
            [
                $data['category'],
                $data['question'],
                $data['answer'],
                $data['sort_order'] ?? 0,
                $data['is_featured'] ?? 0,
                $id
            ]
        );
    }

    // Publish or deactivate FAQ
    public function setActive($id, $active)
    {
        return $this->modify(
            "UPDATE faqs
             SET is_active = ?
             WHERE id = ?",
            'ii',
            [$active ? 1 : 0, $id]
        );
    }

    // Feature or unfeature FAQ
    public function setFeatured($id, $featured)
    {
        return $this->modify(
            "UPDATE faqs
             SET is_featured = ?
             WHERE id = ?",
            'ii',
            [$featured ? 1 : 0, $id]
        );
    }

    // Change FAQ display order
    public function updateSortOrder($id, $sortOrder)
    {
        return $this->modify(
            "UPDATE faqs
             SET sort_order = ?
             WHERE id = ?",
            'ii',
            [$sortOrder, $id]
        );
    }

    // Delete inactive FAQ
    public function delete($id)
    {
        return $this->modify(
            "DELETE FROM faqs
             WHERE id = ?
             AND is_active = 0",
            'i',
            [$id]
        ) === 1;
    }

    // FAQ statistics
    public function getStatistics()
    {
        return $this->fetchOne(
            "SELECT COUNT(*) AS total_faqs,

                COALESCE(SUM(
                    is_active = 1
                ), 0) AS active_faqs,

                COALESCE(SUM(
                    is_active = 0
                ), 0) AS inactive_faqs,

                COALESCE(SUM(
                    is_featured = 1
                    AND is_active = 1
                ), 0) AS featured_faqs,

                COUNT(DISTINCT category)
                    AS total_categories

             FROM faqs"
        );
    }
}
