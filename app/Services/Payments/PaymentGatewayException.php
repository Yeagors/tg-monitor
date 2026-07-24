<?php

declare(strict_types=1);

namespace App\Services\Payments;

use RuntimeException;

/**
 * Ошибка на стороне платёжного шлюза (креды/ответ провайдера).
 */
final class PaymentGatewayException extends RuntimeException {}
