<?php
require_once __DIR__ . '/../core/config.php';

class UploadClass
{
    private $imageTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    private $videoTypes = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/quicktime' => 'mov'
    ];

    private $documentTypes = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png'
    ];

    // Approved public upload destinations
    private $publicFolders = [
        'products',
        'pets',
        'gallery',
        'profiles', 'services', 'training', 'hero', 'team', 'promotions'
    ];

    // ==========================================
    // FILE VALIDATION
    // ==========================================

    public function hasFile($file)
    {
        return is_array($file)
            && isset($file['error'])
            && is_int($file['error'])
            && $file['error'] !== UPLOAD_ERR_NO_FILE;
    }

    private function validateFile(
        $file,
        $allowedTypes,
        $maxSize
    ) {
        if (
            !is_array($file) ||
            !isset($file['error'], $file['tmp_name']) ||
            !is_int($file['error']) ||
            !is_string($file['tmp_name'])
        ) {
            throw new InvalidArgumentException(
                'Invalid uploaded file.'
            );
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException(
                $this->getUploadError($file['error'])
            );
        }

        $temporaryPath = $file['tmp_name'];

        if (!is_uploaded_file($temporaryPath)) {
            throw new RuntimeException(
                'Invalid upload source.'
            );
        }

        $size = filesize($temporaryPath);

        if (
            $size === false ||
            $size <= 0 ||
            $size > $maxSize
        ) {
            throw new RuntimeException(
                'File exceeds the permitted size or is empty.'
            );
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);

        $mimeType = $finfo->file($temporaryPath);

        if (
            !$mimeType ||
            !isset($allowedTypes[$mimeType])
        ) {
            throw new RuntimeException(
                'This file type is not permitted.'
            );
        }

        // Check image dimensions and format
        if (strpos($mimeType, 'image/') === 0) {
            $imageInfo = @getimagesize($temporaryPath);

            if (
                !$imageInfo ||
                ($imageInfo['mime'] ?? '') !== $mimeType
            ) {
                throw new RuntimeException(
                    'The uploaded image is invalid.'
                );
            }

            if (
                $imageInfo[0] > 8000 ||
                $imageInfo[1] > 8000 ||
                $imageInfo[0] * $imageInfo[1] > 25000000
            ) {
                throw new RuntimeException(
                    'Image dimensions are too large.'
                );
            }
        }

        return [
            'temporary_path' => $temporaryPath,
            'mime_type' => $mimeType,
            'extension' => $allowedTypes[$mimeType],
            'size' => $size
        ];
    }

    private function getUploadError($error)
    {
        switch ($error) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                return 'The uploaded file is too large.';

            case UPLOAD_ERR_PARTIAL:
                return 'The file was only partially uploaded.';

            case UPLOAD_ERR_NO_FILE:
                return 'No file was selected.';

            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Upload temporary directory is unavailable.';

            case UPLOAD_ERR_CANT_WRITE:
                return 'The server could not save the file.';

            case UPLOAD_ERR_EXTENSION:
                return 'The upload was blocked by the server.';

            default:
                return 'File upload failed.';
        }
    }

    // ==========================================
    // DIRECTORY MANAGEMENT
    // ==========================================

    private function ensureDirectory(
        $directory,
        $private = false
    ) {
        if (is_link($directory)) {
            throw new RuntimeException(
                'Invalid upload directory.'
            );
        }

        if (!is_dir($directory)) {
            $permissions = $private ? 0700 : 0755;

            if (
                !mkdir($directory, $permissions, true) &&
                !is_dir($directory)
            ) {
                throw new RuntimeException(
                    'Could not create upload directory.'
                );
            }
        }

        if (!is_writable($directory)) {
            throw new RuntimeException(
                'Upload directory is not writable.'
            );
        }

        return $directory;
    }

    private function validatePublicFolder($folder)
    {
        if (!in_array(
            $folder,
            $this->publicFolders,
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid upload destination.'
            );
        }
    }

    private function getPrivateDirectory()
    {
        $root = $this->ensureDirectory(
            PRIVATE_UPLOAD_PATH,
            true
        );

        $resolved = realpath($root);

        $webRoot = realpath(
            $_SERVER['DOCUMENT_ROOT'] ?? ROOT_PATH
        );

        if (!$resolved || !$webRoot) {
            throw new RuntimeException(
                'Private storage could not be verified.'
            );
        }

        if (
            $resolved === $webRoot ||
            strpos(
                $resolved,
                $webRoot . DIRECTORY_SEPARATOR
            ) === 0
        ) {
            throw new RuntimeException(
                'Private storage must be outside the web root.'
            );
        }

        return $this->ensureDirectory(
            $resolved . '/prescriptions',
            true
        );
    }

    // ==========================================
    // SAVE FILE
    // ==========================================

    private function saveFile(
        $validated,
        $directory,
        $private = false
    ) {
        $filename = bin2hex(random_bytes(24))
            . '.'
            . $validated['extension'];

        $destination = $directory
            . DIRECTORY_SEPARATOR
            . $filename;

        if (!move_uploaded_file(
            $validated['temporary_path'],
            $destination
        )) {
            throw new RuntimeException(
                'Could not save uploaded file.'
            );
        }

        if (!chmod(
            $destination,
            $private ? 0600 : 0644
        )) {
            @unlink($destination);

            throw new RuntimeException(
                'Could not secure uploaded file.'
            );
        }

        return $filename;
    }

    // ==========================================
    // IMAGE UPLOADS
    // ==========================================

    public function uploadImage(
        $file,
        $folder = 'products'
    ) {
        $this->validatePublicFolder($folder);

        $validated = $this->validateFile(
            $file,
            $this->imageTypes,
            MAX_IMAGE_SIZE
        );

        $directory = $this->ensureDirectory(
            UPLOAD_PATH . '/' . $folder
        );

        $filename = $this->saveFile(
            $validated,
            $directory
        );

        return [
            'path' => 'uploads/'
                . $folder . '/' . $filename,

            'filename' => $filename,

            'mime_type' => $validated['mime_type'],

            'size' => $validated['size']
        ];
    }

    // ==========================================
    // VIDEO UPLOADS
    // ==========================================

    public function uploadVideo($file)
    {
        $validated = $this->validateFile(
            $file,
            $this->videoTypes,
            MAX_VIDEO_SIZE
        );

        $directory = $this->ensureDirectory(
            UPLOAD_PATH . '/gallery'
        );

        $filename = $this->saveFile(
            $validated,
            $directory
        );

        return [
            'path' => 'uploads/gallery/' . $filename,
            'filename' => $filename,
            'mime_type' => $validated['mime_type'],
            'size' => $validated['size']
        ];
    }

    // ==========================================
    // MULTIPLE IMAGE UPLOADS
    // ==========================================

    public function uploadMultipleImages(
        $files,
        $folder = 'products',
        $maximumFiles = 10
    ) {
        if (
            !is_array($files) ||
            !isset($files['name']) ||
            !is_array($files['name'])
        ) {
            throw new InvalidArgumentException(
                'Invalid multiple file upload.'
            );
        }

        $count = count($files['name']);

        if ($count > $maximumFiles) {
            throw new RuntimeException(
                'Too many files selected.'
            );
        }

        $uploaded = [];

        try {
            foreach ($files['name'] as $index => $name) {
                $file = [
                    'name' => $name,
                    'tmp_name' =>
                        $files['tmp_name'][$index] ?? null,
                    'error' =>
                        $files['error'][$index] ?? null,
                    'size' =>
                        $files['size'][$index] ?? null,
                    'type' =>
                        $files['type'][$index] ?? null
                ];

                if (!$this->hasFile($file)) {
                    if (
                        $file['error'] === UPLOAD_ERR_NO_FILE
                    ) {
                        continue;
                    }

                    throw new RuntimeException(
                        'Invalid file upload entry.'
                    );
                }

                $uploaded[] = $this->uploadImage(
                    $file,
                    $folder
                );
            }

            return $uploaded;

        } catch (Throwable $e) {
            foreach ($uploaded as $record) {
                $this->deletePublicFile(
                    $record['path']
                );
            }

            throw $e;
        }
    }

    // ==========================================
    // PRIVATE PRESCRIPTION DOCUMENTS
    // ==========================================

    public function uploadPrescription($file)
    {
        $validated = $this->validateFile(
            $file,
            $this->documentTypes,
            MAX_DOCUMENT_SIZE
        );

        $directory = $this->getPrivateDirectory();

        $filename = $this->saveFile(
            $validated,
            $directory,
            true
        );

        return [
            'path' => 'prescriptions/' . $filename,
            'filename' => $filename,
            'mime_type' => $validated['mime_type'],
            'size' => $validated['size']
        ];
    }

    // Resolve a private file after the controller
    // has verified the user's authorization.
    public function resolvePrescription($path)
    {
        if (
            !is_string($path) ||
            !preg_match(
                '#^prescriptions/[a-f0-9]{48}\.(pdf|jpg|png)$#D',
                $path
            )
        ) {
            return null;
        }

        $directory = $this->getPrivateDirectory();

        $candidate = $directory . '/' . basename($path);

        if (is_link($candidate)) {
            return null;
        }

        $resolved = realpath($candidate);

        if (
            !$resolved ||
            dirname($resolved) !== realpath($directory) ||
            !is_file($resolved)
        ) {
            return null;
        }

        return $resolved;
    }

    public function deletePrescription($path)
    {
        $resolved = $this->resolvePrescription($path);

        if ($resolved === null) {
            return false;
        }

        return unlink($resolved);
    }

    // ==========================================
    // PUBLIC FILE MANAGEMENT
    // ==========================================

    private function resolvePublicFile($path)
    {
        if (
            !is_string($path) ||
            !preg_match(
                '#^uploads/(products|pets|gallery|profiles)/'
                . '[a-f0-9]{48}\.(jpg|png|webp|mp4|webm|mov)$#D',
                $path
            )
        ) {
            return null;
        }

        $candidate = ROOT_PATH . '/' . $path;

        if (is_link($candidate)) {
            return null;
        }

        $resolved = realpath($candidate);
        $uploadRoot = realpath(UPLOAD_PATH);

        if (
            !$resolved ||
            !$uploadRoot ||
            strpos(
                $resolved,
                $uploadRoot . DIRECTORY_SEPARATOR
            ) !== 0 ||
            !is_file($resolved)
        ) {
            return null;
        }

        return $resolved;
    }

    public function fileExists($path)
    {
        return $this->resolvePublicFile($path) !== null;
    }

    public function deletePublicFile($path)
    {
        $resolved = $this->resolvePublicFile($path);

        if ($resolved === null) {
            return false;
        }

        return unlink($resolved);
    }

    public function getPublicUrl($path)
    {
        if ($this->resolvePublicFile($path) === null) {
            return null;
        }

        return BASE_URL . '/' . $path;
    }

    public function formatFileSize($bytes)
    {
        if ($bytes >= 1024 * 1024) {
            return round(
                $bytes / (1024 * 1024),
                2
            ) . ' MB';
        }

        if ($bytes >= 1024) {
            return round(
                $bytes / 1024,
                2
            ) . ' KB';
        }

        return $bytes . ' B';
    }
}

