<?php /* shared fields for add_organization.php and edit_organization.php : expects $d */ ?>
        <div class="two-cols">
            <div class="field"><label for="org_name">Organization name</label><input type="text" id="org_name" name="org_name" value="<?= e($d['org_name'] ?? '') ?>"></div>
            <div class="field"><label for="org_type">Type</label>
                <select id="org_type" name="org_type">
                    <?php foreach (['pharmacy' => 'Local pharmacy', 'supplier' => 'Supplier'] as $v => $l): ?>
                        <option value="<?= $v ?>" <?= (($d['org_type'] ?? 'pharmacy') === $v) ? 'selected' : '' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select></div>
        </div>
        <div class="two-cols">
            <div class="field"><label for="licence_number">Licence number</label><input type="text" id="licence_number" name="licence_number" value="<?= e($d['licence_number'] ?? '') ?>"></div>
            <div class="field"><label for="city">City</label><input type="text" id="city" name="city" value="<?= e($d['city'] ?? '') ?>"></div>
        </div>
        <div class="field" style="max-width:300px"><label for="status">Status</label>
            <select id="status" name="status">
                <?php foreach (['pending', 'approved', 'suspended'] as $st): ?>
                    <option value="<?= $st ?>" <?= (($d['status'] ?? 'approved') === $st) ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
            </select></div>
