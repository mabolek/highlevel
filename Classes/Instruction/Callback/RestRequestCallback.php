<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction\Callback;

use GuzzleHttp\RequestOptions;
use Mabolek\Highlevel\Instruction\InstructionRuntimeException;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\Exception\MissingArrayPathException;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * A callback class that makes a REST request, sending the provided string to a given URL and returning a string from
 * the response.
 *
 * During invocation, $this->getInvokedValue contains the value passed to the callback.
 *
 * @phpstan-ignore complexity.classLike
 */
class RestRequestCallback extends GenericStringToStringCallback
{
    /**
     * @param string|mixed[]|\Closure|GenericToStringCallback $url The URL to send the request to.
     * @param string|\Closure|GenericToStringCallback $requestStructure The structure of the JSON data to send in the request. A dot-delimited string that is expanded to a multidimensional associative array. The invoked value is inserted as the value of the leaf key.
     * @param string|\Closure|GenericToStringCallback $responseValuePath A dot-delimited path to the value to return from the JSON response.
     * @param string|\Closure|GenericToStringCallback $httpMethod The HTTP method to use.
     * @param array<string, string>|\Closure():array<string, string>|GenericToStringCallback $headers The headers to send with the request as an associative array as used with Guzzle.
     * @param int|int[]|\Closure():int[]|GenericToArrayOfIntegersCallback $successResponse The HTTP status codes that indicate success. Used to determine whether to return $responseValue or trigger an exception with the $responseErrorMessage.
     * @param string|\Closure|GenericToStringCallback $errorMessagePath A dot-delimited path to the error message to return from the response. If the path does not exist or the string is empty, a generic message is used.
     * @param mixed[]|\Closure|GenericToArrayCallback $additionalRequestStructure A multidimensional array of additional data to send in the request. Is merged with the array generated from $requestStructure.
     */
    public function __construct(
        protected string|array|\Closure|GenericToStringCallback $url,
        protected string|\Closure|GenericToStringCallback $requestStructure = '',
        protected string|\Closure|GenericToStringCallback $responseValuePath = '',
        protected string|\Closure|GenericToStringCallback $httpMethod = 'GET',
        protected array|\Closure|GenericToStringCallback $headers = [],
        protected int|array|\Closure|GenericToArrayOfIntegersCallback $successResponse = [200, 201, 202],
        protected string|\Closure|GenericToStringCallback $errorMessagePath = '',
        protected array|\Closure|GenericToArrayCallback $additionalRequestStructure = [],
    ) {}

    public function __invoke(string $value): string
    {
        parent::__invoke($value);

        $requestOptions = $this->prepareRequestOptions();

        $response = GeneralUtility::makeInstance(RequestFactory::class)->request(
            $this->getUrl(),
            strtoupper($this->getHttpMethod()),
            $requestOptions
        );

        return $this->handleResponse($response);
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        $headers = $this->headers;

        /** @var array<string, string> $headers */
        array_walk_recursive($headers, function (mixed &$value): void {
            $value = (string)$this->forgivingBind($value)();
        });

        return $headers;
    }

    public function getUrl(): string
    {
        $urlParts = $this->url;

        if (!is_array($urlParts)) {
            $urlParts = [$urlParts];
        }

        $url = '';

        foreach ($urlParts as $urlPart) {
            $url .= $this->forgivingBind($urlPart)();
        }

        return $url;
    }

    public function getHttpMethod(): string
    {
        return $this->forgivingBind($this->httpMethod)();
    }

    public function getRequestStructure(): string
    {
        return $this->forgivingBind($this->requestStructure)();
    }

    public function getErrorMessagePath(): string
    {
        return $this->forgivingBind($this->errorMessagePath)();
    }

    public function getResponseValuePath(): string
    {
        return $this->forgivingBind($this->responseValuePath)();
    }

    /**
     * @return int[]
     */
    public function getSuccessResponses(): array
    {
        return (array)$this->forgivingBind($this->successResponse)();
    }

    /**
     * @return mixed[]
     */
    public function getAdditionalRequestStructure(): array
    {
        if (!is_array($this->additionalRequestStructure)) {
            return $this->forgivingBind($this->additionalRequestStructure)();
        }

        $additionalRequestStructure = $this->additionalRequestStructure;

        array_walk_recursive($additionalRequestStructure, function (mixed &$value): void {
            $value = $this->forgivingBind($value)();
        });

        return $additionalRequestStructure;
    }

    /**
     * @param mixed $jsonResponse
     * @return string
     */
    protected function toStringLiteral(mixed $jsonResponse): string
    {
        return match (gettype($jsonResponse)) {
            'string' => $jsonResponse,
            'boolean' => $jsonResponse ? 'true' : 'false',
            'integer', 'double' => (string)$jsonResponse,
            default => '',
        };
    }

    /**
     * @return mixed[]
     */
    protected function prepareRequestOptions(): array
    {
        $requestOptions = [
            RequestOptions::HEADERS => array_merge(
                // @phpstan-ignore-next-line offsetAccess.nonOffsetAccessible
                $GLOBALS['TYPO3_CONF_VARS']['HTTP']['headers'] ?? [],
                $this->getHeaders()
            ),
        ];

        $requestStructure = $this->getRequestStructure();
        $additionalRequestStructure = $this->getAdditionalRequestStructure();

        // Only send JSON data if the request method is GET or the request structure is provided.
        if (
            strtoupper($this->getHttpMethod()) !== 'GET'
            || !($requestStructure === '' || $additionalRequestStructure === [])
        ) {
            $requestDataArray = null;
            foreach (array_reverse(explode('.', $requestStructure)) as $key) {
                $requestDataArray = [$key => $requestDataArray ?? $this->getInvokedValue()];
            }

            ArrayUtility::mergeRecursiveWithOverrule($requestDataArray, $additionalRequestStructure);

            $requestOptions[RequestOptions::JSON] = $requestDataArray;
        }

        return $requestOptions;
    }

    /**
     * @param ResponseInterface $response
     * @return string
     * @phpstan-ignore complexity.functionLike
     */
    protected function handleResponse(ResponseInterface $response): string
    {
        $responseBody = (string)$response->getBody();
        $statusCode = $response->getStatusCode();
        $isSuccess = in_array($statusCode, $this->getSuccessResponses(), true);
        $responseValuePath = $this->getResponseValuePath();

        if ($isSuccess && $responseValuePath === '') {
            return $responseBody;
        }

        $jsonResponse = json_decode($responseBody, true, 512, JSON_THROW_ON_ERROR);

        if ($isSuccess) {
            if (!is_array($jsonResponse)) {
                return $this->toStringLiteral($jsonResponse);
            }

            try {
                return $this->toStringLiteral(
                    ArrayUtility::getValueByPath($jsonResponse, $responseValuePath, '.')
                );
            } catch (\RuntimeException|MissingArrayPathException) {
                return '';
            }
        }

        $errorMessagePath = $this->getErrorMessagePath();

        if ($errorMessagePath === '') {
            $responseErrorMessage = 'Request failed. (Status code: ' . $statusCode . ')';
        } elseif (!is_array($jsonResponse)) {
            $responseErrorMessage = $this->toStringLiteral($jsonResponse);
        } else {
            try {
                $responseErrorMessage = $this->toStringLiteral(
                    ArrayUtility::getValueByPath($jsonResponse, $errorMessagePath, '.')
                );
            } catch (MissingArrayPathException) {
                $responseErrorMessage = 'Request failed. No error message found at error message path. (Status code: ' . $statusCode . ')';
            }
        }

        if ($responseErrorMessage === '') {
            $responseErrorMessage = 'Request failed with empty error message. (Status code: ' . $statusCode . ')';
        }

        throw new InstructionRuntimeException(
            $responseErrorMessage,
            1752746698551
        );
    }
}
