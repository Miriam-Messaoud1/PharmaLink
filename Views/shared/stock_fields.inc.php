<?php
/* shared by back/ and front/ add_stock + edit_stock.
   expects: $d, $isEdit, $warehouses, and either $orgs (admin picks the organization) or $lockedOrgName,
            plus $batches (add) or $batchLabel (edit) */
?>
        <?php if (!empty($orgs)): ?>
            <div class="field"><label for="organization_id">Organization</label>
                <select id="organization_id" name="organization_id">
                    <option value="">- choose -</option>
                    <?php foreach ($orgs as $o): ?>
                        <option value="<?= (int) $o['id'] ?>" <?= (($d['organization_id'] ?? '') == $o['id']) ? 'selected' : '' ?>><?= e($o['name']) ?> (<?= e($o['type']) ?>)</option>
                    <?php endforeach; ?>
                </select></div>
        <?php else: ?>
            <div class="field"><label>Organization</label><input type="text" value="<?= e($lockedOrgName ?? '') ?>" disabled></div>
        <?php endif; ?>
        <div class="two-cols">
            <div class="field"><label for="batch_id">Batch</label>
                <?php if ($isEdit): ?>
                    <input type="text" value="<?= e($batchLabel ?? '') ?>" disabled>
                <?php else: ?>
                    <select id="batch_id" name="batch_id">
                        <option value="">- choose a batch -</option>
                        <?php foreach ($batches as $b): ?>
                            <option value="<?= (int) $b['id'] ?>" <?= (($d['batch_id'] ?? '') == $b['id']) ? 'selected' : '' ?>><?= e($b['product']) ?> - <?= e($b['batch_number']) ?> (exp. <?= e($b['expiry_date']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?></div>
            <div class="field"><label for="warehouse_id">Warehouse (optional)</label>
                <select id="warehouse_id" name="warehouse_id">
                    <option value="" data-org="">- none (kept in the shop) -</option>
                    <?php foreach ($warehouses as $w): ?>
                        <option value="<?= (int) $w['id'] ?>" data-org="<?= (int) $w['organization_id'] ?>" <?= (($d['warehouse_id'] ?? '') == $w['id']) ? 'selected' : '' ?>><?= e($w['name']) ?><?= !empty($w['organization']) && !empty($orgs) ? ' - ' . e($w['organization']) : '' ?></option>
                    <?php endforeach; ?>
                </select></div>
        </div>
        <div class="field" style="max-width:260px"><label for="quantity">Quantity</label>
            <input type="number" id="quantity" name="quantity" min="0" max="1000000" step="1" value="<?= e($d['quantity'] ?? '0') ?>"></div>
