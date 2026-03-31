<?php // admin/partials/item-form.php — shared form fields for add/edit ?>
<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label fw-semibold">Item Name <span class="text-danger">*</span></label>
        <input type="text" name="name" class="form-control" placeholder="e.g. Margherita Pizza" required>
    </div>
    <div class="col-md-4">
        <label class="form-label fw-semibold">Price (<?= CURRENCY ?>) <span class="text-danger">*</span></label>
        <input type="number" name="price" class="form-control" placeholder="9.99" min="0" step="0.01" required>
    </div>
    <div class="col-12">
        <label class="form-label fw-semibold">Description</label>
        <textarea name="description" class="form-control" rows="2"
                  placeholder="Describe the dish…"></textarea>
    </div>
    <div class="col-md-8">
        <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
        <select name="category_id" class="form-select" required>
            <option value="">Select category…</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-4 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
            <input class="form-check-input" type="checkbox" name="is_available" id="isAvailCheck" checked>
            <label class="form-check-label fw-semibold" for="isAvailCheck">Available</label>
        </div>
    </div>
</div>
