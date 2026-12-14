<section class="section">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= e(url('account_appointments')) ?>">My Appointments</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= e($appointment['appointment_number']) ?></span>
        </nav>
        <h1><?= e($appointment['service_name']) ?></h1>
        <p>Appointment reference <?= e($appointment['appointment_number']) ?></p>
        <p><strong>Status</strong> <?= e(ucwords(str_replace('_', ' ', $appointment['status']))) ?></p>
        <?php if ($appointment['status'] === 'pending'): ?>
            <p>We received your request. Our team will review the preferred time and confirm the appointment.</p>
        <?php endif; ?>
        <dl>
            <?php if (!empty($appointment['pet_name'])): ?>
                <dt>Pet</dt>
                <dd><?= e($appointment['pet_name']) ?></dd>
            <?php endif; ?>
            <dt>Requested time</dt>
            <dd><?= e(date('j M Y, g:i a', strtotime($appointment['preferred_date'] . ' ' . $appointment['preferred_time']))) ?></dd>
            <?php if (!empty($appointment['confirmed_date']) && !empty($appointment['confirmed_time'])): ?>
                <dt>Confirmed time</dt>
                <dd><?= e(date('j M Y, g:i a', strtotime($appointment['confirmed_date'] . ' ' . $appointment['confirmed_time']))) ?></dd>
            <?php endif; ?>
        </dl>
        <a class="btn btn-primary" href="<?= e(url('account_appointments')) ?>">View My Appointments</a>
    </div>
</section>
