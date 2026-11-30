<?php
/* shared by back/ and front/ add_batch + edit_batch. expects: $d, $isEdit, $products (add) or $productLabel (edit) */
?>
        <div class="field"><label for="product_id">Product</label>
            <?php if ($isEdit): ?>
                <input type="text" value="<?= e($productLabel ?? '') ?>" disabled>
            <?php else: ?>
                <select id="product_id" name="product_id">
                    <option value="">- choose a product -</option>
                    <?php foreach ($products as $p): ?>
                        <option value="<?= (int) $p['id'] ?>" <?= (($d['product_id'] ?? '') == $p['id']) ? 'selected' : '' ?>><?= e($p['name']) ?><?= $p['dosage'] ? ' (' . e($p['dosage']) . ')' : '' ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?></div>
        <div class="field"><label for="batch_number">Batch number</label>
            <input type="text" id="batch_number" name="batch_number" value="<?= e($d['batch_number'] ?? '') ?>" placeholder="e.g. D-2601"></div>
        <div class="two-cols">
            <div class="field"><label for="manufacture_date">Manufacture date</label><input type="date" id="manufacture_date" name="manufacture_date" value="<?= e($d['manufacture_date'] ?? '') ?>"></div>
            <div class="field"><label for="expiry_date">Expiry date</label><input type="date" id="expiry_date" name="expiry_date" value="<?= e($d['expiry_date'] ?? '') ?>"></div>
        </div>
