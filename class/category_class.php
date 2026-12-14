<?php

require_once __DIR__ . '/../core/base_class.php';

class CategoryClass extends BaseClass
{
    // Create a category
    public function create($data)
    {
        $sql = "INSERT INTO categories
                (parent_id, name, slug, description,
                 image, is_active)
                VALUES (?, ?, ?, ?, ?, ?)";

        return $this->insert(
            $sql,
            'issssi',
            [
                $data['parent_id'] ?? null,
                $data['name'],
                $data['slug'],
                $data['description'] ?? null,
                $data['image'] ?? null,
                $data['is_active'] ?? 1
            ]
        );
    }

    // Find category by ID
    public function findById($id)
    {
        return $this->fetchOne(
            "SELECT * FROM categories WHERE id = ?",
            'i',
            [$id]
        );
    }

    // Find category by slug
    public function findBySlug($slug)
    {
        return $this->fetchOne(
            "SELECT * FROM categories
             WHERE slug = ? AND is_active = 1",
            's',
            [$slug]
        );
    }

    // Retrieve categories for admin
    public function getAll()
    {
        $sql = "SELECT c.*, p.name AS parent_name
                FROM categories c
                LEFT JOIN categories p
                    ON c.parent_id = p.id
                ORDER BY c.name ASC";

        return $this->fetchAll($sql);
    }

    // Retrieve active categories
    public function getActive()
    {
        return $this->fetchAll(
            "SELECT * FROM categories
             WHERE is_active = 1
             ORDER BY name ASC"
        );
    }

    // Retrieve main categories
    public function getParents()
    {
        return $this->fetchAll(
            "SELECT * FROM categories
             WHERE parent_id IS NULL
             AND is_active = 1
             ORDER BY name ASC"
        );
    }

    // Retrieve subcategories
    public function getChildren($parentId)
    {
        return $this->fetchAll(
            "SELECT * FROM categories
             WHERE parent_id = ?
             AND is_active = 1
             ORDER BY name ASC",
            'i',
            [$parentId]
        );
    }

    // Retrieve categories with product counts
    public function getWithProductCount()
    {
        $sql = "SELECT c.*,
                       (
                           SELECT COUNT(*)
                           FROM products p
                           WHERE p.category_id = c.id
                           AND p.status = 'active'
                       ) AS product_count
                FROM categories c
                WHERE c.is_active = 1
                ORDER BY c.name ASC";

        return $this->fetchAll($sql);
    }

    // Check whether slug already exists
    public function slugExists($slug, $excludeId = null)
    {
        if ($excludeId !== null) {
            return $this->fetchOne(
                "SELECT id FROM categories
                 WHERE slug = ? AND id != ?",
                'si',
                [$slug, $excludeId]
            ) !== null;
        }

        return $this->fetchOne(
            "SELECT id FROM categories WHERE slug = ?",
            's',
            [$slug]
        ) !== null;
    }

    // Update category
    public function update($id, $data)
    {
        $sql = "UPDATE categories
                SET parent_id = ?,
                    name = ?,
                    slug = ?,
                    description = ?,
                    image = ?,
                    is_active = ?
                WHERE id = ?";

        return $this->modify(
            $sql,
            'issssii',
            [
                $data['parent_id'] ?? null,
                $data['name'],
                $data['slug'],
                $data['description'] ?? null,
                $data['image'] ?? null,
                $data['is_active'] ?? 1,
                $id
            ]
        );
    }

    // Check for circular category relationships
    public function validParent($categoryId, $parentId)
    {
        $visited = [];

        while ($parentId !== null) {
            $parentId = (int) $parentId;

            if (
                $parentId === (int) $categoryId ||
                in_array($parentId, $visited, true)
            ) {
                return false;
            }

            $visited[] = $parentId;

            $parent = $this->findById($parentId);

            if (!$parent) {
                return false;
            }

            $parentId = $parent['parent_id'];
        }

        return true;
    }

    // Activate or deactivate a category
    public function updateStatus($id, $isActive)
    {
        return $this->modify(
            "UPDATE categories
             SET is_active = ?
             WHERE id = ?",
            'ii',
            [$isActive, $id]
        );
    }

    // Count products belonging to a category
    public function countProducts($categoryId)
    {
        $result = $this->fetchOne(
            "SELECT COUNT(*) AS total
             FROM products
             WHERE category_id = ?",
            'i',
            [$categoryId]
        );

        return (int) $result['total'];
    }

    // Delete an unused category
    public function delete($id)
    {
        return $this->modify(
            "DELETE FROM categories
             WHERE id = ?
             AND NOT EXISTS (
                 SELECT 1 FROM products
                 WHERE category_id = ?
             )",
            'ii',
            [$id, $id]
        );
    }
}
