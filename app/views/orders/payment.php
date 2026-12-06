<?php
/** @var array $order  @var array $errors  @var array $old */
$methodInfo = [
    'bkash' => ['label' => 'bKash transaction ID', 'hint' => 'Send money to our bKash merchant number, then enter the TrxID from the confirmation SMS.'],
    'nagad' => ['label' => 'Nagad transaction ID', 'hint' => 'Pay with Nagad, then enter the transaction ID from the confirmation SMS.'],
    'credit_card' => ['label' => 'Card payment reference', 'hint' => 'Enter the reference shown after your card payment. Never type your card number here.'],
    'bank_transfer' => ['label' => 'Bank transfer reference', 'hint' => 'Transfer the total to our account and enter the reference from your bank.'],
    'cash_on_delivery' => ['label' => '', 'hint' => 'Pay the driver in cash when the car is handed over. No reference needed.'],
];
$selected = $old['payment_method'] ?? '';
?>
<div class="container app-main">
    <?php partial('booking-steps', ['current' => 3]); ?>
    <header class="page-header">
        <div>
            <h1>Pay for your booking</h1>
            <p>Invoice <?= e(invoice_number($order)) ?> · <?= e($order['car_name']) ?></p>
        </div>
    </header>

    <div class="checkout">
        <div class="stack">
            <div class="alert alert--info" role="note"><?= icon('info') ?><div><strong>Demo payments.</strong> This is a portfolio project: no money is taken. Use any reference such as <code>TEST1234</code>.</div></div>
            <div class="card">
                <form class="card__body" method="POST" action="<?= e(url('/orders/' . $order['id'] . '/payment')) ?>" data-payment-form data-methods='<?= e(json_encode($methodInfo)) ?>' novalidate>
                    <?= Csrf::field() ?>
                    <?php partial('field', [
                        'name' => 'payment_method', 'label' => 'Payment method', 'type' => 'select', 'value' => $selected,
                        'placeholder' => 'Choose a method', 'options' => array_combine(Payment::METHODS, array_map([Payment::class, 'label'], Payment::METHODS)),
                        'error' => $errors['payment_method'] ?? null, 'required' => true, 'attrs' => ['data-payment-method' => true],
                    ]); ?>
                    <p class="field__hint method-hint" data-method-hint aria-live="polite"><?= e($methodInfo[$selected]['hint'] ?? 'Choose how you would like to pay.') ?></p>

                    <div class="field mt-4" data-transaction-field <?= $selected === 'cash_on_delivery' ? 'hidden' : '' ?>>
                        <label class="field__label" for="transaction_id"><span data-transaction-label><?= e($methodInfo[$selected]['label'] ?? 'Transaction ID') ?></span></label>
                        <input class="input" id="transaction_id" name="transaction_id" value="<?= e($old['transaction_id'] ?? '') ?>" maxlength="120" autocomplete="off" spellcheck="false"
                               aria-describedby="transaction_id-error" <?= !empty($errors['transaction_id']) ? 'aria-invalid="true"' : '' ?>>
                        <span class="field__error" id="transaction_id-error" data-error-for="transaction_id"><?php if (!empty($errors['transaction_id'])): ?><?= icon('alert', 'icon--sm') ?><?= e($errors['transaction_id']) ?><?php endif; ?></span>
                    </div>

                    <div class="form-actions">
                        <button class="btn btn--primary btn--lg" type="submit"><?= icon('lock') ?><span>Confirm payment of <?= money($order['total_cost']) ?></span></button>
                        <a class="btn btn--ghost" href="<?= e(url('/orders/' . $order['id'] . '/invoice')) ?>">Back to invoice</a>
                    </div>
                </form>
            </div>
        </div>

        <aside class="card" aria-label="Order summary">
            <div class="card__body stack">
                <div class="summary-car">
                    <?php partial('car-media', ['car' => $order]); ?>
                    <div><h2><?= e($order['car_name']) ?></h2><p><?= e($order['car_model']) ?></p></div>
                </div>
                <dl class="details">
                    <div><dt>Pick-up</dt><dd><?= e(format_date($order['start_date'])) ?></dd></div>
                    <div><dt>Return</dt><dd><?= e(format_date($order['end_date'])) ?></dd></div>
                    <div><dt>Status</dt><dd><?php partial('status-badge', ['status' => $order['status']]); ?></dd></div>
                    <div><dt>Total</dt><dd class="price"><?= money($order['total_cost']) ?></dd></div>
                </dl>
            </div>
        </aside>
    </div>
</div>
