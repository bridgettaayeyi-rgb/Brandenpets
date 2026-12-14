<?php
class ProductAction
{
    private $products;
    private $categories;
    private $inventory;

    public function __construct()
    {
        $this->products = new ProductClass();
        $this->categories = new CategoryClass();
        $this->inventory = new InventoryClass();
    }

    private function cleanText($value, $maximum = 100)
    {
        if (!is_string($value)) {
            return '';
        }

        return mb_substr(
            trim($value),
            0,
            $maximum
        );
    }

    private function positiveInteger($value)
    {
        if (
            !is_string($value) &&
            !is_int($value)
        ) {
            return null;
        }

        $number = filter_var(
            $value,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1
                ]
            ]
        );

        return $number === false
            ? null
            : $number;
    }

    private function validPrice($value)
    {
        if (
            !is_string($value) &&
            !is_int($value) &&
            !is_float($value)
        ) {
            return null;
        }

        $value = trim((string) $value);

        if (
            !preg_match(
                '/^\d{1,10}(\.\d{1,2})?$/D',
                $value
            )
        ) {
            return null;
        }

        return $value;
    }

    public function prepareFilters($data)
    {
        // The general shop excludes pharmacy products.
        $filters = [
            'product_type' => 'regular'
        ];

        $search = $this->cleanText(
            $data['search'] ?? ''
        );

        if ($search !== '') {
            $filters['search'] = $search;
        }

        $categoryId = $this->positiveInteger(
            $data['category_id'] ?? null
        );

        if ($categoryId !== null) {
            $category = $this->categories
                ->findById($categoryId);

            if (
                $category &&
                (int) $category['is_active'] === 1
            ) {
                $filters['category_id'] = $categoryId;
            }
        }

        $brand = $this->cleanText(
            $data['brand'] ?? ''
        );

        if ($brand !== '') {
            $filters['brand'] = $brand;
        }

        $species = $this->cleanText(
            $data['species'] ?? ''
        );

        if ($species !== '') {
            $filters['species'] = $species;
        }

        $minimum = $this->validPrice(
            $data['min_price'] ?? null
        );

        $maximum = $this->validPrice(
            $data['max_price'] ?? null
        );

        if (
            $minimum !== null &&
            $maximum !== null &&
            (float) $minimum > (float) $maximum
        ) {
            // Correct reversed price boundaries.
            $temporary = $minimum;
            $minimum = $maximum;
            $maximum = $temporary;
        }

        if ($minimum !== null) {
            $filters['min_price'] = $minimum;
        }

        if ($maximum !== null) {
            $filters['max_price'] = $maximum;
        }

        foreach (
            ['in_stock', 'featured', 'on_sale']
            as $field
        ) {
            if (
                isset($data[$field]) &&
                in_array(
                    $data[$field],
                    ['1', 1, true],
                    true
                )
            ) {
                $filters[$field] = true;
            }
        }

        $allowedSorts = [
            'newest',
            'oldest',
            'price_low',
            'price_high',
            'name_asc',
            'name_desc',
            'rating',
            'popular'
        ];

        $sort = $data['sort'] ?? 'newest';

        $filters['sort'] = in_array(
            $sort,
            $allowedSorts,
            true
        ) ? $sort : 'newest';

        return $filters;
    }

    public function search($data, $perPage = 12)
    {
        $filters = $this->prepareFilters($data);

        $perPage = max(
            1,
            min(48, (int) $perPage)
        );

        $page = $this->positiveInteger(
            $data['p'] ?? 1
        ) ?? 1;

        $totalProducts = (int)
            $this->products->countProducts($filters);

        $totalPages = max(
            1,
            (int) ceil($totalProducts / $perPage)
        );

        $page = min($page, $totalPages);

        $offset = ($page - 1) * $perPage;

        $products = $this->products->getProducts(
            $filters,
            $perPage,
            $offset
        );

        return [
            'products' => $products,
            'filters' => $filters,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total_products' => $totalProducts,
                'total_pages' => $totalPages,
                'has_previous' => $page > 1,
                'has_next' => $page < $totalPages
            ]
        ];
    }

    public function getVariantInformation(
        $productId,
        $variantId
    ) {
        $productId = $this->positiveInteger(
            $productId
        );

        $variantId = $this->positiveInteger(
            $variantId
        );

        if (!$productId || !$variantId) {
            return [
                'success' => false,
                'message' => 'Invalid product selection.'
            ];
        }

        $product = $this->products
            ->findById($productId);

        if (
            !$product ||
            $product['status'] !== 'active' ||
            $product['product_type'] !== 'regular'
        ) {
            return [
                'success' => false,
                'message' => 'Product unavailable.'
            ];
        }

        $category = $this->categories->findById(
            $product['category_id']
        );

        if (
            !$category ||
            (int) $category['is_active'] !== 1
        ) {
            return [
                'success' => false,
                'message' => 'Product unavailable.'
            ];
        }

        // Retrieve variants belonging to this product.
        $variants = $this->products
            ->getVariants($productId);

        $variant = null;

        foreach ($variants as $record) {
            if (
                (int) $record['id'] === $variantId &&
                (int) $record['is_active'] === 1
            ) {
                $variant = $record;
                break;
            }
        }

        if (!$variant) {
            return [
                'success' => false,
                'message' => 'Product option unavailable.'
            ];
        }

        $price = $this->products->getPrice(
            $productId,
            $variantId
        );

        if ($price === null) {
            return [
                'success' => false,
                'message' => 'Product price unavailable.'
            ];
        }

        $stock = max(
            0,
            (int) $variant['stock_quantity']
        );

        return [
            'success' => true,

            'product_id' => $productId,

            'variant_id' => $variantId,

            'variant_name' =>
                $variant['variant_name'],

            'size' => $variant['size'],

            'colour' => $variant['colour'],

            'sku' => $variant['sku'],

            'price' => number_format(
                (float) $price,
                2,
                '.',
                ''
            ),

            'currency' => 'GHS',

            'available_stock' => $stock,

            'in_stock' => $stock > 0,

            'image' =>
                $variant['image']
                ?: $product['image']
        ];
    }
}
