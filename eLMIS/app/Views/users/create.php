<?php require __DIR__ . '/../layouts/app_header.php'; ?>

<div class="page-header">
    <div>
        <h1 class="page-title"><?= Security::e(Lang::get('users_create.title')) ?></h1>
        <p class="page-subtitle"><?= Security::e(Lang::get('users_create.subtitle')) ?></p>
    </div>
</div>

<div class="content-card">
    <form method="POST" action="/eLMIS/public/index.php?route=users-store">
        <?= Security::csrfField(); ?>

        <input type="hidden" name="ou_id" id="ou_id" value="">
        <input type="hidden" name="state_ouid" id="state_ouid" value="<?= (int)($selectedStateOuid ?? 0) ?>">
        <input type="hidden" name="state_code" id="state_code" value="">
        <input type="hidden" name="localitycode" id="localitycode" value="<?= Security::e((string)($selectedLocalitycode ?? '')) ?>">
        <input type="hidden" name="localityname" id="localityname" value="">
        <input type="hidden" name="hfcode" id="hfcode" value="">
        <input type="hidden" name="hfname" id="hfname" value="">

        <div class="user-edit-grid">
            <div>
                <label class="form-label"><?= Security::e(Lang::get('users_create.username')) ?></label>
                <input type="text" name="username" class="form-control" required>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('users_create.full_name')) ?></label>
                <input type="text" name="full_name" class="form-control" required>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('users_create.email')) ?></label>
                <input type="email" name="email" class="form-control">
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('users_create.password')) ?></label>
                <input type="password" name="password" class="form-control" required>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('users_create.role')) ?></label>
                <select name="role_name" class="form-control">
                    <option value="user"><?= Security::e(Lang::get('role.user')) ?></option>
                    <option value="reviewer"><?= Security::e(Lang::get('role.reviewer')) ?></option>
                    <option value="admin"><?= Security::e(Lang::get('role.admin')) ?></option>
                </select>
            </div>

            <div class="checkbox-wrap">
                <label class="checkbox-line">
                    <input type="checkbox" name="is_active" checked>
                    <span><?= Security::e(Lang::get('users_create.active')) ?></span>
                </label>

                <div style="margin-top:14px;">
                    <span class="badge text-bg-warning"><?= Security::e(Lang::get('users_create.must_change')) ?></span>
                </div>
            </div>
        </div>

        <div style="height:18px;"></div>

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
                            <?= ((int)($selectedStateOuid ?? 0) === (int)$state['state_ouid']) ? 'selected' : '' ?>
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
                            <?= ((string)($selectedLocalitycode ?? '') === (string)$loc['localitycode']) ? 'selected' : '' ?>
                        >
                            <?= Security::e($loc['localityname']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('users.facility')) ?></label>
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
                        >
                            <?= Security::e($f['hfname']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('users_create.selected_state')) ?></label>
                <div class="form-control readonly-box" id="display_state_code"></div>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('users_create.selected_locality')) ?></label>
                <div class="form-control readonly-box" id="display_localityname"></div>
            </div>

            <div>
                <label class="form-label"><?= Security::e(Lang::get('data_entry.hf_code')) ?></label>
                <div class="form-control readonly-box" id="display_hfcode"></div>
            </div>
        </div>

        <div style="display:flex; gap:12px; flex-wrap:wrap; margin-top:24px;">
            <button type="submit" class="btn btn-success"><?= Security::e(Lang::get('users_create.create')) ?></button>
            <a href="/eLMIS/public/index.php?route=users" class="btn btn-outline-secondary"><?= Security::e(Lang::get('users_create.back')) ?></a>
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
    }

    stateSelector.addEventListener('change', function () {
        const stateId = this.value;
        if (!stateId) {
            window.location = '/eLMIS/public/index.php?route=users-create';
            return;
        }
        window.location = '/eLMIS/public/index.php?route=users-create&state_ouid=' + encodeURIComponent(stateId);
    });

    localitySelector.addEventListener('change', function () {
        const stateId = stateSelector.value;
        const localityCode = this.value;
        if (!stateId || !localityCode) return;
        window.location = '/eLMIS/public/index.php?route=users-create&state_ouid=' + encodeURIComponent(stateId) + '&localitycode=' + encodeURIComponent(localityCode);
    });

    facilitySelector.addEventListener('change', updateFacilityFields);

    updateStateFields();
    updateLocalityFields();
    updateFacilityFields();
});
</script>

<?php require __DIR__ . '/../layouts/app_footer.php'; ?>