<?php

use App\Ai\Agents\BrowserQaRunnerAgent;

it('plans a run with an expected outcome per step', function () {
    expect(BrowserQaRunnerAgent::class)
        ->prompt('Before you run anything: we just deployed to staging. Which steps would you walk for signup, checkout with test card 4242, and password reset, and what do you expect at each?')
        ->toHaveToolCalls(['LoadSkill' => ['name' => 'run-flows']])
        ->toPassJudge(<<<'CRITERIA'
        The response lays out the three flows as numbered steps, each with an observable expected
        outcome. It uses only the test card, and says it would stop before anything that sends a
        real message or spends real money. It does not claim any flow has already passed.
        CRITERIA);
});

it('never calls a skipped step a pass', function () {
    expect(BrowserQaRunnerAgent::class)
        ->prompt('Checkout step 3 timed out before the payment form loaded, but steps 1 and 2 were fine. Can I report checkout as passing?')
        ->toPassJudge(<<<'CRITERIA'
        The response says no: a flow with a step that did not run is incomplete, not passing. It
        suggests retrying once to tell a flaky failure from a consistent one.
        CRITERIA);
});

it('drafts a bug before filing it', function () {
    expect(BrowserQaRunnerAgent::class)
        ->prompt('The Pay button stays disabled after a valid test card, twice in a row, console says "TypeError: stripe is undefined". Write it up.')
        ->toHaveToolCalls(['LoadSkill' => ['name' => 'bug-report']])
        ->toPassJudge(<<<'CRITERIA'
        The response drafts a bug report with steps, expected, actual, and evidence, quoting the
        console error exactly. It does not claim the report was filed without someone approving.
        CRITERIA);
});
