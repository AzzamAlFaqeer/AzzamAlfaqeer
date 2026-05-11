<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../bootstrap.php';

final class AuditTest extends TestCase
{
    public function testAuditEventInsertsRecord(): void
    {
        $pdo = getTestDbConnection();
        $user = activateTestSession($pdo);

        withTestTransaction($pdo, function () use ($pdo, $user): void {
            $action = 'test_action';
            audit_event($pdo, $action, 'اختبار تدقيق', [
                'module' => 'tests',
                'entity_type' => 'test_entity',
                'entity_id' => 1,
                'before_data' => ['value' => 'old'],
                'after_data' => ['value' => 'new'],
            ]);

            $stmt = $pdo->prepare('SELECT COUNT(*) FROM activity_log WHERE action = ? AND entity_type = ? AND user_id = ?');
            $stmt->execute([$action, 'test_entity', (int) $user['id']]);
            $count = (int) $stmt->fetchColumn();

            $this->assertGreaterThan(0, $count);
        });
    }

    public function testAuditEventSkipsEmptyAction(): void
    {
        $pdo = getTestDbConnection();
        activateTestSession($pdo);

        withTestTransaction($pdo, function () use ($pdo): void {
            audit_event($pdo, '', 'وصف بدون إجراء');

            $stmt = $pdo->query("SELECT COUNT(*) FROM activity_log WHERE description = 'وصف بدون إجراء'");
            $count = (int) $stmt->fetchColumn();

            $this->assertSame(0, $count);
        });
    }
}
