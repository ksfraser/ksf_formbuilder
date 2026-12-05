<?php
declare(strict_types=1);

namespace Tests\Unit;

use ksfraser\FormBuilder\Dto\FormActionDto;
use ksfraser\FormBuilder\Dto\FormSubmissionDto;
use ksfraser\FormBuilder\Exceptions\FormBuilderException;
use ksfraser\FormBuilder\Service\CreateBranchProcessor;
use ksfraser\FormBuilder\Service\CreateContactProcessor;
use ksfraser\FormBuilder\Service\CreateDebtorProcessor;
use ksfraser\FormBuilder\Service\CreateInvoiceProcessor;
use ksfraser\FormBuilder\Service\CreateLeadProcessor;
use ksfraser\FormBuilder\Service\CreateMeetingProcessor;
use ksfraser\FormBuilder\Service\CreateTicketProcessor;
use ksfraser\FormBuilder\Service\SendEmailProcessor;
use ksfraser\FormBuilder\Service\WebhookProcessor;
use PHPUnit\Framework\TestCase;

/**
 * @BABOK Related: UT-FB-001-004-001
 * @since 1.0.0
 */
class CreateProcessorTest extends TestCase
{
    private function makeAction(string $type): FormActionDto
    {
        return new FormActionDto([
            'id' => 1,
            'form_id' => 1,
            'action_type' => $type,
        ]);
    }

    private function makeSubmission(): FormSubmissionDto
    {
        return new FormSubmissionDto([
            'id' => 1,
            'form_id' => 1,
        ]);
    }

    public function testCreateLeadProcessorThrows(): void
    {
        $processor = new CreateLeadProcessor();
        $this->assertSame('create_lead', $processor->getActionType());
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(500);
        $processor->process($this->makeAction('create_lead'), $this->makeSubmission(), [], []);
    }

    public function testCreateDebtorProcessorThrows(): void
    {
        $processor = new CreateDebtorProcessor();
        $this->assertSame('create_debtor', $processor->getActionType());
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(500);
        $processor->process($this->makeAction('create_debtor'), $this->makeSubmission(), [], []);
    }

    public function testCreateBranchProcessorThrows(): void
    {
        $processor = new CreateBranchProcessor();
        $this->assertSame('create_branch', $processor->getActionType());
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(500);
        $processor->process($this->makeAction('create_branch'), $this->makeSubmission(), [], []);
    }

    public function testCreateContactProcessorThrows(): void
    {
        $processor = new CreateContactProcessor();
        $this->assertSame('create_contact', $processor->getActionType());
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(500);
        $processor->process($this->makeAction('create_contact'), $this->makeSubmission(), [], []);
    }

    public function testCreateInvoiceProcessorThrows(): void
    {
        $processor = new CreateInvoiceProcessor();
        $this->assertSame('create_invoice', $processor->getActionType());
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(500);
        $processor->process($this->makeAction('create_invoice'), $this->makeSubmission(), [], []);
    }

    public function testCreateMeetingProcessorThrows(): void
    {
        $processor = new CreateMeetingProcessor();
        $this->assertSame('create_meeting', $processor->getActionType());
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(500);
        $processor->process($this->makeAction('create_meeting'), $this->makeSubmission(), [], []);
    }

    public function testCreateTicketProcessorThrows(): void
    {
        $processor = new CreateTicketProcessor();
        $this->assertSame('create_ticket', $processor->getActionType());
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(500);
        $processor->process($this->makeAction('create_ticket'), $this->makeSubmission(), [], []);
    }

    public function testSendEmailProcessorThrows(): void
    {
        $processor = new SendEmailProcessor();
        $this->assertSame('send_email', $processor->getActionType());
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(500);
        $processor->process($this->makeAction('send_email'), $this->makeSubmission(), [], []);
    }

    public function testWebhookProcessorThrows(): void
    {
        $processor = new WebhookProcessor();
        $this->assertSame('webhook', $processor->getActionType());
        $this->expectException(FormBuilderException::class);
        $this->expectExceptionCode(500);
        $processor->process($this->makeAction('webhook'), $this->makeSubmission(), [], []);
    }
}
