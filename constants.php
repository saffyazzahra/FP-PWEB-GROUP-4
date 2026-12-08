<?php
// constants.php — must exactly match schema.sql's ENUM values.
// Use these instead of typing the string yourself — a typo here is a
// silent bug (PHP won't catch it), not an error.

define('ROLE_USER', 'user');
define('ROLE_ADMIN', 'admin');

define('USER_STATUS_ACTIVE', 'active');
define('USER_STATUS_SUSPENDED', 'suspended');
define('USER_STATUS_BANNED', 'banned');

define('ITEM_TYPE_LOST', 'lost');
define('ITEM_TYPE_FOUND', 'found');

define('ITEM_STATUS_OPEN', 'open');
define('ITEM_STATUS_CLAIMED', 'claimed');
define('ITEM_STATUS_RESOLVED', 'resolved');
define('ITEM_STATUS_REMOVED', 'removed');

define('CLAIM_STATUS_PENDING', 'pending');
define('CLAIM_STATUS_APPROVED', 'approved');
define('CLAIM_STATUS_REJECTED', 'rejected');

define('REPORT_STATUS_PENDING', 'pending');
define('REPORT_STATUS_REVIEWED', 'reviewed');
define('REPORT_STATUS_DISMISSED', 'dismissed');
define('REPORT_STATUS_ACTION_TAKEN', 'action_taken');
?>
