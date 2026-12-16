<?php
require_once __DIR__ . '/auth.php';
// require authenticated admin access to manage item categories
require_login();
require_admin();

$success = '';
$error = '';

// handle category add, rename, and delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $action = $_POST['action'] ?? '';

    // create a new category if the name is unique
    if ($action === 'add') {
        $name = trim($_POST['name'] ?? '');
        if ($name === '' || strlen($name) > 50) {
            $error = 'Category name must be between 1 and 50 characters.';
        } else {
            $check = mysqli_prepare($conn, 'SELECT id FROM categories WHERE LOWER(name) = LOWER(?) LIMIT 1');
            mysqli_stmt_bind_param($check, 's', $name);
            mysqli_stmt_execute($check);
            $dup = mysqli_fetch_assoc(mysqli_stmt_get_result($check));
            mysqli_stmt_close($check);

            if ($dup) {
                $error = 'A category with that name already exists.';
            } else {
                $ins = mysqli_prepare($conn, 'INSERT INTO categories (name) VALUES (?)');
                mysqli_stmt_bind_param($ins, 's', $name);
                if (mysqli_stmt_execute($ins)) {
                    $success = 'Category added.';
                } else {
                    $error = 'Failed to add category.';
                }
                mysqli_stmt_close($ins);
            }
        }
    // rename an existing category if the new name is not already used
    } elseif ($action === 'rename') {
        $catId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $name = trim($_POST['name'] ?? '');

        if (!$catId || $catId <= 0) {
            $error = 'Invalid category selected.';
        } elseif ($name === '' || strlen($name) > 50) {
            $error = 'Category name must be between 1 and 50 characters.';
        } else {
            $check = mysqli_prepare($conn, 'SELECT id FROM categories WHERE LOWER(name) = LOWER(?) AND id != ? LIMIT 1');
            mysqli_stmt_bind_param($check, 'si', $name, $catId);
            mysqli_stmt_execute($check);
            $dup = mysqli_fetch_assoc(mysqli_stmt_get_result($check));
            mysqli_stmt_close($check);

            if ($dup) {
                $error = 'Another category already uses that name.';
            } else {
                $upd = mysqli_prepare($conn, 'UPDATE categories SET name = ? WHERE id = ?');
                mysqli_stmt_bind_param($upd, 'si', $name, $catId);
                if (mysqli_stmt_execute($upd)) {
                    $success = 'Category renamed.';
                } else {
                    $error = 'Failed to rename category.';
                }
                mysqli_stmt_close($upd);
            }
        }
    // delete a category only when no items reference it
    } elseif ($action === 'delete') {
        $catId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

        if (!$catId || $catId <= 0) {
            $error = 'Invalid category selected.';
        } else {
            $inUse = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM items WHERE category_id = ?');
            mysqli_stmt_bind_param($inUse, 'i', $catId);
            mysqli_stmt_execute($inUse);
            $cntRow = mysqli_fetch_assoc(mysqli_stmt_get_result($inUse));
            mysqli_stmt_close($inUse);

            if ((int) ($cntRow['cnt'] ?? 0) > 0) {
                $error = 'Cannot delete this category because items are still assigned to it.';
            } else {
                $del = mysqli_prepare($conn, 'DELETE FROM categories WHERE id = ?');
                mysqli_stmt_bind_param($del, 'i', $catId);
                if (mysqli_stmt_execute($del)) {
                    $success = 'Category deleted.';
                } else {
                    $error = 'Failed to delete category.';
                }
                mysqli_stmt_close($del);
            }
        }
    } else {
        $error = 'Unknown action.';
    }
}

// fetch all categories with their current item counts
$categories = [];
$res = mysqli_query(
    $conn,
    'SELECT c.id, c.name, COUNT(i.id) AS item_count
     FROM categories c
     LEFT JOIN items i ON i.category_id = c.id
     GROUP BY c.id, c.name
     ORDER BY c.name ASC'
);
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $categories[] = $row;
    }
    mysqli_free_result($res);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Categories — Admin</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; padding: 0 0 2rem 0; color: #1f2937; }
        .container { max-width: 780px; margin: 2rem auto; background: #fff; padding: 1.75rem; border-radius: 10px; box-shadow: 0 4px 16px rgba(0,0,0,0.08); }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem; }
        h1 { margin: 0; font-size: 1.4rem; }
        .nav-links a { margin-left: 1rem; color: #2563eb; text-decoration: none; font-size: 0.9rem; font-weight: 600; }
        .add-form { display: flex; gap: 0.5rem; margin-bottom: 1.25rem; }
        input[type="text"] { padding: 0.45rem 0.65rem; border: 1px solid #cbd5e1; border-radius: 5px; font-size: 0.9rem; }
        .add-form input[type="text"] { flex: 1; }
        button { padding: 0.45rem 0.8rem; background: #2563eb; color: #fff; border: 0; border-radius: 5px; font-size: 0.85rem; font-weight: 600; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        button.danger { background: #dc2626; }
        button.danger:hover { background: #b91c1c; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 0.65rem 0.75rem; border-bottom: 1px solid #e5e7eb; text-align: left; font-size: 0.9rem; }
        th { background: #f8fafc; font-weight: 700; }
        .actions-cell { display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap; }
        .inline-form { display: inline-flex; gap: 0.4rem; align-items: center; margin: 0; }
        .alert-ok { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; padding: 0.75rem 1rem; border-radius: 6px; margin-bottom: 1rem; }
        .alert-error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; padding: 0.75rem 1rem; border-radius: 6px; margin-bottom: 1rem; }
    </style>
</head>
<body>
<?php require __DIR__ . '/navbar.php'; ?>
<div class="container">
    <div class="top-bar">
        <h1>Manage Categories</h1>
    </div>

    <?php if ($success !== ''): ?>
        <div class="alert-ok"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form class="add-form" method="POST" action="manage_categories.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add">
        <input type="text" name="name" maxlength="50" placeholder="New category name (max 50 chars)" required>
        <button type="submit">Add Category</button>
    </form>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Items</th>
                <th>Category Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($categories as $cat): ?>
            <tr>
                <td><?= (int) $cat['id'] ?></td>
                <td><?= (int) $cat['item_count'] ?></td>
                <td class="actions-cell">
                    <form class="inline-form" method="POST" action="manage_categories.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="rename">
                        <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                        <input type="text" name="name" maxlength="50" value="<?= htmlspecialchars($cat['name']) ?>" required>
                        <button type="submit">Rename</button>
                    </form>

                    <form class="inline-form" method="POST" action="manage_categories.php" onsubmit="return confirm('Delete this category?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                        <button class="danger" type="submit">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>