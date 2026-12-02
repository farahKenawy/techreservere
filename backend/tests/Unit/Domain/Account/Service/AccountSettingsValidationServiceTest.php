<?php

namespace App\Tests\Unit\Domain\Account\Service;

use App\Domain\Account\Service\AccountSettingsValidationService;
use PHPUnit\Framework\TestCase;

// ===== AI MODIFIED TEST: Account Profile Photo Validation =====
// Purpose: Validate profile photo formats accepted by account updates.
// Scope: AccountSettingsValidationService profile photo validation.
// Covers:
// 1. Accept supported formats up to the configured photo size limit.
// 2. Reject unsupported, mismatched, invalid, and oversized photos.
class AccountSettingsValidationServiceTest extends TestCase
{
    public function testAcceptsSupportedProfilePhotoFormats(): void
    {
        $validationService = new AccountSettingsValidationService();
        $validProfilePhotos = [
            [
                'filename' => 'profile.jpg',
                'dataUrl' => 'data:image/jpeg;base64,' . base64_encode("\xFF\xD8\xFF\xD9"),
            ],
            [
                'filename' => 'profile.jpeg',
                'dataUrl' => 'data:image/jpeg;base64,' . base64_encode("\xFF\xD8\xFF\xD9"),
            ],
            [
                'filename' => 'profile.png',
                'dataUrl' => 'data:image/png;base64,' . base64_encode("\x89PNG\r\n\x1A\n"),
            ],
        ];

        foreach ($validProfilePhotos as $profilePhoto) {
            $validationError = $validationService->validateEditableAccountSettings(
                'Sean',
                'Mojica',
                '9213123123',
                $profilePhoto['dataUrl'],
                $profilePhoto['filename']
            );

            $this->assertNull($validationError);
        }
    }

    public function testRejectsUnsupportedAndMismatchedProfilePhotoFormats(): void
    {
        $validationService = new AccountSettingsValidationService();
        $pngDataUrl = 'data:image/png;base64,' . base64_encode("\x89PNG\r\n\x1A\n");

        $unsupportedPhotoError = $validationService->validateEditableAccountSettings(
            'Sean',
            'Mojica',
            '9213123123',
            $pngDataUrl,
            'profile.gif'
        );
        $mismatchedPhotoError = $validationService->validateEditableAccountSettings(
            'Sean',
            'Mojica',
            '9213123123',
            $pngDataUrl,
            'profile.jpeg'
        );

        $this->assertSame('Profile photo must be a .jpg, .jpeg, or .png image.', $unsupportedPhotoError);
        $this->assertSame('Profile photo file extension does not match its image format.', $mismatchedPhotoError);
    }

    public function testAcceptsProfilePhotoAtFiveMegabyteLimit(): void
    {
        $validationService = new AccountSettingsValidationService();
        $jpegBytes = "\xFF\xD8\xFF" . str_repeat('a', 5 * 1024 * 1024 - 3);
        $jpegDataUrl = 'data:image/jpeg;base64,' . base64_encode($jpegBytes);

        $validationError = $validationService->validateEditableAccountSettings(
            'Sean',
            'Mojica',
            '9213123123',
            $jpegDataUrl,
            'profile.jpg'
        );

        $this->assertNull($validationError);
    }

    public function testReportsOversizedProfilePhotos(): void
    {
        $validationService = new AccountSettingsValidationService();
        $oversizedJpegDataUrl = 'data:image/jpeg;base64,' . base64_encode(
            "\xFF\xD8\xFF" . str_repeat('a', 5 * 1024 * 1024 - 2)
        );

        $validationError = $validationService->validateEditableAccountSettings(
            'Sean',
            'Mojica',
            '9213123123',
            $oversizedJpegDataUrl,
            'profile.jpg'
        );

        $this->assertSame('Profile photo must be 5 MB or smaller.', $validationError);
    }

    public function testReportsInvalidImageSignatures(): void
    {
        $validationService = new AccountSettingsValidationService();
        $invalidJpegDataUrl = 'data:image/jpeg;base64,' . base64_encode('not a jpeg');

        $validationError = $validationService->validateEditableAccountSettings(
            'Sean',
            'Mojica',
            '9213123123',
            $invalidJpegDataUrl,
            'profile.jpg'
        );

        $this->assertSame('Selected file is not a valid JPEG or PNG image.', $validationError);
    }
}
