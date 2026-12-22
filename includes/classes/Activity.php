<?php
declare(strict_types=1);

defined('MG_ROOT') or exit;

/** Short diary of what was changed in the admin panel (last 200 entries, private folder). Never contains passwords. */
final class Activity
{
    public static function log(string $action, string $detail = ''): void
    {
        try {
            Store::transaction(static function () use ($action, $detail): void {
                $all = Store::read('@activity');
                array_unshift($all, ['at' => gmdate('c'), 'action' => $action, 'detail' => Text::cut($detail, 140)]);
                Store::write('@activity', array_slice($all, 0, 200));
            });
        } catch (Throwable $e) {
            error_log('[MotionGallery] activity: ' . $e->getMessage());        // a full diary must never block real work
        }
    }

    /** @return list<array{at:string,action:string,detail:string}> */
    public static function recent(int $n = 12): array
    {
        return array_slice(array_values(Store::read('@activity')), 0, $n);
    }
}
