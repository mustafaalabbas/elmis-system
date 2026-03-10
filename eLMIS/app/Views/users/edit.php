<?php require __DIR__ . '/../layouts/app_header.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= Security::e(Lang::get('users_edit.title')) ?></h1>
        <p class="page-subtitle"><?= Security::e(Lang::get('users_edit.subtitle')) ?></p>
    </div>
</div>

<div class="content-card mb-4">
    <div class="user-edit-grid">
        <div>
            <label class="form-label"><?= Security::e(Lang::get('users_edit.username')) ?></label>
            <div class="form-control readonly-box"><?= Security::e($editUser['username']) ?></div>
        </div>

        <div>
            <label class="form-label"><?= Security::e(Lang::get('users_edit.full_name')) ?></label>
            <div class="form-control readonly-box"><?= Security::e($editUser['full_name']) ?></div>
        </div>

        <div>
            <label class="form-label"><?= Security::e(Lang::get('users_edit.email')) ?></label>
            <div class="form-control readonly-box"><?= Security::e($editUser['email']) ?></div>
        </div>
    </div>
</div>

<div class="content-card">
    <form method="POST" action="/eLMIS/public/index.php?route=users-save">
        <?= Security::csrfField(); ?>

        <input type="hidden" name="user_id" value="<?= (int)$editUser['user_id'] ?>">
        <input type="hidden" name="ou_id" id="ou_id" value="<?= Security::e($editUser['ou_id']) ?>">
        <input type="hidden" name="state_ouid" id="state_ouid" value="<?= Security::e($editUser['state_ouid']) ?>">
        <input type="hidden" name="state_code" id="state_code" value="<?= Security::e($editUser['state_code']) ?>">
        <input type="hidden" name="localitycode" id="localitycode" value="<?= Security::e($editUser['localitycode']) ?>">
        <input type="hidden" name="localityname" id="localityname" value="<?= Security::e($editUser['localityname']) ?>">
        <input type="hidden" name="hfcode" id="hfcode" value="<?= Security::e($editUser['hfcode']) ?>">
        <input type="hidden" name="hfname" id="hfname" value="<?= Security::e($editUser['hfname']) ?>">

        <div class="user-edit-grid">
            <div>
                <label class="form-label"><?= Security::e(Lang::get('data_entry.state')) ?></label>
                <select id="state_selector" class="form-control">
                    <option value=""><?= Security::e(Lang::get('users_create.select_state')) ?></option>
                    <?php foreach ($states as $state): ?>
                        <option
                            value="<?= Security::e($state['state_ouid']) ?>"
                            data-state_ouid="<?= Security::e($state['state_ouid']) ?>"
                            data-state_code="<?= Security::e($state['state_code']) ?>"
                            <?= (int)$editUser['state_ouid'] === (int)$state['state_ouid'] ? 'selected' : '' ?>
                        >
                            <?= Security::e($state['state_code']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('data_entry.locality')) ?></label>
                <select id="locality_selector" class="form-control">
                    <option value=""><?= Security::e(Lang::get('users_create.select_locality')) ?></option>
                    <?php foreach ($localities as $loc): ?>
                        <option
                            value="<?= Security::e($loc['localitycode']) ?>"
                            data-localitycode="<?= Security::e($loc['localitycode']) ?>"
                            data-localityname="<?= Security::e($loc['localityname']) ?>"
                            <?= ($editUser['localitycode'] ?? '') === $loc['localitycode'] ? 'selected' : '' ?>
                        >
                            <?= Security::e($loc['localityname']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('users_edit.facility_name')) ?></label>
                <select id="facility_selector" class="form-control">
                    <option value=""><?= Security::e(Lang::get('users_create.select_facility')) ?></option>
                    <?php foreach ($facilities as $f): ?>
                        <option
                            value="<?= Security::e($f['hfcode']) ?>"
                            data-ou_id="<?= Security::e($f['ou_id']) ?>"
                            data-state_ouid="<?= Security::e($f['state_ouid']) ?>"
                            data-state_code="<?= Security::e($f['state_code']) ?>"
                            data-localitycode="<?= Security::e($f['localitycode']) ?>"
                            data-localityname="<?= Security::e($f['localityname']) ?>"
                            data-hfcode="<?= Security::e($f['hfcode']) ?>"
                            data-hfname="<?= Security::e($f['hfname']) ?>"
                            <?= ($editUser['hfcode'] ?? '') === $f['hfcode'] ? 'selected' : '' ?>
                        >
                            <?= Security::e($f['hfname']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('users_edit.selected_state')) ?></label>
                <div class="form-control readonly-box" id="display_state_code"><?= Security::e($editUser['state_code']) ?></div>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('users_edit.selected_locality')) ?></label>
                <div class="form-control readonly-box" id="display_localityname"><?= Security::e($editUser['localityname']) ?></div>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('data_entry.hf_code')) ?></label>
                <div class="form-control readonly-box" id="display_hfcode"><?= Security::e($editUser['hfcode']) ?></div>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('users.facility')) ?></label>
                <div class="form-control readonly-box" id="display_hfname"><?= Security::e($editUser['hfname']) ?></div>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('users_create.role')) ?></label>
                <select name="role_name" class="form-control">
                    <option value="user" <?= ($editUser['role_name'] ?? '') === 'user' ? 'selected' : '' ?>><?= Security::e(Lang::get('role.user')) ?></option>
                    <option value="reviewer" <?= ($editUser['role_name'] ?? '') === 'reviewer' ? 'selected' : '' ?>><?= Security::e(Lang::get('role.reviewer')) ?></option>
                    <option value="admin" <?= ($editUser['role_name'] ?? '') === 'admin' ? 'selected' : '' ?>><?= Security::e(Lang::get('role.admin')) ?></option>
                </select>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('users_edit.reset_password')) ?></label>
                <input type="password" name="reset_password" class="form-control" placeholder="<?= Security::e(Lang::get('users_edit.reset_password')) ?>">
                <div class="text-muted" style="margin-top:8px; font-size:13px;"><?= Security::e(Lang::get('users_edit.reset_password_help')) ?></div>
            </div>

            <div class="checkbox-wrap">
                <label class="checkbox-line">
                    <input type="checkbox" name="is_active" <?= (int)$editUser['is_active'] === 1 ? 'checked' : '' ?>>
                    <span><?= Security::e(Lang::get('users.active')) ?></span>
                </label>

                <div style="margin-top:14px;">
                    <span class="badge <?= (int)$editUser['must_change_password'] === 1 ? 'text-bg-warning' : 'text-bg-secondary' ?>">
                        <?= (int)$editUser['must_change_password'] === 1 ? Security::e(Lang::get('users_edit.must_change_password')) : Security::e(Lang::get('users_edit.normal_password')) ?>
                    </span>
                </div>
            </div>
        </div>

        <div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:24px;">
            <button type="submit" class="btn btn-success"><?= Security::e(Lang::get('users_edit.save_changes')) ?></button>
            <a href="/eLMIS/public/index.php?route=users" class="btn btn-outline-secondary"><?= Security::e(Lang::get('users_edit.back')) ?></a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const stateSelector = document.getElementById('state_selector');
    const localitySelector = document.getElementById('locality_selector');
    const facilitySelector = document.getElementById('facility_selector');

    function updateStateFields() {
        const option = stateSelector.options[stateSelector.selectedIndex];
        if (!option || !option.value) return;
        document.getElementById('state_ouid').value = option.dataset.state_ouid || '';
        document.getElementById('state_code').value = option.dataset.state_code || '';
        document.getElementById('display_state_code').textContent = option.dataset.state_code || '';
    }

    function updateLocalityFields() {
        const option = localitySelector.options[localitySelector.selectedIndex];
        if (!option || !option.value) return;
        document.getElementById('localitycode').value = option.dataset.localitycode || '';
        document.getElementById('localityname').value = option.dataset.localityname || '';
        document.getElementById('display_localityname').textContent = option.dataset.localityname || '';
    }

    function updateFacilityFields() {
        const option = facilitySelector.options[facilitySelector.selectedIndex];
        if (!option || !option.value) return;
        document.getElementById('ou_id').value = option.dataset.ou_id || '';
        document.getElementById('state_ouid').value = option.dataset.state_ouid || '';
        document.getElementById('state_code').value = option.dataset.state_code || '';
        document.getElementById('localitycode').value = option.dataset.localitycode || '';
        document.getElementById('localityname').value = option.dataset.localityname || '';
        document.getElementById('hfcode').value = option.dataset.hfcode || '';
        document.getElementById('hfname').value = option.dataset.hfname || '';
        document.getElementById('display_state_code').textContent = option.dataset.state_code || '';
        document.getElementById('display_localityname').textContent = option.dataset.localityname || '';
        document.getElementById('display_hfcode').textContent = option.dataset.hfcode || '';
        document.getElementById('display_hfname').textContent = option.dataset.hfname || '';
    }

    stateSelector.addEventListener('change', function () {
        const stateId = this.value;
        if (!stateId) {
            window.location = '/eLMIS/public/index.php?route=users-edit&id=<?= (int)$editUser["user_id"] ?>';
            return;
        }
        window.location = '/eLMIS/public/index.php?route=users-edit&id=<?= (int)$editUser["user_id"] ?>&state_ouid=' + encodeURIComponent(stateId);
    });

    localitySelector.addEventListener('change', function () {
        const stateId = stateSelector.value;
        const localityCode = this.value;
        if (!stateId || !localityCode) return;
        window.location = '/eLMIS/public/index.php?route=users-edit&id=<?= (int)$editUser["user_id"] ?>&state_ouid=' + encodeURIComponent(stateId) + '&localitycode=' + encodeURIComponent(localityCode);
    });

    facilitySelector.addEventListener('change', updateFacilityFields);

    updateStateFields();
    updateLocalityFields();
    updateFacilityFields();
});
</script>

<?php require __DIR__ . '/../layouts/app_footer.php'; ?>