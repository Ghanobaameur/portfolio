<?php
declare(strict_types=1);
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../config.php';

$pageTitle   = 'Add Project';
$unreadCount = getUnreadCount();
$categories  = getCategories();
$errors      = [];
$old         = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $old = $_POST;

    // Validate
    $title = trim($_POST['title'] ?? '');
    if ($title === '') $errors[] = 'Project title (EN) is required.';

    $description = trim($_POST['description'] ?? '');
    if ($description === '') $errors[] = 'Description (EN) is required.';

    $demoLink   = sanitize_url(trim($_POST['demo_link']   ?? ''));
    $githubLink = sanitize_url(trim($_POST['github_link'] ?? ''));
    if (trim($_POST['demo_link'] ?? '') !== '' && $demoLink === '')   $errors[] = 'Demo link must be a valid http/https URL.';
    if (trim($_POST['github_link'] ?? '') !== '' && $githubLink === '') $errors[] = 'GitHub link must be a valid http/https URL.';

    $projectYear = (int)($_POST['project_year'] ?? date('Y'));
    if ($projectYear < 2000 || $projectYear > (int)date('Y') + 1) {
        $errors[] = 'Invalid project year.';
    }

    // Main image
    $imagePath = '';
    if (!empty($_FILES['image']['name'])) {
        try {
            $imagePath = handleImageUpload($_FILES['image']);
        } catch (RuntimeException $e) {
            $errors[] = 'Image upload failed: ' . $e->getMessage();
        }
    }

    if (!$errors) {
        $id = createProject([
            'title'          => sanitize($title),
            'title_ar'       => sanitize(trim($_POST['title_ar']       ?? '')),
            'description'    => sanitize($description),
            'description_ar' => sanitize(trim($_POST['description_ar'] ?? '')),
            'image'          => $imagePath,
            'technologies'   => sanitize(trim($_POST['technologies']   ?? '')),
            'category'       => sanitize(trim($_POST['category']       ?? '')),
            'demo_link'      => $demoLink,
            'github_link'    => $githubLink,
            'sort_order'     => (int)($_POST['sort_order'] ?? 0),
            'project_year'   => $projectYear,
        ]);

        // Gallery images
        if (!empty($_FILES['gallery']['name'][0])) {
            $db = getDB();
            $stGallery = $db->prepare(
                'INSERT INTO project_images (project_id, image_path, sort_order) VALUES (?,?,?)'
            );
            foreach ($_FILES['gallery']['tmp_name'] as $i => $tmp) {
                if ($_FILES['gallery']['error'][$i] !== UPLOAD_ERR_OK) continue;
                $single = [
                    'error'    => $_FILES['gallery']['error'][$i],
                    'tmp_name' => $_FILES['gallery']['tmp_name'][$i],
                    'size'     => $_FILES['gallery']['size'][$i],
                    'name'     => $_FILES['gallery']['name'][$i],
                ];
                try {
                    $galleryPath = handleImageUpload($single);
                    $stGallery->execute([$id, $galleryPath, $i]);
                } catch (RuntimeException $e) {
                    // skip failed gallery images silently
                    error_log('Gallery upload error: ' . $e->getMessage());
                }
            }
        }

        // Save extended fields
        updateProjectExtended($id, [
            'client_name'    => sanitize(trim($_POST['client_name']    ?? '')),
            'client_email'   => sanitize(trim($_POST['client_email']   ?? '')),
            'client_phone'   => sanitize(trim($_POST['client_phone']   ?? '')),
            'contract_date'  => trim($_POST['contract_date'] ?? ''),
            'status'         => trim($_POST['status'] ?? 'completed'),
            'is_visible'     => isset($_POST['is_visible']) ? 1 : 0,
            'internal_notes' => sanitize(trim($_POST['internal_notes'] ?? '')),
        ]);

        header('Location: projects.php?flash=added');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title><?= htmlspecialchars($pageTitle) ?> — Admin</title>
  <?php include __DIR__ . '/admin_styles.php'; ?>
</head>
<body>
<div class="admin-wrapper">
  <?php include __DIR__ . '/admin_sidebar.php'; ?>
  <main class="admin-main">
    <?php include __DIR__ . '/admin_header.php'; ?>
    <div class="admin-content">

      <?php if ($errors): ?>
      <div class="alert alert-error">
        <?= implode('<br>', array_map('htmlspecialchars', $errors)) ?>
      </div>
      <?php endif; ?>

      <div class="page-header">
        <div>
          <div class="page-title">Add Project</div>
        </div>
        <a href="projects.php" class="btn btn-ghost btn-sm">← Back</a>
      </div>

      <form method="POST" action="add-project.php" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div style="display:grid;grid-template-columns:1fr 320px;gap:24px;align-items:start;">

          <!-- Left: Main fields -->
          <div style="display:flex;flex-direction:column;gap:20px;">

            <div class="card">
              <div class="card-header"><span class="card-title">Project Details</span></div>
              <div class="card-body">
                <div class="form-grid">
                  <div class="form-group">
                    <label>Title (English) *</label>
                    <input type="text" name="title" value="<?= htmlspecialchars($old['title'] ?? '') ?>" required placeholder="My Awesome Project">
                  </div>
                  <div class="form-group">
                    <label>Title (Arabic)</label>
                    <input type="text" name="title_ar" value="<?= htmlspecialchars($old['title_ar'] ?? '') ?>" placeholder="مشروعي الرائع" dir="auto">
                  </div>
                  <div class="form-group full">
                    <label>Description (English) *</label>
                    <textarea name="description" required rows="5" placeholder="Describe the project…"><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
                  </div>
                  <div class="form-group full">
                    <label>Description (Arabic)</label>
                    <textarea name="description_ar" rows="5" placeholder="وصف المشروع…" dir="auto"><?= htmlspecialchars($old['description_ar'] ?? '') ?></textarea>
                  </div>
                </div>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><span class="card-title">Tech & Links</span></div>
              <div class="card-body">
                <div class="form-grid">
                  <div class="form-group full">
                    <label>Tech Stack (comma-separated)</label>
                    <input type="text" name="technologies"
                           value="<?= htmlspecialchars($old['technologies'] ?? '') ?>"
                           placeholder="React, Node.js, Docker, PostgreSQL">
                    <small style="color:var(--admin-muted);font-size:.75rem;">These appear as tags on the project card.</small>
                  </div>
                  <input type="hidden" name="category" id="categoryValue" value="<?= htmlspecialchars($old['category'] ?? '') ?>">
                  <div class="form-group">
                    <label>Demo Link</label>
                    <input type="url" name="demo_link" value="<?= htmlspecialchars($old['demo_link'] ?? '') ?>" placeholder="https://example.com">
                  </div>
                  <div class="form-group">
                    <label>GitHub Link</label>
                    <input type="url" name="github_link" value="<?= htmlspecialchars($old['github_link'] ?? '') ?>" placeholder="https://github.com/user/repo">
                  </div>
                </div>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><span class="card-title">Gallery Images</span></div>
              <div class="card-body">
                <div class="form-group">
                  <label>Additional Images (JPG / PNG / WebP, max 5 MB each)</label>
                  <input type="file" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp" id="galleryInput">
                </div>
                <div class="gallery-previews" id="galleryPreviews"></div>
              </div>
            </div>

          </div>

          <!-- Right: Sidebar settings -->
          <div style="display:flex;flex-direction:column;gap:20px;">

            <div class="card">
              <div class="card-header"><span class="card-title">Main Image</span></div>
              <div class="card-body">
                <div class="form-group">
                  <label>Cover Image (JPG / PNG / WebP, max 5 MB)</label>
                  <input type="file" name="image" accept="image/jpeg,image/png,image/webp" id="mainImageInput">
                </div>
                <div id="mainImagePreviewWrap">
                  <div class="image-preview-placeholder" id="mainImagePlaceholder">No image selected</div>
                  <img id="mainImagePreview" class="image-preview" src="" alt="" style="display:none;">
                </div>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><span class="card-title">Settings</span></div>
              <div class="card-body" style="display:flex;flex-direction:column;gap:16px;">
                <div class="form-group">
                  <label>Project Year</label>
                  <input type="number" name="project_year"
                         value="<?= htmlspecialchars($old['project_year'] ?? date('Y')) ?>"
                         min="2000" max="<?= date('Y') + 1 ?>"
                         placeholder="<?= date('Y') ?>">
                </div>
                <div class="form-group">
                  <label>Display Order (leave blank for auto)</label>
                  <input type="number" name="sort_order"
                         value="<?= htmlspecialchars($old['sort_order'] ?? '') ?>"
                         min="0" placeholder="Auto">
                </div>
                <div class="form-group">
                  <label>Status</label>
                  <select name="status">
                    <option value="completed"   <?= ($old['status'] ?? 'completed') === 'completed'   ? 'selected' : '' ?>>✅ Completed</option>
                    <option value="in_progress" <?= ($old['status'] ?? '') === 'in_progress' ? 'selected' : '' ?>>🔄 In Progress</option>
                    <option value="paused"      <?= ($old['status'] ?? '') === 'paused'      ? 'selected' : '' ?>>⏸ Paused</option>
                  </select>
                </div>
                <div class="form-group" style="flex-direction:row;align-items:center;gap:10px;">
                  <input type="checkbox" name="is_visible" id="is_visible" value="1"
                         <?= !isset($old['is_visible']) || $old['is_visible'] ? 'checked' : '' ?>>
                  <label for="is_visible" style="text-transform:none;font-size:.88rem;cursor:pointer;">
                    Visible on portfolio
                  </label>
                </div>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><span class="card-title">Client Info</span></div>
              <div class="card-body" style="display:flex;flex-direction:column;gap:14px;">
                <div class="form-group">
                  <label>Client Name</label>
                  <input type="text" name="client_name"
                         value="<?= htmlspecialchars($old['client_name'] ?? '') ?>"
                         placeholder="Acme Corp">
                </div>
                <div class="form-group">
                  <label>Client Email</label>
                  <input type="email" name="client_email"
                         value="<?= htmlspecialchars($old['client_email'] ?? '') ?>"
                         placeholder="client@example.com">
                </div>
                <div class="form-group">
                  <label>Client Phone</label>
                  <input type="tel" name="client_phone"
                         value="<?= htmlspecialchars($old['client_phone'] ?? '') ?>"
                         placeholder="+213 555 000 000">
                </div>
                <div class="form-group">
                  <label>Contract / Delivery Date</label>
                  <input type="date" name="contract_date"
                         value="<?= htmlspecialchars($old['contract_date'] ?? '') ?>">
                  <small style="color:var(--admin-muted);font-size:.72rem;">Used for warranty countdown</small>
                </div>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><span class="card-title">Internal Notes</span></div>
              <div class="card-body">
                <div class="form-group">
                  <textarea name="internal_notes" rows="4"
                            placeholder="Private notes — not visible to visitors…"><?= htmlspecialchars($old['internal_notes'] ?? '') ?></textarea>
                </div>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><span class="card-title">Category</span></div>
              <div class="card-body">
                <p style="font-size:.78rem;color:var(--admin-muted);margin-bottom:12px;">
                  Click to select (stored in Tech Stack for filtering).
                </p>
                <div class="category-chips" id="categoryChips">
                  <?php foreach ($categories as $cat): ?>
                  <button type="button" class="category-chip"
                          data-value="<?= htmlspecialchars($cat['name']) ?>">
                    <?= htmlspecialchars($cat['name']) ?>
                  </button>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16">
                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
                <polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
              </svg>
              Save Project
            </button>

          </div>
        </div>
      </form>
    </div>
  </main>
</div>

<script>
// Main image preview
document.getElementById('mainImageInput').addEventListener('change', function() {
  const file = this.files[0];
  if (!file) return;
  const reader = new FileReader();
  reader.onload = e => {
    document.getElementById('mainImagePreview').src = e.target.result;
    document.getElementById('mainImagePreview').style.display = 'block';
    document.getElementById('mainImagePlaceholder').style.display = 'none';
  };
  reader.readAsDataURL(file);
});

// Gallery previews
document.getElementById('galleryInput').addEventListener('change', function() {
  const container = document.getElementById('galleryPreviews');
  container.innerHTML = '';
  Array.from(this.files).forEach(file => {
    const reader = new FileReader();
    reader.onload = e => {
      const wrap = document.createElement('div');
      wrap.className = 'gallery-preview-item';
      wrap.innerHTML = `<img src="${e.target.result}" alt="">`;
      container.appendChild(wrap);
    };
    reader.readAsDataURL(file);
  });
});

// Category chips — single selection sets hidden category field
document.querySelectorAll('.category-chip').forEach(chip => {
  chip.addEventListener('click', () => {
    // Only one category active at a time
    document.querySelectorAll('.category-chip').forEach(c => c.classList.remove('selected'));
    chip.classList.add('selected');
    const catInput = document.getElementById('categoryValue');
    if (catInput) catInput.value = chip.dataset.value;
  });
});
// Pre-select chip if editing
const existingCat = document.getElementById('categoryValue')?.value;
if (existingCat) {
  document.querySelectorAll('.category-chip').forEach(c => {
    if (c.dataset.value === existingCat) c.classList.add('selected');
  });
}
</script>
</body>
</html>
