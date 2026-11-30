<?php
// Tiny helper to write AUDIT_LOG (who did what, old and new value). Shared by all modules.
class AuditC
{
    public static function log(PDO $db, $membershipId, $action, $entityType, $entityId, $old = null, $new = null)
    {
        $db->prepare("INSERT INTO audit_log (membership_id, action, entity_type, entity_id, old_value, new_value)
                      VALUES (:m, :a, :t, :i, :o, :n)")
           ->execute(['m' => $membershipId, 'a' => $action, 't' => $entityType, 'i' => $entityId,
                      'o' => $old === null ? null : (string) $old, 'n' => $new === null ? null : (string) $new]);
    }
}
