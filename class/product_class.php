<?php

require_once __DIR__ . '/../core/base_class.php';

class ProductClass extends BaseClass
{
    // Create a product
    public function create($data)
    {
        $sql = "INSERT INTO products
                (
                    category_id, name, slug, sku,
                    brand, description, short_description,
                    price, sale_price, stock_quantity,
                    low_stock_threshold, image,
                    suitable_for, product_type,
                    status, is_featured
                )
                VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?,
                    ?, ?, ?, ?, ?, ?, ?, ?
                )";

        return $this->insert(
            $sql,
            'issssssssiissssi',
            [
                $data['category_id'],
                $data['name'],
                $data['slug'],
                $data['sku'],
                $data['brand'] ?? null,
                $data['description'] ?? null,
                $data['short_description'] ?? null,
                $data['price'],
                $data['sale_price'] ?? null,
                $data['stock_quantity'] ?? 0,
                $data['low_stock_threshold'] ?? 5,
                $data['image'] ?? null,
                $data['suitable_for'] ?? null,
                $data['product_type'] ?? 'regular',
                $data['status'] ?? 'draft',
                $data['is_featured'] ?? 0
            ]
        );
    }

    // Find a product by ID
    public function findById($id)
    {
        $sql = "SELECT p.*, c.name AS category_name,
                       c.slug AS category_slug
                FROM products p
                INNER JOIN categories c
                    ON p.category_id = c.id
                WHERE p.id = ?";

        return $this->fetchOne($sql, 'i', [$id]);
    }

    // Find an active product by slug
    public function findBySlug($slug)
    {
        $sql = "SELECT p.*, c.name AS category_name,
                       c.slug AS category_slug
                FROM products p
                INNER JOIN categories c
                    ON p.category_id = c.id
                WHERE p.slug = ?
                AND p.status = 'active'
                AND c.is_active = 1";

        return $this->fetchOne($sql, 's', [$slug]);
    }

    // Find a product by SKU
    public function findBySku($sku)
    {
        return $this->fetchOne(
            "SELECT * FROM products WHERE sku = ?",
            's',
            [$sku]
        );
    }

    // Check whether a product slug exists
    public function slugExists($slug, $excludeId = null)
    {
        if ($excludeId !== null) {
            return $this->fetchOne(
                "SELECT id FROM products
                 WHERE slug = ? AND id != ?",
                'si',
                [$slug, $excludeId]
            ) !== null;
        }

        return $this->fetchOne(
            "SELECT id FROM products WHERE slug = ?",
            's',
            [$slug]
        ) !== null;
    }

    // Check whether SKU exists
    public function skuExists($sku, $excludeId = null)
    {
        if ($excludeId !== null) {
            return $this->fetchOne(
                "SELECT id FROM products
                 WHERE sku = ? AND id != ?",
                'si',
                [$sku, $excludeId]
            ) !== null;
        }

        return $this->fetchOne(
            "SELECT id FROM products WHERE sku = ?",
            's',
            [$sku]
        ) !== null;
    }

    // Build shared product search filters
    private function buildFilters($filters)
    {
        $conditions = [
            "p.status = 'active'",
            "c.is_active = 1"
        ];

        $types = '';
        $params = [];

        // Search by product name, brand or description
        if (!empty($filters['search'])) {
            $search = '%' . $filters['search'] . '%';

            $conditions[] = "(
                p.name LIKE ?
                OR p.brand LIKE ?
                OR p.description LIKE ?
                OR p.sku LIKE ?
            )";

            $types .= 'ssss';

            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        // Filter by category and direct subcategories
        if (!empty($filters['category_id'])) {
            $conditions[] = "(
                p.category_id = ?
                OR c.parent_id = ?
            )";

            $types .= 'ii';

            $params[] = $filters['category_id'];
            $params[] = $filters['category_id'];
        }

        // Filter by brand
        if (!empty($filters['brand'])) {
            $conditions[] = "p.brand = ?";
            $types .= 's';
            $params[] = $filters['brand'];
        }

        // Filter by suitable pet species
        if (!empty($filters['species'])) {
            $conditions[] = "p.suitable_for LIKE ?";
            $types .= 's';
            $params[] = '%' . $filters['species'] . '%';
        }

        // Filter regular or pharmacy products
        if (!empty($filters['product_type'])) {
            $conditions[] = "p.product_type = ?";
            $types .= 's';
            $params[] = $filters['product_type'];
        }

        // Minimum displayed price
        if (
            isset($filters['min_price']) &&
            $filters['min_price'] !== ''
        ) {
            $conditions[] = "q.display_price >= ?";
            $types .= 's';
            $params[] = $filters['min_price'];
        }

        // Maximum displayed price
        if (
            isset($filters['max_price']) &&
            $filters['max_price'] !== ''
        ) {
            $conditions[] = "q.display_price <= ?";
            $types .= 's';
            $params[] = $filters['max_price'];
        }

        // Show only available products
        if (!empty($filters['in_stock'])) {
            $conditions[] = "q.available_stock > 0";
        }

        // Show featured products
        if (!empty($filters['featured'])) {
            $conditions[] = "p.is_featured = 1";
        }

        // Show discounted non-variant products
        if (!empty($filters['on_sale'])) {
            $conditions[] = "q.has_variants = 0
                AND p.sale_price IS NOT NULL
                AND p.sale_price < p.price";
        }

        return [
            'where' => implode(' AND ', $conditions),
            'types' => $types,
            'params' => $params
        ];
    }

    // Calculate display price and available stock
    private function catalogueJoin()
    {
        return "
            FROM products p

            INNER JOIN categories c
                ON p.category_id = c.id

            INNER JOIN (
                SELECT pr.id,

                    CASE
                        WHEN COUNT(v.id) > 0
                        THEN MIN(
                            CASE
                                WHEN v.is_active = 1
                                THEN v.price
                            END
                        )
                        ELSE COALESCE(
                            pr.sale_price,
                            pr.price
                        )
                    END AS display_price,

                    CASE
                        WHEN COUNT(v.id) > 0
                        THEN COALESCE(
                            SUM(
                                CASE
                                    WHEN v.is_active = 1
                                    THEN v.stock_quantity
                                    ELSE 0
                                END
                            ), 0
                        )
                        ELSE pr.stock_quantity
                    END AS available_stock,

                    CASE
                        WHEN COUNT(v.id) > 0 THEN 1
                        ELSE 0
                    END AS has_variants

                FROM products pr

                LEFT JOIN product_variants v
                    ON v.product_id = pr.id

                GROUP BY pr.id,
                         pr.price,
                         pr.sale_price,
                         pr.stock_quantity
            ) q ON q.id = p.id
        ";
    }

    // Search and filter shop products
    public function getProducts(
        $filters = [],
        $limit = 12,
        $offset = 0
    ) {
        $query = $this->buildFilters($filters);

        // Only approved sorting expressions are allowed
        $sortOptions = [
            'newest' => 'p.created_at DESC',
            'oldest' => 'p.created_at ASC',
            'price_low' => 'q.display_price ASC',
            'price_high' => 'q.display_price DESC',
            'name_asc' => 'p.name ASC',
            'name_desc' => 'p.name DESC',
            'popular' => 'total_sold DESC',
            'top_rated' => 'average_rating DESC'
        ];

        $sort = $sortOptions[
            $filters['sort'] ?? 'newest'
        ] ?? $sortOptions['newest'];

        $limit = max(1, min(100, (int) $limit));
        $offset = max(0, (int) $offset);

        $sql = "SELECT p.*,
                       c.name AS category_name,
                       q.display_price,
                       q.available_stock,
                       q.has_variants,

                       (
                           SELECT COALESCE(AVG(r.rating), 0)
                           FROM reviews r
                           WHERE r.product_id = p.id
                           AND r.review_type = 'product'
                           AND r.status = 'approved'
                       ) AS average_rating,

                       (
                           SELECT COUNT(*)
                           FROM reviews r
                           WHERE r.product_id = p.id
                           AND r.review_type = 'product'
                           AND r.status = 'approved'
                       ) AS review_count,

                       (
                           SELECT COALESCE(SUM(oi.quantity), 0)
                           FROM order_items oi
                           INNER JOIN orders o
                               ON oi.order_id = o.id
                           WHERE oi.product_id = p.id
                           AND o.payment_status = 'paid'
                           AND o.order_status != 'cancelled'
                       ) AS total_sold

                " . $this->catalogueJoin() . "

                WHERE " . $query['where'] . "
                AND q.display_price IS NOT NULL

                ORDER BY " . $sort . ", p.id DESC
                LIMIT ? OFFSET ?";

        $params = $query['params'];
        $params[] = $limit;
        $params[] = $offset;

        return $this->fetchAll(
            $sql,
            $query['types'] . 'ii',
            $params
        );
    }

    // Count filtered products for pagination
    public function countProducts($filters = [])
    {
        $query = $this->buildFilters($filters);

        $sql = "SELECT COUNT(*) AS total
                " . $this->catalogueJoin() . "
                WHERE " . $query['where'] . "
                AND q.display_price IS NOT NULL";

        $result = $this->fetchOne(
            $sql,
            $query['types'],
            $query['params']
        );

        return (int) $result['total'];
    }

    // Featured products for homepage
    public function getFeatured($limit = 8)
    {
        return $this->getProducts(
            [
                'featured' => true,
                'product_type' => 'regular'
            ],
            $limit
        );
    }

    // Latest products
    public function getNewArrivals($limit = 8)
    {
        return $this->getProducts(
            [
                'sort' => 'newest',
                'product_type' => 'regular'
            ],
            $limit
        );
    }

    // Discounted products
    public function getSaleProducts($limit = 12)
    {
        return $this->getProducts(
            [
                'on_sale' => true,
                'product_type' => 'regular'
            ],
            $limit
        );
    }

    // Retrieve available brands
    public function getBrands()
    {
        $sql = "SELECT DISTINCT p.brand
                FROM products p
                INNER JOIN categories c
                    ON p.category_id = c.id
                WHERE p.status = 'active'
                AND c.is_active = 1
                AND p.brand IS NOT NULL
                AND p.brand != ''
                ORDER BY p.brand ASC";

        return array_column(
            $this->fetchAll($sql),
            'brand'
        );
    }

    // Related products
    public function getRelated(
        $productId,
        $categoryId,
        $limit = 4
    ) {
        $products = $this->getProducts(
            ['category_id' => $categoryId],
            $limit + 1
        );

        $related = [];

        foreach ($products as $product) {
            if ((int) $product['id'] !== (int) $productId) {
                $related[] = $product;
            }
        }

        return array_slice($related, 0, $limit);
    }

    // Retrieve products for admin dashboard
    // Retrieve products for admin dashboard
public function getAllAdmin(
    $search = '',
    $status = '',
    $limit = 20,
    $offset = 0,
    $productType = ''
) {
    $search = '%' . trim($search) . '%';

    $sql = "SELECT p.*, c.name AS category_name
            FROM products p
            INNER JOIN categories c
                ON p.category_id = c.id
            WHERE (
                p.name LIKE ?
                OR p.sku LIKE ?
                OR p.brand LIKE ?
            )";

    $types = 'sss';
    $params = [$search, $search, $search];

    if ($status !== '') {
        $sql .= " AND p.status = ?";
        $types .= 's';
        $params[] = $status;
    }

    if ($productType !== '') {
        $sql .= " AND p.product_type = ?";
        $types .= 's';
        $params[] = $productType;
    }

    $sql .= " ORDER BY p.created_at DESC, p.id DESC
              LIMIT ? OFFSET ?";

    $types .= 'ii';
    $params[] = max(1, min(100, (int) $limit));
    $params[] = max(0, (int) $offset);

    return $this->fetchAll($sql, $types, $params);
}


// Count admin products
public function countAdmin(
    $search = '',
    $status = '',
    $productType = ''
) {
    $search = '%' . trim($search) . '%';

    $sql = "SELECT COUNT(*) AS total
            FROM products p
            INNER JOIN categories c
                ON p.category_id = c.id
            WHERE (
                p.name LIKE ?
                OR p.sku LIKE ?
                OR p.brand LIKE ?
            )";

    $types = 'sss';
    $params = [$search, $search, $search];

    if ($status !== '') {
        $sql .= " AND p.status = ?";
        $types .= 's';
        $params[] = $status;
    }

    if ($productType !== '') {
        $sql .= " AND p.product_type = ?";
        $types .= 's';
        $params[] = $productType;
    }

    $result = $this->fetchOne(
        $sql,
        $types,
        $params
    );

    return (int) ($result['total'] ?? 0);
}
    // Update product information
    // Stock is managed separately by InventoryClass
    public function update($id, $data)
    {
        $sql = "UPDATE products
                SET category_id = ?,
                    name = ?,
                    slug = ?,
                    sku = ?,
                    brand = ?,
                    description = ?,
                    short_description = ?,
                    price = ?,
                    sale_price = ?,
                    low_stock_threshold = ?,
                    image = ?,
                    suitable_for = ?,
                    product_type = ?,
                    status = ?,
                    is_featured = ?
                WHERE id = ?";

        return $this->modify(
            $sql,
            'issssssssissssii',
            [
                $data['category_id'],
                $data['name'],
                $data['slug'],
                $data['sku'],
                $data['brand'] ?? null,
                $data['description'] ?? null,
                $data['short_description'] ?? null,
                $data['price'],
                $data['sale_price'] ?? null,
                $data['low_stock_threshold'] ?? 5,
                $data['image'] ?? null,
                $data['suitable_for'] ?? null,
                $data['product_type'] ?? 'regular',
                $data['status'] ?? 'draft',
                $data['is_featured'] ?? 0,
                $id
            ]
        );
    }

    // Update product status
    public function updateStatus($id, $status)
    {
        return $this->modify(
            "UPDATE products
             SET status = ?
             WHERE id = ?",
            'si',
            [$status, $id]
        );
    }

    // Feature or unfeature a product
    public function setFeatured($id, $isFeatured)
    {
        return $this->modify(
            "UPDATE products
             SET is_featured = ?
             WHERE id = ?",
            'ii',
            [$isFeatured, $id]
        );
    }

    // Archive a product instead of permanently deleting it
    public function delete($id)
    {
        return $this->updateStatus($id, 'inactive');
    }

    // ==========================================
    // PRODUCT IMAGES
    // ==========================================

    public function getImages($productId)
    {
        return $this->fetchAll(
            "SELECT * FROM product_images
             WHERE product_id = ?
             ORDER BY sort_order ASC, id ASC",
            'i',
            [$productId]
        );
    }

    public function addImage(
        $productId,
        $imagePath,
        $altText = null,
        $sortOrder = 0
    ) {
        $sql = "INSERT INTO product_images
                (product_id, image_path,
                 alt_text, sort_order)
                VALUES (?, ?, ?, ?)";

        return $this->insert(
            $sql,
            'issi',
            [$productId, $imagePath, $altText, $sortOrder]
        );
    }

    public function updateMainImage($productId, $image)
    {
        return $this->modify(
            "UPDATE products
             SET image = ?
             WHERE id = ?",
            'si',
            [$image, $productId]
        );
    }

    public function deleteImage($imageId, $productId)
    {
        return $this->modify(
            "DELETE FROM product_images
             WHERE id = ? AND product_id = ?",
            'ii',
            [$imageId, $productId]
        );
    }

    public function updateImageOrder(
        $imageId,
        $productId,
        $sortOrder
    ) {
        return $this->modify(
            "UPDATE product_images
             SET sort_order = ?
             WHERE id = ? AND product_id = ?",
            'iii',
            [$sortOrder, $imageId, $productId]
        );
    }

    // ==========================================
    // PRODUCT VARIANTS
    // ==========================================

    public function getVariants(
        $productId,
        $activeOnly = true
    ) {
        $sql = "SELECT * FROM product_variants
                WHERE product_id = ?";

        if ($activeOnly) {
            $sql .= " AND is_active = 1";
        }

        $sql .= " ORDER BY price ASC, id ASC";

        return $this->fetchAll(
            $sql,
            'i',
            [$productId]
        );
    }

    public function findVariant($variantId, $productId)
    {
        return $this->fetchOne(
            "SELECT * FROM product_variants
             WHERE id = ? AND product_id = ?",
            'ii',
            [$variantId, $productId]
        );
    }

    public function variantSkuExists(
        $sku,
        $excludeId = null
    ) {
        if ($excludeId !== null) {
            return $this->fetchOne(
                "SELECT id FROM product_variants
                 WHERE sku = ? AND id != ?",
                'si',
                [$sku, $excludeId]
            ) !== null;
        }

        return $this->fetchOne(
            "SELECT id FROM product_variants
             WHERE sku = ?",
            's',
            [$sku]
        ) !== null;
    }

    public function addVariant($productId, $data)
    {
        $sql = "INSERT INTO product_variants
                (
                    product_id, sku, variant_name,
                    size, colour, price,
                    stock_quantity, image, is_active
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

        return $this->insert(
            $sql,
            'isssssisi',
            [
                $productId,
                $data['sku'],
                $data['variant_name'],
                $data['size'] ?? null,
                $data['colour'] ?? null,
                $data['price'],
                $data['stock_quantity'] ?? 0,
                $data['image'] ?? null,
                $data['is_active'] ?? 1
            ]
        );
    }

    public function updateVariant(
        $variantId,
        $productId,
        $data
    ) {
        $sql = "UPDATE product_variants
                SET sku = ?,
                    variant_name = ?,
                    size = ?,
                    colour = ?,
                    price = ?,
                    image = ?,
                    is_active = ?
                WHERE id = ? AND product_id = ?";

        return $this->modify(
            $sql,
            'ssssssiii',
            [
                $data['sku'],
                $data['variant_name'],
                $data['size'] ?? null,
                $data['colour'] ?? null,
                $data['price'],
                $data['image'] ?? null,
                $data['is_active'] ?? 1,
                $variantId,
                $productId
            ]
        );
    }

    public function deleteVariant($variantId, $productId)
    {
        return $this->modify(
            "UPDATE product_variants
             SET is_active = 0
             WHERE id = ? AND product_id = ?",
            'ii',
            [$variantId, $productId]
        );
    }

    // Retrieve current price for a purchasable selection
    public function getPrice($productId, $variantId = null)
    {
        $product = $this->findById($productId);

        if (!$product || $product['status'] !== 'active') {
            return null;
        }

        if ($variantId !== null) {
            $variant = $this->findVariant(
                $variantId,
                $productId
            );

            if (!$variant || !$variant['is_active']) {
                return null;
            }

            return $variant['price'];
        }

        // A variant must be selected for variant products
        if (!empty($this->getVariants($productId, false))) {
            return null;
        }

        return $product['sale_price'] ?? $product['price'];
    }
}
