<?php
declare(strict_types=1);
require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../config.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$project = $id ? getProjectById($id) : false;
if (!$project) {
    header('Location: projects.php');
    exit;
}

$pageTitle   = 'Edit Project';
$unreadCount = getUnreadCount();
$categories  = getCategories();
$gallery     = getProjectImages($id);
$errors      = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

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

    // Handle new main image
    $imagePath = $project['image']; // keep existing by default
    if (!empty($_FILES['image']['name'])) {
        try {
            $newPath = handleImageUpload($_FILES['image']);
            // Delete old image
            if ($project['image']) {
                $old = __DIR__ . '/../' . $project['image'];
                if (file_exists($old) && is_file($old)) {
                    if (!unlink($old)) error_log("Failed to delete old image: {$old}");
                }
            }
            $imagePath = $newPath;
        } catch (RuntimeException $e) {
            $errors[] = 'Image upload failed: ' . $e->getMessage();
        }
    }

    // Delete gallery images checkbox
    if (!empty($_POST['delete_gallery'])) {
        $db = getDB();
        $stDel = $db->prepare('DELETE FROM project_images WHERE id=? AND project_id=?');
        foreach ((array)$_POST['delete_gallery'] as $gid) {
            $gid = (int)$gid;
            $img = $db->prepare('SELECT image_path FROM project_images WHERE id=? AND project_id=?');
            $img->execute([$gid, $id]);
            $row = $img->fetch();
            if ($row) {
                $f = __DIR__ . '/../' . $row['image_path'];
                if (file_exists($f) && is_file($f)) {
                    if (!unlink($f)) error_log("Failed to delete gallery image: {$f}");
                }
                $stDel->execute([$gid, $id]);
            }
        }
    }

    if (!$errors) {
        updateProject($id, [
            'title'          => sanitize($title),
            'title_ar'       => sanitize(trim($_POST['title_ar']       ?? '')),
            'description'    => sanitize($description),
            'description_ar' => sanitize(trim($_POST['description_ar'] ?? '')),
            'image'          => $imagePath,
            'technologies'   => sanitize(trim($_POST['technologies']   ?? '')),
            'category'       => sanitize(trim($_POST['category']       ?? '')),
            'demo_link'      => $demoLink,
            'github_link'    => $githubLink,
            'sort_order'     => (int)($_POST['sort_order'] ?? $project['sort_order']),
            'project_year'   => $projectYear,
        ]);

        // New gallery uploads
        if (!empty($_FILES['gallery']['name'][0])) {
            $db = getDB();
            $stMax = $db->prepare('SELECT COALESCE(MAX(sort_order),0) FROM project_images WHERE project_id=?');
            $stMax->execute([$id]);
            $maxOrder = (int)$stMax->fetchColumn();
            $stGallery = $db->prepare('INSERT INTO project_images (project_id, image_path, sort_order) VALUES (?,?,?)');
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
                    $stGallery->execute([$id, $galleryPath, $maxOrder + $i + 1]);
                } catch (RuntimeException $e) {
                    error_log('Gallery upload error: ' . $e->getMessage());
                }
            }
        }

        // Re-fetch updated project
        $project = getProjectById($id);
        $gallery  = getProjectImages($id);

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

        header('Location: projects.php?flash=updated');
        exit;
    }
}

// Use POST data for old values on error, otherwise DB
$old = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $project;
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
          <div class="page-title">Edit: <?= htmlspecialchars($project['title']) ?></div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;">
          <a href="../project-pdf.php?id=<?= $id ?>" target="_blank" class="btn btn-ghost btn-sm">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
              <polyline points="14 2 14 8 20 8"/>
            </svg>
            PDF Brief
          </a>
          <a href="projects.php" class="btn btn-ghost btn-sm">← Back</a>
        </div>
      </div>

      <form method="POST" action="edit-project.php?id=<?= $id ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <div style="display:grid;grid-template-columns:1fr 320px;gap:24px;align-items:start;">

          <!-- Left -->
          <div style="display:flex;flex-direction:column;gap:20px;">

            <div class="card">
              <div class="card-header"><span class="card-title">Project Details</span></div>
              <div class="card-body">
                <div class="form-grid">
                  <div class="form-group">
                    <label>Title (English) *</label>
                    <input type="text" name="title" value="<?= htmlspecialchars($old['title'] ?? '') ?>" required>
                  </div>
                  <div class="form-group">
                    <label>Title (Arabic)</label>
                    <input type="text" name="title_ar" value="<?= htmlspecialchars($old['title_ar'] ?? '') ?>" dir="auto">
                  </div>
                  <div class="form-group full">
                    <label>Description (English) *</label>
                    <textarea name="description" required rows="5"><?= htmlspecialchars($old['description'] ?? '') ?></textarea>
                  </div>
                  <div class="form-group full">
                    <label>Description (Arabic)</label>
                    <textarea name="description_ar" rows="5" dir="auto"><?= htmlspecialchars($old['description_ar'] ?? '') ?></textarea>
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
                    <input type="text" name="technologies" value="<?= htmlspecialchars($old['technologies'] ?? '') ?>" placeholder="React, Node.js, Docker">
                  </div>
                  <input type="hidden" name="category" id="categoryValue" value="<?= htmlspecialchars($project['category'] ?? '') ?>">
                  <div class="form-group">
                    <label>Demo Link</label>
                    <input type="url" name="demo_link" value="<?= htmlspecialchars($old['demo_link'] ?? '') ?>">
                  </div>
                  <div class="form-group">
                    <label>GitHub Link</label>
                    <input type="url" name="github_link" value="<?= htmlspecialchars($old['github_link'] ?? '') ?>">
                  </div>
                </div>
              </div>
            </div>

            <!-- Gallery -->
            <div class="card">
              <div class="card-header"><span class="card-title">Gallery</span></div>
              <div class="card-body">
                <?php if ($gallery): ?>
                <p style="font-size:.78rem;color:var(--admin-muted);margin-bottom:12px;">Check to delete:</p>
                <div class="gallery-previews" style="margin-bottom:16px;">
                  <?php foreach ($gallery as $img): ?>
                  <div class="gallery-preview-item">
                    <img src="../<?= htmlspecialchars($img['image_path']) ?>" alt="">
                    <button type="button" onclick="this.parentElement.classList.toggle('marked');toggleDeleteGallery(<?= $img['id'] ?>, this)" title="Mark for deletion" style="background:var(--admin-muted);">×</button>
                    <input type="checkbox" name="delete_gallery[]" value="<?= $img['id'] ?>" style="display:none;" id="del_<?= $img['id'] ?>">
                  </div>
                  <?php endforeach; ?>
                </div>
                <?php endif; ?>
                <div class="form-group">
                  <label>Add New Gallery Images</label>
                  <input type="file" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp" id="galleryInput">
                </div>
                <div class="gallery-previews" id="galleryPreviews"></div>
              </div>
            </div>

          </div>

          <!-- Right sidebar -->
          <div style="display:flex;flex-direction:column;gap:20px;">

            <div class="card">
              <div class="card-header"><span class="card-title">Main Image</span></div>
              <div class="card-body">
                <?php if ($project['image']): ?>
                <img src="../<?= htmlspecialchars($project['image']) ?>" alt="" class="image-preview" style="display:block;">
                <p style="font-size:.72rem;color:var(--admin-muted);margin-top:6px;margin-bottom:10px;">Upload a new image to replace the current one.</p>
                <?php else: ?>
                <div class="image-preview-placeholder" id="mainImagePlaceholder">No image</div>
                <img id="mainImagePreview" class="image-preview" src="" alt="" style="display:none;">
                <?php endif; ?>
                <div class="form-group" style="margin-top:10px;">
                  <label>New Cover Image</label>
                  <input type="file" name="image" accept="image/jpeg,image/png,image/webp" id="mainImageInput">
                </div>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><span class="card-title">Settings</span></div>
              <div class="card-body" style="display:flex;flex-direction:column;gap:16px;">
                <div class="form-group">
                  <label>Project Year</label>
                  <input type="number" name="project_year"
                         value="<?= htmlspecialchars((string)($old['project_year'] ?? date('Y'))) ?>"
                         min="2000" max="<?= date('Y') + 1 ?>">
                </div>
                <div class="form-group">
                  <label>Display Order</label>
                  <input type="number" name="sort_order"
                         value="<?= htmlspecialchars((string)($old['sort_order'] ?? 0)) ?>" min="0">
                </div>
                <div class="form-group">
                  <label>Status</label>
                  <select name="status">
                    <option value="completed"   <?= ($project['status'] ?? 'completed') === 'completed'   ? 'selected' : '' ?>>✅ Completed</option>
                    <option value="in_progress" <?= ($project['status'] ?? '') === 'in_progress' ? 'selected' : '' ?>>🔄 In Progress</option>
                    <option value="paused"      <?= ($project['status'] ?? '') === 'paused'      ? 'selected' : '' ?>>⏸ Paused</option>
                  </select>
                </div>
                <div class="form-group" style="flex-direction:row;align-items:center;gap:10px;">
                  <input type="checkbox" name="is_visible" id="is_visible" value="1"
                         <?= !isset($project['is_visible']) || $project['is_visible'] ? 'checked' : '' ?>>
                  <label for="is_visible" style="text-transform:none;font-size:.88rem;cursor:pointer;">
                    Visible on portfolio
                  </label>
                </div>
                <?php if (!empty($project['views'])): ?>
                <div style="font-size:.78rem;color:var(--admin-muted);padding:8px 0;border-top:1px solid var(--admin-border);">
                  👁 <?= (int)$project['views'] ?> page views
                </div>
                <?php endif; ?>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><span class="card-title">Client Info</span></div>
              <div class="card-body" style="display:flex;flex-direction:column;gap:14px;">
                <div class="form-group">
                  <label>Client Name</label>
                  <input type="text" name="client_name"
                         value="<?= htmlspecialchars($project['client_name'] ?? '') ?>"
                         placeholder="Acme Corp">
                </div>
                <div class="form-group">
                  <label>Client Email</label>
                  <input type="email" name="client_email"
                         value="<?= htmlspecialchars($project['client_email'] ?? '') ?>"
                         placeholder="client@example.com">
                </div>
                <div class="form-group">
                  <label>Client Phone</label>
                  <input type="tel" name="client_phone"
                         value="<?= htmlspecialchars($project['client_phone'] ?? '') ?>"
                         placeholder="+213 555 000 000">
                </div>
                <div class="form-group">
                  <label>Contract / Delivery Date</label>
                  <input type="date" name="contract_date"
                         value="<?= htmlspecialchars($project['contract_date'] ?? '') ?>">
                  <small style="color:var(--admin-muted);font-size:.72rem;">Used for warranty countdown</small>
                </div>
                <?php if (!empty($project['client_email'])): ?>
                <a href="mailto:<?= htmlspecialchars($project['client_email']) ?>"
                   class="btn btn-ghost btn-sm" style="justify-content:center;">
                  ✉ Email Client
                </a>
                <?php endif; ?>
                <?php if (!empty($project['client_phone'])): ?>
                <a href="tel:<?= htmlspecialchars($project['client_phone']) ?>"
                   class="btn btn-ghost btn-sm" style="justify-content:center;">
                  📞 Call Client
                </a>
                <?php endif; ?>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><span class="card-title">Internal Notes</span></div>
              <div class="card-body">
                <div class="form-group">
                  <textarea name="internal_notes" rows="4"
                            placeholder="Private notes — not visible to visitors…"><?= htmlspecialchars($project['internal_notes'] ?? '') ?></textarea>
                </div>
              </div>
            </div>

            <div class="card">
              <div class="card-header"><span class="card-title">Category</span></div>
              <div class="card-body">
                <div class="category-chips" id="categoryChips">
                  <?php
                  $currentCategory = $project['category'] ?? '';
                  foreach ($categories as $cat):
                    $selected = ($cat['name'] === $currentCategory) ? ' selected' : '';
                  ?>
                  <button type="button" class="category-chip<?= $selected ?>"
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
              Update Project
            </button>

          </div>
        </div>
      </form>
    </div>
  </main>
</div>

<script>
// Main image preview
const mainInput = document.getElementById('mainImageInput');
if (mainInput) {
  mainInput.addEventListener('change', function() {
    const file = this.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = e => {
      const prev = document.getElementById('mainImagePreview');
      const placeholder = document.getElementById('mainImagePlaceholder');
      if (prev) { prev.src = e.target.result; prev.style.display = 'block'; }
      if (placeholder) placeholder.style.display = 'none';
    };
    reader.readAsDataURL(file);
  });
}

// Gallery previews for new uploads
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

// Toggle gallery delete checkboxes
function toggleDeleteGallery(id, btn) {
  const cb = document.getElementById('del_' + id);
  if (cb) {
    cb.checked = !cb.checked;
    btn.style.background = cb.checked ? 'var(--admin-danger)' : 'var(--admin-muted)';
  }
}

// Category chips — single selection
document.querySelectorAll('.category-chip').forEach(chip => {
  chip.addEventListener('click', () => {
    document.querySelectorAll('.category-chip').forEach(c => c.classList.remove('selected'));
    chip.classList.add('selected');
    const catInput = document.getElementById('categoryValue');
    if (catInput) catInput.value = chip.dataset.value;
  });
});
// Pre-select current category
const existingCat = document.getElementById('categoryValue')?.value;
if (existingCat) {
  document.querySelectorAll('.category-chip').forEach(c => {
    if (c.dataset.value === existingCat) c.classList.add('selected');
  });
}
</script>
</body>
</html>
