<?php

namespace Tests\Unit;

use App\Rules\PasswordBytes;
use App\Support\Decimal;
use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    public function test_decimal_sum_and_format_keep_expected_units(): void
    {
        $this->assertSame('0.300', Decimal::sum(['0.1', '0.2']));
        $this->assertSame('1.234,125', Decimal::format('1234.125', 3));
        $this->assertSame('Rp 12.000', Decimal::money('12000'));
    }

    public function test_password_limit_counts_utf8_bytes_and_rejects_null(): void
    {
        $rule = new PasswordBytes;
        $errors = [];
        $fail = function (string $message) use (&$errors): void {
            $errors[] = $message;
        };
        $rule->validate('password', str_repeat('é', 36), $fail);
        $this->assertSame([], $errors);
        $rule->validate('password', str_repeat('é', 37), $fail);
        $rule->validate('password', "abc\0defgh", $fail);
        $this->assertCount(2,$errors);
    }
}
