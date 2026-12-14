<section class="account-section">
    <header class="account-section-header"><h2>Delivery Addresses</h2></header>
    <div class="account-record-grid">
        <?php foreach ([...$addresses, []] as $address): ?>
            <?php $id = (int) ($address['id'] ?? 0); ?>
            <article class="account-record-card">
                <h3><?= $id ? e($address['address_line'] . ', ' . $address['city']) : 'Add a delivery address' ?></h3>
                <form method="post" action="<?= e(url('account_change_address')) ?>" class="account-address-form">
                    <?= Security::csrfField() ?>
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <?php foreach ([
                        'recipient_name' => ['Recipient name', 150, true, 'name'],
                        'phone' => ['Phone', 30, true, 'tel'],
                        'address_line' => ['Street address', 255, true, 'street-address'],
                        'city' => ['City', 100, true, 'address-level2'],
                        'region' => ['Region', 100, false, 'address-level1'],
                        'digital_address' => ['GhanaPost GPS address', 30, false, 'off']
                    ] as $field => [$label, $length, $required, $autocomplete]): ?>
                        <label>
                            <?= e($label) ?><?= $required ? ' *' : '' ?>
                            <input name="<?= e($field) ?>" value="<?= e($address[$field] ?? '') ?>"
                                   type="<?= $field === 'phone' ? 'tel' : 'text' ?>"
                                   maxlength="<?= $length ?>" autocomplete="<?= e($autocomplete) ?>" <?= $required ? 'required' : '' ?>>
                        </label>
                    <?php endforeach; ?>
                    <div class="account-record-actions">
                        <button class="btn btn-primary" name="intent" value="<?= $id ? 'edit' : 'create' ?>">Save address</button>
                        <?php if ($id): ?>
                            <button class="btn btn-outline" name="intent" value="delete" formnovalidate>Delete address</button>
                        <?php endif; ?>
                    </div>
                </form>
            </article>
        <?php endforeach; ?>
    </div>
</section>
