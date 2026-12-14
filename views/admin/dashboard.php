<?php

$activeModule = $activeModule ?? 'overview';
$moduleTitle = $moduleTitle ?? 'Overview';
$pageTitle = $pageTitle ?? 'Administration';

$modules = $modules ?? [];
$sidebarGroups = $sidebarGroups ?? [];
$moduleData = $moduleData ?? [];
$filters = $filters ?? [];
$staff = $staff ?? [];

$isAdmin = $isAdmin ?? false;
$isSuperAdmin = $isSuperAdmin ?? false;
$canApprovePharmacy = $canApprovePharmacy ?? false;

$unreadNotifications = (int) ($unreadNotifications ?? 0);
$recentNotifications = $recentNotifications ?? [];

$adminRoute = $adminRoute ?? 'admin';
$dataRoute = $dataRoute ?? 'admin_data';
$operationRoute = $operationRoute ?? 'admin_operation';
$notificationRoute = $notificationRoute ?? 'admin_notification';
$logoutRoute = $logoutRoute ?? 'logout';

$staffName = $staff['name'] ?? 'Staff Member';

$staffRole = ucwords(
    str_replace('_', ' ', $staff['role'] ?? 'staff')
);

$staffInitial = mb_strtoupper(
    mb_substr($staffName, 0, 1)
);

// ==========================================
// SHARED DASHBOARD HELPERS
// ==========================================

$adminMoney = static function ($amount) {
    return 'GH₵ ' . number_format((float) $amount, 2);
};

$adminLabel = static function ($value) {
    return ucwords(
        str_replace('_', ' ', (string) $value)
    );
};

$adminDate = static function (
    $value,
    $format = 'd M Y'
) {
    if (empty($value)) {
        return '—';
    }

    $timestamp = strtotime($value);

    return $timestamp
        ? date($format, $timestamp)
        : '—';
};

$adminStatus = static function ($status) use ($adminLabel) {

    $status = (string) $status;

    $success = [
        'active', 'paid', 'completed',
        'confirmed', 'approved', 'delivered',
        'published', 'responded', 'available',
        'success'
    ];

    $warning = [
        'pending', 'processing', 'reserved',
        'in_progress', 'unread', 'low_stock',
        'reschedule_requested','shipped', 'dispatched', 
        'in_transit'
    ];

    $danger = [
        'cancelled', 'failed', 'declined',
        'rejected', 'suspended', 'expired',
        'out_of_stock'
    ];

    $class = 'neutral';

    if (in_array($status, $success, true)) {
        $class = 'success';
    } elseif (in_array($status, $warning, true)) {
        $class = 'warning';
    } elseif (in_array($status, $danger, true)) {
        $class = 'danger';
    }

    return '<span class="admin-status admin-status--'
        . e($class) . '">'
        . e($adminLabel($status))
        . '</span>';
};

$adminImage = static function ($path) {

    if (
        !is_string($path) ||
        strpos($path, '..') !== false ||
        !preg_match(
            '#^(uploads|assets/images)/[a-zA-Z0-9/_\-.]+\.(jpg|jpeg|png|webp)$#iD',
            $path
        )
    ) {
        return null;
    }

    return BASE_URL . '/' . $path;
};

$staffImage = $adminImage(
    $staff['profile_image'] ?? null
);

?>
<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <meta name="csrf-token"
          content="<?= e(Security::csrfToken()) ?>">

    <meta name="robots"
          content="noindex, nofollow">

    <title>
        <?= e($pageTitle) ?> | <?= e(APP_NAME) ?>
    </title>

    <link rel="preconnect"
          href="https://fonts.googleapis.com">

    <link rel="preconnect"
          href="https://fonts.gstatic.com"
          crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700&display=swap"
          rel="stylesheet">

    <link rel="stylesheet"
          href="<?= e(asset('css/style.css')) ?>">

    <link rel="stylesheet"
          href="<?= e(asset('css/components.css')) ?>">

    <link rel="stylesheet"
          href="<?= e(asset('css/admin.css')) ?>">

</head>

<body class="admin-body"
      data-admin-dashboard
      data-base-url="<?= e(BASE_URL) ?>"
      data-active-module="<?= e($activeModule) ?>"
      data-admin-route="<?= e($adminRoute) ?>"
      data-data-route="<?= e($dataRoute) ?>"
      data-operation-route="<?= e($operationRoute) ?>"
      data-notification-route="<?= e($notificationRoute) ?>">

<a href="#admin-main" class="skip-link">
    Skip to main content
</a>

<div class="admin-shell">

    <!-- ===================================
         SIDEBAR
    ==================================== -->

    <aside class="admin-sidebar"
           id="admin-sidebar"
           data-admin-sidebar>

        <div class="admin-brand">

            <a href="<?= e(url($adminRoute)) ?>"
               class="admin-brand__link">

                <span class="admin-brand__icon">
                    <i data-lucide="paw-print"></i>
                </span>

                <span>
                    <strong><?= e(APP_NAME) ?></strong>
                    <small>Administration</small>
                </span>

            </a>

            <button type="button"
                    class="admin-sidebar-close"
                    data-admin-sidebar-close
                    aria-label="Close navigation">

                <i data-lucide="x"></i>

            </button>

        </div>

        <nav class="admin-navigation"
             aria-label="Administrative navigation">

            <?php foreach ($sidebarGroups as $group => $items): ?>

                <div class="admin-nav-group">

                    <h2 class="admin-nav-heading">
                        <?= e($group) ?>
                    </h2>

                    <?php foreach ($items as $module): ?>

                        <?php

                        $key = $module['key'];

                        $isActive = $key === $activeModule;

                        ?>

                        <a href="<?= e($module['url']) ?>"
                           class="admin-nav-link <?= $isActive ? 'is-active' : '' ?>"
                           data-admin-module="<?= e($key) ?>"
                           <?= $isActive ? 'aria-current="page"' : '' ?>>

                            <i data-lucide="<?= e($module['icon'] ?? 'layout-grid') ?>"></i>

                            <span>
                                <?= e($module['title']) ?>
                            </span>

                            <?php if ($key === 'notifications'): ?>

                                <span class="admin-nav-count"
                                      data-admin-unread-count
                                      <?= $unreadNotifications === 0 ? 'hidden' : '' ?>>

                                    <?= $unreadNotifications ?>

                                </span>

                            <?php endif; ?>

                        </a>

                    <?php endforeach; ?>

                </div>

            <?php endforeach; ?>

        </nav>

        <div class="admin-sidebar-footer">

            <a href="<?= e(url('home')) ?>"
               class="admin-nav-link"
               target="_blank"
               rel="noopener noreferrer">

                <i data-lucide="external-link"></i>

                <span>View Website</span>

            </a>

            <form method="POST"
                  action="<?= e(url($logoutRoute)) ?>">

                <?= Security::csrfField() ?>

                <button type="submit"
                        class="admin-nav-link admin-logout">

                    <i data-lucide="log-out"></i>

                    <span>Sign Out</span>

                </button>

            </form>

        </div>

    </aside>

    <button type="button"
            class="admin-sidebar-overlay"
            data-admin-sidebar-close
            aria-label="Close navigation"
            hidden>
    </button>

    <!-- ===================================
         MAIN WORKSPACE
    ==================================== -->

    <div class="admin-workspace">

        <!-- DASHBOARD HEADER -->

        <header class="admin-header">

            <div class="admin-header-left">

                <button type="button"
                        class="admin-icon-button"
                        data-admin-sidebar-toggle
                        aria-label="Toggle navigation"
                        aria-controls="admin-sidebar"
                        aria-expanded="false">

                    <i data-lucide="menu"></i>

                </button>

                <div class="admin-breadcrumb">

                    <a href="<?= e(url($adminRoute)) ?>">
                        Administration
                    </a>

                    <i data-lucide="chevron-right"></i>

                    <span data-admin-module-title>
                        <?= e($moduleTitle) ?>
                    </span>

                </div>

            </div>

            <div class="admin-header-right">

                <!-- NOTIFICATIONS -->

                <div class="admin-notification-wrapper">

                    <button type="button"
                            class="admin-icon-button admin-notification-button"
                            data-admin-notification-toggle
                            aria-label="Notifications"
                            aria-controls="admin-notification-panel"
                            aria-expanded="false">

                        <i data-lucide="bell"></i>

                        <span class="admin-notification-count"
                              data-admin-unread-count
                              <?= $unreadNotifications === 0 ? 'hidden' : '' ?>>

                            <?= $unreadNotifications ?>

                        </span>

                    </button>

                    <section class="admin-notification-panel"
                             id="admin-notification-panel"
                             data-admin-notification-panel
                             hidden>

                        <div class="admin-notification-heading">

                            <h2>Notifications</h2>

                            <button type="button"
                                    class="admin-text-button"
                                    data-admin-notification-operation="mark_all_read">

                                Mark all as read

                            </button>

                        </div>

                        <div class="admin-notification-list">

                            <?php if (empty($recentNotifications)): ?>

                                <p class="admin-empty-message">
                                    No notifications yet.
                                </p>

                            <?php else: ?>

                                <?php foreach ($recentNotifications as $notification): ?>

                                    <article class="admin-notification-item <?= empty($notification['is_read']) ? 'is-unread' : '' ?>"
                                             data-admin-notification-id="<?= (int) $notification['id'] ?>">

                                        <div class="admin-notification-content">

                                            <strong>
                                                <?= e($notification['title'] ?? 'Notification') ?>
                                            </strong>

                                            <p>
                                                <?= e($notification['message'] ?? '') ?>
                                            </p>

                                            <small>
                                                <?= e($adminDate(
                                                    $notification['created_at'] ?? null,
                                                    'd M Y, g:i A'
                                                )) ?>
                                            </small>

                                        </div>

                                        <?php if (empty($notification['is_read'])): ?>

                                            <button type="button"
                                                    class="admin-icon-button"
                                                    data-admin-notification-operation="mark_read"
                                                    aria-label="Mark as read">

                                                <i data-lucide="check"></i>

                                            </button>

                                        <?php endif; ?>

                                    </article>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </div>

                        <?php if (isset($modules['notifications'])): ?>

                            <a href="<?= e($modules['notifications']['url']) ?>"
                               class="admin-notification-footer">

                                View all notifications

                            </a>

                        <?php endif; ?>

                    </section>

                </div>

                <!-- STAFF IDENTITY -->

                <div class="admin-staff">

                    <div class="admin-staff-avatar">

                        <?php if ($staffImage): ?>

                            <img src="<?= e($staffImage) ?>"
                                 alt="Staff profile">

                        <?php else: ?>

                            <span><?= e($staffInitial) ?></span>

                        <?php endif; ?>

                    </div>

                    <div class="admin-staff-details">

                        <strong><?= e($staffName) ?></strong>

                        <small><?= e($staffRole) ?></small>

                    </div>

                </div>

            </div>

        </header>

        <!-- =================================
             MODULE CONTENT
        ================================== -->

        <main class="admin-main"
              id="admin-main"
              tabindex="-1">

            <div class="admin-page-heading">

                <div>

                    <h1 data-admin-page-title>
                        <?= e($moduleTitle) ?>
                    </h1>

                    <p>
                        Manage your business operations.
                    </p>

                </div>

                <button type="button"
                        class="btn btn-outline"
                        data-admin-refresh>

                    <i data-lucide="refresh-cw"></i>

                    Refresh

                </button>

            </div>

            <!-- OPERATION FEEDBACK -->

            <div class="admin-feedback"
                 data-admin-feedback
                 role="status"
                 aria-live="polite"
                 hidden>
            </div>

            <!-- LOADING STATE -->

            <div class="admin-loading"
                 data-admin-loading
                 role="status"
                 hidden>

                <span class="admin-spinner"></span>

                Loading records...

            </div>

            <!-- SERVER ERROR -->

            <?php if (empty($moduleData['success'])): ?>

                <div class="admin-feedback admin-feedback--error"
                     role="alert">

                    <i data-lucide="alert-circle"></i>

                    <?= e(
                        $moduleData['message']
                        ?? 'Unable to load this module.'
                    ) ?>

                </div>

            <?php endif; ?>

            <div class="admin-module-content"
                 data-admin-module-content>

                
<?php if ($activeModule === 'overview' && !empty($moduleData['success'])): ?>

<?php

$statistics = $moduleData['statistics'] ?? [];
$charts = $moduleData['charts'] ?? [];
$recentRecords = $moduleData['recent_records'] ?? [];
$alerts = $moduleData['alerts'] ?? [];

$orderStats = $statistics['orders'] ?? [];
$appointmentStats = $statistics['appointments'] ?? [];

$monthlySales = $charts['monthly_sales'] ?? [];

$recentOrders = $recentRecords['orders'] ?? [];
$pendingAppointments = $recentRecords['appointments'] ?? [];

$currentYear = (int) date('Y');

// ==========================================
// PREPARE KEY PERFORMANCE INDICATORS
// ==========================================

$kpis = [];

if (
    isset($modules['orders']) &&
    isset($orderStats['paid_order_value'])
) {
    $kpis[] = [
        'label' => 'Paid Order Value',
        'value' => $adminMoney(
            $orderStats['paid_order_value']
        ),
        'icon' => 'wallet',
        'description' => 'Non-cancelled paid orders',
        'module' => 'orders',
        'colour' => 'primary'
    ];
}

if (
    isset($modules['orders']) &&
    isset($orderStats['total_orders'])
) {
    $kpis[] = [
        'label' => 'Total Orders',
        'value' => number_format(
            (int) $orderStats['total_orders']
        ),
        'icon' => 'shopping-bag',
        'description' => 'All recorded orders',
        'module' => 'orders',
        'colour' => 'blue'
    ];
}

if (
    isset($modules['customers']) &&
    isset($statistics['total_customers'])
) {
    $kpis[] = [
        'label' => 'Total Customers',
        'value' => number_format(
            (int) $statistics['total_customers']
        ),
        'icon' => 'users',
        'description' => 'Registered customers',
        'module' => 'customers',
        'colour' => 'purple'
    ];
}

if (
    isset($modules['appointments']) &&
    isset($appointmentStats['total_appointments'])
) {
    $kpis[] = [
        'label' => 'Appointments',
        'value' => number_format(
            (int) $appointmentStats['total_appointments']
        ),
        'icon' => 'calendar-days',
        'description' => 'All recorded appointments',
        'module' => 'appointments',
        'colour' => 'green'
    ];
}

// ==========================================
// PREPARE MONTHLY SALES
// ==========================================

$salesByMonth = array_fill(1, 12, 0.0);

foreach ($monthlySales as $record) {

    $month = (int) ($record['month'] ?? 0);

    if ($month >= 1 && $month <= 12) {

        $salesByMonth[$month] =
            (float) ($record['total_sales'] ?? 0);
    }
}

$maximumSales = max($salesByMonth);

$annualSales = array_sum($salesByMonth);

$monthNames = [
    1 => 'Jan',
    2 => 'Feb',
    3 => 'Mar',
    4 => 'Apr',
    5 => 'May',
    6 => 'Jun',
    7 => 'Jul',
    8 => 'Aug',
    9 => 'Sep',
    10 => 'Oct',
    11 => 'Nov',
    12 => 'Dec'
];

// ==========================================
// PREPARE OPERATIONAL ALERTS
// ==========================================

$operationalAlerts = [];

$addAlert = static function (
    $label,
    $count,
    $icon,
    $module,
    $severity,
    $parameters = [],
    $limited = false
) use (&$operationalAlerts, $modules, $adminRoute) {

    if (!isset($modules[$module])) {
        return;
    }

    $count = (int) $count;

    if ($count <= 0) {
        return;
    }

    $operationalAlerts[] = [
        'label' => $label,
        'count' => $limited && $count >= 10
            ? '10+'
            : (string) $count,
        'icon' => $icon,
        'severity' => $severity,
        'url' => url(
            $adminRoute,
            array_merge(
                $parameters,
                ['module' => $module]
            )
        )
    ];
};

$addAlert(
    'Pending orders',
    $orderStats['pending_orders'] ?? 0,
    'shopping-bag',
    'orders',
    'warning',
    ['status' => 'pending']
);

$addAlert(
    'Pending appointments',
    $appointmentStats['pending_appointments'] ?? 0,
    'calendar-clock',
    'appointments',
    'warning',
    ['status' => 'pending']
);

$addAlert(
    'Reschedule requests',
    $appointmentStats['reschedule_requests'] ?? 0,
    'calendar-range',
    'appointments',
    'warning',
    ['status' => 'reschedule_requested']
);

$addAlert(
    'Low stock items',
    count($alerts['low_stock'] ?? []),
    'package-minus',
    'inventory',
    'warning',
    [],
    true
);

$addAlert(
    'Out-of-stock items',
    count($alerts['out_of_stock'] ?? []),
    'package-x',
    'inventory',
    'danger',
    [],
    true
);

$addAlert(
    'Expired pharmacy products',
    count($alerts['expired_products'] ?? []),
    'shield-alert',
    'pharmacy',
    'danger',
    [],
    true
);

$addAlert(
    'Expiring pharmacy products',
    count($alerts['expiring_products'] ?? []),
    'clock-alert',
    'pharmacy',
    'warning',
    [],
    true
);

$addAlert(
    'Unread customer messages',
    $alerts['unread_messages'] ?? 0,
    'mail',
    'contacts',
    'info',
    ['status' => 'unread']
);

?>

<!-- =====================================
     WELCOME SECTION
====================================== -->

<section class="admin-welcome">

    <div>

        <span class="admin-eyebrow">
            Business Dashboard
        </span>

        <h2>
            Welcome back, <?= e(explode(' ', trim($staffName))[0]) ?>.
        </h2>

        <p>
            Monitor business performance and manage
            your daily operations.
        </p>

    </div>

    <div class="admin-welcome-date">

        <i data-lucide="calendar"></i>

        <span>
            <?= e(date('l, d F Y')) ?>
        </span>

    </div>

</section>

<!-- =====================================
     KEY PERFORMANCE INDICATORS
====================================== -->

<?php if (!empty($kpis)): ?>

    <section class="admin-kpi-grid"
             aria-label="Key performance indicators">

        <?php foreach ($kpis as $kpi): ?>

            <a href="<?= e($modules[$kpi['module']]['url']) ?>"
               class="admin-kpi-card">

                <div class="admin-kpi-top">

                    <span class="admin-kpi-icon admin-kpi-icon--<?= e($kpi['colour']) ?>">

                        <i data-lucide="<?= e($kpi['icon']) ?>"></i>

                    </span>

                    <i data-lucide="arrow-up-right"
                       class="admin-kpi-arrow"></i>

                </div>

                <span class="admin-kpi-label">
                    <?= e($kpi['label']) ?>
                </span>

                <strong class="admin-kpi-value">
                    <?= e($kpi['value']) ?>
                </strong>

                <small>
                    <?= e($kpi['description']) ?>
                </small>

            </a>

        <?php endforeach; ?>

    </section>

<?php endif; ?>

<!-- =====================================
     SALES AND OPERATIONAL ALERTS
====================================== -->

<div class="admin-overview-grid">

    <?php if (
        isset($modules['orders']) &&
        array_key_exists('monthly_sales', $charts)
    ): ?>

        <section class="admin-panel admin-sales-panel">

            <div class="admin-panel-heading">

                <div>

                    <h2>Sales Performance</h2>

                    <p>
                        Monthly paid order value
                        for <?= $currentYear ?>
                    </p>

                </div>

                <span class="admin-year-label">
                    <?= $currentYear ?>
                </span>

            </div>

            <div class="admin-sales-summary">

                <span>Year-to-date paid order value</span>

                <strong>
                    <?= e($adminMoney($annualSales)) ?>
                </strong>

            </div>

            <?php if ($maximumSales <= 0): ?>

                <div class="admin-chart-empty">

                    <i data-lucide="chart-no-axes-combined"></i>

                    <h3>No sales recorded yet</h3>

                    <p>
                        Sales will appear here when
                        customers complete payments.
                    </p>

                </div>

            <?php else: ?>

                <div class="admin-chart-scroll">

                    <div class="admin-sales-chart"
                         aria-label="Monthly sales chart">

                        <?php foreach ($salesByMonth as $month => $sales): ?>

                            <?php

                            $height = $maximumSales > 0
                                ? max(
                                    0,
                                    min(
                                        100,
                                        ($sales / $maximumSales) * 100
                                    )
                                )
                                : 0;

                            ?>

                            <div class="admin-chart-column">

                                <div class="admin-chart-track">

                                    <div class="admin-chart-bar"
                                         style="height: <?= number_format($height, 2, '.', '') ?>%;"
                                         title="<?= e(
                                             $monthNames[$month]
                                             . ': '
                                             . $adminMoney($sales)
                                         ) ?>">
                                    </div>

                                </div>

                                <span class="admin-chart-label">
                                    <?= e($monthNames[$month]) ?>
                                </span>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </div>

                <details class="admin-chart-data">

                    <summary>View monthly figures</summary>

                    <div class="admin-table-wrapper">

                        <table class="admin-table">

                            <thead>
                                <tr>
                                    <th>Month</th>
                                    <th>Paid order value</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($salesByMonth as $month => $sales): ?>

                                    <tr>

                                        <td>
                                            <?= e($monthNames[$month]) ?>
                                        </td>

                                        <td>
                                            <?= e($adminMoney($sales)) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                </details>

            <?php endif; ?>

        </section>

    <?php endif; ?>

    <!-- OPERATIONAL ALERTS -->

    <section class="admin-panel admin-alert-panel">

        <div class="admin-panel-heading">

            <div>

                <h2>Needs Attention</h2>

                <p>Outstanding operational tasks</p>

            </div>

            <i data-lucide="bell-ring"></i>

        </div>

        <?php if (empty($operationalAlerts)): ?>

            <div class="admin-empty-state">

                <i data-lucide="circle-check"></i>

                <h3>No outstanding alerts</h3>

                <p>
                    No alerts were returned for your
                    accessible modules.
                </p>

            </div>

        <?php else: ?>

            <div class="admin-alert-list">

                <?php foreach ($operationalAlerts as $alert): ?>

                    <a href="<?= e($alert['url']) ?>"
                       class="admin-alert-item">

                        <span class="admin-alert-icon admin-alert-icon--<?= e($alert['severity']) ?>">

                            <i data-lucide="<?= e($alert['icon']) ?>"></i>

                        </span>

                        <span class="admin-alert-label">
                            <?= e($alert['label']) ?>
                        </span>

                        <strong class="admin-alert-count">
                            <?= e($alert['count']) ?>
                        </strong>

                        <i data-lucide="chevron-right"></i>

                    </a>

                <?php endforeach; ?>

            </div>

        <?php endif; ?>

    </section>

</div>

<!-- =====================================
     ORDER STATUS SUMMARY
====================================== -->

<?php if (
    isset($modules['orders']) &&
    !empty($orderStats)
): ?>

    <?php

    $orderStatusSummary = [
        'pending' => 'pending_orders',
        'processing' => 'processing_orders',
        'shipped' => 'shipped_orders',
        'delivered' => 'delivered_orders',
        'cancelled' => 'cancelled_orders'
    ];

    ?>

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>

                <h2>Order Status Summary</h2>

                <p>Selected order fulfilment stages</p>

            </div>

            <a href="<?= e($modules['orders']['url']) ?>"
               class="admin-text-link">

                Manage Orders

                <i data-lucide="arrow-right"></i>

            </a>

        </div>

        <div class="admin-status-grid">

            <?php foreach ($orderStatusSummary as $status => $field): ?>

                <?php if (isset($orderStats[$field])): ?>

                    <a href="<?= e(url(
                        $adminRoute,
                        [
                            'module' => 'orders',
                            'status' => $status
                        ]
                    )) ?>"
                       class="admin-status-summary">

                        <?= $adminStatus($status) ?>

                        <strong>
                            <?= number_format(
                                (int) $orderStats[$field]
                            ) ?>
                        </strong>

                    </a>

                <?php endif; ?>

            <?php endforeach; ?>

        </div>

    </section>

<?php endif; ?>

<!-- =====================================
     RECENT ORDERS
====================================== -->

<?php if (
    isset($modules['orders']) &&
    array_key_exists('orders', $recentRecords)
): ?>

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>

                <h2>Recent Orders</h2>

                <p>Latest customer purchases</p>

            </div>

            <a href="<?= e($modules['orders']['url']) ?>"
               class="admin-text-link">

                View All Orders

                <i data-lucide="arrow-right"></i>

            </a>

        </div>

        <?php if (empty($recentOrders)): ?>

            <div class="admin-empty-state">

                <i data-lucide="shopping-bag"></i>

                <h3>No orders yet</h3>

                <p>
                    Customer orders will appear here.
                </p>

            </div>

        <?php else: ?>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Payment</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($recentOrders as $order): ?>

                            <tr>

                                <td>

                                    <a class="admin-table-reference"
                                       href="<?= e(url(
                                           $adminRoute,
                                           [
                                               'module' => 'orders',
                                               'search' => $order['order_number'] ?? ''
                                           ]
                                       )) ?>">

                                        <?= e(
                                            $order['order_number']
                                            ?? '#' . (int) $order['id']
                                        ) ?>

                                    </a>

                                </td>

                                <td>
                                    <?= e($order['customer_name'] ?? '—') ?>
                                </td>

                                <td>
                                    <?= e($adminDate(
                                        $order['created_at'] ?? null
                                    )) ?>
                                </td>

                                <td>
                                    <?= e($adminMoney(
                                        $order['total_amount'] ?? 0
                                    )) ?>
                                </td>

                                <td>
                                    <?= $adminStatus(
                                        $order['payment_status'] ?? 'unknown'
                                    ) ?>
                                </td>

                                <td>
                                    <?= $adminStatus(
                                        $order['order_status'] ?? 'unknown'
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

<?php endif; ?>

<!-- =====================================
     PENDING APPOINTMENTS
====================================== -->

<?php if (
    isset($modules['appointments']) &&
    array_key_exists('appointments', $recentRecords)
): ?>

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>

                <h2>Pending Appointments</h2>

                <p>Bookings awaiting confirmation</p>

            </div>

            <a href="<?= e(url(
                $adminRoute,
                [
                    'module' => 'appointments',
                    'status' => 'pending'
                ]
            )) ?>"
               class="admin-text-link">

                Manage Appointments

                <i data-lucide="arrow-right"></i>

            </a>

        </div>

        <?php if (empty($pendingAppointments)): ?>

            <div class="admin-empty-state">

                <i data-lucide="calendar-check"></i>

                <h3>No pending appointments</h3>

                <p>
                    New booking requests will appear here.
                </p>

            </div>

        <?php else: ?>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>
                            <th>Reference</th>
                            <th>Customer</th>
                            <th>Service</th>
                            <th>Pet</th>
                            <th>Preferred Date</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($pendingAppointments as $appointment): ?>

                            <tr>

                                <td>

                                    <a class="admin-table-reference"
                                       href="<?= e(url(
                                           $adminRoute,
                                           [
                                               'module' => 'appointments',
                                               'search' => $appointment['appointment_number'] ?? ''
                                           ]
                                       )) ?>">

                                        <?= e(
                                            $appointment['appointment_number']
                                            ?? '#' . (int) $appointment['id']
                                        ) ?>

                                    </a>

                                </td>

                                <td>
                                    <?= e($appointment['customer_name'] ?? '—') ?>
                                </td>

                                <td>
                                    <?= e($appointment['service_name'] ?? '—') ?>
                                </td>

                                <td>
                                    <?= e($appointment['pet_name'] ?? '—') ?>
                                </td>

                                <td>
                                    <?= e($adminDate(
                                        $appointment['preferred_date'] ?? null
                                    )) ?>
                                </td>

                                <td>
                                    <?= $adminStatus(
                                        $appointment['status'] ?? 'pending'
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

<?php endif; ?>

<!-- =====================================
     ADDITIONAL BUSINESS STATISTICS
====================================== -->

<?php

$summaryModules = [
    'payments' => 'payments',
    'inventory' => 'inventory',
    'appointments' => 'appointments',
    'training' => 'training',
    'pets' => 'pets',
    'pet_inquiries' => 'pet_inquiries',
    'pharmacy_requests' => 'pharmacy_requests',
    'reviews' => 'reviews',
    'community' => 'community',
    'contacts' => 'contacts'
];

$businessSummaries = [];

foreach ($summaryModules as $key => $module) {

    if (
        !isset($modules[$module]) ||
        empty($statistics[$key]) ||
        !is_array($statistics[$key])
    ) {
        continue;
    }

    $metrics = [];

    foreach ($statistics[$key] as $field => $value) {

        if (!is_numeric($value)) {
            continue;
        }

        $metrics[$field] = $value;
    }

    if (!empty($metrics)) {

        $businessSummaries[] = [
            'title' => $modules[$module]['title'],
            'icon' => $modules[$module]['icon'],
            'url' => $modules[$module]['url'],
            'metrics' => $metrics
        ];
    }
}

?>

<?php if (!empty($businessSummaries)): ?>

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>

                <h2>Business Operations</h2>

                <p>
                    Performance across accessible departments
                </p>

            </div>

        </div>

        <div class="admin-business-grid">

            <?php foreach ($businessSummaries as $summary): ?>

                <article class="admin-business-card">

                    <div class="admin-business-heading">

                        <i data-lucide="<?= e($summary['icon']) ?>"></i>

                        <h3><?= e($summary['title']) ?></h3>

                    </div>

                    <dl class="admin-metric-list">

                        <?php foreach ($summary['metrics'] as $field => $value): ?>

                            <?php

                            $isMoney = preg_match(
                                '/amount|revenue|sales|value|refund_amount/i',
                                $field
                            );

                            $formattedValue = $isMoney
                                ? $adminMoney($value)
                                : number_format(
                                    (float) $value,
                                    floor((float) $value) == (float) $value
                                        ? 0
                                        : 2
                                );

                            ?>

                            <div>

                                <dt>
                                    <?= e($adminLabel($field)) ?>
                                </dt>

                                <dd>
                                    <?= e($formattedValue) ?>
                                </dd>

                            </div>

                        <?php endforeach; ?>

                    </dl>

                    <a href="<?= e($summary['url']) ?>"
                       class="admin-text-link">

                        Manage

                        <i data-lucide="arrow-right"></i>

                    </a>

                </article>

            <?php endforeach; ?>

        </div>

    </section>

<?php endif; ?>

<!-- =====================================
     QUICK MANAGEMENT LINKS
====================================== -->

<?php

$quickActions = [
    'products' => 'Manage Products',
    'orders' => 'Manage Orders',
    'inventory' => 'Manage Inventory',
    'appointments' => 'Manage Bookings',
    'pets' => 'Manage Pets',
    'pharmacy_requests' => 'Review Pharmacy Requests',
    'contacts' => 'Customer Messages',
    'promotions' => 'Manage Promotions',
    'content' => 'Website Content',
    'settings' => 'Business Settings'
];

$availableQuickActions = array_intersect_key(
    $quickActions,
    $modules
);

?>

<?php if (!empty($availableQuickActions)): ?>

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>

                <h2>Quick Management</h2>

                <p>Access frequently used modules</p>

            </div>

        </div>

        <div class="admin-quick-grid">

            <?php foreach ($availableQuickActions as $key => $label): ?>

                <a href="<?= e($modules[$key]['url']) ?>"
                   class="admin-quick-card">

                    <i data-lucide="<?= e($modules[$key]['icon']) ?>"></i>

                    <span><?= e($label) ?></span>

                    <i data-lucide="chevron-right"></i>

                </a>

            <?php endforeach; ?>

        </div>

    </section>

<?php endif; ?>

<?php endif; ?>


<?php

// ==========================================
// SHARED ADMINISTRATIVE MODULE HELPERS
// ==========================================

$records = $moduleData['records'] ?? [];
$pagination = $moduleData['pagination'] ?? [];
$additionalData = $moduleData['additional_data'] ?? [];

$adminJson = static function ($data) {

    return e(json_encode(
        $data,
        JSON_HEX_TAG |
        JSON_HEX_AMP |
        JSON_HEX_APOS |
        JSON_HEX_QUOT |
        JSON_INVALID_UTF8_SUBSTITUTE
    ));
};

// Generate reusable administrative operation buttons.

$adminActionButton = static function (
    $label,
    $module,
    $operation,
    $title,
    $fields = [],
    $description = '',
    $icon = 'pencil',
    $variant = 'outline'
) use ($adminJson) {

    $configuration = [
        'module' => $module,
        'operation' => $operation,
        'title' => $title,
        'description' => $description,
        'fields' => $fields
    ];

    ?>

<button type="button"
        class="btn btn-<?= e($variant) ?> admin-action-button"
        data-admin-action="<?= $adminJson($configuration) ?>">

    <i data-lucide="<?= e($icon) ?>"></i>

    <span><?= e($label) ?></span>

</button>

    <?php
};

// Generate reusable record details buttons.

$adminDetailsButton = static function (
    $title,
    $details
) use ($adminJson) {

    ?>

<button type="button"
        class="admin-icon-button"
        data-admin-details="<?= $adminJson([
            'title' => $title,
            'details' => $details
        ]) ?>"
        aria-label="View record details"
        title="View details">

    <i data-lucide="eye"></i>

</button>

    <?php
};

// Generate shared pagination.

$adminPagination = static function (
    $pagination,
    $module,
    $filters = []
) use ($adminRoute) {

    if (empty($pagination)) {
        return;
    }

    $currentPage = max(
        1,
        (int) ($pagination['current_page'] ?? 1)
    );

    $totalPages = $pagination['total_pages'] ?? null;
    $totalItems = $pagination['total_items'] ?? null;

    $hasPrevious = $pagination['has_previous']
        ?? ($currentPage > 1);

    $hasNext = $pagination['has_next']
        ?? (
            $totalPages !== null &&
            $currentPage < $totalPages
        );

    unset(
        $filters['page'],
        $filters['limit'],
        $filters['offset'],
        $filters['p']
    );

    $parameters = array_merge(
        $filters,
        ['module' => $module]
    );

    ?>

    <div class="admin-pagination">

        <div class="admin-pagination-summary">

            <?php if ($totalItems !== null): ?>

                <span>
                    <?= number_format((int) $totalItems) ?>
                    records
                </span>

            <?php endif; ?>

            <span>

                Page <?= $currentPage ?>

                <?php if ($totalPages !== null): ?>

                    of <?= max(1, (int) $totalPages) ?>

                <?php endif; ?>

            </span>

        </div>

        <div class="admin-pagination-actions">

            <?php if ($hasPrevious): ?>

                <a class="btn btn-outline"
                   href="<?= e(url(
                       $adminRoute,
                       array_merge(
                           $parameters,
                           ['p' => $currentPage - 1]
                       )
                   )) ?>">

                    <i data-lucide="chevron-left"></i>

                    Previous

                </a>

            <?php endif; ?>

            <?php if ($hasNext): ?>

                <a class="btn btn-outline"
                   href="<?= e(url(
                       $adminRoute,
                       array_merge(
                           $parameters,
                           ['p' => $currentPage + 1]
                       )
                   )) ?>">

                    Next

                    <i data-lucide="chevron-right"></i>

                </a>

            <?php endif; ?>

        </div>

    </div>

    <?php
};

// Generate reusable empty states.

$adminEmptyState = static function (
    $icon,
    $title,
    $description
) {

    ?>

    <div class="admin-empty-state">

        <i data-lucide="<?= e($icon) ?>"></i>

        <h3><?= e($title) ?></h3>

        <p><?= e($description) ?></p>

    </div>

    <?php
};

$accountStatuses = [
    'active' => 'Active',
    'inactive' => 'Inactive',
    'suspended' => 'Suspended'
];

$staffRoles = [
    'staff' => 'Staff',
    'admin' => 'Administrator'
];

?>

<!-- =======================================
     CUSTOMER MANAGEMENT
======================================== -->

<?php if (
    $activeModule === 'customers' &&
    isset($modules['customers']) &&
    !empty($moduleData['success'])
): ?>

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>

                <h2>Customer Accounts</h2>

                <p>
                    View registered customers and manage
                    account access.
                </p>

            </div>

            <span class="admin-record-count">

                <?= number_format(
                    (int) (
                        $pagination['total_items']
                        ?? count($records)
                    )
                ) ?>

                Customers

            </span>

        </div>

        <!-- CUSTOMER FILTERS -->

        <form method="GET"
              action="<?= e(BASE_URL . '/') ?>"
              class="admin-filter-form">

            <input type="hidden"
                   name="page"
                   value="<?= e($adminRoute) ?>">

            <input type="hidden"
                   name="module"
                   value="customers">

            <div class="admin-filter-search">

                <label for="customer-search">
                    Search customers
                </label>

                <input type="search"
                       id="customer-search"
                       name="search"
                       maxlength="150"
                       value="<?= e($filters['search'] ?? '') ?>"
                       placeholder="Name, email or phone">

            </div>

            <div class="admin-filter-field">

                <label for="customer-status">
                    Account status
                </label>

                <select name="status"
                        id="customer-status">

                    <option value="">
                        All statuses
                    </option>

                    <?php foreach ($accountStatuses as $value => $label): ?>

                        <option value="<?= e($value) ?>"
                            <?= ($filters['status'] ?? '') === $value
                                ? 'selected'
                                : '' ?>>

                            <?= e($label) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="admin-filter-actions">

                <button type="submit"
                        class="btn btn-primary">

                    <i data-lucide="search"></i>

                    Search

                </button>

                <a href="<?= e($modules['customers']['url']) ?>"
                   class="btn btn-outline">

                    Reset

                </a>

            </div>

        </form>

        <!-- CUSTOMER RECORDS -->

        <?php if (empty($records)): ?>

            <?php $adminEmptyState(
                'users',
                'No customers found',
                'Customer accounts matching your filters will appear here.'
            ); ?>

        <?php else: ?>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>
                            <th>Customer</th>
                            <th>Phone</th>
                            <th>Registered</th>
                            <th>Last Login</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($records as $customerRecord): ?>

                            <?php

                            $customerId =
                                (int) $customerRecord['id'];

                            $customerName =
                                $customerRecord['name']
                                ?? 'Customer';

                            $customerStatus =
                                $customerRecord['status']
                                ?? 'unknown';

                            $customerDetails = [
                                'Customer ID' => $customerId,
                                'Full name' => $customerName,
                                'Email' => $customerRecord['email'] ?? '—',
                                'Phone' => $customerRecord['phone'] ?? '—',
                                'Status' => $adminLabel($customerStatus),
                                'Registered' => $adminDate(
                                    $customerRecord['created_at'] ?? null
                                ),
                                'Last login' => $adminDate(
                                    $customerRecord['last_login'] ?? null,
                                    'd M Y, g:i A'
                                )
                            ];

                            ?>

                            <tr>

                                <td>

                                    <div class="admin-person">

                                        <span class="admin-person-avatar">

                                            <?= e(mb_strtoupper(
                                                mb_substr(
                                                    $customerName,
                                                    0,
                                                    1
                                                )
                                            )) ?>

                                        </span>

                                        <div>

                                            <strong>
                                                <?= e($customerName) ?>
                                            </strong>

                                            <small>
                                                <?= e($customerRecord['email'] ?? '') ?>
                                            </small>

                                        </div>

                                    </div>

                                </td>

                                <td>
                                    <?= e($customerRecord['phone'] ?? '—') ?>
                                </td>

                                <td>
                                    <?= e($adminDate(
                                        $customerRecord['created_at'] ?? null
                                    )) ?>
                                </td>

                                <td>
                                    <?= e($adminDate(
                                        $customerRecord['last_login'] ?? null,
                                        'd M Y, g:i A'
                                    )) ?>
                                </td>

                                <td>
                                    <?= $adminStatus($customerStatus) ?>
                                </td>

                                <td>

                                    <div class="admin-table-actions">

                                        <?php $adminDetailsButton(
                                            'Customer Details',
                                            $customerDetails
                                        ); ?>

                                        <?php $adminActionButton(
                                            'Change Status',
                                            'customers',
                                            'update_status',
                                            'Update Customer Status',
                                            [
                                                [
                                                    'name' => 'user_id',
                                                    'type' => 'hidden',
                                                    'value' => $customerId
                                                ],
                                                [
                                                    'name' => 'status',
                                                    'label' => 'Account status',
                                                    'type' => 'select',
                                                    'options' => $accountStatuses,
                                                    'value' => $customerStatus,
                                                    'required' => true
                                                ],
                                                [
                                                    'name' => 'reason',
                                                    'label' => 'Reason',
                                                    'type' => 'textarea',
                                                    'minlength' => 5,
                                                    'maxlength' => 500,
                                                    'required_when' => [
                                                        'field' => 'status',
                                                        'values' => [
                                                            'inactive',
                                                            'suspended'
                                                        ]
                                                    ]
                                                ]
                                            ],
                                            'Manage account access for '
                                            . $customerName . '.',
                                            'user-cog'
                                        ); ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

        <?php $adminPagination(
            $pagination,
            'customers',
            $filters
        ); ?>

    </section>

<?php endif; ?>


<!-- =======================================
     STAFF AND PERMISSION MANAGEMENT
======================================== -->

<?php if (
    $activeModule === 'staff' &&
    $isSuperAdmin &&
    isset($modules['staff']) &&
    !empty($moduleData['success'])
): ?>

    <?php

    $assignablePermissions =
        $additionalData['assignable_permissions'] ?? [];

    $permissionOptions = [];

    $excludedPermissions = [
        'approve_pharmacy',
        'manage_refunds',
        'manage_settings'
    ];

    foreach ($assignablePermissions as $permission) {

        if (
            !is_string($permission) ||
            in_array(
                $permission,
                $excludedPermissions,
                true
            )
        ) {
            continue;
        }

        $permissionOptions[$permission] =
            $adminLabel($permission);
    }

    ?>

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>

                <h2>Staff Accounts</h2>

                <p>
                    Create staff accounts and control
                    administrative access.
                </p>

            </div>

            <?php $adminActionButton(
                'Add Staff',
                'staff',
                'create',
                'Create Staff Account',
                [
                    [
                        'name' => 'name',
                        'label' => 'Full name',
                        'type' => 'text',
                        'minlength' => 2,
                        'maxlength' => 150,
                        'required' => true
                    ],
                    [
                        'name' => 'email',
                        'label' => 'Email address',
                        'type' => 'email',
                        'maxlength' => 255,
                        'required' => true
                    ],
                    [
                        'name' => 'phone',
                        'label' => 'Phone number',
                        'type' => 'tel',
                        'maxlength' => 16,
                        'pattern' => '\\+?[0-9]{9,15}'
                    ],
                    [
                        'name' => 'role',
                        'label' => 'Staff role',
                        'type' => 'select',
                        'options' => $staffRoles,
                        'value' => 'staff',
                        'required' => true
                    ],
                    [
                        'name' => 'password',
                        'label' => 'Initial password',
                        'type' => 'password',
                        'minlength' => 12,
                        'maxlength' => 72,
                        'autocomplete' => 'new-password',
                        'required' => true
                    ],
                    [
                        'name' => 'password_confirmation',
                        'label' => 'Confirm password',
                        'type' => 'password',
                        'minlength' => 12,
                        'maxlength' => 72,
                        'autocomplete' => 'new-password',
                        'required' => true
                    ]
                ],
                'Create an account with the minimum access required.',
                'user-plus',
                'primary'
            ); ?>

        </div>

        <div class="admin-notice">

            <i data-lucide="shield-check"></i>

            <div>

                <strong>Restricted administration</strong>

                <p>
                    Only super administrators can manage
                    staff accounts. Professional pharmacy
                    approval requires separate credential
                    verification.
                </p>

            </div>

        </div>

        <!-- STAFF RECORDS -->

        <?php if (empty($records)): ?>

            <?php $adminEmptyState(
                'users',
                'No staff accounts found',
                'Create a staff account to delegate administrative tasks.'
            ); ?>

        <?php else: ?>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>
                            <th>Staff Member</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Permissions</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($records as $staffRecord): ?>

                            <?php

                            $targetId =
                                (int) $staffRecord['id'];

                            $targetName =
                                $staffRecord['name'] ?? 'Staff';

                            $targetRole =
                                $staffRecord['role'] ?? 'staff';

                            $targetStatus =
                                $staffRecord['status'] ?? 'unknown';

                            $targetPermissions = array_values(
                                array_filter(
                                    $staffRecord['permissions'] ?? [],
                                    'is_string'
                                )
                            );

                            $isCurrentStaff =
                                $targetId === (int) ($staff['id'] ?? 0);

                            $isProtected =
                                $isCurrentStaff ||
                                $targetRole === 'super_admin';

                            $canAssignPermissions =
                                !$isProtected &&
                                $targetRole === 'staff' &&
                                $targetStatus === 'active';

                            $availablePermissions =
                                array_diff_key(
                                    $permissionOptions,
                                    array_flip($targetPermissions)
                                );

                            $revocablePermissions = [];

                            foreach ($targetPermissions as $permission) {

                                if (in_array(
                                    $permission,
                                    $assignablePermissions,
                                    true
                                )) {

                                    $revocablePermissions[$permission] =
                                        $adminLabel($permission);
                                }
                            }

                            $staffDetails = [
                                'Staff ID' => $targetId,
                                'Full name' => $targetName,
                                'Email' => $staffRecord['email'] ?? '—',
                                'Phone' => $staffRecord['phone'] ?? '—',
                                'Role' => $adminLabel($targetRole),
                                'Status' => $adminLabel($targetStatus),
                                'Created' => $adminDate(
                                    $staffRecord['created_at'] ?? null
                                ),
                                'Explicit permissions' =>
                                    empty($targetPermissions)
                                        ? 'None returned'
                                        : implode(
                                            ', ',
                                            array_map(
                                                $adminLabel,
                                                $targetPermissions
                                            )
                                        )
                            ];

                            ?>

                            <tr>

                                <td>

                                    <div class="admin-person">

                                        <span class="admin-person-avatar">

                                            <?= e(mb_strtoupper(
                                                mb_substr(
                                                    $targetName,
                                                    0,
                                                    1
                                                )
                                            )) ?>

                                        </span>

                                        <div>

                                            <strong>
                                                <?= e($targetName) ?>
                                            </strong>

                                            <small>
                                                <?= e($staffRecord['email'] ?? '') ?>
                                            </small>

                                            <?php if ($isCurrentStaff): ?>

                                                <small class="admin-current-user">
                                                    Your account
                                                </small>

                                            <?php endif; ?>

                                        </div>

                                    </div>

                                </td>

                                <td>

                                    <span class="admin-role-label">

                                        <?= e($adminLabel($targetRole)) ?>

                                    </span>

                                </td>

                                <td>
                                    <?= $adminStatus($targetStatus) ?>
                                </td>

                                <td>

                                    <?php if ($targetRole === 'super_admin'): ?>

                                        <span>Super administrator</span>

                                    <?php elseif ($targetRole === 'admin'): ?>

                                        <span>Administrator access</span>

                                    <?php elseif ($targetStatus !== 'active'): ?>

                                        <span>Access restricted</span>

                                    <?php else: ?>

                                        <span>

                                            <?= count($targetPermissions) ?>

                                            assigned

                                        </span>

                                    <?php endif; ?>

                                </td>

                                <td>

                                    <?= e($adminDate(
                                        $staffRecord['created_at'] ?? null
                                    )) ?>

                                </td>

                                <td>

                                    <div class="admin-table-actions">

                                        <?php $adminDetailsButton(
                                            'Staff Details',
                                            $staffDetails
                                        ); ?>

                                        <?php if (!$isProtected): ?>

                                            <?php $adminActionButton(
                                                'Status',
                                                'staff',
                                                'update_status',
                                                'Update Staff Status',
                                                [
                                                    [
                                                        'name' => 'user_id',
                                                        'type' => 'hidden',
                                                        'value' => $targetId
                                                    ],
                                                    [
                                                        'name' => 'status',
                                                        'label' => 'Account status',
                                                        'type' => 'select',
                                                        'options' => $accountStatuses,
                                                        'value' => $targetStatus,
                                                        'required' => true
                                                    ],
                                                    [
                                                        'name' => 'reason',
                                                        'label' => 'Reason',
                                                        'type' => 'textarea',
                                                        'minlength' => 5,
                                                        'maxlength' => 500,
                                                        'required_when' => [
                                                            'field' => 'status',
                                                            'values' => [
                                                                'inactive',
                                                                'suspended'
                                                            ]
                                                        ]
                                                    ]
                                                ],
                                                'Restricting an account prevents access and revokes any pharmacy approval permission.',
                                                'user-cog'
                                            ); ?>

                                            <?php $adminActionButton(
                                                'Role',
                                                'staff',
                                                'update_role',
                                                'Change Staff Role',
                                                [
                                                    [
                                                        'name' => 'user_id',
                                                        'type' => 'hidden',
                                                        'value' => $targetId
                                                    ],
                                                    [
                                                        'name' => 'role',
                                                        'label' => 'New role',
                                                        'type' => 'select',
                                                        'options' => $staffRoles,
                                                        'value' => $targetRole,
                                                        'required' => true
                                                    ],
                                                    [
                                                        'name' => 'reason',
                                                        'label' => 'Reason for role change',
                                                        'type' => 'textarea',
                                                        'minlength' => 5,
                                                        'maxlength' => 500,
                                                        'required' => true
                                                    ]
                                                ],
                                                'Changing this role clears previously assigned permissions.',
                                                'shield'
                                            ); ?>

                                        <?php else: ?>

                                            <span class="admin-protected-label">

                                                <i data-lucide="lock"></i>

                                                Protected

                                            </span>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                            <!-- STAFF PERMISSION MANAGEMENT -->

                            <?php if (!$isProtected): ?>

                                <tr class="admin-permission-row">

                                    <td colspan="6">

                                        <details class="admin-permission-details">

                                            <summary>

                                                <i data-lucide="key-round"></i>

                                                Manage permissions for
                                                <?= e($targetName) ?>

                                            </summary>

                                            <div class="admin-permission-content">

                                                <h3>Assigned permissions</h3>

                                                <?php if ($targetStatus !== 'active'): ?>

                                                    <p>
                                                        This account is restricted.
                                                        Active permissions are not
                                                        returned for inactive accounts.
                                                    </p>

                                                <?php elseif (empty($targetPermissions)): ?>

                                                    <p>
                                                        No explicit permissions assigned.
                                                    </p>

                                                <?php else: ?>

                                                    <div class="admin-permission-list">

                                                        <?php foreach ($targetPermissions as $permission): ?>

                                                            <span class="admin-permission-chip">

                                                                <i data-lucide="check"></i>

                                                                <?= e($adminLabel($permission)) ?>

                                                            </span>

                                                        <?php endforeach; ?>

                                                    </div>

                                                <?php endif; ?>

                                                <div class="admin-permission-actions">

                                                    <?php if (
                                                        $canAssignPermissions &&
                                                        !empty($availablePermissions)
                                                    ): ?>

                                                        <?php $adminActionButton(
                                                            'Assign Permission',
                                                            'staff',
                                                            'assign_permission',
                                                            'Assign Staff Permission',
                                                            [
                                                                [
                                                                    'name' => 'user_id',
                                                                    'type' => 'hidden',
                                                                    'value' => $targetId
                                                                ],
                                                                [
                                                                    'name' => 'permission',
                                                                    'label' => 'Permission',
                                                                    'type' => 'select',
                                                                    'options' => $availablePermissions,
                                                                    'required' => true
                                                                ]
                                                            ],
                                                            'Grant only the access required for this staff member.',
                                                            'plus',
                                                            'primary'
                                                        ); ?>

                                                    <?php endif; ?>

                                                    <?php if (!empty($revocablePermissions)): ?>

                                                        <?php $adminActionButton(
                                                            'Revoke Permission',
                                                            'staff',
                                                            'revoke_permission',
                                                            'Revoke Staff Permission',
                                                            [
                                                                [
                                                                    'name' => 'user_id',
                                                                    'type' => 'hidden',
                                                                    'value' => $targetId
                                                                ],
                                                                [
                                                                    'name' => 'permission',
                                                                    'label' => 'Permission to revoke',
                                                                    'type' => 'select',
                                                                    'options' => $revocablePermissions,
                                                                    'required' => true
                                                                ]
                                                            ],
                                                            'Remove the selected explicit permission.',
                                                            'shield-minus'
                                                        ); ?>

                                                    <?php endif; ?>

                                                </div>

                                                <?php if ($targetRole === 'admin'): ?>

                                                    <p class="admin-help-text">

                                                        Administrators receive
                                                        role-based access.
                                                        Revoking an explicit
                                                        permission does not
                                                        remove access granted
                                                        by their role.

                                                    </p>

                                                <?php endif; ?>

                                            </div>

                                        </details>

                                    </td>

                                </tr>

                            <?php endif; ?>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

        <?php $adminPagination(
            $pagination,
            'staff',
            $filters
        ); ?>

    </section>

    <!-- ROLE INFORMATION -->

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>

                <h2>Administrative Access Levels</h2>

                <p>How roles and permissions are organised</p>

            </div>

        </div>

        <div class="admin-role-grid">

            <article class="admin-role-card">

                <i data-lucide="user-round"></i>

                <h3>Staff</h3>

                <p>
                    Accesses administrative modules through
                    individually assigned permissions.
                </p>

            </article>

            <article class="admin-role-card">

                <i data-lucide="shield"></i>

                <h3>Administrator</h3>

                <p>
                    Manages general business operations,
                    including administrator-restricted modules.
                </p>

            </article>

            <article class="admin-role-card">

                <i data-lucide="shield-check"></i>

                <h3>Super Administrator</h3>

                <p>
                    Controls staff accounts, roles,
                    permissions and administrative audit logs.
                </p>

            </article>

        </div>

    </section>

<?php endif; ?>


<?php

// ==========================================
// PART D1 — COMMERCE AND INVENTORY
// ==========================================

// Reusable administrative form fields.

$adminField = static function (
    $name,
    $label,
    $type = 'text',
    $value = '',
    $attributes = []
) {
    return array_merge(
        [
            'name' => $name,
            'label' => $label,
            'type' => $type,
            'value' => $value ?? ''
        ],
        $attributes
    );
};

$adminIdField = static function ($name, $id) {
    return [
        'name' => $name,
        'type' => 'hidden',
        'value' => (int) $id
    ];
};

$adminYesNo = [
    '1' => 'Yes',
    '0' => 'No'
];

$adminActiveOptions = [
    '1' => 'Active',
    '0' => 'Inactive'
];

$adminReasonField = $adminField(
    'reason',
    'Reason',
    'textarea',
    '',
    [
        'required' => true,
        'minlength' => 5,
        'maxlength' => 500
    ]
);

// Shared search form.

$adminSearchForm = static function (
    $module,
    $placeholder,
    $filters = [],
    $statuses = []
) use ($adminRoute, $modules) {

    ?>

    <form method="GET"
          action="<?= e(BASE_URL . '/') ?>"
          class="admin-filter-form">

        <input type="hidden"
               name="page"
               value="<?= e($adminRoute) ?>">

        <input type="hidden"
               name="module"
               value="<?= e($module) ?>">

        <div class="admin-filter-search">

            <label>Search records</label>

            <input type="search"
                   name="search"
                   maxlength="150"
                   value="<?= e($filters['search'] ?? '') ?>"
                   placeholder="<?= e($placeholder) ?>">

        </div>

        <?php if (!empty($statuses)): ?>

            <div class="admin-filter-field">

                <label>Status</label>

                <select name="status">

                    <option value="">All statuses</option>

                    <?php foreach ($statuses as $value => $label): ?>

                        <option value="<?= e($value) ?>"
                            <?= (string) ($filters['status'] ?? '') === (string) $value
                                ? 'selected'
                                : '' ?>>

                            <?= e($label) ?>

                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

        <?php endif; ?>

        <div class="admin-filter-actions">

            <button type="submit"
                    class="btn btn-primary">

                <i data-lucide="search"></i>

                Search

            </button>

            <a href="<?= e($modules[$module]['url']) ?>"
               class="btn btn-outline">

                Reset

            </a>

        </div>

    </form>

    <?php
};


// ==========================================
// CATEGORY FORM CONFIGURATION
// ==========================================

$categoryFields = static function (
    $record = []
) use ($adminField, $adminIdField) {

    $fields = [];

    if (!empty($record['id'])) {

        $fields[] = $adminIdField(
            'category_id',
            $record['id']
        );
    }

    $fields[] = $adminField(
        'name',
        'Category name',
        'text',
        $record['name'] ?? '',
        [
            'required' => true,
            'minlength' => 2,
            'maxlength' => 150
        ]
    );

    $fields[] = $adminField(
        'slug',
        'URL slug',
        'text',
        $record['slug'] ?? '',
        [
            'required' => true,
            'maxlength' => 150
        ]
    );

    $fields[] = $adminField(
        'description',
        'Description',
        'textarea',
        $record['description'] ?? '',
        ['maxlength' => 2000]
    );

    $fields[] = $adminField(
        'parent_id',
        'Parent category ID (optional)',
        'number',
        $record['parent_id'] ?? '',
        ['min' => 1, 'step' => 1]
    );

    return $fields;
};

?>

<!-- =======================================
     CATEGORY MANAGEMENT
======================================== -->

<?php if (
    $activeModule === 'categories' &&
    isset($modules['categories']) &&
    !empty($moduleData['success'])
): ?>

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>
                <h2>Product Categories</h2>
                <p>Organise products into catalogue categories.</p>
            </div>

            <?php $adminActionButton(
                'Add Category',
                'categories',
                'create',
                'Create Category',
                $categoryFields(),
                'Create a new catalogue category.',
                'folder-plus',
                'primary'
            ); ?>

        </div>

        <?php $adminSearchForm(
            'categories',
            'Search categories',
            $filters
        ); ?>

        <?php if (empty($records)): ?>

            <?php $adminEmptyState(
                'folders',
                'No categories found',
                'Create a category before adding products.'
            ); ?>

        <?php else: ?>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Category</th>
                            <th>Slug</th>
                            <th>Parent</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php foreach ($records as $record): ?>

                            <?php

                            $id = (int) $record['id'];
                            $active = !empty($record['is_active']);

                            ?>

                            <tr>

                                <td><?= $id ?></td>

                                <td>
                                    <strong>
                                        <?= e($record['name'] ?? '') ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= e($record['slug'] ?? '') ?>
                                </td>

                                <td>
                                    <?= e(
                                        $record['parent_name']
                                        ?? $record['parent_id']
                                        ?? 'Main category'
                                    ) ?>
                                </td>

                                <td>
                                    <?= $adminStatus(
                                        $active ? 'active' : 'inactive'
                                    ) ?>
                                </td>

                                <td>

                                    <div class="admin-table-actions">

                                        <?php $adminDetailsButton(
                                            'Category Details',
                                            [
                                                'ID' => $id,
                                                'Name' => $record['name'] ?? '',
                                                'Slug' => $record['slug'] ?? '',
                                                'Description' => $record['description'] ?? '',
                                                'Status' => $active ? 'Active' : 'Inactive'
                                            ]
                                        ); ?>

                                        <?php $adminActionButton(
                                            'Edit',
                                            'categories',
                                            'update',
                                            'Edit Category',
                                            $categoryFields($record)
                                        ); ?>

                                        <?php $adminActionButton(
                                            'Status',
                                            'categories',
                                            'update_status',
                                            'Change Category Status',
                                            [
                                                $adminIdField('category_id', $id),
                                                $adminField(
                                                    'is_active',
                                                    'Status',
                                                    'select',
                                                    $active ? '1' : '0',
                                                    [
                                                        'options' => $adminActiveOptions,
                                                        'required' => true
                                                    ]
                                                )
                                            ]
                                        ); ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

        <?php $adminPagination(
            $pagination,
            'categories',
            $filters
        ); ?>

    </section>

<?php endif; ?>


<?php

// ==========================================
// PRODUCT FORM CONFIGURATION
// ==========================================

$productFields = static function (
    $record = []
) use ($adminField, $adminIdField) {

    $fields = [];

    if (!empty($record['id'])) {

        $fields[] = $adminIdField(
            'product_id',
            $record['id']
        );
    }

    $definitions = [

        ['name', 'Product name', 'text', [
            'required' => true,
            'minlength' => 2,
            'maxlength' => 200
        ]],

        ['slug', 'URL slug', 'text', [
            'required' => true,
            'maxlength' => 200
        ]],

        ['sku', 'Product SKU', 'text', [
            'required' => true,
            'maxlength' => 50,
            'pattern' => '[A-Za-z0-9_\-]{2,50}'
        ]],

        ['category_id', 'Category ID', 'number', [
            'required' => true,
            'min' => 1,
            'step' => 1
        ]],

        ['price', 'Regular price (GH₵)', 'number', [
            'required' => true,
            'min' => 0.01,
            'step' => 0.01
        ]],

        ['sale_price', 'Sale price (optional)', 'number', [
            'min' => 0.01,
            'step' => 0.01
        ]],

        ['brand', 'Brand', 'text', [
            'maxlength' => 100
        ]],

        ['species', 'Suitable animal species', 'text', [
            'maxlength' => 100
        ]],

        ['short_description', 'Short description', 'textarea', [
            'maxlength' => 500
        ]],

        ['description', 'Full description', 'textarea', [
            'maxlength' => 10000
        ]]
    ];

    foreach ($definitions as $definition) {

        [$name, $label, $type, $attributes] = $definition;

        $fields[] = $adminField(
            $name,
            $label,
            $type,
            ($name === 'species' ? ($record['suitable_for'] ?? '') : ($record[$name] ?? '')),
            $attributes
        );
    }

    $fields[] = $adminField('main_image', 'Main image', 'file', '', ['accept' => 'image/jpeg,image/png,image/webp']);
    $fields[] = $adminField('additional_images[]', 'Additional images (up to 5)', 'file', '', ['accept' => 'image/jpeg,image/png,image/webp', 'multiple' => true]);
    return $fields;
};

?>

<!-- =======================================
     PRODUCT MANAGEMENT
======================================== -->

<?php if (
    $activeModule === 'products' &&
    isset($modules['products']) &&
    !empty($moduleData['success'])
): ?>

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>
                <h2>Product Catalogue</h2>
                <p>Manage regular products, pricing and availability.</p>
            </div>

            <?php $adminActionButton(
                'Add Product',
                'products',
                'create',
                'Create Product',
                $productFields(),
                'New products are unpublished and begin with zero stock.',
                'package-plus',
                'primary'
            ); ?>

        </div>

        <div class="admin-notice">

            <i data-lucide="info"></i>

            <div>

                <strong>Product setup</strong>

                <p>
                    Create the product, add its stock and images,
                    then activate it for customers.
                </p>

                <?php if (isset($modules['categories'])): ?>

                    <a href="<?= e($modules['categories']['url']) ?>"
                       target="_blank"
                       rel="noopener noreferrer">

                        View category IDs

                    </a>

                <?php endif; ?>

            </div>

        </div>

        <?php $adminSearchForm(
            'products',
            'Product name or SKU',
            $filters
        ); ?>

        <?php if (empty($records)): ?>

            <?php $adminEmptyState(
                'package',
                'No products found',
                'Add your first product to the catalogue.'
            ); ?>

        <?php else: ?>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($records as $record): ?>

                            <?php

                            if (
                                ($record['product_type'] ?? 'regular')
                                !== 'regular'
                            ) {
                                continue;
                            }

                            $id = (int) $record['id'];

                            $active = ($record['status'] ?? '') === 'active';

                            $image = $adminImage(
                                $record['image'] ?? null
                            );

                            ?>

                            <tr>

                                <td>

                                    <div class="admin-product-cell">

                                        <div class="admin-product-image">

                                            <?php if ($image): ?>

                                                <img src="<?= e($image) ?>"
                                                     alt=""
                                                     loading="lazy">

                                            <?php else: ?>

                                                <i data-lucide="package"></i>

                                            <?php endif; ?>

                                        </div>

                                        <div>

                                            <strong>
                                                <?= e($record['name'] ?? '') ?>
                                            </strong>

                                            <small>
                                                ID: <?= $id ?>
                                            </small>

                                        </div>

                                    </div>

                                </td>

                                <td>
                                    <?= e($record['sku'] ?? '') ?>
                                </td>

                                <td>
                                    <?= e(
                                        $record['category_name']
                                        ?? $record['category_id']
                                        ?? '—'
                                    ) ?>
                                </td>

                                <td>

                                    <?= e($adminMoney(
                                        $record['price'] ?? 0
                                    )) ?>

                                    <?php if (!empty($record['sale_price'])): ?>

                                        <small class="admin-sale-price">

                                            Sale:
                                            <?= e($adminMoney(
                                                $record['sale_price']
                                            )) ?>

                                        </small>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?= (int) ($record['stock_quantity'] ?? 0) ?>
                                </td>

                                <td>
                                    <?= $adminStatus(
                                        $record['status'] ?? 'draft'
                                    ) ?>
                                </td>

                                <td>

                                    <div class="admin-table-actions">

                                        <?php $adminDetailsButton(
                                            'Product Details',
                                            [
                                                'Product ID' => $id,
                                                'Name' => $record['name'] ?? '',
                                                'SKU' => $record['sku'] ?? '',
                                                'Brand' => $record['brand'] ?? '',
                                                'Species' => $record['suitable_for'] ?? '',
                                                'Price' => $adminMoney($record['price'] ?? 0),
                                                'Description' => $record['description'] ?? ''
                                            ]
                                        ); ?>

                                        <?php $adminActionButton(
                                            'Edit',
                                            'products',
                                            'update',
                                            'Edit Product',
                                            $productFields($record)
                                        ); ?>

                                        <?php $adminActionButton(
                                            'Status',
                                            'products',
                                            'update_status',
                                            'Product Availability',
                                            [
                                                $adminIdField('product_id', $id),
                                                $adminField(
                                                    'is_active',
                                                    'Availability',
                                                    'select',
                                                    $active ? '1' : '0',
                                                    [
                                                        'options' => $adminActiveOptions,
                                                        'required' => true
                                                    ]
                                                )
                                            ]
                                        ); ?>

                                        <?php if (isset($modules['inventory'])): ?>

                                            <a class="btn btn-outline"
                                               href="<?= e(url(
                                                   $adminRoute,
                                                   [
                                                       'module' => 'inventory',
                                                       'search' => $record['sku'] ?? ''
                                                   ]
                                               )) ?>">

                                                <i data-lucide="boxes"></i>

                                                Stock

                                            </a>

                                        <?php endif; ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

        <?php $adminPagination(
            $pagination,
            'products',
            $filters
        ); ?>

    </section>

<?php endif; ?>


<!-- =======================================
     INVENTORY MANAGEMENT
======================================== -->

<?php if (
    $activeModule === 'inventory' &&
    isset($modules['inventory']) &&
    !empty($moduleData['success'])
): ?>

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>
                <h2>Inventory Management</h2>
                <p>Monitor stock and record inventory adjustments.</p>
            </div>

        </div>

        <div class="admin-notice">

            <i data-lucide="clipboard-list"></i>

            <div>

                <strong>Stock accountability</strong>

                <p>
                    Every stock adjustment requires a reason
                    and is subject to backend validation and
                    administrative audit logging.
                </p>

            </div>

        </div>

        <?php $adminSearchForm(
            'inventory',
            'Search product name or SKU',
            $filters
        ); ?>

        <?php if (empty($records)): ?>

            <?php $adminEmptyState(
                'boxes',
                'No inventory records',
                'Create products before managing inventory.'
            ); ?>

        <?php else: ?>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Variant</th>
                            <th>Type</th>
                            <th>Quantity</th>
                            <th>Stock Status</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($records as $record): ?>

                            <?php

                            $productId = (int) (
                                $record['product_id']
                                ?? $record['id']
                                ?? 0
                            );

                            $variantId = (int) (
                                $record['variant_id'] ?? 0
                            );

                            $quantity = (int) (
                                $record['stock_quantity'] ?? 0
                            );

                            $productType =
                                $record['product_type'] ?? 'regular';

                            $stockStatus = $quantity <= 0
                                ? 'out_of_stock'
                                : (
                                    $quantity <= 5
                                        ? 'low_stock'
                                        : 'available'
                                );

                            $canAdjust =
                                $productId > 0 &&
                                (
                                    $productType !== 'pharmacy' ||
                                    isset($modules['pharmacy'])
                                );

                            $stockFields = [
                                $adminIdField(
                                    'product_id',
                                    $productId
                                )
                            ];

                            if ($variantId > 0) {

                                $stockFields[] = $adminIdField(
                                    'variant_id',
                                    $variantId
                                );
                            }

                            $stockFields[] = $adminField(
                                'quantity',
                                'Adjustment quantity',
                                'number',
                                1,
                                [
                                    'required' => true,
                                    'min' => 1,
                                    'max' => 100000,
                                    'step' => 1
                                ]
                            );

                            $stockFields[] = $adminReasonField;

                            ?>

                            <tr>

                                <td>

                                    <strong>
                                        <?= e(
                                            $record['product_name']
                                            ?? $record['name']
                                            ?? 'Product'
                                        ) ?>
                                    </strong>

                                </td>

                                <td>
                                    <?= e($record['sku'] ?? '—') ?>
                                </td>

                                <td>
                                    <?= e($record['variant_name'] ?? 'Standard') ?>
                                </td>

                                <td>
                                    <?= e($adminLabel($productType)) ?>
                                </td>

                                <td>

                                    <strong>
                                        <?= number_format($quantity) ?>
                                    </strong>

                                </td>

                                <td>
                                    <?= $adminStatus($stockStatus) ?>
                                </td>

                                <td>

                                    <?php if ($canAdjust): ?>

                                        <div class="admin-table-actions">

                                            <?php $adminActionButton(
                                                'Add Stock',
                                                'inventory',
                                                'increase_stock',
                                                'Increase Stock',
                                                $stockFields,
                                                'Record newly received inventory.',
                                                'plus'
                                            ); ?>

                                            <?php if ($quantity > 0): ?>

                                                <?php

                                                $reduceFields = $stockFields;

                                                foreach ($reduceFields as &$field) {

                                                    if ($field['name'] === 'quantity') {

                                                        $field['max'] = min(
                                                            $quantity,
                                                            100000
                                                        );
                                                    }
                                                }

                                                unset($field);

                                                ?>

                                                <?php $adminActionButton(
                                                    'Reduce Stock',
                                                    'inventory',
                                                    'reduce_stock',
                                                    'Reduce Stock',
                                                    $reduceFields,
                                                    'Record damaged, missing or removed inventory.',
                                                    'minus'
                                                ); ?>

                                            <?php endif; ?>

                                        </div>

                                    <?php else: ?>

                                        <span class="admin-protected-label">

                                            <i data-lucide="lock"></i>

                                            Restricted

                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

        <?php $adminPagination(
            $pagination,
            'inventory',
            $filters
        ); ?>

    </section>

<?php endif; ?>


<?php

// ==========================================
// PART D2 — ORDER AND FINANCIAL MANAGEMENT
// ==========================================

$commerceModules = [
    'orders' => [
        'title' => 'Customer Orders',
        'description' => 'Manage customer purchases and order fulfilment.',
        'icon' => 'shopping-bag',
        'search' => 'Order number or customer',
        'statuses' => [
            'pending' => 'Pending',
            'confirmed' => 'Confirmed',
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled'
        ],
        'columns' => [
            'order_number' => 'Order',
            'customer_name' => 'Customer',
            'created_at' => 'Date',
            'total_amount' => 'Amount',
            'payment_status' => 'Payment',
            'order_status' => 'Status'
        ]
    ],

    'payments' => [
        'title' => 'Payment Transactions',
        'description' => 'Monitor payments and verify transactions with Paystack.',
        'icon' => 'credit-card',
        'search' => 'Payment reference or order number',
        'statuses' => [
            'pending' => 'Pending',
            'success' => 'Successful',
            'failed' => 'Failed'
        ],
        'columns' => [
            'reference' => 'Reference',
            'order_number' => 'Order',
            'customer_name' => 'Customer',
            'amount' => 'Amount',
            'created_at' => 'Date',
            'status' => 'Status'
        ]
    ],

    'refunds' => [
        'title' => 'Refund Management',
        'description' => 'Review refund records and payment eligibility.',
        'icon' => 'receipt-text',
        'search' => 'Refund reference or order number',
        'statuses' => [],
        'columns' => [
            'id' => 'Refund ID',
            'payment_id' => 'Payment ID',
            'order_number' => 'Order',
            'amount' => 'Refund Amount',
            'reason' => 'Reason',
            'created_at' => 'Date',
            'status' => 'Status'
        ]
    ],

    'deliveries' => [
        'title' => 'Delivery Management',
        'description' => 'Manage courier information, tracking and deliveries.',
        'icon' => 'truck',
        'search' => 'Tracking number or order number',
        'statuses' => [
            'pending' => 'Pending',
            'dispatched' => 'Dispatched',
            'in_transit' => 'In Transit',
            'delivered' => 'Delivered',
            'failed' => 'Failed'
        ],
        'columns' => [
            'order_number' => 'Order',
            'tracking_number' => 'Tracking Number',
            'recipient_name' => 'Recipient',
            'courier_name' => 'Courier',
            'estimated_delivery' => 'Estimated Delivery',
            'status' => 'Status'
        ]
    ]
];


// ==========================================
// SHARED COMMERCE VALUE FORMATTER
// ==========================================

$commerceValue = static function (
    $field,
    $value
) use ($adminMoney, $adminDate, $adminLabel) {

    if ($value === null || $value === '') {
        return '—';
    }

    if (in_array($field, [
        'amount',
        'total_amount',
        'subtotal',
        'discount',
        'delivery_fee',
        'refundable_amount',
        'refunded_amount'
    ], true)) {

        return $adminMoney($value);
    }

    if (in_array($field, [
        'created_at',
        'updated_at',
        'paid_at',
        'estimated_delivery',
        'dispatched_at',
        'delivered_at'
    ], true)) {

        return $adminDate($value);
    }

    if (in_array($field, [
        'status',
        'order_status',
        'payment_status',
        'delivery_method',
        'payment_method'
    ], true)) {

        return $adminLabel($value);
    }

    return is_scalar($value)
        ? (string) $value
        : '—';
};


// ==========================================
// REFUND ELIGIBILITY FORM
// ==========================================

$refundEligibilityButton = static function (
    $paymentId = null
) use (
    $adminActionButton,
    $adminField,
    $adminIdField
) {

    $fields = $paymentId
        ? [
            $adminIdField(
                'payment_id',
                $paymentId
            )
        ]
        : [
            $adminField(
                'payment_id',
                'Payment ID',
                'number',
                '',
                [
                    'required' => true,
                    'min' => 1,
                    'step' => 1
                ]
            )
        ];

    $adminActionButton(
        'Check Refund Eligibility',
        'refunds',
        'check_eligibility',
        'Refund Eligibility',
        $fields,
        'Check the remaining refundable amount. This operation does not transfer money.',
        'calculator'
    );
};


// ==========================================
// MODULE-SPECIFIC RECORD ACTIONS
// ==========================================

$commerceActions = static function (
    $module,
    $record
) use (
    $modules,
    $adminField,
    $adminIdField,
    $adminActionButton,
    $refundEligibilityButton
) {

    $id = (int) ($record['id'] ?? 0);

    // --------------------------------------
    // ORDER OPERATIONS
    // --------------------------------------

    if ($module === 'orders') {

        $orderId = (int) (
            $record['order_id'] ?? $id
        );

        $status =
            $record['order_status']
            ?? $record['status']
            ?? '';

        $paid =
            ($record['payment_status'] ?? '')
            === 'paid';

        $transitions = [
            'confirmed' => [
                'processing' => 'Processing'
            ],
            'processing' => ($record['delivery_method'] ?? '') === 'pickup'
                ? ['delivered' => 'Collected'] : ['shipped' => 'Shipped'],
            'shipped' => [
                'delivered' => 'Delivered'
            ]
        ];

        $options = $transitions[$status] ?? [];

        if ($paid && $orderId > 0 && $options) {

            $adminActionButton(
                'Update Status',
                'orders',
                'update_status',
                'Update Order Status',
                [
                    $adminIdField(
                        'order_id',
                        $orderId
                    ),
                    $adminField(
                        'status',
                        'New status',
                        'select',
                        '',
                        [
                            'options' => $options,
                            'required' => true
                        ]
                    ),
                    $adminField(
                        'notes',
                        'Fulfilment notes',
                        'textarea',
                        '',
                        ['maxlength' => 2000]
                    )
                ],
                'Update the fulfilment stage of this paid order.',
                'clipboard-check'
            );

        } elseif (!$paid) {

            ?>

            <span class="admin-help-text">
                Awaiting verified payment
            </span>

            <?php
        }
    }

    // --------------------------------------
    // PAYMENT OPERATIONS
    // --------------------------------------

    if ($module === 'payments' && $id > 0) {

        $adminActionButton(
            'Verify Payment',
            'payments',
            'verify',
            'Verify Paystack Transaction',
            [
                $adminIdField(
                    'payment_id',
                    $id
                )
            ],
            'Check the transaction against Paystack using its stored reference and amount.',
            'shield-check'
        );

        if (
            isset($modules['refunds']) &&
            ($record['status'] ?? '') === 'success'
        ) {

            $refundEligibilityButton($id);
        }
    }

    // --------------------------------------
    // REFUND OPERATIONS
    // --------------------------------------

    if ($module === 'refunds') {

        $paymentId = (int) (
            $record['payment_id'] ?? 0
        );

        if ($paymentId > 0) {

            $refundEligibilityButton(
                $paymentId
            );
        }
    }

    // --------------------------------------
    // DELIVERY OPERATIONS
    // --------------------------------------

    if ($module === 'deliveries') {

        $orderId = (int) (
            $record['order_id'] ?? 0
        );

        $status = $record['status'] ?? '';

        if ($orderId <= 0) {
            return;
        }

        // The backend independently verifies
        // that the order has been paid.

        if (
            isset($record['payment_status']) &&
            $record['payment_status'] !== 'paid'
        ) {
            return;
        }

        if ($status !== 'delivered') {

            $adminActionButton(
                'Tracking',
                'deliveries',
                'update_tracking',
                'Update Delivery Tracking',
                [
                    $adminIdField(
                        'order_id',
                        $orderId
                    ),
                    $adminField(
                        'tracking_number',
                        'Tracking number',
                        'text',
                        $record['tracking_number'] ?? '',
                        [
                            'required' => true,
                            'minlength' => 2,
                            'maxlength' => 100
                        ]
                    ),
                    $adminField(
                        'courier_name',
                        'Courier name',
                        'text',
                        $record['courier_name'] ?? '',
                        [
                            'required' => true,
                            'minlength' => 2,
                            'maxlength' => 150
                        ]
                    )
                ],
                'Update the courier and tracking reference.',
                'truck'
            );
        }

        $transitions = [
            'pending' => [
                'dispatched' => 'Dispatched'
            ],
            'dispatched' => [
                'in_transit' => 'In Transit',
                'failed' => 'Failed'
            ],
            'in_transit' => [
                'delivered' => 'Delivered',
                'failed' => 'Failed'
            ],
            'failed' => [
                'dispatched' => 'Dispatched'
            ]
        ];

        $options = $transitions[$status] ?? [];

        if (!empty($options)) {

            $adminActionButton(
                'Update Status',
                'deliveries',
                'update_status',
                'Update Delivery Status',
                [
                    $adminIdField(
                        'order_id',
                        $orderId
                    ),
                    $adminField(
                        'status',
                        'New delivery status',
                        'select',
                        '',
                        [
                            'options' => $options,
                            'required' => true
                        ]
                    )
                ],
                'Record the actual progress of this delivery.',
                'map-pin'
            );
        }
    }
};


// ==========================================
// COMMERCE MODULE RENDERER
// ==========================================

?>

<?php if (
    isset($commerceModules[$activeModule]) &&
    isset($modules[$activeModule]) &&
    !empty($moduleData['success'])
): ?>

    <?php

    $configuration =
        $commerceModules[$activeModule];

    $commerceRecords = $records;

    ?>

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>

                <h2>
                    <?= e($configuration['title']) ?>
                </h2>

                <p>
                    <?= e($configuration['description']) ?>
                </p>

            </div>

            <?php if ($activeModule === 'refunds'): ?>

                <?php $refundEligibilityButton(); ?>

            <?php else: ?>

                <span class="admin-record-count">

                    <?= number_format(
                        (int) (
                            $pagination['total_items']
                            ?? count($commerceRecords)
                        )
                    ) ?>

                    Records

                </span>

            <?php endif; ?>

        </div>

        <!-- MODULE-SPECIFIC NOTICES -->

        <?php if ($activeModule === 'orders'): ?>

            <div class="admin-notice">

                <i data-lucide="shield-check"></i>

                <div>

                    <strong>
                        Controlled order fulfilment
                    </strong>

                    <p>
                        Only verified paid orders can be
                        fulfilled. Payment confirmation
                        and cancellation require separate
                        financial workflows.
                    </p>

                </div>

            </div>

        <?php elseif ($activeModule === 'payments'): ?>

            <div class="admin-notice">

                <i data-lucide="credit-card"></i>

                <div>

                    <strong>
                        Paystack verification
                    </strong>

                    <p>
                        Verification checks the payment
                        provider. It does not manually
                        change the local payment or
                        order status.
                    </p>

                </div>

            </div>

        <?php elseif ($activeModule === 'refunds'): ?>

            <div class="admin-notice admin-notice--warning">

                <i data-lucide="alert-triangle"></i>

                <div>

                    <strong>
                        Refund processing restricted
                    </strong>

                    <p>
                        You can review existing refunds
                        and check eligibility. Initiating
                        refunds is disabled until the
                        financial reconciliation workflow
                        is configured and tested.
                    </p>

                </div>

            </div>

        <?php elseif ($activeModule === 'deliveries'): ?>

            <div class="admin-notice">

                <i data-lucide="truck"></i>

                <div>

                    <strong>
                        Delivery tracking
                    </strong>

                    <p>
                        Record accurate courier details
                        and delivery progress for
                        verified paid orders.
                    </p>

                </div>

            </div>

        <?php endif; ?>


        <!-- SEARCH AND STATUS FILTERS -->

        <?php $adminSearchForm(
            $activeModule,
            $configuration['search'],
            $filters,
            $configuration['statuses']
        ); ?>


        <!-- COMMERCE RECORDS -->

        <?php if (empty($commerceRecords)): ?>

            <?php $adminEmptyState(
                $configuration['icon'],
                'No records found',
                'Records matching your filters will appear here.'
            ); ?>

        <?php else: ?>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <?php foreach (
                                $configuration['columns']
                                as $field => $label
                            ): ?>

                                <th>
                                    <?= e($label) ?>
                                </th>

                            <?php endforeach; ?>

                            <th>Actions</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($commerceRecords as $record): ?>

                            <?php

                            // Support order status aliases.

                            if (
                                $activeModule === 'orders' &&
                                !isset($record['order_status'])
                            ) {

                                $record['order_status'] =
                                    $record['status'] ?? '';
                            }

                            // Only expose explicitly selected
                            // fields in record details.

                            $detailFields = array_merge(
                                $configuration['columns'],
                                [
                                    'id' => 'Record ID',
                                    'order_id' => 'Order ID'
                                ]
                            );

                            if ($activeModule === 'orders') {

                                $detailFields = array_merge(
                                    $detailFields,
                                    [
                                        'subtotal' => 'Subtotal',
                                        'discount' => 'Discount',
                                        'delivery_fee' => 'Delivery Fee',
                                        'delivery_method' => 'Delivery Method',
                                        'recipient_name' => 'Recipient',
                                        'recipient_phone' => 'Recipient Phone',
                                        'delivery_address' => 'Delivery Address',
                                        'digital_address' => 'Digital Address',
                                        'customer_notes' => 'Customer Notes'
                                    ]
                                );
                            }

                            if ($activeModule === 'payments') {

                                $detailFields = array_merge(
                                    $detailFields,
                                    [
                                        'currency' => 'Currency',
                                        'payment_method' => 'Payment Method',
                                        'paid_at' => 'Paid At'
                                    ]
                                );
                            }

                            if ($activeModule === 'deliveries') {

                                $detailFields = array_merge(
                                    $detailFields,
                                    [
                                        'recipient_phone' => 'Recipient Phone',
                                        'delivery_address' => 'Delivery Address',
                                        'digital_address' => 'Digital Address',
                                        'courier_phone' => 'Courier Phone',
                                        'dispatched_at' => 'Dispatched At',
                                        'delivered_at' => 'Delivered At'
                                    ]
                                );
                            }

                            $details = [];

                            foreach (
                                $detailFields as $field => $label
                            ) {

                                if (array_key_exists(
                                    $field,
                                    $record
                                )) {

                                    $details[$label] =
                                        $commerceValue(
                                            $field,
                                            $record[$field]
                                        );
                                }
                            }

                            ?>

                            <tr>

                                <?php foreach (
                                    $configuration['columns']
                                    as $field => $label
                                ): ?>

                                    <?php

                                    $value =
                                        $record[$field] ?? null;

                                    ?>

                                    <td>

                                        <?php if (
                                            $value !== null &&
                                            $value !== '' &&
                                            in_array(
                                                $field,
                                                [
                                                    'status',
                                                    'order_status',
                                                    'payment_status'
                                                ],
                                                true
                                            )
                                        ): ?>

                                            <?= $adminStatus($value) ?>

                                        <?php elseif (in_array(
                                            $field,
                                            [
                                                'order_number',
                                                'reference',
                                                'tracking_number'
                                            ],
                                            true
                                        )): ?>

                                            <strong class="admin-table-reference">

                                                <?= e($commerceValue(
                                                    $field,
                                                    $value
                                                )) ?>

                                            </strong>

                                        <?php else: ?>

                                            <?= e($commerceValue(
                                                $field,
                                                $value
                                            )) ?>

                                        <?php endif; ?>

                                    </td>

                                <?php endforeach; ?>

                                <td>

                                    <div class="admin-table-actions">

                                        <?php $adminDetailsButton(
                                            $adminLabel(
                                                $activeModule
                                            ) . ' Details',
                                            $details
                                        ); ?>

                                        <?php $commerceActions(
                                            $activeModule,
                                            $record
                                        ); ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>


        <!-- PAGINATION -->

        <?php $adminPagination(
            $pagination,
            $activeModule,
            $filters
        ); ?>

    </section>

<?php endif; ?>

<?php

// ==========================================
// PART E1 — PETS AND PHARMACY
// ==========================================

$petModules = [

    'pets' => [
        'title' => 'Pet Listings',
        'description' => 'Manage pets available for customer enquiries.',
        'icon' => 'paw-print',
        'columns' => [
            'main_image' => 'Preview',
            'id' => 'ID',
            'name' => 'Pet Name',
            'species' => 'Species',
            'breed' => 'Breed',
            'age_months' => 'Age (Months)',
            'price' => 'Price',
            'status' => 'Status'
        ]
    ],

    'pet_profiles' => [
        'title' => 'Customer Pet Profiles',
        'description' => 'View customer-owned pet records.',
        'icon' => 'heart',
        'columns' => [
            'id' => 'ID',
            'name' => 'Pet Name',
            'owner_name' => 'Owner',
            'species' => 'Species',
            'breed' => 'Breed',
            'vaccination_status' => 'Vaccination'
        ]
    ],

    'pet_inquiries' => [
        'title' => 'Pet Enquiries',
        'description' => 'Manage customer interest, reservations and completed sales.',
        'icon' => 'message-circle',
        'columns' => [
            'id' => 'ID',
            'pet_name' => 'Pet',
            'customer_name' => 'Customer',
            'email' => 'Email',
            'created_at' => 'Submitted',
            'status' => 'Status'
        ]
    ],

    'pharmacy' => [
        'title' => 'Pharmacy Products',
        'description' => 'Manage veterinary products and medication information.',
        'icon' => 'pill',
        'columns' => [
            'id' => 'ID',
            'image' => 'Image',
            'name' => 'Product',
            'sku' => 'SKU',
            'price' => 'Price',
            'stock_quantity' => 'Stock',
            'sale_restriction' => 'Restriction',
            'expiry_date' => 'Expiry Date',
            'status' => 'Status'
        ]
    ],

    'pharmacy_requests' => [
        'title' => 'Pharmacy Requests',
        'description' => 'Restricted professional review of customer requests.',
        'icon' => 'clipboard-check',
        'columns' => [
            'id' => 'Request ID',
            'product_name' => 'Product',
            'customer_name' => 'Customer',
            'pet_name' => 'Pet',
            'quantity' => 'Quantity',
            'created_at' => 'Submitted',
            'status' => 'Status'
        ]
    ]
];


// ==========================================
// PET LISTING FORM
// ==========================================

$petListingFields = static function (
    $record = []
) use ($adminField, $adminIdField) {

    $fields = [];

    if (!empty($record['id'])) {

        $fields[] = $adminIdField(
            'pet_id',
            $record['id']
        );
    }

    $definitions = [

        ['name', 'Pet name', 'text', [
            'required' => true,
            'maxlength' => 100
        ]],

        ['species', 'Species', 'text', [
            'required' => true,
            'maxlength' => 100
        ]],

        ['breed', 'Breed', 'text', [
            'maxlength' => 100
        ]],

        ['sex', 'Sex', 'select', [
            'required' => true,
            'options' => [
                'male' => 'Male',
                'female' => 'Female',
                'unknown' => 'Unknown'
            ]
        ]],

        ['age_months', 'Age in months', 'number', [
            'required' => true,
            'min' => 0,
            'step' => 1
        ]],

        ['price', 'Price (GH₵)', 'number', [
            'required' => true,
            'min' => 0,
            'step' => 0.01
        ]],

        ['description', 'Description', 'textarea', [
            'required' => true,
            'maxlength' => 5000
        ]],

        ['vaccination_status', 'Vaccination status', 'text', [
            'maxlength' => 255
        ]]
    ];

    foreach ($definitions as $definition) {

        [$name, $label, $type, $attributes] = $definition;

        $fields[] = $adminField(
            $name,
            $label,
            $type,
            $record[$name] ?? '',
            $attributes
        );
    }

    return $fields;
};


// ==========================================
// PHARMACY PRODUCT FORM
// ==========================================

$pharmacyFields = static function (
    $record = []
) use ($adminField, $productFields) {

    $fields = array_values(array_filter($productFields($record), static fn($field) => $field['name'] !== 'additional_images[]'));

    $definitions = [

        ['sale_restriction', 'Sale restriction', 'select', [
            'required' => true,
            'options' => [
                'unrestricted' => 'Unrestricted',
                'professional_approval' => 'Professional approval',
                'prescription_required' => 'Prescription required'
            ]
        ]],

        ['manufacturer', 'Manufacturer', 'text', [
            'required' => true,
            'minlength' => 2,
            'maxlength' => 150
        ]],

        ['active_ingredient', 'Active ingredient', 'text', [
            'required' => true,
            'maxlength' => 255
        ]],

        ['dosage_form', 'Dosage form', 'text', [
            'required' => true,
            'maxlength' => 100
        ]],

        ['strength', 'Strength', 'text', [
            'required' => true,
            'maxlength' => 100
        ]],

        ['batch_number', 'Batch number', 'text', [
            'required' => true,
            'maxlength' => 100
        ]],

        ['expiry_date', 'Expiry date', 'date', [
            'required' => true,
            'min' => date('Y-m-d', strtotime('+1 day'))
        ]],

        ['storage_instructions', 'Storage instructions', 'textarea', [
            'maxlength' => 2000
        ]],

        ['warnings', 'Medication warnings', 'textarea', [
            'maxlength' => 3000
        ]]
    ];

    foreach ($definitions as $definition) {

        [$name, $label, $type, $attributes] = $definition;

        $fields[] = $adminField(
            $name,
            $label,
            $type,
            $record[$name] ?? '',
            $attributes
        );
    }

    return $fields;
};


// ==========================================
// PET AND PHARMACY ACTIONS
// ==========================================

$petModuleActions = static function (
    $module,
    $record
) use (
    $adminField,
    $adminIdField,
    $adminActionButton,
    $petListingFields,
    $pharmacyFields
) {

    $id = (int) ($record['id'] ?? 0);
    $status = $record['status'] ?? '';

    if ($id <= 0) {
        return;
    }

    // PET LISTINGS

    if ($module === 'pets') {

        $adminActionButton(
            'Edit',
            'pets',
            'update',
            'Edit Pet Listing',
            $petListingFields($record),
            'Update the information displayed to customers.'
        );
    }

    if ($module === 'pets') {
        $adminActionButton('Add image', 'pets', 'add_image', 'Upload pet image', [
            $adminIdField('pet_id', $id),
            $adminField('image', 'Image', 'file', '', ['required'=>true, 'accept'=>'image/jpeg,image/png,image/webp'])
        ]);
    }

    // CUSTOMER PET PROFILES

    if ($module === 'pet_profiles') {

        echo '<span class="admin-protected-label">
                Read only
              </span>';
    }

    // PET ENQUIRIES

    if ($module === 'pet_inquiries') {

        $inquiryFields = [

            $adminIdField(
                'inquiry_id',
                $id
            ),

            $adminField(
                'notes',
                'Record notes',
                'textarea',
                '',
                [
                    'required' => true,
                    'minlength' => 5,
                    'maxlength' => 2000
                ]
            )
        ];

        if (in_array(
            $status,
            ['pending', 'responded'],
            true
        )) {

            $adminActionButton(
                'Respond',
                'pet_inquiries',
                'respond',
                'Respond to Pet Enquiry',
                [
                    $adminIdField('inquiry_id', $id),
                    $adminField(
                        'response',
                        'Customer response',
                        'textarea',
                        '',
                        [
                            'required' => true,
                            'minlength' => 5,
                            'maxlength' => 3000
                        ]
                    )
                ]
            );

            $adminActionButton(
                'Reserve',
                'pet_inquiries',
                'approve',
                'Reserve Pet',
                $inquiryFields,
                'Reserve the pet for this customer.',
                'bookmark'
            );
        }

        if ($status === 'approved') {

            $adminActionButton(
                'Cancel Reservation',
                'pet_inquiries',
                'cancel_reservation',
                'Cancel Reservation',
                $inquiryFields,
                'Record the reason for cancelling this reservation.',
                'x-circle'
            );

            $saleFields = $inquiryFields;

            $saleFields[] = $adminField(
                'sale_confirmed',
                'Has the sale actually been completed?',
                'select',
                '0',
                [
                    'required' => true,
                    'options' => [
                        '0' => 'No',
                        '1' => 'Yes'
                    ]
                ]
            );

            $adminActionButton(
                'Complete Sale',
                'pet_inquiries',
                'complete_sale',
                'Record Completed Pet Sale',
                $saleFields,
                'Only confirm an actual completed sale. This does not process a payment.',
                'check-circle'
            );
        }

        if (in_array(
            $status,
            ['pending', 'responded'],
            true
        )) {

            $adminActionButton(
                'Close',
                'pet_inquiries',
                'close',
                'Close Pet Enquiry',
                $inquiryFields,
                'Close this enquiry with a record note.',
                'archive'
            );
        }
    }

    // PHARMACY PRODUCTS
    if ($module === 'pharmacy') {
        $pid = (int) ($record['product_id'] ?? $id);
        $adminActionButton('Edit price / image', 'pharmacy', 'update_product', 'Edit Pharmacy Product', [
            $adminIdField('product_id', $pid),
            $adminField('price', 'Price', 'number', $record['price'] ?? '', ['required'=>true,'min'=>0.01,'step'=>0.01]),
            $adminField('sale_price', 'Sale price', 'number', $record['sale_price'] ?? '', ['min'=>0.01,'step'=>0.01]),
            $adminField('main_image', 'Replace main image', 'file', '', ['accept'=>'image/jpeg,image/png,image/webp'])
        ]);
        $adminActionButton('Status', 'pharmacy', 'update_status', 'Pharmacy Availability', [
            $adminIdField('product_id', $pid),
            $adminField('is_active', 'Availability', 'select', ($record['status'] ?? '') === 'active' ? '1' : '0', ['options'=>['1'=>'Active','0'=>'Inactive'],'required'=>true])
        ]);
    }

    // PHARMACY REQUESTS

    if ($module === 'pharmacy_requests') {

        if (!empty($record['has_attachment'])) {
            echo '<a class="btn btn-outline" href="' . e(url('admin_prescription', ['id' => $id]))
                . '">Download prescription</a>';
        }

        $requestFields = [

            $adminIdField(
                'request_id',
                $id
            ),

            $adminField(
                'notes',
                'Professional review notes',
                'textarea',
                '',
                [
                    'required' => true,
                    'minlength' => 5,
                    'maxlength' => 2000
                ]
            )
        ];

        if ($status === 'pending') {

            $adminActionButton(
                'Approve',
                'pharmacy_requests',
                'approve',
                'Approve Pharmacy Request',
                [...$requestFields, $adminField('expires_at', 'Approval expires (Ghana time)', 'datetime-local', '', ['required' => true])],
                'Review the request and its prescription before granting approval.',
                'shield-check'
            );
            $adminActionButton(
                'Decline',
                'pharmacy_requests',
                'decline',
                'Decline Pharmacy Request',
                $requestFields,
                'Record the professional reason for declining this request.',
                'x-circle'
            );
        }

        if ($status === 'approved') {

            $adminActionButton(
                'Revoke Approval',
                'pharmacy_requests',
                'revoke',
                'Revoke Pharmacy Approval',
                $requestFields,
                'Record why the existing approval must be withdrawn.',
                'shield-minus'
            );
        }
    }
};

?>

<!-- =======================================
     PET AND PHARMACY MODULE RENDERER
======================================== -->

<?php if (
    isset($petModules[$activeModule]) &&
    isset($modules[$activeModule]) &&
    !empty($moduleData['success'])
): ?>

    <?php

    $configuration = $petModules[$activeModule];

    ?>

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>

                <h2>
                    <?= e($configuration['title']) ?>
                </h2>

                <p>
                    <?= e($configuration['description']) ?>
                </p>

            </div>

            <?php if ($activeModule === 'pets'): ?>

                <?php $adminActionButton(
                    'Add Pet',
                    'pets',
                    'create',
                    'Create Pet Listing',
                    $petListingFields(),
                    'Create a new pet catalogue listing.',
                    'plus',
                    'primary'
                ); ?>

            <?php elseif ($activeModule === 'pharmacy'): ?>

                <?php $adminActionButton(
                    'Add Pharmacy Product',
                    'pharmacy',
                    'create',
                    'Create Pharmacy Product',
                    $pharmacyFields(),
                    'Enter verified product information.',
                    'plus',
                    'primary'
                ); ?>

            <?php endif; ?>

        </div>


        <!-- MODULE NOTICES -->

        <?php if ($activeModule === 'pet_profiles'): ?>

            <div class="admin-notice">

                <i data-lucide="lock"></i>

                <div>

                    <strong>Customer-owned records</strong>

                    <p>
                        Only customers can modify their
                        personal pet profiles.
                    </p>

                </div>

            </div>

        <?php elseif ($activeModule === 'pharmacy_requests'): ?>

            <div class="admin-notice admin-notice--warning">

                <i data-lucide="shield-alert"></i>

                <div>

                    <strong>
                        Restricted professional review
                    </strong>

                    <p>
                        Review attached prescriptions before recording a decision.
                        Access is limited to designated reviewers.
                    </p>

                </div>

            </div>

        <?php elseif ($activeModule === 'pharmacy'): ?>

            <div class="admin-notice">

                <i data-lucide="shield-check"></i>

                <div>

                    <strong>Medication safety</strong>

                    <p>
                        Verify expiry dates, batch numbers,
                        medication information and sale
                        restrictions before publication.
                    </p>

                </div>

            </div>

        <?php endif; ?>


        <!-- SEARCH -->

        <?php $adminSearchForm(
            $activeModule,
            'Search records',
            $filters
        ); ?>


        <!-- RECORDS -->

        <?php if (empty($records)): ?>

            <?php $adminEmptyState(
                $configuration['icon'],
                'No records found',
                'Available records will appear here.'
            ); ?>

        <?php else: ?>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <?php foreach (
                                $configuration['columns']
                                as $label
                            ): ?>

                                <th><?= e($label) ?></th>

                            <?php endforeach; ?>

                            <th>Actions</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($records as $record): ?>

                            <?php

                            $detailFields =
                                $configuration['columns'];

                            $extraFields = [

                                'pets' => [
                                    'description' => 'Description',
                                    'sex' => 'Sex',
                                    'size' => 'Size',
                                    'temperament' => 'Temperament',
                                    'vaccination_status' => 'Vaccination',
                                    'health_information' => 'Health Information',
                                    'care_requirements' => 'Care Requirements'
                                ],

                                'pet_profiles' => [
                                    'sex' => 'Sex',
                                    'date_of_birth' => 'Date of Birth',
                                    'weight' => 'Weight',
                                    'allergies' => 'Allergies',
                                    'care_notes' => 'Care Notes'
                                ],

                                'pet_inquiries' => [
                                    'phone' => 'Phone',
                                    'message' => 'Customer Message',
                                    'admin_response' => 'Response'
                                ],

                                'pharmacy' => [
                                    'manufacturer' => 'Manufacturer',
                                    'active_ingredient' => 'Active Ingredient',
                                    'dosage_form' => 'Dosage Form',
                                    'strength' => 'Strength',
                                    'batch_number' => 'Batch Number',
                                    'storage_instructions' => 'Storage Instructions',
                                    'warnings' => 'Warnings'
                                ],

                                'pharmacy_requests' => [
                                    'sale_restriction' => 'Restriction',
                                    'reviewed_at' => 'Reviewed At',
                                    'expires_at' => 'Approval Expiry'
                                ]
                            ];

                            $detailFields = array_merge(
                                $detailFields,
                                $extraFields[$activeModule] ?? []
                            );

                            $details = [];

                            foreach (
                                $detailFields as $field => $label
                            ) {

                                if (!array_key_exists(
                                    $field,
                                    $record
                                )) {
                                    continue;
                                }

                                $value = $record[$field];

                                if ($field === 'price') {

                                    $value = $adminMoney($value);

                                } elseif ($field === 'is_active') {

                                    $value = !empty($value)
                                        ? 'Active'
                                        : 'Inactive';

                                } else {

                                    $value = $commerceValue(
                                        $field,
                                        $value
                                    );
                                }

                                $details[$label] = $value;
                            }

                            ?>

                            <tr>

                                <?php foreach (
                                    $configuration['columns']
                                    as $field => $label
                                ): ?>

                                    <?php

                                    $value = $record[$field] ?? null;

                                    ?>

                                    <td>

                                        <?php if (
                                            in_array($field, ['image', 'main_image', 'thumbnail', 'banner_image'], true)
                                        ): ?>
                                            <?php $preview = $adminImage($value ?? null); ?>
                                            <?php if ($preview): ?><img src="<?= e($preview) ?>" alt="" width="64" loading="lazy"><?php else: ?>No image<?php endif; ?>
                                        <?php elseif ($field === 'image'
                                        ): ?>
                                            <?php $preview = $adminImage($value); ?>
                                            <?php if ($preview): ?><img src="<?= e($preview) ?>" alt="" width="64" loading="lazy"><?php else: ?>No image<?php endif; ?>
                                        <?php elseif ($field === 'status'): ?>

                                            <?= $adminStatus(
                                                $value ?? 'unknown'
                                            ) ?>

                                        <?php elseif (
                                            $field === 'is_active'
                                        ): ?>

                                            <?= $adminStatus(
                                                !empty($value)
                                                    ? 'active'
                                                    : 'inactive'
                                            ) ?>

                                        <?php elseif (
                                            $field === 'price'
                                        ): ?>

                                            <?= e($adminMoney(
                                                $value ?? 0
                                            )) ?>

                                        <?php elseif (
                                            $field === 'expiry_date'
                                        ): ?>

                                            <?= e($adminDate($value)) ?>

                                            <?php if (
                                                !empty($value) &&
                                                $value <= date('Y-m-d')
                                            ): ?>

                                                <?= $adminStatus('expired') ?>

                                            <?php endif; ?>

                                        <?php elseif (
                                            $field === 'sale_restriction'
                                        ): ?>

                                            <?= e($adminLabel(
                                                $value ?? 'unknown'
                                            )) ?>

                                        <?php else: ?>

                                            <?= e($commerceValue(
                                                $field,
                                                $value
                                            )) ?>

                                        <?php endif; ?>

                                    </td>

                                <?php endforeach; ?>

                                <td>

                                    <div class="admin-table-actions">

                                        <?php $adminDetailsButton(
                                            $configuration['title']
                                                . ' — Record Details',
                                            $details
                                        ); ?>

                                        <?php $petModuleActions(
                                            $activeModule,
                                            $record
                                        ); ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

        <?php $adminPagination(
            $pagination,
            $activeModule,
            $filters
        ); ?>

    </section>

<?php endif; ?>


<?php

// ==========================================
// PART E2 — SERVICES AND TRAINING
// ==========================================

$serviceModules = [

    'services' => [
        'title' => 'Pet Care Services',
        'description' => 'Manage service offerings, prices and availability.',
        'icon' => 'heart-pulse',
        'id_field' => 'service_id',
        'columns' => [
            'image' => 'Preview',
            'id' => 'ID',
            'name' => 'Service',
            'category' => 'Category',
            'price' => 'Price',
            'duration_minutes' => 'Duration (Minutes)',
            'is_active' => 'Status'
        ]
    ],

    'availability' => [
        'title' => 'Service Availability',
        'description' => 'Manage available appointment slots.',
        'icon' => 'calendar-days',
        'id_field' => 'availability_id',
        'columns' => [
            'id' => 'Slot ID',
            'service_name' => 'Service',
            'available_date' => 'Date',
            'start_time' => 'Start Time',
            'end_time' => 'End Time',
            'capacity' => 'Capacity',
            'is_available' => 'Availability'
        ]
    ],

    'appointments' => [
        'title' => 'Customer Appointments',
        'description' => 'Manage customer bookings and service delivery.',
        'icon' => 'calendar-check',
        'id_field' => 'appointment_id',
        'columns' => [
            'appointment_number' => 'Reference',
            'customer_name' => 'Customer',
            'service_name' => 'Service',
            'pet_name' => 'Pet',
            'preferred_date' => 'Requested Date',
            'confirmed_date' => 'Confirmed Date',
            'status' => 'Status'
        ]
    ],

    'training' => [
        'title' => 'Training Programmes',
        'description' => 'Manage pet training programmes and pricing.',
        'icon' => 'graduation-cap',
        'id_field' => 'program_id',
        'columns' => [
            'image' => 'Preview',
            'id' => 'ID',
            'title' => 'Programme',
            'mode' => 'Mode',
            'difficulty_level' => 'Difficulty',
            'price' => 'Price',
            'duration' => 'Duration',
            'is_active' => 'Status'
        ]
    ],

    'enrolments' => [
        'title' => 'Training Enrolments',
        'description' => 'Manage customer training registrations.',
        'icon' => 'users',
        'id_field' => 'enrollment_id',
        'columns' => [
            'id' => 'ID',
            'customer_name' => 'Customer',
            'training_title' => 'Programme',
            'pet_name' => 'Pet',
            'preferred_date' => 'Requested Date',
            'confirmed_date' => 'Confirmed Date',
            'status' => 'Status'
        ]
    ],

    'pet_care_tips' => [
        'title' => 'Pet Care Tips',
        'description' => 'Manage educational pet care content.',
        'icon' => 'book-open',
        'id_field' => 'tip_id',
        'columns' => [
            'thumbnail' => 'Preview',
            'id' => 'ID',
            'title' => 'Title',
            'category' => 'Category',
            'created_at' => 'Created',
            'is_active' => 'Status'
        ]
    ]
];


// ==========================================
// REUSABLE FIELD DEFINITIONS
// ==========================================

$requiredText = [
    'required' => true,
    'minlength' => 2,
    'maxlength' => 200
];

$requiredDescription = [
    'required' => true,
    'maxlength' => 10000
];

$positiveId = [
    'required' => true,
    'min' => 1,
    'step' => 1
];

$priceAttributes = [
    'min' => 0,
    'step' => 0.01
];

$futureDate = [
    'required' => true,
    'min' => date('Y-m-d')
];


// ==========================================
// FORM CONFIGURATIONS
// ==========================================

$serviceFormDefinitions = [

    'services' => [

        ['name', 'Service name', 'text',
            $requiredText],

        ['slug', 'URL slug', 'text',
            $requiredText],

        ['category', 'Category', 'text',
            $requiredText],

        ['short_description', 'Short description', 'textarea',
            ['maxlength' => 500]],

        ['description', 'Full description', 'textarea',
            $requiredDescription],

        ['price_type', 'Pricing type', 'select', [
            'required' => true,
            'options' => [
                'fixed' => 'Fixed price',
                'starting_from' => 'Starting from',
                'free' => 'Free',
                'custom_quote' => 'Custom quote'
            ]
        ]],

        ['price', 'Price (GH₵)', 'number',
            $priceAttributes],

        ['duration_minutes', 'Duration in minutes', 'number', [
            'required' => true,
            'min' => 1,
            'max' => 1440,
            'step' => 1
        ]]
    ],

    'availability' => [

        ['service_id', 'Service ID', 'number',
            $positiveId],

        ['available_date', 'Available date', 'date',
            $futureDate],

        ['start_time', 'Start time', 'time',
            ['required' => true]],

        ['end_time', 'End time', 'time',
            ['required' => true]],

        ['capacity', 'Maximum appointments', 'number', [
            'required' => true,
            'min' => 1,
            'step' => 1
        ]]
    ],

    'training' => [

        ['title', 'Programme title', 'text',
            $requiredText],

        ['slug', 'URL slug', 'text',
            $requiredText],

        ['short_description', 'Short description', 'textarea',
            ['maxlength' => 500]],

        ['description', 'Programme description', 'textarea',
            $requiredDescription],

        ['mode', 'Training mode', 'select', [
            'required' => true,
            'options' => [
                'in_person' => 'In person',
                'online' => 'Online',
                'hybrid' => 'Hybrid'
            ]
        ]],

        ['difficulty_level', 'Difficulty level', 'select', [
            'required' => true,
            'options' => [
                'beginner' => 'Beginner',
                'intermediate' => 'Intermediate',
                'advanced' => 'Advanced'
            ]
        ]],

        ['price', 'Price (GH₵)', 'number',
            $priceAttributes],

        ['duration', 'Duration', 'text',
            $requiredText],

        ['capacity', 'Maximum participants', 'number', [
            'min' => 1,
            'max' => 10000,
            'step' => 1
        ]]
    ],

    'pet_care_tips' => [

        ['title', 'Tip title', 'text',
            $requiredText],

        ['slug', 'URL slug', 'text',
            $requiredText],

        ['category', 'Category', 'text',
            $requiredText],

        ['description', 'Description', 'textarea',
            $requiredDescription],

        ['video_url', 'Video URL', 'url',
            ['maxlength' => 500]]
    ]
];


// ==========================================
// SHARED FORM BUILDER
// ==========================================

$serviceModuleFields = static function (
    $module,
    $record = []
) use (
    $serviceModules,
    $serviceFormDefinitions,
    $adminField,
    $adminIdField
) {

    $fields = [];

    if (!empty($record['id'])) {

        $fields[] = $adminIdField(
            $serviceModules[$module]['id_field'],
            $record['id']
        );
    }

    foreach (
        $serviceFormDefinitions[$module] ?? []
        as $definition
    ) {

        [$name, $label, $type, $attributes] = $definition;

        $fields[] = $adminField(
            $name,
            $label,
            $type,
            $record[$name] ?? '',
            $attributes
        );
    }

    return $fields;
};


// ==========================================
// SHARED NOTES FIELD
// ==========================================

$serviceNotes = $adminField(
    'notes',
    'Staff notes',
    'textarea',
    '',
    ['maxlength' => 2000]
);

$serviceRequiredNotes = $adminField(
    'notes',
    'Reason or record notes',
    'textarea',
    '',
    [
        'required' => true,
        'minlength' => 5,
        'maxlength' => 2000
    ]
);


// ==========================================
// RECORD MANAGEMENT ACTIONS
// ==========================================

$serviceModuleActions = static function (
    $module,
    $record
) use (
    $modules,
    $serviceModules,
    $serviceModuleFields,
    $adminActionButton,
    $adminField,
    $adminIdField,
    $adminActiveOptions,
    $adminReasonField,
    $serviceNotes,
    $serviceRequiredNotes,
    $positiveId,
    $futureDate,
    $priceAttributes
) {

    $id = (int) ($record['id'] ?? 0);

    if ($id <= 0) {
        return;
    }

    $idField = $adminIdField(
        $serviceModules[$module]['id_field'],
        $id
    );

    $status = $record['status'] ?? '';

    // --------------------------------------
    // SERVICES, TRAINING AND PET CARE TIPS
    // --------------------------------------

    if (in_array(
        $module,
        ['services', 'training', 'pet_care_tips'],
        true
    )) {

        $adminActionButton(
            'Edit',
            $module,
            'update',
            'Edit Record',
            $serviceModuleFields($module, $record)
        );

        $adminActionButton(
            'Status',
            $module,
            'update_status',
            'Change Publication Status',
            [
                $idField,

                $adminField(
                    'is_active',
                    'Status',
                    'select',
                    !empty($record['is_active']) ? '1' : '0',
                    [
                        'required' => true,
                        'options' => $adminActiveOptions
                    ]
                )
            ],
            'Control whether this record is publicly available.'
        );

        $adminActionButton('Upload image', $module, 'update_image', 'Upload or replace image', [
            $idField, $adminField('image', 'Image', 'file', '', ['required'=>true, 'accept'=>'image/jpeg,image/png,image/webp'])
        ]);

        if ($module === 'services') {

            $adminActionButton(
                'Featured',
                'services',
                'set_featured',
                'Featured Service',
                [
                    $idField,

                    $adminField(
                        'is_featured',
                        'Feature this service?',
                        'select',
                        !empty($record['is_featured']) ? '1' : '0',
                        [
                            'required' => true,
                            'options' => [
                                '1' => 'Yes',
                                '0' => 'No'
                            ]
                        ]
                    )
                ]
            );
        }
    }

    // --------------------------------------
    // AVAILABILITY
    // --------------------------------------

    if ($module === 'availability') {

        if (
            !isset($record['is_available']) ||
            !empty($record['is_available'])
        ) {

            $adminActionButton(
                'Close Slot',
                'availability',
                'close',
                'Close Availability Slot',
                [
                    $idField,
                    $adminReasonField
                ],
                'Existing appointments must be resolved before closing a booked slot.',
                'calendar-x'
            );
        }
    }

    // --------------------------------------
    // APPOINTMENTS
    // --------------------------------------

    if ($module === 'appointments') {

        if (in_array(
            $status,
            ['pending', 'reschedule_requested'],
            true
        )) {

            $adminActionButton(
                'Confirm',
                'appointments',
                'confirm',
                'Confirm Appointment',
                [
                    $idField,

                    $adminField(
                        'availability_id',
                        'Availability slot ID',
                        'number',
                        '',
                        $positiveId
                    ),

                    $serviceNotes
                ],
                'Select a future slot belonging to the requested service.',
                'calendar-check'
            );
        }

        if ($status === 'reschedule_requested') {

            $adminActionButton(
                'Reject Reschedule',
                'appointments',
                'reject_reschedule',
                'Reject Reschedule Request',
                [
                    $idField,
                    $serviceRequiredNotes
                ]
            );
        }

        if ($status === 'pending') {

            $adminActionButton(
                'Decline',
                'appointments',
                'decline',
                'Decline Appointment',
                [
                    $idField,
                    $serviceRequiredNotes
                ]
            );
        }

        if ($status === 'confirmed') {

            $adminActionButton(
                'Complete',
                'appointments',
                'complete',
                'Complete Appointment',
                [
                    $idField,

                    $adminField(
                        'final_price',
                        'Final service price (GH₵)',
                        'number',
                        $record['final_price']
                            ?? $record['quoted_price']
                            ?? '',
                        $priceAttributes
                    ),

                    $serviceNotes
                ],
                'Only complete an appointment after the service has been delivered.'
            );

            $adminActionButton(
                'No Show',
                'appointments',
                'no_show',
                'Record Customer No Show',
                [
                    $idField,
                    $serviceRequiredNotes
                ]
            );
        }

        if (in_array(
            $status,
            ['pending', 'confirmed', 'reschedule_requested'],
            true
        )) {

            $adminActionButton(
                'Cancel',
                'appointments',
                'cancel',
                'Cancel Appointment',
                [
                    $idField,
                    $serviceRequiredNotes
                ]
            );
        }
    }

    // --------------------------------------
    // TRAINING ENROLMENTS
    // --------------------------------------

    if ($module === 'enrolments') {

        if ($status === 'pending') {

            $adminActionButton(
                'Confirm',
                'enrolments',
                'confirm',
                'Confirm Training Enrolment',
                [
                    $idField,

                    $adminField(
                        'confirmed_date',
                        'Training date',
                        'date',
                        '',
                        $futureDate
                    ),

                    $adminField(
                        'confirmed_time',
                        'Training time',
                        'time',
                        '',
                        ['required' => true]
                    ),

                    $adminField(
                        'agreed_price',
                        'Agreed price (GH₵)',
                        'number',
                        $record['agreed_price'] ?? '',
                        $priceAttributes
                    ),

                    $adminField(
                        'location',
                        'Training location',
                        'text',
                        '',
                        ['maxlength' => 255]
                    ),

                    $adminField(
                        'meeting_link',
                        'Online meeting URL',
                        'url',
                        '',
                        ['maxlength' => 500]
                    ),

                    $serviceNotes
                ]
            );

            $adminActionButton(
                'Decline',
                'enrolments',
                'decline',
                'Decline Enrolment',
                [
                    $idField,
                    $serviceRequiredNotes
                ]
            );
        }

        if ($status === 'confirmed') {

            $adminActionButton(
                'Start Training',
                'enrolments',
                'start',
                'Start Training Programme',
                [
                    $idField,
                    $serviceNotes
                ]
            );
        }

        if ($status === 'in_progress') {

            $adminActionButton(
                'Complete',
                'enrolments',
                'complete',
                'Complete Training',
                [
                    $idField,
                    $serviceNotes
                ]
            );
        }

        if (in_array(
            $status,
            ['pending', 'confirmed'],
            true
        )) {

            $adminActionButton(
                'Cancel',
                'enrolments',
                'cancel',
                'Cancel Training Enrolment',
                [
                    $idField,
                    $serviceRequiredNotes
                ]
            );
        }
    }
};

?>

<!-- =======================================
     SERVICE AND TRAINING MODULE RENDERER
======================================== -->

<?php if (
    isset($serviceModules[$activeModule]) &&
    isset($modules[$activeModule]) &&
    !empty($moduleData['success'])
): ?>

    <?php

    $configuration = $serviceModules[$activeModule];

    $createLabels = [
        'services' => 'Add Service',
        'availability' => 'Add Availability',
        'training' => 'Add Programme',
        'pet_care_tips' => 'Add Pet Care Tip'
    ];

    ?>

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>

                <h2>
                    <?= e($configuration['title']) ?>
                </h2>

                <p>
                    <?= e($configuration['description']) ?>
                </p>

            </div>

            <?php if (isset($createLabels[$activeModule])): ?>

                <?php $adminActionButton(
                    $createLabels[$activeModule],
                    $activeModule,
                    'create',
                    $createLabels[$activeModule],
                    $serviceModuleFields($activeModule),
                    'Complete the required information.',
                    'plus',
                    'primary'
                ); ?>

            <?php endif; ?>

        </div>


        <!-- MODULE GUIDANCE -->

        <?php if ($activeModule === 'availability'): ?>

            <div class="admin-notice">

                <i data-lucide="calendar-days"></i>

                <div>

                    <strong>Appointment scheduling</strong>

                    <p>
                        Availability must belong to an existing
                        service. Overlapping slots are rejected
                        by the backend.
                    </p>

                    <?php if (isset($modules['services'])): ?>

                        <a href="<?= e($modules['services']['url']) ?>"
                           target="_blank"
                           rel="noopener noreferrer">

                            View service IDs

                        </a>

                    <?php endif; ?>

                </div>

            </div>

        <?php elseif ($activeModule === 'appointments'): ?>

            <div class="admin-notice">

                <i data-lucide="calendar-check"></i>

                <div>

                    <strong>Confirm customer bookings</strong>

                    <p>
                        Check the requested service and select
                        an appropriate available slot before
                        confirming an appointment.
                    </p>

                    <?php if (isset($modules['availability'])): ?>

                        <a href="<?= e($modules['availability']['url']) ?>"
                           target="_blank"
                           rel="noopener noreferrer">

                            View availability slots

                        </a>

                    <?php endif; ?>

                </div>

            </div>

        <?php elseif ($activeModule === 'services'): ?>

            <div class="admin-notice">

                <i data-lucide="info"></i>

                <div>

                    <strong>Service publication</strong>

                    <p>
                        New services are initially inactive.
                        Existing service duration changes
                        require schedule reconciliation.
                    </p>

                </div>

            </div>

        <?php endif; ?>


        <!-- SEARCH AND FILTERS -->

        <?php

        $serviceStatusFilters = [];

        if ($activeModule === 'appointments') {

            $serviceStatusFilters = [
                'pending' => 'Pending',
                'confirmed' => 'Confirmed',
                'reschedule_requested' => 'Reschedule Requested',
                'completed' => 'Completed',
                'cancelled' => 'Cancelled',
                'declined' => 'Declined',
                'no_show' => 'No Show'
            ];
        }

        if ($activeModule === 'enrolments') {

            $serviceStatusFilters = [
                'pending' => 'Pending',
                'confirmed' => 'Confirmed',
                'in_progress' => 'In Progress',
                'completed' => 'Completed',
                'cancelled' => 'Cancelled',
                'declined' => 'Declined'
            ];
        }

        $adminSearchForm(
            $activeModule,
            'Search records',
            $filters,
            $serviceStatusFilters
        );

        ?>


        <!-- RECORD TABLE -->

        <?php if (empty($records)): ?>

            <?php $adminEmptyState(
                $configuration['icon'],
                'No records found',
                'Records will appear here when available.'
            ); ?>

        <?php else: ?>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <?php foreach (
                                $configuration['columns']
                                as $label
                            ): ?>

                                <th><?= e($label) ?></th>

                            <?php endforeach; ?>

                            <th>Actions</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($records as $record): ?>

                            <?php

                            $extraFields = [

                                'services' => [
                                    'description' => 'Description',
                                    'price_type' => 'Pricing Type',
                                    'is_featured' => 'Featured'
                                ],

                                'availability' => [
                                    'service_id' => 'Service ID',
                                    'booked_count' => 'Booked Places',
                                    'remaining_places' => 'Remaining Places'
                                ],

                                'appointments' => [
                                    'id' => 'Appointment ID',
                                    'service_id' => 'Service ID',
                                    'preferred_time' => 'Preferred Time',
                                    'confirmed_time' => 'Confirmed Time',
                                    'quoted_price' => 'Quoted Price',
                                    'final_price' => 'Final Price',
                                    'customer_notes' => 'Customer Notes',
                                    'staff_notes' => 'Staff Notes',
                                    'cancellation_reason' => 'Cancellation Reason'
                                ],

                                'training' => [
                                    'description' => 'Description',
                                    'capacity' => 'Capacity'
                                ],

                                'enrolments' => [
                                    'confirmed_time' => 'Confirmed Time',
                                    'agreed_price' => 'Agreed Price',
                                    'location' => 'Location',
                                    'customer_notes' => 'Customer Notes',
                                    'admin_notes' => 'Staff Notes'
                                ],

                                'pet_care_tips' => [
                                    'description' => 'Description',
                                    'video_url' => 'Video URL'
                                ]
                            ];

                            $detailFields = array_merge(
                                $configuration['columns'],
                                $extraFields[$activeModule] ?? []
                            );

                            $details = [];

                            foreach (
                                $detailFields as $field => $label
                            ) {

                                if (!array_key_exists(
                                    $field,
                                    $record
                                )) {
                                    continue;
                                }

                                $value = $record[$field];

                                if ($value === null || $value === '') {

                                    $value = '—';

                                } elseif (in_array($field, [
                                    'price',
                                    'quoted_price',
                                    'final_price',
                                    'agreed_price'
                                ], true)) {

                                    $value = $adminMoney($value);

                                } elseif (in_array($field, [
                                    'is_active',
                                    'is_featured',
                                    'is_available'
                                ], true)) {

                                    $value = !empty($value)
                                        ? 'Yes'
                                        : 'No';

                                } else {

                                    $value = $commerceValue(
                                        $field,
                                        $value
                                    );
                                }

                                $details[$label] = $value;
                            }

                            ?>

                            <tr>

                                <?php foreach (
                                    $configuration['columns']
                                    as $field => $label
                                ): ?>

                                    <?php

                                    $value = $record[$field] ?? null;

                                    ?>

                                    <td>

                                        <?php if (
                                            in_array($field, ['image', 'main_image', 'thumbnail', 'banner_image'], true)
                                        ): ?>
                                            <?php $preview = $adminImage($value ?? null); ?>
                                            <?php if ($preview): ?><img src="<?= e($preview) ?>" alt="" width="64" loading="lazy"><?php else: ?>No image<?php endif; ?>
                                        <?php elseif ($field === 'status'
                                        ): ?>

                                            <?= $adminStatus(
                                                $value ?? 'unknown'
                                            ) ?>

                                        <?php elseif (
                                            $field === 'is_active'
                                        ): ?>

                                            <?= $adminStatus(
                                                !empty($value)
                                                    ? 'active'
                                                    : 'inactive'
                                            ) ?>

                                        <?php elseif (
                                            $field === 'is_available'
                                        ): ?>

                                            <?= $adminStatus(
                                                !empty($value)
                                                    ? 'available'
                                                    : 'closed'
                                            ) ?>

                                        <?php elseif (
                                            $field === 'price'
                                        ): ?>

                                            <?php if ($value === null): ?>

                                                Custom quote

                                            <?php else: ?>

                                                <?= e($adminMoney($value)) ?>

                                            <?php endif; ?>

                                        <?php elseif (in_array(
                                            $field,
                                            [
                                                'available_date',
                                                'preferred_date',
                                                'confirmed_date'
                                            ],
                                            true
                                        )): ?>

                                            <?= e(
                                                $value
                                                    ? $adminDate($value)
                                                    : '—'
                                            ) ?>

                                        <?php elseif (in_array(
                                            $field,
                                            ['start_time', 'end_time'],
                                            true
                                        )): ?>

                                            <?= e(
                                                $value
                                                    ? substr($value, 0, 5)
                                                    : '—'
                                            ) ?>

                                        <?php else: ?>

                                            <?= e($commerceValue(
                                                $field,
                                                $value
                                            )) ?>

                                        <?php endif; ?>

                                    </td>

                                <?php endforeach; ?>

                                <td>

                                    <div class="admin-table-actions">

                                        <?php $adminDetailsButton(
                                            'Record Details',
                                            $details
                                        ); ?>

                                        <?php $serviceModuleActions(
                                            $activeModule,
                                            $record
                                        ); ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>


        <?php $adminPagination(
            $pagination,
            $activeModule,
            $filters
        ); ?>

    </section>

<?php endif; ?>

<?php

// ==========================================
// PART F — CUSTOMER ENGAGEMENT
// ==========================================

$engagementModules = [

    'reviews' => [
        'title' => 'Customer Reviews',
        'description' => 'Moderate reviews and manage public responses.',
        'icon' => 'star',
        'id_field' => 'review_id',
        'columns' => [
            'id' => 'ID',
            'customer_name' => 'Customer',
            'review_type' => 'Type',
            'rating' => 'Rating',
            'created_at' => 'Submitted',
            'status' => 'Status'
        ],
        'details' => [
            'title' => 'Title',
            'comment' => 'Review',
            'review_text' => 'Review Text',
            'admin_response' => 'Response',
            'rejection_reason' => 'Moderation Reason'
        ],
        'statuses' => [
            'pending' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected'
        ]
    ],

    'gallery' => [
        'title' => 'Gallery Management',
        'description' => 'Manage website photographs and videos.',
        'icon' => 'images',
        'id_field' => 'gallery_id',
        'columns' => [
            'id' => 'ID',
            'media_path' => 'Preview',
            'title' => 'Title',
            'media_type' => 'Media Type',
            'category' => 'Category',
            'sort_order' => 'Display Order',
            'is_published' => 'Publication'
        ],
        'details' => [
            'description' => 'Description',
            'alt_text' => 'Alternative Text',
            'is_featured' => 'Featured'
        ],
        'statuses' => []
    ],

    'faqs' => [
        'title' => 'Frequently Asked Questions',
        'description' => 'Manage customer support information.',
        'icon' => 'circle-help',
        'id_field' => 'faq_id',
        'columns' => [
            'id' => 'ID',
            'question' => 'Question',
            'category' => 'Category',
            'sort_order' => 'Display Order',
            'is_active' => 'Status'
        ],
        'details' => [
            'answer' => 'Answer',
            'is_featured' => 'Featured'
        ],
        'statuses' => []
    ],

    'community' => [
        'title' => 'Community Submissions',
        'description' => 'Manage membership and collaboration applications.',
        'icon' => 'users',
        'id_field' => 'submission_id',
        'columns' => [
            'id' => 'ID',
            'full_name' => 'Applicant',
            'email' => 'Email',
            'submission_type' => 'Application Type',
            'created_at' => 'Submitted',
            'status' => 'Status'
        ],
        'details' => [
            'phone' => 'Phone',
            'message' => 'Application Message',
            'admin_notes' => 'Administrative Notes',
            'marketing_consent' => 'Marketing Consent'
        ],
        'statuses' => [
            'pending' => 'Pending',
            'contacted' => 'Contacted',
            'accepted' => 'Accepted',
            'declined' => 'Declined'
        ]
    ],

    'contacts' => [
        'title' => 'Customer Support Messages',
        'description' => 'Manage enquiries and customer assistance.',
        'icon' => 'mail',
        'id_field' => 'message_id',
        'columns' => [
            'id' => 'ID',
            'full_name' => 'Sender',
            'email' => 'Email',
            'subject' => 'Subject',
            'source' => 'Source',
            'created_at' => 'Received',
            'status' => 'Status'
        ],
        'details' => [
            'phone' => 'Phone',
            'message' => 'Customer Message',
            'admin_response' => 'Response',
            'responded_at' => 'Responded At'
        ],
        'statuses' => [
            'unread' => 'Unread',
            'read' => 'Read',
            'responded' => 'Responded',
            'closed' => 'Closed'
        ]
    ]
];


// ==========================================
// GALLERY AND FAQ FORM BUILDER
// ==========================================

$engagementFields = static function (
    $module,
    $record = []
) use (
    $adminField,
    $adminIdField,
    $engagementModules
) {

    $fields = [];

    if (!empty($record['id'])) {

        $fields[] = $adminIdField(
            $engagementModules[$module]['id_field'],
            $record['id']
        );
    }

    if ($module === 'faqs') {

        $definitions = [

            ['question', 'Question', 'text', [
                'required' => true,
                'minlength' => 5,
                'maxlength' => 255
            ]],

            ['answer', 'Answer', 'textarea', [
                'required' => true,
                'minlength' => 5,
                'maxlength' => 5000
            ]],

            ['category', 'Category', 'text', [
                'required' => true,
                'minlength' => 2,
                'maxlength' => 100
            ]]
        ];

    } else {

        $definitions = [

            ['title', 'Title', 'text', [
                'required' => true,
                'maxlength' => 200
            ]],

            ['description', 'Description', 'textarea', [
                'maxlength' => 2000
            ]],

            ['category', 'Category', 'text', [
                'required' => true,
                'maxlength' => 100
            ]],

            ['alt_text', 'Alternative image text', 'text', [
                'maxlength' => 255
            ]]
        ];

        if (empty($record['id'])) {

            $fields[] = $adminField(
                'media_type',
                'Media type',
                'select',
                'image',
                [
                    'required' => true,
                    'options' => [
                        'image' => 'Image',
                        'video' => 'Video'
                    ]
                ]
            );

            $fields[] = $adminField(
                'media',
                'Upload image or video',
                'file',
                '',
                [
                    'required' => true,
                    'accept' => 'image/jpeg,image/png,image/webp,video/mp4,video/webm'
                ]
            );

            $fields[] = $adminField(
                'thumbnail',
                'Video thumbnail (optional)',
                'file',
                '',
                [
                    'accept' => 'image/jpeg,image/png,image/webp'
                ]
            );

        } else {

            $fields[] = [
                'name' => 'media_type',
                'type' => 'hidden',
                'value' => $record['media_type'] ?? 'image'
            ];
        }
    }

    foreach ($definitions as $definition) {

        [$name, $label, $type, $attributes] = $definition;

        $fields[] = $adminField(
            $name,
            $label,
            $type,
            $record[$name] ?? (
                $name === 'category' ? 'General' : ''
            ),
            $attributes
        );
    }

    $fields[] = $adminField(
        'sort_order',
        'Display order',
        'number',
        $record['sort_order'] ?? 0,
        [
            'required' => true,
            'min' => 0,
            'max' => 100000,
            'step' => 1
        ]
    );

    return $fields;
};


// ==========================================
// SHARED RESPONSE AND NOTES FIELDS
// ==========================================

$engagementResponse = static function (
    $label,
    $maximum = 2000,
    $value = ''
) use ($adminField) {

    return $adminField(
        'response',
        $label,
        'textarea',
        $value,
        [
            'required' => true,
            'minlength' => 5,
            'maxlength' => $maximum
        ]
    );
};

$engagementNotes = $adminField(
    'notes',
    'Administrative notes',
    'textarea',
    '',
    ['maxlength' => 2000]
);

$engagementRequiredNotes = array_merge(
    $engagementNotes,
    [
        'required' => true,
        'minlength' => 5
    ]
);


// ==========================================
// SHARED ENGAGEMENT ACTIONS
// ==========================================

$engagementActions = static function (
    $module,
    $record
) use (
    $engagementModules,
    $engagementFields,
    $engagementResponse,
    $engagementNotes,
    $engagementRequiredNotes,
    $adminField,
    $adminIdField,
    $adminActionButton,
    $adminReasonField,
    $adminYesNo
) {

    $id = (int) ($record['id'] ?? 0);

    if ($id <= 0) {
        return;
    }

    $status = $record['status'] ?? '';

    $idField = $adminIdField(
        $engagementModules[$module]['id_field'],
        $id
    );

    // Compact wrapper for administrative buttons.

    $action = static function (
        $label,
        $operation,
        $fields = [],
        $description = ''
    ) use (
        $module,
        $idField,
        $adminActionButton
    ) {

        $adminActionButton(
            $label,
            $module,
            $operation,
            $label,
            array_merge([$idField], $fields),
            $description
        );
    };


    // ======================================
    // REVIEW MODERATION
    // ======================================

    if ($module === 'reviews') {

        if ($status !== 'approved') {

            $action(
                'Approve',
                'approve',
                [],
                'Publish this customer review.'
            );
        }

        if ($status !== 'rejected') {

            $action(
                'Reject',
                'reject',
                [$adminReasonField],
                'Provide a legitimate moderation reason.'
            );
        }

        if ($status === 'approved') {

            $action(
                'Respond',
                'respond',
                [
                    $engagementResponse(
                        'Public response',
                        2000,
                        $record['admin_response'] ?? ''
                    )
                ]
            );

            $action(
                'Featured',
                'set_featured',
                [
                    $adminField(
                        'is_featured',
                        'Feature review?',
                        'select',
                        !empty($record['is_featured']) ? '1' : '0',
                        [
                            'required' => true,
                            'options' => $adminYesNo
                        ]
                    )
                ]
            );
        }
    }


    // ======================================
    // GALLERY AND FAQ MANAGEMENT
    // ======================================

    if (in_array(
        $module,
        ['gallery', 'faqs'],
        true
    )) {

        $adminActionButton(
            'Edit',
            $module,
            'update',
            'Edit Record',
            $engagementFields($module, $record)
        );

        $publicationField = $module === 'gallery'
            ? 'is_published'
            : 'is_active';

        $publicationOperation = $module === 'gallery'
            ? 'publish'
            : 'update_status';

        $published = !empty(
            $record[$publicationField]
        );

        $action(
            $published ? 'Unpublish' : 'Publish',
            $publicationOperation,
            [
                $adminIdField(
                    $publicationField,
                    $published ? 0 : 1
                )
            ],
            'Change public visibility of this record.'
        );

        if ($published) {

            $action(
                'Featured',
                'set_featured',
                [
                    $adminField(
                        'is_featured',
                        'Feature this record?',
                        'select',
                        !empty($record['is_featured']) ? '1' : '0',
                        [
                            'required' => true,
                            'options' => $adminYesNo
                        ]
                    )
                ]
            );
        }

        $action(
            'Display Order',
            'update_sort_order',
            [
                $adminField(
                    'sort_order',
                    'Display order',
                    'number',
                    $record['sort_order'] ?? 0,
                    [
                        'required' => true,
                        'min' => 0,
                        'max' => 100000,
                        'step' => 1
                    ]
                )
            ]
        );

        if ($module === 'gallery') {

            $action(
                'Replace Media',
                'update_media',
                [
                    $adminField(
                        'media',
                        'Select replacement file',
                        'file',
                        '',
                        [
                            'required' => true,
                            'accept' =>
                                ($record['media_type'] ?? '') === 'video'
                                ? 'video/mp4,video/webm'
                                : 'image/jpeg,image/png,image/webp'
                        ]
                    )
                ]
            );

            if (($record['media_type'] ?? '') === 'video') {

                $action(
                    'Thumbnail',
                    'update_thumbnail',
                    [
                        $adminField(
                            'thumbnail',
                            'Upload video thumbnail',
                            'file',
                            '',
                            [
                                'required' => true,
                                'accept' => 'image/jpeg,image/png,image/webp'
                            ]
                        )
                    ]
                );
            }
        }
    }


    // ======================================
    // COMMUNITY SUBMISSIONS
    // ======================================

    if ($module === 'community') {

        if ($status === 'pending') {

            $action(
                'Mark Contacted',
                'mark_contacted',
                [
                    $adminField(
                        'contact_confirmed',
                        'Has the applicant been contacted?',
                        'select',
                        '0',
                        [
                            'required' => true,
                            'options' => $adminYesNo
                        ]
                    ),

                    $engagementNotes
                ]
            );
        }

        if (in_array(
            $status,
            ['pending', 'contacted'],
            true
        )) {

            $action(
                'Accept',
                'accept',
                [$engagementNotes]
            );

            $action(
                'Decline',
                'decline',
                [$engagementRequiredNotes]
            );
        }

        if (in_array(
            $status,
            ['accepted', 'declined'],
            true
        )) {

            $action(
                'Reopen',
                'reopen',
                [$engagementRequiredNotes]
            );
        }

        $notesField = $engagementNotes;

        $notesField['value'] =
            $record['admin_notes'] ?? '';

        $action(
            'Update Notes',
            'update_notes',
            [$notesField]
        );

        if (!empty($record['marketing_consent'])) {

            $action(
                'Withdraw Consent',
                'withdraw_marketing_consent',
                [],
                'Remove marketing consent for this applicant.'
            );
        }
    }


    // ======================================
    // CUSTOMER SUPPORT
    // ======================================

    if ($module === 'contacts') {

        if ($status === 'unread') {

            $action(
                'Mark Read',
                'mark_read'
            );
        }

        if ($status === 'read') {

            $action(
                'Mark Unread',
                'mark_unread'
            );
        }

        if ($status !== 'closed') {

            $action(
                'Respond',
                'respond',
                [
                    $engagementResponse(
                        'Customer response',
                        3000,
                        $record['admin_response'] ?? ''
                    )
                ],
                'Save a response to this customer enquiry.'
            );
        }

        if (in_array(
            $status,
            ['read', 'responded'],
            true
        )) {

            $action(
                'Close',
                'close',
                [$adminReasonField]
            );
        }

        if ($status === 'closed') {

            $action(
                'Reopen',
                'reopen'
            );
        }
    }
};

?>

<!-- =======================================
     ENGAGEMENT MODULE RENDERER
======================================== -->

<?php if (
    isset($engagementModules[$activeModule]) &&
    isset($modules[$activeModule]) &&
    !empty($moduleData['success'])
): ?>

    <?php

    $configuration =
        $engagementModules[$activeModule];

    $createLabels = [
        'gallery' => 'Add Gallery Media',
        'faqs' => 'Add FAQ'
    ];

    ?>

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>

                <h2>
                    <?= e($configuration['title']) ?>
                </h2>

                <p>
                    <?= e($configuration['description']) ?>
                </p>

            </div>

            <?php if (isset($createLabels[$activeModule])): ?>

                <?php $adminActionButton(
                    $createLabels[$activeModule],
                    $activeModule,
                    'create',
                    $createLabels[$activeModule],
                    $engagementFields($activeModule),
                    'New content must be reviewed before publication.',
                    'plus',
                    'primary'
                ); ?>

            <?php endif; ?>

        </div>


        <!-- MODULE GUIDANCE -->

        <?php if ($activeModule === 'reviews'): ?>

            <div class="admin-notice">

                <i data-lucide="shield-check"></i>

                <div>

                    <strong>Fair review moderation</strong>

                    <p>
                        Moderate reviews based on relevance,
                        authenticity and content standards,
                        not simply because they are negative.
                    </p>

                </div>

            </div>

        <?php elseif ($activeModule === 'community'): ?>

            <div class="admin-notice">

                <i data-lucide="users"></i>

                <div>

                    <strong>Applicant communication</strong>

                    <p>
                        Only mark applicants as contacted
                        after actual communication.
                        Respect their marketing preferences.
                    </p>

                </div>

            </div>

        <?php endif; ?>


        <!-- SEARCH AND FILTERS -->

        <?php $adminSearchForm(
            $activeModule,
            'Search records',
            $filters,
            $configuration['statuses']
        ); ?>


        <!-- RECORDS -->

        <?php if (empty($records)): ?>

            <?php $adminEmptyState(
                $configuration['icon'],
                'No records found',
                'Available records will appear here.'
            ); ?>

        <?php else: ?>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <?php foreach (
                                $configuration['columns']
                                as $label
                            ): ?>

                                <th><?= e($label) ?></th>

                            <?php endforeach; ?>

                            <th>Actions</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($records as $record): ?>

                            <?php

                            $detailFields = array_merge(
                                $configuration['columns'],
                                $configuration['details']
                            );

                            $details = [];

                            foreach (
                                $detailFields as $field => $label
                            ) {

                                if (!array_key_exists(
                                    $field,
                                    $record
                                )) {
                                    continue;
                                }

                                $value = $record[$field];

                                if (in_array($field, [
                                    'is_active',
                                    'is_published',
                                    'is_featured',
                                    'marketing_consent'
                                ], true)) {

                                    $value = !empty($value)
                                        ? 'Yes'
                                        : 'No';

                                } else {

                                    $value = $commerceValue(
                                        $field,
                                        $value
                                    );
                                }

                                $details[$label] = $value;
                            }

                            ?>

                            <tr>

                                <?php foreach (
                                    $configuration['columns']
                                    as $field => $label
                                ): ?>

                                    <?php

                                    $value = $record[$field] ?? null;

                                    ?>

                                    <td>

                                        <?php if (
                                            $activeModule === 'gallery' &&
                                            $field === 'media_path'
                                        ): ?>
                                            <?php
                                            $isVideo = ($record['media_type'] ?? '') === 'video';
                                            $preview = $adminImage($isVideo
                                                ? ($record['thumbnail'] ?? null)
                                                : ($record['media_path'] ?? null));
                                            ?>
                                            <?php if ($preview): ?>
                                                <a href="<?= e($preview) ?>" target="_blank" rel="noopener noreferrer">
                                                    <img src="<?= e($preview) ?>" alt="<?= e($record['title'] ?? 'Gallery image') ?>" class="admin-gallery-preview" loading="lazy">
                                                </a>
                                            <?php else: ?>
                                                <div class="admin-gallery-placeholder">
                                                    <i data-lucide="<?= $isVideo ? 'video' : 'image' ?>"></i>
                                                </div>
                                            <?php endif; ?>
                                        <?php elseif (
                                            $field === 'status'
                                        ): ?>

                                            <?= $adminStatus(
                                                $value ?? 'unknown'
                                            ) ?>

                                        <?php elseif (
                                            $field === 'is_active'
                                        ): ?>

                                            <?= $adminStatus(
                                                !empty($value)
                                                    ? 'active'
                                                    : 'inactive'
                                            ) ?>

                                        <?php elseif (
                                            $field === 'is_published'
                                        ): ?>

                                            <?= $adminStatus(
                                                !empty($value)
                                                    ? 'published'
                                                    : 'draft'
                                            ) ?>

                                        <?php elseif (
                                            $field === 'rating'
                                        ): ?>

                                            <span class="admin-rating">

                                                <i data-lucide="star"></i>

                                                <?= max(
                                                    0,
                                                    min(5, (int) $value)
                                                ) ?>/5

                                            </span>

                                        <?php elseif (in_array(
                                            $field,
                                            [
                                                'submission_type',
                                                'media_type',
                                                'review_type',
                                                'source'
                                            ],
                                            true
                                        )): ?>

                                            <?= e($adminLabel(
                                                $value ?? 'unknown'
                                            )) ?>

                                        <?php else: ?>

                                            <?= e($commerceValue(
                                                $field,
                                                $value
                                            )) ?>

                                        <?php endif; ?>

                                    </td>

                                <?php endforeach; ?>

                                <td>

                                    <div class="admin-table-actions">

                                        <?php $adminDetailsButton(
                                            'Record Details',
                                            $details
                                        ); ?>

                                        <?php $engagementActions(
                                            $activeModule,
                                            $record
                                        ); ?>

                                    </div>

                                </td>


                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

        <?php $adminPagination(
            $pagination,
            $activeModule,
            $filters
        ); ?>

    </section>

<?php endif; ?>


<?php

// ==========================================
// PART G — WEBSITE AND SYSTEM MANAGEMENT
// ==========================================

$systemModules = [

    'promotions' => [
        'title' => 'Promotions and Discounts',
        'description' => 'Manage coupons, campaigns and holiday deals.',
        'icon' => 'tags',
        'id_field' => 'promotion_id',
        'columns' => [
            'banner_image' => 'Preview',
            'id' => 'ID',
            'title' => 'Promotion',
            'coupon_code' => 'Coupon',
            'promotion_type' => 'Type',
            'discount_value' => 'Discount',
            'starts_at' => 'Start Date',
            'ends_at' => 'End Date',
            'is_active' => 'Status'
        ],
        'details' => [
            'description' => 'Description',
            'discount_type' => 'Discount Type',
            'minimum_order' => 'Minimum Order',
            'maximum_discount' => 'Maximum Discount',
            'usage_limit' => 'Usage Limit',
            'per_user_limit' => 'Customer Limit',
            'is_holiday_deal' => 'Holiday Deal'
        ]
    ],

    'content' => [
        'title' => 'Website Content',
        'description' => 'Manage editable website sections.',
        'icon' => 'file-text',
        'id_field' => 'section_id',
        'columns' => [
            'id' => 'ID',
            'page_key' => 'Page',
            'section_key' => 'Section',
            'title' => 'Title',
            'updated_at' => 'Last Updated',
            'is_active' => 'Status'
        ],
        'details' => [
            'subtitle' => 'Subtitle',
            'content' => 'Content'
        ]
    ],

    'hero_slides' => [
        'title' => 'Homepage Hero Slides',
        'description' => 'Manage homepage banners and promotional messages.',
        'icon' => 'presentation',
        'id_field' => 'slide_id',
        'columns' => [
            'image' => 'Preview',
            'id' => 'ID',
            'title' => 'Title',
            'button_text' => 'Button',
            'sort_order' => 'Display Order',
            'is_active' => 'Status'
        ],
        'details' => [
            'subtitle' => 'Subtitle',
            'description' => 'Description',
            'button_url' => 'Button Destination'
        ]
    ],

    'team' => [
        'title' => 'Public Team Profiles',
        'description' => 'Manage team members displayed on the website.',
        'icon' => 'users',
        'id_field' => 'member_id',
        'columns' => [
            'image' => 'Preview',
            'id' => 'ID',
            'name' => 'Name',
            'position' => 'Position',
            'sort_order' => 'Display Order',
            'is_active' => 'Status'
        ],
        'details' => [
            'bio' => 'Biography'
        ]
    ],

    'settings' => [
        'title' => 'Business Settings',
        'description' => 'Configure business information and website behaviour.',
        'icon' => 'settings',
        'columns' => [
            'setting_key' => 'Setting',
            'setting_value' => 'Current Value'
        ],
        'details' => []
    ],

    'audit_logs' => [
        'title' => 'Administrative Audit Logs',
        'description' => 'Review recorded administrative activities.',
        'icon' => 'shield-check',
        'columns' => [
            'id' => 'ID',
            'staff_name' => 'Administrator',
            'action' => 'Action',
            'module' => 'Module',
            'entity_id' => 'Record ID',
            'created_at' => 'Date and Time'
        ],
        'details' => [
            'description' => 'Description'
        ]
    ]
];


// ==========================================
// SHARED FIELD CONFIGURATION
// ==========================================

$systemYesNo = [
    '0' => 'No',
    '1' => 'Yes'
];

$systemRequired = [
    'required' => true,
    'maxlength' => 200
];

$systemMoney = [
    'min' => 0,
    'step' => 0.01
];

$systemSort = [
    'required' => true,
    'min' => 0,
    'max' => 100000,
    'step' => 1
];

$systemPages = [];

foreach ([
    'home', 'about', 'team', 'shop',
    'services', 'training', 'appointments',
    'pets', 'pharmacy', 'gallery', 'community',
    'reviews', 'faq', 'contact',
    'holiday_deals', 'help_centre'
] as $page) {

    $systemPages[$page] = ucwords(
        str_replace('_', ' ', $page)
    );
}


// ==========================================
// FORM DEFINITIONS
// ==========================================

$systemFormDefinitions = [

    'promotions' => [

        ['title', 'Promotion title', 'text',
            $systemRequired],

        ['description', 'Description', 'textarea',
            ['maxlength' => 5000]],

        ['promotion_type', 'Promotion type', 'select', [
            'required' => true,
            'options' => [
                'coupon' => 'Coupon',
                'sale' => 'Sale',
                'holiday_deal' => 'Holiday Deal'
            ]
        ]],

        ['coupon_code', 'Coupon code', 'text',
            ['maxlength' => 50]],

        ['discount_type', 'Discount type', 'select', [
            'required' => true,
            'options' => [
                'percentage' => 'Percentage',
                'fixed' => 'Fixed Amount'
            ]
        ]],

        ['discount_value', 'Discount value', 'number',
            array_merge($systemMoney, [
                'required' => true,
                'min' => 0.01
            ])],

        ['minimum_order', 'Minimum order (GH₵)',
            'number', $systemMoney],

        ['maximum_discount', 'Maximum discount (GH₵)',
            'number', $systemMoney],

        ['starts_at', 'Start date', 'date',
            ['required' => true]],

        ['ends_at', 'End date', 'date',
            ['required' => true]],

        ['usage_limit', 'Total usage limit', 'number', [
            'min' => 1,
            'step' => 1
        ]],

        ['per_user_limit', 'Usage limit per customer',
            'number', [
                'min' => 1,
                'step' => 1
            ]],

        ['is_holiday_deal', 'Holiday deal?', 'select', [
            'options' => $systemYesNo
        ]]
    ],

    'content' => [

        ['page_key', 'Website page', 'select', [
            'required' => true,
            'options' => $systemPages
        ]],

        ['section_key', 'Section identifier', 'text', [
            'required' => true,
            'maxlength' => 100,
            'pattern' => '[a-z][a-z0-9_]{0,99}'
        ]],

        ['title', 'Section title', 'text',
            ['maxlength' => 200]],

        ['subtitle', 'Subtitle', 'textarea',
            ['maxlength' => 500]],

        ['content', 'Section content', 'textarea',
            ['maxlength' => 20000]]
    ],

    'hero_slides' => [

        ['title', 'Banner title', 'text',
            $systemRequired],

        ['subtitle', 'Subtitle', 'textarea',
            ['maxlength' => 500]],

        ['description', 'Description', 'textarea',
            ['maxlength' => 2000]],

        ['button_text', 'Button label', 'text',
            ['maxlength' => 100]],

        ['button_url', 'Button destination', 'text',
            ['maxlength' => 500]],

        ['sort_order', 'Display order', 'number',
            $systemSort],

        ['image', 'Banner image', 'file', [
            'accept' => 'image/jpeg,image/png,image/webp'
        ]]
    ],

    'team' => [

        ['name', 'Full name', 'text',
            $systemRequired],

        ['position', 'Position', 'text',
            $systemRequired],

        ['bio', 'Biography', 'textarea',
            ['maxlength' => 5000]],

        ['sort_order', 'Display order', 'number',
            $systemSort],

        ['image', 'Profile photograph', 'file', [
            'accept' => 'image/jpeg,image/png,image/webp'
        ]]
    ]
];


// ==========================================
// FORM BUILDER
// ==========================================

$systemFields = static function (
    $module,
    $record = []
) use (
    $systemModules,
    $systemFormDefinitions,
    $adminField,
    $adminIdField
) {

    $fields = [];

    if (
        !empty($record['id']) &&
        $module !== 'content'
    ) {

        $fields[] = $adminIdField(
            $systemModules[$module]['id_field'],
            $record['id']
        );
    }

    foreach (
        $systemFormDefinitions[$module] ?? []
        as $definition
    ) {

        [$name, $label, $type, $attributes] =
            $definition;

        $value = $record[$name] ?? '';

        if ($name === 'sort_order') {
            $value = $record[$name] ?? 0;
        }

        if ($name === 'is_holiday_deal') {
            $value = !empty($value) ? '1' : '0';
        }

        if ($type === 'date' && !empty($value)) {
            $value = substr($value, 0, 10);
        }

        if ($type === 'file') {

            $value = '';

            if (
                $module === 'hero_slides' &&
                empty($record['id'])
            ) {
                $attributes['required'] = true;
            }
        }

        $fields[] = $adminField(
            $name,
            $label,
            $type,
            $value,
            $attributes
        );
    }

    return $fields;
};


// ==========================================
// ALLOWED BUSINESS SETTINGS
// ==========================================

$systemAllowedSettings = [

    'business_name' => 'Business Name',
    'business_slogan' => 'Business Slogan',
    'currency' => 'Currency',
    'contact_email' => 'Contact Email',
    'contact_phone' => 'Contact Phone',
    'whatsapp_number' => 'WhatsApp Number',
    'business_address' => 'Business Address',
    'business_hours' => 'Business Hours',
    'google_maps_embed_url' => 'Google Maps Embed URL',
    'google_maps_directions_url' => 'Google Maps Directions URL',
    'instagram_url' => 'Instagram URL',
    'facebook_url' => 'Facebook URL',
    'tiktok_url' => 'TikTok URL',
    'delivery_enabled' => 'Enable Delivery',
    'pickup_enabled' => 'Enable Pickup',
    'default_delivery_fee' => 'Default Delivery Fee',
    'appointment_confirmation_time' => 'Appointment Confirmation Time',
    'holiday_deals_enabled' => 'Enable Holiday Deals',
    'maintenance_mode' => 'Maintenance Mode'
];

$systemBooleanSettings = [
    'delivery_enabled',
    'pickup_enabled',
    'holiday_deals_enabled',
    'maintenance_mode'
];


// ==========================================
// SETTING FIELD BUILDER
// ==========================================

$systemSettingFields = static function (
    $key,
    $value
) use (
    $adminField,
    $systemAllowedSettings,
    $systemBooleanSettings
) {

    if (!isset($systemAllowedSettings[$key])) {
        return [];
    }

    $type = 'text';

    $attributes = [
        'maxlength' => 5000
    ];

    if (in_array(
        $key,
        $systemBooleanSettings,
        true
    )) {

        $type = 'select';

        $attributes = [
            'required' => true,
            'options' => [
                '0' => 'Disabled',
                '1' => 'Enabled'
            ]
        ];

    } elseif ($key === 'contact_email') {

        $type = 'email';

    } elseif ($key === 'default_delivery_fee') {

        $type = 'number';

        $attributes = [
            'required' => true,
            'min' => 0,
            'step' => 0.01
        ];

    } elseif (str_ends_with($key, '_url')) {

        $type = 'url';

    } elseif (in_array($key, [
        'business_address',
        'business_hours',
        'business_slogan'
    ], true)) {

        $type = 'textarea';

    } elseif ($key === 'currency') {

        $type = 'select';

        $attributes = [
            'required' => true,
            'options' => [
                'GHS' => 'Ghana Cedi (GHS)'
            ]
        ];
    }

    return [

        [
            'name' => 'setting_key',
            'type' => 'hidden',
            'value' => $key
        ],

        $adminField(
            'setting_value',
            $systemAllowedSettings[$key],
            $type,
            $value,
            $attributes
        )
    ];
};


// ==========================================
// SYSTEM MANAGEMENT ACTIONS
// ==========================================

$systemActions = static function (
    $module,
    $record
) use (
    $systemModules,
    $systemFields,
    $systemSettingFields,
    $systemAllowedSettings,
    $systemYesNo,
    $adminField,
    $adminIdField,
    $adminActionButton
) {

    // Audit logs cannot be modified.

    if ($module === 'audit_logs') {

        echo '<span class="admin-protected-label">
                Read only
              </span>';

        return;
    }

    // Business settings.

    if ($module === 'settings') {

        $key = $record['setting_key'] ?? '';

        if (!isset($systemAllowedSettings[$key])) {
            return;
        }

        $description = $key === 'maintenance_mode'
            ? 'Enabling maintenance mode restricts public website access.'
            : 'Update this business setting.';

        $adminActionButton(
            'Edit',
            'settings',
            'update',
            $systemAllowedSettings[$key],
            $systemSettingFields(
                $key,
                $record['setting_value'] ?? ''
            ),
            $description
        );

        return;
    }

    $id = (int) ($record['id'] ?? 0);

    if ($id <= 0) {
        return;
    }

    $idField = $adminIdField(
        $systemModules[$module]['id_field'],
        $id
    );

    // Edit record.

    $adminActionButton(
        'Edit',
        $module,
        $module === 'content' ? 'save' : 'update',
        'Edit Record',
        $systemFields($module, $record)
    );

    // Activate or deactivate.

    $active = !empty($record['is_active']);

    if ($module === 'promotions') {
        $adminActionButton('Upload banner', $module, 'update_image', 'Upload promotion banner', [
            $adminIdField('promotion_id', $id),
            $adminField('image', 'Banner', 'file', '', ['required'=>true, 'accept'=>'image/jpeg,image/png,image/webp'])
        ]);
    }

    $statusFields = [

        $idField,

        [
            'name' => 'is_active',
            'type' => 'hidden',
            'value' => $active ? '0' : '1'
        ]
    ];

    // Require consent before publishing team profiles.

    if ($module === 'team' && !$active) {

        $statusFields[] = $adminField(
            'consent_confirmed',
            'Has the team member consented to publication?',
            'select',
            '0',
            [
                'required' => true,
                'options' => $systemYesNo
            ]
        );
    }

    $expired = $module === 'promotions' &&
        !empty($record['ends_at']) &&
        strtotime($record['ends_at']) <= time();

    if ($active || !$expired) {

        $adminActionButton(
            $active ? 'Deactivate' : 'Activate',
            $module,
            'update_status',
            'Change Publication Status',
            $statusFields,
            'Confirm the visibility change.'
        );
    }

    // Promotion product associations.

    if ($module === 'promotions' && !$active) {

        $productFields = [

            $idField,

            $adminField(
                'product_id',
                'Product ID',
                'number',
                '',
                [
                    'required' => true,
                    'min' => 1,
                    'step' => 1
                ]
            )
        ];

        $adminActionButton(
            'Add Product',
            'promotions',
            'add_product',
            'Add Eligible Product',
            $productFields,
            'Only regular products may participate in promotions.'
        );

        $adminActionButton(
            'Remove Product',
            'promotions',
            'remove_product',
            'Remove Eligible Product',
            $productFields
        );
    }

    // Hero slide display order.

    if ($module === 'hero_slides') {

        $adminActionButton(
            'Display Order',
            'hero_slides',
            'update_sort_order',
            'Change Slide Order',
            [
                $idField,

                $adminField(
                    'sort_order',
                    'Display order',
                    'number',
                    $record['sort_order'] ?? 0,
                    [
                        'required' => true,
                        'min' => 0,
                        'max' => 100000,
                        'step' => 1
                    ]
                )
            ]
        );
    }
};

?>

<!-- =======================================
     SYSTEM MODULE RENDERER
======================================== -->

<?php if (
    isset($systemModules[$activeModule]) &&
    isset($modules[$activeModule]) &&
    !empty($moduleData['success'])
): ?>

    <?php

    $configuration = $systemModules[$activeModule];

    $createLabels = [
        'promotions' => 'Add Promotion',
        'content' => 'Add Content Section',
        'hero_slides' => 'Add Hero Slide',
        'team' => 'Add Team Member'
    ];

    // Do not expose restricted settings.

    if ($activeModule === 'settings') {

        $records = array_values(array_filter(
            $records,
            static function ($record)
                use ($systemAllowedSettings) {

                return isset(
                    $systemAllowedSettings[
                        $record['setting_key'] ?? ''
                    ]
                );
            }
        ));
    }

    ?>

    <section class="admin-panel">

        <div class="admin-panel-heading">

            <div>

                <h2>
                    <?= e($configuration['title']) ?>
                </h2>

                <p>
                    <?= e($configuration['description']) ?>
                </p>

            </div>

            <?php if (isset(
                $createLabels[$activeModule]
            )): ?>

                <?php $adminActionButton(
                    $createLabels[$activeModule],
                    $activeModule,
                    $activeModule === 'content'
                        ? 'save'
                        : 'create',
                    $createLabels[$activeModule],
                    $systemFields($activeModule),
                    'Complete the required information.',
                    'plus',
                    'primary'
                ); ?>

            <?php endif; ?>

        </div>


        <!-- MODULE NOTICES -->

        <?php

        $systemNotices = [

            'promotions' => [
                'Promotion rules',
                'Deactivate promotions before changing eligible products. Pharmacy products are excluded. Previously redeemed promotions are protected.'
            ],

            'content' => [
                'Website content',
                'Use the page and section identifiers already referenced by the public website. Content is stored as plain text.'
            ],

            'team' => [
                'Publication consent',
                'Obtain permission before publishing personal information or photographs of team members.'
            ],

            'settings' => [
                'System configuration',
                'Changes may affect the entire website. Payment credentials and database passwords cannot be edited here.'
            ],

            'audit_logs' => [
                'Protected administrative records',
                'Audit records are read-only and cannot be edited or deleted through this dashboard.'
            ]
        ];

        ?>

        <?php if (isset(
            $systemNotices[$activeModule]
        )): ?>

            <div class="admin-notice">

                <i data-lucide="info"></i>

                <div>

                    <strong>
                        <?= e(
                            $systemNotices[$activeModule][0]
                        ) ?>
                    </strong>

                    <p>
                        <?= e(
                            $systemNotices[$activeModule][1]
                        ) ?>
                    </p>

                </div>

            </div>

        <?php endif; ?>


        <!-- SEARCH -->

        <?php $adminSearchForm(
            $activeModule,
            'Search records',
            $filters
        ); ?>


        <!-- RECORDS -->

        <?php if (empty($records)): ?>

            <?php $adminEmptyState(
                $configuration['icon'],
                'No records found',
                'Available records will appear here.'
            ); ?>

        <?php else: ?>

            <div class="admin-table-wrapper">

                <table class="admin-table">

                    <thead>

                        <tr>

                            <?php foreach (
                                $configuration['columns']
                                as $label
                            ): ?>

                                <th><?= e($label) ?></th>

                            <?php endforeach; ?>

                            <th>Actions</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($records as $record): ?>

                            <?php

                            $details = [];

                            $detailFields = array_merge(
                                $configuration['columns'],
                                $configuration['details']
                            );

                            foreach (
                                $detailFields as $field => $label
                            ) {

                                if (!array_key_exists(
                                    $field,
                                    $record
                                )) {
                                    continue;
                                }

                                $value = $record[$field];

                                if (in_array($field, [
                                    'is_active',
                                    'is_holiday_deal'
                                ], true)) {

                                    $value = !empty($value)
                                        ? 'Yes'
                                        : 'No';

                                } else {

                                    $value = $commerceValue(
                                        $field,
                                        $value
                                    );
                                }

                                $details[$label] = $value;
                            }

                            ?>

                            <tr>

                                <?php foreach (
                                    $configuration['columns']
                                    as $field => $label
                                ): ?>

                                    <?php

                                    $value =
                                        $record[$field] ?? null;

                                    ?>

                                    <td>

                                        <?php if (
                                            in_array($field, ['image', 'main_image', 'thumbnail', 'banner_image'], true)
                                        ): ?>
                                            <?php $preview = $adminImage($value ?? null); ?>
                                            <?php if ($preview): ?><img src="<?= e($preview) ?>" alt="" width="64" loading="lazy"><?php else: ?>No image<?php endif; ?>
                                        <?php elseif ($field === 'is_active'
                                        ): ?>

                                            <?= $adminStatus(
                                                !empty($value)
                                                    ? 'active'
                                                    : 'inactive'
                                            ) ?>

                                        <?php elseif (
                                            $field === 'discount_value'
                                        ): ?>

                                            <?php if (
                                                ($record['discount_type'] ?? '')
                                                === 'percentage'
                                            ): ?>

                                                <?= e(number_format(
                                                    (float) $value,
                                                    2
                                                )) ?>%

                                            <?php else: ?>

                                                <?= e($adminMoney(
                                                    $value ?? 0
                                                )) ?>

                                            <?php endif; ?>

                                        <?php elseif (
                                            $field === 'setting_key'
                                        ): ?>

                                            <?= e(
                                                $systemAllowedSettings[$value]
                                                    ?? $value
                                            ) ?>

                                        <?php elseif (
                                            $field === 'setting_value' &&
                                            in_array(
                                                $record['setting_key'] ?? '',
                                                $systemBooleanSettings,
                                                true
                                            )
                                        ): ?>

                                            <?= $adminStatus(
                                                (string) $value === '1'
                                                    ? 'enabled'
                                                    : 'disabled'
                                            ) ?>

                                        <?php elseif (
                                            $field === 'setting_value'
                                        ): ?>

                                            <?= e(mb_strimwidth(
                                                (string) $value,
                                                0,
                                                100,
                                                '...'
                                            )) ?>

                                        <?php elseif (
                                            $field === 'ends_at'
                                        ): ?>

                                            <?= e($adminDate($value)) ?>

                                            <?php if (
                                                !empty($value) &&
                                                strtotime($value) <= time()
                                            ): ?>

                                                <?= $adminStatus('expired') ?>

                                            <?php endif; ?>

                                        <?php else: ?>

                                            <?= e($commerceValue(
                                                $field,
                                                $value
                                            )) ?>

                                        <?php endif; ?>

                                    </td>

                                <?php endforeach; ?>

                                <td>

                                    <div class="admin-table-actions">

                                        <?php $adminDetailsButton(
                                            'Record Details',
                                            $details
                                        ); ?>

                                        <?php $systemActions(
                                            $activeModule,
                                            $record
                                        ); ?>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>


        <?php $adminPagination(
            $pagination,
            $activeModule,
            $filters
        ); ?>

    </section>

<?php endif; ?>

<!-- END OF PART G -->
<!-- END OF ADMIN MODULES -->





            </div>

        </main>

    </div>

</div>

<!-- =======================================
     SHARED ADMINISTRATIVE FORM DIALOG
======================================== -->

<dialog class="admin-dialog"
        data-admin-action-dialog
        aria-labelledby="admin-dialog-title">

    <div class="admin-dialog-heading">

        <div>

            <h2 id="admin-dialog-title"
                data-admin-action-title>

                Manage Record

            </h2>

            <p data-admin-action-description></p>

        </div>

        <button type="button"
                class="admin-icon-button"
                data-admin-dialog-close
                aria-label="Close dialog">

            <i data-lucide="x"></i>

        </button>

    </div>

    <form method="POST"
          action="<?= e(url($operationRoute)) ?>"
          enctype="multipart/form-data"
          data-admin-action-form>

        <?= Security::csrfField() ?>

        <input type="hidden" name="module">

        <input type="hidden" name="operation">

        <div class="admin-form-fields"
             data-admin-form-fields>
        </div>

        <div class="admin-feedback"
             data-admin-form-feedback
             role="status"
             hidden>
        </div>

        <div class="admin-dialog-actions">

            <button type="button"
                    class="btn btn-outline"
                    data-admin-dialog-close>

                Cancel

            </button>

            <button type="submit"
                    class="btn btn-primary"
                    data-admin-form-submit>

                Save Changes

            </button>

        </div>

    </form>

</dialog>

<!-- SHARED RECORD DETAILS DIALOG -->

<dialog class="admin-dialog"
        data-admin-details-dialog
        aria-labelledby="admin-details-title">

    <div class="admin-dialog-heading">

        <h2 id="admin-details-title"
            data-admin-details-title>

            Record Details

        </h2>

        <button type="button"
                class="admin-icon-button"
                data-admin-dialog-close
                aria-label="Close details">

            <i data-lucide="x"></i>

        </button>

    </div>

    <div class="admin-details-content"
         data-admin-details-content>
    </div>

</dialog>

<div class="toast-container"
     id="toast-container"
     aria-live="polite">
</div>

<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer></script>

<script src="<?= e(asset('js/admin.js')) ?>"
        defer></script>

</body>

</html>
