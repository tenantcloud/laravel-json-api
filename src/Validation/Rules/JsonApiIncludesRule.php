<?php

namespace TenantCloud\JsonApi\Validation\Rules;

use Illuminate\Contracts\Validation\Rule;
use Psr\Log\LoggerInterface;
use Tests\JsonApiIncludesRuleTest;

use function TenantCloud\JsonApi\array_filter_empty;

/**
 * @see JsonApiIncludesRuleTest
 */
class JsonApiIncludesRule implements Rule
{
	private array $wrongIncludes = [];

	private bool $notString = false;

	public function __construct(
		private array $availableIncludes,
		private string $apiUrl
	) {}

	/**
	 * @param string $attribute
	 * @param mixed  $include
	 */
	public function passes($attribute, $include): bool
	{
		// include[]=foo comes as an array: fail validation instead of a TypeError in explode().
		if (!is_string($include)) {
			$this->notString = true;

			return false;
		}

		$include = array_filter_empty(explode(',', $include));

		$validatedIncludes = array_intersect($this->availableIncludes, $include);

		$this->wrongIncludes = array_diff($include, $validatedIncludes);

		if ($this->wrongIncludes) {
			resolve(LoggerInterface::class)
				->debug('Wrong includes are requested', [
					'wrong_includes' => $this->wrongIncludes,
					'route'          => $this->apiUrl,
				]);

			return false;
		}

		return true;
	}

	public function message(): string
	{
		if ($this->notString) {
			return 'The requested includes must be a comma-separated string.';
		}

		return 'The requested includes are not valid: ' . implode(', ', $this->wrongIncludes);
	}
}
