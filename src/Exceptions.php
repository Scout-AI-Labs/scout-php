<?php

declare(strict_types=1);

namespace Scout;

/**
 * Base class for every error raised by the SDK. Carries the HTTP status,
 * parsed body, request id, and machine-readable code when available.
 */
class ScoutException extends \Exception
{
    public ?int $status;
    public ?string $requestId;
    /** @var mixed */
    public $body;
    /** Machine-readable error code from the body (named errorCode because the
     *  base \Exception already owns an int $code). */
    public ?string $errorCode;
    /** @var array<string,string> */
    public array $headers;

    /**
     * @param mixed $body
     * @param array<string,string> $headers
     */
    public function __construct(
        string $message,
        ?int $status = null,
        ?string $requestId = null,
        $body = null,
        ?string $errorCode = null,
        array $headers = []
    ) {
        parent::__construct($message);
        $this->status = $status;
        $this->requestId = $requestId;
        $this->body = $body;
        $this->errorCode = $errorCode;
        $this->headers = $headers;
    }
}

/** No HTTP response was received (DNS, refused connection, reset). */
class ConnectionException extends ScoutException {}

/** The request exceeded the configured timeout before a response arrived. */
class TimeoutException extends ConnectionException {}

/** Base for every error carrying an HTTP status from the API. */
class ApiException extends ScoutException {}

class BadRequestException extends ApiException {}          // 400
class AuthenticationException extends ApiException {}       // 401
class InsufficientCreditsException extends ApiException {}  // 402
class PermissionDeniedException extends ApiException {}     // 403
class NotFoundException extends ApiException {}             // 404
class ConflictException extends ApiException {}             // 409
class UnprocessableEntityException extends ApiException {}  // 422
class RateLimitException extends ApiException {}            // 429
class InternalServerException extends ApiException {}       // >=500

/**
 * Build the most specific ApiException for an HTTP status.
 *
 * @param mixed $body
 * @param array<string,string> $headers
 */
function apiExceptionFromStatus(
    int $status,
    string $message,
    ?string $requestId = null,
    $body = null,
    ?string $code = null,
    array $headers = []
): ApiException {
    $map = [
        400 => BadRequestException::class,
        401 => AuthenticationException::class,
        402 => InsufficientCreditsException::class,
        403 => PermissionDeniedException::class,
        404 => NotFoundException::class,
        409 => ConflictException::class,
        422 => UnprocessableEntityException::class,
        429 => RateLimitException::class,
    ];
    $class = $map[$status] ?? ($status >= 500 ? InternalServerException::class : BadRequestException::class);
    return new $class($message, $status, $requestId, $body, $code, $headers);
}
