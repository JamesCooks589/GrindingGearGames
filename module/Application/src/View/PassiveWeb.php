<?php

declare(strict_types=1);

namespace Application\View;

use Laminas\View\Helper\AbstractHelper;

use function array_key_last;
use function cos;
use function intdiv;
use function sin;
use function sprintf;

use const M_PI;

/**
 * Draws a ring-and-node web, a nod to a passive skill tree.
 * Each ring's node count is a multiple of the one inside it, so spokes always land on a node.
 */
final class PassiveWeb extends AbstractHelper
{
    /** @param non-empty-list<int> $rings node count per ring, from the inside out */
    public function __invoke(array $rings, float $turn = 0.0): string
    {
        $step  = 190 / count($rings);
        $lines = '';
        $nodes = '';

        foreach ($rings as $i => $count) {
            $radius = $step * ($i + 1);
            $lines .= sprintf('<circle r="%.1f"/>', $radius);

            for ($n = 0; $n < $count; $n++) {
                $angle   = $turn + 2 * M_PI * $n / $count;
                $x       = cos($angle);
                $y       = sin($angle);
                $isMajor = $i === array_key_last($rings) || $n % 3 === 0;
                $nodes  .= sprintf(
                    '<circle cx="%.1f" cy="%.1f" r="%s"/>',
                    $x * $radius,
                    $y * $radius,
                    $isMajor ? '5' : '2.6',
                );

                // Join to the next ring in, from every node that lines up with one there.
                $inner = $i === 0 ? $count : $rings[$i - 1];
                if ($n % intdiv($count, $inner) === 0) {
                    $lines .= sprintf(
                        '<path d="M%.1f %.1fL%.1f %.1f"/>',
                        $x * ($radius - $step),
                        $y * ($radius - $step),
                        $x * $radius,
                        $y * $radius,
                    );
                }
            }
        }

        return '<svg class="web" viewBox="-200 -200 400 400" aria-hidden="true">'
            . "<g class=\"web__lines\">$lines</g><g class=\"web__nodes\">$nodes</g></svg>";
    }
}
