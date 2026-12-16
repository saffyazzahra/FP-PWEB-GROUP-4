<?php
// shared role and status constants matching schema.sql enum values

// user account roles
define('ROLE_USER', 'user');
define('ROLE_ADMIN', 'admin');

// user account statuses
define('USER_STATUS_ACTIVE', 'active');
define('USER_STATUS_SUSPENDED', 'suspended');
define('USER_STATUS_BANNED', 'banned');

// item listing types
define('ITEM_TYPE_LOST', 'lost');
define('ITEM_TYPE_FOUND', 'found');

// item lifecycle statuses
define('ITEM_STATUS_OPEN', 'open');
define('ITEM_STATUS_CLAIMED', 'claimed');
define('ITEM_STATUS_RESOLVED', 'resolved');
define('ITEM_STATUS_REMOVED', 'removed');

// claim review statuses
define('CLAIM_STATUS_PENDING', 'pending');
define('CLAIM_STATUS_APPROVED', 'approved');
define('CLAIM_STATUS_REJECTED', 'rejected');

// abuse report statuses
define('REPORT_STATUS_PENDING', 'pending');
define('REPORT_STATUS_REVIEWED', 'reviewed');
define('REPORT_STATUS_DISMISSED', 'dismissed');
define('REPORT_STATUS_ACTION_TAKEN', 'action_taken');
?>
