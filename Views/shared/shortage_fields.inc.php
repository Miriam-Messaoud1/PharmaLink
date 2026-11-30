<?php
/* shared by back/ and front/ add_shortage + edit_shortage. expects: $d, $isEdit, $products (add) or $productLabel (edit),
   optional $orgs (back office add: choose the organization) */
?>
<?php if (!empty($orgs)): ?>
        <div class="field"><label for="organization_id">Organization</label>
            <select id="organization_id" name="organization_id">
                <option value="">- choose an organization -</option>
                <?php foreach ($orgs as $o): ?><option value="<?= (int) $o['id'] ?>" <?= (($d['organization_id'] ?? '') == $o['id']) ? 'selected' : '' ?>><?= e($o['name']) ?></option><?php endforeach; ?>
            </select></div>
<?php endif; ?>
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
        <div class="field"><label for="quantity_needed">Quantity needed <span class="muted">(optional)</span></label>
            <input type="number" id="quantity_needed" name="quantity_needed" min="1" max="1000000" step="1" value="<?= e($d['quantity_needed'] ?? '') ?>" placeholder="e.g. 200"></div>
        <div class="field"><label for="note">Note <span class="muted">(optional, 500 characters max)</span></label>
            <textarea id="note" name="note" rows="3" maxlength="500"><?= e($d['note'] ?? '') ?></textarea></div>
