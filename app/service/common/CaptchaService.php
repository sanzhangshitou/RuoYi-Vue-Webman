<?php

declare(strict_types=1);

namespace app\service\common;

use app\constant\CacheKey;
use app\service\system\ConfigService;
use app\support\RedisStore;
use RuntimeException;
use support\exception\BusinessException;

final class CaptchaService
{
    private const CHARACTERS = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';

    public function __construct(
        private readonly ConfigService $configService = new ConfigService(),
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->configService->isCaptchaEnabled();
    }

    /**
     * @return array{uuid: string, img: string}
     */
    public function generate(): array
    {
        $type = (string) config('ruoyi.captcha.type', 'math');
        if ($type === 'char') {
            $answer = $this->randomString(4);
            $display = $answer;
        } else {
            [$answer, $display] = $this->generateMathExpression();
        }

        $uuid = bin2hex(random_bytes(16));
        $this->writeCode($uuid, $answer);

        return [
            'uuid' => $uuid,
            'img' => $this->renderImage($display),
        ];
    }

    public function validate(string $code, string $uuid): void
    {
        if (!$this->isEnabled()) {
            return;
        }
        if ($uuid === '' || !preg_match('/^[a-f0-9]{32}$/', $uuid)) {
            throw new BusinessException('验证码已失效');
        }

        $key = CacheKey::CAPTCHA_CODE . $uuid;
        $captcha = RedisStore::get($key);
        RedisStore::delete($key);
        if ($captcha === null) {
            throw new BusinessException('验证码已失效');
        }
        if (!hash_equals($captcha, strtoupper(trim($code)))) {
            throw new BusinessException('验证码错误');
        }
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function generateMathExpression(): array
    {
        $left = random_int(0, 10);
        $right = random_int(0, 10);
        $operator = random_int(0, 2);

        if ($operator === 0) {
            $answer = $left * $right;
            return [(string) $answer, sprintf('%d*%d=?', $left, $right)];
        }
        if ($operator === 1) {
            if ($left !== 0 && $right % $left === 0) {
                $answer = intdiv($right, $left);
                return [(string) $answer, sprintf('%d/%d=?', $right, $left)];
            }
            return [(string) ($left + $right), sprintf('%d+%d=?', $left, $right)];
        }

        $max = max($left, $right);
        $min = min($left, $right);

        return [(string) ($max - $min), sprintf('%d-%d=?', $max, $min)];
    }

    private function randomString(int $length): string
    {
        $result = '';
        $maxIndex = strlen(self::CHARACTERS) - 1;
        for ($index = 0; $index < $length; $index++) {
            $result .= self::CHARACTERS[random_int(0, $maxIndex)];
        }

        return $result;
    }

    private function renderImage(string $display): string
    {
        $width = 160;
        $height = 60;
        $image = imagecreatetruecolor($width, $height);
        if ($image === false) {
            throw new RuntimeException('Unable to create captcha image');
        }

        $background = imagecolorallocate($image, 245, 247, 250);
        $border = imagecolorallocate($image, 105, 179, 90);
        $text = imagecolorallocate($image, 32, 64, 120);
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, $background);
        imagerectangle($image, 0, 0, $width - 1, $height - 1, $border);

        for ($line = 0; $line < 5; $line++) {
            $color = imagecolorallocate(
                $image,
                random_int(80, 210),
                random_int(80, 210),
                random_int(80, 210),
            );
            imageline(
                $image,
                random_int(0, $width),
                random_int(0, $height),
                random_int(0, $width),
                random_int(0, $height),
                $color,
            );
        }

        $characters = str_split($display);
        $textWidth = count($characters) * 9 + max(0, count($characters) - 1) * 10;
        $x = max(8, intdiv($width - $textWidth, 2));
        foreach ($characters as $character) {
            imagestring($image, 5, $x, random_int(18, 28), $character, $text);
            $x += 19;
        }

        ob_start();
        imagejpeg($image, null, 88);
        $imageData = ob_get_clean();

        if ($imageData === false) {
            throw new RuntimeException('Unable to encode captcha image');
        }

        return base64_encode($imageData);
    }

    private function writeCode(string $uuid, string $code): void
    {
        RedisStore::set(
            CacheKey::CAPTCHA_CODE . $uuid,
            strtoupper($code),
            (int) config('ruoyi.captcha.expiration_minutes', 2) * 60,
        );
    }
}
