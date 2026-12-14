<?php

require_once __DIR__ . '/../core/base_class.php';

class GalleryClass extends BaseClass
{
    // Create a gallery item
    public function create($data)
    {
        $type = $data['media_type'] ?? 'image';

        if (!in_array($type, ['image', 'video'], true)) {
            throw new InvalidArgumentException(
                'Invalid gallery media type.'
            );
        }

        return $this->insert(
            "INSERT INTO gallery
             (
                 title,
                 description,
                 category,
                 media_type,
                 media_path,
                 thumbnail,
                 alt_text,
                 uploaded_by,
                 sort_order,
                 is_featured,
                 is_published
             )
             VALUES (
                 ?, ?, ?, ?, ?, ?, ?,
                 ?, ?, ?, ?
             )",
            'sssssssiiii',
            [
                $data['title'],
                $data['description'] ?? null,
                $data['category'] ?? null,
                $type,
                $data['media_path'],
                $data['thumbnail'] ?? null,
                $data['alt_text'] ?? null,
                $data['uploaded_by'] ?? null,
                $data['sort_order'] ?? 0,
                $data['is_featured'] ?? 0,
                $data['is_published'] ?? 0
            ]
        );
    }

    // Retrieve gallery item by ID
    public function findById($id)
    {
        return $this->fetchOne(
            "SELECT * FROM gallery WHERE id = ?",
            'i',
            [$id]
        );
    }

    // Retrieve published gallery item
    public function findPublic($id)
    {
        return $this->fetchOne(
            "SELECT id,
                    title,
                    description,
                    category,
                    media_type,
                    media_path,
                    thumbnail,
                    alt_text,
                    created_at

             FROM gallery

             WHERE id = ?
             AND is_published = 1",
            'i',
            [$id]
        );
    }

    // Build gallery filters
    private function buildFilters(
        $filters,
        $admin = false
    ) {
        $conditions = $admin
            ? ['1 = 1']
            : ['is_published = 1'];

        $types = '';
        $params = [];

        foreach (['category', 'media_type'] as $field) {
            if (!empty($filters[$field])) {
                $conditions[] = $field . ' = ?';
                $types .= 's';
                $params[] = $filters[$field];
            }
        }

        if (!empty($filters['featured'])) {
            $conditions[] = 'is_featured = 1';
        }

        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $conditions[] = "(
                title LIKE ?
                OR description LIKE ?
                OR alt_text LIKE ?
            )";

            $types .= 'sss';

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        if (
            $admin &&
            isset($filters['is_published']) &&
            $filters['is_published'] !== ''
        ) {
            $conditions[] = 'is_published = ?';
            $types .= 'i';
            $params[] = (int) $filters['is_published'];
        }

        return [
            'where' => implode(' AND ', $conditions),
            'types' => $types,
            'params' => $params
        ];
    }

    // Retrieve public gallery
    public function getGallery(
        $filters = [],
        $limit = 24,
        $offset = 0
    ) {
        $query = $this->buildFilters($filters);

        $sql = "SELECT id,
                       title,
                       description,
                       category,
                       media_type,
                       media_path,
                       thumbnail,
                       alt_text,
                       is_featured,
                       created_at

                FROM gallery

                WHERE " . $query['where'] . "

                ORDER BY sort_order ASC,
                         created_at DESC,
                         id DESC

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

    // Count public gallery items
    public function countGallery($filters = [])
    {
        $query = $this->buildFilters($filters);

        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM gallery
             WHERE " . $query['where'],
            $query['types'],
            $query['params']
        );

        return (int) $result['total'];
    }

    // Retrieve featured media
    public function getFeatured($limit = 8)
    {
        return $this->getGallery(
            ['featured' => true],
            $limit
        );
    }

    // Retrieve published images
    public function getImages($limit = 24, $offset = 0)
    {
        return $this->getGallery(
            ['media_type' => 'image'],
            $limit,
            $offset
        );
    }

    // Retrieve published videos
    public function getVideos($limit = 12, $offset = 0)
    {
        return $this->getGallery(
            ['media_type' => 'video'],
            $limit,
            $offset
        );
    }

    // Retrieve gallery categories
    public function getCategories()
    {
        $records = $this->fetchAll(
            "SELECT DISTINCT category
             FROM gallery

             WHERE is_published = 1
             AND category IS NOT NULL
             AND category != ''

             ORDER BY category ASC"
        );

        return array_column($records, 'category');
    }

    // ==========================================
    // ADMIN GALLERY MANAGEMENT
    // ==========================================

    public function getAllAdmin(
        $filters = [],
        $limit = 30,
        $offset = 0
    ) {
        $query = $this->buildFilters($filters, true);

        $sql = "SELECT * FROM gallery

                WHERE " . $query['where'] . "

                ORDER BY sort_order ASC,
                         created_at DESC,
                         id DESC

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

    // Update gallery information
    public function update($id, $data)
    {
        return $this->modify(
            "UPDATE gallery

             SET title = ?,
                 description = ?,
                 category = ?,
                 alt_text = ?,
                 sort_order = ?

             WHERE id = ?",
            'ssssii',
            [
                $data['title'],
                $data['description'] ?? null,
                $data['category'] ?? null,
                $data['alt_text'] ?? null,
                $data['sort_order'] ?? 0,
                $id
            ]
        );
    }

    // Replace media file information
    public function updateMedia(
        $id,
        $mediaType,
        $mediaPath,
        $thumbnail = null
    ) {
        if (!in_array(
            $mediaType,
            ['image', 'video'],
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid media type.'
            );
        }

        return $this->modify(
            "UPDATE gallery

             SET media_type = ?,
                 media_path = ?,
                 thumbnail = ?,
                 is_published = 0

             WHERE id = ?",
            'sssi',
            [
                $mediaType,
                $mediaPath,
                $thumbnail,
                $id
            ]
        );
    }

    // Publish or unpublish media
    public function setPublished($id, $published)
    {
        return $this->modify(
            "UPDATE gallery
             SET is_published = ?
             WHERE id = ?",
            'ii',
            [$published ? 1 : 0, $id]
        );
    }

    // Feature or unfeature gallery item
    public function setFeatured($id, $featured)
    {
        return $this->modify(
            "UPDATE gallery
             SET is_featured = ?
             WHERE id = ?",
            'ii',
            [$featured ? 1 : 0, $id]
        );
    }

    // Change gallery display order
    public function updateSortOrder($id, $sortOrder)
    {
        return $this->modify(
            "UPDATE gallery
             SET sort_order = ?
             WHERE id = ?",
            'ii',
            [$sortOrder, $id]
        );
    }

    // Delete an unpublished gallery record
    public function delete($id)
    {
        return $this->modify(
            "DELETE FROM gallery
             WHERE id = ?
             AND is_published = 0",
            'i',
            [$id]
        ) === 1;
    }

    // Gallery statistics
    public function getStatistics()
    {
        return $this->fetchOne(
            "SELECT COUNT(*) AS total_media,

                COALESCE(SUM(
                    media_type = 'image'
                ), 0) AS total_images,

                COALESCE(SUM(
                    media_type = 'video'
                ), 0) AS total_videos,

                COALESCE(SUM(
                    is_published = 1
                ), 0) AS published_media,

                COALESCE(SUM(
                    is_published = 0
                ), 0) AS unpublished_media,

                COALESCE(SUM(
                    is_featured = 1
                    AND is_published = 1
                ), 0) AS featured_media

             FROM gallery"
        );
    }
}
