<?php
namespace Validators;

use Src\Validator\AbstractValidator;

final class PhotoValidator extends AbstractValidator
{
    public const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    protected string $message = 'Выберите изображение JPEG или PNG размером не более 2 МБ';

    public function rule(): bool
    {
        $file = $this->value;
        return $file === null || ($file['error'] ?? null) === UPLOAD_ERR_NO_FILE
            || (($file['error'] ?? null) === UPLOAD_ERR_OK
                && is_string($file['tmp_name'] ?? null) && is_uploaded_file($file['tmp_name'])
                && is_int($file['size']) && $file['size'] > 0 && $file['size'] <= 2 * 1024 * 1024
                && isset(self::TYPES[(new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name'])])
                && @getimagesize($file['tmp_name']) !== false);
    }
}
