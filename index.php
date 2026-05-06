<?php
session_start();

//// مصفوفة الكتب الافتراضية (تخزن في السيشن)
if (!isset($_SESSION["books"])) {
    $_SESSION["books"] = [
        ["id" => 1, "title" => "Clean Code", "author" => "Robert Martin", "genre" => "Technology", "year" => 2008, "pages" => 464],
        ["id" => 2, "title" => "Steve Jobs", "author" => "Walter Isaacson", "genre" => "Biography", "year" => 2011, "pages" => 656],
        ["id" => 3, "title" => "A Brief History of Time", "author" => "Stephen Hawking", "genre" => "Science", "year" => 1988, "pages" => 212],
    ];
}

$books = $_SESSION["books"];
$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];
$errors = [];
$submittedData = [];
$editMode = false;
$editBook = null;

//// 🟥 الحذف
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {
    $deleteId = intval($_POST["delete_id"]);
    $books = array_values(array_filter($books, fn($b) => $b["id"] !== $deleteId));
    $_SESSION["books"] = $books;
    $_SESSION["success"] = "تم حذف الكتاب بنجاح!";
    header("Location: index.php");
    exit;
}

//// 🟨 التعديل
if (isset($_GET["edit_id"])) {
    $editId = intval($_GET["edit_id"]);
    foreach ($books as $b) {
        if ($b["id"] === $editId) {
            $editMode = true;
            $editBook = $b;
            $submittedData = $b;
            break;
        }
    }
}

//// 🟩 الإضافة / التحديث
if ($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST["delete_id"])) {
    $submittedData["title"] = htmlspecialchars(trim($_POST["title"] ?? ""));
    $submittedData["author"] = htmlspecialchars(trim($_POST["author"] ?? ""));
    $submittedData["genre"] = htmlspecialchars(trim($_POST["genre"] ?? ""));
    $submittedData["year"] = htmlspecialchars(trim($_POST["year"] ?? ""));
    $submittedData["pages"] = htmlspecialchars(trim($_POST["pages"] ?? ""));

    //// ✅ التحقق
    if ($submittedData["title"] === "" || strlen($submittedData["title"]) < 3 || strlen($submittedData["title"]) > 120) {
        $errors["title"] = "العنوان مطلوب (بين 3 و 120 حرف).";
    }
    if ($submittedData["author"] === "" || str_word_count($submittedData["author"]) < 2) {
        $errors["author"] = "اسم المؤلف يجب أن يحتوي على اسم ولقب.";
    }
    if ($submittedData["genre"] === "" || !in_array($submittedData["genre"], $genres)) {
        $errors["genre"] = "يجب اختيار النوع من القائمة.";
    }
    $currentYear = date("Y");
    if (!preg_match("/^\d{4}$/", $submittedData["year"]) || $submittedData["year"] < 1000 || $submittedData["year"] > $currentYear) {
        $errors["year"] = "السنة يجب أن تكون 4 أرقام بين 1000 و $currentYear.";
    }
    if (!ctype_digit($submittedData["pages"]) || intval($submittedData["pages"]) <= 0) {
        $errors["pages"] = "عدد الصفحات يجب أن يكون رقمًا موجبًا.";
    }

    //// ✅ إذا لا يوجد أخطاء
    if (empty($errors)) {
        if ($editMode && $editBook) {
            //// تحديث كتاب موجود
            foreach ($books as &$b) {
                if ($b["id"] === $editBook["id"]) {
                    $b["title"] = $submittedData["title"];
                    $b["author"] = $submittedData["author"];
                    $b["genre"] = $submittedData["genre"];
                    $b["year"] = intval($submittedData["year"]);
                    $b["pages"] = intval($submittedData["pages"]);
                }
            }
            $_SESSION["success"] = "تم تعديل الكتاب بنجاح!";
        } else {
            //// إضافة كتاب جديد
            $maxId = 0;
            foreach ($books as $b) {
                if ($b["id"] > $maxId) $maxId = $b["id"];
            }
            $newBook = [
                "id" => $maxId + 1,
                "title" => $submittedData["title"],
                "author" => $submittedData["author"],
                "genre" => $submittedData["genre"],
                "year" => intval($submittedData["year"]),
                "pages" => intval($submittedData["pages"])
            ];
            $books[] = $newBook;
            $_SESSION["success"] = "تم إضافة الكتاب بنجاح!";
        }
        $_SESSION["books"] = $books;
        header("Location: index.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ar">
<head>
    <meta charset="UTF-8">
    <title>مكتبة الكتب - PHP</title>
    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body>
<div class="container mt-4">
    <div class="row">
        <!-- 🟩 قسم النموذج -->
        <div class="col-md-4">
            <h3><?= $editMode ? "تعديل كتاب" : "إضافة كتاب" ?></h3>
            <?php if (!empty($_SESSION["success"])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= htmlspecialchars($_SESSION["success"]) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION["success"]); ?>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">يرجى تصحيح الأخطاء أدناه.</div>
            <?php endif; ?>

            <form method="post" action="">
                <div class="mb-3">
                    <label class="form-label">العنوان</label>
                    <input type="text" name="title" class="form-control <?= isset($errors["title"]) ? 'is-invalid' : '' ?>" value="<?= $submittedData["title"] ?? '' ?>">
                    <?php if (isset($errors["title"])): ?>
                        <div class="invalid-feedback"><?= $errors["title"] ?></div>
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label">المؤلف</label>
                    <input type="text" name="author" class="form-control <?= isset($errors["author"]) ? 'is-invalid' : '' ?>" value="<?= $submittedData["author"] ?? '' ?>">
                    <?php if (isset($errors["author"])): ?>
                        <div class="invalid-feedback"><?= $errors["author"] ?></div>
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label">النوع</label>
                    <select name="genre" class="form-control <?= isset($errors["genre"]) ? 'is-invalid' : '' ?>">
                        <option value="">اختر النوع</option>
                        <?php foreach ($genres as $g): ?>
                            <option value="<?= $g ?>" <?= ($submittedData["genre"] ?? '') === $g ? 'selected' : '' ?>><?= $g ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors["genre"])): ?>
                        <div class="invalid-feedback"><?= $errors["genre"] ?></div>
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label">السنة</label>
                    <input type="text" name="year" class="form-control <?= isset($errors["year"]) ? 'is-invalid' : '' ?>" value="<?= $submittedData["year"] ?? '' ?>">
                    <?php if (isset($errors["year"])): ?>
                        <div class="invalid-feedback"><?= $errors["year"] ?></div>
                    <?php endif; ?>
                </div>
                <div class="mb-3">
                    <label class="form-label">عدد الصفحات</label>
                    <input type="text" name="pages" class="form-control <?= isset($errors["pages"]) ? 'is-invalid' : '' ?>" value="<?= $submittedData["pages"] ?? '' ?>">
                    <?php if (isset($errors["pages"])): ?>
                      <div class="invalid-feedback"><?= $errors["pages"] ?></div>
                    <?php endif; ?>
<?php if (isset($errors["pages"])): ?>
  <div class="invalid-feedback"><?= $errors["pages"] ?></div>
<?php endif; ?>
</div>
<button type="submit" class="btn btn-primary"><?= $editMode ? "تحديث الكتاب" : "إضافة كتاب" ?></button>
</form>
</div>

<!-- 🟦 قسم الجدول -->
<div class="col-md-8">
    <h3>قائمة الكتب</h3>
    <table class="table table-striped table-hover table-bordered">
        <thead>
        <tr>
            <th>#</th><th>العنوان</th><th>المؤلف</th><th>النوع</th><th>السنة</th><th>الصفحات</th><th>الإجراءات</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($books as $b): ?>
            <tr>
                <td><?= htmlspecialchars($b["id"]) ?></td>
                <td><?= htmlspecialchars($b["title"]) ?></td>
                <td><?= htmlspecialchars($b["author"]) ?></td>
                <td><?= htmlspecialchars($b["genre"]) ?></td>
                <td><?= htmlspecialchars($b["year"]) ?></td>
                <td><?= htmlspecialchars($b["pages"]) ?></td>
                <td>
                    <a href="?edit_id=<?= $b["id"] ?>" class="btn btn-sm btn-warning">تعديل</a>
                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $b["id"] ?>">حذف</button>

                    <!-- Modal تأكيد الحذف -->
                    <div class="modal fade" id="deleteModal<?= $b["id"] ?>" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title">تأكيد الحذف</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    هل أنت متأكد أنك تريد حذف <strong><?= htmlspecialchars($b["title"]) ?></strong>؟
                                </div>
                                <div class="modal-footer">
                                    <form method="post" action="">
                                        <input type="hidden" name="delete_id" value="<?= $b["id"] ?>">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                        <button type="submit" class="btn btn-danger">تأكيد</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</div>
</div>
</body>
</html>

>?