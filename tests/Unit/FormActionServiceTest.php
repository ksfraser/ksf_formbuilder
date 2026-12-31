<?php
declare(strict_types=1);

namespace Tests\Unit;

use ksfraser\FormBuilder\Dto\FormActionDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;
use ksfraser\FormBuilder\Service\FormActionService;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-FB-001-004-001
 * @since 1.0.0
 */
class FormActionServiceTest extends TestCase
{
    private FormActionService $service;

    protected function setUp(): void
    {
        $this->service = new FormActionService();
    }

    public function testCreateActionSuccess(): void
    {
        $dto = $this->service->createAction([
            'form_id' => 1,
            'sort_order' => 1,
            'action_type' => 'create_lead',
            'is_active' => true,
        ]);

        $this->assertSame(1, $dto->id);
        $this->assertSame(1, $dto->form_id);
        $this->assertSame(1, $dto->sort_order);
        $this->assertSame('create_lead', $dto->action_type);
        $this->assertSame(true, $dto->is_active);
    }

    public function testCreateActionInvalidType(): void
    {
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(400);
        $this->service->createAction([
            'form_id' => 1,
            'action_type' => 'invalid_type',
        ]);
    }

    public function testFindActionById(): void
    {
        $created = $this->service->createAction(['form_id' => 1, 'action_type' => 'create_lead']);
        $found = $this->service->findActionById($created->id);
        $this->assertNotNull($found);
        $this->assertSame('create_lead', $found->action_type);
    }

    public function testSearchActionsByFormId(): void
    {
        $this->service->createAction(['form_id' => 1, 'action_type' => 'create_lead']);
        $this->service->createAction(['form_id' => 1, 'action_type' => 'create_ticket']);
        $this->service->createAction(['form_id' => 2, 'action_type' => 'create_lead']);

        $form1 = $this->service->searchActions(['form_id' => 1]);
        $this->assertCount(2, $form1);

        $form2 = $this->service->searchActions(['form_id' => 2]);
        $this->assertCount(1, $form2);
    }

    public function testSearchActionsByType(): void
    {
        $this->service->createAction(['form_id' => 1, 'action_type' => 'create_lead']);
        $this->service->createAction(['form_id' => 1, 'action_type' => 'create_ticket']);

        $leads = $this->service->searchActions(['action_type' => 'create_lead']);
        $this->assertCount(1, $leads);
        $this->assertSame('create_lead', $leads[0]->action_type);
    }

    public function testGetActionsForForm(): void
    {
        $this->service->createAction(['form_id' => 1, 'action_type' => 'create_lead', 'sort_order' => 2]);
        $this->service->createAction(['form_id' => 1, 'action_type' => 'create_ticket', 'sort_order' => 1]);
        $this->service->createAction(['form_id' => 2, 'action_type' => 'create_lead', 'sort_order' => 1]);

        $actions = $this->service->getActionsForForm(1);
        $this->assertCount(2, $actions);
        // Should be sorted by sort_order
        $this->assertSame('create_ticket', $actions[0]->action_type);
        $this->assertSame('create_lead', $actions[1]->action_type);
    }

    public function testUpdateActionSuccess(): void
    {
        $created = $this->service->createAction(['form_id' => 1, 'action_type' => 'create_lead']);
        $updated = $this->service->updateAction($created->id, ['action_type' => 'create_ticket', 'is_active' => false]);

        $this->assertSame($created->id, $updated->id);
        $this->assertSame('create_ticket', $updated->action_type);
        $this->assertSame(false, $updated->is_active);
    }

    public function testDeleteActionSuccess(): void
    {
        $created = $this->service->createAction(['form_id' => 1, 'action_type' => 'create_lead']);
        $this->service->deleteAction($created->id);
        $this->assertNull($this->service->findActionById($created->id));
    }

    public function testValidateActionType(): void
    {
        $this->assertTrue($this->service->validateActionType('create_lead'));
        $this->assertTrue($this->service->validateActionType('create_debtor'));
        $this->assertTrue($this->service->validateActionType('create_meeting'));
        $this->assertTrue($this->service->validateActionType('create_ticket'));
        $this->assertTrue($this->service->validateActionType('create_invoice'));
        $this->assertTrue($this->service->validateActionType('send_email'));
        $this->assertTrue($this->service->validateActionType('webhook'));
        $this->assertFalse($this->service->validateActionType('invalid_type'));
    }

    public function testSearchActionsByIsActive(): void
    {
        $this->service->createAction(['form_id' => 1, 'action_type' => 'create_lead', 'is_active' => true]);
        $this->service->createAction(['form_id' => 1, 'action_type' => 'create_ticket', 'is_active' => false]);
        $this->service->createAction(['form_id' => 2, 'action_type' => 'create_lead', 'is_active' => true]);

        $active = $this->service->searchActions(['is_active' => true]);
        $this->assertCount(2, $active);

        $inactive = $this->service->searchActions(['is_active' => false]);
        $this->assertCount(1, $inactive);
    }

    public function testDtoToArray(): void
    {
        $dto = new FormActionDto([
            'form_id' => 1,
            'action_type' => 'create_lead',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        $arr = $dto->toArray();
        $this->assertSame(1, $arr['form_id']);
        $this->assertSame('create_lead', $arr['action_type']);
        $this->assertSame(1, $arr['sort_order']);
        $this->assertSame(true, $arr['is_active']);
    }
}
