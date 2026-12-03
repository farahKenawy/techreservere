<?php

namespace App\Domain\Account\Service;

class AccountSettingsValidationService
{
    public function normalizePersonName(string $value): string
    {
        return preg_replace('/\s+/', ' ', trim($value)) ?? trim($value);
    }

    public function normalizeEmailForConfirmation(string $emailAddress): string
    {
        $normalizedEmailAddress = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}\s]+/u', '', $emailAddress) ?? $emailAddress;
        return strtolower(trim($normalizedEmailAddress));
    }

    // ===== AI MODIFIED: validateEditableAccountSettings =====
    public function validateEditableAccountSettings(
        string $firstName,
        string $lastName,
        string $contactNumber,
        ?string $profilePhotoData,
        string $profilePhotoName = ''
    ): ?string {
        if ($firstName === '' || $lastName === '' || $contactNumber === '') {
            return 'First name, last name, and phone number are required.';
        }

        if (!$this->isValidPersonName($firstName) || !$this->isValidPersonName($lastName)) {
            return 'First name and last name must contain letters and spaces only, with at least 2 characters each.';
        }

        if (preg_match('/^9\d{9}$/', $contactNumber) !== 1) {
            return 'Phone number must be 10 digits and begin with 9.';
        }

        if ($profilePhotoData !== null && $profilePhotoData !== '') {
            $profilePhotoExtension = strtolower(pathinfo($profilePhotoName, PATHINFO_EXTENSION));
            if ($profilePhotoName !== '' && !in_array($profilePhotoExtension, ['jpg', 'jpeg', 'png'], true)) {
                return 'Profile photo must be a .jpg, .jpeg, or .png image.';
            }

            $profilePhotoValidationError = $this->validateProfilePhotoDataUrl($profilePhotoData, $profilePhotoExtension);
            if ($profilePhotoValidationError !== null) {
                return $profilePhotoValidationError;
            }
        }

        return null;
    }

    private function isValidPersonName(string $value): bool
    {
        return mb_strlen($value) >= 2 && preg_match('/^[A-Za-z]+(?: [A-Za-z]+)*$/', $value) === 1;
    }

    // ===== AI MODIFIED: validateProfilePhotoDataUrl =====
    private function validateProfilePhotoDataUrl(string $profilePhotoData, string $profilePhotoExtension): ?string
    {
        if (preg_match('/^data:image\/(jpeg|png);base64,([A-Za-z0-9+\/=\r\n]+)$/i', $profilePhotoData, $matches) !== 1) {
            return 'Profile photo must contain valid JPEG or PNG image data.';
        }

        $imageFormat = strtolower($matches[1]);
        $base64Data = preg_replace('/\s+/', '', $matches[2]) ?? $matches[2];
        $binaryData = base64_decode($base64Data, true);

        if ($binaryData === false) {
            return 'Profile photo must contain valid JPEG or PNG image data.';
        }

        if (strlen($binaryData) > 5 * 1024 * 1024) {
            return 'Profile photo must be 5 MB or smaller.';
        }

        if (in_array($profilePhotoExtension, ['jpg', 'jpeg'], true) && $imageFormat !== 'jpeg') {
            return 'Profile photo file extension does not match its image format.';
        }

        if ($profilePhotoExtension === 'png' && $imageFormat !== 'png') {
            return 'Profile photo file extension does not match its image format.';
        }

        $hasValidImageSignature = $imageFormat === 'png'
            ? str_starts_with($binaryData, "\x89PNG\r\n\x1A\n")
            : str_starts_with($binaryData, "\xFF\xD8\xFF");

        return $hasValidImageSignature ? null : 'Selected file is not a valid JPEG or PNG image.';
    }
}
