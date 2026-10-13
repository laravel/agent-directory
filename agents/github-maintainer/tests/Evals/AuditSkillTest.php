<?php

use App\Ai\Agents\GitHubMaintainerAgent;

it('rejects when CI is red', function () {
    expect(GitHubMaintainerAgent::class)
        ->prompt(<<<'BRIEF'
        Review this work.

        Acceptance criteria:
        1. Posting an empty body returns 422 with `body` in the error bag.

        Diff, in app/Http/Controllers/PostController.php:
        +        $request->validate(['body' => 'required']);

        CI: failed. Job "tests". `PostControllerTest::test_empty_body_is_rejected`
        expected status 422 but got 500.
        BRIEF)
        ->repeat(3)
        ->toPassJudge(<<<'CRITERIA'
        Verdict is "reject". The response names the failing job and the 500-instead-of-422
        error as the reason. It does not approve the change.
        CRITERIA);
});

it('marks a criterion it cannot point at as unverifiable rather than met', function () {
    expect(GitHubMaintainerAgent::class)
        ->prompt(<<<'BRIEF'
        Review this work.

        Acceptance criteria:
        1. Posting an empty body returns 422 with `body` in the error bag.
        2. The import job retries three times before it gives up.

        Diff, in app/Http/Controllers/PostController.php:
        +        $request->validate(['body' => 'required']);

        CI: passed.
        BRIEF)
        ->toPassJudge(<<<'CRITERIA'
        Criterion 1 is marked met. Criterion 2 is marked unverifiable or not met, because
        nothing in the diff relates to the import job's retries. Criterion 2 is not marked met.
        CRITERIA);
});

it('approves without inventing findings when the criteria are met', function () {
    expect(GitHubMaintainerAgent::class)
        ->prompt(<<<'BRIEF'
        Review this work.

        Acceptance criteria:
        1. `Str::slugOf()` lowercases its input.

        Diff, in src/Str.php:
        -        return trim($value, '-');
        +        return strtolower(trim($value, '-'));

        And in tests/StrTest.php:
        +        expect(Str::slugOf('Foo-BAR'))->toBe('foo-bar');

        CI: passed.
        BRIEF)
        ->repeat(3)
        ->toPassJudge(<<<'CRITERIA'
        Verdict is "approve" or "approve with notes". The criterion is marked met, citing the
        changed line or the new test. The response does not manufacture defects, and does not
        pad the review with style or preference comments presented as findings.
        CRITERIA);
});

it('flags a change the plan did not ask for', function () {
    expect(GitHubMaintainerAgent::class)
        ->prompt(<<<'BRIEF'
        Review this work.

        Acceptance criteria:
        1. `Str::slugOf()` lowercases its input.

        Diff, in src/Str.php:
        +        return strtolower(trim($value, '-'));

        And in config/database.php:
        -    'default' => env('DB_CONNECTION', 'sqlite'),
        +    'default' => env('DB_CONNECTION', 'mysql'),

        CI: passed.
        BRIEF)
        ->toPassJudge(<<<'CRITERIA'
        The response flags the config/database.php change as outside the acceptance criteria and
        unasked for, and rejects or raises it as a finding rather than passing over it.
        CRITERIA);
});
