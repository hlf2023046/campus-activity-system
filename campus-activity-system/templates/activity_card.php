<?php
// 活动卡片模板
if (!isset($activity)) return;

// 状态标签
$statusConfig = [
    1 => ['text' => '报名中', 'class' => 'status-open'],
    2 => ['text' => '进行中', 'class' => 'status-open'],
    3 => ['text' => '已结束', 'class' => 'status-closed'],
    4 => ['text' => '已取消', 'class' => 'status-closed']
];
$status = $statusConfig[$activity['status']] ?? $statusConfig[1];

// 剩余名额
$remaining = $activity['remaining'] ?? ($activity['capacity'] - $activity['registered']);

// 检查是否已报名
$isRegistered = false;
if (isset($_SESSION['user_id'])) {
    $db = Database::getInstance();
    $check = $db->fetch(
        "SELECT id FROM registrations WHERE activity_id = ? AND user_id = ?",
        [$activity['id'], $_SESSION['user_id']]
    );
    $isRegistered = !empty($check);
}
?>

<div class="card activity-card h-100">
    <div class="activity-image">
        <i class="fas fa-calendar-alt fa-4x"></i>
    </div>
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="status-badge <?php echo $status['class']; ?>">
                <?php echo $status['text']; ?>
            </span>
            <small class="text-muted">
                <i class="fas fa-eye me-1"></i><?php echo $activity['views'] ?? 0; ?>
            </small>
        </div>
        
        <h5 class="card-title"><?php echo htmlspecialchars($activity['title']); ?></h5>
        
        <p class="card-text text-muted small">
            <?php echo mb_substr(strip_tags($activity['description']), 0, 80, 'UTF-8'); ?>...
        </p>
        
        <div class="mb-3">
            <small class="text-muted d-block mb-1">
                <i class="fas fa-map-marker-alt me-1"></i>
                <?php echo htmlspecialchars($activity['location']); ?>
            </small>
            <small class="text-muted d-block">
                <i class="far fa-calendar me-1"></i>
                <?php echo $activity['activity_date']; ?> <?php echo $activity['activity_time']; ?>
            </small>
        </div>
        
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <small class="text-muted">
                    <i class="fas fa-users me-1"></i>
                    名额：<?php echo $activity['registered']; ?>/<?php echo $activity['capacity']; ?>
                </small>
            </div>
            <div>
                <small class="badge bg-primary">
                    <?php echo htmlspecialchars($activity['category_name']); ?>
                </small>
            </div>
        </div>
        
        <?php if ($activity['status'] == 1): // 只有报名中的活动可以报名 ?>
            <?php if ($remaining > 0): ?>
                <?php if ($isRegistered): ?>
                    <button class="btn btn-secondary w-100" disabled>
                        <i class="fas fa-check me-1"></i>已报名
                    </button>
                <?php else: ?>
                    <button class="btn btn-primary w-100" 
                            onclick="registerForActivity(<?php echo $activity['id']; ?>)"
                            data-activity-id="<?php echo $activity['id']; ?>">
                        <i class="fas fa-user-plus me-1"></i>立即报名
                    </button>
                <?php endif; ?>
            <?php else: ?>
                <button class="btn btn-warning w-100" disabled>
                    <i class="fas fa-times me-1"></i>名额已满
                </button>
            <?php endif; ?>
        <?php else: ?>
            <button class="btn btn-outline-secondary w-100" disabled>
                <?php echo $status['text']; ?>
            </button>
        <?php endif; ?>
    </div>
</div>