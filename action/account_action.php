<?php
class AccountAction
{
    private $users;
    private $uploads;
    private $notifications;

    public function __construct()
    {
        $this->users = new UserClass();
        $this->uploads = new UploadClass();
        $this->notifications = new NotificationClass();
    }

    public function updateProfile($userId, $data)
    {
        $name = trim($data['name'] ?? '');
        $phone = trim($data['phone'] ?? '');

        if ($name === '' || mb_strlen($name) > 150) {
            return [
                'success' => false,
                'message' => 'Enter a valid full name.'
            ];
        }

        if (
            $phone !== '' &&
            !preg_match('/^\+?[0-9]{9,15}$/D', $phone)
        ) {
            return [
                'success' => false,
                'message' => 'Enter a valid phone number.'
            ];
        }

        $this->users->updateProfile(
            $userId,
            $name,
            $phone ?: null
        );

        Auth::validateSession();

        return [
            'success' => true,
            'message' => 'Profile updated successfully.'
        ];
    }

    public function updateProfileImage($userId, $file)
    {
        $user = $this->users->findById($userId);

        if (!$user) {
            throw new RuntimeException(
                'Account not found.'
            );
        }

        if (!$this->uploads->hasFile($file)) {
            return [
                'success' => false,
                'message' => 'Select an image to upload.'
            ];
        }

        $uploaded = $this->uploads->uploadImage(
            $file,
            'profiles'
        );

        try {
            $this->users->updateProfileImage(
                $userId,
                $uploaded['path']
            );

        } catch (Throwable $e) {
            $this->uploads->deletePublicFile(
                $uploaded['path']
            );

            throw $e;
        }

        $oldImage = $user['profile_image'] ?? '';

        if (
            $oldImage !== '' &&
            strpos($oldImage, 'uploads/profiles/') === 0
        ) {
            $this->uploads->deletePublicFile($oldImage);
        }

        return [
            'success' => true,
            'message' => 'Profile picture updated.',
            'image' => $uploaded['path']
        ];
    }

    public function removeProfileImage($userId)
    {
        $user = $this->users->findById($userId);

        if (!$user) {
            return [
                'success' => false,
                'message' => 'Account not found.'
            ];
        }

        $this->users->updateProfileImage(
            $userId,
            null
        );

        $oldImage = $user['profile_image'] ?? '';

        if (
            $oldImage !== '' &&
            strpos($oldImage, 'uploads/profiles/') === 0
        ) {
            $this->uploads->deletePublicFile($oldImage);
        }

        return [
            'success' => true,
            'message' => 'Profile picture removed.'
        ];
    }

    public function markNotificationRead(
        $userId,
        $notificationId
    ) {
        $success = $this->notifications->markRead(
            $userId,
            $notificationId
        );

        return [
            'success' => $success,
            'unread_count' =>
                $this->notifications->countUnread($userId)
        ];
    }

    public function markNotificationUnread(
        $userId,
        $notificationId
    ) {
        $success = $this->notifications->markUnread(
            $userId,
            $notificationId
        );

        return [
            'success' => $success,
            'unread_count' =>
                $this->notifications->countUnread($userId)
        ];
    }

    public function markAllNotificationsRead($userId)
    {
        $updated = $this->notifications->markAllRead(
            $userId
        );

        return [
            'success' => true,
            'updated' => $updated,
            'unread_count' =>
                $this->notifications->countUnread($userId)
        ];
    }

    public function deleteNotification(
        $userId,
        $notificationId
    ) {
        return [
            'success' => $this->notifications->delete(
                $userId,
                $notificationId
            ),
            'unread_count' =>
                $this->notifications->countUnread($userId)
        ];
    }

    public function deleteReadNotifications($userId)
    {
        return [
            'success' => true,
            'deleted' =>
                $this->notifications->deleteAllRead($userId)
        ];
    }
}
