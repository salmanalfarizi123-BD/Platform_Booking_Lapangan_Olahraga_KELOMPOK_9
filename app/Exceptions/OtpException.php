<?php

namespace App\Exceptions;

use RuntimeException;

/** Kesalahan OTP yang aman ditampilkan ke pengguna (mis. terlalu sering meminta kode). */
class OtpException extends RuntimeException
{
}
