<?php

declare(strict_types=1);

namespace Hwkdo\IntranetAppWorkflows\Services;

use Hwkdo\IntranetAppWorkflows\Actions\ActionContext;
use Hwkdo\IntranetAppWorkflows\Actions\Handlers\ResolveAssigneeAction;
use Hwkdo\IntranetAppWorkflows\Enums\FlowStatus;
use Hwkdo\IntranetAppWorkflows\Models\WorkflowActionAttempt;
use Hwkdo\IntranetAppWorkflows\Models\WorkflowActionRun;
use Hwkdo\IntranetAppWorkflows\Models\WorkflowFlow;
use Hwkdo\IntranetAppWorkflows\Models\WorkflowStep;
use Hwkdo\IntranetAppWorkflows\Models\WorkflowStepAction;

/**
 * Offene Flows ohne Empfänger: Resolve des vorherigen Schritts nachziehen.
 * Der aktuelle Schritt setzt den Empfänger erst beim Abschicken für den Folgeschritt.
 */
final class OpenFlowAssigneeRepair
{
    public function __construct(
        private readonly ResolveAssigneeAction $resolveAssignee,
    ) {}

    public function repair(): int
    {
        $repaired = 0;

        $flows = WorkflowFlow::query()
            ->whereIn('status', [FlowStatus::Draft, FlowStatus::Active])
            ->whereNull('assignee_user_id')
            ->whereNull('assignee_group_key')
            ->with(['type.steps.stepActions.action'])
            ->orderBy('id')
            ->get();

        foreach ($flows as $flow) {
            if ($this->repairFlow($flow)) {
                $repaired++;
            }
        }

        return $repaired;
    }

    private function repairFlow(WorkflowFlow $flow): bool
    {
        $binding = $this->resolveBindingForCurrentStep($flow);
        if (! $binding instanceof WorkflowStepAction) {
            return false;
        }

        $this->resolveAssignee->handle(new ActionContext(
            flow: $flow,
            stepAction: $binding,
            actionRun: new WorkflowActionRun,
            attempt: new WorkflowActionAttempt,
            payload: $flow->payload ?? [],
            config: $binding->resolvedConfig(),
        ));

        $flow->refresh();

        return $flow->assignee_user_id !== null || filled($flow->assignee_group_key);
    }

    private function resolveBindingForCurrentStep(WorkflowFlow $flow): ?WorkflowStepAction
    {
        $steps = $flow->type?->steps;
        if ($steps === null) {
            return null;
        }

        /** @var WorkflowStep|null $previous */
        $previous = $steps
            ->filter(fn (WorkflowStep $step): bool => (int) $step->position < (int) $flow->current_step_position)
            ->sortByDesc('position')
            ->first();

        if (! $previous instanceof WorkflowStep) {
            return null;
        }

        return $previous->stepActions->first(
            fn (WorkflowStepAction $stepAction): bool => $stepAction->action?->handler_key === 'core.resolve_assignee',
        );
    }
}
