<?php

namespace TenantCloud\JsonApi\Validation\Rules;

use Illuminate\Config\Repository;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;
use TenantCloud\JsonApi\JsonApiRegistry;
use Tests\JsonApiFieldsRuleTest;

/**
 * @see JsonApiFieldsRuleTest
 */
class JsonApiFieldsRule implements Rule
{
	private array $wrongFields = [];

	private string $errorType = '';

	public function __construct(private string $apiUrl) {}

	/**
	 * @param string $attribute
	 * @param mixed  $fields
	 */
	public function passes($attribute, $fields): bool
	{
		// fields[tag][]=name comes as an array: fail validation instead of a TypeError in explode().
		if (!is_string($fields)) {
			$this->wrongFields = [Str::afterLast($attribute, '.')];
			$this->errorType = 'fields format is';

			return false;
		}

		$schemaName = Str::afterLast($attribute, '.');

		$schema = app(JsonApiRegistry::class)->getSchema($schemaName);

		if (!$schema) {
			resolve(LoggerInterface::class)
				->debug('Wrong schema when retrieving json api fields', [
					'schema'            => $schemaName,
					'request_field_key' => $attribute,
					'route'             => $this->apiUrl,
				]);

			$this->wrongFields = [$schemaName];
			$this->errorType = 'schema';

			return !resolve(Repository::class)->get('json-api.strict_validation');
		}

		$availableFields = array_keys($schema->getAttributes());
		$requestedFields = explode(',', $fields);
		$this->wrongFields = array_diff($requestedFields, $availableFields);

		if ($this->wrongFields) {
			resolve(LoggerInterface::class)
				->debug('Wrong json api fields are requested', [
					'schema'       => $schemaName,
					'wrong_fields' => array_values($this->wrongFields),
					'route'        => $this->apiUrl,
				]);

			$this->errorType = 'fields';

			if (resolve(Repository::class)->get('json-api.strict_validation')) {
				return false;
			}
		}

		return true;
	}

	public function message(): string
	{
		return "The requested {$this->errorType} not valid: " . implode(', ', $this->wrongFields);
	}
}
