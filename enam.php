<?php
/**
 * File Move/Copy/Create/Rename/Edit/Download Manager for cPanel
 */

session_start();

// Configuration
$baseDir = $_SERVER['DOCUMENT_ROOT']; // Start from document root to access all directories
$requestedDir = isset($_GET['dir']) ? $_GET['dir'] : '';
$currentDir = $requestedDir ? realpath($baseDir . '/' . $requestedDir) : $baseDir;

// If realpath fails or directory doesn't exist, fall back to base
if (!$currentDir || !is_dir($currentDir)) {
    $currentDir = $baseDir;
}

// HANDLE AJAX / DIRECT DOWNLOAD REQUESTS FIRST (Before any HTML output)
if (isset($_GET['get_content'])) {
    $targetFile = realpath($currentDir . '/' . $_GET['get_content']);
    if ($targetFile && strpos($targetFile, $baseDir) === 0 && is_file($targetFile)) {
        header('Content-Type: text/plain; charset=utf-8');
        echo file_get_contents($targetFile);
    } else {
        echo "Error: Cannot read file.";
    }
    exit;
}

if (isset($_GET['download'])) {
    $targetFile = realpath($currentDir . '/' . $_GET['download']);
    if ($targetFile && strpos($targetFile, $baseDir) === 0 && is_file($targetFile)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($targetFile) . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($targetFile));
        readfile($targetFile);
        exit;
    }
}

$message = '';
$messageType = '';

// Handle file operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $source = $_POST['source'] ?? '';
    $destination = $_POST['destination'] ?? '';
    
    $sourcePath = $source ? realpath($currentDir . '/' . $source) : false;
    $destPath = $currentDir . '/' . $destination;
    
    if ($action === 'copy' && $sourcePath && file_exists($sourcePath)) {
        if (copy($sourcePath, $destPath)) {
            $message = "Successfully copied: $source to $destination";
            $messageType = 'success';
        } else {
            $message = "Failed to copy file";
            $messageType = 'error';
        }
    } elseif ($action === 'move' && $sourcePath && file_exists($sourcePath)) {
        if (rename($sourcePath, $destPath)) {
            $message = "Successfully moved: $source to $destination";
            $messageType = 'success';
        } else {
            $message = "Failed to move file";
            $messageType = 'error';
        }
    } elseif ($action === 'rename' && $sourcePath && file_exists($sourcePath)) {
        $newName = basename($_POST['new_name'] ?? '');
        $renamePath = $currentDir . '/' . $newName;
        if (!empty($newName) && !file_exists($renamePath)) {
            if (rename($sourcePath, $renamePath)) {
                $message = "Successfully renamed: $source to $newName";
                $messageType = 'success';
            } else {
                $message = "Failed to rename item";
                $messageType = 'error';
            }
        } else {
            $message = "Invalid name or target already exists";
            $messageType = 'error';
        }
    } elseif ($action === 'delete' && $sourcePath && file_exists($sourcePath)) {
        if (unlink($sourcePath)) {
            $message = "Successfully deleted: $source";
            $messageType = 'success';
        } else {
            $message = "Failed to delete file";
            $messageType = 'error';
        }
    } elseif ($action === 'create_folder') {
        $folderName = basename($_POST['folder_name'] ?? '');
        $newFolder = $currentDir . '/' . $folderName;
        if (!empty($folderName) && !file_exists($newFolder)) {
            if (mkdir($newFolder, 0755)) {
                $message = "Successfully created folder: $folderName";
                $messageType = 'success';
            } else {
                $message = "Failed to create folder";
                $messageType = 'error';
            }
        } else {
            $message = "Invalid folder name or folder already exists";
            $messageType = 'error';
        }
    } elseif ($action === 'create_file') {
        $fileName = basename($_POST['file_name'] ?? '');
        $fileContent = $_POST['file_content'] ?? '';
        $newFile = $currentDir . '/' . $fileName;
        if (!empty($fileName) && !file_exists($newFile)) {
            if (file_put_contents($newFile, $fileContent) !== false) {
                $message = "Successfully created file: $fileName";
                $messageType = 'success';
            } else {
                $message = "Failed to create file";
                $messageType = 'error';
            }
        } else {
            $message = "Invalid file name or file already exists";
            $messageType = 'error';
        }
    } elseif ($action === 'save_file') {
        $fileName = basename($_POST['file_name'] ?? '');
        $fileContent = $_POST['file_content'] ?? '';
        $targetFile = $currentDir . '/' . $fileName;
        
        if ($fileName && file_exists($targetFile) && is_file($targetFile)) {
            if (file_put_contents($targetFile, $fileContent) !== false) {
                $message = "Successfully saved file: $fileName";
                $messageType = 'success';
            } else {
                $message = "Failed to save file";
                $messageType = 'error';
            }
        } else {
            $message = "File does not exist or invalid name";
            $messageType = 'error';
        }
    }
}

// Get directory contents
$items = [];
if (is_dir($currentDir)) {
    $files = array_diff(scandir($currentDir), array('.', '..'));
    foreach ($files as $file) {
        $filePath = $currentDir . '/' . $file;
        $items[] = [
            'name' => $file,
            'type' => is_dir($filePath) ? 'dir' : 'file',
            'size' => is_file($filePath) ? filesize($filePath) : 0,
            'modified' => filemtime($filePath)
        ];
    }
}

// Sort: directories first, then files
usort($items, function($a, $b) {
    if ($a['type'] === $b['type']) {
        return strcasecmp($a['name'], $b['name']);
    }
    return $a['type'] === 'dir' ? -1 : 1;
});

$relativePath = str_replace($baseDir, '', $currentDir);
if ($relativePath === '') {
    $relativePath = '/';
}
$parentDir = dirname($currentDir);
$canGoUp = $currentDir !== '/' && strlen($currentDir) > 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>File Manager & Editor</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            padding: 20px;
        }
        .container {
            max-width: 1250px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
        }
        .header h1 {
            margin-bottom: 10px;
        }
        .breadcrumb {
            background: #f7fafc;
            padding: 15px 20px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .breadcrumb a {
            color: #667eea;
            text-decoration: none;
        }
        .breadcrumb a:hover {
            text-decoration: underline;
        }
        .content {
            padding: 20px;
        }
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .message.success {
            background: #c6f6d5;
            color: #22543d;
            border: 1px solid #9ae6b4;
        }
        .message.error {
            background: #fed7d7;
            color: #742a2a;
            border: 1px solid #fc8181;
        }
        .toolbar {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .btn {
            background: #667eea;
            color: white;
            padding: 8px 16px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s;
            text-decoration: none;
            display: inline-block;
        }
        .btn:hover {
            background: #5a67d8;
        }
        .btn-success { background: #48bb78; }
        .btn-success:hover { background: #38a169; }
        .btn-warning { background: #ed8936; }
        .btn-warning:hover { background: #dd6b20; }
        .btn-secondary { background: #718096; }
        .btn-secondary:hover { background: #4a5568; }
        .btn-danger { background: #f56565; }
        .btn-danger:hover { background: #e53e3e; }
        .btn-info { background: #3182ce; }
        .btn-info:hover { background: #2b6cb0; }
        .btn-dark { background: #2d3748; }
        .btn-dark:hover { background: #1a202c; }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background: #f7fafc;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #2d3748;
            border-bottom: 2px solid #e2e8f0;
        }
        td {
            padding: 12px;
            border-bottom: 1px solid #e2e8f0;
        }
        tr:hover {
            background: #f7fafc;
        }
        .file-name {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
        .icon {
            font-size: 20px;
        }
        .actions {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        .actions .btn {
            padding: 5px 10px;
            font-size: 12px;
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal.active {
            display: flex;
        }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            max-width: 550px;
            width: 90%;
        }
        .modal-content.modal-large {
            max-width: 950px;
            height: 90vh;
            display: flex;
            flex-direction: column;
        }
        .modal-content.modal-large form {
            display: flex;
            flex-direction: column;
            flex-grow: 1;
        }
        .modal-content.modal-large .form-group {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }
        .modal-content.modal-large textarea {
            flex-grow: 1;
            min-height: 450px;
        }
        .modal-content h2 {
            margin-bottom: 20px;
            color: #2d3748;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            color: #4a5568;
            font-weight: 500;
        }
        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbd5e0;
            border-radius: 5px;
            font-size: 14px;
            font-family: inherit;
        }
        .form-group textarea {
            font-family: 'Courier New', Courier, monospace;
            resize: vertical;
            background: #1e1e1e;
            color: #dcdcdc;
            line-height: 1.5;
            tab-size: 4;
        }
        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📁 File Manager, Editor & Downloader</h1>
            <p>Manage, Edit, Download, and Organize Your Files</p>
        </div>
        
        <div class="breadcrumb">
            <span>📂 Current Directory:</span>
            <a href="?dir=">Root</a>
            <?php 
            $pathParts = array_filter(explode('/', $relativePath));
            $buildPath = '';
            foreach ($pathParts as $part): 
                $buildPath .= '/' . $part;
            ?>
                <span>/</span>
                <a href="?dir=<?php echo urlencode($buildPath); ?>"><?php echo htmlspecialchars($part); ?></a>
            <?php endforeach; ?>
            <?php if ($canGoUp): ?>
                <span style="margin-left: auto;">
                    <a href="?dir=<?php echo urlencode(str_replace($baseDir, '', $parentDir)); ?>">⬆️ Up</a>
                </span>
            <?php endif; ?>
        </div>

        <div class="content">
            <?php if ($message): ?>
                <div class="message <?php echo $messageType; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>

            <div class="toolbar">
                <button class="btn btn-success" onclick="openModal('createFile')">📄 New File</button>
                <button class="btn" onclick="openModal('createFolder')">➕ New Folder</button>
                <button class="btn btn-secondary" onclick="copySelected()">📋 Copy Selected</button>
                <button class="btn btn-secondary" onclick="moveSelected()">✂️ Move Selected</button>
                <button class="btn btn-danger" onclick="deleteSelected()">🗑️ Delete Selected</button>
            </div>

            <table>
                <thead>
                    <tr>
                        <th width="50">
                            <input type="checkbox" id="selectAll" onclick="toggleSelectAll()">
                        </th>
                        <th>Name</th>
                        <th width="100">Type</th>
                        <th width="110">Size</th>
                        <th width="160">Modified</th>
                        <th width="360">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <input type="checkbox" class="file-checkbox" value="<?php echo htmlspecialchars($item['name'], ENT_QUOTES); ?>" data-type="<?php echo $item['type']; ?>">
                            </td>
                            <td>
                                <?php if ($item['type'] === 'dir'): ?>
                                    <div class="file-name" onclick="window.location.href='?dir=<?php echo urlencode(str_replace($baseDir, '', $currentDir) . '/' . $item['name']); ?>'">
                                        <span class="icon">📁</span>
                                        <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                    </div>
                                <?php else: ?>
                                    <div class="file-name">
                                        <span class="icon">📄</span>
                                        <?php echo htmlspecialchars($item['name']); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $item['type'] === 'dir' ? 'Folder' : 'File'; ?></td>
                            <td>
                                <?php 
                                if ($item['type'] === 'file') {
                                    $size = $item['size'];
                                    echo $size < 1024 ? $size . ' B' : 
                                         ($size < 1048576 ? round($size/1024, 2) . ' KB' : 
                                         round($size/1048576, 2) . ' MB');
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td><?php echo date('Y-m-d H:i', $item['modified']); ?></td>
                            <td>
                                <div class="actions">
                                    <?php if ($item['type'] === 'file'): ?>
                                        <button class="btn btn-info" onclick="editFile(<?php echo htmlspecialchars(json_encode($item['name']), ENT_QUOTES); ?>)">Edit</button>
                                        <a class="btn btn-dark" href="?dir=<?php echo urlencode(str_replace($baseDir, '', $currentDir)); ?>&download=<?php echo urlencode($item['name']); ?>">Download</a>
                                    <?php endif; ?>
                                    <button class="btn btn-warning" onclick="renameItem(<?php echo htmlspecialchars(json_encode($item['name']), ENT_QUOTES); ?>)">Rename</button>
                                    <button class="btn" onclick="copyFile(<?php echo htmlspecialchars(json_encode($item['name']), ENT_QUOTES); ?>)">Copy</button>
                                    <button class="btn btn-secondary" onclick="moveFile(<?php echo htmlspecialchars(json_encode($item['name']), ENT_QUOTES); ?>)">Move</button>
                                    <?php if ($item['type'] === 'file'): ?>
                                        <button class="btn btn-danger" onclick="deleteFile(<?php echo htmlspecialchars(json_encode($item['name']), ENT_QUOTES); ?>)">Delete</button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($items)): ?>
                        <tr>
                            <td colspan="6" style="text-align: center; padding: 40px; color: #a0aec0;">
                                📭 This directory is empty
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Create File Modal -->
    <div id="createFileModal" class="modal">
        <div class="modal-content">
            <h2>Create New File</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create_file">
                <div class="form-group">
                    <label>File Name:</label>
                    <input type="text" name="file_name" placeholder="example.txt atau index.php" required>
                </div>
                <div class="form-group">
                    <label>Content (optional):</label>
                    <textarea name="file_content" placeholder="Isi file awal (boleh dikosongkan)..." style="background:#fff; color:#333; min-height: 150px;"></textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('createFile')">Cancel</button>
                    <button type="submit" class="btn btn-success">Create File</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit File Modal -->
    <div id="editFileModal" class="modal">
        <div class="modal-content modal-large">
            <h2 id="editFileTitle">Edit File</h2>
            <form method="POST">
                <input type="hidden" name="action" value="save_file">
                <input type="hidden" name="file_name" id="editFileNameInput">
                <div class="form-group">
                    <label id="editFileLabel">File Content:</label>
                    <textarea name="file_content" id="editFileContent" placeholder="Loading file content..."></textarea>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editFile')">Cancel</button>
                    <button type="submit" class="btn btn-success">Save Changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Create Folder Modal -->
    <div id="createFolderModal" class="modal">
        <div class="modal-content">
            <h2>Create New Folder</h2>
            <form method="POST">
                <input type="hidden" name="action" value="create_folder">
                <div class="form-group">
                    <label>Folder Name:</label>
                    <input type="text" name="folder_name" required>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('createFolder')">Cancel</button>
                    <button type="submit" class="btn">Create</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Rename Modal -->
    <div id="renameModal" class="modal">
        <div class="modal-content">
            <h2>Rename File / Folder</h2>
            <form method="POST">
                <input type="hidden" name="action" value="rename">
                <input type="hidden" name="source" id="renameSource">
                <div class="form-group">
                    <label>New Name:</label>
                    <input type="text" name="new_name" id="renameNewName" required>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('rename')">Cancel</button>
                    <button type="submit" class="btn btn-warning">Rename</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Copy/Move Modal -->
    <div id="operationModal" class="modal">
        <div class="modal-content">
            <h2 id="operationTitle">Copy File</h2>
            <form method="POST" id="operationForm">
                <input type="hidden" name="action" id="operationAction">
                <input type="hidden" name="source" id="operationSource">
                <div class="form-group">
                    <label>Destination (filename or path):</label>
                    <input type="text" name="destination" id="operationDestination" required>
                    <small style="color: #718096; margin-top: 5px; display: block;">
                        Example: newfile.txt or ../otherfolder/file.txt
                    </small>
                </div>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('operation')">Cancel</button>
                    <button type="submit" class="btn">Confirm</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal(type) {
            if (type === 'createFolder') {
                document.getElementById('createFolderModal').classList.add('active');
            } else if (type === 'createFile') {
                document.getElementById('createFileModal').classList.add('active');
            }
        }

        function closeModal(type) {
            document.getElementById(type + 'Modal').classList.remove('active');
        }

        function editFile(filename) {
            document.getElementById('editFileTitle').textContent = 'Edit File: ' + filename;
            document.getElementById('editFileNameInput').value = filename;
            document.getElementById('editFileContent').value = 'Loading...';
            document.getElementById('editFileModal').classList.add('active');

            const currentDirParam = "<?php echo urlencode(str_replace($baseDir, '', $currentDir)); ?>";
            fetch(`?dir=${currentDirParam}&get_content=${encodeURIComponent(filename)}`)
                .then(response => response.text())
                .then(data => {
                    document.getElementById('editFileContent').value = data;
                })
                .catch(error => {
                    document.getElementById('editFileContent').value = 'Error loading file content.';
                });
        }

        function renameItem(filename) {
            document.getElementById('renameSource').value = filename;
            document.getElementById('renameNewName').value = filename;
            document.getElementById('renameModal').classList.add('active');
        }

        function copyFile(filename) {
            document.getElementById('operationTitle').textContent = 'Copy File';
            document.getElementById('operationAction').value = 'copy';
            document.getElementById('operationSource').value = filename;
            document.getElementById('operationDestination').value = filename + '_copy';
            document.getElementById('operationModal').classList.add('active');
        }

        function moveFile(filename) {
            document.getElementById('operationTitle').textContent = 'Move File';
            document.getElementById('operationAction').value = 'move';
            document.getElementById('operationSource').value = filename;
            document.getElementById('operationDestination').value = filename;
            document.getElementById('operationModal').classList.add('active');
        }

        function deleteFile(filename) {
            if (confirm('Are you sure you want to delete: ' + filename + '?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="source" value="${filename.replace(/"/g, '&quot;')}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        function toggleSelectAll() {
            const checkboxes = document.querySelectorAll('.file-checkbox');
            const selectAll = document.getElementById('selectAll');
            checkboxes.forEach(cb => cb.checked = selectAll.checked);
        }

        function getSelected() {
            const checkboxes = document.querySelectorAll('.file-checkbox:checked');
            return Array.from(checkboxes).map(cb => cb.value);
        }

        function copySelected() {
            const selected = getSelected();
            if (selected.length === 0) {
                alert('Please select files to copy');
                return;
            }
            const dest = prompt('Enter destination path:');
            if (dest) {
                selected.forEach(file => {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = `
                        <input type="hidden" name="action" value="copy">
                        <input type="hidden" name="source" value="${file.replace(/"/g, '&quot;')}">
                        <input type="hidden" name="destination" value="${dest.replace(/"/g, '&quot;')}/${file.replace(/"/g, '&quot;')}">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                });
            }
        }

        function moveSelected() {
            const selected = getSelected();
            if (selected.length === 0) {
                alert('Please select files to move');
                return;
            }
            const dest = prompt('Enter destination path:');
            if (dest) {
                selected.forEach(file => {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = `
                        <input type="hidden" name="action" value="move">
                        <input type="hidden" name="source" value="${file.replace(/"/g, '&quot;')}">
                        <input type="hidden" name="destination" value="${dest.replace(/"/g, '&quot;')}/${file.replace(/"/g, '&quot;')}">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                });
            }
        }

        function deleteSelected() {
            const selected = getSelected();
            if (selected.length === 0) {
                alert('Please select files to delete');
                return;
            }
            if (confirm(`Are you sure you want to delete ${selected.length} file(s)?`)) {
                selected.forEach(file => {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.innerHTML = `
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="source" value="${file.replace(/"/g, '&quot;')}">
                    `;
                    document.body.appendChild(form);
                    form.submit();
                });
            }
        }

        window.onclick = function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.classList.remove('active');
            }
        }
    </script>
</body>
</html>