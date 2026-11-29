<?php

namespace App\Service;

use App\Entity\WatchlistItem;

final class WatchlistStatsService
{
    /**
     * Calcule les statistiques d'une liste d'items de watchlist.
     *
     * @param list<WatchlistItem> $items
     *
     * @return array{
     *     totalDurationMinutes: int,
     *     formattedDuration: string,
     *     completionRate: float
     * }
     */
    public function calculateStats(array $items): array
    {
        $toWatchDuration = 0;
        $watchedCount = 0;

        foreach ($items as $item) {
            if (WatchlistItem::STATUS_TO_WATCH === $item->getStatus()) {
                $toWatchDuration += $item->getMovie()?->getDuration() ?? 0;
            } elseif (WatchlistItem::STATUS_WATCHED === $item->getStatus()) {
                ++$watchedCount;
            }
        }

        $total = \count($items);

        return [
            'totalDurationMinutes' => $toWatchDuration,
            'formattedDuration' => $this->formatDuration($toWatchDuration),
            'completionRate' => 0 === $total ? 0.0 : round($watchedCount / $total * 100, 1),
        ];
    }

    public function formatDuration(int $minutes): string
    {
        return sprintf('%dh %02dmin', intdiv($minutes, 60), $minutes % 60);
    }
}
