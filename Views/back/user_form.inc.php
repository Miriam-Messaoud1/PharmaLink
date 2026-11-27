<?php /* shared form fields for add_user.php and edit_user.php : expects $d (values), $orgs, $passwordHint */ ?>
        <div class="two-cols">
            <div class="field"><label for="full_name">Full name</label><input type="text" id="full_name" name="full_name" value="<?= e($d['full_name'] ?? '') ?>"></div>
            <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($d['email'] ?? '') ?>"></div>
        </div>
        <div class="two-cols">
            <div class="field"><label for="phone">Phone</label><input type="text" id="phone" name="phone" value="<?= e($d['phone'] ?? '') ?>"></div>
            <div class="field"><label for="password">Password <?= e($passwordHint) ?></label><input type="password" id="password" name="password" autocomplete="new-password"></div>
        </div>
        <div class="two-cols">
            <div class="field"><label for="organization_id">Organization</label>
                <select id="organization_id" name="organization_id">
                    <option value="">- none -</option>
                    <?php foreach ($orgs as $o): ?>
                        <option value="<?= (int) $o['id'] ?>" <?= (($d['organization_id'] ?? '') == $o['id']) ? 'selected' : '' ?>><?= e($o['name']) ?> (<?= e($o['type']) ?>)</option>
                    <?php endforeach; ?>
                </select></div>
            <div class="field"><label for="role">Role</label>
                <select id="role" name="role">
                    <?php foreach (UserC::ROLES as $r): ?><option value="<?= $r ?>" <?= (($d['role'] ?? 'staff') === $r) ? 'selected' : '' ?>><?= ucfirst($r) ?></option><?php endforeach; ?>
                </select></div>
        </div>
        <div class="two-cols">
            <div class="field"><label for="membership_status">Membership status</label>
                <select id="membership_status" name="membership_status">
                    <?php foreach (['pending', 'active', 'suspended'] as $s): ?><option value="<?= $s ?>" <?= (($d['membership_status'] ?? 'active') === $s) ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
                </select></div>
            <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="is_active" value="1" <?= !empty($d['is_active']) ? 'checked' : '' ?>> Account active</label></div>
        </div>
