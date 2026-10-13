<?php

use App\Ai\Agents\CounsellorAgent;

it('puts a real question to the council before ruling on it', function () {
    expect(CounsellorAgent::class)
        ->prompt('Should I rewrite our billing service in Go, or keep patching the PHP one?')
        ->toHaveToolCalls(['consult_council' => []])
        ->toSatisfy('Gives a recommendation of its own, and scores how closely each council member agreed with it.');
});
