<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\ValidationException;
use App\Core\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    /** @param array<string, mixed> $data  @param array<string, mixed> $rules */
    private function errors(array $data, array $rules, array $files = []): array
    {
        return Validator::make($data, $rules, [], [], $files)->errors();
    }

    public function testRequiredFailsOnEmptyAndWhitespace(): void
    {
        self::assertSame(['title' => 'Title is required.'], $this->errors(['title' => '   '], ['title' => 'required']));
        self::assertSame(['title' => 'Title is required.'], $this->errors([], ['title' => 'required']));
        self::assertSame([], $this->errors(['title' => 'Leak'], ['title' => 'required']));
    }

    public function testOptionalEmptyFieldSkipsOtherRules(): void
    {
        self::assertSame([], $this->errors(['budget_egp' => ''], ['budget_egp' => 'nullable|integer|between:0,100000']));
        self::assertSame([], $this->errors(['district' => ''], ['district' => 'max_length:5']));
    }

    public function testEmail(): void
    {
        self::assertArrayHasKey('email', $this->errors(['email' => 'not-an-email'], ['email' => 'required|email']));
        self::assertSame([], $this->errors(['email' => 'sara@example.com'], ['email' => 'required|email']));
    }

    /** @dataProvider phoneProvider */
    public function testEgyptianPhone(string $phone, bool $valid): void
    {
        $errors = $this->errors(['phone' => $phone], ['phone' => 'egyptian_phone']);
        self::assertSame($valid, $errors === [], $phone);
    }

    /** @return array<string, array{string, bool}> */
    public function phoneProvider(): array
    {
        return [
            'valid vodafone' => ['01012345678', true],
            'valid we'       => ['01512345678', true],
            'too short'      => ['0101234567', false],
            'too long'       => ['010123456789', false],
            'wrong prefix'   => ['02012345678', false],
            'letters'        => ['01O12345678', false],
            'with plus'      => ['+201012345678', false],
        ];
    }

    /** @dataProvider passwordProvider */
    public function testPasswordStrengthMessages(string $password, ?string $expected): void
    {
        self::assertSame($expected, Validator::passwordStrengthError($password));
    }

    /** @return array<string, array{string, ?string}> */
    public function passwordProvider(): array
    {
        return [
            'short'      => ['Ab1@', 'Password must be at least 8 characters long.'],
            'no upper'   => ['admin@1234', 'Password must contain at least one uppercase letter (A-Z).'],
            'no lower'   => ['ADMIN@1234', 'Password must contain at least one lowercase letter (a-z).'],
            'no digit'   => ['Admin@abcd', 'Password must contain at least one digit (0-9).'],
            'no special' => ['Admin12345', 'Password must contain at least one special character (e.g. @, #, !, $).'],
            'strong'     => ['Admin@1234', null],
        ];
    }

    public function testPasswordIsNotTrimmed(): void
    {
        $errors = $this->errors(
            ['password' => ' Admin@1234', 'confirm_password' => 'Admin@1234'],
            ['password' => 'required|password', 'confirm_password' => 'required|same:password']
        );
        self::assertSame(['confirm_password' => 'Confirm password does not match.'], $errors);
    }

    public function testPersonNameAllowsArabicAndRejectsDigits(): void
    {
        self::assertNull(Validator::personNameError('سارة أحمد'));
        self::assertNull(Validator::personNameError("Mahmoud El-Sayed O'Neil"));
        self::assertSame('Full name may only contain letters, spaces, hyphens, and periods.', Validator::personNameError('Sara 2'));
        self::assertSame('Full name must be at least 2 characters long.', Validator::personNameError('S'));
    }

    public function testLengthRulesCountMultibyteCharacters(): void
    {
        self::assertSame([], $this->errors(['title' => str_repeat('ب', 150)], ['title' => 'max_length:150']));
        self::assertSame(
            ['title' => 'Title must not exceed 150 characters.'],
            $this->errors(['title' => str_repeat('ب', 151)], ['title' => 'max_length:150'])
        );
        self::assertSame(
            ['description' => 'Description must be at least 20 characters.'],
            $this->errors(['description' => 'Too short'], ['description' => 'min_length:20'])
        );
    }

    public function testNumericRangeRules(): void
    {
        self::assertSame(
            ['experience_years' => 'Experience years must be between 0 and 60.'],
            $this->errors(['experience_years' => '61'], ['experience_years' => 'integer|between:0,60'])
        );
        self::assertSame([], $this->errors(['experience_years' => '60'], ['experience_years' => 'integer|between:0,60']));
        self::assertArrayHasKey('price', $this->errors(['price' => '0'], ['price' => 'numeric|min:1']));
        self::assertArrayHasKey('price', $this->errors(['price' => '100001'], ['price' => 'numeric|max:100000']));
        self::assertArrayHasKey('price', $this->errors(['price' => '12.5'], ['price' => 'integer']));
        self::assertArrayHasKey('price', $this->errors(['price' => 'abc'], ['price' => 'numeric']));
    }

    public function testInRuleAcceptsValuesWithSpaces(): void
    {
        $rules = ['urgency' => 'required|in:Emergency,Today,Within 3 days,Flexible'];

        self::assertSame([], $this->errors(['urgency' => 'Within 3 days'], $rules));
        self::assertSame(['urgency' => 'Please select a valid urgency.'], $this->errors(['urgency' => 'Tomorrow'], $rules));
    }

    public function testClosureRuleForUniqueness(): void
    {
        $taken = ['sara@example.com'];
        $unique = static fn (string $value): ?string => in_array($value, $taken, true) ? 'This email is already registered on the platform.' : null;

        self::assertSame(
            ['email' => 'This email is already registered on the platform.'],
            $this->errors(['email' => 'sara@example.com'], ['email' => ['required', 'email', $unique]])
        );
        self::assertSame([], $this->errors(['email' => 'new@example.com'], ['email' => ['required', 'email', $unique]]));
    }

    public function testOnlyFirstErrorPerFieldIsReported(): void
    {
        $errors = $this->errors(['email' => ''], ['email' => 'required|email|max_length:191']);
        self::assertSame(['email' => 'Email is required.'], $errors);
    }

    public function testCustomLabelsAndMessages(): void
    {
        $validator = Validator::make(
            ['confirm_password' => 'x', 'password' => 'y'],
            ['confirm_password' => 'same:password', 'cat_name' => 'required'],
            ['cat_name' => 'Category name'],
            ['confirm_password.same' => 'Passwords do not match.']
        );
        self::assertSame([
            'confirm_password' => 'Passwords do not match.',
            'cat_name' => 'Category name is required.',
        ], $validator->errors());
    }

    public function testThrowIfFailedCarriesErrorsAndSafeOldInput(): void
    {
        $validator = Validator::make(
            ['email' => 'bad', 'password' => 'Secret@123', '_csrf_token' => 'abc', 'full_name' => 'Sara'],
            ['email' => 'email']
        );
        try {
            $validator->throwIfFailed();
            self::fail('Expected ValidationException');
        } catch (ValidationException $e) {
            self::assertSame(['email' => 'Please enter a valid email address.'], $e->errors());
            self::assertSame(['email' => 'bad', 'full_name' => 'Sara'], $e->oldInput());
        }
    }

    public function testImageRulesCheckRealMimeTypeAndSize(): void
    {
        $png = tempnam(sys_get_temp_dir(), 'hf');
        // 1x1 transparent PNG
        file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));
        $text = tempnam(sys_get_temp_dir(), 'hf');
        file_put_contents($text, '<?php echo "not an image";');

        $files = ['photos' => [
            'name' => ['ok.png', 'evil.png'],
            'type' => ['image/png', 'image/png'],
            'tmp_name' => [$png, $text],
            'error' => [UPLOAD_ERR_OK, UPLOAD_ERR_OK],
            'size' => [filesize($png), filesize($text)],
        ]];
        $rules = ['photos' => 'max_files:3|image|max_file_size:5120'];

        self::assertSame(['photos' => 'Only JPG, PNG or WebP images are allowed.'], $this->errors([], $rules, $files));

        $files['photos']['tmp_name'][1] = $png;
        $files['photos']['size'][1] = 6 * 1024 * 1024;
        self::assertSame(['photos' => 'Each file must be 5 MB or smaller.'], $this->errors([], $rules, $files));

        unlink($png);
        unlink($text);
    }

    public function testMaxFilesAndEmptyUploadSlots(): void
    {
        $entry = [
            'name' => ['', ''], 'type' => ['', ''], 'tmp_name' => ['', ''],
            'error' => [UPLOAD_ERR_NO_FILE, UPLOAD_ERR_NO_FILE], 'size' => [0, 0],
        ];
        self::assertSame([], Validator::normalizeFiles($entry));
        self::assertSame([], $this->errors([], ['photos' => 'max_files:3|image'], ['photos' => $entry]));

        $four = [
            'name' => ['a', 'b', 'c', 'd'], 'type' => array_fill(0, 4, 'image/png'), 'tmp_name' => array_fill(0, 4, 'x'),
            'error' => array_fill(0, 4, UPLOAD_ERR_OK), 'size' => array_fill(0, 4, 10),
        ];
        self::assertSame(['photos' => 'You can upload at most 3 files.'], $this->errors([], ['photos' => 'max_files:3'], ['photos' => $four]));
    }

    /** Checkpoint 8: the header must parse as a real image of sane size; PHP size errors are explained. */
    public function testImageHeaderDimensionsAndUploadErrors(): void
    {
        $png = static fn (int $w, int $h): string => "\x89PNG\r\n\x1a\n" . pack('N', 13) . 'IHDR' . pack('NN', $w, $h)
            . "\x08\x02\x00\x00\x00" . pack('N', crc32('IHDR' . pack('NN', $w, $h) . "\x08\x02\x00\x00\x00"));
        $broken = tempnam(sys_get_temp_dir(), 'hf');
        file_put_contents($broken, $png(0, 0)); // looks like a PNG to finfo, but has no pixels
        $huge = tempnam(sys_get_temp_dir(), 'hf');
        file_put_contents($huge, $png(9000, 9000));
        $fine = tempnam(sys_get_temp_dir(), 'hf');
        file_put_contents($fine, $png(1200, 800));
        $rules = ['photos' => 'image'];
        $one = static fn (string $path, int $error = UPLOAD_ERR_OK): array => ['photos' => [
            'name' => ['p.png'], 'type' => ['image/png'], 'tmp_name' => [$path], 'error' => [$error], 'size' => [100],
        ]];

        try {
            self::assertSame(['photos' => 'One of the files is not a valid image.'], $this->errors([], $rules, $one($broken)));
            self::assertSame(['photos' => 'Images may be at most 8000 × 8000 pixels.'], $this->errors([], $rules, $one($huge)));
            self::assertSame([], $this->errors([], $rules, $one($fine)));
            self::assertSame(
                ['photos' => 'One of the files is too large. Each photo must be 5 MB or smaller.'],
                $this->errors([], $rules, $one('', UPLOAD_ERR_INI_SIZE))
            );
        } finally {
            unlink($broken);
            unlink($huge);
            unlink($fine);
        }
    }

    public function testUnknownRuleThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Validator::make(['x' => '1'], ['x' => 'no_such_rule']);
    }

    public function testOptionalIdPhotosRulesAcceptOneOrTwoImagesAndRejectMoreOrNonImages(): void
    {
        $pngData = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='
        );
        $img1 = (string) tempnam(sys_get_temp_dir(), 'hfid1');
        $img2 = (string) tempnam(sys_get_temp_dir(), 'hfid2');
        $txt = (string) tempnam(sys_get_temp_dir(), 'hfidtxt');
        file_put_contents($img1, $pngData);
        file_put_contents($img2, $pngData);
        file_put_contents($txt, 'plain text');

        $rules = ['id_photos' => ['nullable', 'max_files:2', 'image', 'max_file_size:5120']];

        try {
            self::assertSame([], $this->errors([], $rules, []));
            self::assertSame([], $this->errors([], $rules, ['id_photos' => [
                'name'     => ['front.png'],
                'type'     => ['image/png'],
                'tmp_name' => [$img1],
                'error'    => [UPLOAD_ERR_OK],
                'size'     => [filesize($img1)],
            ]]));
            self::assertSame([], $this->errors([], $rules, ['id_photos' => [
                'name'     => ['front.png', 'back.png'],
                'type'     => ['image/png', 'image/png'],
                'tmp_name' => [$img1, $img2],
                'error'    => [UPLOAD_ERR_OK, UPLOAD_ERR_OK],
                'size'     => [filesize($img1), filesize($img2)],
            ]]));
            self::assertSame(
                ['id_photos' => 'You can upload at most 2 files.'],
                $this->errors([], $rules, ['id_photos' => [
                    'name'     => ['1.png', '2.png', '3.png'],
                    'type'     => ['image/png', 'image/png', 'image/png'],
                    'tmp_name' => [$img1, $img2, $img1],
                    'error'    => [UPLOAD_ERR_OK, UPLOAD_ERR_OK, UPLOAD_ERR_OK],
                    'size'     => [100, 100, 100],
                ]])
            );
            self::assertSame(
                ['id_photos' => 'Only JPG, PNG or WebP images are allowed.'],
                $this->errors([], $rules, ['id_photos' => [
                    'name'     => ['fake.jpg'],
                    'type'     => ['image/jpeg'],
                    'tmp_name' => [$txt],
                    'error'    => [UPLOAD_ERR_OK],
                    'size'     => [filesize($txt)],
                ]])
            );
        } finally {
            unlink($img1);
            unlink($img2);
            unlink($txt);
        }
    }
}
