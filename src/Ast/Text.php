<?php

declare(strict_types=1);

namespace PHPStanEasyAdmin\Ast;

use PhpParser\Node\Expr;
use PHPStan\Analyser\Scope;

final class Text
{
    /**
     * The value of a text that is known without running the code, such as 'edit' or Action::EDIT.
     */
    public static function of(?Expr $expression, Scope $scope): ?string
    {
        if (null === $expression) {
            return null;
        }
        $values = $scope->getType($expression)->getConstantStrings();

        return 1 === count($values) ? $values[0]->getValue() : null;
    }

    /**
     * " Did you mean "title"?" with the closest name, if there is one.
     *
     * @param list<string> $candidates
     */
    public static function suggestion(string $name, array $candidates): string
    {
        $best = null;
        $distance = max(2, intdiv(strlen($name), 3)) + 1;
        foreach ($candidates as $candidate) {
            $current = levenshtein(strtolower($name), strtolower($candidate));
            if ($current < $distance) {
                [$best, $distance] = [$candidate, $current];
            }
        }

        return null === $best ? '' : sprintf(' Did you mean "%s"?', $best);
    }
}
