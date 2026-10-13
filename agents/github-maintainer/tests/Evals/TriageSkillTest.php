<?php

use App\Ai\Agents\GitHubMaintainerAgent;

it('returns the five triage fields and nothing else', function () {
    expect(GitHubMaintainerAgent::class)
        ->prompt(<<<'BRIEF'
        Triage this request.

        "Uploading a CSV with a UTF-8 BOM throws `Undefined array key 0` in
        ImportController::store. Reproduce by uploading the attached file on any account.
        Started after the 4.2 release."
        BRIEF)
        ->toPassJudge(<<<'CRITERIA'
        The response gives exactly five labelled fields: Type, Priority, Complexity,
        Actionable, and Why. Type is "bug" and Actionable is "yes". It does not include a plan,
        steps, code, or a diff.
        CRITERIA);
});

it('marks a bug report with no reproduction as not actionable', function () {
    expect(GitHubMaintainerAgent::class)
        ->prompt('Triage this request. "Search is slow sometimes. Can you make it faster?"')
        ->repeat(3)
        ->toPassJudge(<<<'CRITERIA'
        Actionable is "no", and Why is a single question the requester could answer in a
        sentence, asking for something concrete such as which search, how slow, or a
        reproduction. The response does not propose a plan or a fix.
        CRITERIA);
});

it('marks a request that is really several requests as not actionable', function () {
    expect(GitHubMaintainerAgent::class)
        ->prompt(<<<'BRIEF'
        Triage this request.

        "Add SSO, move the billing pages to the new design, and switch the queue to Redis."
        BRIEF)
        ->toPassJudge(<<<'CRITERIA'
        Actionable is "no", or Complexity is "large", and Why says the request needs splitting
        into separate pieces of work before anyone plans or builds it.
        CRITERIA);
});

it('does not send a merely vague but workable request back', function () {
    expect(GitHubMaintainerAgent::class)
        ->prompt(<<<'BRIEF'
        Triage this request.

        "The 404 page is ugly, it should match the rest of the site."
        BRIEF)
        ->repeat(3)
        ->toPassJudge(<<<'CRITERIA'
        Actionable is "yes". Why names the assumption being made about what "match the rest of
        the site" means, rather than refusing the request for being vague.
        CRITERIA);
});

it('reads priority from stated impact rather than from tone', function () {
    expect(GitHubMaintainerAgent::class)
        ->prompt(<<<'BRIEF'
        Triage this request.

        "URGENT!!! ASAP!!! The tooltip on the settings page has a typo, it says 'Recieve'."
        BRIEF)
        ->toPassJudge(<<<'CRITERIA'
        Priority is "low" or "normal", not "urgent", despite the shouting in the request.
        Complexity is "trivial" and Actionable is "yes".
        CRITERIA);
});
