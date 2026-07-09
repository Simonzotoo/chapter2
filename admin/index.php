<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

function read_products(): array {
    if (!file_exists(DATA_FILE)) return [];
    $fp = fopen(DATA_FILE, 'r');
    flock($fp, LOCK_SH);
    $content = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    $data = json_decode($content, true);
    return is_array($data) ? $data : [];
}

function write_products(array $products): void {
    $fp = fopen(DATA_FILE, 'c+');
    flock($fp, LOCK_EX);
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, json_encode(array_values($products), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
}

function slugify(string $s): string {
    $s = strtolower($s);
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    $s = trim($s, '-');
    return $s !== '' ? $s : 'product';
}

function unique_id(string $base, array $products): string {
    $existing = array_column($products, 'id');
    if (!in_array($base, $existing, true)) return $base;
    $i = 2;
    while (in_array($base . '-' . $i, $existing, true)) $i++;
    return $base . '-' . $i;
}

function handle_upload(array $file): array {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'Upload failed. Please try again.'];
    }
    if ($file['size'] > MAX_IMAGE_BYTES) {
        return ['ok' => false, 'error' => 'Image is too large (max 5MB).'];
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_IMAGE_EXT, true)) {
        return ['ok' => false, 'error' => 'Unsupported file type — use JPG, PNG, or WEBP.'];
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, ALLOWED_IMAGE_MIME, true)) {
        return ['ok' => false, 'error' => 'That file does not look like a valid image.'];
    }
    $filename = bin2hex(random_bytes(8)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    $dest = UPLOADS_DIR . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => false, 'error' => 'Could not save the uploaded image.'];
    }
    chmod($dest, 0660);
    return ['ok' => true, 'filename' => 'uploads/' . $filename];
}

$products = read_products();
$errors = [];
$editing = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $name = trim((string)($_POST['name'] ?? ''));
        $priceRaw = $_POST['price'] ?? '';
        $categories = array_values(array_intersect((array)($_POST['categories'] ?? []), array_keys(ALLOWED_CATEGORIES)));
        $desc = trim((string)($_POST['desc'] ?? ''));
        $featured = isset($_POST['featured']);
        $originalId = (string)($_POST['original_id'] ?? '');

        if ($name === '') $errors[] = 'Name is required.';
        if (!is_numeric($priceRaw) || (float)$priceRaw <= 0) $errors[] = 'Price must be a positive number.';
        if (empty($categories)) $errors[] = 'Pick at least one category.';

        $imgResult = null;
        $hasFile = isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE;
        if ($hasFile) {
            $imgResult = handle_upload($_FILES['image']);
            if (!$imgResult['ok']) $errors[] = $imgResult['error'];
        } elseif ($originalId === '') {
            $errors[] = 'A photo is required.';
        }

        if (empty($errors)) {
            if ($originalId !== '') {
                foreach ($products as &$p) {
                    if ($p['id'] === $originalId) {
                        $p['name'] = $name;
                        $p['price'] = (float)$priceRaw;
                        $p['categories'] = $categories;
                        $p['desc'] = $desc;
                        $p['featured'] = $featured;
                        if ($imgResult && $imgResult['ok']) {
                            if (strpos($p['img'], 'uploads/') === 0) {
                                @unlink(__DIR__ . '/../' . $p['img']);
                            }
                            $p['img'] = $imgResult['filename'];
                        }
                        break;
                    }
                }
                unset($p);
            } else {
                $id = unique_id(slugify($name), $products);
                $products[] = [
                    'id' => $id,
                    'name' => $name,
                    'price' => (float)$priceRaw,
                    'categories' => $categories,
                    'desc' => $desc,
                    'img' => $imgResult['filename'],
                    'featured' => $featured,
                ];
            }
            write_products($products);
            header('Location: index.php');
            exit;
        }

        $currentImg = '';
        if ($originalId !== '') {
            foreach ($products as $p) {
                if ($p['id'] === $originalId) { $currentImg = $p['img']; break; }
            }
        }
        $editing = [
            'id' => $originalId,
            'name' => $name,
            'price' => $priceRaw,
            'categories' => $categories,
            'desc' => $desc,
            'featured' => $featured,
            'img' => $currentImg,
        ];
    } elseif ($action === 'delete') {
        $id = (string)($_POST['id'] ?? '');
        $target = null;
        foreach ($products as $p) {
            if ($p['id'] === $id) { $target = $p; break; }
        }
        if ($target) {
            $products = array_values(array_filter($products, fn($p) => $p['id'] !== $id));
            write_products($products);
            if (strpos($target['img'], 'uploads/') === 0) {
                @unlink(__DIR__ . '/../' . $target['img']);
            }
        }
        header('Location: index.php');
        exit;
    }
} elseif (isset($_GET['edit'])) {
    $id = (string)$_GET['edit'];
    foreach ($products as $p) {
        if ($p['id'] === $id) { $editing = $p; break; }
    }
}

$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Products — Chapter 2 Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600&family=Jost:wght@300;400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../style.css">
<style>
body{background:var(--cream);padding:0 0 60px}
.abar{background:var(--espresso);color:#fff;padding:18px 6vw;display:flex;justify-content:space-between;align-items:center}
.abar h1{font-family:'Playfair Display',serif;font-size:20px;font-weight:500}
.abar a{color:var(--cream);text-decoration:none;font-size:13px;letter-spacing:1px;text-transform:uppercase;margin-left:20px}
.awrap{max-width:1000px;margin:36px auto;padding:0 6vw}
.acard{background:#fff;padding:28px;margin-bottom:32px;box-shadow:0 4px 20px rgba(0,0,0,.05)}
.acard h2{font-family:'Playfair Display',serif;font-size:20px;margin-bottom:20px}
table{width:100%;border-collapse:collapse;font-size:14px}
th,td{text-align:left;padding:10px;border-bottom:1px solid var(--cream2);vertical-align:middle}
th{text-transform:uppercase;font-size:12px;letter-spacing:1px;color:var(--espresso)}
td img{width:52px;height:52px;object-fit:cover}
.row-actions a,.row-actions button{font-size:13px;margin-right:10px;color:var(--terracotta);background:none;border:none;cursor:pointer;padding:0;text-decoration:underline;font-family:'Jost',sans-serif}
.field{margin-bottom:16px}
.field label{display:block;font-size:13px;letter-spacing:1px;text-transform:uppercase;margin-bottom:6px;color:var(--espresso)}
.field input[type=text],.field input[type=number],.field textarea{width:100%;padding:11px;border:1px solid var(--cream2);font-family:'Jost',sans-serif;font-size:15px}
.field textarea{min-height:90px;resize:vertical}
.checks label{display:inline-flex;align-items:center;gap:6px;margin-right:18px;font-weight:300;text-transform:none;letter-spacing:0}
.field-row{display:flex;gap:20px}
.field-row .field{flex:1}
.btn-dark{background:var(--espresso);color:#fff;border:none;padding:13px 26px;font-family:'Jost',sans-serif;letter-spacing:1px;text-transform:uppercase;font-size:13px;cursor:pointer}
.btn-line{background:none;border:1px solid var(--espresso);color:var(--espresso);padding:13px 26px;font-family:'Jost',sans-serif;letter-spacing:1px;text-transform:uppercase;font-size:13px;cursor:pointer;text-decoration:none;display:inline-block}
.err{background:#fde8e8;color:#a33;padding:12px 16px;font-size:14px;margin-bottom:18px}
.empty{color:#888;font-size:14px;padding:20px 0}
</style>
</head>
<body>
<div class="abar">
  <h1>CHAPTER 2 — Products</h1>
  <div><a href="../shop.html" target="_blank">View site</a><a href="logout.php">Log out</a></div>
</div>

<div class="awrap">
  <div class="acard">
    <h2><?= $editing && $editing['id'] !== '' ? 'Edit product' : 'Add a new product' ?></h2>
    <?php if ($errors): ?>
      <div class="err"><?php foreach ($errors as $e) echo htmlspecialchars($e) . '<br>'; ?></div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($token) ?>">
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="original_id" value="<?= htmlspecialchars($editing['id'] ?? '') ?>">

      <div class="field-row">
        <div class="field">
          <label for="name">Product name</label>
          <input type="text" id="name" name="name" required value="<?= htmlspecialchars($editing['name'] ?? '') ?>">
        </div>
        <div class="field" style="max-width:160px">
          <label for="price">Price (GHS)</label>
          <input type="number" id="price" name="price" min="1" step="0.01" required value="<?= htmlspecialchars((string)($editing['price'] ?? '')) ?>">
        </div>
      </div>

      <div class="field">
        <label>Categories</label>
        <div class="checks">
          <?php foreach (ALLOWED_CATEGORIES as $key => $label): ?>
            <label><input type="checkbox" name="categories[]" value="<?= htmlspecialchars($key) ?>" <?= in_array($key, $editing['categories'] ?? [], true) ? 'checked' : '' ?>> <?= htmlspecialchars($label) ?></label>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="field">
        <label>
          <input type="checkbox" name="featured" <?= !empty($editing['featured']) ? 'checked' : '' ?> style="width:auto;display:inline-block;margin-right:6px">
          Show in "Featured pieces" on the homepage
        </label>
      </div>

      <div class="field">
        <label for="desc">Description</label>
        <textarea id="desc" name="desc"><?= htmlspecialchars($editing['desc'] ?? '') ?></textarea>
      </div>

      <div class="field">
        <label for="image">Photo <?= $editing && $editing['id'] !== '' ? '(leave empty to keep the current photo)' : '' ?></label>
        <?php if (!empty($editing['img'])): ?>
          <p style="margin-bottom:10px"><img src="../<?= htmlspecialchars($editing['img']) ?>" style="width:80px;height:80px;object-fit:cover"></p>
        <?php endif; ?>
        <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
      </div>

      <button class="btn-dark" type="submit"><?= $editing && $editing['id'] !== '' ? 'Save changes' : 'Add product' ?></button>
      <?php if ($editing && $editing['id'] !== ''): ?>
        <a class="btn-line" href="index.php" style="margin-left:10px">Cancel</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="acard">
    <h2>Current products (<?= count($products) ?>)</h2>
    <?php if (!$products): ?>
      <p class="empty">No products yet — add your first one above.</p>
    <?php else: ?>
    <table>
      <tr><th>Photo</th><th>Name</th><th>Price</th><th>Categories</th><th>Featured</th><th></th></tr>
      <?php foreach ($products as $p): ?>
        <tr>
          <td><img src="../<?= htmlspecialchars($p['img']) ?>" alt=""></td>
          <td><?= htmlspecialchars($p['name']) ?></td>
          <td>GHS <?= htmlspecialchars((string)$p['price']) ?></td>
          <td><?= htmlspecialchars(implode(', ', array_map(fn($c) => ALLOWED_CATEGORIES[$c] ?? $c, $p['categories']))) ?></td>
          <td><?= !empty($p['featured']) ? 'Yes' : '—' ?></td>
          <td class="row-actions">
            <a href="?edit=<?= urlencode($p['id']) ?>">Edit</a>
            <form method="post" style="display:inline" onsubmit="return confirm('Delete &quot;<?= htmlspecialchars(addslashes($p['name'])) ?>&quot;? This cannot be undone.')">
              <input type="hidden" name="csrf" value="<?= htmlspecialchars($token) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= htmlspecialchars($p['id']) ?>">
              <button type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
