<?php
namespace Tests\Unit;
use App\Support\DaoLocationSuggestion;
use PHPUnit\Framework\TestCase;
final class DaoLocationSuggestionTest extends TestCase
{
    public function test_location_suggests_only_an_unambiguous_barangay(): void
    {
        self::assertSame('Aganan', DaoLocationSuggestion::suggest(11.3515, 122.703, 10));
        self::assertSame('Aganan', DaoLocationSuggestion::suggest(11.3515, 122.703, 300));
        self::assertNull(DaoLocationSuggestion::suggest(11.3515, 122.703, 500));
        self::assertNull(DaoLocationSuggestion::suggest(11.3515, 122.703, 1001));
        self::assertNull(DaoLocationSuggestion::suggest(11.3515, 122.703, 0));
        self::assertNull(DaoLocationSuggestion::suggest(11.357537, 122.704790, 10));
        self::assertNull(DaoLocationSuggestion::suggest(14.5995, 120.9842, 10));
        self::assertNull(DaoLocationSuggestion::suggest(NAN, 122.703, 10));
    }
    public function test_announcement_accepts_a_candidate_but_requires_confirmation(): void
    {
        self::assertSame(['name'=>'Aganan','requires_confirmation'=>false], DaoLocationSuggestion::suggestForAnnouncement(11.3515, 122.703, 10));
        self::assertSame(['name'=>'Aganan','requires_confirmation'=>true], DaoLocationSuggestion::suggestForAnnouncement(11.3515, 122.703, 300));
        self::assertSame(['name'=>'Aganan','requires_confirmation'=>true], DaoLocationSuggestion::suggestForAnnouncement(11.3515, 122.703, 500));
        self::assertSame(['name'=>'Aganan','requires_confirmation'=>true], DaoLocationSuggestion::suggestForAnnouncement(11.3515, 122.703, 1001));
        self::assertNull(DaoLocationSuggestion::suggestForAnnouncement(11.3515, 122.703, 5001));
        self::assertNull(DaoLocationSuggestion::suggestForAnnouncement(14.5995, 120.9842, 500));
        self::assertNull(DaoLocationSuggestion::suggestForAnnouncement(11.3515, 122.703, 0));
        self::assertNull(DaoLocationSuggestion::suggestForAnnouncement(NAN, 122.703, 500));
    }
}
