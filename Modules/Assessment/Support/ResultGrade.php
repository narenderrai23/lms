<?php

namespace Modules\Assessment\Support;

/**
 * Maps a quiz score percentage to a grade band (label, star rating, colour).
 *
 * Bands are contiguous by lower bound so every score 0–100 maps to a grade:
 *   No Data     score is 0 / null      — / Grey
 *   Needs Focus 0.01% – 29.99%         ★★ / Red
 *   Average     30%   – 69.99%         ★★★ / Amber
 *   Good        70%   – 99.99%         ★★★★ / Green
 *   Excellent   100%                   ★★★★★ / Gold
 */
class ResultGrade
{
    public function __construct(
        public readonly string $label,
        public readonly int $stars,
        public readonly string $colorName,
        public readonly string $hex,
        public readonly string $message,
    ) {
    }

    public static function fromPercentage(?float $percentage): self
    {
        return match (true) {
            $percentage === null || $percentage <= 0 => new self(
                'No Data', 0, 'Grey', '#9CA3AF',
                'No score was recorded for this attempt.',
            ),
            $percentage >= 100 => new self(
                'Excellent', 5, 'Gold', '#D4AF37',
                'Outstanding work! You consistently exceed expectations and set a great example for others.',
            ),
            $percentage >= 70 => new self(
                'Good', 4, 'Green', '#10B981',
                'Great job! You are performing well and above the bar — keep up the momentum.',
            ),
            $percentage >= 30 => new self(
                'Average', 3, 'Amber', '#FFBA00',
                'A solid effort. With a little more focus you can reach the next level.',
            ),
            default => new self(
                'Needs Focus', 2, 'Red', '#DC3545',
                'There is room to grow. Review the topics and try again — you have got this.',
            ),
        };
    }
}
