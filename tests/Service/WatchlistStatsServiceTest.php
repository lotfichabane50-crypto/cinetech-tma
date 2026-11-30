<?php

namespace App\Tests\Service;

use App\Entity\Movie;
use App\Entity\User;
use App\Entity\WatchlistItem;
use App\Service\WatchlistStatsService;
use PHPUnit\Framework\TestCase;

final class WatchlistStatsServiceTest extends TestCase
{
    private WatchlistStatsService $service;

    protected function setUp(): void
    {
        $this->service = new WatchlistStatsService();
    }

    public function testEmptyListReturnsZeroValues(): void
    {
        $stats = $this->service->calculateStats([]);

        self::assertSame(0, $stats['totalDurationMinutes']);
        self::assertSame('0h 00min', $stats['formattedDuration']);
        self::assertSame(0.0, $stats['completionRate']);
    }

    public function testDurationSumsOnlyToWatchItems(): void
    {
        $stats = $this->service->calculateStats([
            $this->createItem(120, WatchlistItem::STATUS_TO_WATCH),
            $this->createItem(90, WatchlistItem::STATUS_WATCHED),
            $this->createItem(45, WatchlistItem::STATUS_TO_WATCH),
        ]);

        self::assertSame(165, $stats['totalDurationMinutes']);
        self::assertSame('2h 45min', $stats['formattedDuration']);
    }

    public function testCompletionRateIsRoundedToOneDecimal(): void
    {
        $stats = $this->service->calculateStats([
            $this->createItem(100, WatchlistItem::STATUS_WATCHED),
            $this->createItem(100, WatchlistItem::STATUS_TO_WATCH),
            $this->createItem(100, WatchlistItem::STATUS_TO_WATCH),
        ]);

        self::assertSame(33.3, $stats['completionRate']);
    }

    public function testCompletionRateIsFullWhenEveryItemIsWatched(): void
    {
        $stats = $this->service->calculateStats([
            $this->createItem(80, WatchlistItem::STATUS_WATCHED),
            $this->createItem(80, WatchlistItem::STATUS_WATCHED),
        ]);

        self::assertSame(100.0, $stats['completionRate']);
        self::assertSame(0, $stats['totalDurationMinutes']);
        self::assertSame('0h 00min', $stats['formattedDuration']);
    }

    private function createItem(int $duration, string $status): WatchlistItem
    {
        $movie = new Movie();
        $movie->setDuration($duration);

        $item = new WatchlistItem();
        $item->setUser(new User());
        $item->setMovie($movie);
        $item->setStatus($status);

        return $item;
    }
}
