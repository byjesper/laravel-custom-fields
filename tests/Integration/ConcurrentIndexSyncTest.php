<?php

use ByJesper\LaravelCustomFields\Models\CustomFieldDefinition;
use ByJesper\LaravelCustomFields\Models\CustomFieldIndexValue;
use ByJesper\LaravelCustomFields\Services\CustomFieldSyncService;
use ByJesper\LaravelCustomFields\Tests\Fixtures\Contact;
use ByJesper\LaravelCustomFields\Tests\Fixtures\Organization;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    if (! $this->usePostgresIntegrationDatabase()) {
        $this->markTestSkipped('PostgreSQL integration database is not configured.');
    }

    DB::statement('DROP TABLE IF EXISTS custom_field_index_values CASCADE');
    DB::statement('DROP TABLE IF EXISTS custom_field_definitions CASCADE');
    DB::statement('DROP TABLE IF EXISTS cf_test_contacts CASCADE');
    DB::statement('DROP TABLE IF EXISTS cf_test_organizations CASCADE');

    (include __DIR__.'/../../database/migrations/0001_01_01_000001_create_custom_field_definitions_table.php')->up();
    (include __DIR__.'/../../database/migrations/0001_01_01_000002_create_custom_field_index_values_table.php')->up();
    $this->createEntityTables();
});

it('keeps the index equal to the jsonb values when the same model is saved concurrently', function (): void {
    if (! function_exists('pcntl_fork') || ! function_exists('posix_kill')) {
        $this->markTestSkipped('The pcntl and posix extensions are required to save concurrently.');
    }

    $contactId = '018f11f2-7ad2-72f1-9ea1-1867d37a4001';

    createConcurrencyDefinition('plan', 'string');
    createConcurrencyDefinition('score', 'integer');
    Contact::query()->create(['id' => $contactId, 'name' => 'A']);

    $workers = [];

    // Forked children must not inherit (and tear down) the parent's connection.
    DB::disconnect();

    foreach (range(1, 4) as $worker) {
        [$parentSocket, $childSocket] = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
        $pid = pcntl_fork();

        if ($pid === 0) {
            fclose($parentSocket);

            try {
                foreach (range(1, 15) as $iteration) {
                    $contact = Contact::query()->findOrFail($contactId);
                    $contact->setCustomFieldValue('plan', "plan-{$worker}-{$iteration}");
                    $contact->setCustomFieldValue('score', ($worker * 100) + $iteration);
                    $contact->save();
                }

                fwrite($childSocket, 'ok');
            } catch (Throwable $exception) {
                fwrite($childSocket, $exception::class.': '.$exception->getMessage());
            }

            fclose($childSocket);

            // Leave without running the test runner's shutdown handlers in the child.
            posix_kill(posix_getpid(), SIGKILL);
        }

        fclose($childSocket);
        $workers[$pid] = $parentSocket;
    }

    $results = [];

    foreach ($workers as $pid => $socket) {
        $results[] = stream_get_contents($socket);
        fclose($socket);
        pcntl_waitpid($pid, $status);
    }

    expect($results)->toBe(['ok', 'ok', 'ok', 'ok']);

    $contact = Contact::query()->findOrFail($contactId);
    $active = CustomFieldIndexValue::query()
        ->where('entity_id', $contactId)
        ->whereNull('valid_to')
        ->with('definition')
        ->get();

    expect($active)->toHaveCount(2)
        ->and($active->firstWhere('definition.field_name', 'plan')->value_string)->toBe($contact->getCustomFieldValue('plan'))
        ->and($active->firstWhere('definition.field_name', 'score')->value_integer)->toBe($contact->getCustomFieldValue('score'));
})->group('integration');

it('does not rewrite index rows whose values are unchanged for every index column', function (): void {
    $contactId = '018f11f2-7ad2-72f1-9ea1-1867d37a4002';
    $organizationId = '018f11f2-7ad2-72f1-9ea1-1867d37a4003';

    config()->set('custom-fields.relationships.targets.organization.model', Organization::class);
    Organization::query()->create(['id' => $organizationId, 'name' => 'Org']);

    createConcurrencyDefinition('plan', 'string');
    createConcurrencyDefinition('notes', 'text');
    createConcurrencyDefinition('score', 'integer');
    createConcurrencyDefinition('amount', 'decimal');
    createConcurrencyDefinition('vip', 'boolean');
    createConcurrencyDefinition('birthday', 'date');
    createConcurrencyDefinition('seen_at', 'datetime');
    createConcurrencyDefinition('opens_at', 'time');
    createConcurrencyDefinition('employer', 'relationship', ['target_entity' => 'organization', 'target_key_type' => 'uuid']);
    createConcurrencyDefinition('meta', 'json');
    createConcurrencyDefinition('nickname', 'string');

    $contact = Contact::query()->create(['id' => $contactId, 'name' => 'A']);
    $contact->setCustomFieldValue('plan', 'gold');
    $contact->setCustomFieldValue('notes', 'Long text');
    $contact->setCustomFieldValue('score', 42);
    $contact->setCustomFieldValue('amount', 12.5);
    $contact->setCustomFieldValue('vip', false);
    $contact->setCustomFieldValue('birthday', '1990-02-03');
    $contact->setCustomFieldValue('seen_at', '2026-01-02T03:04:05+00:00');
    $contact->setCustomFieldValue('opens_at', '09:30');
    $contact->setCustomFieldValue('employer', $organizationId);
    $contact->setCustomFieldValue('meta', ['zeta' => 1, 'alpha' => ['b' => true, 'a' => null]]);
    $contact->setCustomFieldValue('nickname', null);
    $contact->save();

    $before = CustomFieldIndexValue::query()->orderBy('id')->get(['id', 'valid_to'])->toArray();

    app(CustomFieldSyncService::class)->syncToIndex($contact);

    $contact->setCustomFieldValue('plan', 'silver');
    $contact->save();

    expect($before)->toHaveCount(11)
        ->and(CustomFieldIndexValue::query()->whereNotNull('valid_to')->count())->toBe(1)
        ->and(CustomFieldIndexValue::query()->whereNull('valid_to')->count())->toBe(11)
        ->and(CustomFieldIndexValue::query()->whereNull('valid_to')->where('value_string', 'silver')->exists())->toBeTrue();
})->group('integration');

/**
 * @param  array<string, mixed>  $config
 */
function createConcurrencyDefinition(string $fieldName, string $fieldType, array $config = []): CustomFieldDefinition
{
    return CustomFieldDefinition::query()->create([
        'entity_type' => 'contact',
        'field_name' => $fieldName,
        'field_label' => ['en' => $fieldName],
        'field_type' => $fieldType,
        'config' => $config,
    ]);
}
