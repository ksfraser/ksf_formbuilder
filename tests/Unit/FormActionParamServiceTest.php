<?php
declare(strict_types=1);

namespace Tests\Unit;

use ksfraser\FormBuilder\Dto\FormActionParamDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;
use ksfraser\FormBuilder\Service\FormActionParamService;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-FB-001-004-002
 * @since 1.0.0
 */
class FormActionParamServiceTest extends TestCase
{
    private FormActionParamService $service;

    protected function setUp(): void
    {
        $this->service = new FormActionParamService();
    }

    public function testCreateParamSuccess(): void
    {
        $dto = $this->service->createParam([
            'action_id' => 1,
            'target_field' => 'email',
            'source_field' => 'email_field',
            'transformation' => 'lowercase',
            'default_value' => 'default@example.com',
        ]);

        $this->assertSame(1, $dto->id);
        $this->assertSame(1, $dto->action_id);
        $this->assertSame('email', $dto->target_field);
        $this->assertSame('email_field', $dto->source_field);
        $this->assertSame('lowercase', $dto->transformation);
        $this->assertSame('default@example.com', $dto->default_value);
    }

    public function testCreateParamTargetRequired(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(400);
        $this->service->createParam(['action_id' => 1, 'target_field' => '', 'source_field' => 'source']);
    }

    public function testCreateParamSourceRequired(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(400);
        $this->service->createParam(['action_id' => 1, 'target_field' => 'target', 'source_field' => '']);
    }

    public function testSearchParamsByActionId(): void
    {
        $this->service->createParam(['action_id' => 1, 'target_field' => 'email', 'source_field' => 'email_field']);
        $this->service->createParam(['action_id' => 1, 'target_field' => 'name', 'source_field' => 'name_field']);
        $this->service->createParam(['action_id' => 2, 'target_field' => 'phone', 'source_field' => 'phone_field']);

        $params = $this->service->getParamsForAction(1);
        $this->assertCount(2, $params);
        $this->assertSame('email', $params[0]->target_field);
        $this->assertSame('name', $params[1]->target_field);

        $params2 = $this->service->getParamsForAction(2);
        $this->assertCount(1, $params2);
        $this->assertSame('phone', $params2[0]->target_field);
    }

    public function testSearchParamsByTargetField(): void
    {
        $this->service->createParam(['action_id' => 1, 'target_field' => 'email', 'source_field' => 'email_field']);
        $this->service->createParam(['action_id' => 2, 'target_field' => 'email', 'source_field' => 'email_field_2']);
        $this->service->createParam(['action_id' => 3, 'target_field' => 'phone', 'source_field' => 'phone_field']);

        $params = $this->service->searchParams(['target_field' => 'email']);
        $this->assertCount(2, $params);
    }

    public function testUpdateParamSuccess(): void
    {
        $created = $this->service->createParam(['action_id' => 1, 'target_field' => 'old', 'source_field' => 'source']);
        $updated = $this->service->updateParam($created->id, ['target_field' => 'new_target', 'transformation' => 'uppercase']);

        $this->assertSame($created->id, $updated->id);
        $this->assertSame('new_target', $updated->target_field);
        $this->assertSame('uppercase', $updated->transformation);
    }

    public function testDeleteParamSuccess(): void
    {
        $created = $this->service->createParam(['action_id' => 1, 'target_field' => 'temp', 'source_field' => 'src']);
        $this->service->deleteParam($created->id);
        $this->assertNull($this->service->findParamById($created->id));
    }

    public function testDtoToArray(): void
    {
        $dto = new FormActionParamDto([
            'action_id' => 1,
            'target_field' => 'email',
            'source_field' => 'email_field',
            'transformation' => 'none',
            'default_value' => 'default',
        ]);
        $arr = $dto->toArray();
        $this->assertSame(1, $arr['action_id']);
        $this->assertSame('email', $arr['target_field']);
        $this->assertSame('email_field', $arr['source_field']);
        $this->assertSame('none', $arr['transformation']);
        $this->assertSame('default', $arr['default_value']);
    }
}
