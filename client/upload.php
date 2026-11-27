<?php
require_once '../config/db_connect.php';
include '../includes/header.php';

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Check if order item ID is set
if (!isset($_GET['order_item_id']) || empty($_GET['order_item_id'])) {
    header("Location: orders.php");
    exit();
}

$order_item_id = $_GET['order_item_id'];

// Validate if order item belongs to user
try {
    $stmt = $pdo->prepare("
        SELECT oi.order_item_id, o.order_id, o.user_id, p.product_name 
        FROM order_items oi
        JOIN orders o ON oi.order_id = o.order_id
        JOIN products p ON oi.product_id = p.product_id
        WHERE oi.order_item_id = :id AND o.user_id = :user_id
    ");
    $stmt->bindParam(':id', $order_item_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        header("Location: orders.php");
        exit();
    }
    
    $orderItem = $stmt->fetch();
    
} catch(PDOException $e) {
    $error = "Error: " . $e->getMessage();
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['file'])) {
    
    $file = $_FILES['file'];
    
    // Check for errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        switch ($file['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $error = "The file is too large.";
                break;
            case UPLOAD_ERR_PARTIAL:
                $error = "The file was only partially uploaded.";
                break;
            case UPLOAD_ERR_NO_FILE:
                $error = "No file was uploaded.";
                break;
            case UPLOAD_ERR_NO_TMP_DIR:
                $error = "Missing a temporary folder.";
                break;
            case UPLOAD_ERR_CANT_WRITE:
                $error = "Failed to write file to disk.";
                break;
            case UPLOAD_ERR_EXTENSION:
                $error = "A PHP extension stopped the file upload.";
                break;
            default:
                $error = "Unknown upload error.";
        }
    } else {
        // Validate file type
        $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        $fileType = $file['type'];
        
        if (!in_array($fileType, $allowedTypes)) {
            $error = "Invalid file type. Allowed types: PDF, JPEG, PNG, GIF, DOC, DOCX";
        } else {
            // Create upload directory if it doesn't exist
            $uploadDir = "../uploads/files/";
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            // Generate unique filename
            $fileName = $file['name'];
            $fileExt = pathinfo($fileName, PATHINFO_EXTENSION);
            $uniqueName = uniqid() . '_' . $user_id . '.' . $fileExt;
            $uploadPath = $uploadDir . $uniqueName;
            
            // Move file to upload directory
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                // Save file info to database
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO files (user_id, order_item_id, file_name, file_type, file_size, file_path) 
                        VALUES (:user_id, :order_item_id, :file_name, :file_type, :file_size, :file_path)
                    ");
                    $stmt->bindParam(':user_id', $user_id);
                    $stmt->bindParam(':order_item_id', $order_item_id);
                    $stmt->bindParam(':file_name', $fileName);
                    $stmt->bindParam(':file_type', $fileType);
                    $stmt->bindParam(':file_size', $file['size']);
                    $stmt->bindParam(':file_path', $uploadPath);
                    $stmt->execute();
                    
                    $message = "File uploaded successfully!";
                } catch(PDOException $e) {
                    $error = "Database error: " . $e->getMessage();
                }
            } else {
                $error = "Failed to move uploaded file.";
            }
        }
    }
}

// Fetch already uploaded files
try {
    $stmt = $pdo->prepare("SELECT * FROM files WHERE order_item_id = :id ORDER BY upload_date DESC");
    $stmt->bindParam(':id', $order_item_id);
    $stmt->execute();
    $files = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Error: " . $e->getMessage();
}

?>

<div class="container" style="margin-bottom: 40px;">
    <h1>Upload Files</h1>
    <p>Upload your design files for: <strong><?php echo $orderItem['product_name']; ?></strong> (Order #<?php echo $orderItem['order_id']; ?>)</p>
    
    <?php if (!empty($message)): ?>
        <div class="alert alert-success">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <div class="form-container">
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?order_item_id=' . $order_item_id; ?>" method="post" enctype="multipart/form-data">
            <div class="form-group">
                <label for="file">Select File</label>
                <div class="file-upload">
                    <input type="file" id="file" name="file" required>
                </div>
                <small>Allowed file types: PDF, JPEG, PNG, GIF, DOC, DOCX. Maximum file size: 10MB.</small>
            </div>
            
            <div class="form-group">
                <button type="submit" class="btn">Upload File</button>
            </div>
        </form>
    </div>
    
    <!-- Already Uploaded Files -->
    <?php if (isset($files) && count($files) > 0): ?>
        <h2>Uploaded Files</h2>
        <table style="width: 100%; border-collapse: collapse; margin-top: 15px;">
            <thead>
                <tr style="background-color: #f4f4f4;">
                    <th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;">File Name</th>
                    <th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;">File Type</th>
                    <th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;">Size</th>
                    <th style="padding: 10px; text-align: left; border-bottom: 1px solid #ddd;">Upload Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($files as $file): ?>
                    <tr>
                        <td style="padding: 10px; border-bottom: 1px solid #ddd;"><?php echo $file['file_name']; ?></td>
                        <td style="padding: 10px; border-bottom: 1px solid #ddd;"><?php echo $file['file_type']; ?></td>
                        <td style="padding: 10px; border-bottom: 1px solid #ddd;"><?php echo round($file['file_size'] / 1024, 2); ?> KB</td>
                        <td style="padding: 10px; border-bottom: 1px solid #ddd;"><?php echo date('M d, Y H:i', strtotime($file['upload_date'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>No files uploaded yet.</p>
    <?php endif; ?>
    
    <div style="margin-top: 20px;">
        <a href="orders.php" class="btn" style="background-color: #35424a;">&larr; Back to Orders</a>
    </div>
</div>

<?php include '../includes/footer.php'; ?>